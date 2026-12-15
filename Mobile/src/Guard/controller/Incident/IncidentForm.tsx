import { useState, useContext, useEffect, useRef, useMemo } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  Paper,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  IconButton,
  Divider,
  Chip,
  Dialog,
  DialogTitle,
  DialogContent,
  useTheme,
} from "@mui/material";
import { DateTimePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import {
  HistoryOutlined,
  CameraAlt,
  Close,
  ReportProblemOutlined,
  PersonOutline,
  PlaceOutlined,
  BadgeOutlined,
  Description,
  ImageOutlined,
  Send,
  WarningAmber,
  ErrorOutline,
  InfoOutlined,
  PhoneOutlined,
  BusinessOutlined,
  HomeOutlined,
  WorkOutline,
  NumbersOutlined,
  MyLocation,
  LocationOn,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { MapContainer, TileLayer, Marker, useMapEvents, useMap } from "react-leaflet";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import "@/utils/leafletConfig";

interface ClientOption {
  id: number;
  name: string;
}

interface LatLng {
  lat: number;
  lng: number;
}

/* ========== Leaflet helpers ========== */
const pinIcon = L.divIcon({
  className: "",
  html: '<div style="background:#2ca58d;width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid #fff;box-shadow:0 2px 6px rgba(0,0,0,0.35);"></div>',
  iconSize: [28, 28],
  iconAnchor: [14, 28],
});

/** ลาก marker แล้วอัพเดตตำแหน่ง */
const DraggableMarker = ({ position, onDragEnd }: { position: LatLng; onDragEnd: (pos: LatLng) => void }) => {
  const markerRef = useRef<L.Marker>(null);
  const eventHandlers = useMemo(() => ({
    dragend() {
      const m = markerRef.current;
      if (m) {
        const { lat, lng } = m.getLatLng();
        onDragEnd({ lat, lng });
      }
    },
  }), [onDragEnd]);

  return <Marker position={position} icon={pinIcon} draggable eventHandlers={eventHandlers} ref={markerRef} />;
};

/** คลิกบนแผนที่เพื่อย้ายหมุด */
const MapClickHandler = ({ onClick }: { onClick: (pos: LatLng) => void }) => {
  useMapEvents({ click(e) { onClick({ lat: e.latlng.lat, lng: e.latlng.lng }); } });
  return null;
};

/** บินไปยังตำแหน่งใหม่ */
const FlyToPos = ({ position }: { position: LatLng | null }) => {
  const map = useMap();
  useEffect(() => { if (position) map.flyTo(position, 16, { duration: 0.8 }); }, [position, map]);
  return null;
};

/* ========== Component ========== */
const IncidentForm = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, PostForm } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const fieldSx = {
    "& .MuiOutlinedInput-root": {
      borderRadius: 3,
      bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f6f8f8",
      fontSize: 14,
      "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
      "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 2 },
    },
    "& .MuiInputLabel-root": { fontSize: 14 },
    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
  };

  const sectionLabelSx = {
    fontWeight: 700,
    color: labelColor,
    fontSize: 14,
    mb: 1.5,
    display: "flex",
    alignItems: "center",
    gap: 0.75,
  };

  const cardSx = {
    borderRadius: "16px",
    p: 2.5,
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    border: "1px solid",
    borderColor: "rgba(44,165,141,0.2)",
    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
  };

  const [loading, setLoading] = useState(false);
  const [clients, setClients] = useState<ClientOption[]>([]);
  const [clientsLoading, setClientsLoading] = useState(true);

  /* form fields */
  const [name, setName] = useState("");
  const [clientId, setClientId] = useState<string>("");
  const [reporterInstitutionName, setReporterInstitutionName] = useState("");
  const [reporterAddress, setReporterAddress] = useState("");
  const [reporterPhoneNumber, setReporterPhoneNumber] = useState("");
  const [incidentLocation, setIncidentLocation] = useState("");
  const [incidentLatLng, setIncidentLatLng] = useState<LatLng | null>(null);
  const [mapOpen, setMapOpen] = useState(false);
  const [tempPin, setTempPin] = useState<LatLng | null>(null);
  const [dateTime, setDateTime] = useState<Dayjs | null>(dayjs());
  const [gender, setGender] = useState<string>("Male");
  const [age, setAge] = useState("");
  const [phoneNumber, setPhoneNumber] = useState("");
  const [incidentNo, setIncidentNo] = useState("");
  const [occupation, setOccupation] = useState("");
  const [incidentOccurredReason, setIncidentOccurredReason] = useState("");
  const [incidentOccurredPlace, setIncidentOccurredPlace] = useState("");
  const [injuryOrDamageNote, setInjuryOrDamageNote] = useState("");
  const [conversionWithPerson, setConversionWithPerson] = useState("");
  const [photos, setPhotos] = useState<File[]>([]);
  const [severity, setSeverity] = useState<"general" | "urgent" | "emergency">("general");

  /* fetch clients */
  useEffect(() => {
    const fetchClients = async () => {
      try {
        const res = await Get("incident/clients");
        if (res.data.success && Array.isArray(res.data.data)) {
          setClients(res.data.data);
          if (res.data.data.length > 0 && !clientId) {
            setClientId(String(res.data.data[0].id));
          }
        }
      } catch {
        AddAlert("โหลดรายชื่อลูกค้าไม่สำเร็จ", "error");
      } finally {
        setClientsLoading(false);
      }
    };
    fetchClients();
  }, []);

  /* submit */
  const handleSubmit = async () => {
    if (!name.trim()) { AddAlert("กรุณากรอกชื่อเหตุการณ์", "error"); return; }
    if (!clientId) { AddAlert("กรุณาเลือกลูกค้า", "error"); return; }
    if (!dateTime) { AddAlert("กรุณาเลือกวันเวลาเหตุการณ์", "error"); return; }
    if (!reporterInstitutionName.trim() || !incidentNo.trim()) {
      AddAlert("กรุณากรอกข้อมูลที่จำเป็นให้ครบ", "error");
      return;
    }
    if (!incidentLatLng && !incidentLocation.trim()) {
      AddAlert("กรุณาปักหมุดหรือกรอกสถานที่เกิดเหตุ", "error");
      return;
    }

    try {
      setLoading(true);
      const fd = new FormData();
      fd.append("name", name);
      fd.append("client_id", clientId);
      fd.append("reporter_institution_name", reporterInstitutionName);
      fd.append("reporter_address", reporterAddress);
      fd.append("reporter_phone_number", reporterPhoneNumber);
      fd.append("incident_location", JSON.stringify({
        address: incidentLocation,
        lat: incidentLatLng?.lat ?? null,
        lng: incidentLatLng?.lng ?? null,
      }));
      fd.append("date_time", dateTime.format("YYYY-MM-DD HH:mm:ss"));
      fd.append("gender", gender);
      fd.append("age", age || "0");
      fd.append("phone_number", phoneNumber);
      fd.append("incident_no", incidentNo);
      fd.append("occupation", occupation);
      fd.append("incident_occurred_reason", incidentOccurredReason);
      fd.append("incident_occurred_place", incidentOccurredPlace);
      fd.append("injury_or_damage_note", injuryOrDamageNote);
      fd.append("conversion_with_person", conversionWithPerson);
      fd.append("severity", severity);
      photos.forEach((file) => fd.append("incident_photo[]", file));

      const response = await PostForm("incident/submit", fd);
      if (response.data.success) {
        AddAlert("ส่งรายงานเหตุการณ์เรียบร้อยแล้ว", "success");
        navigate("/driver/incident/history");
      } else {
        AddAlert(response.data.message || "ส่งรายงานไม่สำเร็จ", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setLoading(false);
    }
  };

  /* photos */
  const addPhotos = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (e.target.files) {
      setPhotos((prev) => [...prev, ...Array.from(e.target.files!)].slice(0, 10));
    }
    e.target.value = "";
  };
  const removePhoto = (index: number) => setPhotos((prev) => prev.filter((_, i) => i !== index));

  const severityOptions = [
    { value: "general" as const, label: "ทั่วไป", icon: <InfoOutlined sx={{ fontSize: 18 }} />, color: "#2ca58d", activeColor: "#2ca58d", bg: "rgba(44,165,141,0.12)" },
    { value: "urgent" as const, label: "ด่วน", icon: <WarningAmber sx={{ fontSize: 18 }} />, color: "#e65100", activeColor: "#e65100", bg: "#fff3e0" },
    { value: "emergency" as const, label: "ฉุกเฉิน", icon: <ErrorOutline sx={{ fontSize: 18 }} />, color: "#c62828", activeColor: "#c62828", bg: "#ffebee" },
  ];

  return (
    <>
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showBottomNav
      showBackButton={false}
      showSubmitButton={false}
      showBackgroundCircles={false}
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{ pt: 0, px: 0, pb: 18, overflowY: "auto" }}
    >
      {/* ====== Page Title ====== */}
      <Box sx={{ textAlign: "center", pt: 1, pb: 0.5 }}>
        <Typography sx={{ fontWeight: 700, fontSize: 20, color: labelColor, letterSpacing: 0.3 }}>
          รายงานเหตุการณ์
        </Typography>
        <Button
          size="small"
          startIcon={<HistoryOutlined sx={{ fontSize: 16 }} />}
          onClick={() => navigate("/driver/incident/history")}
          sx={{
            mt: 0.5,
            textTransform: "none",
            fontWeight: 600,
            fontSize: 13,
            color: "#2ca58d",
          }}
        >
          ดูประวัติเหตุการณ์
        </Button>
      </Box>

      {/* ====== No Client Warning ====== */}
      {!clientsLoading && clients.length === 0 && (
        <Paper elevation={0} sx={{ mx: 2, mt: 2, p: 3, textAlign: "center", ...cardSx }}>
          <ReportProblemOutlined sx={{ fontSize: 48, color: "#2ca58d", mb: 1, opacity: 0.7 }} />
          <Typography sx={{ color: labelColor, fontWeight: 600 }}>
            ไม่มีลูกค้าที่มอบหมายให้คุณในช่วงนี้
          </Typography>
          <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 1 }}>
            กรุณาติดต่อผู้ดูแลเพื่อกำหนดการมอบหมายลูกค้า
          </Typography>
        </Paper>
      )}

      {/* ====== Form ====== */}
      {!clientsLoading && clients.length > 0 && (
        <Box sx={{ px: 2, mt: 2, display: "flex", flexDirection: "column", gap: 2 }}>

          {/* --- Section 1: ข้อมูลทั่วไป + ระดับความรุนแรง --- */}
          <Paper elevation={0} sx={cardSx}>
            <Typography sx={sectionLabelSx}>
              <BadgeOutlined sx={{ fontSize: 18, color: "#2ca58d" }} />
              ข้อมูลทั่วไป
            </Typography>

            <TextField
              fullWidth size="small" label="ชื่อเหตุการณ์ *"
              value={name} onChange={(e) => setName(e.target.value)}
              placeholder="ระบุชื่อเหตุการณ์" sx={{ ...fieldSx, mb: 2 }}
            />

            <FormControl fullWidth size="small" sx={{ ...fieldSx, mb: 2 }}>
              <InputLabel>ลูกค้า (ที่มอบหมายให้คุณ)</InputLabel>
              <Select
                value={clientId}
                label="ลูกค้า (ที่มอบหมายให้คุณ)"
                onChange={(e) => setClientId(e.target.value)}
                disabled={clientsLoading || clients.length === 1}
              >
                <MenuItem value="">-- เลือกลูกค้า --</MenuItem>
                {clients.map((c) => (
                  <MenuItem key={c.id} value={String(c.id)}>{c.name}</MenuItem>
                ))}
              </Select>
            </FormControl>

            <Divider sx={{ my: 1, borderColor: "rgba(44,165,141,0.2)" }} />

            {/* ระดับความรุนแรง */}
            <Typography sx={{ ...sectionLabelSx, mt: 1.5 }}>ระดับความรุนแรง</Typography>
            <Box
              sx={{
                display: "flex",
                gap: 0,
                bgcolor: "rgba(44,165,141,0.08)",
                borderRadius: 3,
                p: "4px",
              }}
            >
              {severityOptions.map((opt) => (
                <Button
                  key={opt.value}
                  fullWidth
                  disableElevation
                  disableRipple
                  onClick={() => setSeverity(opt.value)}
                  startIcon={opt.icon}
                  sx={{
                    borderRadius: 2.5,
                    py: 1,
                    textTransform: "none",
                    fontWeight: severity === opt.value ? 700 : 500,
                    fontSize: 13,
                    transition: "all 0.2s ease",
                    bgcolor: severity === opt.value ? (isDark ? "rgba(10,35,66,0.6)" : "#ffffff") : "transparent",
                    color: severity === opt.value ? opt.activeColor : secondaryColor,
                    boxShadow: severity === opt.value ? (isDark ? "none" : "0 2px 8px rgba(10,35,66,0.08)") : "none",
                    "& .MuiButton-startIcon .MuiSvgIcon-root": {
                      color: severity === opt.value ? opt.activeColor : secondaryColor,
                    },
                    "&:hover": {
                      bgcolor: severity === opt.value ? (isDark ? "rgba(10,35,66,0.6)" : "#ffffff") : "rgba(44,165,141,0.12)",
                    },
                  }}
                >
                  {opt.label}
                </Button>
              ))}
            </Box>
          </Paper>

          {/* --- Section 2: ผู้แจ้ง --- */}
          <Paper elevation={0} sx={cardSx}>
            <Typography sx={sectionLabelSx}>
              <PersonOutline sx={{ fontSize: 18, color: "#2ca58d" }} />
              ข้อมูลผู้แจ้ง
            </Typography>

            <TextField
              fullWidth size="small" label="หน่วยงาน / ผู้แจ้ง *"
              value={reporterInstitutionName}
              onChange={(e) => setReporterInstitutionName(e.target.value)}
              InputProps={{ startAdornment: <BusinessOutlined sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth size="small" label="ที่อยู่ผู้แจ้ง"
              value={reporterAddress}
              onChange={(e) => setReporterAddress(e.target.value)}
              InputProps={{ startAdornment: <HomeOutlined sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth size="small" label="เบอร์ผู้แจ้ง"
              value={reporterPhoneNumber}
              onChange={(e) => setReporterPhoneNumber(e.target.value)}
              InputProps={{ startAdornment: <PhoneOutlined sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={fieldSx}
            />
          </Paper>

          {/* --- Section 3: สถานที่และเวลา --- */}
          <Paper elevation={0} sx={cardSx}>
            <Typography sx={sectionLabelSx}>
              <PlaceOutlined sx={{ fontSize: 18, color: "#2ca58d" }} />
              สถานที่และเวลา
            </Typography>

            <Box
              onClick={() => {
                setTempPin(incidentLatLng);
                setMapOpen(true);
              }}
              sx={{
                mb: 2,
                p: 1.5,
                borderRadius: 3,
                bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f6f8f8",
                border: "1px solid",
                borderColor: "rgba(44,165,141,0.25)",
                cursor: "pointer",
                display: "flex",
                alignItems: "center",
                gap: 1.5,
                transition: "all 0.2s",
                "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
              }}
            >
              <Box
                sx={{
                  width: 40,
                  height: 40,
                  borderRadius: 2,
                  bgcolor: "rgba(44,165,141,0.15)",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  flexShrink: 0,
                }}
              >
                <LocationOn sx={{ color: "#2ca58d", fontSize: 22 }} />
              </Box>
              <Box sx={{ flex: 1, minWidth: 0 }}>
                {incidentLatLng ? (
                  <>
                    <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>
                      {incidentLocation || "ตำแหน่งที่เลือก"}
                    </Typography>
                    <Typography sx={{ fontSize: 11, color: secondaryColor }}>
                      {incidentLatLng.lat.toFixed(6)}, {incidentLatLng.lng.toFixed(6)}
                    </Typography>
                  </>
                ) : (
                  <Typography sx={{ fontSize: 13, color: secondaryColor }}>
                    แตะเพื่อปักหมุดสถานที่เกิดเหตุ *
                  </Typography>
                )}
              </Box>
              <PlaceOutlined sx={{ color: "#2ca58d", fontSize: 20, opacity: 0.6 }} />
            </Box>

            {/* ช่องกรอกที่อยู่/รายละเอียดสถานที่ */}
            <TextField
              fullWidth size="small"
              label="ที่อยู่ / รายละเอียดสถานที่"
              value={incidentLocation}
              onChange={(e) => setIncidentLocation(e.target.value)}
              placeholder="เช่น หน้าเซเว่น ซอย 5, ถ.สุขุมวิท"
              sx={{ ...fieldSx, mb: 2 }}
            />

            {/* แสดง mini-map preview ถ้าเลือกตำแหน่งแล้ว */}
            {incidentLatLng && (
              <Box
                sx={{
                  mb: 2, borderRadius: 3, overflow: "hidden",
                  height: 140,
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  pointerEvents: "none",
                }}
              >
                <MapContainer
                  center={incidentLatLng}
                  zoom={15}
                  style={{ width: "100%", height: "100%" }}
                  zoomControl={false}
                  attributionControl={false}
                  dragging={false}
                  scrollWheelZoom={false}
                  doubleClickZoom={false}
                  touchZoom={false}
                >
                  <TileLayer url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png" />
                  <Marker position={incidentLatLng} icon={pinIcon} />
                </MapContainer>
              </Box>
            )}

            <DateTimePicker
              label="วันเวลาเหตุการณ์"
              value={dateTime}
              onChange={(v) => setDateTime(v)}
              minDateTime={dayjs().subtract(1, "year")}
              maxDateTime={dayjs().add(1, "day")}
              slotProps={{ textField: { size: "small", fullWidth: true, sx: fieldSx } }}
            />
          </Paper>

          {/* --- Section 4: ผู้เกี่ยวข้อง --- */}
          <Paper elevation={0} sx={cardSx}>
            <Typography sx={sectionLabelSx}>
              <PersonOutline sx={{ fontSize: 18, color: "#2ca58d" }} />
              ข้อมูลผู้เกี่ยวข้อง
            </Typography>

            <Box sx={{ display: "flex", gap: 1.5, mb: 2 }}>
              <FormControl size="small" sx={{ flex: 1, ...fieldSx }}>
                <InputLabel>เพศ</InputLabel>
                <Select value={gender} label="เพศ" onChange={(e) => setGender(e.target.value)}>
                  <MenuItem value="Male">ชาย</MenuItem>
                  <MenuItem value="Female">หญิง</MenuItem>
                </Select>
              </FormControl>
              <TextField
                size="small" type="number" label="อายุ"
                value={age} onChange={(e) => setAge(e.target.value)}
                sx={{ flex: 1, ...fieldSx }}
              />
            </Box>

            <TextField
              fullWidth size="small" label="เบอร์โทร"
              value={phoneNumber} onChange={(e) => setPhoneNumber(e.target.value)}
              InputProps={{ startAdornment: <PhoneOutlined sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth size="small" label="เลขที่เหตุการณ์ *"
              value={incidentNo} onChange={(e) => setIncidentNo(e.target.value)}
              InputProps={{ startAdornment: <NumbersOutlined sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth size="small" label="อาชีพ"
              value={occupation} onChange={(e) => setOccupation(e.target.value)}
              InputProps={{ startAdornment: <WorkOutline sx={{ mr: 1, color: "#2ca58d", fontSize: 20, opacity: 0.8 }} /> }}
              sx={fieldSx}
            />
          </Paper>

          {/* --- Section 5: รายละเอียดเหตุการณ์ --- */}
          <Paper elevation={0} sx={cardSx}>
            <Typography sx={sectionLabelSx}>
              <Description sx={{ fontSize: 18, color: "#2ca58d" }} />
              รายละเอียดเหตุการณ์
            </Typography>

            <TextField
              fullWidth multiline rows={2} size="small" label="สาเหตุที่เกิดเหตุ"
              value={incidentOccurredReason}
              onChange={(e) => setIncidentOccurredReason(e.target.value)}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth multiline rows={2} size="small" label="สถานที่เกิดเหตุ (รายละเอียด)"
              value={incidentOccurredPlace}
              onChange={(e) => setIncidentOccurredPlace(e.target.value)}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth multiline rows={2} size="small" label="บาดเจ็บ / ความเสียหาย"
              value={injuryOrDamageNote}
              onChange={(e) => setInjuryOrDamageNote(e.target.value)}
              sx={{ ...fieldSx, mb: 2 }}
            />
            <TextField
              fullWidth multiline rows={2} size="small" label="การสนทนากับบุคคลที่เกี่ยวข้อง"
              value={conversionWithPerson}
              onChange={(e) => setConversionWithPerson(e.target.value)}
              sx={fieldSx}
            />
          </Paper>

          {/* --- Section 6: รูปภาพประกอบ --- */}
          <Paper elevation={0} sx={cardSx}>
            <Box sx={sectionLabelSx}>
              <ImageOutlined sx={{ fontSize: 18, color: "#2ca58d" }} />
              รูปภาพประกอบ
              <Chip label={`${photos.length}/10`} size="small" sx={{ ml: "auto", bgcolor: "rgba(44,165,141,0.12)", fontWeight: 600, fontSize: 12, color: "#2ca58d" }} />
            </Box>

            <input type="file" ref={fileInputRef} accept="image/*" multiple hidden onChange={addPhotos} />

            <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1.5, alignItems: "flex-start" }}>
              {photos.map((file, i) => (
                <Box key={i} sx={{ position: "relative", flexShrink: 0 }}>
                  <Box
                    component="img"
                    src={URL.createObjectURL(file)}
                    alt=""
                    sx={{
                      width: 80, height: 80,
                      objectFit: "cover",
                      borderRadius: 2.5,
                      display: "block",
                      border: "2px solid",
                      borderColor: "rgba(44,165,141,0.25)",
                    }}
                  />
                  <IconButton
                    size="small"
                    onClick={() => removePhoto(i)}
                    sx={{
                      position: "absolute",
                      top: -6,
                      right: -6,
                      width: 22,
                      height: 22,
                      bgcolor: "error.main",
                      color: "error.contrastText",
                      "&:hover": { bgcolor: "error.dark" },
                      p: 0,
                      boxShadow: 1,
                    }}
                  >
                    <Close sx={{ fontSize: 14 }} />
                  </IconButton>
                </Box>
              ))}

              {photos.length < 10 && (
                <Box
                  onClick={() => fileInputRef.current?.click()}
                  sx={{
                    width: 80, height: 80,
                    flexShrink: 0,
                    border: "2px dashed",
                    borderColor: "rgba(44,165,141,0.3)",
                    borderRadius: 2.5,
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    justifyContent: "center",
                    cursor: "pointer",
                    bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f6f8f8",
                    transition: "all 0.2s",
                    "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
                  }}
                >
                  <CameraAlt sx={{ fontSize: 26, color: "#2ca58d", mb: 0.3 }} />
                  <Typography sx={{ fontSize: 10, color: "#2ca58d", fontWeight: 600 }}>
                    เพิ่มรูป
                  </Typography>
                </Box>
              )}
            </Box>
          </Paper>

          {/* ====== Submit Button ====== */}
          <Button
            variant="contained"
            fullWidth
            onClick={handleSubmit}
            disabled={loading}
            startIcon={
              loading
                ? <CircularProgress size={20} color="inherit" />
                : <Send sx={{ fontSize: 20 }} />
            }
            sx={{
              mt: 1,
              py: 1.5,
              borderRadius: 3,
              textTransform: "none",
              fontWeight: 700,
              fontSize: 16,
              bgcolor: "#2ca58d",
              "&:hover": { bgcolor: "#248f7a" },
              "&:disabled": {
                bgcolor: "action.disabledBackground",
                color: "action.disabled",
              },
            }}
          >
            ส่งรายงาน
          </Button>
        </Box>
      )}
    </AppLayout>

    {/* ====== Map Dialog ====== */}
    <Dialog
      open={mapOpen}
      onClose={() => setMapOpen(false)}
      fullScreen
      PaperProps={{ sx: { bgcolor: isDark ? "#10221e" : "#f6f8f8" } }}
    >
      <DialogTitle sx={{ pb: 1, display: "flex", alignItems: "center", gap: 1 }}>
        <LocationOn sx={{ color: "#2ca58d" }} />
        <Typography sx={{ fontWeight: 700, flex: 1, color: labelColor }}>ปักหมุดสถานที่เกิดเหตุ</Typography>
        <IconButton onClick={() => setMapOpen(false)}>
          <Close />
        </IconButton>
      </DialogTitle>

      <DialogContent sx={{ p: 0, display: "flex", flexDirection: "column", flex: 1, overflow: "hidden" }}>
        {/* ช่องกรอกชื่อสถานที่ */}
        <Box sx={{ px: 2, py: 1.5 }}>
          <TextField
            fullWidth size="small"
            label="ชื่อ / รายละเอียดสถานที่"
            value={incidentLocation}
            onChange={(e) => setIncidentLocation(e.target.value)}
            placeholder="เช่น หน้าเซเว่น ซอย 5"
            sx={fieldSx}
          />
        </Box>

        {/* แผนที่ */}
        <Box sx={{ flex: 1, position: "relative" }}>
          <MapContainer
            center={tempPin || { lat: 13.7563, lng: 100.5018 }}
            zoom={tempPin ? 16 : 13}
            style={{ width: "100%", height: "100%" }}
            zoomControl={false}
          >
            <TileLayer
              url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
              attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OSM</a>'
            />
            <MapClickHandler onClick={(pos) => setTempPin(pos)} />
            <FlyToPos position={tempPin} />
            {tempPin && <DraggableMarker position={tempPin} onDragEnd={(pos) => setTempPin(pos)} />}
          </MapContainer>

          {/* ปุ่ม GPS ตำแหน่งปัจจุบัน */}
          <IconButton
            onClick={() => {
              if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(
                  (pos) => setTempPin({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
                  () => AddAlert("ไม่สามารถดึงตำแหน่งปัจจุบันได้", "error"),
                  { enableHighAccuracy: true }
                );
              }
            }}
            sx={{
              position: "absolute",
              bottom: 16,
              right: 16,
              zIndex: 999,
              bgcolor: isDark ? "rgba(10,35,66,0.9)" : "#ffffff",
              border: "1px solid rgba(44,165,141,0.2)",
              boxShadow: 2,
              "&:hover": { bgcolor: "rgba(44,165,141,0.12)" },
            }}
          >
            <MyLocation sx={{ color: "#2ca58d" }} />
          </IconButton>

          {tempPin && (
            <Box
              sx={{
                position: "absolute",
                top: 8,
                left: 8,
                right: 8,
                zIndex: 999,
                bgcolor: isDark ? "rgba(10,35,66,0.9)" : "#ffffff",
                borderRadius: 2,
                px: 1.5,
                py: 0.75,
                border: "1px solid rgba(44,165,141,0.2)",
                boxShadow: 2,
              }}
            >
              <Typography sx={{ fontSize: 12, fontWeight: 600, color: labelColor }}>
                {tempPin.lat.toFixed(6)}, {tempPin.lng.toFixed(6)}
              </Typography>
            </Box>
          )}
        </Box>

        {/* ปุ่มยืนยัน */}
        <Box sx={{ p: 2 }}>
          <Button
            variant="contained"
            fullWidth
            disabled={!tempPin}
            onClick={() => {
              if (tempPin) {
                setIncidentLatLng(tempPin);
                setMapOpen(false);
              }
            }}
            sx={{
              py: 1.3,
              borderRadius: 3,
              textTransform: "none",
              fontWeight: 700,
              fontSize: 15,
              bgcolor: "#2ca58d",
              "&:hover": { bgcolor: "#248f7a" },
              "&:disabled": {
                bgcolor: "action.disabledBackground",
                color: "action.disabled",
              },
            }}
          >
            ยืนยันตำแหน่ง
          </Button>
        </Box>
      </DialogContent>
    </Dialog>
    </>
  );
};

export default IncidentForm;
