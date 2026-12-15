import {
  Box,
  Button,
  Card,
  Chip,
  CircularProgress,
  Collapse,
  TextField,
  Typography,
  Divider,
} from "@mui/material";
import {
  ChevronLeft,
  ChevronRight,
  ExpandLess,
  ExpandMore,
  Map as MapIcon,
  FilterList,
  CorporateFare,
  LocationOn,
  Room,
  AccessTime,
  FactCheck,
  FileDownload,
} from "@mui/icons-material";
import { useCallback, useContext, useEffect, useMemo, useState } from "react";
import { useNavigate, useParams, useSearchParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  CLIENT_ATTENDANCES_PATH,
  CLIENT_OVERVIEW_PATH,
  CLIENT_SPOT_CHECK_DETAIL_PATH,
} from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveLaravelFileUrl } from "@/utils/laravelPublicBaseUrl";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

type Pag = { current_page: number; last_page: number; per_page: number; total: number };

function todayYmd(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${y}-${m}-${day}`;
}

function firstDayOfCurrentMonthYmd(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  return `${y}-${m}-01`;
}

function isValidYmd(s: string): boolean {
  return /^\d{4}-\d{2}-\d{2}$/.test(s) && !Number.isNaN(Date.parse(s + "T12:00:00"));
}

/** แก้ URL แผนที่/สตอเรจที่ชี้ localhost ผิดพอร์ต (เหมือนหน้า Guard activity) */
function mapOrStorageUrl(href: string | null | undefined): string {
  if (!href) return "";
  return resolveLaravelFileUrl(href) || resolveMediaUrl(href) || href;
}

interface MapPin {
  title?: string;
  label?: string;
  kind?: string;
}

interface SubSiteRow {
  sub_site_name?: string | null;
  map_url?: string | null;
}

interface AttendanceItem {
  id: number;
  guard_name?: string | null;
  date?: string | null;
  start_time?: string | null;
  end_time?: string | null;
}

interface SpotItem {
  id: number;
  guard_name?: string | null;
  checkpoint_label?: string | null;
  status?: string;
  navigate?: { guard_id?: number; client_location_id?: number; date?: string | null };
}

interface LocationDetailPayload {
  date_from?: string | null;
  date_to?: string | null;
  location: {
    id: number;
    site_name?: string | null;
    location?: string | null;
    site_instruction?: string | null;
    latitude?: string | null;
    longitude?: string | null;
    radius?: string | number | null;
    map_url?: string | null;
  };
  parameter_zone?: { id: number; name: string } | null;
  map_pins?: MapPin[];
  sub_sites?: { items: SubSiteRow[]; pagination: Pag };
  attendances?: { items: AttendanceItem[]; pagination: Pag };
  spot_checks?: { items: SpotItem[]; pagination: Pag };
}

const ClientLocationOverviewDetail = () => {
  const { clientLocationId } = useParams();
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const { Get, DownloadFile, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, pageBg } = useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [exporting, setExporting] = useState(false);
  const [data, setData] = useState<LocationDetailPayload | null>(null);
  const [openMain, setOpenMain] = useState(true);
  const [openSub, setOpenSub] = useState(true);
  const [openAtt, setOpenAtt] = useState(true);
  const [openSpot, setOpenSpot] = useState(true);

  const id = Number(clientLocationId);

  const subPage = useMemo(() => {
    const n = parseInt(String(searchParams.get("sub_sites_page") || "1"), 10);
    return Number.isFinite(n) && n >= 1 ? n : 1;
  }, [searchParams]);
  const attPage = useMemo(() => {
    const n = parseInt(String(searchParams.get("attendance_page") || "1"), 10);
    return Number.isFinite(n) && n >= 1 ? n : 1;
  }, [searchParams]);
  const spotPage = useMemo(() => {
    const n = parseInt(String(searchParams.get("spot_page") || "1"), 10);
    return Number.isFinite(n) && n >= 1 ? n : 1;
  }, [searchParams]);

  const dateFromFilter = useMemo(() => {
    const s = searchParams.get("date_from");
    if (s && isValidYmd(s)) return s;
    return null;
  }, [searchParams]);
  const dateToFilter = useMemo(() => {
    const s = searchParams.get("date_to");
    if (s && isValidYmd(s)) return s;
    return null;
  }, [searchParams]);

  const setDateRange = useCallback(
    (from: string | null, to: string | null) => {
      if (from && to && from > to) {
        AddAlert("วันที่สิ้นสุดต้องไม่ก่อนวันที่เริ่ม", "warning");
        return;
      }
      setSearchParams(
        (prev) => {
          const p = new URLSearchParams(prev);
          p.set("attendance_page", "1");
          p.set("spot_page", "1");
          if (from) p.set("date_from", from);
          else p.delete("date_from");
          if (to) p.set("date_to", to);
          else p.delete("date_to");
          return p;
        },
        { replace: true }
      );
    },
    [AddAlert, setSearchParams]
  );

  const setPages = useCallback(
    (next: { s?: number; a?: number; sp?: number }) => {
      setSearchParams(
        (prev) => {
          const p = new URLSearchParams(prev);
          if (next.s !== undefined) p.set("sub_sites_page", String(next.s));
          if (next.a !== undefined) p.set("attendance_page", String(next.a));
          if (next.sp !== undefined) p.set("spot_page", String(next.sp));
          return p;
        },
        { replace: true }
      );
    },
    [setSearchParams]
  );

  const load = useCallback(async () => {
    if (!Number.isFinite(id) || id < 1) return;
    setLoading(true);
    try {
      const qs = new URLSearchParams({
        sub_sites_page: String(subPage),
        attendance_page: String(attPage),
        spot_page: String(spotPage),
      });
      if (dateFromFilter) qs.set("date_from", dateFromFilter);
      if (dateToFilter) qs.set("date_to", dateToFilter);
      const res = await Get(`client-portal/location-sites/${id}?${qs}`);
      if (res?.data?.status === "success" && res?.data?.data) {
        setData(res.data.data as LocationDetailPayload);
      } else {
        setData(null);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setData(null);
    } finally {
      setLoading(false);
    }
  }, [AddAlert, ErrorResponse, Get, id, subPage, attPage, spotPage, dateFromFilter, dateToFilter]);

  useEffect(() => {
    if (!Number.isFinite(id) || id < 1) {
      AddAlert("รหัสไซต์ไม่ถูกต้อง", "error");
    }
  }, [id, AddAlert]);

  useEffect(() => {
    if (!Number.isFinite(id) || id < 1) {
      return;
    }
    void load();
  }, [id, subPage, attPage, spotPage, dateFromFilter, dateToFilter, load]);

  const downloadLocationExcel = useCallback(
    async (dateScope: "query" | "all") => {
      if (!Number.isFinite(id) || id < 1) {
        return;
      }
      setExporting(true);
      try {
        const qs = new URLSearchParams({ date_scope: dateScope });
        if (dateScope === "query") {
          if (dateFromFilter) qs.set("date_from", dateFromFilter);
          if (dateToFilter) qs.set("date_to", dateToFilter);
        }
        const res = await DownloadFile(
          `client-portal/location-sites/${id}/export-excel?${qs.toString()}`
        );
        const status = res?.status ?? 0;
        if (status < 200 || status >= 300) {
          const text = await (res.data as Blob).text();
          try {
            const j = JSON.parse(text) as { message?: string };
            AddAlert(j?.message || "ส่งออกไม่สำเร็จ", "error");
          } catch {
            AddAlert("ส่งออกไม่สำเร็จ", "error");
          }
          return;
        }
        const blob = res.data as Blob;
        const cd = (res.headers?.["content-disposition"] || res.headers?.["Content-Disposition"]) as
          | string
          | undefined;
        let filename = `client-portal-site-${id}-${dateScope === "all" ? "all-dates" : "by-date"}.xlsx`;
        if (cd) {
          const m =
            /filename\*=UTF-8''([^;\n]+)/i.exec(cd) ||
            /filename="([^"]+)"/i.exec(cd) ||
            /filename=([^;\n]+)/i.exec(cd);
          if (m?.[1]) {
            try {
              filename = decodeURIComponent(m[1].trim().replace(/['"]/g, ""));
            } catch {
              filename = m[1].trim();
            }
          }
        }
        const url = URL.createObjectURL(blob);
        const a = document.createElement("a");
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
        AddAlert("ดาวน์โหลดไฟล์ Excel แล้ว", "success");
      } catch (e) {
        AddAlert(ErrorResponse(e), "error");
      } finally {
        setExporting(false);
      }
    },
    [AddAlert, ErrorResponse, DownloadFile, id, dateFromFilter, dateToFilter]
  );

  const loc = data?.location;
  const pz = data?.parameter_zone;
  const pins = (data?.map_pins || []) as MapPin[];

  const subPag: Pag | undefined = data?.sub_sites?.pagination;
  const attPag: Pag | undefined = data?.attendances?.pagination;
  const spotPag: Pag | undefined = data?.spot_checks?.pagination;

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_OVERVIEW_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={true}
      showBottomNav={true}
      homePath={CLIENT_OVERVIEW_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{
        pt: 0,
        pb: 10,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        px: 0,
      }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 2, pb: 10 }}>
        <Button
          size="small"
          startIcon={<ChevronLeft />}
          onClick={() => navigate(CLIENT_OVERVIEW_PATH)}
          sx={{ mb: 1, mt: 1, textTransform: "none", fontWeight: 600, color: "text.secondary" }}
        >
          กลับภาพรวม
        </Button>
        <Typography variant="h5" fontWeight={800} sx={{ color: labelColor, mb: 2, display: "flex", alignItems: "center", gap: 1 }}>
          <CorporateFare fontSize="medium" color="primary" /> รายละเอียดไซต์
        </Typography>

        <Card elevation={0} sx={{ p: 2, mb: 3, borderRadius: 3, border: "1px solid", borderColor: "divider", boxShadow: "0 4px 12px rgba(0,0,0,0.03)" }}>
          <Typography variant="subtitle2" fontWeight={700} sx={{ mb: 1.5, display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
            <FilterList fontSize="small" color="primary" />
            ตัวกรองประวัติ
          </Typography>
          <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1.5, alignItems: "center" }}>
            <Box sx={{ display: "flex", gap: 1.5, flexGrow: 1, width: "100%" }}>
              <TextField
                type="date"
                size="small"
                label="ตั้งแต่"
                value={dateFromFilter ?? ""}
                onChange={(e) => {
                  const v = e.target.value;
                  if (!v) setDateRange(null, dateToFilter);
                  else if (isValidYmd(v)) setDateRange(v, dateToFilter);
                }}
                InputLabelProps={{ shrink: true }}
                InputProps={{ sx: { borderRadius: 2 } }}
                sx={{ flexGrow: 1 }}
              />
              <TextField
                type="date"
                size="small"
                label="ถึง"
                value={dateToFilter ?? ""}
                onChange={(e) => {
                  const v = e.target.value;
                  if (!v) setDateRange(dateFromFilter, null);
                  else if (isValidYmd(v)) setDateRange(dateFromFilter, v);
                }}
                InputLabelProps={{ shrink: true }}
                InputProps={{ sx: { borderRadius: 2 } }}
                sx={{ flexGrow: 1 }}
              />
            </Box>
            <Box sx={{ display: "flex", gap: 1, width: "100%", overflowX: "auto", pb: 0.5 }}>
              <Button
                variant={dateFromFilter === todayYmd() && dateToFilter === todayYmd() ? "contained" : "outlined"}
                size="small"
                onClick={() => setDateRange(todayYmd(), todayYmd())}
                disabled={loading || exporting}
                sx={{ borderRadius: 2, textTransform: "none", flexShrink: 0, boxShadow: "none" }}
              >
                วันนี้
              </Button>
              <Button
                variant={dateFromFilter === firstDayOfCurrentMonthYmd() && dateToFilter === todayYmd() ? "contained" : "outlined"}
                size="small"
                onClick={() => setDateRange(firstDayOfCurrentMonthYmd(), todayYmd())}
                disabled={loading || exporting}
                sx={{ borderRadius: 2, textTransform: "none", flexShrink: 0, boxShadow: "none" }}
              >
                เดือนนี้
              </Button>
              <Button
                variant={!dateFromFilter && !dateToFilter ? "contained" : "outlined"}
                size="small"
                onClick={() => setDateRange(null, null)}
                disabled={loading || exporting}
                sx={{ borderRadius: 2, textTransform: "none", flexShrink: 0, boxShadow: "none" }}
              >
                ทั้งหมด
              </Button>
            </Box>
          </Box>
          <Divider sx={{ my: 1.5 }} />
          <Typography variant="caption" color="text.secondary" display="block" sx={{ mb: 1 }}>
            ส่งออก Excel: สรุป, จุดย่อย, ประวัติเข้างาน, ประวัติเช็คจุด (รายการเต็มตามตัวกรองหรือทั้งหมด)
          </Typography>
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1 }}>
            <Button
              variant="outlined"
              size="small"
              startIcon={<FileDownload />}
              onClick={() => void downloadLocationExcel("query")}
              disabled={loading || exporting}
              sx={{ borderRadius: 2, textTransform: "none", justifyContent: "flex-start" }}
            >
              ตามตัวกรองวันที่ด้านบน
            </Button>
            <Button
              variant="outlined"
              size="small"
              color="secondary"
              startIcon={<FileDownload />}
              onClick={() => void downloadLocationExcel("all")}
              disabled={loading || exporting}
              sx={{ borderRadius: 2, textTransform: "none", justifyContent: "flex-start" }}
            >
              ทุกรายการ (ไม่กรองวันที่)
            </Button>
          </Box>
        </Card>

        {loading && (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} thickness={4} />
          </Box>
        )}

        {!loading && !data && (
          <Box sx={{ textAlign: "center", py: 4 }}>
            <Typography variant="body1" color="text.secondary">
              ไม่พบข้อมูลไซต์ หรือท่านไม่มีสิทธิ์ดูไซต์นี้
            </Typography>
          </Box>
        )}

        {!loading && data && loc && (
          <>
            <Card elevation={0} sx={{ p: 2.5, mb: 3, borderRadius: 3, bgcolor: "primary.main", color: "white", boxShadow: "0 8px 24px rgba(0,0,0,0.12)" }}>
              {pz && (
                <Chip
                  label={`โซน: ${pz.name}`}
                  size="small"
                  sx={{ bgcolor: "rgba(255,255,255,0.2)", color: "white", fontWeight: 600, mb: 1.5 }}
                />
              )}
              <Typography variant="h6" fontWeight={800} sx={{ mb: 1 }}>
                {loc.site_name || loc.location || "ไซต์"}
              </Typography>
              {loc.location && (
                <Typography variant="body2" sx={{ display: "flex", alignItems: "flex-start", gap: 0.5, opacity: 0.9 }}>
                  <LocationOn sx={{ fontSize: 18, mt: 0.2 }} /> {loc.location}
                </Typography>
              )}
              {loc.map_url && (
                <Button
                  size="small"
                  variant="contained"
                  startIcon={<MapIcon />}
                  href={mapOrStorageUrl(loc.map_url)}
                  target="_blank"
                  rel="noopener noreferrer"
                  sx={{ mt: 2, bgcolor: "white", color: "primary.main", "&:hover": { bgcolor: "grey.100" }, borderRadius: 2, fontWeight: 700 }}
                >
                  เปิดใน Google Maps
                </Button>
              )}
            </Card>

            {pins.length > 0 && (
              <Card elevation={0} sx={{ p: 2, mb: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", bgcolor: "grey.50" }}>
                <Typography fontWeight={700} sx={{ mb: 1.5, display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                  <Room fontSize="small" color="error" /> จุดบนแผนที่ ({pins.length})
                </Typography>
                <Box sx={{ display: "flex", flexDirection: "column", gap: 1 }}>
                  {pins.slice(0, 6).map((p, i) => (
                    <Box key={i} sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                      <Box sx={{ width: 6, height: 6, borderRadius: "50%", bgcolor: "primary.main" }} />
                      <Typography variant="body2" color="text.secondary">
                        <Typography component="span" fontWeight={600} color="text.primary">{p.title || p.label}</Typography>
                        {p.kind ? ` · ${p.kind}` : ""}
                      </Typography>
                    </Box>
                  ))}
                  {pins.length > 6 && (
                    <Typography variant="caption" color="text.secondary" sx={{ mt: 0.5, pl: 2 }}>
                      และอีก {pins.length - 6} จุด
                    </Typography>
                  )}
                </Box>
              </Card>
            )}

            <Card elevation={0} sx={{ mb: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", overflow: "hidden", boxShadow: "0 2px 8px rgba(0,0,0,0.02)" }}>
              <Box
                onClick={() => setOpenMain((v) => !v)}
                role="button"
                sx={{ p: 2, display: "flex", justifyContent: "space-between", alignItems: "center", cursor: "pointer", bgcolor: openMain ? "grey.50" : "transparent" }}
              >
                <Typography fontWeight={700} sx={{ display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                  <CorporateFare color="primary" fontSize="small" /> ไซต์หลัก (เช็คอิน)
                </Typography>
                {openMain ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openMain}>
                <Divider />
                <Box sx={{ p: 2, pt: 2 }}>
                  <Box sx={{ p: 2, bgcolor: "grey.50", borderRadius: 2, mb: 2 }}>
                    <Typography variant="body2" sx={{ whiteSpace: "pre-wrap", color: "text.primary" }}>
                      {loc.site_instruction
                        ? String(loc.site_instruction).replace(/<[^>]+>/g, "")
                        : "ไม่มีคำอธิบาย"}
                    </Typography>
                  </Box>
                  <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1 }}>
                    <Chip size="small" icon={<LocationOn sx={{ fontSize: "14px !important" }} />} label={`Lat: ${loc.latitude ?? "—"}`} variant="outlined" />
                    <Chip size="small" icon={<LocationOn sx={{ fontSize: "14px !important" }} />} label={`Lng: ${loc.longitude ?? "—"}`} variant="outlined" />
                    <Chip size="small" icon={<Room sx={{ fontSize: "14px !important" }} />} label={`รัศมี: ${loc.radius ?? "—"} ม.`} variant="outlined" />
                  </Box>
                </Box>
              </Collapse>
            </Card>

            <Card elevation={0} sx={{ mb: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", overflow: "hidden", boxShadow: "0 2px 8px rgba(0,0,0,0.02)" }}>
              <Box
                onClick={() => setOpenSub((v) => !v)}
                role="button"
                sx={{ p: 2, display: "flex", justifyContent: "space-between", alignItems: "center", cursor: "pointer", bgcolor: openSub ? "grey.50" : "transparent" }}
              >
                <Typography component="div" fontWeight={700} sx={{ display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                  <Room color="primary" fontSize="small" /> จุดย่อย / จุดตรวจ
                  {subPag ? <Chip size="small" label={subPag.total} sx={{ height: 20, fontSize: "0.7rem", fontWeight: 700 }} color="primary" /> : null}
                </Typography>
                {openSub ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openSub}>
                <Divider />
                <Box sx={{ p: 2 }}>
                  {(data.sub_sites?.items || []).map((s, idx) => (
                    <Card key={idx} variant="outlined" sx={{ p: 1.5, mb: 1, borderRadius: 2, borderColor: "grey.200", display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                      <Typography fontWeight={600} sx={{ fontSize: "0.95rem" }}>{s.sub_site_name || "จุดย่อย"}</Typography>
                      {s.map_url && (
                        <Button
                          size="small"
                          variant="outlined"
                          startIcon={<MapIcon />}
                          href={mapOrStorageUrl(s.map_url)}
                          target="_blank"
                          rel="noopener noreferrer"
                          sx={{ borderRadius: 2, textTransform: "none" }}
                        >
                          แผนที่
                        </Button>
                      )}
                    </Card>
                  ))}
                  {subPag && subPag.last_page > 1 && (
                    <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", mt: 2, gap: 2 }}>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={subPag.current_page <= 1} onClick={() => setPages({ s: subPag.current_page - 1 })}>
                        ก่อนหน้า
                      </Button>
                      <Typography variant="caption" fontWeight={600} color="text.secondary">
                        {subPag.current_page} / {subPag.last_page}
                      </Typography>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={subPag.current_page >= subPag.last_page} onClick={() => setPages({ s: subPag.current_page + 1 })}>
                        ถัดไป
                      </Button>
                    </Box>
                  )}
                </Box>
              </Collapse>
            </Card>

            <Card elevation={0} sx={{ mb: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", overflow: "hidden", boxShadow: "0 2px 8px rgba(0,0,0,0.02)" }}>
              <Box
                onClick={() => setOpenAtt((v) => !v)}
                role="button"
                sx={{ p: 2, display: "flex", justifyContent: "space-between", alignItems: "center", cursor: "pointer", bgcolor: openAtt ? "grey.50" : "transparent" }}
              >
                <Typography component="div" fontWeight={700} sx={{ display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                  <AccessTime color="primary" fontSize="small" /> ประวัติการเข้างาน
                  {attPag ? <Chip size="small" label={attPag.total} sx={{ height: 20, fontSize: "0.7rem", fontWeight: 700 }} color="primary" /> : null}
                </Typography>
                {openAtt ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openAtt}>
                <Divider />
                <Box sx={{ p: 2 }}>
                  {(!data.attendances?.items || data.attendances.items.length === 0) && (
                    <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 2 }}>ไม่มีประวัติการเข้างานในช่วงที่เลือก</Typography>
                  )}
                  {(data.attendances?.items || []).map((a) => (
                    <Card
                      key={a.id}
                      variant="outlined"
                      sx={{ p: 1.5, mb: 1.5, borderRadius: 2, cursor: "pointer", borderColor: "grey.200", "&:hover": { borderColor: "primary.main", bgcolor: "primary.50" }, transition: "all 0.2s" }}
                      onClick={() => navigate(`${CLIENT_ATTENDANCES_PATH}/${a.id}`)}
                    >
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                        <Box>
                          <Typography fontWeight={700} sx={{ color: labelColor }}>{a.guard_name}</Typography>
                          <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.5 }}>
                            <AccessTime sx={{ fontSize: 14 }} /> {a.date} | {a.start_time} – {a.end_time}
                          </Typography>
                        </Box>
                        <ChevronRight color="action" />
                      </Box>
                    </Card>
                  ))}
                  {attPag && attPag.last_page > 1 && (
                    <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", gap: 2, mt: 2 }}>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={attPag.current_page <= 1} onClick={() => setPages({ a: attPag.current_page - 1 })}>ก่อนหน้า</Button>
                      <Typography variant="caption" fontWeight={600} color="text.secondary">{attPag.current_page} / {attPag.last_page}</Typography>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={attPag.current_page >= attPag.last_page} onClick={() => setPages({ a: attPag.current_page + 1 })}>ถัดไป</Button>
                    </Box>
                  )}
                </Box>
              </Collapse>
            </Card>

            <Card elevation={0} sx={{ borderRadius: 3, border: "1px solid", borderColor: "divider", overflow: "hidden", boxShadow: "0 2px 8px rgba(0,0,0,0.02)" }}>
              <Box
                onClick={() => setOpenSpot((v) => !v)}
                role="button"
                sx={{ p: 2, display: "flex", justifyContent: "space-between", alignItems: "center", cursor: "pointer", bgcolor: openSpot ? "grey.50" : "transparent" }}
              >
                <Typography component="div" fontWeight={700} sx={{ display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                  <FactCheck color="primary" fontSize="small" /> ประวัติเช็คจุด
                  {spotPag ? <Chip size="small" label={spotPag.total} sx={{ height: 20, fontSize: "0.7rem", fontWeight: 700 }} color="primary" /> : null}
                </Typography>
                {openSpot ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openSpot}>
                <Divider />
                <Box sx={{ p: 2 }}>
                  {(!data.spot_checks?.items || data.spot_checks.items.length === 0) && (
                    <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 2 }}>ไม่มีประวัติเช็คจุดในช่วงที่เลือก</Typography>
                  )}
                  {(data.spot_checks?.items || []).map((sc) => {
                    const spotDate = sc.navigate?.date || "";
                    const locIdForNav = sc.navigate?.client_location_id ?? id;
                    const canOpenDetail = Boolean(spotDate && locIdForNav);
                    const q = new URLSearchParams({
                      client_location_id: String(locIdForNav),
                      date: spotDate,
                    });
                    return (
                      <Card key={sc.id} variant="outlined" sx={{ p: 1.5, mb: 1.5, borderRadius: 2, borderColor: "grey.200" }}>
                        <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                          <Box sx={{ flex: 1, minWidth: 0 }}>
                            <Typography fontWeight={700} sx={{ fontSize: "0.95rem", mb: 0.5 }} noWrap>
                              {sc.guard_name}
                            </Typography>
                            <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                              <Room sx={{ fontSize: 14 }} /> {sc.checkpoint_label}
                            </Typography>
                          </Box>
                          <Button
                            size="small"
                            variant="outlined"
                            color="primary"
                            disabled={!canOpenDetail}
                            sx={{ borderRadius: 2, textTransform: "none", minWidth: "80px", boxShadow: "none" }}
                            onClick={() => navigate(`${CLIENT_SPOT_CHECK_DETAIL_PATH}?${q.toString()}`)}
                          >
                            ดูข้อมูล
                          </Button>
                        </Box>
                      </Card>
                    );
                  })}
                  {spotPag && spotPag.last_page > 1 && (
                    <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", gap: 2, mt: 2 }}>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={spotPag.current_page <= 1} onClick={() => setPages({ sp: spotPag.current_page - 1 })}>ก่อนหน้า</Button>
                      <Typography variant="caption" fontWeight={600} color="text.secondary">{spotPag.current_page} / {spotPag.last_page}</Typography>
                      <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={spotPag.current_page >= spotPag.last_page} onClick={() => setPages({ sp: spotPag.current_page + 1 })}>ถัดไป</Button>
                    </Box>
                  )}
                </Box>
              </Collapse>
            </Card>
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientLocationOverviewDetail;
