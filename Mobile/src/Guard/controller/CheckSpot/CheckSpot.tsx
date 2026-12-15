import {
  Box,
  Typography,
  Card,
  Button,
  Stack,
  CircularProgress,
  TextField,
  Dialog,
  DialogContent,
  useTheme,
  IconButton,
  Chip,
  LinearProgress,
  Alert,
  AlertTitle,
} from "@mui/material";
import {
  CheckCircle,
  QrCode2,
  CameraAlt,
  Cancel,
  FlipCameraIos,
  RadioButtonUnchecked,
  WarningAmber,
} from "@mui/icons-material";
import { useContext, useState, useEffect, useCallback, useRef, useMemo } from "react";
import { Scanner } from "@yudiel/react-qr-scanner";
import { MainContext, HttpContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { MapContainer, TileLayer, Marker, useMap } from "react-leaflet";
import "leaflet/dist/leaflet.css";
import "@/utils/leafletConfig";
import { drawAttendancePhotoTimestamp } from "@/utils/stampAttendancePhotoTimestamp";
import {
  buildSpotCountsByIndex,
  buildSpotCheckRoundViews,
  buildSpotCheckConfirmWarning,
  canAllowSpotCheck,
  findNearestPendingSpot,
  isStartingNewRoundAtSpot,
  type SpotCheckConfirmWarning,
} from "@/Guard/utils/spotCheckRound";

interface SpotItem {
  sub_site_index: number;
  sub_site_name: string;
  site_instruction?: string | null;
  latitude?: number | null;
  longitude?: number | null;
}

interface CurrentAttendance {
  date: string;
  start_time: string | null;
  end_time: string | null;
}

interface DutyShift {
  from_time: string | null;
  to_time: string | null;
  duty_name: string | null;
}

interface TodaySpotData {
  site_name: string | null;
  location_id: number | null;
  latitude?: number | null;
  longitude?: number | null;
  spots: SpotItem[];
  current_attendance?: CurrentAttendance | null;
  duty_shift?: DutyShift | null;
  /** จาก API — สิทธิ์ตรวจจุดตามกะจริง (รองรับกะข้ามเที่ยงคืน) */
  can_spot_check?: boolean;
}

interface CheckItem {
  id: number;
  guard_id?: number;
  guard_name?: string | null;
  client_location_id: number;
  sub_site_index: number;
  sub_site_name: string | null;
  site_name: string | null;
  checked_at: string;
  notes?: string | null;
  photo_url?: string | null;
  shift_text?: string | null;
  duty_name?: string | null;
  latitude?: number | null;
  longitude?: number | null;
}

interface ImageFile {
  file: File;
  preview: string;
}

const MAP_ZOOM = 18;
const MAP_MAX_ZOOM = 50;

function spotCheckDisabledUserMessage(
  disabled: boolean,
  spots: TodaySpotData | null
): string {
  if (!disabled) return "";
  if (spots?.can_spot_check === false) {
    if (!spots?.current_attendance) {
      return "ยังไม่ได้เช็คอินที่ไซต์งาน หรือยังไม่อยู่ในช่วงเวลากะ — กรุณาเช็คอินก่อนบันทึกตรวจจุด";
    }
    return "ไม่สามารถใช้งานตรวจจุดได้ชั่วคราว — กรุณารีเฟรชหน้าหรือลองใหม่ภายหลัง";
  }
  return "รอถึงเวลาเข้ากะ — ตรวจจุดตรวจใช้ได้เมื่อถึงเวลาเข้ากะ";
}

function MapCenterUpdater({ center, zoom = MAP_ZOOM }: { center: [number, number]; zoom?: number }) {
  const map = useMap();
  useEffect(() => {
    map.setView(center, zoom);
  }, [map, center, zoom]);
  return null;
}

function SpotMap({ lat, lng, height = 200 }: { lat: number; lng: number; height?: number }) {
  const center: [number, number] = [lat, lng];
  return (
    <Box sx={{ height, width: "100%", borderRadius: 2, overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
      <MapContainer
        center={center}
        zoom={MAP_ZOOM}
        maxZoom={MAP_MAX_ZOOM}
        style={{ height: "100%", width: "100%" }}
        scrollWheelZoom={true}
      >
        <TileLayer
          attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
          url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
        />
        <MapCenterUpdater center={center} zoom={MAP_ZOOM} />
        <Marker position={center} />
      </MapContainer>
    </Box>
  );
}

const CheckSpot = () => {
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { auth, AddAlert } = useContext(MainContext);
  const { Get, PostForm, ErrorResponse } = useContext(HttpContext);

  const [todaySpots, setTodaySpots] = useState<TodaySpotData | null>(null);
  const [todayChecks, setTodayChecks] = useState<CheckItem[]>([]);
  const [loading, setLoading] = useState(true);
  const [openScanDialog, setOpenScanDialog] = useState(false);
  const [scanResult, setScanResult] = useState<{ ok: boolean; message: string } | null>(null);
  const scanFiredRef = useRef(false);

  const [openConfirmModal, setOpenConfirmModal] = useState(false);
  const [confirmPayload, setConfirmPayload] = useState<{
    locationId: number;
    subIndex: number;
    subSiteName: string;
    siteName: string | null;
    warning: SpotCheckConfirmWarning | null;
  } | null>(null);
  const [confirmNote, setConfirmNote] = useState("");
  const [confirmPhoto, setConfirmPhoto] = useState<ImageFile | null>(null);
  const [confirmSubmitting, setConfirmSubmitting] = useState(false);
  const [openCameraModal, setOpenCameraModal] = useState(false);
  const [cameraActive, setCameraActive] = useState(false);
  const [facingMode, setFacingMode] = useState<"user" | "environment">("environment");
  const videoRef = useRef<HTMLVideoElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const streamRef = useRef<MediaStream | null>(null);

  const [openDetailModal, setOpenDetailModal] = useState(false);
  const [selectedCheckDetail, setSelectedCheckDetail] = useState<CheckItem | null>(null);
  const [selectedCheckRound, setSelectedCheckRound] = useState<number | null>(null);
  const [currentTime, setCurrentTime] = useState(() => new Date());

  useEffect(() => {
    if (!openConfirmModal) return;
    const tick = () => setCurrentTime(new Date());
    const id = setInterval(tick, 1000);
    return () => clearInterval(id);
  }, [openConfirmModal]);

  const fetchData = useCallback(async () => {
    if (!auth?.status) return;
    setLoading(true);
    try {
      const [spotsRes, checksRes] = await Promise.all([
        Get("spot-check/today-spots"),
        Get("spot-check/today-checks"),
      ]);
      if (spotsRes?.data?.status === "success" && spotsRes?.data?.data)
        setTodaySpots(spotsRes.data.data);
      if (checksRes?.data?.status === "success" && checksRes?.data?.data) {
        const rawChecks = checksRes.data.data.checks;
        setTodayChecks(Array.isArray(rawChecks) ? rawChecks : []);
      }
    } catch {
      setTodaySpots({ site_name: null, location_id: null, spots: [] });
      setTodayChecks([]);
    } finally {
      setLoading(false);
    }
  }, [auth?.status, Get]);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  useEffect(() => {
    const onFocus = () => {
      void fetchData();
    };
    window.addEventListener("focus", onFocus);
    return () => window.removeEventListener("focus", onFocus);
  }, [fetchData]);

  const isSpotCheckDisabled = useMemo(() => {
    if (todaySpots?.can_spot_check === true) return false;
    if (todaySpots?.can_spot_check === false) return true;
    if (todaySpots?.current_attendance) return false;
    const fromTime = todaySpots?.duty_shift?.from_time;
    if (!fromTime) return false;
    const now = new Date();
    const [h, m] = fromTime.split(":").map(Number);
    const shiftStart = new Date(now);
    shiftStart.setHours(h, m ?? 0, 0, 0);
    return now < shiftStart;
  }, [
    todaySpots?.can_spot_check,
    todaySpots?.current_attendance,
    todaySpots?.duty_shift?.from_time,
  ]);

  const spotCheckDisabledMessage = useMemo(
    () => spotCheckDisabledUserMessage(isSpotCheckDisabled, todaySpots),
    [isSpotCheckDisabled, todaySpots]
  );

  const openConfirmForSpot = useCallback(
    (locationId: number, subIndex: number, subSiteName?: string, siteName?: string | null) => {
      if (isSpotCheckDisabled) {
        AddAlert(
          spotCheckDisabledMessage || "รอถึงเวลาเข้ากะ — ตรวจจุดตรวจใช้ได้เมื่อถึงเวลาเข้ากะ",
          "error"
        );
        return;
      }
      const spots = todaySpots?.spots ?? [];
      const totalPoints = spots.length;
      const countsByIndex = buildSpotCountsByIndex(todayChecks, locationId, totalPoints);
      if (!canAllowSpotCheck(countsByIndex, subIndex, totalPoints)) {
        AddAlert(
          "ไม่สามารถบันทึกจุดนี้ได้ในขณะนี้ — กรุณาตรวจจุดที่ยังค้างรอบก่อน หรือรีเฟรชหน้าแล้วลองใหม่",
          "error"
        );
        return;
      }
      const nearestPending = findNearestPendingSpot(spots, countsByIndex, totalPoints, subIndex);
      const startingNewRound = isStartingNewRoundAtSpot(countsByIndex, subIndex, totalPoints);
      const name =
        subSiteName ??
        spots.find((s) => s.sub_site_index === subIndex)?.sub_site_name ??
        `จุดที่ ${subIndex + 1}`;
      const warning = buildSpotCheckConfirmWarning(
        startingNewRound,
        nearestPending,
        subIndex,
        name
      );
      const site = siteName ?? todaySpots?.site_name ?? null;
      setConfirmPayload({ locationId, subIndex, subSiteName: name, siteName: site, warning });
      setConfirmNote("");
      setConfirmPhoto(null);
      setOpenConfirmModal(true);
    },
    [todaySpots, todayChecks, AddAlert, isSpotCheckDisabled, spotCheckDisabledMessage]
  );

  const handleConfirmSubmit = useCallback(async () => {
    if (!confirmPayload) return;
    if (!confirmPhoto) {
      AddAlert("กรุณาถ่ายรูปหลักฐานการตรวจจุดก่อนยืนยัน", "error");
      return;
    }
    setConfirmSubmitting(true);
    try {
      const position = await new Promise<GeolocationPosition>((resolve, reject) => {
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
      const latitude = position.coords.latitude;
      const longitude = position.coords.longitude;

      const formData = new FormData();
      formData.append("location_id", String(confirmPayload.locationId));
      formData.append("sub_index", String(confirmPayload.subIndex));
      formData.append("latitude", String(latitude));
      formData.append("longitude", String(longitude));
      if (confirmNote.trim()) formData.append("notes", confirmNote.trim());
      formData.append("photo", confirmPhoto.file, confirmPhoto.file.name || "spot.jpg");

      const res = await PostForm("spot-check", formData);
      if (res?.data?.status === "success") {
        AddAlert(res?.data?.message || "บันทึกการตรวจจุดแล้ว", "success");
        const saved = res?.data?.data;
        if (saved?.id != null && todaySpots?.location_id) {
          const merged: CheckItem = {
            id: saved.id,
            guard_id: auth?.user?.id,
            guard_name: auth?.user?.name ?? null,
            client_location_id: saved.client_location_id ?? todaySpots.location_id,
            sub_site_index: Number(saved.sub_site_index ?? confirmPayload.subIndex),
            sub_site_name: saved.sub_site_name ?? confirmPayload.subSiteName,
            site_name: confirmPayload.siteName,
            checked_at: saved.checked_at ?? new Date().toISOString(),
          };
          setTodayChecks((prev) => {
            if (prev.some((c) => c.id === merged.id)) return prev;
            return [merged, ...prev];
          });
        }
        if (confirmPhoto?.preview) URL.revokeObjectURL(confirmPhoto.preview);
        setOpenConfirmModal(false);
        setConfirmPayload(null);
        setConfirmNote("");
        setConfirmPhoto(null);
        fetchData();
      } else {
        AddAlert(ErrorResponse({ response: { data: res?.data } }), "error");
      }
    } catch (err: unknown) {
      const geoErr = err as { code?: number };
      const msg =
        typeof geoErr?.code === "number" && geoErr.code === 1
          ? "กรุณาอนุญาตการแชร์ตำแหน่งเพื่อตรวจจุด"
          : typeof geoErr?.code === "number"
            ? "ไม่สามารถรับตำแหน่งได้ กรุณาลองใหม่"
            : ErrorResponse(err);
      AddAlert(msg, "error");
    } finally {
      setConfirmSubmitting(false);
    }
  }, [confirmPayload, confirmNote, confirmPhoto, PostForm, AddAlert, fetchData, ErrorResponse, todaySpots, auth]);

  const stopCamera = useCallback(() => {
    if (streamRef.current) {
      streamRef.current.getTracks().forEach((t) => t.stop());
      streamRef.current = null;
    }
    setCameraActive(false);
  }, []);

  const handleCloseConfirmModal = useCallback(() => {
    stopCamera();
    if (confirmPhoto?.preview) URL.revokeObjectURL(confirmPhoto.preview);
    setOpenConfirmModal(false);
    setConfirmPayload(null);
    setConfirmNote("");
    setConfirmPhoto(null);
    setOpenCameraModal(false);
  }, [confirmPhoto, stopCamera]);

  const handleRemovePhoto = useCallback(() => {
    if (confirmPhoto?.preview) URL.revokeObjectURL(confirmPhoto.preview);
    setConfirmPhoto(null);
  }, [confirmPhoto]);

  const startCamera = useCallback(
    async (mode?: "user" | "environment") => {
      const useMode = mode ?? facingMode;
      try {
        if (streamRef.current) {
          streamRef.current.getTracks().forEach((t) => t.stop());
          streamRef.current = null;
        }
        const stream = await navigator.mediaDevices.getUserMedia({
          video: {
            facingMode: { ideal: useMode },
            width: { ideal: 1280 },
            height: { ideal: 720 },
          },
          audio: false,
        });
        streamRef.current = stream;
        setCameraActive(true);
        requestAnimationFrame(() => {
          if (videoRef.current) {
            videoRef.current.srcObject = stream;
            videoRef.current.play();
          }
        });
      } catch {
        AddAlert("ไม่สามารถเปิดกล้องได้ กรุณาอนุญาตสิทธิ์การใช้กล้อง", "error");
      }
    },
    [facingMode, AddAlert]
  );

  const toggleCamera = useCallback(() => {
    const newMode = facingMode === "user" ? "environment" : "user";
    setFacingMode(newMode);
    startCamera(newMode);
  }, [facingMode, startCamera]);

  const dataUrlToBlob = (dataUrl: string): Blob => {
    const [header, base64] = dataUrl.split(",");
    const mime = header.match(/:(.*?);/)?.[1] || "image/jpeg";
    const binary = atob(base64);
    const array = new Uint8Array(binary.length);
    for (let i = 0; i < binary.length; i++) array[i] = binary.charCodeAt(i);
    return new Blob([array], { type: mime });
  };

  const capturePhotoFromCamera = useCallback(() => {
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
    const blob = dataUrlToBlob(dataUrl);
    const file = new File([blob], "spot.jpg", { type: "image/jpeg" });
    if (confirmPhoto?.preview) URL.revokeObjectURL(confirmPhoto.preview);
    setConfirmPhoto({ file, preview: URL.createObjectURL(blob) });
    stopCamera();
    setOpenCameraModal(false);
  }, [facingMode, confirmPhoto, stopCamera]);

  const handleOpenCameraModal = useCallback(() => {
    setOpenCameraModal(true);
    startCamera();
  }, [startCamera]);

  const handleCloseCameraModal = useCallback(() => {
    stopCamera();
    setOpenCameraModal(false);
  }, [stopCamera]);

  const startCameraRef = useRef(startCamera);
  useEffect(() => {
    startCameraRef.current = startCamera;
  }, [startCamera]);

  /** เปิดกล้องอัตโนมัติเมื่อเปิดยืนยันการตรวจจุด (บังคับถ่ายรูป) — ไม่ผูก startCamera ใน deps เพื่อกันรีรันเมื่อสลับกล้อง */
  useEffect(() => {
    if (!openConfirmModal || confirmPhoto) return;
    const timer = window.setTimeout(() => {
      setOpenCameraModal(true);
      void startCameraRef.current();
    }, 350);
    return () => window.clearTimeout(timer);
  }, [openConfirmModal, confirmPayload?.locationId, confirmPayload?.subIndex, confirmPhoto]);

  useEffect(() => {
    if (!openScanDialog) {
      scanFiredRef.current = false;
      setScanResult(null);
    }
  }, [openScanDialog]);

  const handleScanResult = (text: string) => {
    if (scanFiredRef.current) return;
    const raw = text.trim().toUpperCase();
    const match = raw.match(/^SPOT:(\d+):(\d+)$/);
    if (!match) {
      setScanResult({ ok: false, message: "รูปแบบ QR ไม่ถูกต้อง (ต้องเป็น SPOT:หมายเลขไซต์:หมายเลขจุด)" });
      return;
    }
    scanFiredRef.current = true;
    let locationId = parseInt(match[1], 10);
    const subIndex = parseInt(match[2], 10);
    const scheduledLocationId = todaySpots?.location_id;
    if (scheduledLocationId && scheduledLocationId > 0 && scheduledLocationId !== locationId) {
      locationId = scheduledLocationId;
    }
    setOpenScanDialog(false);
    setScanResult(null);
    openConfirmForSpot(locationId, subIndex);
  };

  const handleScanDetect = (detectedCodes: unknown[]) => {
    const first = detectedCodes?.[0] as { rawValue?: string; text?: string } | undefined;
    const text = first?.rawValue ?? first?.text ?? "";
    if (text) handleScanResult(text);
  };

  const handleCloseScanDialog = () => {
    setOpenScanDialog(false);
    setScanResult(null);
    scanFiredRef.current = false;
  };

  const handleScanAgain = () => {
    scanFiredRef.current = false;
    setScanResult(null);
  };

  const locationId = todaySpots?.location_id ?? 0;
  const spots = todaySpots?.spots ?? [];

  const roundViews = useMemo(
    () => buildSpotCheckRoundViews(spots, todayChecks, locationId),
    [spots, todayChecks, locationId]
  );

  const spotInstructionByIndex = useMemo(() => {
    const map = new Map<number, string | null | undefined>();
    spots.forEach((s) => map.set(s.sub_site_index, s.site_instruction));
    return map;
  }, [spots]);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      containerSx={{
        position: "relative",
        backgroundColor: isDark ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        // ให้ flex ลูกเลื่อนได้เมื่อรายการสูงเกินจอ (อย่า override height เป็น auto ที่ container — จะทำให้ scroll พัง)
        minHeight: 0,
      }}
    >
      <Box sx={{ p: 2, pb: 4, width: "100%", alignSelf: "stretch" }}>
        <Typography variant="h6" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
          ตรวจจุด (Check Spot)
        </Typography>
        <Typography variant="body2" sx={{ mb: 2, color: secondaryColor }}>
          บันทึกการตรวจจุดได้เฉพาะผ่านการสแกน QR ที่จุดตรวจเท่านั้น — รอบตรวจนับรวมเฉพาะยามที่กะ (duty) เดียวกัน ณ ไซต์เดียวกัน แบ่งตรวจคนละช่วงจุดได้
        </Typography>

        {isSpotCheckDisabled && (
          <Card
            sx={{
              p: 2,
              mb: 2,
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "warning.main",
              bgcolor: isDark ? "rgba(255,152,0,0.1)" : "rgba(255,152,0,0.08)",
            }}
          >
            <Typography sx={{ color: "warning.main", fontWeight: 500 }}>
              {spotCheckDisabledMessage}
            </Typography>
          </Card>
        )}

        <Card
          sx={{
            p: 2,
            mb: 2,
            borderRadius: "16px",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
            boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
          }}
        >
          <Typography variant="subtitle2" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
            <QrCode2 sx={{ verticalAlign: "middle", mr: 0.5, color: "#2ca58d" }} />
            สแกน QR ตรวจจุด
          </Typography>
          <Button
            variant="contained"
            startIcon={<QrCode2 />}
            onClick={() => setOpenScanDialog(true)}
            fullWidth
            size="large"
            disabled={isSpotCheckDisabled}
            sx={{
              bgcolor: "#2ca58d",
              "&:hover": { bgcolor: "#248f7a" },
              ...(isSpotCheckDisabled && { opacity: 0.6, cursor: "not-allowed" }),
            }}
          >
            สแกน QR เพื่อบันทึกการตรวจจุด
          </Button>
        </Card>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
            <CircularProgress sx={{ color: "#2ca58d" }} />
          </Box>
        ) : !todaySpots?.location_id || spots.length === 0 ? (
          <Card
            sx={{
              p: 2,
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
              boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
            }}
          >
            <Typography sx={{ color: secondaryColor }}>
              ไม่มีจุดตรวจสำหรับวันนี้ หรือยังไม่มีไซต์ย่อยในกะปัจจุบัน
            </Typography>
          </Card>
        ) : (
          <>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 1, color: labelColor }}>
              {todaySpots.site_name || "ไซต์ปัจจุบัน"}
            </Typography>
            <Stack spacing={2.5}>
              {roundViews.map((round) => {
                const progress =
                  round.totalSpots > 0 ? (round.completedCount / round.totalSpots) * 100 : 0;
                return (
                  <Box key={round.roundNumber}>
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        flexWrap: "wrap",
                        gap: 1,
                        mb: 1,
                      }}
                    >
                      <Typography variant="subtitle1" fontWeight="bold" sx={{ color: labelColor }}>
                        รอบที่ {round.roundNumber}
                      </Typography>
                      <Stack direction="row" spacing={0.75} alignItems="center">
                        {round.isInProgress && (
                          <Chip
                            label="กำลังดำเนินการ"
                            size="small"
                            sx={{
                              bgcolor: isDark ? "rgba(255,152,0,0.15)" : "rgba(255,152,0,0.12)",
                              color: "warning.main",
                              fontWeight: 600,
                            }}
                          />
                        )}
                        {round.isComplete && (
                          <Chip
                            label="ครบแล้ว"
                            size="small"
                            sx={{
                              bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)",
                              color: "#2ca58d",
                              fontWeight: 600,
                            }}
                          />
                        )}
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          {round.completedCount}/{round.totalSpots} จุด
                        </Typography>
                      </Stack>
                    </Box>
                    <LinearProgress
                      variant="determinate"
                      value={progress}
                      sx={{
                        mb: 1.25,
                        height: 6,
                        borderRadius: 3,
                        bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(10,35,66,0.08)",
                        "& .MuiLinearProgress-bar": { bgcolor: "#2ca58d", borderRadius: 3 },
                      }}
                    />
                    <Stack spacing={1}>
                      {round.entries.map(({ spot, check, completed }) => {
                        const instruction = spotInstructionByIndex.get(spot.sub_site_index);
                        return (
                          <Card
                            key={`${round.roundNumber}-${spot.sub_site_index}`}
                            sx={{
                              p: 2,
                              borderRadius: "16px",
                              border: "1px solid",
                              borderLeft: completed ? "6px solid #2ca58d" : "6px solid #ff9800",
                              borderColor: completed
                                ? (isDark ? "rgba(44,165,141,0.4)" : "rgba(44,165,141,0.25)")
                                : (isDark ? "rgba(255,152,0,0.3)" : "rgba(255,152,0,0.15)"),
                              bgcolor: completed
                                ? (isDark ? "rgba(44,165,141,0.12)" : "rgba(44,165,141,0.05)")
                                : (isDark ? "rgba(10,35,66,0.4)" : "#ffffff"),
                              boxShadow: isDark
                                ? "none"
                                : completed
                                  ? "0 4px 12px rgba(44,165,141,0.08)"
                                  : "0 4px 16px rgba(10,35,66,0.04)",
                              transition: "all 0.2s ease-in-out",
                              position: "relative",
                              overflow: "hidden",
                              ...(completed && check
                                ? {
                                    cursor: "pointer",
                                    "&:hover": {
                                      transform: "translateY(-2px)",
                                      boxShadow: isDark
                                        ? "0 4px 12px rgba(44,165,141,0.15)"
                                        : "0 6px 20px rgba(44,165,141,0.12)",
                                    },
                                    "&:active": {
                                      transform: "translateY(0px)",
                                      bgcolor: isDark
                                        ? "rgba(44,165,141,0.18)"
                                        : "rgba(44,165,141,0.08)",
                                    },
                                  }
                                : {
                                    "&:hover": {
                                      borderColor: isDark ? "rgba(255,152,0,0.4)" : "rgba(255,152,0,0.3)",
                                    }
                                  }),
                            }}
                            onClick={
                              completed && check
                                ? () => {
                                    setSelectedCheckDetail(check);
                                    setSelectedCheckRound(round.roundNumber);
                                    setOpenDetailModal(true);
                                  }
                                : undefined
                            }
                          >
                            <Box
                              sx={{
                                display: "flex",
                                alignItems: "center",
                                gap: 1.5,
                                width: "100%",
                              }}
                            >
                              {/* Spot Avatar / Number */}
                              <Box
                                sx={{
                                  width: 32,
                                  height: 32,
                                  borderRadius: "50%",
                                  display: "flex",
                                  alignItems: "center",
                                  justifyContent: "center",
                                  fontSize: "0.85rem",
                                  fontWeight: 700,
                                  flexShrink: 0,
                                  transition: "all 0.2s ease-in-out",
                                  ...(completed
                                    ? {
                                        bgcolor: "#2ca58d",
                                        color: "#ffffff",
                                        boxShadow: "0 2px 8px rgba(44,165,141,0.3)",
                                      }
                                    : {
                                        border: "2px dashed",
                                        borderColor: isDark ? "rgba(255,152,0,0.4)" : "rgba(255,152,0,0.5)",
                                        bgcolor: isDark ? "rgba(255,152,0,0.05)" : "rgba(255,152,0,0.02)",
                                        color: "warning.main",
                                      }),
                                }}
                              >
                                {String(spot.sub_site_index + 1).padStart(2, "0")}
                              </Box>

                              {/* Info Content and Badge Container */}
                              <Box
                                sx={{
                                  display: "flex",
                                  alignItems: "center",
                                  justifyContent: "space-between",
                                  flexWrap: "wrap",
                                  gap: 1,
                                  flex: 1,
                                  minWidth: 0,
                                }}
                              >
                                {/* Info Content */}
                                <Box sx={{ flex: 1, minWidth: "120px" }}>
                                  <Typography fontWeight="bold" sx={{ color: labelColor, fontSize: "1rem" }}>
                                    {spot.sub_site_name}
                                  </Typography>
                                  {instruction && (
                                    <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.25 }}>
                                      {instruction}
                                    </Typography>
                                  )}
                                </Box>

                                {/* Status Chip Badge */}
                                <Box sx={{ flexShrink: 0 }}>
                                  {completed && check ? (
                                    <Box
                                      sx={{
                                        display: "flex",
                                        alignItems: "center",
                                        gap: 0.5,
                                        bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)",
                                        color: "#2ca58d",
                                        px: 1.5,
                                        py: 0.5,
                                        borderRadius: "20px",
                                        fontSize: "0.75rem",
                                        fontWeight: "bold",
                                        border: "1px solid rgba(44,165,141,0.3)",
                                      }}
                                    >
                                      <CheckCircle sx={{ fontSize: 14 }} />
                                      ตรวจแล้ว ·{" "}
                                      {new Date(check.checked_at).toLocaleTimeString("th-TH", {
                                        hour: "2-digit",
                                        minute: "2-digit",
                                      })}
                                    </Box>
                                  ) : (
                                    <Box
                                      sx={{
                                        display: "flex",
                                        alignItems: "center",
                                        gap: 0.5,
                                        bgcolor: isDark ? "rgba(255,152,0,0.15)" : "rgba(255,152,0,0.08)",
                                        color: "warning.main",
                                        px: 1.5,
                                        py: 0.5,
                                        borderRadius: "20px",
                                        fontSize: "0.75rem",
                                        fontWeight: "bold",
                                        border: "1px solid rgba(255,152,0,0.3)",
                                      }}
                                    >
                                      <RadioButtonUnchecked sx={{ fontSize: 14 }} />
                                      ยังไม่ตรวจ
                                    </Box>
                                  )}
                                </Box>
                              </Box>
                            </Box>
                          </Card>
                        );
                      })}
                    </Stack>
                  </Box>
                );
              })}
            </Stack>
          </>
        )}

        {/* Dialog สแกน QR — เปิดหน้ายืนยัน + ถ่ายรูปก่อนบันทึก */}
        <Dialog
          open={openScanDialog}
          onClose={handleCloseScanDialog}
          fullWidth
          maxWidth="xs"
          PaperProps={{
            sx: {
              borderRadius: 2,
              bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
              border: "1px solid rgba(44,165,141,0.2)",
            },
          }}
        >
          <DialogContent sx={{ p: 2 }}>
            <Typography variant="subtitle1" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
              สแกน QR ตรวจจุด
            </Typography>
            {!scanResult && (
              <Box>
                <Box sx={{ height: 280, borderRadius: 2, overflow: "hidden" }}>
                  <Scanner
                    onScan={handleScanDetect}
                    onError={() => setScanResult({ ok: false, message: "เปิดกล้องไม่สำเร็จ" })}
                    constraints={{ facingMode: { ideal: "environment" } }}
                    components={{ finder: true, torch: true, zoom: true }}
                    styles={{
                      container: { width: "100%", height: "100%" },
                      video: { borderRadius: 8 },
                    }}
                  />
                </Box>
                <Typography variant="body2" sx={{ textAlign: "center", mt: 2, color: secondaryColor }}>
                  นำ QR ตรวจจุดมาวางในกรอบ — จากนั้นถ่ายรูปหลักฐานและกดยืนยันเพื่อให้รายการแสดงว่าตรวจแล้ว
                </Typography>
              </Box>
            )}
            {scanResult && (
              <Box sx={{ py: 3, textAlign: "center" }}>
                <Typography
                  sx={{
                    fontWeight: 700,
                    color: scanResult.ok ? "#2ca58d" : "error.main",
                    fontSize: 18,
                    mb: 1,
                  }}
                >
                  {scanResult.ok ? "Check in สำเร็จ" : "ไม่สำเร็จ"}
                </Typography>
                <Typography sx={{ color: secondaryColor, mb: 2 }}>{scanResult.message}</Typography>
                <Stack direction="row" spacing={1} justifyContent="center">
                  <Button variant="outlined" onClick={handleScanAgain} sx={{ borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d" }}>
                    สแกนอีกครั้ง
                  </Button>
                  <Button variant="contained" onClick={handleCloseScanDialog} sx={{ bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}>
                    ปิด
                  </Button>
                </Stack>
              </Box>
            )}
          </DialogContent>
        </Dialog>

        {/* Modal ยืนยันการตรวจจุด — แสดงรายละเอียด + กรอก note */}
        <Dialog
          open={openConfirmModal}
          onClose={handleCloseConfirmModal}
          fullWidth
          maxWidth="xs"
          PaperProps={{
            sx: {
              borderRadius: 2,
              bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
              border: "1px solid rgba(44,165,141,0.2)",
            },
          }}
        >
          <DialogContent sx={{ p: 2 }}>
            <Typography variant="subtitle1" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
              รายละเอียดการตรวจจุด
            </Typography>
            {confirmPayload && (
              <>
                {(() => {
                  const spot = todaySpots?.spots?.find((s) => s.sub_site_index === confirmPayload.subIndex);
                  const lat = spot?.latitude ?? todaySpots?.latitude ?? null;
                  const lng = spot?.longitude ?? todaySpots?.longitude ?? null;
                  const hasCoords = typeof lat === "number" && typeof lng === "number";
                  return hasCoords ? (
                    <Box sx={{ mb: 2 }}>
                      <SpotMap lat={lat} lng={lng} height={200} />
                    </Box>
                  ) : null;
                })()}
                <Stack spacing={1.5} sx={{ mb: 2 }}>
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>เวลาปัจจุบัน</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>
                      {currentTime.toLocaleTimeString("th-TH", {
                        hour: "2-digit",
                        minute: "2-digit",
                        second: "2-digit",
                      })}
                    </Typography>
                  </Box>
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>กะ (duty_working_times)</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>
                      {todaySpots?.duty_shift ? (
                        todaySpots.duty_shift.duty_name
                          ? todaySpots.duty_shift.duty_name
                          : `${todaySpots.duty_shift.from_time ?? "-"}${todaySpots.duty_shift.to_time ? ` - ${todaySpots.duty_shift.to_time}` : ""}`
                      ) : (
                        "-"
                      )}
                    </Typography>
                  </Box>
                  {confirmPayload.siteName && (
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>ไซต์</Typography>
                      <Typography variant="body1" sx={{ color: labelColor }}>{confirmPayload.siteName}</Typography>
                    </Box>
                  )}
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>ชื่อไซต์ย่อย / จุดตรวจ</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>{confirmPayload.subSiteName}</Typography>
                  </Box>
                </Stack>
                <Box sx={{ mb: 2 }}>
                  <Typography variant="caption" sx={{ display: "block", mb: 1, color: secondaryColor }}>
                    รูปหลักฐานการตรวจจุด <Box component="span" sx={{ color: "error.main", fontWeight: 700 }}>(บังคับถ่าย)</Box>
                  </Typography>
                  <canvas ref={canvasRef} style={{ display: "none" }} />
                  {confirmPhoto ? (
                    <Box sx={{ position: "relative", display: "inline-block" }}>
                      <Box
                        component="img"
                        src={confirmPhoto.preview}
                        alt="รูปหลักฐาน"
                        sx={{
                          width: 120,
                          height: 120,
                          objectFit: "cover",
                          borderRadius: 1,
                          border: "1px solid",
                          borderColor: "rgba(44,165,141,0.3)",
                        }}
                      />
                      <IconButton
                        size="small"
                        onClick={handleRemovePhoto}
                        sx={{
                          position: "absolute",
                          top: 4,
                          right: 4,
                          color: "error.main",
                          bgcolor: "rgba(255,255,255,0.9)",
                          p: 0.25,
                          "&:hover": { bgcolor: "rgba(255,255,255,0.95)" },
                        }}
                      >
                        <Cancel fontSize="small" />
                      </IconButton>
                      <Button
                        variant="text"
                        size="small"
                        startIcon={<CameraAlt />}
                        onClick={handleOpenCameraModal}
                        sx={{ display: "block", mt: 0.75, color: "#2ca58d", fontWeight: 600 }}
                      >
                        ถ่ายใหม่
                      </Button>
                    </Box>
                  ) : (
                    <Button
                      variant="outlined"
                      startIcon={<CameraAlt />}
                      onClick={handleOpenCameraModal}
                      size="small"
                      fullWidth
                      sx={{
                        borderColor: "rgba(44,165,141,0.5)",
                        color: "#2ca58d",
                        py: 1,
                        "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
                      }}
                    >
                      เปิดกล้องถ่ายรูป (บังคับ)
                    </Button>
                  )}
                </Box>
                <TextField
                  label="บันทึก (Note)"
                  placeholder="กรอกหมายเหตุ (ถ้ามี)"
                  multiline
                  rows={3}
                  value={confirmNote}
                  onChange={(e) => setConfirmNote(e.target.value)}
                  fullWidth
                  size="small"
                  sx={{
                    mb: 2,
                    "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                  }}
                />
                {confirmPayload.warning && (
                  <Alert
                    severity="warning"
                    variant="outlined"
                    icon={<WarningAmber sx={{ fontSize: 28 }} />}
                    sx={{
                      mb: 2,
                      borderRadius: 2,
                      border: "2px solid",
                      borderColor: "warning.main",
                      bgcolor: isDark ? "rgba(255,152,0,0.22)" : "rgba(255,152,0,0.14)",
                      color: isDark ? "#ffe0b2" : "#e65100",
                      "& .MuiAlert-icon": { color: "warning.main" },
                      "& .MuiAlert-message": { width: "100%", color: "inherit" },
                    }}
                  >
                    <AlertTitle
                      sx={{
                        fontWeight: 700,
                        fontSize: "1.05rem",
                        mb: 0.5,
                        color: "inherit",
                      }}
                    >
                      {confirmPayload.warning.title}
                    </AlertTitle>
                    <Typography
                      variant="body2"
                      sx={{
                        color: "inherit",
                        lineHeight: 1.55,
                        mb: confirmPayload.warning.recommendedName ? 1.25 : 0,
                      }}
                    >
                      {confirmPayload.warning.summary}
                    </Typography>
                    {confirmPayload.warning.recommendedName &&
                      confirmPayload.warning.recommendedOrder != null && (
                        <Box
                          sx={{
                            mt: 0.5,
                            p: 1.25,
                            borderRadius: 1.5,
                            bgcolor: isDark ? "rgba(0,0,0,0.25)" : "rgba(255,255,255,0.85)",
                            border: "1px dashed",
                            borderColor: isDark ? "warning.light" : "warning.dark",
                          }}
                        >
                          <Typography
                            variant="caption"
                            sx={{ display: "block", fontWeight: 700, color: "inherit", opacity: 0.95 }}
                          >
                            จุดที่แนะนำให้ตรวจก่อน
                          </Typography>
                          <Typography
                            variant="body1"
                            sx={{ fontWeight: 700, lineHeight: 1.4, color: "inherit" }}
                          >
                            {confirmPayload.warning.recommendedName}
                          </Typography>
                          <Typography variant="body2" sx={{ color: "inherit", opacity: 0.95 }}>
                            ลำดับที่ {confirmPayload.warning.recommendedOrder}
                          </Typography>
                        </Box>
                      )}
                  </Alert>
                )}
                <Stack direction="row" spacing={1} justifyContent="flex-end">
                  <Button variant="outlined" onClick={handleCloseConfirmModal} disabled={confirmSubmitting} sx={{ borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d" }}>
                    ยกเลิก
                  </Button>
                  <Button
                    variant="contained"
                    onClick={handleConfirmSubmit}
                    disabled={confirmSubmitting || !confirmPhoto}
                    sx={{ bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                  >
                    {confirmSubmitting ? "กำลังบันทึก…" : "ยืนยัน"}
                  </Button>
                </Stack>
              </>
            )}
          </DialogContent>
        </Dialog>

        {/* Dialog เปิดกล้องถ่ายรูป */}
        <Dialog
          open={openCameraModal}
          onClose={handleCloseCameraModal}
          fullWidth
          maxWidth="xs"
          PaperProps={{
            sx: {
              borderRadius: 2,
              bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
              border: "1px solid rgba(44,165,141,0.2)",
            },
          }}
        >
          <DialogContent sx={{ p: 2 }}>
            <Typography variant="subtitle1" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
              ถ่ายรูปตรวจจุด
            </Typography>
            <Typography variant="caption" sx={{ display: "block", mb: 1, color: secondaryColor }}>
              ใช้ปุ่มสลับกล้องเพื่อเปลี่ยนกล้องหน้า / กล้องหลัง แล้วกดถ่ายทุกครั้งก่อนยืนยันการตรวจจุด
            </Typography>
            {cameraActive ? (
              <Box sx={{ borderRadius: 2, overflow: "hidden", border: "1px solid", borderColor: "rgba(44,165,141,0.2)", bgcolor: "#000" }}>
                <video
                  ref={videoRef}
                  autoPlay
                  playsInline
                  muted
                  style={{
                    width: "100%",
                    maxHeight: 280,
                    objectFit: "cover",
                    display: "block",
                    transform: facingMode === "user" ? "scaleX(-1)" : "none",
                  }}
                />
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "flex-end",
                    justifyContent: "center",
                    gap: 2,
                    py: 2,
                    px: 1,
                    bgcolor: "rgba(0,0,0,0.55)",
                  }}
                >
                  <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 0.25, width: 76 }}>
                    <IconButton
                      onClick={toggleCamera}
                      aria-label="สลับกล้องหน้าและกล้องหลัง"
                      sx={{ color: "white", bgcolor: "rgba(255,255,255,0.12)", "&:hover": { bgcolor: "rgba(255,255,255,0.2)" } }}
                    >
                      <FlipCameraIos sx={{ fontSize: 26 }} />
                    </IconButton>
                    <Typography sx={{ color: "rgba(255,255,255,0.9)", fontSize: "0.65rem", textAlign: "center", lineHeight: 1.2 }}>
                      สลับกล้อง
                      <br />
                      หน้า / หลัง
                    </Typography>
                  </Box>
                  <IconButton
                    onClick={capturePhotoFromCamera}
                    aria-label="ถ่ายรูป"
                    sx={{
                      width: 64,
                      height: 64,
                      bgcolor: "white",
                      "&:hover": { bgcolor: "grey.100" },
                    }}
                  >
                    <CameraAlt sx={{ fontSize: 30, color: "text.primary" }} />
                  </IconButton>
                  <Box sx={{ width: 76 }} />
                </Box>
              </Box>
            ) : (
              <Box sx={{ py: 3, textAlign: "center" }}>
                <CircularProgress sx={{ color: "#2ca58d" }} />
                <Typography variant="body2" sx={{ mt: 1, color: secondaryColor }}>กำลังเปิดกล้อง...</Typography>
              </Box>
            )}
            <Button
              variant="outlined"
              fullWidth
              onClick={handleCloseCameraModal}
              sx={{ mt: 2, borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d" }}
            >
              ยกเลิก
            </Button>
          </DialogContent>
        </Dialog>

        {/* Modal รายละเอียดการตรวจจุด (กดจากรายการที่ตรวจแล้ว) */}
        <Dialog
          open={openDetailModal}
          onClose={() => {
            setOpenDetailModal(false);
            setSelectedCheckRound(null);
          }}
          fullWidth
          maxWidth="xs"
          PaperProps={{
            sx: {
              borderRadius: 2,
              bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
              border: "1px solid rgba(44,165,141,0.2)",
            },
          }}
        >
          <DialogContent sx={{ p: 2 }}>
            <Typography variant="subtitle1" fontWeight="bold" gutterBottom sx={{ color: labelColor }}>
              รายละเอียดการตรวจจุด
            </Typography>
            {selectedCheckDetail && (
              <Stack spacing={1.5} sx={{ mt: 1 }}>
                {selectedCheckRound !== null && (
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>รอบตรวจ</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>
                      รอบที่ {selectedCheckRound}
                    </Typography>
                  </Box>
                )}
                {typeof selectedCheckDetail.latitude === "number" && typeof selectedCheckDetail.longitude === "number" && (
                  <Box>
                    <Typography variant="caption" sx={{ display: "block", mb: 0.5, color: secondaryColor }}>
                      ตำแหน่งจุดตรวจ
                    </Typography>
                    <SpotMap
                      lat={selectedCheckDetail.latitude}
                      lng={selectedCheckDetail.longitude}
                      height={220}
                    />
                  </Box>
                )}
                {selectedCheckDetail.site_name && (
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>ไซต์</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>{selectedCheckDetail.site_name}</Typography>
                  </Box>
                )}
                <Box>
                  <Typography variant="caption" sx={{ color: secondaryColor }}>ชื่อไซต์ย่อย / จุดตรวจ</Typography>
                  <Typography variant="body1" sx={{ color: labelColor }}>
                    {selectedCheckDetail.sub_site_name ?? `จุดที่ ${selectedCheckDetail.sub_site_index + 1}`}
                  </Typography>
                </Box>
                {(selectedCheckDetail.guard_name ?? "").trim() !== "" && (
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>ผู้ตรวจ</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>{selectedCheckDetail.guard_name}</Typography>
                  </Box>
                )}
                <Box>
                  <Typography variant="caption" sx={{ color: secondaryColor }}>เวลาตรวจ</Typography>
                  <Typography variant="body1" sx={{ color: labelColor }}>
                    {new Date(selectedCheckDetail.checked_at).toLocaleString("th-TH", {
                      day: "2-digit",
                      month: "2-digit",
                      year: "numeric",
                      hour: "2-digit",
                      minute: "2-digit",
                    })}
                  </Typography>
                </Box>
                <Box>
                  <Typography variant="caption" sx={{ color: secondaryColor }}>กะ</Typography>
                  <Typography variant="body1" sx={{ color: labelColor }}>
                    {selectedCheckDetail.duty_name ??
                      selectedCheckDetail.shift_text ??
                      "-"}
                  </Typography>
                </Box>
                {(selectedCheckDetail.notes ?? "").trim() !== "" && (
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor }}>บันทึก</Typography>
                    <Typography variant="body1" sx={{ color: labelColor }}>{selectedCheckDetail.notes}</Typography>
                  </Box>
                )}
                {selectedCheckDetail.photo_url && (
                  <Box>
                    <Typography variant="caption" sx={{ display: "block", mb: 0.5, color: secondaryColor }}>
                      รูปภาพแนบ
                    </Typography>
                    <Box
                      component="img"
                      src={selectedCheckDetail.photo_url}
                      alt="รูปตรวจจุด"
                      onClick={() => window.open(selectedCheckDetail.photo_url!, "_blank")}
                      sx={{
                        maxWidth: "100%",
                        maxHeight: 200,
                        objectFit: "contain",
                        borderRadius: 1,
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        cursor: "pointer",
                      }}
                    />
                  </Box>
                )}
                <Button
                  variant="contained"
                  fullWidth
                  onClick={() => {
                    setOpenDetailModal(false);
                    setSelectedCheckRound(null);
                  }}
                  sx={{ mt: 2, bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                >
                  ปิด
                </Button>
              </Stack>
            )}
          </DialogContent>
        </Dialog>
      </Box>
    </AppLayout>
  );
};

export default CheckSpot;
