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
  Chip,
  Collapse,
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
  ExpandMore,
} from "@mui/icons-material";
import { useContext, useState, useEffect, useCallback, useMemo } from "react";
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
  late_count?: number;
}

type MemberStatus = "missing" | "checked_on_time" | "checked_late";

interface MemberRow {
  user_id: number;
  user_name: string;
  status: MemberStatus;
  check_in_time: string | null;
  lineup_cutoff: string | null;
}

interface LocationBreakdownItem {
  location_id: number;
  location_name: string;
  members: MemberRow[];
}

const MAP_ZOOM = 17;

function memberStatusChip(status: MemberStatus, isDark: boolean) {
  const base = { height: 22, fontSize: "0.7rem", fontWeight: 700 as const };
  switch (status) {
    case "checked_on_time":
      return (
        <Chip
          label="เช็คแล้ว"
          size="small"
          sx={{
            ...base,
            bgcolor: isDark ? "rgba(14,165,160,0.25)" : "rgba(14,165,160,0.15)",
            color: isDark ? "#5eead4" : "#0f766e",
          }}
        />
      );
    case "checked_late":
      return (
        <Chip
          label="มาสาย"
          size="small"
          sx={{
            ...base,
            bgcolor: isDark ? "rgba(220,38,38,0.2)" : "#fee2e2",
            color: isDark ? "#fca5a5" : "#b91c1c",
          }}
        />
      );
    default:
      return (
        <Chip
          label="ยังไม่เช็ค"
          size="small"
          sx={{
            ...base,
            bgcolor: isDark ? "rgba(180,83,9,0.2)" : "#ffedd5",
            color: isDark ? "#fdba74" : "#b45309",
          }}
        />
      );
  }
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
  const { Get, Post, ErrorResponse } = useContext(HttpContext);

  const [locations, setLocations] = useState<LocationItem[]>([]);
  const [todayRecords, setTodayRecords] = useState<RecordItem[]>([]);
  const [locationTotals, setLocationTotals] = useState<LocationTotalItem[]>([]);
  const [memberBreakdown, setMemberBreakdown] = useState<LocationBreakdownItem[]>([]);
  /** เปิด/ปิด dropdown รายชื่อต่อ location_id */
  const [membersDropdownOpen, setMembersDropdownOpen] = useState<Record<number, boolean>>({});
  const [loading, setLoading] = useState(true);

  const [openModal, setOpenModal] = useState(false);
  const [modalLoc, setModalLoc] = useState<LocationItem | null>(null);
  const [note, setNote] = useState("");
  const [submitting, setSubmitting] = useState(false);

  const fetchData = useCallback(async () => {
    if (!auth?.status) return;
    setLoading(true);
    const breakdownPromise = Get("check-in/location-member-breakdown").catch(() => null);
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
        const bdRes = await breakdownPromise;
        const rows = bdRes?.data?.data?.by_location;
        if (bdRes?.data?.status === "success" && Array.isArray(rows)) {
          setMemberBreakdown(rows as LocationBreakdownItem[]);
        } else {
          setMemberBreakdown([]);
        }
      } catch {
        setMemberBreakdown([]);
      }
      setLoading(false);
    }
  }, [auth?.status, Get]);

  useEffect(() => {
    fetchData();
  }, [fetchData]);

  const breakdownByLocationId = useMemo(() => {
    const m: Record<number, LocationBreakdownItem> = {};
    memberBreakdown.forEach((b) => {
      m[b.location_id] = b;
    });
    return m;
  }, [memberBreakdown]);

  const toggleMembersDropdown = useCallback((locationId: number) => {
    setMembersDropdownOpen((prev) => ({ ...prev, [locationId]: !prev[locationId] }));
  }, []);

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
      setModalLoc(loc);
      setNote("");
      setOpenModal(true);
    },
    [todayRecords, AddAlert]
  );

  const handleSubmit = useCallback(async () => {
    if (!modalLoc) return;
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
  }, [modalLoc, note, todayRecords, Post, AddAlert, fetchData, ErrorResponse]);

  const closeModal = useCallback(() => {
    setOpenModal(false);
    setModalLoc(null);
    setNote("");
  }, []);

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

        {/* Hero Progress (วงกลม + ตัวเลข) */}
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

        {/* ภาพรวมจากที่ assign - Card + Progress bar ต่อจุด */}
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
                const bd = breakdownByLocationId[tot.location_id];
                const lateN = tot.late_count ?? 0;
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
                    <Box sx={{ display: "flex", flexWrap: "wrap", gap: 0.75, mt: 0.65 }}>
                      {tot.total_assigned > 0 && tot.missing_count > 0 && (
                        <Typography sx={{ fontSize: "0.75rem", color: "#b45309", fontWeight: 500 }}>
                          ยังไม่เช็ค {tot.missing_count} คน
                        </Typography>
                      )}
                      {lateN > 0 && (
                        <Typography sx={{ fontSize: "0.75rem", color: "#b91c1c", fontWeight: 500 }}>
                          มาสาย {lateN} คน
                        </Typography>
                      )}
                    </Box>
                    {bd?.members && bd.members.length > 0 && (
                      <Box sx={{ mt: 1 }}>
                        <Box
                          role="button"
                          tabIndex={0}
                          onClick={() => toggleMembersDropdown(tot.location_id)}
                          onKeyDown={(e) => {
                            if (e.key === "Enter" || e.key === " ") {
                              e.preventDefault();
                              toggleMembersDropdown(tot.location_id);
                            }
                          }}
                          sx={{
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "space-between",
                            gap: 1,
                            py: 0.85,
                            px: 0.5,
                            mx: -0.5,
                            borderRadius: "10px",
                            cursor: "pointer",
                            userSelect: "none",
                            borderTop: "1px solid",
                            borderColor: isDark ? "rgba(255,255,255,0.06)" : "#eef4f4",
                            pt: 1.15,
                            "&:focus-visible": { outline: `2px solid ${TEAL}`, outlineOffset: 2 },
                          }}
                        >
                          <Typography sx={{ fontSize: "0.84rem", fontWeight: 700, color: textPrimary }}>
                            รายชื่อผู้ถูกมอบหมาย ({bd.members.length} คน)
                          </Typography>
                          <ExpandMore
                            sx={{
                              fontSize: 26,
                              color: textSecondary,
                              transform: membersDropdownOpen[tot.location_id] ? "rotate(180deg)" : "rotate(0deg)",
                              transition: "transform 0.2s ease",
                            }}
                          />
                        </Box>
                        <Collapse in={Boolean(membersDropdownOpen[tot.location_id])} timeout="auto" unmountOnExit>
                          <Box
                            sx={{
                              display: "flex",
                              flexDirection: "column",
                              gap: 0.85,
                              pb: 0.5,
                              pt: 0.5,
                            }}
                          >
                            {bd.members.map((m) => (
                              <Box
                                key={m.user_id}
                                sx={{
                                  display: "flex",
                                  alignItems: "center",
                                  justifyContent: "space-between",
                                  gap: 1,
                                  flexWrap: "wrap",
                                  py: 0.35,
                                }}
                              >
                                <Typography sx={{ fontSize: "0.86rem", fontWeight: 600, color: textPrimary, flex: 1, minWidth: 0 }} noWrap>
                                  {m.user_name}
                                </Typography>
                                <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, flexShrink: 0 }}>
                                  {(m.status === "checked_on_time" || m.status === "checked_late") && m.check_in_time && (
                                    <Typography sx={{ fontSize: "0.78rem", color: textSecondary, fontWeight: 500 }}>
                                      {m.check_in_time} น.
                                    </Typography>
                                  )}
                                  {memberStatusChip(m.status, isDark)}
                                </Box>
                              </Box>
                            ))}
                          </Box>
                        </Collapse>
                      </Box>
                    )}
                  </Box>
                );
              })}
            </Box>
          </Box>
        )}

        {/* รายการสถานที่ของฉัน */}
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
                    cursor: checked ? "default" : "pointer",
                    transition: "all 0.2s",
                    "&:active": !checked ? { transform: "scale(0.99)" } : {},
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
                      {loc.instruction && !checked && (
                        <Typography sx={{ fontSize: "0.82rem", color: textSecondary, mt: 0.4, lineHeight: 1.4 }} noWrap>
                          {loc.instruction}
                        </Typography>
                      )}
                    </Box>
                    {!checked && (
                      <KeyboardArrowRight sx={{ fontSize: 24, color: textSecondary, flexShrink: 0 }} />
                    )}
                  </Box>
                </Box>
              );
            })}
          </Box>
        )}
      </Box>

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
