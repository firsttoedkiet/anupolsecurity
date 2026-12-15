/**
 * หน้าแรกพนักงานต้องอยู่ใต้ /mobile/*
 * เพราะ Laravel มี GET /home = แดชบอร์ดเว็บ (Blade) — ถ้าใช้ /home จะไม่ใช่ SPA
 */
export const EMPLOYEE_HOME_PATH = "/mobile/home";

/** อบรมออนไลน์ (LMS) — ใต้ /employee/training ให้สอดคล้อง route พนักงาน */
export const EMPLOYEE_TRAINING_LIST_PATH = "/employee/training";

/** แจ้งวันหยุด (เจ้าหน้าที่ / staff ที่มอบหมายได้) */
export const EMPLOYEE_DAY_OFF_BASE_PATH = "/employee/day-off";
export const EMPLOYEE_DAY_OFF_HISTORY_PATH = `${EMPLOYEE_DAY_OFF_BASE_PATH}/history`;
export const EMPLOYEE_DAY_OFF_FORM_PATH = `${EMPLOYEE_DAY_OFF_BASE_PATH}/form`;
export const employeeDayOffEditPath = (id: string | number): string =>
  `${EMPLOYEE_DAY_OFF_BASE_PATH}/edit/${id}`;

/** ใบลา (พนักงานออฟฟิศ — ยื่น/ประวัติ) */
export const EMPLOYEE_LEAVE_BASE_PATH = "/employee/leave";
export const EMPLOYEE_LEAVE_FORM_PATH = `${EMPLOYEE_LEAVE_BASE_PATH}/form`;
export const EMPLOYEE_LEAVE_HISTORY_PATH = `${EMPLOYEE_LEAVE_BASE_PATH}/history`;
export const EMPLOYEE_LEAVE_MANAGEMENT_PATH = "/leave-management";
