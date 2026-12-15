import {
  Box,
  Typography,
  CircularProgress,
  TextField,
  Dialog,
  DialogContent,
  useTheme,
  IconButton,
  LinearProgress,
} from "@mui/material";
import {
  CheckCircleRounded,
  MyLocation,
  KeyboardArrowRight,
  Close,
  FmdGood,
  NotesOutlined,
  AccessTimeRounded,
  CalendarTodayRounded,
  PlaceOutlined,
  LockOutlined,
  PhotoCamera,
} from "@mui/icons-material";
import { useContext, useState, useEffect, useCallback, useMemo, useRef } from "react";
import { MainContext, HttpContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { MapContainer, TileLayer, Marker, useMap } from "react-leaflet";
import "leaflet/dist/leaflet.css";
import "@/utils/leafletConfig";

interface LocationItem {
  id: number;
  name: string;
  instruction?: string | null;
  latitude: number;
  longitude: number;
  radius: number;
  can_upload_lineup_photo?: boolean;
  lineup_photo_url?: string | null;
  lineup_photo_uploaded_by_name?: string | null;
}

interface RecordItem {
  id: number;
  check_in_location_id: number;
  location_name: string;
  check_in_date: string;
  check_in_time: string | null;
  notes?: string | null;
}

interface LocationTotalItem {
  location_id: number;
  location_name: string;
  total_assigned: number;
  checked_in_count: number;
  missing_count: number;
}

/** ล็อกเช็คอินจนกว่าจะถึง 1 ชม. ก่อน lineup_notify (API check-in/lineup-gate) */
interface LineupGateState {
  gate_applies: boolean;
  locked: boolean;
  lineup_notify: string | null;
  unlock_at: string | null;
  lineup_at: string | null;
}

const MAP_ZOOM = 17;

function formatThaiTimeFromIso(iso: string): string {
  const d = new Date(iso);
  if (Number.isNaN(d.getTime())) return iso;
  return d.toLocaleTimeString("th-TH", { hour: "2-digit", minute: "2-digit" });
}

function MapCenterUpdater({ center }: { center: [number, number] }) {
  const map = useMap();
  useEffect(() => {
    map.setView(center, MAP_ZOOM);
  }, [map, center]);
  return null;
}

function SpotMap({ lat, lng, height = 200 }: { lat: number; lng: number; height?: number }) {
  const center: [number, number] = [lat, lng];
  return (
    <Box sx={{ height, width: "100%", borderRadius: "14px", overflow: "hidden" }}>
      <MapContainer center={center} zoom={MAP_ZOOM} style={{ height: "100%", width: "100%" }} scrollWheelZoom={false} zoomControl={false}>
        <TileLayer
          attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
          url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        />
        <MapCenterUpdater center={center} />
        <Marker position={center} />
      </MapContainer>
    </Box>
  );
}

function formatThaiDate(date: Date): string {
  const days = ["อาทิตย์", "จันทร์", "อังคาร", "พุธ", "พฤหัสบดี", "ศุกร์", "เสาร์"];
  const months = ["ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
  return `วัน${days[date.getDay()]}ที่ ${date.getDate()} ${months[date.getMonth()]} ${date.getFullYear() + 543}`;
}

/** สอดคล้อง Home.tsx (patrol) — ลองหลาย constraint ถ้ากล้องหลังไม่รองรับ */
async function getLineupCameraStream(): Promise<MediaStream> {
  if (!navigator.mediaDevices?.getUserMedia) {
    throw new DOMException("Camera API ไม่พร้อมใช้งาน", "NotSupportedError");
  }
  const attempts: MediaStreamConstraints[] = [
    {
      audio: false,
      video: {
        facingMode: { ideal: "environment" },
        width: { ideal: 640 },
        height: { ideal: 480 },
      },
    },
    { audio: false, video: { facingMode: "environment" } },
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
}

function lineupCameraErrorMessage(err: unknown): string {
  const name =
    err && typeof err === "object" && "name" in err ? String((err as DOMException).name) : "";
  if (name === "NotAllowedError" || name === "PermissionDeniedError") {
    return "ไม่ได้รับอนุญาตให้ใช้กล้อง — กดอนุญาตเมื่อเบราว์เซอร์ถาม หรือเปิดการตั้งค่าไซต์แล้วอนุญาตกล้อง";
  }
  if (name === "NotFoundError" || name === "OverconstrainedError") {
    return "ไม่พบกล้องที่ใช้งานได้ — ลองอีกครั้งหรือตรวจสอบอุปกรณ์";
  }
  if (name === "NotReadableError") {
    return "กล้องถูกแอปอื่นใช้งานอยู่ — ปิดแล้วลองใหม่";
  }
  if (name === "NotSupportedError") {
    return "เบราว์เซอร์ไม่รองรับการเปิดกล้อง — ใช้ HTTPS หรือ localhost";
  }
  return "เปิดกล้องไม่สำเร็จ — ตรวจสอบสิทธิ์กล้อง";
}

async function queryLineupCameraPermission(): Promise<PermissionState | "unknown"> {
  try {
    const result = await navigator.permissions.query({ name: "camera" as PermissionName });
    return result.state;
  } catch {
    return "unknown";
  }
}

/** รอจน videoWidth/videoHeight > 0 (ไม่ใช้แค่ readyState — บางเครื่องยังไม่ถึง HAVE_CURRENT_DATA ทั้งที่สตรีมมาแล้ว) */
function waitForLineupVideoDimensions(video: HTMLVideoElement, timeoutMs: number): Promise<void> {
  if (video.videoWidth > 0 && video.videoHeight > 0) {
    return Promise.resolve();
  }
  return new Promise((resolve, reject) => {
    const tryDone = () => {
      if (video.videoWidth > 0 && video.videoHeight > 0) {
        cleanup();
        resolve();
      }
    };
    let tid: ReturnType<typeof setTimeout>;
    const cleanup = () => {
      clearTimeout(tid);
      video.removeEventListener("loadedmetadata", tryDone);
      video.removeEventListener("loadeddata", tryDone);
      video.removeEventListener("canplay", tryDone);
      video.removeEventListener("playing", tryDone);
    };
    tid = setTimeout(() => {
      cleanup();
      reject(new Error("timeout"));
    }, timeoutMs);
    video.addEventListener("loadedmetadata", tryDone);
    video.addEventListener("loadeddata", tryDone);
    video.addEventListener("canplay", tryDone);
    video.addEventListener("playing", tryDone);
    void video.play().then(tryDone).catch(() => {});
  });
}

const TEAL = "#0ea5a0";
const TEAL_LIGHT = "#e0f7f6";

const CheckIn = () => {
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";

  const bg = isDark ? "#0f1a1a" : "#f5f8f9";
  const surface = isDark ? "#182323" : "#ffffff";
  const surfaceMuted = isDark ? "#1e2e2e" : "#f8fbfb";
  const textPrimary = isDark ? "#e8f5f4" : "#1a2e2e";
  const textSecondary = isDark ? "#7ab8b2" : "#5f8a85";
  const borderColor = isDark ? "rgba(255,255,255,0.06)" : "#e4eded";
  const tealDim = isDark ? "rgba(14,165,160,0.22)" : TEAL_LIGHT;

  const { auth, AddAlert } = useContext(MainContext);
  const { Get, Post, PostForm, ErrorResponse } = useContext(HttpContext);

  const [locations, setLocations] = useState<LocationItem[]>([]);
  const [todayRecords, setTodayRecords] = useState<RecordItem[]>([]);
  const [locationTotals, setLocationTotals] = useState<LocationTotalItem[]>([]);
  const [lineupGate, setLineupGate] = useState<LineupGateState | null>(null);
  const [loading, setLoading] = useState(true);
  const [timeTick, setTimeTick] = useState(0);

  const [openModal, setOpenModal] = useState(false);
  const [modalLoc, setModalLoc] = useState<LocationItem | null>(null);
  const [note, setNote] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [lineupUploadingId, setLineupUploadingId] = useState<number | null>(null);
  const [lineupCameraOpen, setLineupCameraOpen] = useState(false);
  const [lineupCameraLocId, setLineupCameraLocId] = useState<number | null>(null);
  const lineupVideoRef = useRef<HTMLVideoElement>(null);
  const lineupStreamRef = useRef<MediaStream | null>(null);

  const fetchData = useCallback(async () => {
    if (!auth?.status) return;
    setLoading(true);
    const gatePromise = Get("check-in/lineup-gate").catch(() => null);
    try {
      const [locRes, recRes, totalsRes] = await Promise.all([
        Get("check-in/locations"),
        Get("check-in/today-records"),
        Get("check-in/location-totals"),
      ]);
      setLocations(
        locRes?.data?.status === "success" && locRes?.data?.data?.locations
          ? locRes.data.data.locations
          : []
      );
      setTodayRecords(
        recRes?.data?.status === "success" && recRes?.data?.data?.records
          ? recRes.data.data.records
          : []
      );
      setLocationTotals(
        totalsRes?.data?.status === "success" && Array.isArray(totalsRes?.data?.data?.totals)
          ? totalsRes.data.data.totals
          : []
      );
    } catch {
      setLocations([]);
      setTodayRecords([]);
      setLocationTotals([]);
    } finally {
      try {
        const gateRes = await gatePromise;
        const g = gateRes?.data?.data;
        if (gateRes?.data?.status === "success" && g && typeof g.gate_applies === "boolean") {
          setLineupGate({
            gate_applies: g.gate_applies,
            locked: Boolean(g.locked),
            lineup_notify: g.lineup_notify ?? null,
            unlock_at: g.unlock_at ?? null,
            lineup_at: g.lineup_at ?? null,
          });
        } else {
          setLineupGate(null);
        }
      } catch {
        setLineupGate(null);
      }
      setLoading(false);
    }
  }, [auth?.status, Get]);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  useEffect(() => {
    const id = window.setInterval(() => setTimeTick((n) => n + 1), 15000);
    return () => window.clearInterval(id);
  }, []);

  const isLineupLocked = useMemo(() => {
    if (!lineupGate?.gate_applies || !lineupGate.unlock_at) return false;
    return Date.now() < new Date(lineupGate.unlock_at).getTime();
  }, [lineupGate, timeTick]);

  const isChecked = (id: number) => todayRecords.some((r) => r.check_in_location_id === id);
  const getRecord = (id: number) => todayRecords.find((r) => r.check_in_location_id === id);
  const checkedCount = locations.filter((l) => isChecked(l.id)).length;
  const totalCount = locations.length;

  const openCheckIn = useCallback(
    (loc: LocationItem) => {
      if (isChecked(loc.id)) {
        AddAlert("เช็คอินที่สถานที่นี้แล้ววันนี้", "error");
        return;
      }
      if (isLineupLocked && lineupGate?.unlock_at) {
        const tOpen = formatThaiTimeFromIso(lineupGate.unlock_at);
        const tLineup = lineupGate.lineup_notify ? `${lineupGate.lineup_notify} น.` : "ร่วมแถว";
        AddAlert(`ยังเช็คอินไม่ได้ เปิดให้เช็คได้ตั้งแต่ ${tOpen} น. (1 ชม. ก่อน ${tLineup})`, "error");
        return;
      }
      setModalLoc(loc);
      setNote("");
      setOpenModal(true);
    },
    [todayRecords, AddAlert, isLineupLocked, lineupGate]
  );

  const handleSubmit = useCallback(async () => {
    if (!modalLoc) return;
    if (isLineupLocked && lineupGate?.unlock_at) {
      AddAlert(
        `ยังเช็คอินไม่ได้ เปิดให้เช็คได้ตั้งแต่ ${formatThaiTimeFromIso(lineupGate.unlock_at)} น.`,
        "error"
      );
      return;
    }
    if (isChecked(modalLoc.id)) {
      AddAlert("เช็คอินที่สถานที่นี้แล้ววันนี้", "error");
      setOpenModal(false);
      setModalLoc(null);
      fetchData();
      return;
    }
    setSubmitting(true);
    try {
      const pos = await new Promise<GeolocationPosition>((resolve, reject) => {
        if (!navigator.geolocation) {
          reject(new Error("เบราว์เซอร์ไม่รองรับการระบุตำแหน่ง"));
          return;
        }
        navigator.geolocation.getCurrentPosition(resolve, reject, {
          enableHighAccuracy: true,
          timeout: 15000,
          maximumAge: 0,
        });
      });
      const res = await Post("check-in", {
        location_id: modalLoc.id,
        latitude: pos.coords.latitude,
        longitude: pos.coords.longitude,
        notes: note.trim() || undefined,
      });
      if (res?.data?.status === "success") {
        AddAlert(res?.data?.message || "เช็คอินสำเร็จ", "success");
        setOpenModal(false);
        setModalLoc(null);
        setNote("");
        fetchData();
      } else {
        AddAlert(ErrorResponse({ response: { data: res?.data } }), "error");
      }
    } catch (err: unknown) {
      const geo = err as { code?: number };
      AddAlert(
        geo?.code === 1
          ? "กรุณาอนุญาตการแชร์ตำแหน่งเพื่อเช็คอิน"
          : typeof geo?.code === "number"
            ? "ไม่สามารถรับตำแหน่งได้ กรุณาลองใหม่"
            : ErrorResponse(err),
        "error"
      );
    } finally {
      setSubmitting(false);
    }
  }, [modalLoc, note, todayRecords, Post, AddAlert, fetchData, ErrorResponse, isLineupLocked, lineupGate]);

  const closeModal = useCallback(() => {
    setOpenModal(false);
    setModalLoc(null);
    setNote("");
  }, []);

  const stopLineupCameraStream = useCallback(() => {
    lineupStreamRef.current?.getTracks().forEach((t) => t.stop());
    lineupStreamRef.current = null;
    if (lineupVideoRef.current) {
      lineupVideoRef.current.srcObject = null;
    }
  }, []);

  const closeLineupCamera = useCallback(() => {
    stopLineupCameraStream();
    setLineupCameraOpen(false);
    setLineupCameraLocId(null);
  }, [stopLineupCameraStream]);

  const uploadLineupWithFile = useCallback(
    async (locId: number, file: File) => {
      setLineupUploadingId(locId);
      try {
        const fd = new FormData();
        fd.append("location_id", String(locId));
        fd.append("photo", file);
        const res = await PostForm("check-in/lineup-photo", fd);
        if (res?.data?.status === "success" && res?.data?.data) {
          const d = res.data.data as {
            lineup_photo_url?: string;
            lineup_photo_uploaded_by_name?: string | null;
          };
          setLocations((prev) =>
            prev.map((l) =>
              l.id === locId
                ? {
                    ...l,
                    lineup_photo_url: d.lineup_photo_url ?? l.lineup_photo_url,
                    lineup_photo_uploaded_by_name:
                      d.lineup_photo_uploaded_by_name ?? l.lineup_photo_uploaded_by_name,
                  }
                : l
            )
          );
          AddAlert(res?.data?.message || "บันทึกภาพรวมแถวแล้ว", "success");
        } else {
          AddAlert(ErrorResponse({ response: { data: res?.data } }), "error");
        }
      } catch (err: unknown) {
        AddAlert(ErrorResponse(err), "error");
      } finally {
        setLineupUploadingId(null);
      }
    },
    [PostForm, AddAlert, ErrorResponse]
  );

  const openLineupCamera = useCallback(
    async (locId: number) => {
      if (!window.isSecureContext) {
        AddAlert(
          "ต้องเปิดหน้านี้ผ่าน HTTPS หรือ http://localhost เท่านั้น ถึงจะใช้กล้องได้",
          "error"
        );
        return;
      }
      if (!navigator.mediaDevices?.getUserMedia) {
        AddAlert(lineupCameraErrorMessage(new DOMException("", "NotSupportedError")), "error");
        return;
      }
      try {
        const perm = await queryLineupCameraPermission();
        if (perm === "denied") {
          AddAlert(
            "กล้องถูกบล็อกสำหรับไซต์นี้ — เปิดการตั้งค่าเว็บไซต์แล้วอนุญาตกล้อง จากนั้นรีเฟรชหน้า",
            "error"
          );
          return;
        }
      } catch {
        /* บางเบราว์เซอร์ไม่รองรับ permissions.query */
      }
      try {
        const stream = await getLineupCameraStream();
        stopLineupCameraStream();
        lineupStreamRef.current = stream;
        setLineupCameraLocId(locId);
        setLineupCameraOpen(true);
      } catch (e: unknown) {
        AddAlert(lineupCameraErrorMessage(e), "error");
      }
    },
    [AddAlert, stopLineupCameraStream]
  );

  /** ผูกสตรีมเข้า video หลัง Dialog เปิด — ใช้ rAF เหมือน Home.tsx */
  useEffect(() => {
    if (!lineupCameraOpen) return;
    const stream = lineupStreamRef.current;
    if (!stream) return;
    const raf = requestAnimationFrame(() => {
      const v = lineupVideoRef.current;
      if (v) {
        v.srcObject = stream;
        void v.play();
      }
    });
    return () => cancelAnimationFrame(raf);
  }, [lineupCameraOpen]);

  const captureLineupPhoto = useCallback(async () => {
    const locId = lineupCameraLocId;
    const video = lineupVideoRef.current;
    if (locId == null || !video) return;
    try {
      await waitForLineupVideoDimensions(video, 15000);
    } catch {
      AddAlert("กล้องยังโหลดไม่เสร็จ — รอสักครู่แล้วกดถ่ายภาพอีกครั้ง", "error");
      return;
    }
    const w = video.videoWidth;
    const h = video.videoHeight;
    if (!w || !h) {
      AddAlert("ยังไม่สามารถถ่ายภาพได้ กรุณาลองใหม่", "error");
      return;
    }
    const canvas = document.createElement("canvas");
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext("2d");
    if (!ctx) {
      AddAlert("ถ่ายภาพไม่สำเร็จ", "error");
      return;
    }
    ctx.drawImage(video, 0, 0, w, h);
    const blob = await new Promise<Blob | null>((resolve) =>
      canvas.toBlob((b) => resolve(b), "image/jpeg", 0.92)
    );
    if (!blob) {
      AddAlert("ถ่ายภาพไม่สำเร็จ", "error");
      return;
    }
    const file = new File([blob], `lineup-${locId}.jpg`, { type: "image/jpeg" });
    closeLineupCamera();
    await uploadLineupWithFile(locId, file);
  }, [lineupCameraLocId, AddAlert, closeLineupCamera, uploadLineupWithFile]);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      containerSx={{
        height: "auto",
        overflowY: "auto",
        minHeight: "100%",
        backgroundColor: bg,
      }}
    >
      <Box sx={{ px: 2.25, pt: 2.5, pb: 14, maxWidth: 520, mx: "auto" }}>
        {/* Header + Date */}
        <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", flexWrap: "wrap", gap: 1, mb: 2.5 }}>
          <Typography sx={{ fontSize: "1.75rem", fontWeight: 800, color: textPrimary, letterSpacing: "-0.4px" }}>
            เช็คอินสถานที่
          </Typography>
          <Box sx={{ display: "flex", alignItems: "center", gap: 0.6 }}>
            <CalendarTodayRounded sx={{ fontSize: 18, color: textSecondary }} />
            <Typography sx={{ fontSize: "0.9rem", color: textSecondary, fontWeight: 500 }}>
              {formatThaiDate(new Date())}
            </Typography>
          </Box>
        </Box>

        {!loading && isLineupLocked && lineupGate?.unlock_at && (
          <Box
            sx={{
              mb: 2,
              px: 2,
              py: 1.5,
              borderRadius: "16px",
              bgcolor: isDark ? "rgba(180, 83, 9, 0.12)" : "#fff7ed",
              border: "1px solid",
              borderColor: isDark ? "rgba(251, 191, 36, 0.25)" : "#fed7aa",
              display: "flex",
              alignItems: "flex-start",
              gap: 1.25,
            }}
          >
            <LockOutlined sx={{ fontSize: 22, color: "#b45309", flexShrink: 0, mt: 0.15 }} />
            <Box sx={{ minWidth: 0 }}>
              <Typography sx={{ fontSize: "0.95rem", fontWeight: 700, color: textPrimary, mb: 0.35 }}>
                การเช็คอินถูกล็อกชั่วคราว
              </Typography>
              <Typography sx={{ fontSize: "0.85rem", color: textSecondary, lineHeight: 1.5 }}>
                เปิดให้เช็คอินได้ตั้งแต่เวลา{" "}
                <Box component="span" sx={{ fontWeight: 700, color: textPrimary }}>
                  {formatThaiTimeFromIso(lineupGate.unlock_at)} น.
                </Box>
                {lineupGate.lineup_notify ? (
                  <>
                    {" "}
                    (1 ชั่วโมงก่อนเวลาร่วมแถว {lineupGate.lineup_notify} น.)
                  </>
                ) : null}
              </Typography>
            </Box>
          </Box>
        )}

        {/* Hero Progress */}
        {!loading && totalCount > 0 && (
          <Box
            sx={{
              mb: 3,
              py: 2.5,
              px: 2.5,
              borderRadius: "20px",
              bgcolor: surface,
              border: "1px solid",
              borderColor,
              boxShadow: isDark ? "none" : "0 4px 20px rgba(0,0,0,0.06)",
              display: "flex",
              alignItems: "center",
              gap: 2.5,
            }}
          >
            <Box sx={{ position: "relative", flexShrink: 0 }}>
              <CircularProgress
                variant="determinate"
                value={totalCount ? (checkedCount / totalCount) * 100 : 0}
                size={72}
                thickness={4}
                sx={{ color: TEAL }}
              />
              <Box
                sx={{
                  position: "absolute",
                  top: "50%",
                  left: "50%",
                  transform: "translate(-50%, -50%)",
                  textAlign: "center",
                  display: "flex",
                  alignItems: "baseline",
                  justifyContent: "center",
                  gap: 0.25,
                }}
              >
                <Typography sx={{ fontSize: "1.25rem", fontWeight: 800, color: textPrimary, lineHeight: 1 }}>
                  {checkedCount}
                </Typography>
                <Typography sx={{ fontSize: "0.95rem", fontWeight: 700, color: textSecondary, lineHeight: 1 }}>
                  /{totalCount}
                </Typography>
              </Box>
            </Box>
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography sx={{ fontSize: "1rem", fontWeight: 700, color: textPrimary, mb: 0.25 }}>
                ความคืบหน้าวันนี้
              </Typography>
              <Typography sx={{ fontSize: "0.85rem", color: textSecondary }}>
                {checkedCount === totalCount
                  ? "เช็คอินครบทุกจุดแล้ว"
                  : `เหลืออีก ${totalCount - checkedCount} จุดที่ยังไม่เช็คอิน`}
              </Typography>
              <LinearProgress
                variant="determinate"
                value={totalCount ? (checkedCount / totalCount) * 100 : 0}
                sx={{
                  mt: 1.25,
                  height: 6,
                  borderRadius: 3,
                  bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#e4eded",
                  "& .MuiLinearProgress-bar": { borderRadius: 3, bgcolor: TEAL },
                }}
              />
            </Box>
          </Box>
        )}

        {/* ภาพรวมจากที่ assign */}
        {!loading && locationTotals.length > 0 && (
          <Box sx={{ mb: 3 }}>
            <Box sx={{ display: "flex", alignItems: "center", gap: 0.7, mb: 1.5 }}>
              <PlaceOutlined sx={{ fontSize: 20, color: TEAL }} />
              <Typography sx={{ fontSize: "0.95rem", fontWeight: 700, color: textPrimary }}>
                ภาพรวมตามจุด
              </Typography>
            </Box>
            <Box
              sx={{
                borderRadius: "16px",
                border: "1px solid",
                borderColor,
                bgcolor: surface,
                overflow: "hidden",
                boxShadow: isDark ? "none" : "0 2px 16px rgba(0,0,0,0.05)",
              }}
            >
              {locationTotals.map((tot, idx) => {
                const pct = tot.total_assigned > 0 ? Math.min(100, (tot.checked_in_count / tot.total_assigned) * 100) : 0;
                return (
                  <Box
                    key={tot.location_id}
                    sx={{
                      px: 2,
                      py: 1.75,
                      borderBottom: idx < locationTotals.length - 1 ? "1px solid" : "none",
                      borderColor: isDark ? "rgba(255,255,255,0.06)" : "#f0f5f5",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 0.75 }}>
                      <Typography sx={{ fontSize: "0.9rem", fontWeight: 600, color: textPrimary }}>
                        {tot.location_name}
                      </Typography>
                      <Typography sx={{ fontSize: "0.9rem", fontWeight: 700, color: pct >= 100 ? TEAL : textSecondary }}>
                        {tot.checked_in_count}/{tot.total_assigned > 0 ? tot.total_assigned : "—"}
                      </Typography>
                    </Box>
                    <LinearProgress
                      variant="determinate"
                      value={pct}
                      sx={{
                        height: 5,
                        borderRadius: 2.5,
                        bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#e8efef",
                        "& .MuiLinearProgress-bar": { borderRadius: 2.5, bgcolor: TEAL },
                      }}
                    />
                    {tot.total_assigned > 0 && tot.missing_count > 0 && (
                      <Typography sx={{ fontSize: "0.75rem", color: "#b45309", mt: 0.5, fontWeight: 500 }}>
                        ยังไม่เช็คอิน {tot.missing_count} คน
                      </Typography>
                    )}
                  </Box>
                );
              })}
            </Box>
          </Box>
        )}

        <Box sx={{ mb: 1.5 }}>
          <Typography sx={{ fontSize: "0.95rem", fontWeight: 700, color: textPrimary }}>
            สถานที่ของฉัน
          </Typography>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5, pt: 1 }}>
            {[1, 2, 3].map((i) => (
              <Box
                key={i}
                sx={{
                  height: 88,
                  borderRadius: "16px",
                  bgcolor: surface,
                  border: "1px solid",
                  borderColor,
                }}
              />
            ))}
          </Box>
        ) : locations.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              px: 2,
              borderRadius: "20px",
              bgcolor: surface,
              border: "1px dashed",
              borderColor,
            }}
          >
            <Box
              sx={{
                width: 72,
                height: 72,
                borderRadius: "20px",
                bgcolor: tealDim,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                mx: "auto",
                mb: 2,
              }}
            >
              <FmdGood sx={{ fontSize: 36, color: TEAL }} />
            </Box>
            <Typography fontWeight={700} sx={{ color: textPrimary, mb: 0.5, fontSize: "1.05rem" }}>
              ไม่มีสถานที่เช็คอิน
            </Typography>
            <Typography sx={{ fontSize: "0.9rem", color: textSecondary, maxWidth: 260, mx: "auto", lineHeight: 1.55 }}>
              ยังไม่ได้รับมอบหมายสถานที่ในวันนี้
            </Typography>
          </Box>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.25 }}>
            {locations.map((loc, idx) => {
              const checked = isChecked(loc.id);
              const record = getRecord(loc.id);
              const rowLocked = !checked && isLineupLocked;
              return (
                <Box
                  key={loc.id}
                  onClick={() => !checked && openCheckIn(loc)}
                  sx={{
                    borderRadius: "16px",
                    border: "1px solid",
                    borderColor: checked ? (isDark ? "rgba(14,165,160,0.25)" : "rgba(14,165,160,0.35)") : borderColor,
                    bgcolor: checked ? (isDark ? "rgba(14,165,160,0.08)" : "rgba(14,165,160,0.06)") : surface,
                    boxShadow: isDark ? "none" : "0 2px 12px rgba(0,0,0,0.04)",
                    overflow: "hidden",
                    cursor: checked || rowLocked ? "default" : "pointer",
                    opacity: rowLocked ? 0.72 : 1,
                    transition: "all 0.2s",
                    "&:active": !checked && !rowLocked ? { transform: "scale(0.99)" } : {},
                  }}
                >
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, px: 2, py: 1.75 }}>
                    <Box
                      sx={{
                        width: 40,
                        height: 40,
                        borderRadius: "12px",
                        bgcolor: checked ? tealDim : (isDark ? "rgba(255,255,255,0.06)" : "#f0f5f5"),
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        flexShrink: 0,
                      }}
                    >
                      {checked ? (
                        <CheckCircleRounded sx={{ fontSize: 24, color: TEAL }} />
                      ) : (
                        <Typography sx={{ fontSize: "1rem", fontWeight: 800, color: textSecondary }}>
                          {idx + 1}
                        </Typography>
                      )}
                    </Box>
                    <Box sx={{ flex: 1, minWidth: 0 }}>
                      <Typography
                        sx={{
                          fontSize: "1.05rem",
                          fontWeight: 700,
                          color: checked ? textSecondary : textPrimary,
                          textDecoration: checked ? "line-through" : "none",
                        }}
                      >
                        {loc.name}
                      </Typography>
                      <Box sx={{ display: "flex", alignItems: "center", gap: 1.2, mt: 0.4, flexWrap: "wrap" }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.4 }}>
                          <FmdGood sx={{ fontSize: 14, color: checked ? textSecondary : TEAL }} />
                          <Typography sx={{ fontSize: "0.82rem", color: checked ? textSecondary : TEAL, fontWeight: 600 }}>
                            รัศมี {loc.radius}m
                          </Typography>
                        </Box>
                        {checked && record?.check_in_time && (
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.4 }}>
                            <AccessTimeRounded sx={{ fontSize: 14, color: textSecondary }} />
                            <Typography sx={{ fontSize: "0.82rem", color: textSecondary, fontWeight: 500 }}>
                              {record.check_in_time} น.
                            </Typography>
                          </Box>
                        )}
                      </Box>
                      {loc.instruction && !checked && !rowLocked && (
                        <Typography sx={{ fontSize: "0.82rem", color: textSecondary, mt: 0.4, lineHeight: 1.4 }} noWrap>
                          {loc.instruction}
                        </Typography>
                      )}
                      {rowLocked && lineupGate?.unlock_at && (
                        <Typography sx={{ fontSize: "0.78rem", color: "#b45309", mt: 0.45, fontWeight: 600 }}>
                          ล็อกจนกว่า {formatThaiTimeFromIso(lineupGate.unlock_at)} น.
                        </Typography>
                      )}
                    </Box>
                    {!checked && !rowLocked && (
                      <KeyboardArrowRight sx={{ fontSize: 24, color: textSecondary, flexShrink: 0 }} />
                    )}
                    {rowLocked && <LockOutlined sx={{ fontSize: 22, color: "#b45309", flexShrink: 0 }} />}
                  </Box>
                  {(loc.lineup_photo_url ||
                    loc.can_upload_lineup_photo ||
                    loc.lineup_photo_uploaded_by_name) && (
                    <Box
                      onClick={(e) => e.stopPropagation()}
                      sx={{
                        px: 2,
                        py: 1.25,
                        borderTop: `1px solid ${borderColor}`,
                        display: "flex",
                        flexDirection: "column",
                        gap: 1,
                      }}
                    >
                      {loc.lineup_photo_url && (
                        <>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1, flexWrap: "wrap" }}>
                            <Typography sx={{ fontSize: "0.78rem", color: textSecondary, fontWeight: 600 }}>
                              ภาพรวมแถว
                            </Typography>
                            {loc.lineup_photo_uploaded_by_name ? (
                              <Typography sx={{ fontSize: "0.75rem", color: textSecondary }}>
                                โดย {loc.lineup_photo_uploaded_by_name}
                              </Typography>
                            ) : null}
                          </Box>
                          <Box
                            component="img"
                            src={loc.lineup_photo_url}
                            alt="ภาพรวมแถว"
                            sx={{
                              maxHeight: 120,
                              borderRadius: "10px",
                              objectFit: "cover",
                              alignSelf: "flex-start",
                              maxWidth: "100%",
                            }}
                          />
                        </>
                      )}
                      {loc.can_upload_lineup_photo && !rowLocked && (
                        <Box
                          component="button"
                          type="button"
                          disabled={lineupUploadingId === loc.id}
                          onClick={(e) => {
                            e.stopPropagation();
                            void openLineupCamera(loc.id);
                          }}
                          sx={{
                            display: "inline-flex",
                            alignItems: "center",
                            justifyContent: "center",
                            gap: 0.75,
                            alignSelf: "flex-start",
                            py: 0.75,
                            px: 1.25,
                            borderRadius: "10px",
                            border: "1px solid",
                            borderColor: TEAL,
                            bgcolor: "transparent",
                            color: TEAL,
                            fontSize: "0.82rem",
                            fontWeight: 700,
                            cursor: lineupUploadingId === loc.id ? "wait" : "pointer",
                            opacity: lineupUploadingId === loc.id ? 0.7 : 1,
                          }}
                        >
                          {lineupUploadingId === loc.id ? (
                            <CircularProgress size={18} thickness={4} sx={{ color: TEAL }} />
                          ) : (
                            <PhotoCamera sx={{ fontSize: 18 }} />
                          )}
                          ถ่ายภาพรวมแถว
                        </Box>
                      )}
                      {loc.can_upload_lineup_photo && rowLocked && lineupGate?.unlock_at && (
                        <Typography sx={{ fontSize: "0.72rem", color: "#b45309", fontWeight: 600 }}>
                          ถ่ายภาพรวมแถวได้หลังปลดล็อก ({formatThaiTimeFromIso(lineupGate.unlock_at)} น.)
                        </Typography>
                      )}
                    </Box>
                  )}
                </Box>
              );
            })}
          </Box>
        )}
      </Box>

      {/* กล้องถ่ายภาพรวมแถว (ไม่ใช้เลือกไฟล์จากเครื่อง) */}
      <Dialog
        open={lineupCameraOpen}
        onClose={closeLineupCamera}
        fullWidth
        maxWidth="sm"
        PaperProps={{
          sx: {
            borderRadius: "20px",
            bgcolor: isDark ? "#182323" : "#ffffff",
            overflow: "hidden",
          },
        }}
      >
        <DialogContent sx={{ p: 0 }}>
          <Box sx={{ px: 2, pt: 2, pb: 1, display: "flex", alignItems: "center", justifyContent: "space-between" }}>
            <Typography sx={{ fontWeight: 800, color: textPrimary, fontSize: "1.05rem" }}>
              ถ่ายภาพรวมแถว
            </Typography>
            <IconButton onClick={closeLineupCamera} size="small" sx={{ color: textSecondary }} aria-label="ปิด">
              <Close />
            </IconButton>
          </Box>
          <Box
            sx={{
              mx: 2,
              mb: 2,
              borderRadius: "14px",
              overflow: "hidden",
              bgcolor: "#000",
              position: "relative",
              aspectRatio: "4 / 3",
              maxHeight: "min(70vh, 480px)",
            }}
          >
            <Box
              component="video"
              ref={lineupVideoRef}
              autoPlay
              playsInline
              muted
              sx={{
                width: "100%",
                height: "100%",
                objectFit: "cover",
                display: "block",
              }}
            />
          </Box>
          <Box sx={{ px: 2, pb: 2.5, display: "flex", gap: 1.5 }}>
            <Box
              component="button"
              type="button"
              onClick={closeLineupCamera}
              sx={{
                flex: 1,
                py: 1.25,
                borderRadius: "14px",
                border: `1px solid ${borderColor}`,
                bgcolor: surfaceMuted,
                color: textPrimary,
                fontWeight: 700,
                fontSize: "0.95rem",
                cursor: "pointer",
              }}
            >
              ยกเลิก
            </Box>
            <Box
              component="button"
              type="button"
              onClick={() => void captureLineupPhoto()}
              disabled={lineupUploadingId !== null}
              sx={{
                flex: 1,
                py: 1.25,
                borderRadius: "14px",
                border: "none",
                bgcolor: TEAL,
                color: "white",
                fontWeight: 800,
                fontSize: "0.95rem",
                cursor: lineupUploadingId !== null ? "not-allowed" : "pointer",
                opacity: lineupUploadingId !== null ? 0.7 : 1,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                gap: 0.75,
              }}
            >
              {lineupUploadingId !== null ? (
                <CircularProgress size={22} thickness={4} sx={{ color: "white" }} />
              ) : (
                <PhotoCamera sx={{ fontSize: 22 }} />
              )}
              ถ่ายภาพ
            </Box>
          </Box>
        </DialogContent>
      </Dialog>

      {/* Bottom Sheet Modal */}
      <Dialog
        open={openModal}
        onClose={closeModal}
        fullWidth
        maxWidth="xs"
        PaperProps={{
          sx: {
            position: "fixed",
            bottom: 0,
            left: 0,
            right: 0,
            m: 0,
            width: "100%",
            maxWidth: "100% !important",
            borderRadius: "24px 24px 0 0",
            bgcolor: isDark ? "#182323" : "#ffffff",
            border: isDark ? "1px solid rgba(255,255,255,0.07)" : "none",
            boxShadow: "0 -20px 40px rgba(0,0,0,0.15)",
          },
        }}
      >
        <DialogContent sx={{ p: 0, overflow: "hidden" }}>
          {modalLoc && (
            <Box>
              <Box sx={{ pt: 2, pb: 0.5, display: "flex", justifyContent: "center" }}>
                <Box sx={{ width: 40, height: 4, borderRadius: 2, bgcolor: isDark ? "rgba(255,255,255,0.15)" : "#dce8e7" }} />
              </Box>
              <Box sx={{ px: 2.5, pt: 1, pb: 2, display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                <Box>
                  <Typography sx={{ fontSize: "0.75rem", fontWeight: 700, color: TEAL, textTransform: "uppercase", letterSpacing: 1 }}>
                    ยืนยันตำแหน่ง
                  </Typography>
                  <Typography fontWeight={800} sx={{ fontSize: "1.35rem", color: textPrimary, lineHeight: 1.25, mt: 0.25 }}>
                    {modalLoc.name}
                  </Typography>
                </Box>
                <IconButton onClick={closeModal} disabled={submitting} size="small" sx={{ color: textSecondary }}>
                  <Close />
                </IconButton>
              </Box>
              <Box sx={{ px: 2.5, pb: 2 }}>
                <SpotMap lat={modalLoc.latitude} lng={modalLoc.longitude} height={180} />
              </Box>
              <Box
                sx={{
                  mx: 2.5,
                  mb: 2,
                  px: 2,
                  py: 1.25,
                  borderRadius: "12px",
                  bgcolor: tealDim,
                  border: "1px solid",
                  borderColor: isDark ? "rgba(14,165,160,0.2)" : "rgba(14,165,160,0.2)",
                  display: "flex",
                  alignItems: "center",
                  gap: 1.25,
                }}
              >
                <MyLocation sx={{ fontSize: 20, color: TEAL, flexShrink: 0 }} />
                <Typography sx={{ fontSize: "0.875rem", color: textPrimary, lineHeight: 1.5, fontWeight: 500 }}>
                  ระบบจะบันทึกพิกัด GPS ณ ขณะกดยืนยัน
                </Typography>
              </Box>
              <Box sx={{ px: 2.5, mb: 2 }}>
                <Typography sx={{ fontSize: "0.85rem", fontWeight: 600, color: textSecondary, mb: 1, display: "flex", alignItems: "center", gap: 0.5 }}>
                  <NotesOutlined sx={{ fontSize: 18 }} />
                  หมายเหตุ (ไม่บังคับ)
                </Typography>
                <TextField
                  placeholder="เช่น สภาพพื้นที่ปกติ..."
                  multiline
                  rows={2}
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  fullWidth
                  variant="outlined"
                  size="small"
                  sx={{
                    "& .MuiOutlinedInput-root": {
                      borderRadius: "12px",
                      bgcolor: surfaceMuted,
                      fontSize: "0.95rem",
                      "& fieldset": { borderColor },
                      "&:hover fieldset": { borderColor: TEAL },
                      "&.Mui-focused fieldset": { borderWidth: 2, borderColor: TEAL },
                    },
                  }}
                />
              </Box>
              <Box sx={{ px: 2.5, pb: 4 }}>
                <Box
                  component="button"
                  onClick={handleSubmit}
                  disabled={submitting}
                  sx={{
                    width: "100%",
                    height: 56,
                    border: "none",
                    borderRadius: "16px",
                    bgcolor: submitting ? (isDark ? "#1a3f3e" : "#b8e0dd") : TEAL,
                    color: "white",
                    fontSize: "1.05rem",
                    fontWeight: 800,
                    cursor: submitting ? "not-allowed" : "pointer",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    gap: 1,
                    transition: "all 0.2s",
                    boxShadow: submitting ? "none" : "0 6px 24px rgba(14,165,160,0.35)",
                    "&:active": { transform: submitting ? "none" : "scale(0.98)" },
                  }}
                >
                  {submitting ? (
                    <CircularProgress size={22} thickness={4} sx={{ color: "white" }} />
                  ) : (
                    <>
                      <MyLocation sx={{ fontSize: 20 }} />
                      ยืนยันเช็คอิน
                    </>
                  )}
                </Box>
              </Box>
            </Box>
          )}
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
};

export default CheckIn;
