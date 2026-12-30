/**
 * Role ที่ใช้แอปฝั่งพนักงาน (/mobile/guard/login → /mobile/home)
 * ไม่รวม security guard — ให้ใช้หน้าเข้าสู่ระบบยามแทน
 */
const ALLOWED_EMPLOYEE_MOBILE_ROLES = new Set([
  "super admin",
  "owner",
  "ceo",
  "manager",
  "finance",
  "marketing",
  "marketing manager",
  "team leader",
  "purchasing",
  "resource",
  "resources",
  "warehouse head",
  "operations",
  "hr",
  "hr(golf)",
  "hr (golf)",
  "hr(tip)",
  "hr (tip)",
  "it(hr)",
  "it (hr)",
  "patrol",
  // ค่าที่ระบบเคยใช้ในแอป
  "employee",
  "employee-admin",
  "maid",
  "trainer/consultant",
]);

export function normalizePortalRole(role: string | undefined | null): string {
  if (!role || typeof role !== "string") return "";
  return role.trim().toLowerCase().replace(/_/g, " ");
}

export function isSecurityGuardPortalRole(role: string | undefined | null): boolean {
  const n = normalizePortalRole(role);
  return n === "security guard";
}

/** พอร์ทัลลูกค้า (Mobile/src/Client) — login ผ่านหน้าเดียวกับรปภ. โดยแยก redirect */
export function isClientPortalRole(role: string | undefined | null): boolean {
  return normalizePortalRole(role) === "client";
}

/** พนักงานสำนักงานหลัก — แถบล่างโปรไฟล์ต้องไป /profile ไม่ใช่พอร์ทัลรปภ. */
const OFFICE_MAIN_STAFF_PORTAL_ROLES = new Set([
  "owner",
  "ceo",
  "manager",
  "hr",
  "hr(golf)",
  "hr (golf)",
  "hr(tip)",
  "hr (tip)",
  "it(hr)",
  "it (hr)",
  "operations",
  "resource",
  "resources",
  "warehouse head",
  "purchasing",
  "marketing",
  "marketing manager",
  "team leader",
  "finance",
  "employee",
  "employee-admin",
  "maid",
  "trainer/consultant",
]);

export function isOfficeMainStaffPortalRole(role: string | undefined | null): boolean {
  const n = normalizePortalRole(role);
  return n !== "" && OFFICE_MAIN_STAFF_PORTAL_ROLES.has(n);
}

export function isEmployeePortalAllowedRole(role: string | undefined | null): boolean {
  const n = normalizePortalRole(role);
  if (!n) return false;
  if (isSecurityGuardPortalRole(role)) return false;
  return ALLOWED_EMPLOYEE_MOBILE_ROLES.has(n);
}
