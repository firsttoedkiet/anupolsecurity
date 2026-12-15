import {
  Avatar,
  Box,
  Button,
  Card,
  CircularProgress,
  Divider,
  Stack,
  Typography,
  Chip,
  useTheme,
} from "@mui/material";
import {
  FactCheck,
  Timeline as TimelineIcon,
  AccessTime,
  LocationOn,
  CalendarMonth,
  Person,
  Place,
  ExpandMore,
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_SPOT_CHECKS_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface CheckRow {
  id?: number;
  status?: string;
  notes?: string | null;
  checked_at?: string | null;
  photo_url?: string | null;
  guard_name?: string;
  sub_site_name?: string;
  round_number?: number | null;
}

interface SiteDaySummaryBlock {
  site_name?: string;
  client_name?: string;
  date_display?: string;
  total_points_on_site?: number;
  distinct_points_checked?: number;
  total_records?: number;
  max_round_count?: number;
  guard_names?: string[];
  has_abnormal?: boolean;
  time_range_display?: string;
}

interface TimelinePayload {
  items: CheckRow[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
}

interface SiteDayDetailResponse {
  summary?: SiteDaySummaryBlock;
  timeline?: TimelinePayload;
}

function formatCheckedAt(iso: string | null | undefined): string {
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

const ClientSpotCheckDetail = () => {
  const [searchParams] = useSearchParams();
  const locId = searchParams.get("client_location_id");
  const dateParam = searchParams.get("date");
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [summary, setSummary] = useState<SiteDaySummaryBlock | null>(null);
  const [timelineItems, setTimelineItems] = useState<CheckRow[]>([]);
  const [timelineMeta, setTimelineMeta] = useState<{ current: number; last: number; total: number } | null>(
    null,
  );

  useEffect(() => {
    let cancelled = false;
    if (!locId || !dateParam) {
      setLoading(false);
      AddAlert("พารามิเตอร์ไม่ครบ", "error");
      navigate(-1);
      return;
    }
    (async () => {
      setLoading(true);
      setTimelineItems([]);
      setTimelineMeta(null);
      try {
        const qs = new URLSearchParams({
          client_location_id: locId,
          date: dateParam,
          page: "1",
        });
        const res = await Get(`client-portal/spot-checks/site-day-detail?${qs.toString()}`);
        const payload = res?.data?.data as SiteDayDetailResponse | undefined;
        if (cancelled) return;
        if (res?.data?.status === "success" && payload?.summary && payload.timeline) {
          setSummary(payload.summary);
          const tl = payload.timeline;
          setTimelineItems(tl.items);
          setTimelineMeta({
            current: tl.current_page,
            last: tl.last_page,
            total: tl.total,
          });
        } else {
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
          navigate(-1);
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          navigate(-1);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [locId, dateParam, AddAlert, ErrorResponse, Get, navigate]);

  const loadMore = async () => {
    if (!locId || !dateParam || !timelineMeta || timelineMeta.current >= timelineMeta.last || loadingMore) return;
    setLoadingMore(true);
    try {
      const qs = new URLSearchParams({
        client_location_id: locId,
        date: dateParam,
        page: String(timelineMeta.current + 1),
      });
      const res = await Get(`client-portal/spot-checks/site-day-detail?${qs.toString()}`);
      const payload = res?.data?.data as SiteDayDetailResponse | undefined;
      if (res?.data?.status === "success" && payload?.summary && payload.timeline) {
        const tl = payload.timeline;
        setTimelineItems((prev) => [...prev, ...tl.items]);
        setTimelineMeta({
          current: tl.current_page,
          last: tl.last_page,
          total: tl.total,
        });
      } else {
        AddAlert(res?.data?.message || "โหลดเพิ่มไม่สำเร็จ", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
    } finally {
      setLoadingMore(false);
    }
  };

  const premiumCardSx = {
    borderRadius: "16px",
    border: "1px solid",
    borderColor: "rgba(139, 92, 246, 0.2)",
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    boxShadow: isDark ? "none" : "0 8px 32px rgba(10,35,66,0.06)",
    overflow: "hidden",
  };

  const timelineRowSx = {
    p: 1.5,
    borderRadius: "10px",
    bgcolor: isDark ? "rgba(139, 92, 246, 0.08)" : "rgba(139, 92, 246, 0.06)",
    border: "1px solid",
    borderColor: "rgba(139, 92, 246, 0.2)",
    mb: 1.5,
  };

  const renderTimelineRow = (c: CheckRow, idx: number) => {
    return (
      <Box key={`${c.id ?? idx}-${c.checked_at ?? idx}`} sx={timelineRowSx}>
        <Stack direction="row" alignItems="center" justifyContent="space-between" flexWrap="wrap" gap={1} sx={{ mb: 0.75 }}>
          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700 }}>
            <Place sx={{ fontSize: 12, verticalAlign: "middle", mr: 0.5 }} />
            {c.sub_site_name ?? "จุดตรวจ"}
          </Typography>
          {typeof c.round_number === "number" && c.round_number > 0 && (
            <Chip
              label={`รอบที่ ${c.round_number}`}
              size="small"
              sx={{
                height: 22,
                fontSize: "0.65rem",
                fontWeight: 800,
                bgcolor: "rgba(139, 92, 246, 0.12)",
                color: "#7c3aed",
              }}
            />
          )}
        </Stack>
        <Stack direction="row" spacing={0.75} alignItems="center" mb={1} flexWrap="wrap">
          <AccessTime sx={{ color: secondaryColor, fontSize: 16 }} />
          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
            {formatCheckedAt(c.checked_at)}
          </Typography>
        </Stack>
        <Stack direction="row" spacing={0.5} alignItems="center" sx={{ mb: c.notes || c.photo_url ? 1 : 0 }}>
          <Person sx={{ fontSize: 14, color: "#8b5cf6" }} />
          <Typography variant="body2" sx={{ color: labelColor, fontWeight: 600 }}>
            {c.guard_name ?? "—"}
          </Typography>
        </Stack>

        {c.notes && (
          <Typography
            variant="body2"
            sx={{
              color: labelColor,
              mb: 1,
              p: 1,
              bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.6)",
              borderRadius: 1,
            }}
          >
            &quot;{c.notes}&quot;
          </Typography>
        )}

        {c.photo_url && (
          <Box
            component="img"
            src={resolveMediaUrl(c.photo_url)}
            alt="Spot check proof"
            sx={{
              width: "100%",
              maxHeight: "300px",
              objectFit: "cover",
              borderRadius: "8px",
              border: "1px solid",
              borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)",
              mt: 0.5,
            }}
          />
        )}
      </Box>
    );
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_SPOT_CHECKS_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{
        pt: 0,
        pb: 10,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        px: 0,
      }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        <Box sx={{ py: 3 }}>
          <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
            สรุปตามไซต์และวัน
          </Typography>
          <Typography variant="caption" sx={{ color: secondaryColor }}>
            ไทม์ไลน์การบันทึกทุกยาม
          </Typography>
        </Box>

        {loading || !summary ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: "#8b5cf6" }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>
              กำลังโหลดข้อมูล...
            </Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            <Card elevation={0} sx={premiumCardSx}>
              <Box
                sx={{
                  background: isDark
                    ? `linear-gradient(135deg, rgba(139, 92, 246, 0.2) 0%, rgba(10,35,66,0.8) 100%)`
                    : `linear-gradient(135deg, rgba(139, 92, 246, 0.15) 0%, rgba(255,255,255,1) 100%)`,
                  px: 2.5,
                  py: 3,
                  position: "relative",
                }}
              >
                <Box sx={{ display: "flex", gap: 2, alignItems: "center", mb: 2 }}>
                  <Avatar
                    sx={{
                      width: 56,
                      height: 56,
                      bgcolor: "rgba(139, 92, 246, 0.15)",
                      color: "#8b5cf6",
                      boxShadow: isDark ? "none" : "0 4px 10px rgba(139, 92, 246, 0.1)",
                    }}
                  >
                    <FactCheck sx={{ fontSize: 32 }} />
                  </Avatar>
                  <Box>
                    <Typography variant="h6" fontWeight={800} sx={{ color: labelColor, lineHeight: 1.2 }}>
                      {summary.site_name ?? "-"}
                    </Typography>
                    <Stack direction="row" spacing={1} alignItems="center" mt={0.5}>
                      <CalendarMonth sx={{ fontSize: 14, color: secondaryColor }} />
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        {summary.date_display ?? ""}
                      </Typography>
                    </Stack>
                  </Box>
                </Box>

                {summary.client_name && summary.client_name !== "-" && (
                  <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mb: 1 }}>
                    ลูกค้า: {summary.client_name}
                  </Typography>
                )}

                <Stack spacing={1.5} sx={{ mt: 1 }}>
                  <Box
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "space-between",
                      bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.6)",
                      p: 1.5,
                      borderRadius: "10px",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                      <LocationOn sx={{ color: "#8b5cf6", fontSize: 20 }} />
                      <Typography variant="body2" fontWeight={700} sx={{ color: labelColor }}>
                        จุดที่มีการตรวจ / จุดทั้งหมด
                      </Typography>
                    </Box>
                    <Typography variant="subtitle2" fontWeight={800} sx={{ color: "#8b5cf6" }}>
                      {summary.distinct_points_checked ?? 0} / {summary.total_points_on_site ?? 0}
                    </Typography>
                  </Box>

                  {(summary.max_round_count ?? 0) > 0 && (
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.6)",
                        p: 1.5,
                        borderRadius: "10px",
                      }}
                    >
                      <Typography variant="body2" fontWeight={700} sx={{ color: labelColor }}>
                        รอบสูงสุด (ต่อจุด / แยกตามกะ)
                      </Typography>
                      <Typography variant="subtitle2" fontWeight={800} sx={{ color: "#8b5cf6" }}>
                        {summary.max_round_count} รอบ
                      </Typography>
                    </Box>
                  )}

                  {(summary.guard_names?.length ?? 0) > 0 && (
                    <Box
                      sx={{
                        bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.6)",
                        p: 1.5,
                        borderRadius: "10px",
                      }}
                    >
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700 }}>
                        ยามที่บันทึก
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.5 }}>
                        {(summary.guard_names ?? []).join(", ")}
                      </Typography>
                    </Box>
                  )}

                  {summary.time_range_display && summary.time_range_display !== "-" && (
                    <Typography variant="caption" sx={{ color: secondaryColor }}>
                      ช่วงเวลากิจกรรม: {summary.time_range_display}
                      {typeof summary.total_records === "number" ? ` · ${summary.total_records} รายการ` : ""}
                    </Typography>
                  )}
                </Stack>
              </Box>
            </Card>

            <Typography
              variant="subtitle2"
              fontWeight={800}
              sx={{
                color: labelColor,
                px: 0.5,
                mt: 1,
                display: "flex",
                alignItems: "center",
                gap: 1,
              }}
            >
              <TimelineIcon sx={{ fontSize: 18, color: "#8b5cf6" }} />
              ไทม์ไลน์ ({timelineMeta?.total ?? timelineItems.length})
            </Typography>

            <Card elevation={0} sx={{ ...premiumCardSx, p: 2 }}>
              {timelineItems.length === 0 ? (
                <Typography variant="body2" sx={{ color: secondaryColor, textAlign: "center", py: 2 }}>
                  ยังไม่มีรายการบันทึกในวันนี้
                </Typography>
              ) : (
                <>
                  {timelineItems.map((row, i) => renderTimelineRow(row, i))}
                  {timelineMeta && timelineMeta.current < timelineMeta.last && (
                    <>
                      <Divider sx={{ my: 1 }} />
                      <Button
                        fullWidth
                        variant="outlined"
                        onClick={loadMore}
                        disabled={loadingMore}
                        endIcon={loadingMore ? <CircularProgress size={18} /> : <ExpandMore />}
                        sx={{
                          borderColor: "rgba(139, 92, 246, 0.4)",
                          color: "#8b5cf6",
                          textTransform: "none",
                          fontWeight: 700,
                        }}
                      >
                        {loadingMore ? "กำลังโหลด..." : "โหลดเพิ่ม"}
                      </Button>
                    </>
                  )}
                </>
              )}
            </Card>
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientSpotCheckDetail;
