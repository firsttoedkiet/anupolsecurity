/** บทบาทที่รับมอบมาชั่วคราว (Feedback #22) เซิร์ฟเวอร์ส่งมาเฉพาะรายการที่มีผลอยู่ */
export interface ActiveDelegation {
  id: number;
  delegator_name: string;
  role_name: string;
  starts_at: string;
  ends_at: string;
}

interface AuthLike {
  role?: string;
  user?: unknown;
}

/** เปิดแอปค้างไว้จนหมดเวลา ต้องไม่แสดงบทบาทนั้นต่อ */
export function activeDelegations(auth: AuthLike | undefined | null): ActiveDelegation[] {
  const list = (auth?.user as { active_delegations?: ActiveDelegation[] } | undefined)?.active_delegations;
  return Array.isArray(list) ? list.filter((d) => new Date(d.ends_at).getTime() > Date.now()) : [];
}

/** เจ้าของหรือผู้จัดการ ทั้งบทบาทของตัวเองและที่รับมอบ ใช้เปิดปุ่มเท่านั้น เซิร์ฟเวอร์ตรวจซ้ำเสมอ */
export function actsAsOwnerOrManager(auth: AuthLike | undefined | null): boolean {
  return [auth?.role, ...activeDelegations(auth).map((d) => d.role_name)].some((name) =>
    ["owner", "manager"].includes(name?.trim().toLowerCase() ?? "")
  );
}
