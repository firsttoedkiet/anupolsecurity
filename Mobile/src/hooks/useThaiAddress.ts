import { useState, useEffect, useMemo, useContext } from "react";
import { MainContext } from "@/context/Context";
import { getLaravelPublicBaseUrl } from "@/utils/laravelPublicBaseUrl";
import { THAI_PROVINCE_NAMES } from "@/data/thaiProvinceNames";

export type NormalizedProvince = {
  name_th: string;
  districts: {
    name_th: string;
    sub_districts: { name_th: string; zip_code: string }[];
  }[];
};

const GITHUB_URL =
  "https://raw.githubusercontent.com/kongvut/thai-province-data/refs/heads/master/api/latest/province_with_district_and_sub_district.json";

/** Bump when normalization or fetch URLs change (clears stale in-memory cache). */
const CACHE_GENERATION = 6;
let cachedGeneration = 0;
let cachedData: NormalizedProvince[] | null = null;

function thName(obj: unknown): string {
  if (!obj || typeof obj !== "object") return "";
  const o = obj as Record<string, unknown>;
  if (typeof o.name_th === "string" && o.name_th.trim()) return o.name_th.trim();
  const name = o.name;
  if (name && typeof name === "object") {
    const th = (name as Record<string, unknown>).th;
    if (typeof th === "string" && th.trim()) return th.trim();
  }
  if (typeof o.province === "string" && o.province.trim()) return o.province.trim();
  if (typeof o.district === "string" && o.district.trim()) return o.district.trim();
  if (typeof o.sub_district === "string" && o.sub_district.trim()) return o.sub_district.trim();
  if (typeof o.subdistrict === "string" && o.subdistrict.trim()) return o.subdistrict.trim();
  return "";
}

export function normalizeThaiAddressData(raw: unknown): NormalizedProvince[] {
  if (!Array.isArray(raw)) return [];

  const alreadyNormalized =
    raw.length > 0 &&
    typeof raw[0] === "object" &&
    raw[0] !== null &&
    typeof (raw[0] as { name_th?: unknown }).name_th === "string" &&
    (raw[0] as { name_th: string }).name_th.trim() !== "";
  if (alreadyNormalized) {
    return raw as NormalizedProvince[];
  }

  return raw
    .map((p) => {
      const provinceName = thName(p);
      const districtsRaw = (p as { districts?: unknown }).districts;
      const districts = Array.isArray(districtsRaw)
        ? districtsRaw
            .map((d) => {
              const districtName = thName(d);
              const subRaw =
                (d as { sub_districts?: unknown }).sub_districts ??
                (d as { subdistricts?: unknown }).subdistricts;
              const sub_districts = Array.isArray(subRaw)
                ? subRaw
                    .map((s) => {
                      const subName = thName(s);
                      if (!subName) return null;
                      const zip =
                        (s as { zip_code?: unknown }).zip_code ??
                        (s as { zipcode?: unknown }).zipcode;
                      return {
                        name_th: subName,
                        zip_code: zip !== undefined && zip !== null ? String(zip) : "",
                      };
                    })
                    .filter(Boolean) as { name_th: string; zip_code: string }[]
                : [];
              if (!districtName) return null;
              return { name_th: districtName, sub_districts };
            })
            .filter(Boolean) as NormalizedProvince["districts"]
        : [];
      if (!provinceName) return null;
      return { name_th: provinceName, districts };
    })
    .filter(Boolean) as NormalizedProvince[];
}

function addressDataUrls(): string[] {
  const urls: string[] = ["/api/thai-address-data"];
  if (typeof window !== "undefined" && window.location?.origin) {
    urls.push(`${window.location.origin}/api/thai-address-data`);
  }
  const base = getLaravelPublicBaseUrl();
  if (base) {
    urls.push(`${base.replace(/\/$/, "")}/api/thai-address-data`);
  }
  const viteHost = (import.meta.env.VITE_HOST as string | undefined)?.trim();
  if (viteHost) {
    urls.push(`${viteHost.replace(/\/$/, "")}/api/thai-address-data`);
  }
  urls.push(GITHUB_URL);
  return [...new Set(urls)];
}

