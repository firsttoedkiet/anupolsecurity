import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Chip,
  Fab,
  useTheme,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import {
  Add,
  PlaceOutlined,
  AccessTime,
  BusinessOutlined,
  ReportProblemOutlined,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { MapContainer, TileLayer, Marker } from "react-leaflet";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import "@/utils/leafletConfig";

interface IncidentItem {
  id: number;
  name: string;
  client_name: string;
  incident_location: string;
  date_time: string;
  severity?: string;
}

interface ParsedLocation {
  address: string;
  lat: number;
  lng: number;
}

const getSeverityConfig = (isDark: boolean) => ({
  general: {
    label: "ทั่วไป",
    color: "#2ca58d",
    bg: "rgba(44,165,141,0.15)",
  },
  urgent: {
    label: "ด่วน",
    color: isDark ? "#fff" : "#e65100",
    bg: isDark ? "rgba(230,81,0,0.8)" : "#fff3e0",
  },
  emergency: {
    label: "ฉุกเฉิน",
    color: isDark ? "#fff" : "#c62828",
    bg: isDark ? "rgba(198,40,40,0.8)" : "#ffebee",
  },
});

const pinIcon = L.divIcon({
  className: "",
  html: '<div style="background:#2ca58d;width:20px;height:20px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:2px solid #fff;box-shadow:0 2px 4px rgba(0,0,0,0.3);"></div>',
  iconSize: [20, 20],
  iconAnchor: [10, 20],
});

/** แปลง incident_location จาก JSON string */
const parseLocation = (loc: string): ParsedLocation | null => {
  try {
    const parsed = JSON.parse(loc);
    if (parsed?.lat && parsed?.lng) {
      return { address: parsed.address || "", lat: parsed.lat, lng: parsed.lng };
    }
    return null;
  } catch {
    return null;
  }
};

const getLocationDisplay = (loc: string): string => {
  try {
    const parsed = JSON.parse(loc);
    return parsed?.address || loc;
  } catch {
    return loc;
  }
};

const IncidentHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const severityConfig = getSeverityConfig(isDark);
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const [loading, setLoading] = useState(true);
  const [list, setList] = useState<IncidentItem[]>([]);
  const [pagination, setPagination] = useState({ current_page: 1, total_pages: 1, total: 0 });

  const fetchHistory = async (page = 1) => {
    try {
      setLoading(true);
      const res = await Get(`incident/history?page=${page}&per_page=20`);
      if (res.data.success) {
        setList(res.data.data);
        setPagination(res.data.pagination || { current_page: 1, total_pages: 1, total: 0 });
      } else {
        AddAlert("โหลดประวัติไม่สำเร็จ", "error");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาด", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchHistory();
  }, []);

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showBottomNav
      showBackButton
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title="ประวัติเหตุการณ์"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{ pt: 1, px: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto" }}
    >
      {/* ========== Header ========== */}
      <Box sx={{ px: 2, pt: 1, pb: 2 }}>
        <Typography sx={{ fontWeight: 700, fontSize: 20, color: labelColor, textAlign: "center", mb: 2 }}>
          ประวัติเหตุการณ์
        </Typography>
        <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
          ทั้งหมด {pagination.total} รายการ
        </Typography>
      </Box>

      {/* ====== Content ====== */}
      {loading ? (
        <Box sx={{ textAlign: "center", py: 8 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
          <Typography sx={{ mt: 2, color: secondaryColor, fontSize: 14 }}>
            กำลังโหลด...
          </Typography>
        </Box>
      ) : list.length === 0 ? (
        <Box sx={{ textAlign: "center", py: 8, px: 3 }}>
          <ReportProblemOutlined sx={{ fontSize: 56, color: "#2ca58d", mb: 1.5, opacity: 0.7 }} />
          <Typography sx={{ color: labelColor, fontWeight: 600, fontSize: 16 }}>
            ยังไม่มีรายงานเหตุการณ์
          </Typography>
          <Typography sx={{ color: secondaryColor, fontSize: 13, mt: 0.5 }}>
            กดปุ่ม + ด้านบนเพื่อแจ้งเหตุการณ์ใหม่
          </Typography>
        </Box>
      ) : (
        <Box sx={{ px: 2, mt: 2, display: "flex", flexDirection: "column", gap: 1.5 }}>
          {list.map((item) => {
            const sv = severityConfig[item.severity || "general"] || severityConfig.general;
            const locParsed = parseLocation(item.incident_location);
            return (
              <Paper
                key={item.id}
                elevation={0}
                sx={{
                  borderRadius: "16px",
                  overflow: "hidden",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  borderLeft: `4px solid ${sv.bg}`,
                  boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                }}
              >
                <Box sx={{ p: 2 }}>
                  <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 0.75 }}>
                    <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor, flex: 1, mr: 1, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>
                      {item.name}
                    </Typography>
                    <Chip
                      label={sv.label}
                      size="small"
                      sx={{ bgcolor: sv.bg, color: sv.color, fontWeight: 600, fontSize: 11, height: 22 }}
                    />
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 0.5 }}>
                    <BusinessOutlined sx={{ fontSize: 15, color: "#2ca58d", opacity: 0.9 }} />
                    <Typography sx={{ fontSize: 13, color: secondaryColor }}>
                      {item.client_name || "-"}
                    </Typography>
                  </Box>

                  {item.incident_location && (
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 0.5 }}>
                      <PlaceOutlined sx={{ fontSize: 15, color: "#2ca58d", opacity: 0.9 }} />
                      <Typography sx={{ fontSize: 12, color: secondaryColor, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>
                        {locParsed?.address || getLocationDisplay(item.incident_location)}
                      </Typography>
                    </Box>
                  )}

                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.5 }}>
                    <AccessTime sx={{ fontSize: 15, color: "#2ca58d" }} />
                    <Typography sx={{ fontSize: 12, color: "#2ca58d", fontWeight: 600 }}>
                      {item.date_time}
                    </Typography>
                  </Box>
                </Box>

                {locParsed && (
                  <Box
                    sx={{
                      height: 120,
                      pointerEvents: "none",
                      borderTop: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                    }}
                  >
                    <MapContainer
                      center={[locParsed.lat, locParsed.lng]}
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
                      <Marker position={[locParsed.lat, locParsed.lng]} icon={pinIcon} />
                    </MapContainer>
                  </Box>
                )}
              </Paper>
            );
          })}
        </Box>
      )}

      <Fab
        onClick={() => navigate("/driver/incident/form")}
        sx={{
          position: "fixed",
          bottom: 80,
          right: 20,
          bgcolor: "#2ca58d",
          "&:hover": { bgcolor: "#248f7a" },
        }}
      >
        <Add />
      </Fab>
    </AppLayout>
  );
};

export default IncidentHistory;
