import {
  Box,
  Typography,
  Card,
  Button,
  Stack,
  CircularProgress,
  Dialog,
  DialogContent,
  IconButton,
  Chip,
  useTheme,
  Tooltip,
  Alert,
} from "@mui/material";
import {
  InfoOutlined,
  Place,
  FiberManualRecord,
  CameraAlt,
  FlipCameraIos,
  LocationOn,
  EventNote,
  EventBusy,
  ExitToApp,
  GpsFixed,
  Campaign,
  ChevronRight,
  Inventory2,
  ReceiptLong,
  Description,
  Fingerprint,
  ReportProblem,
  Lock,
  AccountBalanceWalletOutlined,
  School,
  Map as MapIcon,
  Gavel,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useRef, useMemo, useCallback } from "react";
import { MainContext, HttpContext } from "@/context/Context";
import { normalizePortalRole } from "@/Employee/employeePortalRoles";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import AppLayout from "@/_layout/Applayout";
import defaultStatusImage from "@/assets/image/image.png";
import defaultMapImage from "@/assets/bg/map-bg.png";
import { drawAttendancePhotoTimestamp } from "@/utils/stampAttendancePhotoTimestamp";
import {
  getCurrentPositionAsync as getDevicePosition,
  GEO_FOR_CHECK_IN,
  GEO_FOR_LIVE,
  getCameraStreamWithFallback,
  cameraErrorMessageThai,
} from "@/utils/deviceCapture";

const DEFAULT_STATUS_IMAGE = defaultStatusImage;
const DEFAULT_MAP_IMAGE = defaultMapImage;
const ALLOWED_RADIUS_METERS = 500;
/** หลังเวลาเลิกกะ (to_time) ยังให้เช็คเอาท์ได้อีก 1 ชม. ก่อนแสดงสถานะล็อก */
const CHECKOUT_GRACE_MS = 60 * 60 * 1000;

/** โทนสีปุ่ม + พื้นหลังการ์ด เข้างาน / ออกงาน ให้แยกจดจำได้ชัด */
type AttendanceActionTone = {
  main: string;
  hover: string;
  label: string;
  shadow: string;
  shadowHover: string;
  disabled: string;
  iconFg: string;
  cardBg: string;
  cardGlow: string;
  captionAccent: string;
  cardShadow: string;
};

const ATTENDANCE_CARD_NEUTRAL = {
  cardBg: "#0a2342",
  cardGlow: "rgba(148,163,184,0.12)",
  captionAccent: "rgba(148,163,184,0.85)",
  cardShadow: "0 10px 40px rgba(10,35,66,0.35)",
} as const;

function resolveAttendanceActionTone(checkedIn: boolean, carryoverCheckout: boolean): AttendanceActionTone {
  if (!checkedIn) {
    return {
      main: "#2ca58d",
      hover: "#248f7a",
      label: "#2ca58d",
      shadow: "rgba(44,165,141,0.4)",
      shadowHover: "rgba(44,165,141,0.5)",
      disabled: "rgba(44,165,141,0.5)",
      iconFg: "#ffffff",
      cardBg: "linear-gradient(145deg, #051525 0%, #0c4a3e 42%, #0a2342 100%)",
      cardGlow: "rgba(44,165,141,0.28)",
      captionAccent: "rgba(52,211,153,0.95)",
      cardShadow: "0 10px 40px rgba(44,165,141,0.3)",
    };
  }
  if (carryoverCheckout) {
    return {
      main: "#f59e0b",
      hover: "#d97706",
      label: "#fbbf24",
      shadow: "rgba(245,158,11,0.45)",
      shadowHover: "rgba(245,158,11,0.55)",
      disabled: "rgba(245,158,11,0.5)",
      iconFg: "#0a2342",
      cardBg: "linear-gradient(145deg, #051525 0%, #78350f 38%, #0a2342 100%)",
      cardGlow: "rgba(245,158,11,0.32)",
      captionAccent: "rgba(251,191,36,0.98)",
      cardShadow: "0 10px 40px rgba(245,158,11,0.3)",
    };
  }
  return {
    main: "#3b82f6",
    hover: "#2563eb",
    label: "#60a5fa",
    shadow: "rgba(59,130,246,0.45)",
    shadowHover: "rgba(59,130,246,0.55)",
    disabled: "rgba(59,130,246,0.5)",
    iconFg: "#ffffff",
    cardBg: "linear-gradient(145deg, #051525 0%, #1d4ed8 38%, #0d2d52 100%)",
    cardGlow: "rgba(59,130,246,0.32)",
    captionAccent: "rgba(147,197,253,0.95)",
    cardShadow: "0 10px 40px rgba(59,130,246,0.35)",
  };
}

function resolvePatrolModalHeaderBg(action: "checkin" | "checkout"): string {
  if (action === "checkin") {
    return "linear-gradient(135deg, #0a2342 0%, rgba(44,165,141,0.35) 100%)";
  }

  return "linear-gradient(135deg, #0a2342 0%, rgba(59,130,246,0.35) 100%)";
}

function resolvePatrolIdleTone(): AttendanceActionTone {
  return {
    main: "rgba(255,255,255,0.2)",
    hover: "rgba(255,255,255,0.25)",
    label: "rgba(255,255,255,0.5)",
    shadow: "transparent",
    shadowHover: "transparent",
    disabled: "rgba(255,255,255,0.12)",
    iconFg: "rgba(255,255,255,0.5)",
    cardBg: ATTENDANCE_CARD_NEUTRAL.cardBg,
    cardGlow: ATTENDANCE_CARD_NEUTRAL.cardGlow,
    captionAccent: ATTENDANCE_CARD_NEUTRAL.captionAccent,
    cardShadow: ATTENDANCE_CARD_NEUTRAL.cardShadow,
  };
}

function resolveModalConfirmTone(
  action: "checkin" | "checkout",
  carryoverCheckout: boolean
): { bg: string; hover: string; shadow: string; shadowHover: string } {
  if (action === "checkin") {
    return {
      bg: "#2ca58d",
      hover: "#248f7a",
      shadow: "rgba(44,165,141,0.35)",
      shadowHover: "rgba(44,165,141,0.4)",
    };
  }
  if (carryoverCheckout) {
    return {
      bg: "#f59e0b",
      hover: "#d97706",
      shadow: "rgba(245,158,11,0.35)",
      shadowHover: "rgba(245,158,11,0.45)",
    };
  }
  return {
    bg: "#3b82f6",
    hover: "#2563eb",
    shadow: "rgba(59,130,246,0.35)",
    shadowHover: "rgba(59,130,246,0.45)",
  };
}

// API ของเมนูเหล่านี้รับเฉพาะ รปภ. สายตรวจกดแล้วจะเจอแต่ข้อความผิดพลาด
const GUARD_ONLY_PATHS = [
  "/driver/resignation/form",
  "/driver/accept-the-debt/history",
  "/driver/incident/form",
  "/driver/check-spot",
];

function isPatrolMobileUser(
  user: { is_patrol_role?: boolean; role?: string; type?: string } | undefined | null
): boolean {
  if (!user) return false;
  if (user.is_patrol_role === true) return true;
  return normalizePortalRole(user.role ?? user.type) === "patrol";
}

