/**
 * เส้นทางแอปรปภ. ต้องอยู่ใต้ /mobile/* ให้ Laravel เสิร์ฟ index.html
 * (ไม่ใช้ /driver/home หรือ /driver/profile — ไม่มี Route ตรงกันใน App)
 */
export const GUARD_HOME_PATH = "/mobile/guard/home";
export const GUARD_PROFILE_PATH = "/mobile/guard/profile";

/** ประวัติเข้างาน (bottom nav: ประวัติ) */
export const GUARD_ATTENDANCE_HISTORY_PATH = "/mobile/guard/attendance";
export const GUARD_ATTENDANCE_DETAIL_PATH = (id: string | number): string =>
  `${GUARD_ATTENDANCE_HISTORY_PATH}/${id}`;

/** ประวัติสายตรวจ (bottom nav: ประวัติ — ผู้ใช้สายตรวจ) */
export const GUARD_PATROL_HISTORY_PATH = "/mobile/guard/patrol-history";
export const GUARD_PATROL_HISTORY_DETAIL_PATH = (date: string): string =>
  `${GUARD_PATROL_HISTORY_PATH}/${date}`;

/** ประกาศ / ข้อความ (bottom nav: ข้อความ) */
export const GUARD_ANNOUNCEMENTS_PATH = "/mobile/guard/announcements";
export const GUARD_ANNOUNCEMENT_DETAIL_PATH = (id: string | number): string =>
  `/mobile/guard/announcement/${id}`;

/** อบรมออนไลน์ (LMS) — ใต้ /driver/training ให้สอดคล้อง route แอปรปภ. */
export const GUARD_TRAINING_LIST_PATH = "/driver/training";
