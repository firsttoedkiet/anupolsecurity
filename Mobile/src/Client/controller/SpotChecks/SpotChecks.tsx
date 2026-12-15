import {
  Box,
  Button,
  Card,
  CardActionArea,
  CircularProgress,
  Stack,
  TextField,
  Typography,
  useTheme,
  Avatar,
} from "@mui/material";
import {
  ChevronRight,
  FactCheck,
  People,
  Place,
  Search,
  Schedule,
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_SPOT_CHECK_DETAIL_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

function defaultFrom(): string {
  const d = new Date();
  d.setDate(d.getDate() - 14);
  return d.toISOString().slice(0, 10);
}

function todayYmd(): string {
  return new Date().toISOString().slice(0, 10);
}

/** สรุปตามไซต์ + วันที่ปฏิทิน (รวมทุกยามที่บันทึกในไซต์นั้นวันนั้น) */
interface SiteDaySummary {
  client_location_id: number;
  date?: string;
  date_display?: string;
  site_name?: string;
  client_name?: string;
  total_points_on_site?: number;
  distinct_points_checked?: number;
  total_records?: number;
  max_round_count?: number;
  guard_names?: string[];
  guard_count?: number;
  has_abnormal?: boolean;
  time_range_display?: string;
}

const ClientSpotChecks = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, inputBg } =
    useEmployeePortalTheme();

  const [from, setFrom] = useState(defaultFrom());
  const [to, setTo] = useState(todayYmd());
  const [loading, setLoading] = useState(false);
  const [summaries, setSummaries] = useState<SiteDaySummary[]>([]);

  const load = async () => {
    const f = from.trim();
    const t = to.trim();
    if (f > t) {
      AddAlert("วันที่เริ่มต้องไม่เกินวันที่สิ้นสุด", "error");
      return;
    }
    setLoading(true);
    try {
      const qs = new URLSearchParams();
      if (f) qs.set("date_from", f);
      if (t) qs.set("date_to", t);
      const res = await Get(`client-portal/spot-checks?${qs.toString()}`);
      const payload = res?.data?.data as { summaries?: SiteDaySummary[] } | undefined;
      const list = payload?.summaries;
      if (res?.data?.status === "success" && Array.isArray(list)) {
        setSummaries(list);
      } else {
        setSummaries([]);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setSummaries([]);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const premiumCardSx = {
    position: "relative",
    borderRadius: "16px",
    border: "1px solid",
    borderColor: "rgba(139, 92, 246, 0.2)",
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
    transition: "all 0.2s ease",
    "&:hover": {
      borderColor: "rgba(139, 92, 246, 0.4)",
      boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
    },
  };

  const textFieldSx = {
    "& .MuiOutlinedInput-root": {
      bgcolor: inputBg,
      borderRadius: "10px",
      "& fieldset": { borderColor: "rgba(139, 92, 246, 0.2)" },
      "&:hover fieldset": { borderColor: "rgba(139, 92, 246, 0.4)" },
      "&.Mui-focused fieldset": { borderColor: "#8b5cf6" },
    },
    "& .MuiInputLabel-root": { color: secondaryColor },
    "& .MuiInputLabel-root.Mui-focused": { color: "#8b5cf6" },
  };

  const openDetail = (s: SiteDaySummary) => {
    if (!s.date) return;
    const qs = new URLSearchParams({
      client_location_id: String(s.client_location_id),
      date: s.date,
    });
    navigate(`${CLIENT_SPOT_CHECK_DETAIL_PATH}?${qs.toString()}`);
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_HOME_PATH)}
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
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(139, 92, 246, 0.15)",
              color: "#8b5cf6",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(139, 92, 246, 0.15)",
            }}
          >
            <FactCheck sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              รายงานการตรวจจุด
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              สรุปตามไซต์และวัน (Spot Check)
            </Typography>
          </Box>
        </Box>

        <Box
          sx={{
            mb: 3,
            p: 2,
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(255,255,255,0.02)" : "rgba(255,255,255,0.6)",
            backdropFilter: "blur(10px)",
            border: "1px solid",
            borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)",
          }}
        >
          <Stack spacing={1.5}>
            <Stack direction="row" spacing={1.5} alignItems="center">
              <TextField
                label="จากวันที่"
                type="date"
                size="small"
                value={from}
                onChange={(e) => setFrom(e.target.value)}
                InputLabelProps={{ shrink: true }}
                fullWidth
                sx={textFieldSx}
              />
              <TextField
                label="ถึงวันที่"
                type="date"
                size="small"
                value={to}
                onChange={(e) => setTo(e.target.value)}
                InputLabelProps={{ shrink: true }}
                fullWidth
                sx={textFieldSx}
              />
            </Stack>
            <Button
              variant="contained"
              onClick={load}
              disabled={loading}
              startIcon={loading ? <CircularProgress size={16} color="inherit" /> : <Search />}
              sx={{
                bgcolor: "#8b5cf6",
                color: "#fff",
                borderRadius: "10px",
                textTransform: "none",
                fontWeight: 700,
                py: 1,
                boxShadow: "0 4px 12px rgba(139, 92, 246, 0.3)",
                "&:hover": { bgcolor: "#7c3aed" },
              }}
            >
              ค้นหารายงาน
            </Button>
          </Stack>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: "#8b5cf6" }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>
              กำลังโหลดข้อมูลรายงาน...
            </Typography>
          </Box>
        ) : summaries.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              borderRadius: "16px",
              border: "2px dashed rgba(139, 92, 246,0.2)",
              bgcolor: isDark ? "rgba(139, 92, 246,0.05)" : "rgba(139, 92, 246,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีรายงานในช่วงที่เลือก</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {summaries.map((s) => {
              const checkedPts = s.distinct_points_checked ?? 0;
              const totalPts = s.total_points_on_site ?? 0;
              const progress = totalPts > 0 ? (checkedPts / totalPts) * 100 : 0;
              const guardsLabel =
                (s.guard_names && s.guard_names.length > 0 ? s.guard_names.join(", ") : null) ?? "—";

              return (
                <Card
                  key={`${s.client_location_id}-${s.date}`}
                  elevation={0}
                  sx={premiumCardSx}
                >
                  <CardActionArea onClick={() => openDetail(s)} sx={{ p: 2 }}>
                    <Stack direction="row" spacing={2} alignItems="center" justifyContent="space-between">
                      <Stack direction="row" spacing={2} alignItems="flex-start" sx={{ flex: 1, minWidth: 0 }}>
                        <Avatar
                          sx={{
                            width: 52,
                            height: 52,
                            bgcolor: "rgba(139, 92, 246, 0.1)",
                            color: "#8b5cf6",
                            borderRadius: "14px",
                            flexShrink: 0,
                          }}
                        >
                          <FactCheck sx={{ fontSize: 28 }} />
                        </Avatar>

                        <Box sx={{ minWidth: 0, flex: 1 }}>
                          <Stack direction="row" justifyContent="space-between" alignItems="center" mb={0.5}>
                            <Typography variant="subtitle2" fontWeight={800} sx={{ color: labelColor }} noWrap>
                              {s.site_name ?? "ไซต์"}
                            </Typography>
                            <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                              {s.date_display ?? s.date}
                            </Typography>
                          </Stack>

                          <Stack spacing={0.5}>
                            {s.client_name && s.client_name !== "-" && (
                              <Typography variant="caption" sx={{ color: secondaryColor, display: "block" }}>
                                ลูกค้า: {s.client_name}
                              </Typography>
                            )}
                            <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1 }}>
                              <People sx={{ fontSize: 16, color: "text.secondary", mt: 0.25 }} />
                              <Typography variant="body2" sx={{ color: labelColor, fontWeight: 600, lineHeight: 1.35 }}>
                                {guardsLabel}
                              </Typography>
                            </Box>

                            {s.time_range_display && s.time_range_display !== "-" && (
                              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                                <Schedule sx={{ fontSize: 16, color: "text.secondary" }} />
                                <Typography variant="caption" sx={{ color: secondaryColor }}>
                                  {s.time_range_display}
                                  {typeof s.total_records === "number" ? ` · ${s.total_records} รายการ` : ""}
                                </Typography>
                              </Box>
                            )}
                            {(s.max_round_count ?? 0) > 0 && (
                              <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                                สูงสุด {s.max_round_count} รอบ (ต่อจุด / แยกตามกะ)
                              </Typography>
                            )}
                          </Stack>

                          <Box sx={{ mt: 1.5, display: "flex", alignItems: "center", gap: 0.5 }}>
                            <Place sx={{ fontSize: 14, color: secondaryColor }} />
                            <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                              จุดที่ตรวจแล้ว{" "}
                            </Typography>
                            <Typography
                              variant="caption"
                              sx={{ color: progress >= 100 ? "#10b981" : "#8b5cf6", fontWeight: 800 }}
                            >
                              {checkedPts}/{totalPts} จุด
                            </Typography>
                          </Box>
                        </Box>
                      </Stack>
                      <ChevronRight sx={{ color: "#8b5cf6", flexShrink: 0 }} />
                    </Stack>
                  </CardActionArea>
                </Card>
              );
            })}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientSpotChecks;
