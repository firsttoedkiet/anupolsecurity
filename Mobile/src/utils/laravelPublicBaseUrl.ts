/**
 * ฐาน URL ของ Laravel สำหรับไฟล์ใต้ public (เช่น /storage/...)
 * VITE_PATH มักเป็น http://host/api — ต้องตัด /api ออกก่อนต่อ path รูป
 */
export function getLaravelPublicBaseUrl(): string {
  const host = (import.meta.env.VITE_HOST as string | undefined)?.trim() ?? "";
  const path = (import.meta.env.VITE_PATH as string | undefined)?.trim() ?? "";
  const raw = host || path;
  if (!raw) return "";
  return raw.replace(/\/api\/?$/i, "").replace(/\/$/, "");
}

/**
 * แก้ URL แบบเต็มที่ API/APP_URL สร้างผิด (เช่น http://localhost/storage/... ไม่มีพอร์ต)
 * ให้ต่อ path เดิมกับฐานจาก VITE แทน (เช่น http://localhost:8000)
 */
export function resolveLaravelFileUrl(maybeUrl: string): string {
  if (!maybeUrl) return "";
  if (!maybeUrl.startsWith("http://") && !maybeUrl.startsWith("https://")) {
    return maybeUrl;
  }
  const base = getLaravelPublicBaseUrl();
  if (!base) return maybeUrl;
  let u: URL;
  try {
    u = new URL(maybeUrl);
  } catch {
    return maybeUrl;
  }
  const pathname = u.pathname;
  if (!pathname.startsWith("/storage/") && !pathname.startsWith("/upload/")) {
    return maybeUrl;
  }
  const h = u.hostname;
  if (h !== "localhost" && h !== "127.0.0.1") {
    return maybeUrl;
  }
  // http://localhost/... โดยไม่ระบุพอร์ต → มักหมายถึงพอร์ต 80 ว่าง; ฝั่ง dev Laravel มักอยู่ :8000
  const hasExplicitPort = u.port !== "" && u.port !== "80";
  if (hasExplicitPort) {
    return maybeUrl;
  }
  return `${base.replace(/\/$/, "")}${pathname}${u.search}`;
}