function getDistanceMeters(
  lat1: number,
  lng1: number,
  lat2: number,
  lng2: number
): number {
  const R = 6371000;
  const toRad = (deg: number) => (deg * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function pickNearestPatrolMainSite(
  sites: { id: number; latitude: number | null; longitude: number | null }[],
  pos: { latitude: number; longitude: number } | null
): number | null {
  if (!sites.length) return null;
  if (!pos) return sites[0].id;
  let bestId = sites[0].id;
  let bestDist = Number.POSITIVE_INFINITY;
  let anyWithCoords = false;
  for (const s of sites) {
    if (s.latitude == null || s.longitude == null) continue;
    anyWithCoords = true;
    const d = getDistanceMeters(pos.latitude, pos.longitude, s.latitude, s.longitude);
    if (d < bestDist) {
      bestDist = d;
      bestId = s.id;
    }
  }
  if (!anyWithCoords) return sites[0].id;
  return bestId;
}

function getStaticMapUrl(lat: number, lng: number, zoom = 15): string {
  const n = Math.pow(2, zoom);
  const x = Math.floor(((lng + 180) / 360) * n);
  const y = Math.floor(
    ((1 -
      Math.log(
        Math.tan((lat * Math.PI) / 180) + 1 / Math.cos((lat * Math.PI) / 180)
      ) /
        Math.PI) /
      2) *
      n
  );
  return `https://tile.openstreetmap.org/${zoom}/${x}/${y}.png`;
}

interface ScheduleItem {
  id: number;
  start_date: string;
  end_date: string;
  notes?: string;
  client_name?: string;
  client_phone?: string;
  location_image_url?: string | null;
  site_name?: string;
  location_name?: string;
  site_instruction?: string;
  latitude?: number | null;
  longitude?: number | null;
  duty_name?: string;
  average_hour_per_day?: number;
  duty_company?: string;
  from_time?: string;
  to_time?: string;
}

interface NoteItem {
  id: number;
  title: string;
  type?: "urgent" | "announcement";
  description: string;
  attachment?: string;
  attachment_url?: string | null;
  image_url?: string | null;
  created_at?: string;
  updated_at?: string;
}

const NOTE_TYPE_LABELS: Record<string, string> = {
  urgent: "แจ้งเตือนด่วน",
  announcement: "ประกาศ",
};

function getNoteTypeLabel(type?: string): string {
  return type && NOTE_TYPE_LABELS[type] ? NOTE_TYPE_LABELS[type] : NOTE_TYPE_LABELS.announcement;
}

interface PatrolMobileSite {
  id: number;
  label: string;
  latitude: number | null;
  longitude: number | null;
  radius: number | null;
}

interface PatrolActiveVisit {
  patrol_work_visit_id: number;
  client_location_id: number;
  site_label: string;
  check_in_at: string | null;
  site_latitude: number | null;
  site_longitude: number | null;
  site_radius: number | null;
}

interface PatrolTodayAssignment {
  id: number;
  start_date: string | null;
  end_date: string | null;
  notes: string | null;
  accepted_at: string | null;
  needs_accept: boolean;
}

interface PatrolTodayPayload {
  eligible: boolean;
  date: string;
  sites: PatrolMobileSite[];
  active_visit: PatrolActiveVisit | null;
  /** true = จำกัดไซต์ตามมอบหมาย + geofence บนเซิร์ฟเวอร์; false = ยืดหยุ่น */
  strict_main_site: boolean;
  assignments: PatrolTodayAssignment[];
}

function formatThaiDateYmd(ymd: string): string {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return ymd;
  const [y, m, d] = ymd.split("-").map(Number);
  return new Date(y, m - 1, d).toLocaleDateString("th-TH", {
    day: "numeric",
    month: "short",
    year: "numeric",
  });
}

/** เวลาสิ้นสุดกะ (วันที่ + to_time; ถ้า from > to ถือว่า to เป็นวันถัดไป) */
function getShiftEndMs(
  schedule: ScheduleItem,
  attendanceDateYmd: string | null
): number | null {
  const toTime = schedule.to_time;
  const fromTime = schedule.from_time;
  if (!toTime || typeof toTime !== "string") return null;
  const dateStr =
    attendanceDateYmd && /^\d{4}-\d{2}-\d{2}$/.test(attendanceDateYmd)
      ? attendanceDateYmd
      : (() => {
          const n = new Date();
          return `${n.getFullYear()}-${String(n.getMonth() + 1).padStart(2, "0")}-${String(n.getDate()).padStart(2, "0")}`;
        })();
  const [y, mo, d] = dateStr.split("-").map(Number);
  const parts = toTime.split(":").map((p) => Number(p));
  const th = parts[0] ?? 0;
  const tm = parts[1] ?? 0;
  const ts = parts[2] ?? 0;

  let dayOffset = 0;
  if (fromTime && typeof fromTime === "string") {
    try {
      const fparts = fromTime.split(":").map((p) => Number(p));
      const fh = fparts[0] ?? 0;
      const fm = fparts[1] ?? 0;
      const fs = fparts[2] ?? 0;
      const fromMs = fh * 3600000 + fm * 60000 + fs * 1000;
      const toMs = th * 3600000 + tm * 60000 + ts * 1000;
      if (fromMs >= toMs) dayOffset = 1;
    } catch {
      /* ignore */
    }
  }

  const shiftEnd = new Date(y, mo - 1, d + dayOffset, th, tm, ts, 0);
  return shiftEnd.getTime();
}

/** เวลาสิ้นสุดช่วงเผื่อเช็คเอาท์ = เลิกกะ + 1 ชม. */
function getCheckoutGraceEndMs(
  schedule: ScheduleItem,
  attendanceDateYmd: string | null
): number | null {
  const end = getShiftEndMs(schedule, attendanceDateYmd);
  if (end == null) return null;
  return end + CHECKOUT_GRACE_MS;
}

function normalizeScheduleHi(t: string | undefined): string | null {
  if (!t || typeof t !== "string") return null;
  try {
    const p = t.split(":").map((x) => Number(x));
    const h = p[0] ?? 0;
    const m = p[1] ?? 0;
    return `${String(h).padStart(2, "0")}:${String(m).padStart(2, "0")}`;
  } catch {
    return null;
  }
}

function checkInHiWithinShift(checkHi: string, from: string, to: string): boolean {
  const f = normalizeScheduleHi(from);
  const t = normalizeScheduleHi(to);
  const c = normalizeScheduleHi(checkHi);
  if (!f || !t || !c) return false;
  if (f === t) return true;
  return f <= t ? c >= f && c <= t : c >= f || c <= t;
}

function resolveShiftStartMsForScoring(
  attendanceDateYmd: string,
  fromTime: string,
  toTime: string,
  checkInMs: number
): number {
  const [y, mo, d] = attendanceDateYmd.split("-").map(Number);
  const fp = fromTime.split(":").map((p) => Number(p));
  const fromMin = (fp[0] ?? 0) * 60 + (fp[1] ?? 0);
  const tp = toTime.split(":").map((p) => Number(p));
  const toMin = (tp[0] ?? 0) * 60 + (tp[1] ?? 0);
  const c = new Date(checkInMs);
  const checkMin = c.getHours() * 60 + c.getMinutes();
  const startSameDay = new Date(y, mo - 1, d, fp[0] ?? 0, fp[1] ?? 0, fp[2] ?? 0).getTime();
  if (fromMin <= toMin) {
    return startSameDay;
  }
  if (checkMin <= toMin) {
    return startSameDay - 24 * 60 * 60 * 1000;
  }
  return startSameDay;
}

/** เช็คอินก่อน from ภายใน N นาที — กะในวัน (เช่น 09:50 ก่อน 10:00) และช่วงก่อนเริ่มกะข้ามคืน */
function isEarlyCheckInBeforeFrom(
  checkHi: string,
  from: string,
  to: string,
  checkInMs: number,
  attendanceDateYmd: string,
  earlyMinutes: number
): boolean {
  if (earlyMinutes <= 0) return false;
  const f = normalizeScheduleHi(from);
  const t = normalizeScheduleHi(to);
  const c = normalizeScheduleHi(checkHi);
  if (!f || !t || !c) return false;
  if (f > t) {
    if (c >= f || c <= t) return false;
  } else if (c >= f) {
    return false;
  }
  const [y, mo, d] = attendanceDateYmd.split("-").map(Number);
  const fp = from.split(":").map((p) => Number(p));
  const fromMs = new Date(y, mo - 1, d, fp[0] ?? 0, fp[1] ?? 0, fp[2] ?? 0).getTime();
  const diffSec = (fromMs - checkInMs) / 1000;
  return diffSec >= 0 && diffSec <= earlyMinutes * 60;
}

function dutyResolutionPreferenceMinutes(
  item: ScheduleItem,
  checkInMs: number,
  attendanceDateYmd: string,
  isEarlyBeforeStart: boolean
): number | null {
  const from = item.from_time;
  const to = item.to_time;
  if (!from || !to) return null;
  const f = normalizeScheduleHi(from);
  const t = normalizeScheduleHi(to);
  if (!f || !t) return null;
  const [y, mo, d] = attendanceDateYmd.split("-").map(Number);
  const fp = from.split(":").map((p) => Number(p));

  if (isEarlyBeforeStart) {
    const startMs = new Date(y, mo - 1, d, fp[0] ?? 0, fp[1] ?? 0, fp[2] ?? 0).getTime();
    return (startMs - checkInMs) / 60_000;
  }

  if (f <= t) {
    const startMs = new Date(y, mo - 1, d, fp[0] ?? 0, fp[1] ?? 0, fp[2] ?? 0).getTime();
    return (checkInMs - startMs) / 60_000;
  }

  const startMs = resolveShiftStartMsForScoring(attendanceDateYmd, from, to, checkInMs);
  return (checkInMs - startMs) / 60_000;
}

/** เลือกกะที่ตรงช่วงเวลาเช็คอิน — ซ้อนช่วง/ขอบเวลา/เช็คก่อนกะ (early) ให้กะที่ “ใกล้” จุดอ้างอิงมากที่สุด */
function pickScheduleItemForCheckIn(
  list: ScheduleItem[],
  checkInTimestamp: number,
  attendanceDateYmd: string,
  guardCheckInEarlyMinutes: number
): ScheduleItem | null {
  if (!list.length) return null;
  if (!Number.isFinite(checkInTimestamp)) return list[0] ?? null;
  const earlyM = Number.isFinite(guardCheckInEarlyMinutes)
    ? Math.max(0, Math.floor(guardCheckInEarlyMinutes))
    : 60;
  const check = new Date(checkInTimestamp);
  const checkHi = `${String(check.getHours()).padStart(2, "0")}:${String(check.getMinutes()).padStart(2, "0")}`;

  let best: ScheduleItem | null = null;
  let bestScore = Number.POSITIVE_INFINITY;

  for (const item of list) {
    const from = item.from_time;
    const to = item.to_time;
    if (!from || !to) continue;
    const earlyBefore = isEarlyCheckInBeforeFrom(
      checkHi,
      from,
      to,
      checkInTimestamp,
      attendanceDateYmd,
      earlyM
    );
    if (!checkInHiWithinShift(checkHi, from, to) && !earlyBefore) continue;
    const pref = dutyResolutionPreferenceMinutes(item, checkInTimestamp, attendanceDateYmd, earlyBefore);
    if (pref == null || pref < -0.5) continue;
    if (pref < bestScore) {
      bestScore = pref;
      best = item;
    }
  }

  return best ?? list[0] ?? null;
}

const HomeGuard = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { auth, AddAlert } = useContext(MainContext);
  const { Get, Post, PostForm, ErrorResponse } = useContext(HttpContext);

  const [activeModal, setActiveModal] = useState<string | null>(null);
  const [selectedAccidentType, setSelectedAccidentType] = useState<{
    id: number;
    label: string;
  } | null>(null);

  const [schedules, setSchedules] = useState<ScheduleItem[]>([]);
  const [schedulesLoading, setSchedulesLoading] = useState(true);
  const [schedulesError, setSchedulesError] = useState<string | null>(null);
  /** กะของวันถัดไป (จาก API tomorrow_schedules — ไม่กรองตามเวลาปัจจุบัน) */
  const [tomorrowSchedules, setTomorrowSchedules] = useState<ScheduleItem[]>([]);
  const [tomorrowDateYmd, setTomorrowDateYmd] = useState<string | null>(null);
  /** กะที่มอบหมายทั้งหมดของวันนี้ (จาก API — ไม่กรองตามเวลาปัจจุบัน) */
  const [todaySchedulesAll, setTodaySchedulesAll] = useState<ScheduleItem[]>([]);
  /** กะล่าสุดจาก API — ใช้เผื่อให้เช็คเอาท์ได้หลังเลิกกะ 1 ชม. เมื่อยัง checked in */
  const [scheduleGraceSnapshot, setScheduleGraceSnapshot] = useState<ScheduleItem | null>(null);
  const [scheduleGraceClock, setScheduleGraceClock] = useState(0);
  const [noScheduleImageUrl, setNoScheduleImageUrl] = useState<string | null>(null);

  const [attendanceCheckedIn, setAttendanceCheckedIn] = useState(false);
  const [attendanceCarryoverCheckout, setAttendanceCarryoverCheckout] = useState(false);
  const [attendanceRecordDate, setAttendanceRecordDate] = useState<string | null>(null);
  const [attendanceId, setAttendanceId] = useState<number | null>(null);
  const [attendanceStatusLoading, setAttendanceStatusLoading] = useState(true);
  const [attendanceStatusError, setAttendanceStatusError] = useState<string | null>(null);
  const [attendanceActionLoading, setAttendanceActionLoading] = useState(false);
  const attendanceCheckedInRef = useRef(false);

  const [notes, setNotes] = useState<NoteItem[]>([]);
  const [notesLoading, setNotesLoading] = useState(true);
  const [notesError, setNotesError] = useState<string | null>(null);

  const [spotCheckSummary, setSpotCheckSummary] = useState<{
    total: number;
    remaining: number;
    canSpotCheck: boolean | null;
    hasSpotAttendance: boolean;
  } | null>(null);
  const [checkInLocationsCount, setCheckInLocationsCount] = useState<number>(0);

  const [showCheckModal, setShowCheckModal] = useState(false);
  const [checkModalAction, setCheckModalAction] = useState<
    "checkin" | "checkout"
  >("checkin");
  const [gpsLocation, setGpsLocation] = useState<{
    latitude: number;
    longitude: number;
  } | null>(null);
  const [gpsLoading, setGpsLoading] = useState(false);
  const [liveLocation, setLiveLocation] = useState<{
    latitude: number;
    longitude: number;
  } | null>(null);
  const [liveLocationLoading, setLiveLocationLoading] = useState(true);
  const [elapsedSeconds, setElapsedSeconds] = useState(0);
  const [checkInTimestamp, setCheckInTimestamp] = useState<number | null>(null);
  const timerRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const [uniformPhoto, setUniformPhoto] = useState<string | null>(null);
  const [cameraError, setCameraError] = useState<string | null>(null);
  const [cameraActive, setCameraActive] = useState(false);
  const [facingMode, setFacingMode] = useState<"user" | "environment">("user");
  const videoRef = useRef<HTMLVideoElement | null>(null);
  const canvasRef = useRef<HTMLCanvasElement | null>(null);
  const streamRef = useRef<MediaStream | null>(null);
  const announcementScrollRef = useRef<HTMLDivElement | null>(null);

  const isPatrolRoleUser = isPatrolMobileUser(auth?.user);

  const [patrolToday, setPatrolToday] = useState<PatrolTodayPayload | null>(null);
  const [patrolLoading, setPatrolLoading] = useState(false);
  const [patrolActionLoading, setPatrolActionLoading] = useState(false);
  const [showPatrolCheckModal, setShowPatrolCheckModal] = useState(false);
  const [patrolCheckModalAction, setPatrolCheckModalAction] = useState<"checkin" | "checkout">("checkin");
  const [patrolSelectedSiteId, setPatrolSelectedSiteId] = useState<number | null>(null);
  const [patrolGpsLocation, setPatrolGpsLocation] = useState<{ latitude: number; longitude: number } | null>(null);
  const [patrolGpsLoading, setPatrolGpsLoading] = useState(false);
  const [patrolUniformPhoto, setPatrolUniformPhoto] = useState<string | null>(null);
  const [patrolCameraActive, setPatrolCameraActive] = useState(false);
  const [patrolCameraError, setPatrolCameraError] = useState<string | null>(null);
  const [patrolFacingMode, setPatrolFacingMode] = useState<"user" | "environment">("user");
  const patrolVideoRef = useRef<HTMLVideoElement | null>(null);
  const patrolCanvasRef = useRef<HTMLCanvasElement | null>(null);
  const patrolStreamRef = useRef<MediaStream | null>(null);
  const patrolTimerRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const [patrolElapsedSeconds, setPatrolElapsedSeconds] = useState(0);

  const patrolPrimaryAction = useMemo(() => {
    if (!isPatrolRoleUser || !patrolToday?.eligible) return null;
    if (patrolToday.active_visit) {
      return { mode: "checkout" as const, visit: patrolToday.active_visit };
    }
    if (patrolToday.sites.length > 0) {
      return { mode: "checkin" as const };
    }
    return null;
  }, [isPatrolRoleUser, patrolToday]);

  const patrolDisplayTarget = useMemo(() => {
    const flowMode =
      showPatrolCheckModal && patrolCheckModalAction === "checkin"
        ? "checkin"
        : patrolPrimaryAction?.mode;
    if (flowMode === "checkout" && patrolPrimaryAction?.visit) {
      const v = patrolPrimaryAction.visit;
      return {
        label: v.site_label,
        lat: v.site_latitude,
        lng: v.site_longitude,
        radius: v.site_radius && v.site_radius > 0 ? v.site_radius : null,
      };
    }
    if (flowMode === "checkin" && patrolToday?.sites?.length) {
      const sid = patrolSelectedSiteId ?? patrolToday.sites[0]?.id ?? null;
      const s = patrolToday.sites.find((x) => x.id === sid) ?? patrolToday.sites[0];
      if (!s) {
        return { label: "-", lat: null as number | null, lng: null as number | null, radius: null as number | null };
      }
      return {
        label: s.label,
        lat: s.latitude,
        lng: s.longitude,
        radius: s.radius && s.radius > 0 ? s.radius : null,
      };
    }
    return { label: "-", lat: null as number | null, lng: null as number | null, radius: null as number | null };
  }, [
    patrolPrimaryAction,
    patrolToday,
    patrolSelectedSiteId,
    showPatrolCheckModal,
    patrolCheckModalAction,
  ]);

  const patrolMapImageUrl =
    patrolDisplayTarget.lat != null && patrolDisplayTarget.lng != null
      ? getStaticMapUrl(patrolDisplayTarget.lat, patrolDisplayTarget.lng)
      : DEFAULT_MAP_IMAGE;

  const patrolAllowedRadius =
    patrolDisplayTarget.radius && patrolDisplayTarget.radius > 0
      ? patrolDisplayTarget.radius
      : ALLOWED_RADIUS_METERS;

  const patrolStrictMainSite = patrolToday?.strict_main_site !== false;

  const hasPatrolFlow = patrolPrimaryAction != null;
  const patrolPendingAssignments = (patrolToday?.assignments ?? []).filter((a) => a.needs_accept);
  const patrolFingerprintEnabled =
    isPatrolRoleUser &&
    patrolToday?.eligible === true &&
    hasPatrolFlow &&
    !patrolActionLoading &&
    // ต้องกดรับงานก่อนเช็คอิน แต่ยังเช็คเอาท์งานที่ค้างอยู่ได้
    (patrolPrimaryAction?.mode === "checkout" || patrolPendingAssignments.length === 0);
  const patrolNoSitesMessage =
    isPatrolRoleUser &&
    patrolToday?.eligible === true &&
    !patrolToday?.active_visit &&
    (patrolToday?.sites.length ?? 0) === 0;

  const patrolShowTimerOnCard =
    patrolPrimaryAction?.mode === "checkout" && Boolean(patrolToday?.active_visit?.check_in_at);

  const patrolCheckInTimestamp = useMemo(() => {
    const raw = patrolToday?.active_visit?.check_in_at;
    if (!raw) return null;
    const t = Date.parse(raw);
    return Number.isFinite(t) ? t : null;
  }, [patrolToday?.active_visit?.check_in_at]);

  const fetchPatrolToday = useCallback(async () => {
    if (!auth?.status || !auth?.user || !isPatrolMobileUser(auth.user)) return;
    setPatrolLoading(true);
    try {
      const res = await Get("patrol-work/mobile/today");
      const data = res?.data?.data;
      if (data && typeof data.eligible === "boolean") {
        setPatrolToday({
          eligible: data.eligible,
          date: data.date ?? "",
          sites: Array.isArray(data.sites) ? data.sites : [],
          active_visit: data.active_visit ?? null,
          strict_main_site:
            typeof data.strict_main_site === "boolean" ? data.strict_main_site : true,
          assignments: Array.isArray(data.assignments) ? data.assignments : [],
        });
      } else {
        setPatrolToday(null);
      }
    } catch {
      setPatrolToday(null);
    } finally {
      setPatrolLoading(false);
    }
  }, [auth?.status, auth?.user, Get]);

  useEffect(() => {
    if (!auth?.status || !auth?.user || !isPatrolMobileUser(auth.user)) return;
    fetchPatrolToday();
  }, [auth?.status, auth?.user, fetchPatrolToday]);

  useEffect(() => {
    if (!isPatrolRoleUser) return;
    if (patrolShowTimerOnCard && patrolCheckInTimestamp != null) {
      setPatrolElapsedSeconds(Math.floor((Date.now() - patrolCheckInTimestamp) / 1000));
      patrolTimerRef.current = setInterval(() => {
        setPatrolElapsedSeconds(Math.floor((Date.now() - patrolCheckInTimestamp) / 1000));
      }, 1000);
    } else {
      if (patrolTimerRef.current) clearInterval(patrolTimerRef.current);
      if (!patrolShowTimerOnCard) setPatrolElapsedSeconds(0);
    }
    return () => {
      if (patrolTimerRef.current) clearInterval(patrolTimerRef.current);
    };
  }, [isPatrolRoleUser, patrolShowTimerOnCard, patrolCheckInTimestamp]);

  const fetchTodayStatus = useCallback(async () => {
    if (!auth?.user) return;
    setAttendanceStatusLoading(true);
    setAttendanceStatusError(null);
    try {
      const res = await Get("attendance/today-status");
      const data = res?.data?.data;
      if (data) {
        setAttendanceCheckedIn(!!data.checked_in);
        if (!data.checked_in) {
          setScheduleGraceSnapshot(null);
        }
        setAttendanceCarryoverCheckout(!!data.is_carryover_checkout);
        setAttendanceRecordDate(
          typeof data.attendance_date === "string" ? data.attendance_date : null
        );
        setAttendanceId(data.attendance_id ?? null);
        if (data.checked_in && data.start_time) {
          const [h, m, s] = (data.start_time as string).split(":").map(Number);
          const dateStr = data.attendance_date as string | undefined;
          if (dateStr && /^\d{4}-\d{2}-\d{2}$/.test(dateStr)) {
            const [y, mo, d] = dateStr.split("-").map(Number);
            setCheckInTimestamp(
              new Date(y, mo - 1, d, h, m, s ?? 0, 0).getTime()
            );
          } else {
            const today = new Date();
            today.setHours(h, m, s ?? 0, 0);
            setCheckInTimestamp(today.getTime());
          }
        } else {
          setCheckInTimestamp(null);
        }
      }
    } catch (err) {
      setAttendanceStatusError(ErrorResponse(err));
    } finally {
      setAttendanceStatusLoading(false);
    }
  }, [auth?.user, Get, ErrorResponse]);

  useEffect(() => {
    attendanceCheckedInRef.current = attendanceCheckedIn;
  }, [attendanceCheckedIn]);

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;
    if (isPatrolMobileUser(auth.user)) {
      setSchedulesLoading(false);
      setSchedules([]);
      setSchedulesError(null);
      setTomorrowSchedules([]);
      setTomorrowDateYmd(null);
      setTodaySchedulesAll([]);
      return;
    }

    let cancelled = false;

    const fetchSchedules = async () => {
      setSchedulesLoading(true);
      setSchedulesError(null);
      try {
        const now = new Date();
        const timeParam = `${now.getHours().toString().padStart(2, "0")}:${now.getMinutes().toString().padStart(2, "0")}`;
        const res = await Get(`schedules?time=${timeParam}`);
        if (cancelled) return;
        const data = res?.data?.data;
        if (data?.schedules?.length) {
          setSchedules(data.schedules);
          if (attendanceCheckedInRef.current && data.schedules[0]?.to_time) {
            setScheduleGraceSnapshot(data.schedules[0]);
          }
        } else if (!attendanceCheckedInRef.current) {
          setSchedules([]);
        }
        const td = data?.tomorrow_date;
        const ts = data?.tomorrow_schedules;
        setTomorrowDateYmd(typeof td === "string" && /^\d{4}-\d{2}-\d{2}$/.test(td) ? td : null);
        setTomorrowSchedules(Array.isArray(ts) ? ts : []);
        const todayAll = data?.today_schedules;
        setTodaySchedulesAll(Array.isArray(todayAll) ? todayAll : []);
        setNoScheduleImageUrl(data?.no_schedule_image_url ?? null);
      } catch (err) {
        if (cancelled) return;
        if (!attendanceCheckedInRef.current) {
          setSchedules([]);
          setTomorrowSchedules([]);
          setTomorrowDateYmd(null);
          setTodaySchedulesAll([]);
        }
        setSchedulesError(ErrorResponse(err));
      } finally {
        if (!cancelled) setSchedulesLoading(false);
      }
    };

    void fetchSchedules();

    const refreshAll = () => {
      if (document.visibilityState && document.visibilityState !== "visible") return;
      void fetchTodayStatus();
      void fetchSchedules();
    };

    document.addEventListener("visibilitychange", refreshAll);
    window.addEventListener("focus", refreshAll);
    const interval = setInterval(refreshAll, 5 * 60 * 1000);

    return () => {
      cancelled = true;
      document.removeEventListener("visibilitychange", refreshAll);
      window.removeEventListener("focus", refreshAll);
      clearInterval(interval);
    };
  }, [auth?.status, auth?.user, Get, ErrorResponse, fetchTodayStatus]);

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;

    const fetchNotes = async () => {
      setNotesLoading(true);
      setNotesError(null);
      try {
        const res = await Get("notes");
        const data = res?.data?.data;
        if (data?.notes) {
          setNotes(data.notes);
        } else {
          setNotes([]);
        }
      } catch (err) {
        setNotes([]);
        setNotesError(ErrorResponse(err));
      } finally {
        setNotesLoading(false);
      }
    };

    fetchNotes();
  }, [auth?.status, auth?.user, Get, ErrorResponse]);

  useEffect(() => {
    if (!auth?.status || !auth.user || isPatrolRoleUser) {
      setSpotCheckSummary(null);
      return;
    }
    const fetchSpotCheck = async () => {
      try {
        const [spotsRes, checksRes] = await Promise.all([
          Get("spot-check/today-spots"),
          Get("spot-check/today-checks"),
        ]);
        const spotsData = spotsRes?.data?.data;
        const checksData = checksRes?.data?.data?.checks;
        const locationId = spotsData?.location_id ?? 0;
        const spots = spotsData?.spots ?? [];
        const checks = Array.isArray(checksData) ? checksData : [];
        const total = spots.length;
        const checkedCount = total === 0 ? 0 : checks.filter(
          (c: { client_location_id: number; sub_site_index: number }) =>
            c.client_location_id === locationId && spots.some((s: { sub_site_index: number }) => s.sub_site_index === c.sub_site_index)
        ).length;
        const canSpotCheck =
          typeof spotsData?.can_spot_check === "boolean" ? spotsData.can_spot_check : null;
        const hasSpotAttendance = Boolean(spotsData?.current_attendance);
        setSpotCheckSummary({
          total,
          remaining: Math.max(0, total - checkedCount),
          canSpotCheck,
          hasSpotAttendance,
        });
      } catch {
        setSpotCheckSummary(null);
      }
    };
    fetchSpotCheck();
  }, [auth?.status, auth?.user, isPatrolRoleUser, Get]);

  useEffect(() => {
    if (!auth?.status || !auth.user || isPatrolRoleUser) {
      setCheckInLocationsCount(0);
      return;
    }
    const fetchCheckInAccess = async () => {
      try {
        const [locRes, totalsRes] = await Promise.all([
          Get("check-in/locations"),
          Get("check-in/location-totals"),
        ]);
        const locs = locRes?.data?.data?.locations ?? [];
        const totals = totalsRes?.data?.data?.totals ?? [];
        const assignedCount = Array.isArray(locs) ? locs.length : 0;
        const responsibleCount = Array.isArray(totals) ? totals.length : 0;
        setCheckInLocationsCount(Math.max(assignedCount, responsibleCount));
      } catch {
        setCheckInLocationsCount(0);
      }
    };
    fetchCheckInAccess();
  }, [auth?.status, auth?.user, isPatrolRoleUser, Get]);

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;
    if (isPatrolMobileUser(auth.user)) {
      setAttendanceStatusLoading(false);
      setAttendanceCheckedIn(false);
      setAttendanceCarryoverCheckout(false);
      setAttendanceRecordDate(null);
      setAttendanceId(null);
      setCheckInTimestamp(null);
      return;
    }
    fetchTodayStatus();
  }, [auth?.status, auth?.user, fetchTodayStatus]);

  /** ยัง check-in เปิดอยู่: ดึงกะทั้งหมดของวัน attendance_date แล้วจับคู่ตามเวลาเช็คอิน (หลายกะ/ลำดับมอบหมายไม่ตรงกับกะที่เข้างานจริง) */
  useEffect(() => {
    if (!auth?.status || !auth?.user) return;
    if (isPatrolMobileUser(auth.user)) return;
    if (attendanceStatusLoading) return;
    if (!attendanceCheckedIn || !attendanceRecordDate || checkInTimestamp == null) return;
    if (!/^\d{4}-\d{2}-\d{2}$/.test(attendanceRecordDate)) return;

    let cancelled = false;
    const loadSnapshotMatchedToCheckIn = async () => {
      try {
        const res = await Get(
          `schedules?carryover_snapshot=1&reference_date=${encodeURIComponent(attendanceRecordDate)}`
        );
        const data = res?.data?.data;
        const list = data?.schedules;
        if (cancelled || !Array.isArray(list) || list.length === 0) return;
        const earlyRaw = data?.guard_check_in_early_minutes;
        const guardEarly =
          typeof earlyRaw === "number" && Number.isFinite(earlyRaw)
            ? earlyRaw
            : Number(earlyRaw);
        const picked = pickScheduleItemForCheckIn(
          list,
          checkInTimestamp,
          attendanceRecordDate,
          Number.isFinite(guardEarly) ? guardEarly : 60
        );
        if (picked?.to_time) setScheduleGraceSnapshot(picked);
      } catch {
        /* ignore */
      }
    };
    void loadSnapshotMatchedToCheckIn();
    return () => {
      cancelled = true;
    };
  }, [
    auth?.status,
    auth?.user,
    attendanceStatusLoading,
    attendanceCheckedIn,
    attendanceRecordDate,
    checkInTimestamp,
    Get,
  ]);

  useEffect(() => {
    if (!navigator.geolocation) {
      setLiveLocationLoading(false);
      return;
    }
    const fetchLivePosition = () => {
      setLiveLocationLoading(true);
      getDevicePosition(GEO_FOR_LIVE)
        .then((pos) => setLiveLocation(pos))
        .catch(() => setLiveLocation(null))
        .finally(() => setLiveLocationLoading(false));
    };
    fetchLivePosition();
    const interval = setInterval(fetchLivePosition, 30000);
    return () => clearInterval(interval);
  }, []);

  useEffect(() => {
    if (attendanceCheckedIn && checkInTimestamp) {
      timerRef.current = setInterval(() => {
        setElapsedSeconds(Math.floor((Date.now() - checkInTimestamp) / 1000));
      }, 1000);
    } else {
      if (timerRef.current) clearInterval(timerRef.current);
      if (!attendanceCheckedIn) setElapsedSeconds(0);
    }
    return () => {
      if (timerRef.current) clearInterval(timerRef.current);
    };
  }, [attendanceCheckedIn, checkInTimestamp]);

  useEffect(() => {
    if (!attendanceCheckedIn || schedules.length > 0 || !scheduleGraceSnapshot?.to_time) {
      return;
    }
    const id = setInterval(() => {
      setScheduleGraceClock((c) => c + 1);
    }, 30000);
    return () => clearInterval(id);
  }, [attendanceCheckedIn, schedules.length, scheduleGraceSnapshot?.to_time]);

  const formatTimer = (totalSeconds: number): string => {
    const h = Math.floor(totalSeconds / 3600)
      .toString()
      .padStart(2, "0");
    const m = Math.floor((totalSeconds % 3600) / 60)
      .toString()
      .padStart(2, "0");
    const s = (totalSeconds % 60).toString().padStart(2, "0");
    return `${h}:${m}:${s}`;
  };

  const getCurrentPositionAsync = useCallback(
    () => getDevicePosition(GEO_FOR_CHECK_IN),
    []
  );

  const dataUrlToBlob = (dataUrl: string): Blob => {
    const [header, base64] = dataUrl.split(",");
    const mime = header.match(/:(.*?);/)?.[1] || "image/jpeg";
    const binary = atob(base64);
    const array = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) {
      array[i] = binary.charCodeAt(i);
    }
    return new Blob([array], { type: mime });
  };

  const stopPatrolCamera = () => {
    if (patrolStreamRef.current) {
      patrolStreamRef.current.getTracks().forEach((t) => t.stop());
      patrolStreamRef.current = null;
    }
    setPatrolCameraActive(false);
  };

  const startPatrolCamera = async (mode?: "user" | "environment") => {
    const useMode = mode ?? patrolFacingMode;
    setPatrolCameraError(null);
    if (!window.isSecureContext) {
      const msg = "ต้องเปิดหน้านี้ผ่าน HTTPS หรือ http://localhost เท่านั้น ถึงจะใช้กล้องได้";
      setPatrolCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      const msg = cameraErrorMessageThai(new DOMException("", "NotSupportedError"));
      setPatrolCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    try {
      if (patrolStreamRef.current) {
        patrolStreamRef.current.getTracks().forEach((t) => t.stop());
        patrolStreamRef.current = null;
      }
      const stream = await getCameraStreamWithFallback(useMode);
      patrolStreamRef.current = stream;
      setPatrolCameraActive(true);
      setPatrolCameraError(null);
      requestAnimationFrame(() => {
        if (patrolVideoRef.current) {
          patrolVideoRef.current.srcObject = stream;
          void patrolVideoRef.current.play();
        }
      });
    } catch (e: unknown) {
      const msg = cameraErrorMessageThai(e);
      setPatrolCameraError(msg);
      AddAlert(msg, "error");
    }
  };

  const togglePatrolCamera = () => {
    const newMode = patrolFacingMode === "user" ? "environment" : "user";
    setPatrolFacingMode(newMode);
    void startPatrolCamera(newMode);
  };

  const capturePatrolPhoto = () => {
    const video = patrolVideoRef.current;
    const canvas = patrolCanvasRef.current;
    if (!video || !canvas) return;
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    if (patrolFacingMode === "user") {
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
    }
    ctx.drawImage(video, 0, 0);
    drawAttendancePhotoTimestamp(ctx, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL("image/jpeg", 0.85);
    setPatrolUniformPhoto(dataUrl);
    stopPatrolCamera();
  };

  const handlePatrolAcceptWork = async () => {
    setPatrolActionLoading(true);
    try {
      for (const assignment of patrolPendingAssignments) {
        await Post(`patrol-work/mobile/assignments/${assignment.id}/accept`, {});
      }
      AddAlert("รับงานสายตรวจวันนี้แล้ว", "success");
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      await fetchPatrolToday();
      setPatrolActionLoading(false);
    }
  };

  const handlePatrolCheckIn = async () => {
    const siteId = patrolSelectedSiteId ?? patrolToday?.sites?.[0]?.id;
    if (siteId == null) return;
    if (!patrolUniformPhoto) {
      AddAlert("กรุณาถ่ายรูปก่อนยืนยันเช็คอิน", "error");
      return;
    }
    setPatrolActionLoading(true);
    try {
      const coords = patrolGpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      formData.append("client_location_id", String(siteId));
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      formData.append("photo", dataUrlToBlob(patrolUniformPhoto), "checkin.jpg");
      const res = await PostForm("patrol-work/mobile/check-in", formData);
      const autoClosed = res?.data?.data?.auto_checked_out_previous === true;
      AddAlert(
        autoClosed
          ? "ปิดงานไซต์เดิมอัตโนมัติแล้ว และบันทึกเช็คอินไซต์ใหม่"
          : res?.data?.message || "บันทึกเช็คอินสายตรวจแล้ว",
        "success"
      );
      setShowPatrolCheckModal(false);
      await fetchPatrolToday();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setPatrolActionLoading(false);
    }
  };

  const handlePatrolCheckOut = async () => {
    const vid = patrolToday?.active_visit?.patrol_work_visit_id;
    if (vid == null) return;
    if (!patrolUniformPhoto) {
      AddAlert("กรุณาถ่ายรูปก่อนยืนยันเช็คเอาท์", "error");
      return;
    }
    setPatrolActionLoading(true);
    try {
      const coords = patrolGpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      formData.append("patrol_work_visit_id", String(vid));
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      formData.append("photo", dataUrlToBlob(patrolUniformPhoto), "checkout.jpg");
      const res = await PostForm("patrol-work/mobile/check-out", formData);
      AddAlert(res?.data?.message || "บันทึกเช็คเอาท์สายตรวจแล้ว", "success");
      setShowPatrolCheckModal(false);
      await fetchPatrolToday();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setPatrolActionLoading(false);
    }
  };

  const handlePatrolCheckModalConfirm = async () => {
    stopPatrolCamera();
    if (patrolCheckModalAction === "checkin") {
      await handlePatrolCheckIn();
    } else {
      await handlePatrolCheckOut();
    }
  };

  const beginPatrolNewSiteCheckIn = useCallback(() => {
    setPatrolCheckModalAction("checkin");
    const sites = patrolToday?.sites ?? [];
    const activeLocId = patrolToday?.active_visit?.client_location_id;
    const preferOtherSites = activeLocId != null ? sites.filter((s) => s.id !== activeLocId) : sites;
    const pool = preferOtherSites.length > 0 ? preferOtherSites : sites;
    const autoId = pickNearestPatrolMainSite(pool, patrolGpsLocation);
    setPatrolSelectedSiteId(autoId ?? pool[0]?.id ?? null);
  }, [patrolToday?.sites, patrolToday?.active_visit?.client_location_id, patrolGpsLocation]);

  const handlePatrolCheckButtonClick = () => {
    if (!patrolPrimaryAction) return;
    setPatrolUniformPhoto(null);
    setPatrolCameraError(null);
    stopPatrolCamera();
    if (patrolPrimaryAction.mode === "checkout") {
      setPatrolCheckModalAction("checkout");
    } else {
      setPatrolCheckModalAction("checkin");
      const first = patrolToday?.sites?.[0]?.id ?? null;
      setPatrolSelectedSiteId(first);
    }
    setShowPatrolCheckModal(true);
    setPatrolGpsLoading(true);
    const sitesSnapshot = patrolToday?.sites ?? [];
    const mode = patrolPrimaryAction.mode;
    getCurrentPositionAsync()
      .then((pos) => {
        setPatrolGpsLocation(pos);
        if (mode === "checkin" && sitesSnapshot.length > 0) {
          const autoId = pickNearestPatrolMainSite(sitesSnapshot, pos);
          if (autoId != null) setPatrolSelectedSiteId(autoId);
        }
      })
      .catch(() => setPatrolGpsLocation(null))
      .finally(() => setPatrolGpsLoading(false));
  };

  const handleCheckIn = async () => {
    setAttendanceActionLoading(true);
    try {
      const coords =
        gpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      if (uniformPhoto) {
        const blob = dataUrlToBlob(uniformPhoto);
        formData.append("photo", blob, "checkin.jpg");
      }
      const res = await PostForm("attendance/check-in", formData);
      AddAlert(res?.data?.message || "ลงเวลาเข้าเรียบร้อย", "success");
      await fetchTodayStatus();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setAttendanceActionLoading(false);
    }
  };

  const handleCheckOut = async () => {
    if (attendanceId == null) return;
    setAttendanceActionLoading(true);
    try {
      const coords =
        gpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      formData.append("attendance_id", String(attendanceId));
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      if (uniformPhoto) {
        const blob = dataUrlToBlob(uniformPhoto);
        formData.append("photo", blob, "checkout.jpg");
      }
      const res = await PostForm("attendance/check-out", formData);
      AddAlert(res?.data?.message || "ลงเวลาออกเรียบร้อย", "success");
      await fetchTodayStatus();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setAttendanceActionLoading(false);
    }
  };

  const checkoutGraceEndMs = useMemo(() => {
    void scheduleGraceClock;
    if (!attendanceCheckedIn || !scheduleGraceSnapshot?.to_time) return null;
    return getCheckoutGraceEndMs(
      scheduleGraceSnapshot,
      attendanceCarryoverCheckout ? attendanceRecordDate : null
    );
  }, [
    scheduleGraceClock,
    attendanceCheckedIn,
    scheduleGraceSnapshot,
    attendanceCarryoverCheckout,
    attendanceRecordDate,
  ]);

  const shiftEndMs = useMemo(() => {
    void scheduleGraceClock;
    if (!attendanceCheckedIn || !scheduleGraceSnapshot?.to_time) return null;
    return getShiftEndMs(
      scheduleGraceSnapshot,
      attendanceCarryoverCheckout ? attendanceRecordDate : null
    );
  }, [
    scheduleGraceClock,
    attendanceCheckedIn,
    scheduleGraceSnapshot,
    attendanceCarryoverCheckout,
    attendanceRecordDate,
  ]);

  const hasCheckoutGrace = useMemo(() => {
    void scheduleGraceClock;
    return (
      attendanceCheckedIn &&
      scheduleGraceSnapshot != null &&
      Boolean(scheduleGraceSnapshot.to_time) &&
      checkoutGraceEndMs != null &&
      Date.now() <= checkoutGraceEndMs
    );
  }, [
    scheduleGraceClock,
    attendanceCheckedIn,
    scheduleGraceSnapshot,
    checkoutGraceEndMs,
  ]);

  /** กะที่ใช้แสดงการ์ด/โมดัล — ถ้ายังเช็คอินอยู่ให้โฟกัส snapshot ก่อน (กะค้างข้ามวันหรือวันเดียวกันเมื่อ API schedules ว่างช่วงหนึ่ง) */
  const scheduleForDisplay = useMemo(() => {
    if (attendanceCheckedIn) {
      return scheduleGraceSnapshot ?? schedules[0] ?? undefined;
    }
    return schedules[0] ?? (hasCheckoutGrace ? scheduleGraceSnapshot ?? undefined : undefined);
  }, [
    attendanceCheckedIn,
    schedules,
    scheduleGraceSnapshot,
    hasCheckoutGrace,
  ]);

  const todayShiftSummaryText = useMemo(() => {
    if (scheduleForDisplay || todaySchedulesAll.length === 0) return null;
    const parts = todaySchedulesAll
      .map((s) => {
        const name = s.duty_name?.trim() || s.site_name || s.client_name || "กะ";
        const from = s.from_time ? String(s.from_time).slice(0, 5) : "?";
        const to = s.to_time ? String(s.to_time).slice(0, 5) : "?";
        return `${name} ${from}–${to} น.`;
      })
      .filter(Boolean);
    if (!parts.length) return null;
    return `วันนี้มีกะที่มอบหมาย: ${parts.join(" · ")} — รอถึงช่วงเวลาเข้ากะ (หรือเช็คอินล่วงหน้าได้ตามที่ระบบกำหนด)`;
  }, [scheduleForDisplay, todaySchedulesAll]);

  const canUseAttendanceFingerprint = useMemo(() => {
    if (attendanceCheckedIn) return attendanceId != null;
    if (schedulesLoading) return false;
    return schedules.length > 0 || hasCheckoutGrace;
  }, [
    schedulesLoading,
    attendanceCheckedIn,
    attendanceId,
    schedules.length,
    hasCheckoutGrace,
  ]);

  /** เวลาสิ้นสุดช่วงเผื่อ checkout (เลิกกะ + 1 ชม.) — ใช้กะที่โชว์จริงเพื่อข้อความหัวการ์ด */
  const attendanceGraceEndMsForCopy = useMemo(() => {
    void scheduleGraceClock;
    if (!attendanceCheckedIn) return null;
    const sched = scheduleForDisplay ?? scheduleGraceSnapshot;
    if (!sched?.to_time) return null;
    return getCheckoutGraceEndMs(
      sched,
      attendanceCarryoverCheckout ? attendanceRecordDate : null
    );
  }, [
    scheduleGraceClock,
    attendanceCheckedIn,
    scheduleForDisplay,
    scheduleGraceSnapshot,
    attendanceCarryoverCheckout,
    attendanceRecordDate,
  ]);

  const isPastAttendanceGraceDeadline = useMemo(() => {
    void scheduleGraceClock;
    return (
      attendanceGraceEndMsForCopy != null &&
      Date.now() > attendanceGraceEndMsForCopy
    );
  }, [scheduleGraceClock, attendanceGraceEndMsForCopy]);

  const attendanceActionTone = useMemo(
    () => resolveAttendanceActionTone(attendanceCheckedIn, attendanceCarryoverCheckout),
    [attendanceCheckedIn, attendanceCarryoverCheckout]
  );

  const checkModalConfirmTone = useMemo(
    () => resolveModalConfirmTone(checkModalAction, attendanceCarryoverCheckout),
    [checkModalAction, attendanceCarryoverCheckout]
  );

  const shiftCardSurface = useMemo(() => {
    const useTone = attendanceCheckedIn || canUseAttendanceFingerprint;
    if (!useTone) {
      return ATTENDANCE_CARD_NEUTRAL;
    }
    const tone = resolveAttendanceActionTone(attendanceCheckedIn, attendanceCarryoverCheckout);
    return {
      cardBg: tone.cardBg,
      cardGlow: tone.cardGlow,
      captionAccent: tone.captionAccent,
      cardShadow: tone.cardShadow,
    };
  }, [attendanceCheckedIn, attendanceCarryoverCheckout, canUseAttendanceFingerprint]);

  const patrolActionTone = useMemo((): AttendanceActionTone => {
    if (patrolPrimaryAction?.mode === "checkout") {
      return resolveAttendanceActionTone(true, false);
    }
    if (patrolPrimaryAction?.mode === "checkin") {
      return resolveAttendanceActionTone(false, false);
    }
    return resolvePatrolIdleTone();
  }, [patrolPrimaryAction?.mode]);

  const patrolCardSurface = useMemo(() => {
    if (patrolToday?.eligible !== true || !hasPatrolFlow) {
      return ATTENDANCE_CARD_NEUTRAL;
    }
    return {
      cardBg: patrolActionTone.cardBg,
      cardGlow: patrolActionTone.cardGlow,
      captionAccent: patrolActionTone.captionAccent,
      cardShadow: patrolActionTone.cardShadow,
    };
  }, [patrolToday?.eligible, hasPatrolFlow, patrolActionTone]);

  const patrolCheckModalTone = useMemo(
    () => resolveModalConfirmTone(patrolCheckModalAction, false),
    [patrolCheckModalAction]
  );

  const shiftCardCaption = useMemo(() => {
    void scheduleGraceClock;
    if (!attendanceCheckedIn) return "กะการทำงานปัจจุบัน";
    if (attendanceCarryoverCheckout) {
      if (shiftEndMs != null && Date.now() <= shiftEndMs) {
        return "กำลังทำกะข้ามคืน — ปิดกะเมื่อเลิกเวร";
      }
      return "ต้องปิดกะค้างก่อน";
    }
    if (isPastAttendanceGraceDeadline) return "เลิกกะแล้ว — โปรดออกงาน";
    return "อยู่ในกะที่มอบหมาย";
  }, [
    scheduleGraceClock,
    attendanceCheckedIn,
    attendanceCarryoverCheckout,
    shiftEndMs,
    isPastAttendanceGraceDeadline,
  ]);

  const handleCheckButtonClick = () => {
    if (!canUseAttendanceFingerprint) return;
    setCheckModalAction(attendanceCheckedIn ? "checkout" : "checkin");
    setUniformPhoto(null);
    setCameraError(null);
    stopCamera();
    setShowCheckModal(true);
    setGpsLoading(true);
    getCurrentPositionAsync()
      .then((pos) => {
        setGpsLocation(pos);
      })
      .catch(() => {
        setGpsLocation(null);
      })
      .finally(() => {
        setGpsLoading(false);
      });
  };

  const stopCamera = () => {
    if (streamRef.current) {
      streamRef.current.getTracks().forEach((t) => t.stop());
      streamRef.current = null;
    }
    setCameraActive(false);
  };

  const startCamera = async (mode?: "user" | "environment") => {
    const useMode = mode ?? facingMode;
    setCameraError(null);
    if (!window.isSecureContext) {
      const msg = "ต้องเปิดหน้านี้ผ่าน HTTPS เท่านั้น ถึงจะใช้กล้องได้";
      setCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      const msg = cameraErrorMessageThai(new DOMException("", "NotSupportedError"));
      setCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    try {
      if (streamRef.current) {
        streamRef.current.getTracks().forEach((t) => t.stop());
        streamRef.current = null;
      }
      const stream = await getCameraStreamWithFallback(useMode);
      streamRef.current = stream;
      setCameraActive(true);
      setCameraError(null);
      requestAnimationFrame(() => {
        if (videoRef.current) {
          videoRef.current.srcObject = stream;
          void videoRef.current.play();
        }
      });
    } catch (e: unknown) {
      const msg = cameraErrorMessageThai(e);
      setCameraError(msg);
      AddAlert(msg, "error");
    }
  };

  const toggleCamera = () => {
    const newMode = facingMode === "user" ? "environment" : "user";
    setFacingMode(newMode);
    startCamera(newMode);
  };

  const capturePhoto = () => {
    const video = videoRef.current;
    const canvas = canvasRef.current;
    if (!video || !canvas) return;
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    if (facingMode === "user") {
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
    }
    ctx.drawImage(video, 0, 0);
    drawAttendancePhotoTimestamp(ctx, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL("image/jpeg", 0.85);
    setUniformPhoto(dataUrl);
    stopCamera();
  };

  const handleCheckModalConfirm = async () => {
    if (!uniformPhoto) {
      AddAlert("กรุณาถ่ายรูปยืนยันการแต่งกายก่อนกดยืนยัน", "error");
      return;
    }
    stopCamera();
    setShowCheckModal(false);
    if (checkModalAction === "checkin") {
      setCheckInTimestamp(Date.now());
      await handleCheckIn();
    } else {
      await handleCheckOut();
      setCheckInTimestamp(null);
      setElapsedSeconds(0);
    }
  };

  const handleSettingClick = () => navigate(GUARD_PROFILE_PATH);

  const accidentTypes = [
    { id: 1, label: "อุบัติเหตุเล็กน้อย" },
    { id: 2, label: "อุบัติเหตุปานกลาง" },
    { id: 3, label: "อุบัติเหตุรุนแรง" },
  ];

  const spotCheckSubLabel = useMemo(() => {
    if (spotCheckSummary === null) return "จุดตรวจวันนี้";
    if (spotCheckSummary.total === 0) return "ไม่มีจุดตรวจวันนี้";
    if (spotCheckSummary.remaining === 0) return "ตรวจครบแล้ว";
    return `เหลือ ${spotCheckSummary.remaining} จุดในรอบนี้`;
  }, [spotCheckSummary]);

  const isSpotCheckDisabled = useMemo(() => {
    if (spotCheckSummary?.canSpotCheck === true) return false;
    if (spotCheckSummary?.canSpotCheck === false) return true;
    const schedule = scheduleForDisplay;
    if (!schedule?.from_time) return true;
    const [h, m] = schedule.from_time.split(":").map(Number);
    const now = new Date();
    const shiftStart = new Date(now);
    shiftStart.setHours(h, m ?? 0, 0, 0);
    return now < shiftStart;
  }, [spotCheckSummary?.canSpotCheck, scheduleForDisplay]);

  const spotCheckMenuSubLabel = useMemo(() => {
    if (!isSpotCheckDisabled) return spotCheckSubLabel;
    if (spotCheckSummary?.canSpotCheck === false && !spotCheckSummary?.hasSpotAttendance) {
      return "เช็คอินที่ไซต์หรือรอช่วงเวลากะ";
    }
    return "รอถึงเวลาเข้ากะ";
  }, [
    isSpotCheckDisabled,
    spotCheckSummary?.canSpotCheck,
    spotCheckSummary?.hasSpotAttendance,
    spotCheckSubLabel,
  ]);

  const userPermissions: string[] = Array.isArray(auth?.user?.permissions)
    ? auth.user.permissions
    : [];
  const usePermissionBasedMenu = userPermissions.length > 0;

  const hasAnyPermission = (permissions: string[]) =>
    permissions.length === 0 ||
    permissions.some((permissionName) =>
      userPermissions.includes(permissionName)
    );

  const quickActions: {
    label: string;
    subLabel: string;
    icon: React.ReactNode;
    iconBg: string;
    iconColor: string;
    path?: string;
    action?: () => void;
    colSpan2?: boolean;
    fullWidth?: boolean;
    disabled?: boolean;
    disabledReason?: string;
    permissions?: string[];
    requireCheckInLocations?: boolean;
  }[] = useMemo(() => {
    const quickActionConfig = [
      {
        label: "อบรมออนไลน์",
        subLabel: "คอร์ส เนื้อหา และข้อสอบ",
        icon: <School sx={{ fontSize: 30 }} />,
        iconBg: "#f3e8ff",
        iconColor: "#7c3aed",
        path: "/driver/training",
        fullWidth: true,
        permissions: [],
      },
      {
        label: "ยื่นคำขอลา",
        subLabel: "แจ้งลา / ใบลา",
        icon: <EventNote sx={{ fontSize: 30 }} />,
        iconBg: "#dbeafe",
        iconColor: "#1d4ed8",
        path: "/driver/leave/form",
        fullWidth: true,
        permissions: [
          "manage leave",
          "create leave",
          "edit leave",
          "delete leave",
        ],
      },
      {
        label: "ใบลาออก",
        subLabel: "ยื่นใบลาออก / ประวัติ",
        icon: <ExitToApp sx={{ fontSize: 30 }} />,
        iconBg: "#fee2e2",
        iconColor: "#b91c1c",
        path: "/driver/resignation/form",
        fullWidth: true,
        permissions: [],
      },
      {
        label: "แจ้งวันหยุด",
        subLabel: "บันทึกวันหยุดในระบบตารางของคุณ",
        icon: <EventBusy sx={{ fontSize: 30 }} />,
        iconBg: "#fce4ec",
        iconColor: "#ad1457",
        path: "/driver/day-off/history",
        fullWidth: true,
        permissions: [],
      },
      {
        label: "การเบิกของ",
        subLabel: "ใบเบิกเครื่องแบบและอุปกรณ์",
        icon: <Inventory2 sx={{ fontSize: 30 }} />,
        iconBg: "#fef3c7",
        iconColor: "#d97706",
        path: "/driver/stock-requisition/history",
        fullWidth: true,
        permissions: [
          "manage stock requisition",
          "create stock requisition",
          "edit stock requisition",
          "delete stock requisition",
        ],
      },
      {
        label: "ขายคืนชุดพนักงาน",
        subLabel: "ส่งคำขอและติดตามการรับซื้อคืนชุด",
        icon: <Inventory2 sx={{ fontSize: 30 }} />,
        iconBg: "#dcfce7",
        iconColor: "#15803d",
        path: "/driver/uniform-return/history",
        fullWidth: true,
        permissions: [],
      },
      {
        label: "การเบิกเงิน",
        subLabel: "เบิกเงิน · เงินสด · ค่าห้อง · น้ำมัน",
        icon: <AccountBalanceWalletOutlined sx={{ fontSize: 30 }} />,
        iconBg: "#e0f2fe",
        iconColor: "#0284c7",
        path: "/driver/withdraw-money/history",
        fullWidth: true,
        permissions: [
          "manage withdraw money",
          "create withdraw money",
          "approve withdraw money",
        ],
      },
      {
        label: "ใบ slip เงินเดือน",
        subLabel: "ประวัติเงินเดือน",
        icon: <ReceiptLong sx={{ fontSize: 30 }} />,
        iconBg: "#dcfce7",
        iconColor: "#16a34a",
        path: "/driver/payroll/history",
        permissions: ["show payroll", "manage payroll"],
      },
      {
        label: "รับสภาพหนี้",
        subLabel: "หนังสือยอมรับสภาพหนี้",
        icon: <Description sx={{ fontSize: 30 }} />,
        iconBg: "#e0e7ff",
        iconColor: "#4f46e5",
        path: "/driver/accept-the-debt/history",
        permissions: ["manage accept the debt", "show accept the debt"],
      },
      {
        label: "แจ้งเหตุการณ์",
        subLabel: "รายงานเหตุการณ์",
        icon: <ReportProblem sx={{ fontSize: 28 }} />,
        iconBg: "#fce7f3",
        iconColor: "#be185d",
        path: "/driver/incident/form",
        permissions: ["manage incident", "show incident"],
      },
      {
        label: "ร้องเรียน",
        subLabel: "รายงานหรือถูกร้องเรียนต่อ",
        icon: <Gavel sx={{ fontSize: 28 }} />,
        iconBg: "#fef3c7",
        iconColor: "#d97706",
        path: "/driver/complainant",
        permissions: [],
      },
      {
        label: "ตรวจจุดตรวจ",
        subLabel: spotCheckMenuSubLabel,
        icon: <GpsFixed sx={{ fontSize: 28 }} />,
        iconBg: "#2ca58d",
        iconColor: "#fff",
        path: "/driver/check-spot",
        disabled: isSpotCheckDisabled,
        disabledReason:
          spotCheckSummary?.canSpotCheck === false && !spotCheckSummary?.hasSpotAttendance
            ? "ตรวจจุดได้เมื่อเช็คอินที่ไซต์และอยู่ในช่วงเวลากะ"
            : "ตรวจจุดตรวจใช้ได้เมื่อถึงเวลาเข้ากะ",
        permissions: [],
      },
      {
        label: "เช็คอินสถานที่",
        subLabel: "ร่วมแถว",
        icon: <Place sx={{ fontSize: 28 }} />,
        iconBg: "#1565c0",
        iconColor: "#fff",
        path: "/driver/check-in",
        permissions: ["check-in at location", "manage check-in location"],
        requireCheckInLocations: true,
      },
      ...(isPatrolRoleUser
        ? [
            {
              label: "สำรวจหน้างาน",
              subLabel: "รับงานและส่งผลสำรวจ",
              icon: <Description sx={{ fontSize: 28 }} />,
              iconBg: "#0f766e",
              iconColor: "#fff",
              path: "/patrol-surveys",
              permissions: [] as string[],
            },
          ]
        : []),
    ];

    return quickActionConfig.filter((item) => {
      if (isPatrolRoleUser && GUARD_ONLY_PATHS.includes(item.path)) return false;
      if (usePermissionBasedMenu) {
        const perms = item.permissions ?? [];
        const stockRequisitionForPatrol =
          isPatrolRoleUser &&
          (item.path === "/driver/stock-requisition/history" || item.path === "/patrol-surveys");
        if (!hasAnyPermission(perms) && !stockRequisitionForPatrol) {
          return false;
        }
      }
      if (item.requireCheckInLocations && checkInLocationsCount <= 0) {
        return false;
      }
      return true;
    });
  }, [
    spotCheckMenuSubLabel,
    isSpotCheckDisabled,
    spotCheckSummary?.canSpotCheck,
    spotCheckSummary?.hasSpotAttendance,
    checkInLocationsCount,
    usePermissionBasedMenu,
    userPermissions,
    isPatrolRoleUser,
  ]);

  const handleSelectAccidentType = (type: { id: number; label: string }) => {
    setSelectedAccidentType(type);
    if (type.id === 1 || type.id === 2) {
      navigate("/driver/accident/report", { state: { accidentType: type } });
    } else {
      setActiveModal("accident_confirm");
    }
  };

  const handleEmergencyCall = () => {
    window.location.href = "tel:1669";
    setActiveModal(null);
  };

  const handleAccidentConfirm = () => {
    alert(`กำลังแจ้งอุบัติเหตุประเภท: ${selectedAccidentType?.label}`);
    setActiveModal(null);
    setSelectedAccidentType(null);
  };

  const handleCancel = () => {
    setActiveModal(null);
    setSelectedAccidentType(null);
  };

  const handleBackToAccidentTypes = () => {
    setActiveModal("accident_select");
  };

  const hasCoords =
    scheduleForDisplay &&
    scheduleForDisplay.latitude != null &&
    scheduleForDisplay.longitude != null;
  const shift = scheduleForDisplay
    ? {
        location:
          scheduleForDisplay.location_name ??
          scheduleForDisplay.site_name ??
          scheduleForDisplay.client_name ??
          "-",
        timeRange: [scheduleForDisplay.from_time, scheduleForDisplay.to_time]
          .filter(Boolean)
          .join(" - ") || "-",
        locationImageUrl: scheduleForDisplay.location_image_url || DEFAULT_STATUS_IMAGE,
        mapImageUrl: hasCoords
          ? getStaticMapUrl(
              scheduleForDisplay.latitude as number,
              scheduleForDisplay.longitude as number
            )
          : DEFAULT_MAP_IMAGE,
        latitude: scheduleForDisplay.latitude ?? null,
        longitude: scheduleForDisplay.longitude ?? null,
      }
    : {
        location: "-",
        timeRange: "-",
        locationImageUrl: noScheduleImageUrl || DEFAULT_STATUS_IMAGE,
        mapImageUrl: DEFAULT_MAP_IMAGE,
        latitude: null as number | null,
        longitude: null as number | null,
      };

  const formatCheckInTime = (): string => {
    if (checkInTimestamp) {
      const d = new Date(checkInTimestamp);
      return d.toLocaleTimeString("th-TH", {
        hour: "2-digit",
        minute: "2-digit",
      });
    }
    if (scheduleForDisplay?.from_time) {
      return scheduleForDisplay.from_time;
    }
    return "-";
  };

  const handleOpenMap = () => {
    const lat =
      liveLocation?.latitude ??
      shift.latitude ??
      (isPatrolRoleUser && patrolToday?.eligible ? patrolDisplayTarget.lat : null);
    const lng =
      liveLocation?.longitude ??
      shift.longitude ??
      (isPatrolRoleUser && patrolToday?.eligible ? patrolDisplayTarget.lng : null);
    if (lat != null && lng != null) {
      window.open(`https://www.google.com/maps?q=${lat},${lng}`, "_blank", "noopener,noreferrer");
    }
  };

  const formatNoteDateShort = (iso?: string) => {
    if (!iso) return "-";
    try {
      const d = new Date(iso);
      return d.toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
    } catch {
      return iso;
    }
  };

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showBackButton={false}
        showLogoutButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        onSettingClick={handleSettingClick}
        showHomeButton={false}
        showBottomNav={true}
        containerSx={{
          background:
            theme.palette.mode === "dark"
              ? "#10221e"
              : "#f6f8f8",
          minHeight: "100vh",
        }}
        contentSx={{
          pt: 0,
          pb: 10,
          justifyContent: "flex-start",
          alignItems: "stretch",
          overflowY: "auto",
          px: 0,
        }}
      >
        <Box
          sx={{
            pb: 12,
            display: "flex",
            flexDirection: "column",
            maxWidth: { xs: "100%", sm: "420px" },
            mx: "auto",
            width: "100%",
            px: 1.5,
          }}
        >
          {/* กะ + ลงเวลา — ไม่แสดงให้สายตรวจ (ใช้การ์ด Patrol แทน) */}
          {!isPatrolRoleUser && (
          <Box
            sx={{
              mt: 1.5,
              mx: 0.5,
              position: "relative",
              overflow: "hidden",
              borderRadius: "16px",
              background: shiftCardSurface.cardBg,
              color: "white",
              p: 2.5,
              boxShadow: shiftCardSurface.cardShadow,
              opacity: schedulesLoading || canUseAttendanceFingerprint ? 1 : 0.9,
              transition: "background 0.35s ease, box-shadow 0.35s ease, opacity 0.2s ease",
            }}
          >
            <Box
              sx={{
                position: "absolute",
                top: 0,
                right: 0,
                width: 128,
                height: 128,
                bgcolor: shiftCardSurface.cardGlow,
                borderRadius: "50%",
                filter: "blur(40px)",
                mr: -4,
                mt: -4,
                transition: "background-color 0.35s ease",
              }}
            />
            {schedulesLoading ? (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, py: 2 }}>
                <CircularProgress size={36} sx={{ color: "rgba(255,255,255,0.9)" }} />
                <Typography variant="body2" sx={{ color: "rgba(255,255,255,0.85)" }}>
                  กำลังโหลดตารางงาน
                </Typography>
              </Box>
            ) : (
              <Box sx={{ position: "relative", zIndex: 1, display: "flex", justifyContent: "space-between", alignItems: "flex-start", gap: 2 }}>
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Typography
                    variant="caption"
                    sx={{
                      color: shiftCardSurface.captionAccent,
                      fontWeight: 600,
                      textTransform: "uppercase",
                      letterSpacing: 1.2,
                      transition: "color 0.35s ease",
                    }}
                  >
                    {shiftCardCaption}
                  </Typography>
                  <Typography variant="h6" sx={{ fontWeight: 700, mt: 0.5, fontSize: "1.25rem" }}>
                    {scheduleForDisplay
                      ? `${shift.timeRange} น.`
                      : attendanceCheckedIn
                        ? "โปรดออกงาน"
                        : todaySchedulesAll.length > 0
                          ? "ยังไม่ถึงเวลาเข้ากะ"
                          : "ไม่มีกะในปัจจุบัน"}
                  </Typography>
                  {!scheduleForDisplay && todayShiftSummaryText && (
                    <Typography
                      variant="caption"
                      sx={{ color: "rgba(255,255,255,0.88)", display: "block", mt: 0.75, lineHeight: 1.45 }}
                    >
                      {todayShiftSummaryText}
                    </Typography>
                  )}
                  {attendanceCheckedIn &&
                    attendanceCarryoverCheckout &&
                    attendanceRecordDate &&
                    scheduleForDisplay && (
                    <Typography variant="caption" sx={{ color: "rgba(251,191,36,0.98)", display: "block", mt: 0.75, fontWeight: 600 }}>
                      แสดงกะของวันที่ {formatThaiDateYmd(attendanceRecordDate)} — ออกงาน กะค้างก่อนเข้ากะถัดไป
                    </Typography>
                  )}
                  {attendanceCheckedIn && attendanceCarryoverCheckout && (
                    <Chip
                      label="ออกงาน กะค้าง"
                      size="small"
                      sx={{
                        mt: 1,
                        mb: 0.5,
                        fontWeight: 700,
                        bgcolor: "rgba(251,191,36,0.95)",
                        color: "#0a2342",
                        "& .MuiChip-label": { px: 1.25 },
                      }}
                    />
                  )}
                  {attendanceCheckedIn && attendanceCarryoverCheckout && attendanceRecordDate && (
                    <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.9)", display: "block", mt: 0.5 }}>
                      เช็คอินวันที่ {formatThaiDateYmd(attendanceRecordDate)} — กำลังปิดกะของวันนั้น
                    </Typography>
                  )}
                  {hasCheckoutGrace && shiftEndMs != null && Date.now() > shiftEndMs && (
                    <Typography variant="caption" sx={{ color: "rgba(251,191,36,0.95)", display: "block", mt: 0.75, fontWeight: 600 }}>
                      ยังอยู่ในช่วงเผื่อเวลา 1 ชม. หลังเลิกกะ — กรุณาออกงาน
                    </Typography>
                  )}
                  {attendanceCheckedIn && (
                    <Box sx={{ textAlign: "left", mt: 1.5, py: 1, px: 1.5, bgcolor: "rgba(0,0,0,0.15)", borderRadius: 2, display: "inline-block" }}>
                      <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.85)" }}>
                        ระยะเวลาทำงาน
                      </Typography>
                      <Typography variant="body1" sx={{ fontFamily: "monospace", fontWeight: 700, letterSpacing: 1, color: "white" }}>
                        {formatTimer(elapsedSeconds)}
                      </Typography>
                    </Box>
                  )}
                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 1.5, color: "rgba(255,255,255,0.7)" }}>
                    <LocationOn sx={{ fontSize: 18 }} />
                    <Typography variant="caption">{shift.location}</Typography>
                  </Box>
                  {schedulesError && (
                    <Typography variant="caption" sx={{ color: "#f87171", display: "block", mt: 0.5 }}>{schedulesError}</Typography>
                  )}
                  {attendanceStatusError && (
                    <Typography variant="caption" sx={{ color: "#fbbf24", display: "block", mt: 0.5 }}>
                      โหลดสถานะเช็คอินไม่สำเร็จ — กำลังใช้ข้อมูลล่าสุด ({attendanceStatusError})
                    </Typography>
                  )}
                </Box>
                <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", flexShrink: 0 }}>
                  {attendanceStatusLoading ? (
                    <CircularProgress size={40} sx={{ color: "rgba(255,255,255,0.9)" }} />
                  ) : canUseAttendanceFingerprint ? (
                    <Tooltip
                      title={
                        attendanceCheckedIn
                          ? attendanceCarryoverCheckout
                            ? "กดเพื่อออกงาน กะค้าง (เช็คอินไม่ใช่วันนี้)"
                            : "กดเพื่อออกงาน"
                          : "กดเพื่อเข้างาน"
                      }
                      arrow
                      placement="left"
                    >
                      <IconButton
                        disabled={attendanceActionLoading}
                        onClick={handleCheckButtonClick}
                        sx={{
                          width: 64,
                          height: 64,
                          borderRadius: "16px",
                          bgcolor: attendanceActionTone.main,
                          color: attendanceActionTone.iconFg,
                          boxShadow: `0 8px 24px ${attendanceActionTone.shadow}`,
                          "&:hover": {
                            bgcolor: attendanceActionTone.hover,
                            boxShadow: `0 10px 28px ${attendanceActionTone.shadowHover}`,
                          },
                          "&:active": { transform: "scale(0.95)" },
                          "&.Mui-disabled": {
                            bgcolor: attendanceActionTone.disabled,
                            color: attendanceActionTone.iconFg,
                          },
                        }}
                      >
                        <Fingerprint sx={{ fontSize: 40 }} />
                      </IconButton>
                    </Tooltip>
                  ) : (
                    <Tooltip
                      title={
                        todaySchedulesAll.length > 0
                          ? "ยังไม่ถึงช่วงเวลาเช็คอินของกะวันนี้ — ดูรายละเอียดกะด้านบน"
                          : "ไม่มีกะในช่วงเช็คอินตอนนี้ — ตรวจสอบตารางมอบหมาย วันที่เริ่ม–สิ้นสุด และเวลากะของวันนี้ในระบบหลังบ้าน"
                      }
                      arrow
                      placement="left"
                    >
                      <Box
                        sx={{
                          width: 64,
                          height: 64,
                          borderRadius: "16px",
                          bgcolor: "rgba(255,255,255,0.12)",
                          color: "rgba(255,255,255,0.5)",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          border: "2px dashed rgba(255,255,255,0.25)",
                          cursor: "default",
                          pointerEvents: "none",
                        }}
                      >
                        <Lock sx={{ fontSize: 32 }} />
                      </Box>
                    </Tooltip>
                  )}
                  <Typography
                    variant="caption"
                    sx={{
                      mt: 1,
                      fontWeight: 700,
                      color: canUseAttendanceFingerprint
                        ? attendanceActionTone.label
                        : "rgba(255,255,255,0.5)",
                      letterSpacing: 1.5,
                      textAlign: "center",
                    }}
                  >
                    {attendanceStatusLoading
                      ? ""
                      : !canUseAttendanceFingerprint
                        ? "รอกะทำงาน"
                        : attendanceCheckedIn
                          ? attendanceCarryoverCheckout
                            ? "ออกงาน · กะค้าง"
                            : "ออกงาน"
                          : "เข้างาน"}
                  </Typography>
                </Box>
              </Box>
            )}
          </Box>
          )}

          {!isPatrolRoleUser && !schedulesLoading && tomorrowDateYmd && (
            <Box
              sx={{
                mt: 1.5,
                mx: 0.5,
                borderRadius: "14px",
                bgcolor:
                  theme.palette.mode === "dark"
                    ? "rgba(255,255,255,0.07)"
                    : theme.palette.grey[100],
                border: "1px solid",
                borderColor:
                  theme.palette.mode === "dark"
                    ? "rgba(255,255,255,0.12)"
                    : theme.palette.grey[300],
                boxShadow:
                  theme.palette.mode === "dark"
                    ? "none"
                    : "0 1px 3px rgba(10, 35, 66, 0.06)",
                p: 2,
              }}
            >
              <Typography
                variant="subtitle2"
                sx={{
                  fontWeight: 700,
                  color: "text.primary",
                  letterSpacing: 0.2,
                  display: "block",
                  mb: 1.25,
                }}
              >
                กะวันถัดไป · {formatThaiDateYmd(tomorrowDateYmd)}
              </Typography>
              {tomorrowSchedules.length === 0 ? (
                <Typography
                  variant="body2"
                  sx={{
                    py: 1.25,
                    px: 1.5,
                    borderRadius: 1,
                    bgcolor: theme.palette.mode === "dark" ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.85)",
                    color: "text.secondary",
                  }}
                >
                  ยังไม่มีกะที่มอบหมายในวันถัดไป
                </Typography>
              ) : (
                <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
                  {tomorrowSchedules.map((s, idx) => (
                    <Box
                      key={`${s.id}-${idx}`}
                      sx={{
                        display: "flex",
                        flexDirection: "row",
                        alignItems: "stretch",
                        borderRadius: "10px",
                        overflow: "hidden",
                        bgcolor:
                          theme.palette.mode === "dark"
                            ? "rgba(0,0,0,0.22)"
                            : "#fff",
                        border: "1px solid",
                        borderColor:
                          theme.palette.mode === "dark"
                            ? "rgba(255,255,255,0.08)"
                            : theme.palette.grey[200],
                      }}
                    >
                      <Box
                        sx={{
                          width: 5,
                          flexShrink: 0,
                          bgcolor: theme.palette.mode === "dark" ? "primary.light" : "#0a2342",
                          minHeight: "100%",
                        }}
                      />
                      <Box sx={{ py: 1.35, px: 1.5, flex: 1, minWidth: 0 }}>
                        <Typography
                          variant="subtitle2"
                          sx={{
                            fontWeight: 800,
                            color: "text.primary",
                            letterSpacing: 0.3,
                            fontSize: "0.95rem",
                          }}
                        >
                          {[s.from_time, s.to_time].filter(Boolean).join(" – ") || "-"}{" "}
                          <Box component="span" sx={{ fontWeight: 600, opacity: 0.85 }}>
                            น.
                          </Box>
                        </Typography>
                        <Typography
                          variant="body2"
                          color="text.secondary"
                          sx={{
                            mt: 0.65,
                            lineHeight: 1.45,
                            fontSize: "0.8125rem",
                          }}
                        >
                          {s.location_name ?? s.site_name ?? s.client_name ?? "-"}
                          {s.duty_name ? (
                            <Box component="span" sx={{ color: "primary.main", fontWeight: 600 }}>
                              {` · ${s.duty_name}`}
                            </Box>
                          ) : null}
                        </Typography>
                      </Box>
                    </Box>
                  ))}
                </Box>
              )}
            </Box>
          )}

          {isPatrolRoleUser && patrolPendingAssignments.length > 0 && (
            <Alert severity="warning" sx={{ mt: 1.5, mx: 0.5, borderRadius: 3, "& .MuiAlert-message": { flex: 1, minWidth: 0 } }}>
              <Typography variant="body2" fontWeight={700}>
                มีงานตรวจพื้นที่วันนี้รอรับ {patrolPendingAssignments.length} งาน
              </Typography>
              <Typography variant="caption" display="block">
                กดรับงานก่อนจึงจะเช็คอินได้
              </Typography>
              {patrolPendingAssignments.map((a) => (
                <Typography key={a.id} variant="caption" display="block" sx={{ overflowWrap: "anywhere" }}>
                  {a.start_date ? formatThaiDateYmd(a.start_date) : "-"}
                  {a.end_date && a.end_date !== a.start_date ? ` - ${formatThaiDateYmd(a.end_date)}` : ""}
                  {a.notes ? ` · ${a.notes}` : ""}
                </Typography>
              ))}
              <Button
                fullWidth
                variant="contained"
                disabled={patrolActionLoading}
                onClick={handlePatrolAcceptWork}
                sx={{ mt: 1, minHeight: 44, fontWeight: 700, bgcolor: "#b45309", "&:hover": { bgcolor: "#92400e" } }}
              >
                {patrolActionLoading ? "กำลังบันทึก..." : "กดรับงานสายตรวจวันนี้"}
              </Button>
            </Alert>
          )}

          {isPatrolRoleUser && (
            <Box
              sx={{
                mt: 1.5,
                mx: 0.5,
                position: "relative",
                overflow: "hidden",
                borderRadius: "16px",
                background: patrolCardSurface.cardBg,
                color: "white",
                p: 2.5,
                boxShadow: patrolCardSurface.cardShadow,
                opacity: patrolLoading ? 0.88 : 1,
                transition: "background 0.35s ease, box-shadow 0.35s ease, opacity 0.2s ease",
              }}
            >
              <Box
                sx={{
                  position: "absolute",
                  top: 0,
                  right: 0,
                  width: 128,
                  height: 128,
                  bgcolor: patrolCardSurface.cardGlow,
                  borderRadius: "50%",
                  filter: "blur(40px)",
                  mr: -4,
                  mt: -4,
                  transition: "background-color 0.35s ease",
                }}
              />
              {patrolLoading ? (
                <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, py: 2 }}>
                  <CircularProgress size={36} sx={{ color: "rgba(255,255,255,0.9)" }} />
                  <Typography variant="body2" sx={{ color: "rgba(255,255,255,0.85)" }}>
                    กำลังโหลดสายตรวจ
                  </Typography>
                </Box>
              ) : (
                <Box sx={{ position: "relative", zIndex: 1, display: "flex", justifyContent: "space-between", alignItems: "flex-start", gap: 2 }}>
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Typography
                      variant="caption"
                      sx={{
                        color: patrolCardSurface.captionAccent,
                        fontWeight: 600,
                        textTransform: "uppercase",
                        letterSpacing: 1.2,
                        transition: "color 0.35s ease",
                      }}
                    >
                      สายตรวจ (Patrol)
                    </Typography>
                    <Typography variant="h6" sx={{ fontWeight: 700, mt: 0.5, fontSize: "1.05rem" }}>
                      {patrolToday && patrolToday.eligible === false
                        ? "ยังไม่ได้เปิดใช้งานสายตรวจสำหรับบัญชีนี้"
                        : patrolNoSitesMessage
                          ? "ยังไม่มีมอบหมายไซต์วันนี้"
                          : patrolPrimaryAction?.mode === "checkout"
                            ? "กำลังปฏิบัติงาน — ออกงานเมื่อออกจากไซต์"
                            : "ระบบเลือกไซต์หลักตามตำแหน่งอัตโนมัติ — เข้างานเมื่อถึงพื้นที่"}
                    </Typography>
                    {patrolShowTimerOnCard && (
                      <Box
                        sx={{
                          textAlign: "left",
                          mt: 1.5,
                          py: 1,
                          px: 1.5,
                          bgcolor: "rgba(0,0,0,0.2)",
                          borderRadius: 2,
                          display: "inline-block",
                        }}
                      >
                        <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.85)" }}>
                          ระยะเวลาปฏิบัติงาน
                        </Typography>
                        <Typography
                          variant="body1"
                          sx={{
                            fontFamily: "monospace",
                            fontWeight: 700,
                            letterSpacing: 1,
                            color: patrolActionTone.label,
                            transition: "color 0.35s ease",
                          }}
                        >
                          {formatTimer(patrolElapsedSeconds)}
                        </Typography>
                      </Box>
                    )}
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 1.5, color: "rgba(255,255,255,0.75)" }}>
                      <MapIcon sx={{ fontSize: 18 }} />
                      <Typography variant="caption">
                        {patrolToday && patrolToday.eligible === false
                          ? "-"
                          : hasPatrolFlow
                            ? patrolDisplayTarget.label
                            : patrolNoSitesMessage
                              ? "ติดต่อผู้ดูแลเพื่อมอบหมายไซต์"
                              : "-"}
                      </Typography>
                    </Box>
                    {patrolToday?.eligible === true && !patrolStrictMainSite && hasPatrolFlow && (
                      <Typography variant="caption" sx={{ display: "block", mt: 1, color: "rgba(251,191,36,0.95)", maxWidth: 280 }}>
                        โหมดยืดหยุ่น: เซิร์ฟเวอร์ไม่บังคับรัศมีตามไซต์ — เลือกไซต์หลักใกล้ที่สุดเพื่อบันทึก
                      </Typography>
                    )}
                  </Box>
                  <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", flexShrink: 0 }}>
                    {patrolFingerprintEnabled ? (
                      <Tooltip
                        title={patrolPrimaryAction?.mode === "checkout" ? "กดเพื่อออกงาน" : "กดเพื่อเข้างาน"}
                        arrow
                        placement="left"
                      >
                        <IconButton
                          disabled={patrolActionLoading}
                          onClick={handlePatrolCheckButtonClick}
                          sx={{
                            width: 64,
                            height: 64,
                            borderRadius: "16px",
                            bgcolor: patrolActionTone.main,
                            color: patrolActionTone.iconFg,
                            boxShadow: `0 8px 24px ${patrolActionTone.shadow}`,
                            "&:hover": {
                              bgcolor: patrolActionTone.hover,
                              boxShadow: `0 10px 28px ${patrolActionTone.shadowHover}`,
                            },
                            "&.Mui-disabled": {
                              bgcolor: patrolActionTone.disabled,
                              color: patrolActionTone.iconFg,
                            },
                          }}
                        >
                          <Fingerprint sx={{ fontSize: 40 }} />
                        </IconButton>
                      </Tooltip>
                    ) : (
                      <Tooltip
                        title={
                          patrolToday && patrolToday.eligible === false
                            ? "ไม่พร้อมใช้งานสายตรวจ"
                            : patrolNoSitesMessage
                              ? "ไม่มีไซต์ที่มอบหมายในวันนี้"
                              : "ไม่พร้อมเช็คอิน"
                        }
                        arrow
                        placement="left"
                      >
                        <Box
                          sx={{
                            width: 64,
                            height: 64,
                            borderRadius: "16px",
                            bgcolor: "rgba(255,255,255,0.12)",
                            color: "rgba(255,255,255,0.5)",
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "center",
                            border: "2px dashed rgba(255,255,255,0.25)",
                          }}
                        >
                          <Lock sx={{ fontSize: 32 }} />
                        </Box>
                      </Tooltip>
                    )}
                    <Typography
                      variant="caption"
                      sx={{
                        mt: 1,
                        fontWeight: 700,
                        color: patrolFingerprintEnabled
                          ? patrolActionTone.label
                          : "rgba(255,255,255,0.5)",
                        letterSpacing: 1.2,
                        textAlign: "center",
                      }}
                    >
                      {patrolFingerprintEnabled
                        ? patrolPrimaryAction?.mode === "checkout"
                          ? "ออกงาน"
                          : "เข้างาน"
                        : "—"}
                    </Typography>
                  </Box>
                </Box>
              )}
            </Box>
          )}

          <Box
            sx={{
              flexGrow: 1,
              px: 0.5,
              pt: 2,
              display: "flex",
              flexDirection: "column",
              gap: 2,
            }}
          >
            {/* Location Map Section - พิกัดล่าสุดจาก GPS อุปกรณ์ */}
            <Box sx={{ pt: 1 }}>
              <Typography variant="subtitle1" fontWeight={700} sx={{ color: "text.primary", mb: 1, px: 0.5 }}>
                ตำแหน่งปัจจุบัน
              </Typography>
              <Box
                onClick={
                  !schedulesLoading &&
                  (liveLocation != null ||
                    (shift.latitude != null && shift.longitude != null) ||
                    (isPatrolRoleUser &&
                      patrolToday?.eligible &&
                      patrolDisplayTarget.lat != null &&
                      patrolDisplayTarget.lng != null))
                    ? handleOpenMap
                    : undefined
                }
                role={
                  !schedulesLoading &&
                  (liveLocation != null ||
                    (shift.latitude != null && shift.longitude != null) ||
                    (isPatrolRoleUser &&
                      patrolToday?.eligible &&
                      patrolDisplayTarget.lat != null &&
                      patrolDisplayTarget.lng != null))
                    ? "button"
                    : undefined
                }
                aria-label="ดูแผนที่"
                tabIndex={
                  !schedulesLoading &&
                  (liveLocation != null ||
                    (shift.latitude != null && shift.longitude != null) ||
                    (isPatrolRoleUser &&
                      patrolToday?.eligible &&
                      patrolDisplayTarget.lat != null &&
                      patrolDisplayTarget.lng != null))
                    ? 0
                    : -1
                }
                onKeyDown={(e) => {
                  if (
                    (e.key === "Enter" || e.key === " ") &&
                    !schedulesLoading &&
                    (liveLocation != null ||
                      (shift.latitude != null && shift.longitude != null) ||
                      (isPatrolRoleUser &&
                        patrolToday?.eligible &&
                        patrolDisplayTarget.lat != null &&
                        patrolDisplayTarget.lng != null))
                  ) {
                    e.preventDefault();
                    handleOpenMap();
                  }
                }}
                sx={{
                  borderRadius: "16px",
                  overflow: "hidden",
                  height: 192,
                  position: "relative",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.2)" : "rgba(255,255,255,0.7)",
                  backdropFilter: "blur(8px)",
                  boxShadow: theme.palette.mode === "dark" ? "none" : "0 2px 12px rgba(0,0,0,0.06)",
                  cursor:
                    liveLocation != null ||
                    (shift.latitude != null && shift.longitude != null) ||
                    (isPatrolRoleUser &&
                      patrolToday?.eligible &&
                      patrolDisplayTarget.lat != null &&
                      patrolDisplayTarget.lng != null)
                      ? "pointer"
                      : "default",
                }}
              >
                {schedulesLoading ? (
                  <Box sx={{ width: "100%", height: "100%", display: "flex", alignItems: "center", justifyContent: "center", bgcolor: "action.hover" }}>
                    <CircularProgress size={32} />
                  </Box>
                ) : (
                  <>
                    <Box
                      component="img"
                      src={
                        liveLocation
                          ? getStaticMapUrl(liveLocation.latitude, liveLocation.longitude)
                          : isPatrolRoleUser &&
                              patrolToday?.eligible &&
                              patrolDisplayTarget.lat != null &&
                              patrolDisplayTarget.lng != null
                            ? patrolMapImageUrl
                            : shift.mapImageUrl
                      }
                      alt="แผนที่"
                      sx={{ width: "100%", height: "100%", objectFit: "cover", opacity: 0.85 }}
                    />
                    <Box
                      sx={{
                        position: "absolute",
                        inset: 0,
                        background: "linear-gradient(to top, rgba(10,35,66,0.4) 0%, transparent 60%)",
                        pointerEvents: "none",
                      }}
                    />
                    <Box
                      sx={{
                        position: "absolute",
                        bottom: 12,
                        left: 12,
                        right: 12,
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        p: 1.25,
                        borderRadius: 2,
                        bgcolor: theme.palette.mode === "dark"
                          ? "rgba(255,255,255,0.12)"
                          : "rgba(255,255,255,0.9)",
                        backdropFilter: "blur(8px)",
                        border: "1px solid rgba(255,255,255,0.3)",
                      }}
                    >
                      <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                        <Box
                          sx={{
                            width: 32,
                            height: 32,
                            borderRadius: "8px",
                            bgcolor: "rgba(44,165,141,0.2)",
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "center",
                          }}
                        >
                          <Place sx={{ fontSize: 20, color: "#2ca58d" }} />
                        </Box>
                        <Box>
                          <Typography variant="caption" fontWeight={700} color="text.secondary" sx={{ textTransform: "uppercase", fontSize: "10px" }}>
                            พิกัดล่าสุด
                          </Typography>
                          <Typography
                            variant="body2"
                            fontWeight={600}
                            sx={{ color: theme.palette.mode === "dark" ? "text.primary" : "#0a2342" }}
                          >
                            {liveLocationLoading
                              ? "กำลังดึงตำแหน่ง..."
                              : liveLocation
                                ? `${liveLocation.latitude.toFixed(4)}° N, ${liveLocation.longitude.toFixed(4)}° E`
                                : "-"}
                          </Typography>
                        </Box>
                      </Box>
                      <Chip
                        label="LIVE"
                        size="small"
                        sx={{
                          height: 22,
                          fontSize: "10px",
                          fontWeight: 700,
                          bgcolor: "rgba(34,197,94,0.15)",
                          color: "#16a34a",
                          border: "none",
                        }}
                      />
                    </Box>
                  </>
                )}
              </Box>
            </Box>

            {/* Quick Menu Grid - แบบ home.html 3 คอลัมน์ */}
            {activeModal === null && (
              <Box sx={{ display: "grid", gridTemplateColumns: "repeat(3, 1fr)", gap: 1.5 }}>
                {quickActions.map((item) => (
                  <Tooltip
                    key={item.label}
                    title={item.disabled ? item.disabledReason ?? "" : ""}
                    arrow
                    placement="top"
                  >
                    <Box
                      onClick={() => {
                        if (item.disabled) {
                          AddAlert(item.disabledReason ?? "", "warning");
                          return;
                        }
                        item.path ? navigate(item.path) : item.action?.();
                      }}
                      role="button"
                      tabIndex={item.disabled ? -1 : 0}
                      onKeyDown={(e) => {
                        if (e.key === "Enter" || e.key === " ") {
                          e.preventDefault();
                          if (item.disabled) {
                            AddAlert(item.disabledReason ?? "", "warning");
                            return;
                          }
                          item.path ? navigate(item.path) : item.action?.();
                        }
                      }}
                      sx={{
                        gridColumn: item.fullWidth ? "1 / -1" : undefined,
                        p: 2,
                        display: "flex",
                        flexDirection: item.fullWidth ? "row" : "column",
                        alignItems: item.fullWidth ? "center" : "center",
                        justifyContent: item.fullWidth ? "flex-start" : "center",
                        gap: item.fullWidth ? 1.5 : 1,
                        cursor: item.disabled ? "not-allowed" : "pointer",
                        borderRadius: "16px",
                        minHeight: item.fullWidth ? 72 : 100,
                        transition: "all 0.2s ease",
                        opacity: item.disabled ? 0.6 : 1,
                        bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.8)",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.12)",
                        backdropFilter: "blur(8px)",
                        pointerEvents: item.disabled ? "auto" : undefined,
                        "&:hover": {
                          bgcolor: item.disabled
                            ? undefined
                            : theme.palette.mode === "dark"
                              ? "rgba(44,165,141,0.08)"
                              : "rgba(44,165,141,0.06)",
                        },
                        "&:active": { transform: item.disabled ? "none" : "scale(0.98)" },
                      }}
                    >
                    <Box
                      sx={{
                        width: 48,
                        height: 48,
                        borderRadius: "12px",
                        bgcolor: item.iconBg,
                        color: item.iconColor,
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        boxShadow: theme.palette.mode === "dark" ? "none" : "0 1px 4px rgba(0,0,0,0.06)",
                        flexShrink: 0,
                      }}
                    >
                      {item.icon}
                    </Box>
                    <Box sx={{ textAlign: item.fullWidth ? "left" : "center", minWidth: 0, flex: item.fullWidth ? 1 : undefined }}>
                      <Typography
                        variant="caption"
                        fontWeight={700}
                        sx={{
                          display: "block",
                          fontSize: "11px",
                          lineHeight: 1.3,
                          color: "text.primary",
                        }}
                      >
                        {item.label}
                      </Typography>
                      <Typography variant="caption" sx={{ color: item.disabled ? "text.secondary" : "#2ca58d", fontSize: "10px", display: "block", mt: 0.25 }}>
                        {item.subLabel}
                      </Typography>
                    </Box>
                    {item.fullWidth && (
                      <ChevronRight sx={{ fontSize: 24, color: "rgba(44,165,141,0.6)", flexShrink: 0 }} />
                    )}
                  </Box>
                </Tooltip>
                ))}
              </Box>
            )}

            {/* Modal: เลือกประเภทอุบัติเหตุ */}
            {activeModal === "accident_select" && (
              <Box>
                <Typography variant="h6" gutterBottom>
                  เลือกประเภทอุบัติเหตุ
                </Typography>
                <Stack spacing={2}>
                  {accidentTypes.map((type) => (
                    <Card
                      key={type.id}
                      sx={{
                        p: 2,
                        cursor: "pointer",
                        "&:hover": { bgcolor: "action.hover" },
                      }}
                      onClick={() => handleSelectAccidentType(type)}
                    >
                      <Typography variant="body1" fontWeight="bold">
                        {type.label}
                      </Typography>
                    </Card>
                  ))}
                </Stack>
                <Box sx={{ display: "flex", justifyContent: "center", mt: 2 }}>
                  <Button variant="outlined" onClick={handleCancel}>
                    ยกเลิก
                  </Button>
                </Box>
              </Box>
            )}

            {/* Modal: ยืนยันแจ้งอุบัติเหตุ (รุนแรง) */}
            {activeModal === "accident_confirm" && selectedAccidentType && (
              <Card sx={{ p: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    gap: 2,
                  }}
                >
                  <Typography variant="subtitle1" fontWeight="bold" color="error">
                    คุณยืนยันการแจ้งอุบัติเหตุประเภท: {selectedAccidentType.label} ใช่ไหม
                  </Typography>
                  <Stack direction="row" spacing={2}>
                    <Button
                      variant="contained"
                      color="success"
                      onClick={handleAccidentConfirm}
                    >
                      ยืนยัน
                    </Button>
                    <Button variant="outlined" onClick={handleCancel}>
                      ยกเลิก
                    </Button>
                  </Stack>
                  <Button
                    variant="text"
                    color="inherit"
                    onClick={handleBackToAccidentTypes}
                  >
                    เปลี่ยนประเภทอุบัติเหตุ
                  </Button>
                </Box>
              </Card>
            )}

            {/* Modal: ยืนยันสายด่วน 1669 */}
            {activeModal === "emergency_confirm" && (
              <Card sx={{ p: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    gap: 2,
                  }}
                >
                  <Typography variant="subtitle1" color="primary.main">
                    คุณยืนยันการโทรสายด่วน <strong>1669</strong> ใช่ไหม?
                  </Typography>
                  <Stack direction="row" spacing={2}>
                    <Button
                      variant="contained"
                      color="success"
                      onClick={handleEmergencyCall}
                    >
                      โทรเลย
                    </Button>
                    <Button variant="outlined" onClick={handleCancel}>
                      ยกเลิก
                    </Button>
                  </Stack>
                </Box>
              </Card>
            )}

            {/* ข่าวสารและประกาศ - แบบ home.html */}
            {activeModal === null && (
              <Box sx={{ overflow: "hidden" }}>
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.5, px: 0.5 }}>
                  <Typography variant="subtitle1" fontWeight={700} sx={{ color: "text.primary" }}>
                    ข่าวสารและประกาศ
                  </Typography>
                  <Typography
                    component="span"
                    variant="caption"
                    fontWeight={700}
                    sx={{ color: "#2ca58d", cursor: "pointer", "&:hover": { textDecoration: "underline" } }}
                  >
                    ดูทั้งหมด
                  </Typography>
                </Box>

                {notesLoading ? (
                  <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", py: 5, bgcolor: "action.hover", borderRadius: "16px" }}>
                    <CircularProgress size={28} />
                    <Typography variant="body2" color="text.secondary" sx={{ ml: 1.5 }}>กำลังโหลด...</Typography>
                  </Box>
                ) : notesError ? (
                  <Typography variant="body2" color="error" sx={{ py: 3 }}>{notesError}</Typography>
                ) : notes.length === 0 ? (
                  <Box sx={{ py: 5, textAlign: "center", borderRadius: "16px", border: "2px dashed", borderColor: "divider", bgcolor: "action.hover" }}>
                    <Campaign sx={{ fontSize: 48, color: "text.disabled", mb: 1.5, opacity: 0.5 }} />
                    <Typography variant="body2" color="text.secondary">ไม่มีประกาศขณะนี้</Typography>
                  </Box>
                ) : (
                  <Box
                    ref={announcementScrollRef}
                    sx={{
                      display: "flex",
                      gap: 2,
                      overflowX: "auto",
                      overflowY: "hidden",
                      pb: 2,
                      scrollSnapType: "x mandatory",
                      "&::-webkit-scrollbar": { display: "none" },
                      msOverflowStyle: "none",
                      scrollbarWidth: "none",
                    }}
                  >
                    {notes.map((note) => (
                      <Box
                        key={note.id}
                        onClick={() => navigate(`/mobile/guard/announcement/${note.id}`, { state: note })}
                        role="button"
                        tabIndex={0}
                        onKeyDown={(e) => {
                          if (e.key === "Enter" || e.key === " ") {
                            e.preventDefault();
                            navigate(`/mobile/guard/announcement/${note.id}`, { state: note });
                          }
                        }}
                        sx={{
                          flexShrink: 0,
                          width: 280,
                          cursor: "pointer",
                          borderRadius: "16px",
                          overflow: "hidden",
                          scrollSnapAlign: "start",
                          bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.9)",
                          border: "1px solid rgba(44,165,141,0.15)",
                          backdropFilter: "blur(8px)",
                          display: "flex",
                          flexDirection: "column",
                          transition: "all 0.2s ease",
                          "&:hover": {
                            boxShadow: "0 4px 20px rgba(0,0,0,0.08)",
                          },
                        }}
                      >
                        <Box
                          sx={{
                            position: "relative",
                            width: "100%",
                            height: 160,
                            background: note.image_url
                              ? `url("${note.image_url}") center/cover`
                              : note.type === "urgent"
                                ? "linear-gradient(135deg, #f87171 0%, #dc2626 100%)"
                                : "linear-gradient(135deg, #2ca58d 0%, #0d9488 100%)",
                          }}
                        >
                          <Chip
                            label={getNoteTypeLabel(note.type)}
                            size="small"
                            sx={{
                              position: "absolute",
                              top: 12,
                              left: 12,
                              fontSize: "10px",
                              height: 22,
                              fontWeight: 700,
                              bgcolor: note.type === "urgent" ? "#dc2626" : "rgba(44,165,141,0.25)",
                              color: note.type === "urgent" ? "#fff" : "#2ca58d",
                              border: "none",
                            }}
                          />
                        </Box>
                        <Box sx={{ p: 1.5, flex: 1, display: "flex", flexDirection: "column" }}>
                          <Typography
                            variant="subtitle2"
                            fontWeight={700}
                            sx={{
                              color: "text.primary",
                              lineHeight: 1.4,
                              mb: 0.5,
                              display: "-webkit-box",
                              WebkitLineClamp: 2,
                              WebkitBoxOrient: "vertical",
                              overflow: "hidden",
                              fontSize: "0.875rem",
                            }}
                          >
                            {note.title}
                          </Typography>
                          <Typography
                            variant="caption"
                            sx={{
                              color: "text.secondary",
                              display: "-webkit-box",
                              WebkitLineClamp: 2,
                              WebkitBoxOrient: "vertical",
                              overflow: "hidden",
                              fontSize: "0.75rem",
                            }}
                          >
                            {note.description || ""}
                          </Typography>
                          <Box
                            sx={{
                              display: "flex",
                              alignItems: "center",
                              justifyContent: "space-between",
                              mt: "auto",
                              pt: 1.5,
                              borderTop: "1px solid",
                              borderColor: "rgba(44,165,141,0.1)",
                            }}
                          >
                            <Typography variant="caption" color="text.secondary" sx={{ fontSize: "10px" }}>
                              {formatNoteDateShort(note.created_at)}
                            </Typography>
                            <Typography variant="caption" fontWeight={700} sx={{ color: "#0a2342", display: "flex", alignItems: "center", gap: 0.25, fontSize: "0.75rem" }}>
                              อ่านต่อ
                              <ChevronRight sx={{ fontSize: 16 }} />
                            </Typography>
                          </Box>
                        </Box>
                      </Box>
                    ))}
                  </Box>
                )}
              </Box>
            )}
          </Box>
        </Box>
      </AppLayout>

      {/* Modal เข้างาน / ออกงาน */}
      <Dialog
        open={showCheckModal}
        onClose={() => {
          stopCamera();
          setShowCheckModal(false);
        }}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            overflow: "hidden",
            mx: 2,
            my: 2,
            maxHeight: "calc(100vh - 32px)",
            maxWidth: 420,
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            boxShadow:
              theme.palette.mode === "dark"
                ? "0 24px 64px rgba(0,0,0,0.5), 0 0 0 1px rgba(44,165,141,0.1)"
                : "0 24px 64px rgba(10,35,66,0.15), 0 0 0 1px rgba(44,165,141,0.08)",
          },
        }}
        sx={{
          "& .MuiBackdrop-root": {
            backgroundColor: "rgba(0,0,0,0.5)",
            backdropFilter: "blur(8px)",
          },
        }}
      >
        {/* Header - ธีม primary #2ca58d, secondary #0a2342 */}
        <Box
          sx={{
            background:
              checkModalAction === "checkout"
                ? "linear-gradient(135deg, #0a2342 0%, #0d2d52 100%)"
                : "linear-gradient(135deg, #0a2342 0%, rgba(44,165,141,0.25) 100%)",
            px: 2.5,
            py: 2.5,
            borderBottom: "1px solid rgba(44,165,141,0.15)",
          }}
        >
          <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 2 }}>
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography variant="subtitle1" fontWeight={700} sx={{ color: "white", fontSize: "1.05rem" }}>
                {auth?.user?.name || "พนักงานรักษาความปลอดภัย"}
              </Typography>
              <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.9)", display: "block", mt: 0.25 }}>
                รหัส: {auth?.user?.employee_code || auth?.user?.code || "-"}
              </Typography>
            </Box>
            <Box sx={{ flexShrink: 0, textAlign: "right" }}>
              {checkModalAction === "checkout" && attendanceCarryoverCheckout ? (
                <Box
                  sx={{
                    display: "inline-block",
                    px: 1.5,
                    py: 0.5,
                    borderRadius: "999px",
                    bgcolor: "rgba(251,191,36,0.35)",
                    fontSize: "0.7rem",
                    fontWeight: 700,
                    color: "#fbbf24",
                  }}
                >
                  ออกงาน กะค้าง
                </Box>
              ) : (
                <Box
                  sx={{
                    display: "inline-block",
                    px: 1.5,
                    py: 0.5,
                    borderRadius: "999px",
                    bgcolor: "rgba(44,165,141,0.25)",
                    fontSize: "0.7rem",
                    fontWeight: 600,
                    color: "#2ca58d",
                  }}
                >
                  {attendanceCheckedIn ? "ในเวลาปฏิบัติงาน" : "นอกเวลาปฏิบัติงาน"}
                </Box>
              )}
              <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.9)", display: "block", mt: 0.75 }}>
                เข้างาน: {formatCheckInTime()}
              </Typography>
            </Box>
          </Box>
        </Box>

        <DialogContent sx={{ px: 2, py: 2.5, bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8", overflowY: "auto", maxHeight: "calc(100vh - 200px)" }}>
          {checkModalAction === "checkout" && attendanceCarryoverCheckout && attendanceRecordDate && (
            <Box
              sx={{
                mb: 2,
                py: 1.25,
                px: 1.5,
                borderRadius: "12px",
                bgcolor: "rgba(251,191,36,0.15)",
                border: "1px solid rgba(251,191,36,0.45)",
              }}
            >
              <Typography variant="body2" fontWeight={700} sx={{ color: theme.palette.mode === "dark" ? "#fbbf24" : "#92400e" }}>
                ออกงาน กะค้าง
              </Typography>
              <Typography variant="caption" sx={{ display: "block", mt: 0.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.85)" : "#78350f" }}>
                คุณกำลังลงเวลาออกของกะที่เช็คอินเมื่อ {formatThaiDateYmd(attendanceRecordDate)} (ไม่ใช่วันนี้)
              </Typography>
            </Box>
          )}
          {/* Timer Card */}
          <Box
            sx={{
              textAlign: "center",
              py: 2,
              px: 2,
              mb: 2,
              borderRadius: "16px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.15)",
              boxShadow: theme.palette.mode === "dark" ? "none" : "0 2px 8px rgba(10,35,66,0.06)",
            }}
          >
            <Typography variant="caption" sx={{ fontWeight: 600, letterSpacing: 0.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342" }}>
              ระยะเวลาทำงาน
            </Typography>
            <Typography
              variant="h3"
              fontWeight={700}
              sx={{
                fontFamily: "monospace",
                letterSpacing: 4,
                color: theme.palette.mode === "dark" ? "white" : "#0a2342",
                mt: 0.5,
              }}
            >
              {formatTimer(elapsedSeconds)}
            </Typography>
          </Box>

          {/* Location Card */}
          <Box
            sx={{
              display: "flex",
              alignItems: "flex-start",
              gap: 1.5,
              mb: 2,
              p: 2,
              borderRadius: "16px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.15)",
              boxShadow: theme.palette.mode === "dark" ? "none" : "0 2px 8px rgba(10,35,66,0.06)",
            }}
          >
            <Place sx={{ fontSize: 24, color: "#2ca58d", flexShrink: 0, mt: 0.25 }} />
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography variant="caption" sx={{ fontWeight: 600, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342" }}>
                จุดปฏิบัติงาน
              </Typography>
              <Typography variant="body2" fontWeight={600} sx={{ mt: 0.25, lineHeight: 1.5, color: theme.palette.mode === "dark" ? "white" : "#0a2342" }}>
                {scheduleForDisplay?.location_name || scheduleForDisplay?.site_name || "-"}
              </Typography>
            </Box>
          </Box>

          {/* Dress Code Section */}
          <Box sx={{ mb: 2 }}>
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 1.5 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 0.75 }}>
                <CameraAlt sx={{ fontSize: 20, color: "#2ca58d" }} />
                <Typography variant="body2" fontWeight={700} sx={{ color: theme.palette.mode === "dark" ? "white" : "#0a2342" }}>
                  ตรวจสอบการแต่งกาย
                </Typography>
              </Box>
              <IconButton size="small" sx={{ p: 0.5 }} aria-label="ข้อมูล">
                <InfoOutlined sx={{ fontSize: 18, color: "text.disabled" }} />
              </IconButton>
            </Box>

            <canvas ref={canvasRef} style={{ display: "none" }} />

            {cameraActive ? (
              <Box sx={{ borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)", bgcolor: "#000" }}>
                <video
                  ref={videoRef}
                  autoPlay
                  playsInline
                  muted
                  style={{
                    width: "100%",
                    maxHeight: 220,
                    objectFit: "cover",
                    display: "block",
                    transform: facingMode === "user" ? "scaleX(-1)" : "none",
                  }}
                />
                <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", gap: 3, py: 2, bgcolor: "rgba(0,0,0,0.5)" }}>
                  <Box sx={{ width: 40 }} />
                  <IconButton
                    onClick={capturePhoto}
                    sx={{
                      width: 56,
                      height: 56,
                      bgcolor: "white",
                      "&:hover": { bgcolor: "grey.100" },
                    }}
                  >
                    <CameraAlt sx={{ fontSize: 28, color: "text.primary" }} />
                  </IconButton>
                  <IconButton onClick={toggleCamera} sx={{ width: 40, height: 40, color: "white" }}>
                    <FlipCameraIos sx={{ fontSize: 24 }} />
                  </IconButton>
                </Box>
              </Box>
            ) : uniformPhoto ? (
              <Box sx={{ position: "relative", borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)", bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "white" }}>
                <Box component="img" src={uniformPhoto} alt="รูปการแต่งกาย" sx={{ width: "100%", maxHeight: 200, objectFit: "cover", display: "block" }} />
                <Button
                  size="small"
                  variant="contained"
                  onClick={() => { setUniformPhoto(null); startCamera(); }}
                  sx={{
                    position: "absolute",
                    bottom: 10,
                    right: 10,
                    borderRadius: 2,
                    bgcolor: "#2ca58d",
                    color: "white",
                    "&:hover": { bgcolor: "#248f7a" },
                  }}
                >
                  ถ่ายใหม่
                </Button>
              </Box>
            ) : (
              <Box
                onClick={() => startCamera()}
                sx={{
                  width: "100%",
                  py: 4,
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  justifyContent: "center",
                  gap: 1.5,
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(44,165,141,0.3)",
                  bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "white",
                  cursor: "pointer",
                  transition: "all 0.2s",
                  "&:hover": {
                    borderColor: "#2ca58d",
                    bgcolor: "rgba(44,165,141,0.06)",
                  },
                }}
              >
                <Box sx={{ width: 56, height: 56, borderRadius: "50%", bgcolor: "rgba(44,165,141,0.15)", display: "flex", alignItems: "center", justifyContent: "center" }}>
                  <CameraAlt sx={{ fontSize: 28, color: "#2ca58d" }} />
                </Box>
                <Typography variant="body2" fontWeight={500} sx={{ color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342" }}>
                  ถ่ายรูปเพื่อยืนยัน
                </Typography>
              </Box>
            )}
            {cameraError && (
              <Alert
                severity="warning"
                sx={{ mt: 2, textAlign: "left" }}
                action={
                  <Button color="inherit" size="small" onClick={() => void startCamera()}>
                    ลองอีกครั้ง
                  </Button>
                }
                onClose={() => setCameraError(null)}
              >
                {cameraError}
              </Alert>
            )}
          </Box>

          {/* GPS Status */}
          {(() => {
            const siteCoords =
              scheduleForDisplay?.latitude != null && scheduleForDisplay?.longitude != null
                ? { lat: scheduleForDisplay.latitude, lng: scheduleForDisplay.longitude }
                : null;
            const distance =
              gpsLocation && siteCoords
                ? getDistanceMeters(gpsLocation.latitude, gpsLocation.longitude, siteCoords.lat, siteCoords.lng)
                : null;
            const isInsideArea = distance != null ? distance <= ALLOWED_RADIUS_METERS : null;

            return (
              <Box sx={{ mb: 2 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1 }}>
                  <FiberManualRecord
                    sx={{
                      fontSize: 10,
                      color: gpsLocation ? "#2ca58d" : gpsLoading ? "warning.main" : "error.main",
                    }}
                  />
                  <Typography variant="body2" fontWeight={500} sx={{ color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342" }}>
                    GPS: {gpsLoading ? "กำลังค้นหา..." : gpsLocation ? "เปิดใช้งาน" : "ไม่พร้อมใช้งาน"}
                  </Typography>
                </Box>

                {!gpsLoading && gpsLocation && (
                  <Box
                    sx={{
                      p: 1.5,
                      borderRadius: "12px",
                      bgcolor:
                        isInsideArea === null
                          ? "rgba(44,165,141,0.08)"
                          : isInsideArea
                            ? "rgba(44,165,141,0.12)"
                            : "rgba(239,68,68,0.12)",
                      border: "1px solid",
                      borderColor:
                        isInsideArea === null ? "rgba(44,165,141,0.2)" : isInsideArea ? "rgba(44,165,141,0.4)" : "rgba(239,68,68,0.4)",
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "space-between",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75 }}>
                      <LocationOn sx={{ fontSize: 20, color: isInsideArea ? "#2ca58d" : "error.main" }} />
                      <Typography variant="body2" fontWeight={600} sx={{ color: isInsideArea ? "#0d9488" : "error.dark" }}>
                        {isInsideArea === null
                          ? siteCoords === null
                            ? "ไม่มีพิกัดไซต์จากระบบ — เทียบรัศมีไม่ได้ (ให้ผู้ดูแลตั้งที่ตั้งไซต์)"
                            : "ไม่มีข้อมูลจุดปฏิบัติงาน"
                          : isInsideArea
                            ? "อยู่ในพื้นที่"
                            : "อยู่นอกพื้นที่"}
                      </Typography>
                    </Box>
                    {distance != null && (
                      <Typography variant="caption" color="text.secondary">
                        {distance < 1000 ? `${Math.round(distance)} ม.` : `${(distance / 1000).toFixed(1)} กม.`}
                      </Typography>
                    )}
                  </Box>
                )}
              </Box>
            );
          })()}

          {/* Map */}
          <Box
            sx={{
              position: "relative",
              width: "100%",
              height: 140,
              borderRadius: "16px",
              overflow: "hidden",
              mb: 2,
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
            }}
          >
            {gpsLoading ? (
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", height: "100%", bgcolor: "rgba(44,165,141,0.08)" }}>
                <CircularProgress size={24} />
              </Box>
            ) : (
              <>
                <Box
                  component="img"
                  src={
                    gpsLocation
                      ? getStaticMapUrl(
                          gpsLocation.latitude,
                          gpsLocation.longitude
                        )
                      : shift.mapImageUrl
                  }
                  alt="แผนที่"
                  sx={{ width: "100%", height: "100%", objectFit: "cover" }}
                />
                {gpsLocation && (
                  <Box
                    sx={{
                      position: "absolute",
                      top: "50%",
                      left: "50%",
                      transform: "translate(-50%, -90%)",
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "center",
                      pointerEvents: "none",
                    }}
                  >
                    <LocationOn
                      sx={{
                        fontSize: 40,
                        color: "#2ca58d",
                        filter: "drop-shadow(0 2px 4px rgba(0,0,0,0.4))",
                      }}
                    />
                    <Box
                      sx={{
                        width: 8,
                        height: 8,
                        borderRadius: "50%",
                        bgcolor: "rgba(0,0,0,0.25)",
                        mt: -0.5,
                      }}
                    />
                  </Box>
                )}
              </>
            )}
          </Box>

          {/* Confirm Button - ธีม primary #2ca58d, secondary #0a2342 */}
          <Button
            variant="contained"
            fullWidth
            size="large"
            disabled={attendanceActionLoading || gpsLoading || !uniformPhoto}
            sx={{
              py: 1.75,
              borderRadius: "16px",
              fontSize: "1rem",
              fontWeight: 700,
              textTransform: "uppercase",
              letterSpacing: 1.5,
              bgcolor:
                attendanceActionLoading || gpsLoading || !uniformPhoto
                  ? "grey.400"
                  : checkModalConfirmTone.bg,
              color:
                checkModalAction === "checkout" && attendanceCarryoverCheckout
                  ? "#0a2342"
                  : "white",
              boxShadow:
                attendanceActionLoading || gpsLoading || !uniformPhoto
                  ? "none"
                  : `0 4px 20px ${checkModalConfirmTone.shadow}`,
              "&:hover:not(:disabled)": {
                bgcolor: checkModalConfirmTone.hover,
                boxShadow: `0 6px 24px ${checkModalConfirmTone.shadowHover}`,
              },
            }}
            onClick={handleCheckModalConfirm}
          >
            {attendanceActionLoading
              ? "กำลังดำเนินการ..."
              : gpsLoading
                ? "รอ GPS..."
                : !uniformPhoto
                  ? "ถ่ายรูปก่อนยืนยัน"
                  : checkModalAction === "checkin"
                    ? "ยืนยันเข้างาน"
                    : attendanceCarryoverCheckout
                      ? "ยืนยันออกงาน (กะค้าง)"
                      : "ยืนยันออกงาน"}
          </Button>
          <Button
            variant="text"
            color="inherit"
            fullWidth
            onClick={() => { stopCamera(); setShowCheckModal(false); }}
            sx={{ mt: 1.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342", textTransform: "none", fontWeight: 500 }}
          >
            ยกเลิก
          </Button>
        </DialogContent>
      </Dialog>

      <Dialog
        open={showPatrolCheckModal}
        onClose={() => {
          stopPatrolCamera();
          setPatrolUniformPhoto(null);
          setPatrolCameraError(null);
          setShowPatrolCheckModal(false);
        }}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            overflow: "hidden",
            mx: 2,
            my: 2,
            maxHeight: "calc(100vh - 32px)",
            maxWidth: 420,
            border: "1px solid",
            borderColor:
              patrolCheckModalAction === "checkout"
                ? "rgba(59,130,246,0.35)"
                : "rgba(44,165,141,0.35)",
          },
        }}
      >
        <Box
          sx={{
            background: resolvePatrolModalHeaderBg(patrolCheckModalAction),
            px: 2.5,
            py: 2,
            borderBottom: "1px solid",
            borderColor:
              patrolCheckModalAction === "checkout"
                ? "rgba(59,130,246,0.25)"
                : "rgba(44,165,141,0.25)",
            transition: "background 0.35s ease, border-color 0.35s ease",
          }}
        >
          <Typography variant="subtitle1" fontWeight={700} sx={{ color: "white" }}>
            สายตรวจ (Patrol)
          </Typography>
          <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.85)" }}>
            {patrolCheckModalAction === "checkout" ? "ออกงานจากไซต์" : "เข้างานที่ไซต์"}
          </Typography>
        </Box>
        <DialogContent sx={{ px: 2, py: 2, bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8" }}>
          {patrolCheckModalAction === "checkin" && (patrolToday?.sites?.length ?? 0) > 0 && (
            <Typography variant="caption" color="text.secondary" sx={{ display: "block", mb: 1.5 }}>
              ไซต์หลัก (อัตโนมัติ): เลือกจากไซต์ที่ใกล้ตำแหน่งคุณที่สุด
              {(patrolToday?.sites ?? []).every((s) => s.latitude == null || s.longitude == null)
                ? " — ไซต์ยังไม่มีพิกัดในระบบ จึงใช้ไซต์แรกในรายการมอบหมาย"
                : ""}
              {!patrolStrictMainSite ? " — โหมดยืดหยุ่น: บันทึกได้ทุกไซต์หลักในองค์กร (ยังต้องมีงานมอบหมายวันนี้)" : ""}
            </Typography>
          )}

          {patrolCheckModalAction === "checkout" && patrolToday?.active_visit && (patrolToday?.sites?.length ?? 0) > 0 && (
            <Alert severity="info" sx={{ mb: 2, textAlign: "left" }}>
              ถ้าอยู่คนละไซต์กับงานที่เปิดอยู่ สามารถเช็คอินไซต์ใหม่ได้ — ระบบจะปิดงานไซต์เดิมให้อัตโนมัติ
              <Button size="small" sx={{ mt: 1, display: "block" }} onClick={beginPatrolNewSiteCheckIn}>
                ไปไซต์ใหม่ (เช็คอิน)
              </Button>
            </Alert>
          )}

          {patrolCheckModalAction === "checkin" && patrolToday?.active_visit && (
            <Alert severity="warning" sx={{ mb: 2, textAlign: "left" }}>
              จะปิดงานที่ไซต์ &quot;{patrolToday.active_visit.site_label}&quot; อัตโนมัติเมื่อยืนยันเช็คอินไซต์นี้
            </Alert>
          )}

          {patrolCheckModalAction === "checkout" && patrolCheckInTimestamp != null && (
            <Box
              sx={{
                textAlign: "center",
                py: 2,
                px: 2,
                mb: 2,
                borderRadius: "16px",
                bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
                border: "1px solid",
                borderColor: "rgba(245,158,11,0.25)",
              }}
            >
              <Typography
                variant="caption"
                sx={{ fontWeight: 600, letterSpacing: 0.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342" }}
              >
                ระยะเวลาปฏิบัติงาน
              </Typography>
              <Typography
                variant="h3"
                fontWeight={700}
                sx={{
                  fontFamily: "monospace",
                  letterSpacing: 4,
                  color: theme.palette.mode === "dark" ? "#fbbf24" : "#1e3a5f",
                  mt: 0.5,
                }}
              >
                {formatTimer(patrolElapsedSeconds)}
              </Typography>
            </Box>
          )}

          <Box sx={{ mb: 2, p: 1.5, borderRadius: 2, bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white", border: "1px solid rgba(245,158,11,0.2)" }}>
            <Typography variant="caption" color="text.secondary">
              จุดปฏิบัติงาน
            </Typography>
            <Typography variant="body2" fontWeight={600} sx={{ mt: 0.5 }}>
              {patrolDisplayTarget.label}
            </Typography>
          </Box>

          <Box sx={{ mb: 2 }}>
            <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
              <CameraAlt sx={{ fontSize: 20, color: "#f59e0b" }} />
              <Typography variant="body2" fontWeight={700} sx={{ color: theme.palette.mode === "dark" ? "white" : "#0a2342" }}>
                ถ่ายรูปยืนยัน (บังคับ)
              </Typography>
            </Box>

            <canvas ref={patrolCanvasRef} style={{ display: "none" }} />

            {patrolCameraActive ? (
              <Box sx={{ borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(245,158,11,0.35)", bgcolor: "#000" }}>
                <video
                  ref={patrolVideoRef}
                  autoPlay
                  playsInline
                  muted
                  style={{
                    width: "100%",
                    maxHeight: 220,
                    objectFit: "cover",
                    display: "block",
                    transform: patrolFacingMode === "user" ? "scaleX(-1)" : "none",
                  }}
                />
                <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", gap: 3, py: 2, bgcolor: "rgba(0,0,0,0.5)" }}>
                  <Box sx={{ width: 40 }} />
                  <IconButton onClick={capturePatrolPhoto} sx={{ width: 56, height: 56, bgcolor: "white", "&:hover": { bgcolor: "grey.100" } }}>
                    <CameraAlt sx={{ fontSize: 28, color: "text.primary" }} />
                  </IconButton>
                  <IconButton onClick={togglePatrolCamera} sx={{ width: 40, height: 40, color: "white" }}>
                    <FlipCameraIos sx={{ fontSize: 24 }} />
                  </IconButton>
                </Box>
              </Box>
            ) : patrolUniformPhoto ? (
              <Box sx={{ position: "relative", borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(245,158,11,0.35)" }}>
                <Box component="img" src={patrolUniformPhoto} alt="รูป" sx={{ width: "100%", maxHeight: 200, objectFit: "cover", display: "block" }} />
                <Button
                  size="small"
                  variant="contained"
                  onClick={() => {
                    setPatrolUniformPhoto(null);
                    void startPatrolCamera();
                  }}
                  sx={{
                    position: "absolute",
                    bottom: 10,
                    right: 10,
                    borderRadius: 2,
                    bgcolor: "#f59e0b",
                    color: "#0a2342",
                    "&:hover": { bgcolor: "#d97706" },
                  }}
                >
                  ถ่ายใหม่
                </Button>
              </Box>
            ) : (
              <Box
                onClick={() => void startPatrolCamera()}
                sx={{
                  width: "100%",
                  py: 4,
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  justifyContent: "center",
                  gap: 1.5,
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(245,158,11,0.4)",
                  bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "white",
                  cursor: "pointer",
                  "&:hover": { borderColor: "#f59e0b", bgcolor: "rgba(245,158,11,0.06)" },
                }}
              >
                <Box sx={{ width: 56, height: 56, borderRadius: "50%", bgcolor: "rgba(245,158,11,0.15)", display: "flex", alignItems: "center", justifyContent: "center" }}>
                  <CameraAlt sx={{ fontSize: 28, color: "#f59e0b" }} />
                </Box>
                <Typography variant="body2" fontWeight={500} sx={{ color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342" }}>
                  แตะเพื่อถ่ายรูปก่อนยืนยัน
                </Typography>
              </Box>
            )}
            {patrolCameraError && (
              <Alert
                severity="warning"
                sx={{ mt: 2, textAlign: "left" }}
                action={
                  <Button color="inherit" size="small" onClick={() => void startPatrolCamera()}>
                    ลองอีกครั้ง
                  </Button>
                }
                onClose={() => setPatrolCameraError(null)}
              >
                {patrolCameraError}
              </Alert>
            )}
          </Box>

          {(() => {
            const siteCoords =
              patrolDisplayTarget.lat != null && patrolDisplayTarget.lng != null
                ? { lat: patrolDisplayTarget.lat, lng: patrolDisplayTarget.lng }
                : null;
            const distance =
              patrolGpsLocation && siteCoords
                ? getDistanceMeters(patrolGpsLocation.latitude, patrolGpsLocation.longitude, siteCoords.lat, siteCoords.lng)
                : null;
            const isInsideArea = distance != null ? distance <= patrolAllowedRadius : null;

            return (
              <Box sx={{ mb: 2 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1 }}>
                  <FiberManualRecord
                    sx={{
                      fontSize: 10,
                      color: patrolGpsLocation ? "#f59e0b" : patrolGpsLoading ? "warning.main" : "error.main",
                    }}
                  />
                  <Typography variant="body2" fontWeight={500}>
                    GPS: {patrolGpsLoading ? "กำลังค้นหา..." : patrolGpsLocation ? "พร้อม" : "ไม่พร้อม"}
                  </Typography>
                </Box>
                {!patrolGpsLoading && patrolGpsLocation && (
                  <Box
                    sx={{
                      p: 1.5,
                      borderRadius: "12px",
                      bgcolor:
                        patrolCheckModalAction === "checkout" || !patrolStrictMainSite
                          ? "rgba(245,158,11,0.08)"
                          : isInsideArea === null
                            ? "rgba(245,158,11,0.08)"
                            : isInsideArea
                              ? "rgba(34,197,94,0.12)"
                              : "rgba(239,68,68,0.12)",
                      border: "1px solid",
                      borderColor:
                        patrolCheckModalAction === "checkout" || !patrolStrictMainSite
                          ? "rgba(245,158,11,0.25)"
                          : isInsideArea === null
                            ? "rgba(245,158,11,0.25)"
                            : isInsideArea
                              ? "rgba(34,197,94,0.35)"
                              : "rgba(239,68,68,0.35)",
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "space-between",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75 }}>
                      <LocationOn
                        sx={{
                          fontSize: 20,
                          color:
                            patrolCheckModalAction === "checkout" || !patrolStrictMainSite
                              ? "#d97706"
                              : isInsideArea === false
                                ? "error.main"
                                : "#d97706",
                        }}
                      />
                      <Typography variant="body2" fontWeight={600}>
                        {patrolCheckModalAction === "checkout"
                          ? "บันทึกตำแหน่ง GPS ปัจจุบันเมื่อออกงาน"
                          : !patrolStrictMainSite
                            ? "ระยะจากจุดอ้างอิง (เซิร์ฟเวอร์ไม่บังคับรัศมี)"
                            : isInsideArea === null
                              ? "ไม่มีพิกัดไซต์ (ข้ามตรวจรัศมี)"
                              : isInsideArea
                                ? "อยู่ในพื้นที่"
                                : "อยู่นอกพื้นที่"}
                      </Typography>
                    </Box>
                    {distance != null && (
                      <Typography variant="caption" color="text.secondary">
                        {distance < 1000 ? `${Math.round(distance)} ม.` : `${(distance / 1000).toFixed(1)} กม.`}
                      </Typography>
                    )}
                  </Box>
                )}
              </Box>
            );
          })()}

          <Box sx={{ position: "relative", width: "100%", height: 120, borderRadius: 2, overflow: "hidden", mb: 2, border: "1px solid rgba(245,158,11,0.2)" }}>
            {patrolGpsLoading ? (
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", height: "100%" }}>
                <CircularProgress size={24} />
              </Box>
            ) : (
              <>
                <Box
                  component="img"
                  src={
                    patrolGpsLocation
                      ? getStaticMapUrl(patrolGpsLocation.latitude, patrolGpsLocation.longitude)
                      : patrolMapImageUrl
                  }
                  alt="แผนที่"
                  sx={{ width: "100%", height: "100%", objectFit: "cover" }}
                />
                {patrolGpsLocation && (
                  <Box
                    sx={{
                      position: "absolute",
                      top: "50%",
                      left: "50%",
                      transform: "translate(-50%, -90%)",
                      pointerEvents: "none",
                    }}
                  >
                    <LocationOn sx={{ fontSize: 36, color: "#f59e0b", filter: "drop-shadow(0 2px 4px rgba(0,0,0,0.4))" }} />
                  </Box>
                )}
              </>
            )}
          </Box>

          <Button
            variant="contained"
            fullWidth
            size="large"
            disabled={
              patrolActionLoading ||
              patrolGpsLoading ||
              !patrolUniformPhoto ||
              (patrolCheckModalAction === "checkin" &&
                (patrolToday?.sites?.length ?? 0) > 0 &&
                patrolSelectedSiteId == null)
            }
            sx={{
              py: 1.5,
              borderRadius: "16px",
              fontWeight: 700,
              bgcolor:
                patrolActionLoading ||
                patrolGpsLoading ||
                !patrolUniformPhoto ||
                (patrolCheckModalAction === "checkin" &&
                  (patrolToday?.sites?.length ?? 0) > 0 &&
                  patrolSelectedSiteId == null)
                  ? "grey.400"
                  : patrolCheckModalTone.bg,
              color: "white",
              boxShadow:
                patrolActionLoading ||
                patrolGpsLoading ||
                !patrolUniformPhoto ||
                (patrolCheckModalAction === "checkin" &&
                  (patrolToday?.sites?.length ?? 0) > 0 &&
                  patrolSelectedSiteId == null)
                  ? "none"
                  : `0 4px 20px ${patrolCheckModalTone.shadow}`,
              "&:hover:not(:disabled)": {
                bgcolor: patrolCheckModalTone.hover,
                boxShadow: `0 6px 24px ${patrolCheckModalTone.shadowHover}`,
              },
            }}
            onClick={handlePatrolCheckModalConfirm}
          >
            {patrolActionLoading
              ? "กำลังดำเนินการ..."
              : patrolGpsLoading
                ? "รอ GPS..."
                : patrolCheckModalAction === "checkin"
                  ? "ยืนยันเข้างาน"
                  : "ยืนยันออกงาน"}
          </Button>
          <Button
            variant="text"
            fullWidth
            onClick={() => {
              stopPatrolCamera();
              setPatrolUniformPhoto(null);
              setPatrolCameraError(null);
              setShowPatrolCheckModal(false);
            }}
            sx={{ mt: 1, textTransform: "none" }}
          >
            ยกเลิก
          </Button>
        </DialogContent>
      </Dialog>
    </>
  );
};

export default HomeGuard;
