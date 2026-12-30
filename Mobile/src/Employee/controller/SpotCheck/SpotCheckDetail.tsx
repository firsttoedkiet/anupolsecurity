import { actsAsOwnerOrManager } from "@/utils/roleDelegation";
import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  useTheme,
  IconButton,
  Stack,
  Chip,
  Button,
  Divider,
} from "@mui/material";
import {
  Person,
  AccessTime,
  MyLocation,
  CheckCircle,
  RadioButtonUnchecked,
  FactCheck,
  Place,
  Timeline as TimelineIcon,
  ExpandMore,
  InfoOutlined,
  ImageOutlined,
  ArrowBackIosNew,
} from "@mui/icons-material";
import { useNavigate, useSearchParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface SpotCheckRound {
  checked_at: string;
  checked_at_display: string;
  status: string;
  notes?: string | null;
  photo_url?: string | null;
  latitude?: number | null;
  longitude?: number | null;
}

interface SpotCheckPoint {
  sub_site_index: number;
  sub_site_name: string;
  checked: boolean;
  check_count?: number;
  rounds?: SpotCheckRound[];
  spot_check?: {
    id: number;
    checked_at: string;
    checked_at_display: string;
    status: string;
    notes: string | null;
    photo_url?: string | null;
    latitude: number | null;
    longitude: number | null;
  };
}

interface GroupedSpotCheck {
  key: string;
  guard_id: number;
  guard_name: string;
  site_name: string;
  client_location_id: number;
  date: string;
  date_display: string;
  shift_text: string;
  total_points: number;
  checked_count: number;
  round_count?: number;
  has_abnormal: boolean;
  points: SpotCheckPoint[];
}

interface SiteDaySummaryApi {
  site_name?: string;
  client_name?: string;
  date_display?: string;
  total_points_on_site?: number;
  distinct_points_checked?: number;
  total_records?: number;
  guard_names?: string[];
  has_abnormal?: boolean;
  time_range_display?: string;
  max_round_count?: number;
}

interface TimelineRowApi {
  id?: number;
  status?: string;
  notes?: string | null;
  checked_at?: string | null;
  photo_url?: string | null;
  guard_name?: string;
  sub_site_name?: string;
  round_number?: number | null;
  latitude?: number | null;
  longitude?: number | null;
}

interface TimelinePayloadApi {
  items: TimelineRowApi[];
  current_page: number;
  last_page: number;
  total: number;
}

function formatIsoLocal(iso: string | null | undefined): string {
  if (!iso) return "";
  try {
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return iso;
    return d.toLocaleString("th-TH", {
      day: "2-digit",
      month: "short",
      year: "numeric",
      hour: "2-digit",
      minute: "2-digit",
    });
  } catch {
    return iso;
  }
}

const SpotCheckDetail = () => {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const isOwnerOrManager = actsAsOwnerOrManager(auth);

  const guardId = searchParams.get("guard_id") ?? "";
  const clientLocationId = searchParams.get("client_location_id") ?? "";
  const date = searchParams.get("date") ?? "";

  const legacyMode = Boolean(guardId && clientLocationId && date);
  const siteDayMode = Boolean(!guardId && clientLocationId && date);

  const [group, setGroup] = useState<GroupedSpotCheck | null>(null);
  const [loading, setLoading] = useState(true);

  const [siteSummary, setSiteSummary] = useState<SiteDaySummaryApi | null>(null);
  const [timelineItems, setTimelineItems] = useState<TimelineRowApi[]>([]);
  const [timelineMeta, setTimelineMeta] = useState<{ current: number; last: number; total: number } | null>(
    null,
  );
  const [loadingMore, setLoadingMore] = useState(false);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "#ffffff" : "#0f172a";
  const secondaryColor = isDark ? "#94a3b8" : "#64748b";

  const accentColor = "#2ca58d";
  const accentBg = isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.1)";

  const handleOpenMap = (lat: number | null | undefined, lng: number | null | undefined) => {
    if (lat != null && lng != null) {
      window.open(`https://www.google.com/maps?q=${lat},${lng}`, "_blank");
    }
  };

  useEffect(() => {
    if (!isOwnerOrManager) {
      setLoading(false);
      return;
    }
    if (!clientLocationId || !date) {
      setLoading(false);
      return;
    }

    let cancelled = false;

    const runLegacy = async () => {
      setLoading(true);
      setSiteSummary(null);
      setTimelineItems([]);
      setTimelineMeta(null);
      try {
        const res = await Get(
          `spot-check/manager/list?guard_id=${encodeURIComponent(guardId)}&client_location_id=${encodeURIComponent(clientLocationId)}&date_from=${encodeURIComponent(date)}&date_to=${encodeURIComponent(date)}&per_page=1&page=1`,
        );
        if (!cancelled && res?.data?.success && Array.isArray(res.data.data) && res.data.data.length > 0) {
          setGroup(res.data.data[0]);
        } else if (!cancelled) {
          setGroup(null);
        }
      } catch {
        if (!cancelled) {
          AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
          setGroup(null);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    };

    const runSiteDay = async () => {
      setLoading(true);
      setGroup(null);
      setTimelineItems([]);
      setTimelineMeta(null);
      try {
        const qs = new URLSearchParams({
          client_location_id: clientLocationId,
          date,
          page: "1",
        });
        const res = await Get(`spot-check/manager/site-day-detail?${qs.toString()}`);
        const payload = res?.data?.data as { summary?: SiteDaySummaryApi; timeline?: TimelinePayloadApi } | undefined;
        if (
          !cancelled &&
          res?.data?.success &&
          payload?.summary &&
          payload.timeline
        ) {
          setSiteSummary(payload.summary);
          const tl = payload.timeline;
          setTimelineItems(tl.items);
          setTimelineMeta({ current: tl.current_page, last: tl.last_page, total: tl.total });
        } else if (!cancelled) {
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
          setSiteSummary(null);
        }
      } catch {
        if (!cancelled) {
          AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
          setSiteSummary(null);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    };

    if (legacyMode) {
      runLegacy();
    } else if (siteDayMode) {
      runSiteDay();
    } else {
      setLoading(false);
    }

    return () => {
      cancelled = true;
    };
  }, [guardId, clientLocationId, date, isOwnerOrManager, legacyMode, siteDayMode, Get, AddAlert]);

  const loadMoreTimeline = async () => {
    if (!siteDayMode || !timelineMeta || timelineMeta.current >= timelineMeta.last || loadingMore) return;
    setLoadingMore(true);
    try {
      const qs = new URLSearchParams({
        client_location_id: clientLocationId,
        date,
        page: String(timelineMeta.current + 1),
      });
      const res = await Get(`spot-check/manager/site-day-detail?${qs.toString()}`);
      const payload = res?.data?.data as { timeline?: TimelinePayloadApi } | undefined;
      if (res?.data?.success && payload?.timeline) {
        const tl = payload.timeline;
        setTimelineItems((prev) => [...prev, ...tl.items]);
        setTimelineMeta({ current: tl.current_page, last: tl.last_page, total: tl.total });
      } else {
        AddAlert(res?.data?.message || "โหลดเพิ่มไม่สำเร็จ", "warning");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาดในการโหลดเพิ่ม", "error");
    } finally {
      setLoadingMore(false);
    }
  };

  if (!isOwnerOrManager) {
    return (
      <AppLayout title="รายละเอียดตรวจจุด" showBackButton onBackClick={() => navigate(-1)} containerSx={{ backgroundColor: isDark ? "#0f172a" : "#f8fafc" }}>
        <Box sx={{ p: 4, textAlign: "center" }}>
          <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีสิทธิ์เข้าถึงหน้านี้</Typography>
        </Box>
      </AppLayout>
    );
  }

  const renderSiteDayTimelineRow = (row: TimelineRowApi, idx: number) => {
    const lat = row.latitude ?? null;
    const lng = row.longitude ?? null;
    const hasCoords = lat != null && lng != null;
    const isLast = idx === timelineItems.length - 1;

    return (
      <Box
        key={`${row.id ?? idx}-${row.checked_at ?? idx}`}
        sx={{ display: "flex", position: "relative", mb: isLast ? 0 : 1 }}
      >
        {/* Vertical Timeline Line */}
        {!isLast && (
          <Box
            sx={{
              position: "absolute",
              top: 48,
              bottom: -16,
              left: 23,
              width: 2,
              bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(0,0,0,0.06)",
              zIndex: 0,
            }}
          />
        )}

        {/* Timeline Dot */}
        <Box sx={{ pt: 1.5, mr: 2, position: "relative", zIndex: 1 }}>
          <Box
            sx={{
              width: 48,
              height: 48,
              borderRadius: "50%",
              bgcolor: isDark ? "#0f172a" : "#f8fafc",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            <Box
              sx={{
                width: 36,
                height: 36,
                borderRadius: "50%",
                bgcolor: accentBg,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                boxShadow: `0 0 0 4px ${isDark ? "#0f172a" : "#f8fafc"}`,
              }}
            >
              <Place sx={{ color: accentColor, fontSize: 20 }} />
            </Box>
          </Box>
        </Box>

        {/* Content Card */}
        <Box
          sx={{
            flex: 1,
            my: 1,
            p: 2.5,
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#ffffff",
            boxShadow: isDark
              ? "0 4px 20px rgba(0,0,0,0.2)"
              : "0 4px 20px rgba(0,0,0,0.03)",
            border: "1px solid",
            borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
            position: "relative",
            overflow: "hidden",
            transition: "transform 0.2s ease, box-shadow 0.2s ease",
            "&:active": {
              transform: "scale(0.98)",
            },
          }}
        >
          <Box
            sx={{
              position: "absolute",
              top: 0,
              left: 0,
              bottom: 0,
              width: 4,
              bgcolor: accentColor,
            }}
          />

          <Stack
            direction="row"
            justifyContent="space-between"
            alignItems="flex-start"
            gap={1}
            sx={{ mb: 1.5 }}
          >
            <Typography
              sx={{
                fontSize: 16,
                fontWeight: 700,
                color: labelColor,
                display: "flex",
                alignItems: "center",
                gap: 0.75,
              }}
            >
              <Place sx={{ fontSize: 18, color: accentColor }} />
              {row.sub_site_name ?? "จุดตรวจ"}
            </Typography>
            {typeof row.round_number === "number" && row.round_number > 0 && (
              <Chip
                label={`รอบที่ ${row.round_number}`}
                size="small"
                sx={{
                  height: 24,
                  fontSize: "0.7rem",
                  fontWeight: 700,
                  bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9",
                  color: secondaryColor,
                  border: "none",
                }}
              />
            )}
          </Stack>

          <Typography
            sx={{
              fontSize: 13,
              fontWeight: 500,
              color: secondaryColor,
              display: "flex",
              alignItems: "center",
              gap: 0.5,
              mb: 1.5,
            }}
          >
            <AccessTime sx={{ fontSize: 14 }} />
            {formatIsoLocal(row.checked_at)}
          </Typography>

          <Divider
            sx={{
              my: 1.5,
              borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
            }}
          />

          <Stack
            direction="row"
            alignItems="center"
            spacing={1.5}
            sx={{ mb: row.notes || row.photo_url ? 1.5 : 0 }}
          >
            <Box
              sx={{
                width: 32,
                height: 32,
                borderRadius: "50%",
                bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                flexShrink: 0,
              }}
            >
              <Person sx={{ fontSize: 16, color: secondaryColor }} />
            </Box>
            <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>
              {row.guard_name ?? "—"}
            </Typography>

            {hasCoords && (
              <IconButton
                size="small"
                onClick={() => handleOpenMap(lat, lng)}
                sx={{
                  ml: "auto",
                  bgcolor: isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.1)",
                  color: "#2ca58d",
                  "&:hover": {
                    bgcolor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.15)",
                  },
                }}
              >
                <MyLocation sx={{ fontSize: 18 }} />
              </IconButton>
            )}
          </Stack>

          {row.notes != null && row.notes !== "" && (
            <Box
              sx={{
                mt: 1.5,
                p: 1.5,
                borderRadius: "10px",
                bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#f8fafc",
                border: "1px solid",
                borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.02)",
              }}
            >
              <Typography
                sx={{
                  fontSize: 13,
                  color: secondaryColor,
                  display: "flex",
                  gap: 1,
                  lineHeight: 1.5,
                }}
              >
                <InfoOutlined sx={{ fontSize: 18, color: secondaryColor, mt: 0.1, flexShrink: 0 }} />
                <span>{row.notes}</span>
              </Typography>
            </Box>
          )}

          {row.photo_url && (
            <Box sx={{ mt: 1.5, position: "relative" }}>
              <Box
                component="img"
                src={resolveMediaUrl(row.photo_url)}
                alt="รูปแนบ"
                onClick={() => window.open(resolveMediaUrl(row.photo_url!), "_blank")}
                sx={{
                  width: "100%",
                  maxHeight: 220,
                  objectFit: "cover",
                  borderRadius: "12px",
                  cursor: "pointer",
                  boxShadow: "0 2px 8px rgba(0,0,0,0.1)",
                  transition: "opacity 0.2s, transform 0.2s",
                  "&:hover": { opacity: 0.9, transform: "scale(0.99)" },
                }}
              />
              <Box
                sx={{
                  position: "absolute",
                  bottom: 8,
                  right: 8,
                  bgcolor: "rgba(0,0,0,0.6)",
                  color: "#fff",
                  px: 1,
                  py: 0.5,
                  borderRadius: "6px",
                  display: "flex",
                  alignItems: "center",
                  gap: 0.5,
                  pointerEvents: "none",
                  backdropFilter: "blur(4px)",
                }}
              >
                <ImageOutlined sx={{ fontSize: 14 }} />
                <Typography sx={{ fontSize: 11, fontWeight: 600 }}>ดูรูปเต็ม</Typography>
              </Box>
            </Box>
          )}
        </Box>
      </Box>
    );
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSetting={false}
      showBottomNav={false}
      title={siteDayMode ? "สรุปตามไซต์และวัน" : "รายละเอียดตรวจจุด"}
      containerSx={{ backgroundColor: isDark ? "#0f172a" : "#f8fafc" }}
      contentSx={{ pt: 0, px: 0, pb: 4, overflowY: "auto", minHeight: "100%" }}
    >
      <Box sx={{ px: 2, pt: 2, pb: 4 }}>
        {loading ? (
          <Box sx={{ textAlign: "center", py: 8 }}>
            <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={4} />
            <Typography sx={{ mt: 2, color: secondaryColor, fontSize: 14, fontWeight: 500 }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : siteDayMode && siteSummary ? (
          <>
            <Box
              sx={{
                p: 3,
                mb: 3,
                borderRadius: "20px",
                bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#ffffff",
                boxShadow: isDark ? "0 8px 32px rgba(0,0,0,0.2)" : "0 8px 32px rgba(0,0,0,0.04)",
                border: "1px solid",
                borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
                position: "relative",
                overflow: "hidden",
              }}
            >
              <Box
                sx={{
                  position: "absolute",
                  top: -30,
                  right: -30,
                  width: 120,
                  height: 120,
                  borderRadius: "50%",
                  bgcolor: "rgba(44, 165, 141, 0.05)",
                  zIndex: 0,
                }}
              />

              <Stack direction="row" spacing={2} alignItems="flex-start" sx={{ position: "relative", zIndex: 1 }}>
                <Box
                  sx={{
                    width: 56,
                    height: 56,
                    borderRadius: "16px",
                    bgcolor: accentBg,
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    flexShrink: 0,
                  }}
                >
                  <FactCheck
                    sx={{ color: accentColor, fontSize: 28 }}
                  />
                </Box>
                <Box sx={{ flex: 1 }}>
                  <Typography sx={{ fontSize: 18, fontWeight: 800, color: labelColor, lineHeight: 1.3 }}>
                    {siteSummary.site_name ?? "ไซต์"}
                  </Typography>
                  <Typography sx={{ fontSize: 14, color: secondaryColor, mt: 0.5, fontWeight: 500 }}>
                    {siteSummary.date_display}
                  </Typography>

                  {siteSummary.client_name && siteSummary.client_name !== "-" && (
                    <Typography
                      sx={{ fontSize: 13, color: secondaryColor, mt: 1, display: "flex", alignItems: "center", gap: 0.5 }}
                    >
                      <Person sx={{ fontSize: 14 }} /> ลูกค้า: {siteSummary.client_name}
                    </Typography>
                  )}

                  <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mt: 2 }}>
                    <Chip
                      icon={<Place sx={{ fontSize: 14 }} />}
                      label={`ตรวจแล้ว ${siteSummary.distinct_points_checked ?? 0}/${siteSummary.total_points_on_site ?? 0}`}
                      size="small"
                      sx={{
                        bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9",
                        color: labelColor,
                        fontWeight: 600,
                        border: "none",
                        "& .MuiChip-icon": { color: secondaryColor },
                      }}
                    />
                    {(siteSummary.max_round_count ?? 0) > 0 && (
                      <Chip
                        label={`สูงสุด ${siteSummary.max_round_count} รอบ`}
                        size="small"
                        sx={{
                          bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9",
                          color: labelColor,
                          fontWeight: 600,
                          border: "none",
                        }}
                      />
                    )}
                  </Box>

                  {((siteSummary.guard_names?.length ?? 0) > 0 || (siteSummary.time_range_display && siteSummary.time_range_display !== "-")) && (
                    <Box sx={{ mt: 2, p: 1.5, borderRadius: "12px", bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#f8fafc" }}>
                      {(siteSummary.guard_names?.length ?? 0) > 0 && (
                        <Typography sx={{ fontSize: 13, color: labelColor, fontWeight: 600, mb: 0.5 }}>
                          ผู้บันทึก: <span style={{ color: secondaryColor, fontWeight: 500 }}>{(siteSummary.guard_names ?? []).join(", ")}</span>
                        </Typography>
                      )}
                      {siteSummary.time_range_display && siteSummary.time_range_display !== "-" && (
                        <Typography sx={{ fontSize: 13, color: labelColor, fontWeight: 600 }}>
                          ช่วงเวลา:{" "}
                          <span style={{ color: secondaryColor, fontWeight: 500 }}>
                            {siteSummary.time_range_display} {typeof siteSummary.total_records === "number" ? `(${siteSummary.total_records} รายการ)` : ""}
                          </span>
                        </Typography>
                      )}
                    </Box>
                  )}
                </Box>
              </Stack>
            </Box>

            <Typography
              sx={{
                fontSize: 16,
                fontWeight: 800,
                color: labelColor,
                mb: 2,
                display: "flex",
                alignItems: "center",
                gap: 1,
              }}
            >
              <TimelineIcon sx={{ fontSize: 22, color: "#2ca58d" }} />
              ไทม์ไลน์ ({timelineMeta?.total ?? timelineItems.length})
            </Typography>

            {timelineItems.length === 0 ? (
              <Box sx={{ textAlign: "center", py: 6, bgcolor: isDark ? "rgba(255,255,255,0.02)" : "#ffffff", borderRadius: "16px", border: "1px dashed", borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)" }}>
                <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ยังไม่มีรายการในวันนี้</Typography>
              </Box>
            ) : (
              <Box sx={{ pl: 0.5 }}>
                {timelineItems.map((row, i) => renderSiteDayTimelineRow(row, i))}
                {timelineMeta && timelineMeta.current < timelineMeta.last && (
                  <Box sx={{ mt: 3, textAlign: "center" }}>
                    <Button
                      variant="outlined"
                      onClick={loadMoreTimeline}
                      disabled={loadingMore}
                      endIcon={loadingMore ? <CircularProgress size={18} color="inherit" /> : <ExpandMore />}
                      sx={{
                        borderRadius: "20px",
                        px: 4,
                        py: 1,
                        borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)",
                        color: labelColor,
                        textTransform: "none",
                        fontWeight: 600,
                        "&:hover": {
                          borderColor: "#2ca58d",
                          bgcolor: isDark ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.05)",
                          color: "#2ca58d",
                        },
                      }}
                    >
                      {loadingMore ? "กำลังโหลด..." : "โหลดเพิ่มเติม"}
                    </Button>
                  </Box>
                )}
              </Box>
            )}
          </>
        ) : legacyMode && group ? (
          <>
            <Box
              sx={{
                p: 3,
                mb: 4,
                borderRadius: "20px",
                bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#ffffff",
                boxShadow: isDark ? "0 8px 32px rgba(0,0,0,0.2)" : "0 8px 32px rgba(0,0,0,0.04)",
                border: "1px solid",
                borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
                position: "relative",
                overflow: "hidden",
              }}
            >
              <Box
                sx={{
                  position: "absolute",
                  top: -30,
                  right: -30,
                  width: 120,
                  height: 120,
                  borderRadius: "50%",
                  bgcolor: "rgba(44, 165, 141, 0.05)",
                  zIndex: 0,
                }}
              />

              <Stack direction="row" spacing={2} alignItems="flex-start" sx={{ position: "relative", zIndex: 1 }}>
                <Box
                  sx={{
                    width: 56,
                    height: 56,
                    borderRadius: "16px",
                    bgcolor: accentBg,
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    flexShrink: 0,
                  }}
                >
                  <Person sx={{ color: accentColor, fontSize: 28 }} />
                </Box>
                <Box sx={{ flex: 1 }}>
                  <Typography sx={{ fontSize: 18, fontWeight: 800, color: labelColor, lineHeight: 1.3 }}>{group.guard_name}</Typography>
                  <Typography sx={{ fontSize: 14, color: secondaryColor, mt: 0.5, fontWeight: 500 }}>{group.site_name}</Typography>
                  <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 0.5 }}>{group.date_display}</Typography>

                  {group.shift_text && group.shift_text !== "-" && (
                    <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 0.25 }}>ผลัด: {group.shift_text}</Typography>
                  )}

                  <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mt: 2 }}>
                    <Chip
                      icon={<Place sx={{ fontSize: 14 }} />}
                      label={`${group.checked_count}/${group.total_points} จุด`}
                      size="small"
                      sx={{ bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9", color: labelColor, fontWeight: 600, border: "none" }}
                    />
                    {(group.round_count ?? 0) > 1 && (
                      <Chip
                        label={`${group.round_count} รอบ`}
                        size="small"
                        sx={{ bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9", color: labelColor, fontWeight: 600, border: "none" }}
                      />
                    )}
                  </Box>
                </Box>
              </Stack>
            </Box>

            {(() => {
              const roundCount = Math.max(1, group.round_count ?? 0);
              return Array.from({ length: roundCount }, (_, roundIdx) => {
                const roundNum = roundIdx + 1;
                return (
                  <Box key={`round-${roundIdx}`} sx={{ mb: 4 }}>
                    <Stack direction="row" alignItems="center" spacing={1.5} sx={{ mb: 2.5 }}>
                      <Box
                        sx={{
                          width: 32,
                          height: 32,
                          borderRadius: "10px",
                          bgcolor: "#2ca58d",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          color: "#fff",
                          fontWeight: "bold",
                          fontSize: 14,
                          boxShadow: "0 2px 8px rgba(44,165,141,0.3)"
                        }}
                      >
                        {roundNum}
                      </Box>
                      <Typography sx={{ fontSize: 18, fontWeight: 800, color: labelColor }}>
                        รอบที่ {roundNum}
                      </Typography>
                    </Stack>

                    <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
                      {group.points.map((point) => {
                        const roundData = point.rounds?.[roundIdx];
                        const checked = !!roundData;
                        const sc = point.spot_check;
                        const lat = roundData?.latitude ?? sc?.latitude ?? null;
                        const lng = roundData?.longitude ?? sc?.longitude ?? null;
                        const hasCoords = lat != null && lng != null;
                        return (
                          <Box
                            key={`${group.key}-${point.sub_site_index}-${roundIdx}`}
                            sx={{
                              p: 2,
                              borderRadius: "16px",
                              bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#ffffff",
                              boxShadow: isDark ? "0 4px 20px rgba(0,0,0,0.2)" : "0 4px 20px rgba(0,0,0,0.03)",
                              border: "1px solid",
                              borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
                              display: "flex",
                              gap: 2,
                              alignItems: "flex-start",
                              position: "relative",
                              overflow: "hidden",
                              transition: "transform 0.2s ease",
                              "&:active": {
                                transform: checked ? "scale(0.98)" : "none",
                              },
                            }}
                          >
                            {checked && (
                              <Box sx={{ position: "absolute", left: 0, top: 0, bottom: 0, width: 4, bgcolor: accentColor }} />
                            )}

                            <Box sx={{ mt: 0.25, zIndex: 1 }}>
                              {checked ? (
                                <CheckCircle sx={{ fontSize: 24, color: accentColor }} />
                              ) : (
                                <RadioButtonUnchecked sx={{ fontSize: 24, color: isDark ? "rgba(255,255,255,0.2)" : "rgba(0,0,0,0.1)" }} />
                              )}
                            </Box>

                            <Box sx={{ flex: 1, minWidth: 0, zIndex: 1 }}>
                              <Typography sx={{ fontSize: 15, fontWeight: 700, color: checked ? labelColor : secondaryColor }}>
                                {point.sub_site_name}
                              </Typography>

                              {checked && roundData ? (
                                <Box sx={{ mt: 1 }}>
                                  <Chip
                                    icon={<AccessTime sx={{ fontSize: 14 }} />}
                                    label={roundData.checked_at_display}
                                    size="small"
                                    sx={{ bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9", color: secondaryColor, fontSize: 12, fontWeight: 600, border: "none", mb: 1 }}
                                  />

                                  {roundData.notes != null && roundData.notes !== "" && (
                                    <Box sx={{ p: 1.5, borderRadius: "10px", bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#f8fafc", mb: 1.5, border: "1px solid", borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.02)" }}>
                                      <Typography sx={{ fontSize: 13, color: secondaryColor, display: "flex", gap: 1, lineHeight: 1.5 }}>
                                        <InfoOutlined sx={{ fontSize: 18, color: secondaryColor, mt: 0.1, flexShrink: 0 }} />
                                        <span>{roundData.notes}</span>
                                      </Typography>
                                    </Box>
                                  )}

                                  {roundData.photo_url && (
                                    <Box sx={{ position: "relative", display: "inline-block" }}>
                                      <Box
                                        component="img"
                                        src={resolveMediaUrl(roundData.photo_url)}
                                        alt="รูปแนบ"
                                        onClick={() => window.open(resolveMediaUrl(roundData.photo_url!), "_blank")}
                                        sx={{
                                          width: "100%",
                                          maxWidth: 240,
                                          height: 140,
                                          borderRadius: "12px",
                                          objectFit: "cover",
                                          cursor: "pointer",
                                          boxShadow: "0 2px 8px rgba(0,0,0,0.1)",
                                          transition: "opacity 0.2s",
                                          "&:hover": { opacity: 0.9 },
                                        }}
                                      />
                                      <Box
                                        sx={{
                                          position: "absolute",
                                          bottom: 8,
                                          right: 8,
                                          bgcolor: "rgba(0,0,0,0.6)",
                                          color: "#fff",
                                          px: 1,
                                          py: 0.5,
                                          borderRadius: "6px",
                                          display: "flex",
                                          alignItems: "center",
                                          gap: 0.5,
                                          pointerEvents: "none",
                                          backdropFilter: "blur(4px)",
                                        }}
                                      >
                                        <ImageOutlined sx={{ fontSize: 12 }} />
                                      </Box>
                                    </Box>
                                  )}
                                </Box>
                              ) : (
                                <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 0.5, fontStyle: "italic", fontWeight: 500 }}>
                                  ยังไม่มีการบันทึก
                                </Typography>
                              )}
                            </Box>

                            {checked && hasCoords && (
                              <IconButton
                                size="small"
                                onClick={() => handleOpenMap(lat, lng)}
                                sx={{
                                  bgcolor: isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.1)",
                                  color: "#2ca58d",
                                  flexShrink: 0,
                                  "&:hover": { bgcolor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.15)" },
                                  zIndex: 1
                                }}
                              >
                                <MyLocation sx={{ fontSize: 20 }} />
                              </IconButton>
                            )}
                          </Box>
                        );
                      })}
                    </Box>
                  </Box>
                );
              });
            })()}
          </>
        ) : (
          <Box sx={{ textAlign: "center", py: 10, px: 2 }}>
             <Box sx={{ width: 80, height: 80, borderRadius: "50%", bgcolor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.03)", display: "flex", alignItems: "center", justifyContent: "center", mx: "auto", mb: 3 }}>
                <FactCheck sx={{ fontSize: 40, color: secondaryColor, opacity: 0.5 }} />
             </Box>
            <Typography sx={{ color: labelColor, fontSize: 18, fontWeight: 700, mb: 1 }}>ไม่พบข้อมูล</Typography>
            <Typography variant="body2" sx={{ color: secondaryColor, mb: 4 }}>
              ไม่พบข้อมูลการตรวจจุดในระบบ หรือลิงก์อาจไม่ถูกต้อง
            </Typography>
            <Button
              variant="contained"
              onClick={() => navigate(-1)}
              startIcon={<ArrowBackIosNew sx={{ fontSize: 14 }} />}
              sx={{
                bgcolor: "#2ca58d",
                color: "#fff",
                borderRadius: "20px",
                px: 3,
                fontWeight: 600,
                boxShadow: "0 4px 12px rgba(44,165,141,0.3)",
                "&:hover": { bgcolor: "#248f7a" }
              }}
            >
              กลับไปหน้ารายการ
            </Button>
          </Box>
        )}
      </Box>
    </AppLayout>
  );
};

export default SpotCheckDetail;
