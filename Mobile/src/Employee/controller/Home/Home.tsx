import { actsAsOwnerOrManager } from "@/utils/roleDelegation";
import {
  Box,
  Typography,
  Card,
  Avatar,
  Chip,
  CircularProgress,
  Dialog,
  DialogTitle,
  DialogContent,
  IconButton,
  Button,
  useTheme,
  Tooltip,
  Alert,
} from "@mui/material";
import {
  Security,
  People,
  EventBusy,
  CalendarMonth,
  AttachMoney,
  AccountBalanceWalletOutlined,
  HowToReg,
  Campaign,
  ReportProblem,
  TrendingUp,
  ChevronRight,
  Close,
  LocationOn,
  PersonAdd,
  Gavel,
  Schedule,
  Inventory2,
  QrCodeScanner,
  FmdGood,
  Description,
  FiberManualRecord,
  CameraAlt,
  FlipCameraIos,
  InfoOutlined,
  Place,
  Fingerprint,
  Lock,
  School,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useRef, useMemo, useCallback } from "react";
import { MainContext, HttpContext } from "@/context/Context";
import {
  EMPLOYEE_DAY_OFF_HISTORY_PATH,
  EMPLOYEE_LEAVE_FORM_PATH,
  EMPLOYEE_LEAVE_HISTORY_PATH,
  EMPLOYEE_LEAVE_MANAGEMENT_PATH,
  EMPLOYEE_TRAINING_LIST_PATH,
} from "@/constants/employeePaths";
import { drawAttendancePhotoTimestamp } from "@/utils/stampAttendancePhotoTimestamp";
import { formatTHB } from "../../../utils/formatMoney";

interface DashboardStats {
  show_expense?: boolean;
  show_company_stats?: boolean;
  is_patrol_only?: boolean;
  pending_patrol_surveys?: number;
  patrol_survey_summary?: {
    pending: number;
    submitted: number;
    completed: number;
    total: number;
  } | null;
  total_guards: number;
  total_clients: number;
  today_leaves: number;
  pending_leaves: number;
  total_expense: number;
  today_schedules: number;
  today_attendance: number;
  today_checked_in: number;
  total_incidents: number;
  total_notes: number;
  recent_incidents: {
    id: number;
    name: string;
    severity: string;
    date_time: string;
    incident_location: string;
    created_at: string;
  }[];
  recent_notes: {
    id: number;
    title: string;
    type: string;
    description: string;
    attachment?: string;
    attachment_url?: string | null;
    image_url?: string | null;
    created_at: string;
  }[];
}

interface ExpenseChart {
  labels: string[];
  expenses: number[];
}

const NOTE_TYPE_LABELS: Record<string, string> = {
  urgent: "แจ้งเตือนด่วน",
  announcement: "ประกาศ",
};

function getNoteTypeLabel(type?: string): string {
  return (type && NOTE_TYPE_LABELS[type]) ? NOTE_TYPE_LABELS[type] : NOTE_TYPE_LABELS.announcement;
}

function formatNoteDateShort(iso?: string): string {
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
}

interface LocationData {
  address: string;
  lat: number;
  lng: number;
}

