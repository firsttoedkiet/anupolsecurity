import { getLaravelPublicBaseUrl } from "./laravelPublicBaseUrl";

/**
 * แปลง URL ที่ Laravel สร้างจาก APP_URL (เช่น http://localhost ไม่มีพอร์ต)
 * ให้ใช้ origin เดียวกับ VITE_HOST / VITE_PATH ที่ Mobile เรียก API จริง
 * แก้กรณีรูป/ไฟล์ชี้ไปที่ localhost:80 แล้ว net::ERR_CONNECTION_REFUSED
 */
export function resolveMediaUrl(url: string | null | undefined): string {
  if (url == null || url === "") {
    return "";
  }
  const apiHost = (import.meta.env.VITE_HOST as string | undefined)?.trim() || "";
  const publicBase = getLaravelPublicBaseUrl();
  const baseForOrigin = apiHost || publicBase;
  if (!baseForOrigin) {
    return url;
  }
  try {
    const parsed = new URL(url);
    if (parsed.hostname === "localhost" || parsed.hostname === "127.0.0.1") {
      const base = new URL(baseForOrigin.endsWith("/") ? baseForOrigin.replace(/\/$/, "") : baseForOrigin);
      return `${base.origin}${parsed.pathname}${parsed.search}${parsed.hash}`;
    }
  } catch {
    if (url.startsWith("/")) {
      const base = publicBase || apiHost;
      if (!base) return url;
      return `${base.replace(/\/$/, "")}${url}`;
    }
  }
  return url;
}