export const useThaiAddress = () => {
  const { AddAlert }: { AddAlert?: (msg: string, type: string) => void } =
    useContext(MainContext);
  const cacheValid =
    cachedGeneration === CACHE_GENERATION &&
    (cachedData?.length ?? 0) > 0 &&
    (cachedData?.some((p) => p.name_th) ?? false);

  const [addressData, setAddressData] = useState<NormalizedProvince[]>(
    cacheValid ? cachedData! : [],
  );
  const [loading, setLoading] = useState(!cacheValid);

  useEffect(() => {
    const fetchAddressData = async () => {
      if (cacheValid) {
        return;
      }
      setLoading(true);
      let loaded: NormalizedProvince[] = [];

      for (const url of addressDataUrls()) {
        const controller = new AbortController();
        const timer = window.setTimeout(() => controller.abort(), 8000);
        try {
          const response = await fetch(url, {
            credentials: url.includes("/api/thai-address-data") ? "omit" : "same-origin",
            signal: controller.signal,
          });
          if (!response.ok) continue;
          const data = await response.json();
          const normalized = normalizeThaiAddressData(data);
          if (normalized.length > 0) {
            loaded = normalized;
            break;
          }
        } catch (error) {
          console.warn("Thai address fetch failed:", url, error);
        } finally {
          window.clearTimeout(timer);
        }
      }

      if (loaded.length > 0) {
        cachedData = loaded;
        cachedGeneration = CACHE_GENERATION;
        setAddressData(loaded);
      } else {
        console.error("Failed to load Thai address data from all sources");
        AddAlert?.("ไม่สามารถโหลดข้อมูลจังหวัด/อำเภอได้ กรุณาลองใหม่ภายหลัง", "error");
      }
      setLoading(false);
    };

    fetchAddressData();
  }, [AddAlert, cacheValid]);

  const provinces = useMemo(() => {
    const fromApi = [...new Set(addressData.map((p) => p.name_th))].filter(Boolean).sort();
    return fromApi.length > 0 ? fromApi : THAI_PROVINCE_NAMES;
  }, [addressData]);

  const getDistricts = (provinceNameTh: string) => {
    if (!provinceNameTh) return [];
    const selectedProvince = addressData.find((p) => p.name_th === provinceNameTh);
    if (!selectedProvince) return [];
    return [...new Set(selectedProvince.districts.map((d) => d.name_th))]
      .filter(Boolean)
      .sort();
  };

  const getSubDistricts = (provinceNameTh: string, districtNameTh: string) => {
    if (!provinceNameTh || !districtNameTh) return [];
    const selectedProvince = addressData.find((p) => p.name_th === provinceNameTh);
    const selectedDistrict = selectedProvince?.districts.find(
      (d) => d.name_th === districtNameTh,
    );
    if (!selectedDistrict) return [];
    return [...new Set(selectedDistrict.sub_districts.map((s) => s.name_th))]
      .filter(Boolean)
      .sort();
  };

  const getZipCode = (
    provinceNameTh: string,
    districtNameTh: string,
    subDistrictNameTh: string,
  ) => {
    if (!provinceNameTh || !districtNameTh || !subDistrictNameTh) return "";
    const selectedProvince = addressData.find((p) => p.name_th === provinceNameTh);
    const selectedDistrict = selectedProvince?.districts.find(
      (d) => d.name_th === districtNameTh,
    );
    const selectedSubDistrict = selectedDistrict?.sub_districts.find(
      (s) => s.name_th === subDistrictNameTh,
    );
    return selectedSubDistrict?.zip_code ?? "";
  };

  return { loading, provinces, getDistricts, getSubDistricts, getZipCode };
};