function parseLocationData(description: string): LocationData | null {
  if (!description) return null;
  try {
    const parsed = JSON.parse(description);
    if (
      parsed &&
      typeof parsed.lat === "number" &&
      typeof parsed.lng === "number"
    ) {
      return {
        address: parsed.address || "",
        lat: parsed.lat,
        lng: parsed.lng,
      };
    }
  } catch {
    // ไม่ใช่ JSON — ข้อความธรรมดา
  }
  return null;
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

function openGoogleMaps(lat: number, lng: number) {
  window.open(
    `https://www.google.com/maps?q=${lat},${lng}`,
    "_blank",
    "noopener,noreferrer"
  );
}

const ALLOWED_RADIUS_METERS = 500;

/** โทนสีปุ่ม + พื้นหลังการ์ด เข้างาน / ออกงาน */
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

function resolveAttendanceIdleTone(): AttendanceActionTone {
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

function getDistanceMeters(lat1: number, lng1: number, lat2: number, lng2: number): number {
  const R = 6371000;
  const toRad = (deg: number) => (deg * Math.PI) / 180;
  const dLat = toRad(lat2 - lat1);
  const dLng = toRad(lng2 - lng1);
  const a =
    Math.sin(dLat / 2) ** 2 +
    Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLng / 2) ** 2;
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

interface AssignmentTodayItem {
  kind: "timesheet" | "assignment";
  user_time_attendance_id: number | null;
  client_user_assignment_id: number | null;
  client_name: string;
  location_label: string;
  time_start: string | null;
  time_end: string | null;
  checked_in: boolean;
  checked_out: boolean;
  can_start: boolean;
  site_latitude: number | null;
  site_longitude: number | null;
  site_radius: number | null;
  check_in_photo_url?: string | null;
  check_out_photo_url?: string | null;
  check_in_at?: string | null;
  check_out_at?: string | null;
  is_late?: boolean;
  is_absent?: boolean;
}

const Home = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { auth, AddAlert }: any = useContext(MainContext);
  const isOwnerOrManager = actsAsOwnerOrManager(auth);
  const { Get, PostForm, ErrorResponse } = useContext(HttpContext);
  const [stats, setStats] = useState<DashboardStats | null>(null);
  const [expenseChart, setExpenseChart] = useState<ExpenseChart | null>(null);
  const [loading, setLoading] = useState(true);
  const [checkInLocationsCount, setCheckInLocationsCount] = useState(0);

  const [assignmentItems, setAssignmentItems] = useState<AssignmentTodayItem[]>([]);
  const [assignmentLoading, setAssignmentLoading] = useState(false);
  const [assignmentActionLoading, setAssignmentActionLoading] = useState(false);
  const [showAssignmentCheckModal, setShowAssignmentCheckModal] = useState(false);
  const [assignmentCheckModalAction, setAssignmentCheckModalAction] = useState<"checkin" | "checkout">("checkin");
  const [assignmentActiveRecordId, setAssignmentActiveRecordId] = useState<number | null>(null);
  const [assignmentCheckAssignmentId, setAssignmentCheckAssignmentId] = useState<number | null>(null);
  const [assignmentGpsLocation, setAssignmentGpsLocation] = useState<{ latitude: number; longitude: number } | null>(null);
  const [assignmentGpsLoading, setAssignmentGpsLoading] = useState(false);
  const [assignmentLiveLocation, setAssignmentLiveLocation] = useState<{ latitude: number; longitude: number } | null>(null);
  const [assignmentLiveLocationLoading, setAssignmentLiveLocationLoading] = useState(true);
  const [assignmentUniformPhoto, setAssignmentUniformPhoto] = useState<string | null>(null);
  const [assignmentCameraActive, setAssignmentCameraActive] = useState(false);
  const [assignmentCameraError, setAssignmentCameraError] = useState<string | null>(null);
  const [assignmentFacingMode, setAssignmentFacingMode] = useState<"user" | "environment">("user");
  const assignmentVideoRef = useRef<HTMLVideoElement | null>(null);
  const assignmentCanvasRef = useRef<HTMLCanvasElement | null>(null);
  const assignmentStreamRef = useRef<MediaStream | null>(null);
  const assignmentTimerRef = useRef<ReturnType<typeof setInterval> | null>(null);
  const [assignmentElapsedSeconds, setAssignmentElapsedSeconds] = useState(0);
  const [assignmentCheckInTimestamp, setAssignmentCheckInTimestamp] = useState<number | null>(null);

  const [selectedExpenseMonth, setSelectedExpenseMonth] = useState<number | null>(null);
  const [selectedIncident, setSelectedIncident] = useState<DashboardStats["recent_incidents"][number] | null>(null);
  const announcementScrollRef = useRef<HTMLDivElement>(null);

  const primaryTimesheetAction = useMemo(() => {
    const ts = assignmentItems.filter((i) => i.kind === "timesheet");
    const needIn = ts.find((i) => !i.checked_in);
    if (needIn) return { mode: "checkin" as const, item: needIn };
    const needOut = ts.find((i) => i.checked_in && !i.checked_out);
    if (needOut) return { mode: "checkout" as const, item: needOut };
    return null;
  }, [assignmentItems]);

  const pendingAssignmentOnly = useMemo(
    () =>
      !primaryTimesheetAction
        ? assignmentItems.find(
            (i) => i.kind === "assignment" && i.can_start && i.client_user_assignment_id != null
          ) ?? null
        : null,
    [assignmentItems, primaryTimesheetAction]
  );

  const displayShiftItem: AssignmentTodayItem | null = primaryTimesheetAction?.item ?? pendingAssignmentOnly;

  const assignmentShiftDisplay = useMemo(() => {
    const it = displayShiftItem;
    if (!it) {
      return {
        locationLine: "-",
        timeRange: "-",
        mapImageUrl: getStaticMapUrl(13.7563, 100.5018),
        lat: null as number | null,
        lng: null as number | null,
      };
    }
    const lat = it.site_latitude;
    const lng = it.site_longitude;
    let timeRange =
      it.time_start || it.time_end
        ? `${[it.time_start, it.time_end].filter(Boolean).join(" - ")} น.`
        : "มอบหมายรายวัน";
    if (it.checked_in && it.check_in_at) {
      try {
        const t = new Date(it.check_in_at);
        const hm = t.toLocaleTimeString("th-TH", {
          hour: "2-digit",
          minute: "2-digit",
          hour12: false,
        });
        timeRange = `${timeRange} · เช็คอิน ${hm} น.`;
      } catch {
        /* ignore */
      }
    }
    return {
      locationLine: `${it.client_name} · ${it.location_label}`,
      timeRange,
      mapImageUrl:
        lat != null && lng != null ? getStaticMapUrl(lat, lng) : getStaticMapUrl(13.7563, 100.5018),
      lat,
      lng,
    };
  }, [displayShiftItem]);

  const hasAssignmentFlow = primaryTimesheetAction != null || pendingAssignmentOnly != null;
  const assignmentBlockedByAbsent =
    displayShiftItem != null && displayShiftItem.is_absent === true && !displayShiftItem.checked_in;
  const assignmentFingerprintEnabled =
    (primaryTimesheetAction != null || pendingAssignmentOnly != null) && !assignmentBlockedByAbsent;
  const assignmentShowTimerOnCard =
    !!primaryTimesheetAction?.item.checked_in && primaryTimesheetAction.mode === "checkout";

  const assignmentActionTone = useMemo((): AttendanceActionTone => {
    if (!hasAssignmentFlow) {
      return resolveAttendanceIdleTone();
    }
    if (primaryTimesheetAction?.mode === "checkout") {
      return resolveAttendanceActionTone(true, false);
    }
    return resolveAttendanceActionTone(false, false);
  }, [hasAssignmentFlow, primaryTimesheetAction?.mode]);

  const assignmentCardSurface = useMemo(() => {
    if (!hasAssignmentFlow) {
      return ATTENDANCE_CARD_NEUTRAL;
    }
    return {
      cardBg: assignmentActionTone.cardBg,
      cardGlow: assignmentActionTone.cardGlow,
      captionAccent: assignmentActionTone.captionAccent,
      cardShadow: assignmentActionTone.cardShadow,
    };
  }, [hasAssignmentFlow, assignmentActionTone]);

  const assignmentCheckModalTone = useMemo(
    () => resolveModalConfirmTone(assignmentCheckModalAction, false),
    [assignmentCheckModalAction]
  );

  const assignmentAllowedRadius =
    displayShiftItem?.site_radius && displayShiftItem.site_radius > 0
      ? displayShiftItem.site_radius
      : ALLOWED_RADIUS_METERS;

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;

    const fetchDashboard = async () => {
      setLoading(true);
      try {
        const [statsRes, expenseRes] = await Promise.all([
          Get("dashboard/stats"),
          Get("dashboard/expense-by-month"),
        ]);
        if (statsRes?.data?.data) setStats(statsRes.data.data);
        if (expenseRes?.data?.data) setExpenseChart(expenseRes.data.data);
      } catch (err) {
        console.error("Dashboard fetch error:", err);
      } finally {
        setLoading(false);
      }
    };

    fetchDashboard();
  }, [auth?.status, auth?.user, Get]);

  useEffect(() => {
    if (!auth?.status || !isOwnerOrManager) return;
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
  }, [auth?.status, isOwnerOrManager, Get]);

  const fetchAssignmentToday = useCallback(async () => {
    if (!auth?.status) return;
    setAssignmentLoading(true);
    try {
      const res = await Get("assignment-attendance/today");
      const items = res?.data?.data?.items;
      setAssignmentItems(Array.isArray(items) ? items : []);
    } catch {
      setAssignmentItems([]);
    } finally {
      setAssignmentLoading(false);
    }
  }, [auth?.status, Get]);

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;
    fetchAssignmentToday();
  }, [auth?.status, auth?.user, fetchAssignmentToday]);

  const getCurrentPositionAsync = useCallback((): Promise<{ latitude: number; longitude: number }> => {
    if (!navigator.geolocation) {
      return Promise.reject(new Error("อุปกรณ์นี้ไม่รองรับการระบุตำแหน่ง"));
    }
    return new Promise((resolve, reject) => {
      navigator.geolocation.getCurrentPosition(
        (pos) =>
          resolve({
            latitude: pos.coords.latitude,
            longitude: pos.coords.longitude,
          }),
        (err) => {
          if (err?.code === 1) {
            reject(
              new Error(
                "ไม่ได้รับอนุญาตให้ใช้ตำแหน่ง - โปรดเปิดสิทธิ์ Location ในเบราว์เซอร์เพื่อเช็คอิน/เช็คเอาท์"
              )
            );
          } else if (err?.code === 2) {
            reject(new Error("ไม่สามารถระบุตำแหน่งได้ (Position unavailable)"));
          } else if (err?.code === 3) {
            reject(new Error("หมดเวลาขอตำแหน่ง กรุณาลองใหม่"));
          } else {
            reject(new Error("ขอพิกัดไม่สำเร็จ"));
          }
        },
        { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
      );
    });
  }, []);

  useEffect(() => {
    if (!navigator.geolocation) {
      setAssignmentLiveLocationLoading(false);
      return;
    }
    const tick = () => {
      setAssignmentLiveLocationLoading(true);
      getCurrentPositionAsync()
        .then((pos) => setAssignmentLiveLocation(pos))
        .catch(() => setAssignmentLiveLocation(null))
        .finally(() => setAssignmentLiveLocationLoading(false));
    };
    tick();
    const interval = setInterval(tick, 30000);
    return () => clearInterval(interval);
  }, [getCurrentPositionAsync]);

  useEffect(() => {
    if (assignmentShowTimerOnCard && assignmentCheckInTimestamp) {
      assignmentTimerRef.current = setInterval(() => {
        setAssignmentElapsedSeconds(Math.floor((Date.now() - assignmentCheckInTimestamp) / 1000));
      }, 1000);
    } else {
      if (assignmentTimerRef.current) clearInterval(assignmentTimerRef.current);
      if (!assignmentShowTimerOnCard) setAssignmentElapsedSeconds(0);
    }
    return () => {
      if (assignmentTimerRef.current) clearInterval(assignmentTimerRef.current);
    };
  }, [assignmentShowTimerOnCard, assignmentCheckInTimestamp]);

  const formatAssignmentTimer = (totalSeconds: number): string => {
    const h = Math.floor(totalSeconds / 3600)
      .toString()
      .padStart(2, "0");
    const m = Math.floor((totalSeconds % 3600) / 60)
      .toString()
      .padStart(2, "0");
    const s = (totalSeconds % 60).toString().padStart(2, "0");
    return `${h}:${m}:${s}`;
  };

  const formatAssignmentCheckInTime = (): string => {
    if (assignmentCheckInTimestamp) {
      return new Date(assignmentCheckInTimestamp).toLocaleTimeString("th-TH", {
        hour: "2-digit",
        minute: "2-digit",
      });
    }
    if (displayShiftItem?.time_start) {
      return displayShiftItem.time_start;
    }
    return "-";
  };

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

  const stopAssignmentCamera = () => {
    if (assignmentStreamRef.current) {
      assignmentStreamRef.current.getTracks().forEach((t) => t.stop());
      assignmentStreamRef.current = null;
    }
    setAssignmentCameraActive(false);
  };

  const queryCameraPermissionState = async (): Promise<PermissionState | "unknown"> => {
    try {
      const result = await navigator.permissions.query({ name: "camera" as PermissionName });
      return result.state;
    } catch {
      return "unknown";
    }
  };

  const getAssignmentCameraStream = async (facing: "user" | "environment"): Promise<MediaStream> => {
    if (!navigator.mediaDevices?.getUserMedia) {
      throw new DOMException("Camera API ไม่พร้อมใช้งาน", "NotSupportedError");
    }
    const attempts: MediaStreamConstraints[] = [
      {
        audio: false,
        video: {
          facingMode: { ideal: facing },
          width: { ideal: 640 },
          height: { ideal: 480 },
        },
      },
      { audio: false, video: { facingMode: facing } },
      { audio: false, video: { width: { ideal: 640 }, height: { ideal: 480 } } },
      { audio: false, video: true },
    ];
    let lastErr: unknown;
    for (const constraints of attempts) {
      try {
        return await navigator.mediaDevices.getUserMedia(constraints);
      } catch (e) {
        lastErr = e;
      }
    }
    throw lastErr instanceof Error ? lastErr : new Error(String(lastErr));
  };

  const cameraErrorMessage = (err: unknown): string => {
    const name =
      err && typeof err === "object" && "name" in err ? String((err as DOMException).name) : "";
    if (name === "NotAllowedError" || name === "PermissionDeniedError") {
      return "ไม่ได้รับอนุญาตให้ใช้กล้อง — กดอนุญาตเมื่อเบราว์เซอร์ถาม หรือเปิดไอคอนแม่กุญแจ/ข้อมูลไซต์ที่แถบที่อยู่ แล้วตั้งค่าให้อนุญาตกล้อง";
    }
    if (name === "NotFoundError" || name === "OverconstrainedError") {
      return "ไม่พบกล้องที่ใช้งานได้บนอุปกรณ์นี้ หรือข้อจำกัดกล้องไม่รองรับ — ลองสลับกล้องหน้า/หลัง";
    }
    if (name === "NotReadableError") {
      return "กล้องถูกแอปอื่นใช้งานอยู่ — ปิดแอปที่เปิดกล้องแล้วลองใหม่";
    }
    if (name === "NotSupportedError") {
      return "เบราว์เซอร์หรือแอปนี้ไม่รองรับการเปิดกล้อง — ใช้ Safari / Chrome และเปิดผ่าน HTTPS (หรือ localhost)";
    }
    return "เปิดกล้องไม่สำเร็จ — ตรวจสอบสิทธิ์กล้องในการตั้งค่าเบราว์เซอร์";
  };

  const startAssignmentCamera = async (mode?: "user" | "environment") => {
    const useMode = mode ?? assignmentFacingMode;
    setAssignmentCameraError(null);
    if (!window.isSecureContext) {
      const msg =
        "ต้องเปิดหน้านี้ผ่าน HTTPS หรือ http://localhost เท่านั้น ถึงจะใช้กล้องได้";
      setAssignmentCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    if (!navigator.mediaDevices?.getUserMedia) {
      const msg = cameraErrorMessage(new DOMException("", "NotSupportedError"));
      setAssignmentCameraError(msg);
      AddAlert(msg, "error");
      return;
    }
    try {
      const perm = await queryCameraPermissionState();
      if (perm === "denied") {
        const msg =
          "กล้องถูกบล็อกสำหรับไซต์นี้ — เปิดการตั้งค่าเว็บไซต์ (ไอคอนแม่กุญแจหรือ i) แล้วอนุญาตกล้อง จากนั้นรีเฟรชหน้า";
        setAssignmentCameraError(msg);
        AddAlert(msg, "error");
        return;
      }
    } catch {
      // บางเบราว์เซอร์ไม่รองรับ permissions.query — ไปลอง getUserMedia ต่อ
    }
    try {
      if (assignmentStreamRef.current) {
        assignmentStreamRef.current.getTracks().forEach((t) => t.stop());
        assignmentStreamRef.current = null;
      }
      const stream = await getAssignmentCameraStream(useMode);
      assignmentStreamRef.current = stream;
      setAssignmentCameraActive(true);
      setAssignmentCameraError(null);
      requestAnimationFrame(() => {
        if (assignmentVideoRef.current) {
          assignmentVideoRef.current.srcObject = stream;
          void assignmentVideoRef.current.play();
        }
      });
    } catch (e: unknown) {
      const msg = cameraErrorMessage(e);
      setAssignmentCameraError(msg);
      AddAlert(msg, "error");
    }
  };

  const toggleAssignmentCamera = () => {
    const newMode = assignmentFacingMode === "user" ? "environment" : "user";
    setAssignmentFacingMode(newMode);
    startAssignmentCamera(newMode);
  };

  const captureAssignmentPhoto = () => {
    const video = assignmentVideoRef.current;
    const canvas = assignmentCanvasRef.current;
    if (!video || !canvas) return;
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.setTransform(1, 0, 0, 1, 0, 0);
    if (assignmentFacingMode === "user") {
      ctx.translate(canvas.width, 0);
      ctx.scale(-1, 1);
    }
    ctx.drawImage(video, 0, 0);
    drawAttendancePhotoTimestamp(ctx, canvas.width, canvas.height);
    const dataUrl = canvas.toDataURL("image/jpeg", 0.85);
    setAssignmentUniformPhoto(dataUrl);
    stopAssignmentCamera();
  };

  const handleAssignmentCheckIn = async () => {
    if (assignmentActiveRecordId == null && assignmentCheckAssignmentId == null) return;
    setAssignmentActionLoading(true);
    try {
      const coords = assignmentGpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      if (assignmentActiveRecordId != null) {
        formData.append("user_time_attendance_id", String(assignmentActiveRecordId));
      } else if (assignmentCheckAssignmentId != null) {
        formData.append("assignment_id", String(assignmentCheckAssignmentId));
      }
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      if (assignmentUniformPhoto) {
        formData.append("photo", dataUrlToBlob(assignmentUniformPhoto), "checkin.jpg");
      }
      const res = await PostForm("assignment-attendance/check-in", formData);
      const late = Boolean(res?.data?.data?.is_late);
      AddAlert(
        late
          ? `${res?.data?.message || "ลงเวลาเข้าเรียบร้อย"} — มาสาย`
          : res?.data?.message || "ลงเวลาเข้าเรียบร้อย",
        late ? "warning" : "success"
      );
      setAssignmentCheckAssignmentId(null);
      await fetchAssignmentToday();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setAssignmentActionLoading(false);
    }
  };

  const handleAssignmentCheckOut = async () => {
    if (assignmentActiveRecordId == null) return;
    setAssignmentActionLoading(true);
    try {
      const coords = assignmentGpsLocation ?? (await getCurrentPositionAsync());
      const formData = new FormData();
      formData.append("user_time_attendance_id", String(assignmentActiveRecordId));
      formData.append("latitude", String(coords.latitude));
      formData.append("longitude", String(coords.longitude));
      if (assignmentUniformPhoto) {
        formData.append("photo", dataUrlToBlob(assignmentUniformPhoto), "checkout.jpg");
      }
      const res = await PostForm("assignment-attendance/check-out", formData);
      AddAlert(res?.data?.message || "ลงเวลาออกเรียบร้อย", "success");
      setAssignmentCheckInTimestamp(null);
      await fetchAssignmentToday();
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setAssignmentActionLoading(false);
    }
  };

  const handleAssignmentCheckModalConfirm = async () => {
    stopAssignmentCamera();
    setShowAssignmentCheckModal(false);
    if (assignmentCheckModalAction === "checkin") {
      setAssignmentCheckInTimestamp(Date.now());
      await handleAssignmentCheckIn();
    } else {
      await handleAssignmentCheckOut();
    }
  };

  const handleAssignmentCheckButtonClick = () => {
    if (primaryTimesheetAction) {
      const id = primaryTimesheetAction.item.user_time_attendance_id;
      if (id == null) return;
      setAssignmentCheckAssignmentId(null);
      setAssignmentActiveRecordId(id);
      setAssignmentCheckModalAction(primaryTimesheetAction.mode === "checkin" ? "checkin" : "checkout");
    } else if (pendingAssignmentOnly?.client_user_assignment_id) {
      setAssignmentActiveRecordId(null);
      setAssignmentCheckAssignmentId(pendingAssignmentOnly.client_user_assignment_id);
      setAssignmentCheckModalAction("checkin");
    } else {
      return;
    }
    setAssignmentUniformPhoto(null);
    setAssignmentCameraError(null);
    stopAssignmentCamera();
    setShowAssignmentCheckModal(true);
    setAssignmentGpsLoading(true);
    getCurrentPositionAsync()
      .then((pos) => setAssignmentGpsLocation(pos))
      .catch(() => setAssignmentGpsLocation(null))
      .finally(() => setAssignmentGpsLoading(false));
  };

  const handleAssignmentOpenMap = () => {
    const lat = assignmentLiveLocation?.latitude ?? assignmentShiftDisplay.lat;
    const lng = assignmentLiveLocation?.longitude ?? assignmentShiftDisplay.lng;
    if (lat != null && lng != null) {
      openGoogleMaps(lat, lng);
    }
  };

  const handleSettingClick = () => navigate("/profile");

  const formatNumber = (num: number) =>
    num >= 1000 ? `${(num / 1000).toFixed(1)}k` : String(num);

  const formatCurrency = (num: number) => formatTHB(num);

  const formatDate = (iso?: string) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
    } catch {
      return iso;
    }
  };

  const formatDateTime = (iso?: string) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    } catch {
      return iso;
    }
  };

  const isPatrolOnly = Boolean(stats?.is_patrol_only);
  const canViewExpense = Boolean(stats?.show_expense);

  const statCards: {
    label: string;
    value: number | string;
    icon: React.ReactNode;
    isText?: boolean;
    notify?: boolean;
    path?: string;
  }[] = isPatrolOnly
    ? [
        {
          label: "งานสำรวจรอรับ / ลงพื้นที่",
          value: stats?.patrol_survey_summary?.pending ?? stats?.pending_patrol_surveys ?? 0,
          icon: <Description />,
          notify: (stats?.patrol_survey_summary?.pending ?? stats?.pending_patrol_surveys ?? 0) > 0,
          path: "/patrol-surveys",
        },
        {
          label: "ส่งผลรอ OP ตรวจ",
          value: stats?.patrol_survey_summary?.submitted ?? 0,
          icon: <Schedule />,
          path: "/patrol-surveys",
        },
        {
          label: "สำรวจเสร็จสิ้นแล้ว",
          value: stats?.patrol_survey_summary?.completed ?? 0,
          icon: <HowToReg />,
          path: "/patrol-surveys",
        },
        {
          label: "งานสำรวจทั้งหมด",
          value: stats?.patrol_survey_summary?.total ?? 0,
          icon: <Place />,
          path: "/patrol-surveys",
        },
      ]
    : [
        { label: "พนักงานรักษาความปลอดภัย", value: stats?.total_guards ?? 0, icon: <Security /> },
        { label: "ลูกค้า", value: stats?.total_clients ?? 0, icon: <People /> },
        { label: "ตารางงานวันนี้", value: stats?.today_schedules ?? 0, icon: <CalendarMonth /> },
        { label: "เข้าเวรวันนี้", value: stats?.today_attendance ?? 0, icon: <HowToReg /> },
        { label: "ลาวันนี้", value: stats?.today_leaves ?? 0, icon: <EventBusy /> },
        ...(canViewExpense
          ? [
              {
                label: "ค่าใช้จ่ายรวม",
                value: formatCurrency(stats?.total_expense ?? 0),
                icon: <AttachMoney />,
                isText: true,
              },
            ]
          : []),
      ];

  /** สิทธิ์จาก Backoffice (Role edit) — ถ้า API ส่ง permissions มาใช้กรองเมนูตามนี้ ไม่ใช่ใช้ role เฉยๆ */
  const userPermissions: string[] = Array.isArray(auth?.user?.permissions) ? auth.user.permissions : [];
  const usePermissionBasedMenu = userPermissions.length > 0;

  const hasAnyPermission = (perms: string[]) =>
    perms.length === 0 || perms.some((p) => userPermissions.includes(p));


  const quickActionConfig: {
    label: string;
    subLabel: string;
    icon: React.ReactNode;
    iconBg: string;
    iconColor: string;
    path?: string;
    permissions?: string[];
    requireCheckInLocations?: boolean;
    badgeCount?: number;
  }[] = [
    {
      label: "อบรมออนไลน์",
      subLabel: "คอร์ส เนื้อหา และข้อสอบ",
      icon: <School sx={{ fontSize: 30 }} />,
      iconBg: "#f3e8ff",
      iconColor: "#7c3aed",
      path: EMPLOYEE_TRAINING_LIST_PATH,
      permissions: [],
    },
    {
      label: "แจ้งวันหยุด",
      subLabel: "บันทึกวันหยุดในระบบตารางของคุณ",
      icon: <CalendarMonth sx={{ fontSize: 30 }} />,
      iconBg: "#fce4ec",
      iconColor: "#ad1457",
      path: EMPLOYEE_DAY_OFF_HISTORY_PATH,
      permissions: [],
    },
    {
      label: "การสมัครงาน",
      subLabel: "สมัครงานออนไลน์",
      icon: <PersonAdd sx={{ fontSize: 30 }} />,
      iconBg: "#dbeafe",
      iconColor: "#1d4ed8",
      path: "/job-application",
      permissions: ["manage job application", "show job application", "create job application", "edit job application", "delete job application"],
    },
    {
      label: "ยื่นใบลา",
      subLabel: "ส่งคำขอลาพนักงานออฟฟิศ",
      icon: <EventBusy sx={{ fontSize: 30 }} />,
      iconBg: "#fce7f3",
      iconColor: "#be185d",
      path: EMPLOYEE_LEAVE_FORM_PATH,
      permissions: ["create leave"],
    },
    {
      label: "ประวัติการลา",
      subLabel: "ใบลาของฉัน",
      icon: <CalendarMonth sx={{ fontSize: 30 }} />,
      iconBg: "#e0f2f1",
      iconColor: "#00695c",
      path: EMPLOYEE_LEAVE_HISTORY_PATH,
      permissions: ["create leave", "manage leave"],
    },
    {
      label: "จัดการใบลา",
      subLabel: "อนุมัติ / ตรวจสอบทั้งหมด",
      icon: <EventBusy sx={{ fontSize: 30 }} />,
      iconBg: "#fce7f3",
      iconColor: "#be185d",
      path: EMPLOYEE_LEAVE_MANAGEMENT_PATH,
      permissions: ["manage leave", "leave approve"],
    },
    {
      label: "เหตุการณ์",
      subLabel: "รายงานเหตุการณ์",
      icon: <ReportProblem sx={{ fontSize: 30 }} />,
      iconBg: "#d1fae5",
      iconColor: "#047857",
      path: "/incident-management",
      permissions: ["manage incident", "show incident"],
    },
    {
      label: "ประกาศ",
      subLabel: "จัดการประกาศ",
      icon: <Campaign sx={{ fontSize: 30 }} />,
      iconBg: "#ccfbf1",
      iconColor: "#0d9488",
      path: "/announcement-management",
      permissions: ["manage note", "show note", "create note", "edit note", "delete note"],
    },
    {
      label: "ผู้ร้องเรียน",
      subLabel: "รายการผู้ร้องเรียน",
      icon: <Gavel sx={{ fontSize: 30 }} />,
      iconBg: "#fef3c7",
      iconColor: "#d97706",
      path: "/complainant-management",
      permissions: ["manage complainant", "show complainant", "create complainant", "edit complainant", "delete complainant"],
    },
    {
      label: "ลงเวลาทำงาน",
      subLabel: "ดูรายการลงเวลา",
      icon: <Schedule sx={{ fontSize: 30 }} />,
      iconBg: "#dbeafe",
      iconColor: "#2563eb",
      path: "/attendance-management",
      permissions: ["manage attendance", "show attendance"],
    },
    {
      label: "ติดตามลงเวลา",
      subLabel: "ยังไม่เช็คอิน / มาสาย / ขาดงาน",
      icon: <TrendingUp sx={{ fontSize: 30 }} />,
      iconBg: "#ede9fe",
      iconColor: "#6d28d9",
      path: "/attendance-tracking",
      permissions: ["show attendance missing checkin", "show attendance late absent report"],
    },
    {
      label: "ตรวจจุด",
      subLabel: "รายงานการตรวจจุดรปภ.",
      icon: <LocationOn sx={{ fontSize: 30 }} />,
      iconBg: "#e0f2fe",
      iconColor: "#0ea5e9",
      path: "/spot-check-tracking",
      permissions: ["manage spot check", "show spot check"],
    },
    {
      label: "สำรวจหน้างาน",
      subLabel: "รับงานและส่งผลสำรวจ",
      icon: <Description sx={{ fontSize: 30 }} />,
      iconBg: "#ccfbf1",
      iconColor: "#0f766e",
      path: "/patrol-surveys",
      permissions: ["manage patrol site survey", "manage op site survey", "manage patrol work"],
      badgeCount: stats?.pending_patrol_surveys ?? 0,
    },
    {
      label: "การเบิกของ",
      subLabel: "อนุมัติ / จ่ายสินค้า",
      icon: <Inventory2 sx={{ fontSize: 30 }} />,
      iconBg: "#ede9fe",
      iconColor: "#6d28d9",
      path: "/stock-requisition-management",
      permissions: ["manage stock requisition"],
    },
    {
      label: "สแกน QR สินค้า",
      subLabel: "รับเข้า / จ่ายออกคลัง",
      icon: <QrCodeScanner sx={{ fontSize: 30 }} />,
      iconBg: "#e0f2fe",
      iconColor: "#0284c7",
      path: "/stock-scan",
      permissions: ["manage stock", "create stock movement", "manage stock movement"],
    },
    {
      label: "ใบ slip เงินเดือน",
      subLabel: "ดูรายการสลิปพนักงาน",
      icon: <AttachMoney sx={{ fontSize: 30 }} />,
      iconBg: "#dcfce7",
      iconColor: "#16a34a",
      path: "/payroll-management",
      permissions: ["show payroll", "manage payroll"],
    },
    {
      label: "รับสภาพหนี้",
      subLabel: "หนังสือยอมรับสภาพหนี้",
      icon: <Description sx={{ fontSize: 30 }} />,
      iconBg: "#e0e7ff",
      iconColor: "#4f46e5",
      path: "/accept-the-debt-management",
      permissions: ["manage accept the debt", "show accept the debt"],
    },
    {
      label: "การเบิกเงิน",
      subLabel: "อนุมัติคำขอเบิกเงิน",
      icon: <AccountBalanceWalletOutlined sx={{ fontSize: 30 }} />,
      iconBg: "#dcfce7",
      iconColor: "#16a34a",
      path: "/withdraw-money-management",
      permissions: ["approve withdraw money", "manage withdraw money", "create withdraw money"],
    },
    {
      label: "เช็คอินสถานที่",
      subLabel: "บันทึกการเช็คอิน",
      icon: <FmdGood sx={{ fontSize: 30 }} />,
      iconBg: "#ccfbf1",
      iconColor: "#0d9488",
      path: "/check-in",
      permissions: ["check-in at location", "manage check-in location"],
      requireCheckInLocations: true,
    },
  ];

  const quickActions = quickActionConfig.filter((item) => {
    if (usePermissionBasedMenu) {
      if (!hasAnyPermission(item.permissions ?? [])) return false;
    } else {
      const isExtraItem =
        ["/attendance-management", "/attendance-tracking", "/spot-check-tracking", "/stock-requisition-management", "/stock-scan", "/payroll-management", "/withdraw-money-management", "/check-in"].indexOf(item.path ?? "") >= 0
        || Boolean((item as any).externalUrl);
      if (isExtraItem && !isOwnerOrManager) return false;
    }
    if (item.requireCheckInLocations && checkInLocationsCount <= 0) return false;
    return true;
  });

  const maxExpense = expenseChart
    ? Math.max(...expenseChart.expenses, 1)
    : 1;

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showLogoutButton={true}
        showBackButton={false}
        showSubmitButton={false}
        showBackgroundCircles={false}
        onSettingClick={handleSettingClick}
        showHomeButton={false}
        showBottomNav={true}
        containerSx={{
          backgroundColor: isDark ? "#10221e" : "#f6f8f8",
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
            maxWidth: { xs: "100%", sm: "480px" },
            mx: "auto",
            width: "100%",
            px: 1.5,
          }}
        >
          <Box
            sx={{
              flexGrow: 1,
              pt: 2,
              px: 0.5,
              display: "flex",
              flexDirection: "column",
              gap: 2,
            }}
          >
            {auth?.status && auth?.user && (
              <>
                <Box
                  sx={{
                    mt: 0.5,
                    mx: 0.5,
                    position: "relative",
                    overflow: "hidden",
                    borderRadius: "16px",
                    background: assignmentCardSurface.cardBg,
                    color: "white",
                    p: 2.5,
                    boxShadow: assignmentCardSurface.cardShadow,
                    opacity: assignmentLoading || hasAssignmentFlow ? 1 : 0.9,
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
                      bgcolor: assignmentCardSurface.cardGlow,
                      borderRadius: "50%",
                      filter: "blur(40px)",
                      mr: -4,
                      mt: -4,
                      transition: "background-color 0.35s ease",
                    }}
                  />
                  {assignmentLoading ? (
                    <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, py: 2 }}>
                      <CircularProgress size={36} sx={{ color: "rgba(255,255,255,0.9)" }} />
                      <Typography variant="body2" sx={{ color: "rgba(255,255,255,0.85)" }}>
                        กำลังโหลดมอบหมายลงเวลา
                      </Typography>
                    </Box>
                  ) : (
                    <Box sx={{ position: "relative", zIndex: 1, display: "flex", justifyContent: "space-between", alignItems: "flex-start", gap: 2 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Typography
                          variant="caption"
                          sx={{
                            color: assignmentCardSurface.captionAccent,
                            fontWeight: 600,
                            textTransform: "uppercase",
                            letterSpacing: 1.2,
                            transition: "color 0.35s ease",
                          }}
                        >
                          ลงเวลาตามมอบหมาย (วันนี้)
                        </Typography>
                        <Typography variant="h6" sx={{ fontWeight: 700, mt: 0.5, fontSize: "1.1rem" }}>
                          {hasAssignmentFlow ? assignmentShiftDisplay.timeRange : "ไม่มีมอบหมายในวันนี้"}
                        </Typography>
                        {assignmentShowTimerOnCard && (
                          <Box sx={{ textAlign: "left", mt: 1.5, py: 1, px: 1.5, bgcolor: "rgba(0,0,0,0.15)", borderRadius: 2, display: "inline-block" }}>
                            <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.85)" }}>
                              ระยะเวลาทำงาน
                            </Typography>
                            <Typography
                              variant="body1"
                              sx={{
                                fontFamily: "monospace",
                                fontWeight: 700,
                                letterSpacing: 1,
                                color: assignmentActionTone.label,
                                transition: "color 0.35s ease",
                              }}
                            >
                              {formatAssignmentTimer(assignmentElapsedSeconds)}
                            </Typography>
                          </Box>
                        )}
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 1.5, color: "rgba(255,255,255,0.7)" }}>
                          <LocationOn sx={{ fontSize: 18 }} />
                          <Typography variant="caption">{hasAssignmentFlow ? assignmentShiftDisplay.locationLine : "-"}</Typography>
                        </Box>
                        {hasAssignmentFlow && displayShiftItem?.is_absent && (
                          <Box sx={{ mt: 1 }}>
                            <Chip
                              size="small"
                              label="ขาดงาน (เลยเวลาตัดขาดที่ตั้งไว้ ยังไม่เช็คอิน)"
                              sx={{ bgcolor: "rgba(239,68,68,0.3)", color: "#fecaca", fontWeight: 600, maxWidth: "100%" }}
                            />
                          </Box>
                        )}
                        {hasAssignmentFlow &&
                          displayShiftItem &&
                          !displayShiftItem.checked_in &&
                          displayShiftItem.is_late &&
                          !displayShiftItem.is_absent && (
                            <Box sx={{ mt: 1 }}>
                              <Chip
                                size="small"
                                label="ยังไม่เช็คอิน (ช่วงมาสาย)"
                                sx={{ bgcolor: "rgba(234,179,8,0.3)", color: "#fef9c3", fontWeight: 600, maxWidth: "100%" }}
                              />
                            </Box>
                          )}
                        {hasAssignmentFlow && displayShiftItem?.checked_in && displayShiftItem?.is_late && (
                          <Box sx={{ mt: 1 }}>
                            <Chip
                              size="small"
                              label="มาสาย"
                              sx={{ bgcolor: "rgba(234,179,8,0.3)", color: "#fef9c3", fontWeight: 600 }}
                            />
                          </Box>
                        )}
                      </Box>
                      <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", flexShrink: 0 }}>
                        {assignmentFingerprintEnabled ? (
                          <Tooltip
                            title={
                              primaryTimesheetAction?.mode === "checkout" ? "กดเพื่อออกงาน" : "กดเพื่อเข้างาน"
                            }
                            arrow
                            placement="left"
                          >
                            <IconButton
                              disabled={assignmentActionLoading}
                              onClick={handleAssignmentCheckButtonClick}
                              sx={{
                                width: 64,
                                height: 64,
                                borderRadius: "16px",
                                bgcolor: assignmentActionTone.main,
                                color: assignmentActionTone.iconFg,
                                boxShadow: `0 8px 24px ${assignmentActionTone.shadow}`,
                                "&:hover": {
                                  bgcolor: assignmentActionTone.hover,
                                  boxShadow: `0 10px 28px ${assignmentActionTone.shadowHover}`,
                                },
                                "&.Mui-disabled": {
                                  bgcolor: assignmentActionTone.disabled,
                                  color: assignmentActionTone.iconFg,
                                },
                              }}
                            >
                              <Fingerprint sx={{ fontSize: 40 }} />
                            </IconButton>
                          </Tooltip>
                        ) : (
                          <Tooltip
                            title={
                              assignmentBlockedByAbsent
                                ? "พ้นเวลาตัดขาดแล้ว ไม่สามารถเช็คอิน"
                                : "ไม่มีรายการมอบหมายลงเวลาวันนี้"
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
                            color: assignmentFingerprintEnabled
                              ? assignmentActionTone.label
                              : "rgba(255,255,255,0.5)",
                            letterSpacing: 1.2,
                            textAlign: "center",
                            transition: "color 0.35s ease",
                          }}
                        >
                          {assignmentFingerprintEnabled
                            ? primaryTimesheetAction?.mode === "checkout"
                              ? "ออกงาน"
                              : "เข้างาน"
                            : assignmentBlockedByAbsent
                              ? "ปิดเช็คอิน"
                              : "—"}
                        </Typography>
                      </Box>
                    </Box>
                  )}
                </Box>

                <Box sx={{ pt: 0.5 }}>
                  <Typography variant="subtitle1" fontWeight={700} sx={{ color: labelColor, mb: 1, px: 0.5 }}>
                    ตำแหน่งปัจจุบัน
                  </Typography>
                  <Box
                    onClick={() => {
                      const hasAssignmentMap =
                        assignmentLiveLocation != null ||
                        (assignmentShiftDisplay.lat != null && assignmentShiftDisplay.lng != null);
                      if (hasAssignmentMap) {
                        handleAssignmentOpenMap();
                      }
                    }}
                    role={
                      assignmentLiveLocation != null ||
                      (assignmentShiftDisplay.lat != null && assignmentShiftDisplay.lng != null)
                        ? "button"
                        : undefined
                    }
                    tabIndex={
                      assignmentLiveLocation != null ||
                      (assignmentShiftDisplay.lat != null && assignmentShiftDisplay.lng != null)
                        ? 0
                        : -1
                    }
                    sx={{
                      borderRadius: "16px",
                      overflow: "hidden",
                      height: 160,
                      position: "relative",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      bgcolor: isDark ? "rgba(10,35,66,0.2)" : "rgba(255,255,255,0.7)",
                      cursor:
                        assignmentLiveLocation != null ||
                        (assignmentShiftDisplay.lat != null && assignmentShiftDisplay.lng != null)
                          ? "pointer"
                          : "default",
                    }}
                  >
                    <Box
                      component="img"
                      src={
                        assignmentLiveLocation
                          ? getStaticMapUrl(assignmentLiveLocation.latitude, assignmentLiveLocation.longitude)
                          : assignmentShiftDisplay.mapImageUrl
                      }
                      alt="แผนที่"
                      sx={{ width: "100%", height: "100%", objectFit: "cover", opacity: 0.88 }}
                    />
                    <Box
                      sx={{
                        position: "absolute",
                        bottom: 10,
                        left: 10,
                        right: 10,
                        p: 1,
                        borderRadius: 2,
                        bgcolor: isDark ? "rgba(255,255,255,0.12)" : "rgba(255,255,255,0.92)",
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                      }}
                    >
                      <Typography variant="caption" fontWeight={600} sx={{ color: labelColor }}>
                        {assignmentLiveLocationLoading
                          ? "กำลังดึงตำแหน่ง..."
                          : assignmentLiveLocation
                            ? `${assignmentLiveLocation.latitude.toFixed(4)}°, ${assignmentLiveLocation.longitude.toFixed(4)}°`
                            : "—"}
                      </Typography>
                      <Chip label="LIVE" size="small" sx={{ height: 22, fontSize: "10px", fontWeight: 700, bgcolor: "rgba(34,197,94,0.15)", color: "#16a34a" }} />
                    </Box>
                  </Box>
                </Box>
              </>
            )}

            {loading ? (
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  justifyContent: "center",
                  py: 8,
                  gap: 2,
                }}
              >
                <CircularProgress size={40} />
                <Typography variant="body2" color="text.secondary">
                  กำลังโหลดข้อมูล Dashboard...
                </Typography>
              </Box>
            ) : (
              <>
                {/* Dashboard ภาพรวม - แบบ Home-Owner */}
                <Box>
                  <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 1.5 }}>
                    <Typography variant="h6" fontWeight={700} sx={{ color: isDark ? "#2ca58d" : "#0a2342" }}>
                      ภาพรวม
                    </Typography>
                    <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500 }}>
                      อัปเดตล่าสุด: วันนี้
                    </Typography>
                  </Box>
                  <Box sx={{ display: "grid", gridTemplateColumns: "repeat(2, 1fr)", gap: 1.5 }}>
                    {statCards.map((item) => (
                      <Card
                        key={item.label}
                        elevation={0}
                        onClick={item.path ? () => navigate(item.path!) : undefined}
                        sx={{
                          p: 2,
                          position: "relative",
                          cursor: item.path ? "pointer" : "default",
                          borderRadius: "16px",
                          border: "1px solid",
                          borderColor: "rgba(44,165,141,0.2)",
                          bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                          boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        }}
                      >
                        {item.notify && (
                          <Box
                            sx={{
                              position: "absolute",
                              top: 8,
                              right: 8,
                              minWidth: 20,
                              height: 20,
                              px: 0.6,
                              borderRadius: "999px",
                              bgcolor: "#dc2626",
                              color: "#ffffff",
                              fontSize: "11px",
                              fontWeight: 700,
                              display: "inline-flex",
                              alignItems: "center",
                              justifyContent: "center",
                              boxShadow: "0 2px 6px rgba(220,38,38,0.35)",
                            }}
                          >
                            {item.value}
                          </Box>
                        )}
                        <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1 }}>
                          <Box
                            sx={{
                              width: 40,
                              height: 40,
                              borderRadius: "12px",
                              bgcolor: "rgba(44,165,141,0.15)",
                              color: "#2ca58d",
                              display: "flex",
                              alignItems: "center",
                              justifyContent: "center",
                            }}
                          >
                            {item.icon}
                          </Box>
                          <Typography
                            variant="h5"
                            fontWeight={700}
                            sx={{
                              color: labelColor,
                              lineHeight: 1.2,
                              textAlign: "right",
                              // ยอดเงินหลักล้านกว้างกว่าการ์ดครึ่งจอ
                              ...((item as any).isText && { fontSize: "clamp(0.8rem, 3.9vw, 1.5rem)", minWidth: 0 }),
                            }}
                          >
                            {(item as any).isText ? item.value : formatNumber(item.value as number)}
                          </Typography>
                        </Box>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500, display: "block" }}>
                          {item.label}
                        </Typography>
                      </Card>
                    ))}
                  </Box>
                </Box>

                {/* เมนูลัด - แบบ Guard Home (การ์ดแยก รายการ) */}
                <Box sx={{ mt: 3 }}>
                  <Typography variant="h6" fontWeight={700} sx={{ color: isDark ? "#2ca58d" : "#0a2342", mb: 1.5 }}>
                    เมนูลัด
                  </Typography>
                  <Box sx={{ display: "grid", gridTemplateColumns: "repeat(3, 1fr)", gap: 1.5 }}>
                    {quickActions.map((item) => {
                      const extUrl = (item as any).externalUrl as string | undefined;
                      const isClickable = Boolean(item.path || extUrl);
                      const handleClick = () => {
                        if (extUrl) {
                          window.open(extUrl, "_blank", "noopener,noreferrer");
                        } else if (item.path) {
                          navigate(item.path);
                        }
                      };
                      return (
                      <Box
                        key={item.label}
                        onClick={handleClick}
                        role="button"
                        tabIndex={0}
                        onKeyDown={(e) => {
                          if ((e.key === "Enter" || e.key === " ") && isClickable) {
                            e.preventDefault();
                            handleClick();
                          }
                        }}
                        sx={{
                          p: 2,
                          position: "relative",
                          display: "flex",
                          flexDirection: "column",
                          alignItems: "center",
                          justifyContent: "center",
                          gap: 1,
                          cursor: isClickable ? "pointer" : "default",
                          borderRadius: "16px",
                          minHeight: 100,
                          transition: "all 0.2s ease",
                          bgcolor: isDark ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.8)",
                          border: "1px solid",
                          borderColor: "rgba(44,165,141,0.12)",
                          backdropFilter: "blur(8px)",
                          "&:hover": isClickable
                            ? { bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)" }
                            : {},
                          "&:active": isClickable ? { transform: "scale(0.98)" } : {},
                        }}
                      >
                        {(item.badgeCount ?? 0) > 0 && (
                          <Box
                            sx={{
                              position: "absolute",
                              top: 6,
                              right: 6,
                              minWidth: 20,
                              height: 20,
                              px: 0.6,
                              borderRadius: "999px",
                              bgcolor: "#dc2626",
                              color: "#ffffff",
                              fontSize: "11px",
                              fontWeight: 700,
                              display: "inline-flex",
                              alignItems: "center",
                              justifyContent: "center",
                              boxShadow: "0 2px 6px rgba(220,38,38,0.35)",
                            }}
                          >
                            {item.badgeCount}
                          </Box>
                        )}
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
                            boxShadow: isDark ? "none" : "0 1px 4px rgba(0,0,0,0.06)",
                            flexShrink: 0,
                          }}
                        >
                          {item.icon}
                        </Box>
                        <Box sx={{ textAlign: "center", minWidth: 0 }}>
                          <Typography
                            variant="caption"
                            fontWeight={700}
                            sx={{
                              display: "block",
                              fontSize: "11px",
                              lineHeight: 1.3,
                              color: labelColor,
                            }}
                          >
                            {item.label}
                          </Typography>
                          <Typography variant="caption" sx={{ color: "#2ca58d", fontSize: "10px", display: "block" }}>
                            {item.subLabel}
                          </Typography>
                        </Box>
                      </Box>
                      );
                    })}
                  </Box>
                </Box>

                {/* ค่าใช้จ่ายรายเดือน - แบบ Home-Owner */}
                {canViewExpense && expenseChart && expenseChart.expenses.length > 0 && (
                  <Box sx={{ mt: 3 }}>
                    <Card
                      elevation={0}
                      sx={{
                        p: 2.5,
                        borderRadius: "16px",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      }}
                    >
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 2 }}>
                        <Box>
                          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700, display: "block" }}>
                            ค่าใช้จ่ายรายเดือน ({new Date().getFullYear()})
                          </Typography>
                          <Typography variant="h4" fontWeight={700} sx={{ color: labelColor }}>
                            {selectedExpenseMonth !== null
                              ? formatCurrency(expenseChart.expenses[selectedExpenseMonth])
                              : formatCurrency(expenseChart.expenses.reduce((a, b) => a + b, 0))}
                          </Typography>
                        </Box>
                        <Chip
                          label="ยอดรวมปี"
                          size="small"
                          sx={{
                            bgcolor: "rgba(44,165,141,0.15)",
                            color: "#2ca58d",
                            fontSize: "10px",
                            fontWeight: 700,
                            textTransform: "uppercase",
                          }}
                        />
                      </Box>
                      {/* กราฟแท่ง แบบ HTML */}
                      <Box sx={{ display: "flex", alignItems: "flex-end", gap: 0.5, height: 128, px: 0.5 }}>
                        {expenseChart.expenses.map((val, idx) => {
                          const pct = maxExpense > 0 ? Math.max((val / maxExpense) * 100, val > 0 ? 8 : 4) : 4;
                          const isCurrent = idx === new Date().getMonth();
                          const isSelected = selectedExpenseMonth === idx;
                          return (
                            <Box
                              key={idx}
                              onClick={() => setSelectedExpenseMonth(selectedExpenseMonth === idx ? null : idx)}
                              sx={{
                                flex: 1,
                                height: "100%",
                                display: "flex",
                                alignItems: "flex-end",
                                justifyContent: "center",
                                cursor: "pointer",
                              }}
                            >
                              <Box
                                sx={{
                                  width: "100%",
                                  maxWidth: 24,
                                  height: `${pct}%`,
                                  minHeight: val > 0 ? 8 : 4,
                                  borderRadius: "6px 6px 0 0",
                                  bgcolor: isSelected || isCurrent ? "#2ca58d" : isDark ? "rgba(255,255,255,0.15)" : "rgba(10,35,66,0.12)",
                                  opacity: selectedExpenseMonth !== null && !isSelected && !isCurrent ? 0.5 : 1,
                                }}
                              />
                            </Box>
                          );
                        })}
                      </Box>
                      <Box sx={{ display: "flex", justifyContent: "space-between", mt: 1, px: 0.5 }}>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ม.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>เม.ย.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: "#2ca58d", fontWeight: 700 }}>มิ.ย.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ส.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ต.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ธ.ค.</Typography>
                      </Box>
                    </Card>
                  </Box>
                )}

                {/* ลาที่รอการอนุมัติ */}
                {(stats?.pending_leaves ?? 0) > 0 && (
                  <Card
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: 3,
                      overflow: "hidden",
                      border: "1px solid",
                      borderColor: theme.palette.mode === "dark" ? "rgba(255,167,38,0.3)" : "rgba(245,158,11,0.4)",
                      bgcolor:
                        theme.palette.mode === "dark"
                          ? "rgba(255,167,38,0.08)"
                          : "#fff8e1",
                      cursor: "pointer",
                      boxShadow:
                        theme.palette.mode === "dark"
                          ? "0 4px 24px rgba(0,0,0,0.2)"
                          : "0 4px 20px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04)",
                      "&:hover": { boxShadow: 2 },
                    }}
                  >
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                      }}
                    >
                      <Box
                        sx={{ display: "flex", alignItems: "center", gap: 1.5 }}
                      >
                        <Avatar
                          sx={{
                            width: 40,
                            height: 40,
                            bgcolor: "#fff3e0",
                            color: "#e65100",
                          }}
                        >
                          <EventBusy />
                        </Avatar>
                        <Box>
                          <Typography variant="subtitle2" fontWeight="bold">
                            ใบลารออนุมัติ
                          </Typography>
                          <Typography variant="caption" color="text.secondary">
                            มี {stats?.pending_leaves} รายการที่รอดำเนินการ
                          </Typography>
                        </Box>
                      </Box>
                      <ChevronRight sx={{ color: "text.secondary" }} />
                    </Box>
                  </Card>
                )}

                {/* ข่าวสารและประกาศ - แบบ Guard Home */}
                <Box sx={{ overflow: "hidden" }}>
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.5, px: 0.5 }}>
                    <Typography variant="subtitle1" fontWeight={700} sx={{ color: labelColor }}>
                      ข่าวสารและประกาศ
                    </Typography>
                    <Typography
                      component="span"
                      variant="caption"
                      fontWeight={700}
                      sx={{ color: "#2ca58d", cursor: "pointer", "&:hover": { textDecoration: "underline" } }}
                      onClick={() => navigate("/announcement-management")}
                    >
                      ดูทั้งหมด
                    </Typography>
                  </Box>

                  {!stats?.recent_notes || stats.recent_notes.length === 0 ? (
                    <Box sx={{ py: 5, textAlign: "center", borderRadius: "16px", border: "2px dashed", borderColor: "rgba(44,165,141,0.2)", bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)" }}>
                      <Campaign sx={{ fontSize: 48, color: "#2ca58d", mb: 1.5, opacity: 0.5 }} />
                      <Typography variant="body2" sx={{ color: secondaryColor }}>ไม่มีประกาศขณะนี้</Typography>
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
                      {stats.recent_notes.map((note) => (
                        <Box
                          key={note.id}
                          onClick={() => navigate(`/announcement/${note.id}`, { state: note })}
                          role="button"
                          tabIndex={0}
                          onKeyDown={(e) => {
                            if (e.key === "Enter" || e.key === " ") {
                              e.preventDefault();
                              navigate(`/announcement/${note.id}`, { state: note });
                            }
                          }}
                          sx={{
                            flexShrink: 0,
                            width: 280,
                            cursor: "pointer",
                            borderRadius: "16px",
                            overflow: "hidden",
                            scrollSnapAlign: "start",
                            bgcolor: isDark ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.9)",
                            border: "1px solid rgba(44,165,141,0.15)",
                            backdropFilter: "blur(8px)",
                            display: "flex",
                            flexDirection: "column",
                            transition: "all 0.2s ease",
                            "&:hover": { boxShadow: "0 4px 20px rgba(0,0,0,0.08)" },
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
                                color: labelColor,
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
                                color: secondaryColor,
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
                              <Typography variant="caption" sx={{ color: secondaryColor, fontSize: "10px" }}>
                                {formatNoteDateShort(note.created_at)}
                              </Typography>
                              <Typography variant="caption" fontWeight={700} sx={{ color: labelColor, display: "flex", alignItems: "center", gap: 0.25, fontSize: "0.75rem" }}>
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

                {/* เหตุการณ์ล่าสุด - แบบการ์ดแยก (แสดง 3 รายการ) */}
                <Box>
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.5 }}>
                    <Typography variant="h6" fontWeight={700} sx={{ color: labelColor }}>
                      เหตุการณ์ล่าสุด
                    </Typography>
                    <Typography
                      component="span"
                      variant="caption"
                      fontWeight={700}
                      sx={{ color: "#2ca58d", cursor: "pointer", "&:hover": { textDecoration: "underline" } }}
                      onClick={() => navigate("/incident-management")}
                    >
                      ดูทั้งหมด
                    </Typography>
                  </Box>
                  {stats?.recent_incidents && stats.recent_incidents.length > 0 ? (
                    <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
                      {stats.recent_incidents.slice(0, 3).map((inc) => {
                        const loc = parseLocationData(inc.incident_location);
                        const locationText = loc ? (loc.address || `${loc.lat.toFixed(4)}, ${loc.lng.toFixed(4)}`) : (inc.incident_location || "-");
                        const isHigh = inc.severity === "High";
                        const isMedium = inc.severity === "Medium";
                        const tagLabel = isHigh ? "URGENT" : isMedium ? "MEDIUM" : "GENERAL";
                        const tagBg = isHigh ? "#c62828" : isMedium ? "#e65100" : "#2e7d32";
                        const iconBg = isHigh ? "#ffebee" : isMedium ? "#fff3e0" : "#e8f5e9";
                        const iconColor = isHigh ? "#c62828" : isMedium ? "#e65100" : "#2e7d32";
                        return (
                          <Card
                            key={inc.id}
                            elevation={0}
                            onClick={() => setSelectedIncident(inc)}
                            sx={{
                              p: 2,
                              position: "relative",
                              cursor: "pointer",
                              borderRadius: "16px",
                              border: "1px solid",
                              borderColor: "rgba(44,165,141,0.2)",
                              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                              boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                              "&:hover": { boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(10,35,66,0.08)" },
                            }}
                          >
                            <Chip
                              label={tagLabel}
                              size="small"
                              sx={{
                                position: "absolute",
                                top: 12,
                                right: 12,
                                fontSize: "10px",
                                fontWeight: 700,
                                letterSpacing: "0.05em",
                                height: 22,
                                bgcolor: tagBg,
                                color: "#fff",
                                border: "none",
                              }}
                            />
                            <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5, pr: 5 }}>
                              <Box
                                sx={{
                                  width: 44,
                                  height: 44,
                                  borderRadius: "12px",
                                  bgcolor: iconBg,
                                  color: iconColor,
                                  display: "flex",
                                  alignItems: "center",
                                  justifyContent: "center",
                                  flexShrink: 0,
                                }}
                              >
                                <ReportProblem sx={{ fontSize: 22 }} />
                              </Box>
                              <Box sx={{ flex: 1, minWidth: 0 }}>
                                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 0.25 }}>
                                  {inc.name}
                                </Typography>
                                <Typography variant="body2" sx={{ color: secondaryColor, fontSize: "0.8125rem", mb: 0.5 }}>
                                  {formatDate(inc.date_time)}
                                </Typography>
                                <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                                  <LocationOn sx={{ fontSize: 14, color: secondaryColor, flexShrink: 0 }} />
                                  <Typography variant="caption" sx={{ color: secondaryColor, fontSize: "0.75rem" }} noWrap>
                                    {locationText}
                                  </Typography>
                                </Box>
                              </Box>
                            </Box>
                          </Card>
                        );
                      })}
                    </Box>
                  ) : (
                    <Box
                      sx={{
                        py: 4,
                        textAlign: "center",
                        borderRadius: "16px",
                        border: "2px dashed",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                      }}
                    >
                      <ReportProblem sx={{ fontSize: 40, color: "#2ca58d", mb: 1, opacity: 0.5 }} />
                      <Typography variant="body2" sx={{ color: secondaryColor }}>
                        ไม่มีเหตุการณ์
                      </Typography>
                    </Box>
                  )}
                </Box>
              </>
            )}
          </Box>
        </Box>
      </AppLayout>

      <Dialog
        open={showAssignmentCheckModal}
        onClose={() => {
          stopAssignmentCamera();
          setAssignmentCameraError(null);
          setAssignmentCheckAssignmentId(null);
          setShowAssignmentCheckModal(false);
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
              assignmentCheckModalAction === "checkout"
                ? "rgba(59,130,246,0.35)"
                : "rgba(44,165,141,0.2)",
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
        <Box
          sx={{
            background:
              assignmentCheckModalAction === "checkout"
                ? "linear-gradient(135deg, #0a2342 0%, rgba(59,130,246,0.35) 100%)"
                : "linear-gradient(135deg, #0a2342 0%, rgba(44,165,141,0.25) 100%)",
            px: 2.5,
            py: 2.5,
            borderBottom: "1px solid",
            borderColor:
              assignmentCheckModalAction === "checkout"
                ? "rgba(59,130,246,0.25)"
                : "rgba(44,165,141,0.15)",
            transition: "background 0.35s ease, border-color 0.35s ease",
          }}
        >
          <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 2 }}>
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography variant="subtitle1" fontWeight={700} sx={{ color: "white", fontSize: "1.05rem" }}>
                {auth?.user?.name || "ผู้ใช้"}
              </Typography>
              <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.9)", display: "block", mt: 0.25 }}>
                ลงเวลาตามมอบหมาย
              </Typography>
            </Box>
            <Box sx={{ flexShrink: 0, textAlign: "right" }}>
              <Box
                sx={{
                  display: "inline-block",
                  px: 1.5,
                  py: 0.5,
                  borderRadius: "999px",
                  bgcolor:
                    assignmentCheckModalAction === "checkout"
                      ? "rgba(59,130,246,0.25)"
                      : "rgba(44,165,141,0.25)",
                  fontSize: "0.7rem",
                  fontWeight: 600,
                  color: assignmentCheckModalAction === "checkout" ? "#93c5fd" : "#2ca58d",
                }}
              >
                {assignmentCheckModalAction === "checkout" ? "ในเวลาปฏิบัติงาน" : "นอกเวลาปฏิบัติงาน"}
              </Box>
              <Typography variant="caption" sx={{ color: "rgba(255,255,255,0.9)", display: "block", mt: 0.75 }}>
                เข้างาน: {formatAssignmentCheckInTime()}
              </Typography>
            </Box>
          </Box>
        </Box>

        <DialogContent sx={{ px: 2, py: 2.5, bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8", overflowY: "auto", maxHeight: "calc(100vh - 200px)" }}>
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
              {formatAssignmentTimer(assignmentElapsedSeconds)}
            </Typography>
          </Box>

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
            }}
          >
            <Place sx={{ fontSize: 24, color: "#2ca58d", flexShrink: 0, mt: 0.25 }} />
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography variant="caption" sx={{ fontWeight: 600, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342" }}>
                จุดปฏิบัติงาน
              </Typography>
              <Typography variant="body2" fontWeight={600} sx={{ mt: 0.25, lineHeight: 1.5, color: theme.palette.mode === "dark" ? "white" : "#0a2342" }}>
                {displayShiftItem
                  ? `${displayShiftItem.client_name} — ${displayShiftItem.location_label}`
                  : "-"}
              </Typography>
            </Box>
          </Box>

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

            <canvas ref={assignmentCanvasRef} style={{ display: "none" }} />

            {assignmentCameraActive ? (
              <Box sx={{ borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)", bgcolor: "#000" }}>
                <video
                  ref={assignmentVideoRef}
                  autoPlay
                  playsInline
                  muted
                  style={{
                    width: "100%",
                    maxHeight: 220,
                    objectFit: "cover",
                    display: "block",
                    transform: assignmentFacingMode === "user" ? "scaleX(-1)" : "none",
                  }}
                />
                <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", gap: 3, py: 2, bgcolor: "rgba(0,0,0,0.5)" }}>
                  <Box sx={{ width: 40 }} />
                  <IconButton
                    onClick={captureAssignmentPhoto}
                    sx={{ width: 56, height: 56, bgcolor: "white", "&:hover": { bgcolor: "grey.100" } }}
                  >
                    <CameraAlt sx={{ fontSize: 28, color: "text.primary" }} />
                  </IconButton>
                  <IconButton onClick={toggleAssignmentCamera} sx={{ width: 40, height: 40, color: "white" }}>
                    <FlipCameraIos sx={{ fontSize: 24 }} />
                  </IconButton>
                </Box>
              </Box>
            ) : assignmentUniformPhoto ? (
              <Box sx={{ position: "relative", borderRadius: "16px", overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
                <Box component="img" src={assignmentUniformPhoto} alt="รูป" sx={{ width: "100%", maxHeight: 200, objectFit: "cover", display: "block" }} />
                <Button
                  size="small"
                  variant="contained"
                  onClick={() => {
                    setAssignmentUniformPhoto(null);
                    startAssignmentCamera();
                  }}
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
                onClick={() => startAssignmentCamera()}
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
                  "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.06)" },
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
            {assignmentCameraError && (
              <Alert
                severity="warning"
                sx={{ mt: 2, textAlign: "left" }}
                action={
                  <Button color="inherit" size="small" onClick={() => startAssignmentCamera()}>
                    ลองอีกครั้ง
                  </Button>
                }
                onClose={() => setAssignmentCameraError(null)}
              >
                {assignmentCameraError}
              </Alert>
            )}
          </Box>

          {(() => {
            const siteCoords =
              displayShiftItem?.site_latitude != null && displayShiftItem?.site_longitude != null
                ? { lat: displayShiftItem.site_latitude, lng: displayShiftItem.site_longitude }
                : null;
            const distance =
              assignmentGpsLocation && siteCoords
                ? getDistanceMeters(
                    assignmentGpsLocation.latitude,
                    assignmentGpsLocation.longitude,
                    siteCoords.lat,
                    siteCoords.lng
                  )
                : null;
            const isInsideArea = distance != null ? distance <= assignmentAllowedRadius : null;

            return (
              <Box sx={{ mb: 2 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1 }}>
                  <FiberManualRecord
                    sx={{
                      fontSize: 10,
                      color: assignmentGpsLocation ? "#2ca58d" : assignmentGpsLoading ? "warning.main" : "error.main",
                    }}
                  />
                  <Typography variant="body2" fontWeight={500} sx={{ color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342" }}>
                    GPS: {assignmentGpsLoading ? "กำลังค้นหา..." : assignmentGpsLocation ? "เปิดใช้งาน" : "ไม่พร้อมใช้งาน"}
                  </Typography>
                </Box>

                {!assignmentGpsLoading && assignmentGpsLocation && (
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
                      <LocationOn sx={{ fontSize: 20, color: isInsideArea === false ? "error.main" : "#2ca58d" }} />
                      <Typography variant="body2" fontWeight={600} sx={{ color: isInsideArea === false ? "error.dark" : "#0d9488" }}>
                        {isInsideArea === null ? "ไม่มีข้อมูลจุดปฏิบัติงาน" : isInsideArea ? "อยู่ในพื้นที่" : "อยู่นอกพื้นที่"}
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
            {assignmentGpsLoading ? (
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", height: "100%", bgcolor: "rgba(44,165,141,0.08)" }}>
                <CircularProgress size={24} />
              </Box>
            ) : (
              <>
                <Box
                  component="img"
                  src={
                    assignmentGpsLocation
                      ? getStaticMapUrl(assignmentGpsLocation.latitude, assignmentGpsLocation.longitude)
                      : assignmentShiftDisplay.mapImageUrl
                  }
                  alt="แผนที่"
                  sx={{ width: "100%", height: "100%", objectFit: "cover" }}
                />
                {assignmentGpsLocation && (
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
                    <LocationOn sx={{ fontSize: 40, color: "#2ca58d", filter: "drop-shadow(0 2px 4px rgba(0,0,0,0.4))" }} />
                  </Box>
                )}
              </>
            )}
          </Box>

          <Button
            variant="contained"
            fullWidth
            size="large"
            disabled={assignmentActionLoading || assignmentGpsLoading}
            sx={{
              py: 1.75,
              borderRadius: "16px",
              fontSize: "1rem",
              fontWeight: 700,
              textTransform: "uppercase",
              letterSpacing: 1.5,
              bgcolor:
                assignmentActionLoading || assignmentGpsLoading
                  ? "grey.400"
                  : assignmentCheckModalTone.bg,
              color: "white",
              boxShadow:
                assignmentActionLoading || assignmentGpsLoading
                  ? "none"
                  : `0 4px 20px ${assignmentCheckModalTone.shadow}`,
              "&:hover:not(:disabled)": {
                bgcolor: assignmentCheckModalTone.hover,
                boxShadow: `0 6px 24px ${assignmentCheckModalTone.shadowHover}`,
              },
            }}
            onClick={handleAssignmentCheckModalConfirm}
          >
            {assignmentActionLoading
              ? "กำลังดำเนินการ..."
              : assignmentGpsLoading
                ? "รอ GPS..."
                : assignmentCheckModalAction === "checkin"
                  ? "ยืนยันเข้างาน"
                  : "ยืนยันออกงาน"}
          </Button>
          <Button
            variant="text"
            color="inherit"
            fullWidth
            onClick={() => {
              stopAssignmentCamera();
              setAssignmentCameraError(null);
              setAssignmentCheckAssignmentId(null);
              setShowAssignmentCheckModal(false);
            }}
            sx={{ mt: 1.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342", textTransform: "none", fontWeight: 500 }}
          >
            ยกเลิก
          </Button>
        </DialogContent>
      </Dialog>

      {/* Incident Detail Dialog */}
      <Dialog
        open={selectedIncident !== null}
        onClose={() => setSelectedIncident(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{ sx: { borderRadius: 2, mx: 1 } }}
      >
        {selectedIncident && (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "flex-start",
                justifyContent: "space-between",
                gap: 1,
                pt: 2,
                pb: 0,
              }}
            >
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Chip
                  label={selectedIncident.severity || "-"}
                  size="small"
                  sx={{
                    mb: 1,
                    fontSize: "0.7rem",
                    height: 22,
                    bgcolor:
                      selectedIncident.severity === "High"
                        ? "#c62828"
                        : selectedIncident.severity === "Medium"
                          ? "#e65100"
                          : "#2e7d32",
                    color: "#fff",
                  }}
                />
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  component="span"
                  display="block"
                >
                  {selectedIncident.name}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedIncident(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
              >
                <Close />
              </IconButton>
            </DialogTitle>
            <DialogContent sx={{ pt: 1.5, pb: 2 }}>
              {(() => {
                const loc = parseLocationData(
                  selectedIncident.incident_location
                );
                return (
                  <Box
                    sx={{
                      display: "flex",
                      flexDirection: "column",
                      gap: 1.5,
                    }}
                  >
                    {/* สถานที่เกิดเหตุ */}
                    <Box>
                      <Typography variant="caption" color="text.secondary">
                        สถานที่เกิดเหตุ
                      </Typography>
                      {loc ? (
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "flex-start",
                            gap: 0.5,
                            mt: 0.5,
                          }}
                        >
                          <LocationOn
                            sx={{
                              fontSize: 18,
                              color: "error.main",
                              mt: 0.2,
                              flexShrink: 0,
                            }}
                          />
                          <Typography variant="body2" fontWeight="bold">
                            {loc.address ||
                              `${loc.lat.toFixed(4)}, ${loc.lng.toFixed(4)}`}
                          </Typography>
                        </Box>
                      ) : (
                        <Typography variant="body2" fontWeight="bold">
                          {selectedIncident.incident_location || "-"}
                        </Typography>
                      )}
                    </Box>

                    {/* แผนที่ */}
                    {loc && (
                      <Box
                        onClick={() => openGoogleMaps(loc.lat, loc.lng)}
                        sx={{
                          position: "relative",
                          width: "100%",
                          height: 200,
                          borderRadius: 2,
                          overflow: "hidden",
                          cursor: "pointer",
                          bgcolor: theme.palette.action.hover,
                          "&:hover": { opacity: 0.92 },
                        }}
                      >
                        <Box
                          component="img"
                          src={getStaticMapUrl(loc.lat, loc.lng)}
                          alt="แผนที่"
                          sx={{
                            width: "100%",
                            height: "100%",
                            objectFit: "cover",
                          }}
                        />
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
                              color: "error.main",
                              filter:
                                "drop-shadow(0 2px 4px rgba(0,0,0,0.4))",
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
                        <Box
                          sx={{
                            position: "absolute",
                            bottom: 0,
                            left: 0,
                            right: 0,
                            py: 0.5,
                            textAlign: "center",
                            fontSize: "0.75rem",
                            fontWeight: "bold",
                            color: "white",
                            background:
                              "linear-gradient(transparent, rgba(0,0,0,0.6))",
                            borderBottomLeftRadius: 8,
                            borderBottomRightRadius: 8,
                          }}
                        >
                          แตะเพื่อเปิด Google Maps
                        </Box>
                      </Box>
                    )}

                    {/* วันที่/เวลา */}
                    <Box>
                      <Typography variant="caption" color="text.secondary">
                        วันที่/เวลา
                      </Typography>
                      <Typography variant="body2" fontWeight="bold">
                        {formatDateTime(selectedIncident.date_time)}
                      </Typography>
                    </Box>

                    {/* ความรุนแรง */}
                    <Box>
                      <Typography variant="caption" color="text.secondary">
                        ความรุนแรง
                      </Typography>
                      <Typography variant="body2" fontWeight="bold">
                        {selectedIncident.severity || "-"}
                      </Typography>
                    </Box>
                  </Box>
                );
              })()}
              <Typography
                variant="caption"
                display="block"
                sx={{ mt: 2, color: "text.secondary", fontSize: "0.75rem" }}
              >
                รายงานเมื่อ {formatDateTime(selectedIncident.created_at)}
              </Typography>
              <Button
                variant="text"
                fullWidth
                onClick={() => setSelectedIncident(null)}
                sx={{ mt: 2, color: "text.secondary" }}
              >
                ปิด
              </Button>
            </DialogContent>
          </>
        )}
      </Dialog>

    </>
  );
};

export default Home;
