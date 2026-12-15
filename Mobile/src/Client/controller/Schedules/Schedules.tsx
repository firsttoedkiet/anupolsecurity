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
  Chip
} from "@mui/material";
import { ChevronRight, CalendarMonth, Person, LocationOn, Search } from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_SCHEDULES_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

interface ScheduleItem {
  id: number;
  start_date: string;
  end_date: string;
  notes?: string | null;
  guard?: { id: number; name?: string } | null;
  location?: { id: number; site_name?: string; location?: string } | null;
  duty_time?: { id: number; title?: string } | null;
}

function todayYmd(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${y}-${m}-${day}`;
}

function addDaysYmd(days: number): string {
  const d = new Date();
  d.setDate(d.getDate() + days);
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${y}-${m}-${day}`;
}

const ClientSchedules = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const {
    labelColor,
    secondaryColor,
    pageBg,
    accentTeal,
    inputBg,
  } = useEmployeePortalTheme();
  
  const [from, setFrom] = useState(todayYmd());
  const [to, setTo] = useState(addDaysYmd(30));
  const [loading, setLoading] = useState(false);
  const [items, setItems] = useState<ScheduleItem[]>([]);

  const load = async () => {
    const f = from.trim();
    const t = to.trim();
    if (f > t) {
      AddAlert("วันที่เริ่มต้องไม่เกินวันที่สิ้นสุด", "error");
      return;
    }
    setLoading(true);
    try {
      const res = await Get(
        `client-portal/schedules?from=${encodeURIComponent(f)}&to=${encodeURIComponent(t)}`
      );
      if (res?.data?.status === "success" && res?.data?.data?.items) {
        setItems(res.data.data.items as ScheduleItem[]);
      } else {
        setItems([]);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setItems([]);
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
    borderColor: "rgba(44,165,141,0.2)",
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
    transition: "all 0.2s ease",
    "&:hover": {
      borderColor: "rgba(44,165,141,0.4)",
      boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
    }
  };

  const textFieldSx = {
    "& .MuiOutlinedInput-root": {
      bgcolor: inputBg,
      borderRadius: "10px",
      "& fieldset": { borderColor: "rgba(44,165,141,0.2)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.4)" },
      "&.Mui-focused fieldset": { borderColor: accentTeal },
    },
    "& .MuiInputLabel-root": { color: secondaryColor },
    "& .MuiInputLabel-root.Mui-focused": { color: accentTeal },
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
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        
        {/* Header Section */}
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(59, 130, 246, 0.15)", // Blue theme for Calendar
              color: "#3b82f6",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(59, 130, 246, 0.15)",
            }}
          >
            <CalendarMonth sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              ตารางเวรยาม
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              ตรวจสอบตารางปฏิบัติงานของเจ้าหน้าที่
            </Typography>
          </Box>
        </Box>

        {/* Filter Section */}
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
                bgcolor: "#3b82f6",
                color: "#fff",
                borderRadius: "10px",
                textTransform: "none",
                fontWeight: 700,
                py: 1,
                boxShadow: "0 4px 12px rgba(59, 130, 246, 0.3)",
                "&:hover": { bgcolor: "#2563eb" },
              }}
            >
              ค้นหาตารางเวลา
            </Button>
          </Stack>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูลตาราง...</Typography>
          </Box>
        ) : items.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              borderRadius: "16px",
              border: "2px dashed rgba(59, 130, 246,0.2)",
              bgcolor: isDark ? "rgba(59, 130, 246,0.05)" : "rgba(59, 130, 246,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีตารางเวรในช่วงที่เลือก</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {items.map((row) => {
              const hasDiffDates = row.start_date !== row.end_date;
              
              return (
                <Card key={row.id} elevation={0} sx={premiumCardSx}>
                  <CardActionArea 
                    onClick={() => navigate(`${CLIENT_SCHEDULES_PATH}/${row.id}`)} 
                    sx={{ p: 2 }}
                  >
                    <Stack direction="row" spacing={2} alignItems="center" justifyContent="space-between">
                      <Stack direction="row" spacing={2} alignItems="flex-start" sx={{ flex: 1, minWidth: 0 }}>
                        <Avatar
                          sx={{
                            width: 52,
                            height: 52,
                            bgcolor: "rgba(59, 130, 246, 0.1)",
                            color: "#3b82f6",
                            borderRadius: "14px",
                            flexShrink: 0
                          }}
                        >
                          <CalendarMonth sx={{ fontSize: 28 }} />
                        </Avatar>
                        
                        <Box sx={{ minWidth: 0, flex: 1 }}>
                          <Stack direction="row" justifyContent="space-between" alignItems="center" mb={0.5}>
                            <Typography variant="subtitle2" fontWeight={800} sx={{ color: labelColor }}>
                              {hasDiffDates ? `${row.start_date} - ${row.end_date}` : row.start_date}
                            </Typography>
                            {row.duty_time?.title && (
                              <Chip 
                                label={row.duty_time.title} 
                                size="small" 
                                sx={{ height: 20, fontSize: "0.65rem", fontWeight: 700, bgcolor: "rgba(44,165,141,0.1)", color: isDark ? "#5eead4" : "#0d9488" }} 
                              />
                            )}
                          </Stack>
                          
                          <Stack spacing={0.5}>
                            {row.guard?.name && (
                              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                                <Person sx={{ fontSize: 16, color: "text.secondary" }} />
                                <Typography variant="body2" sx={{ color: labelColor, fontWeight: 600 }} noWrap>
                                  {row.guard.name}
                                </Typography>
                              </Box>
                            )}
                            
                            {(row.location?.site_name || row.location?.location) && (
                              <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1 }}>
                                <LocationOn sx={{ fontSize: 16, color: "text.secondary", mt: 0.25 }} />
                                <Typography variant="caption" sx={{ color: secondaryColor, lineHeight: 1.3 }}>
                                  <b style={{color: labelColor}}>{row.location?.site_name || "-"}</b>
                                  {row.location?.location ? ` (${row.location.location})` : ""}
                                </Typography>
                              </Box>
                            )}

                            {row.notes && (
                              <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1, mt: 0.25 }}>
                                <Typography variant="caption" sx={{ color: secondaryColor, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.03)", p: 0.5, px: 1, borderRadius: 1 }} noWrap>
                                  {row.notes}
                                </Typography>
                              </Box>
                            )}
                          </Stack>
                        </Box>
                      </Stack>
                      <ChevronRight sx={{ color: "#3b82f6", flexShrink: 0 }} />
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

export default ClientSchedules;
