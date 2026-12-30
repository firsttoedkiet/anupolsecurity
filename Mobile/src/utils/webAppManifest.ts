/** เลือก manifest ให้ตรงกับหน้าที่เปิด เพื่อให้ “เพิ่มหน้าจอหลัก” เปิดลิงก์ถูกต้อง */
function manifestHrefForPath(pathname: string): string {
  if (pathname.includes("/mobile/guard") || pathname.startsWith("/driver")) {
    return "/site-guard.webmanifest";
  }
  if (pathname === "/mobile" || pathname.startsWith("/mobile/")) {
    return "/site-employee.webmanifest";
  }
  return "/site.webmanifest";
}

export function syncWebAppManifest(pathname: string): void {
  // แอปอาจอยู่ใต้โฟลเดอร์ย่อย เช่น /mobile/ บน Dev
  const href = import.meta.env.BASE_URL.replace(/\/$/, "") + manifestHrefForPath(pathname);
  let link = document.querySelector<HTMLLinkElement>('link[rel="manifest"]');
  if (!link) {
    link = document.createElement("link");
    link.rel = "manifest";
    document.head.appendChild(link);
  }
  if (link.getAttribute("href") !== href) {
    link.setAttribute("href", href);
  }
}
