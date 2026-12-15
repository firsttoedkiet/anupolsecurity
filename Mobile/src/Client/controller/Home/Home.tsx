import { Box, Card, Typography, useTheme } from "@mui/material";
import {
  AccessTime,
  CalendarMonth,
  Campaign,
  Dashboard,
  Description,
  FactCheck,
  Receipt,
  ReceiptLong,
  WarningAmber,
  Home as HomeIcon,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { useContext, useEffect, useState } from "react";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  CLIENT_ATTENDANCES_PATH,
  CLIENT_HOME_PATH,
  CLIENT_INCIDENTS_PATH,
  CLIENT_INVOICES_PATH,
  CLIENT_NOTES_PATH,
  CLIENT_OVERVIEW_PATH,
  CLIENT_PROFILE_PATH,
  CLIENT_RECEIPTS_PATH,
  CLIENT_SCHEDULES_PATH,
  CLIENT_SPOT_CHECKS_PATH,
} from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

interface DashboardSummary {
  total_incidents?: number;
  today_schedules?: number;
  pending_invoices?: number;
  pending_receipts?: number;
}

const ClientHome = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { auth }: any = useContext(MainContext);
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg } = useEmployeePortalTheme();
  const name = auth?.user?.name ?? "ลูกค้า";
  const [dash, setDash] = useState<DashboardSummary | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const res = await Get("client-portal/dashboard");
        const d = res?.data?.data as DashboardSummary | undefined;
        if (!cancelled && res?.data?.status === "success" && d) {
          setDash(d);
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
        }
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get]);

  const quickActions = [
    {
      label: "ภาพรวม",
      subLabel: "ไซต์ / รปภ. มอบหมาย",
      icon: <Dashboard sx={{ fontSize: 30 }} />,
      iconBg: "#e0f7fa",
      iconColor: "#00838f",
      path: CLIENT_OVERVIEW_PATH,
    },
    {
      label: "โปรไฟล์ & สัญญา",
      subLabel: "ที่อยู่ & ไซต์งาน",
      icon: <Description sx={{ fontSize: 30 }} />,
      iconBg: "#e0e7ff",
      iconColor: "#4f46e5",
      path: CLIENT_PROFILE_PATH,
    },
    {
      label: "ตารางเวรยาม",
      subLabel: "ดูตารางเวร",
      icon: <CalendarMonth sx={{ fontSize: 30 }} />,
      iconBg: "#dbeafe",
      iconColor: "#2563eb",
      path: CLIENT_SCHEDULES_PATH,
    },
    {
      label: "การเข้างาน",
      subLabel: "การลงเวลา รปภ.",
      icon: <AccessTime sx={{ fontSize: 30 }} />,
      iconBg: "#e0f2fe",
      iconColor: "#0ea5e9",
      path: CLIENT_ATTENDANCES_PATH,
    },
    {
      label: "ตรวจจุด",
      subLabel: "Spot Check",
      icon: <FactCheck sx={{ fontSize: 30 }} />,
      iconBg: "#ccfbf1",
      iconColor: "#0d9488",
      path: CLIENT_SPOT_CHECKS_PATH,
    },
    {
      label: "ใบแจ้งหนี้",
      subLabel: "บิลค้างชำระ",
      icon: <ReceiptLong sx={{ fontSize: 30 }} />,
      iconBg: "#fef3c7",
      iconColor: "#d97706",
      path: CLIENT_INVOICES_PATH,
    },
    {
      label: "ใบเสร็จ",
      subLabel: "รายการใบเสร็จ",
      icon: <Receipt sx={{ fontSize: 30 }} />,
      iconBg: "#dcfce7",
      iconColor: "#16a34a",
      path: CLIENT_RECEIPTS_PATH,
    },
    {
      label: "เหตุการณ์",
      subLabel: "รายงานเหตุ",
      icon: <WarningAmber sx={{ fontSize: 30 }} />,
      iconBg: "#fee2e2",
      iconColor: "#dc2626",
      path: CLIENT_INCIDENTS_PATH,
    },
    {
      label: "ประกาศ",
      subLabel: "ข่าวสารองค์กร",
      icon: <Campaign sx={{ fontSize: 30 }} />,
      iconBg: "#fce7f3",
      iconColor: "#be185d",
      path: CLIENT_NOTES_PATH,
    },
  ];

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{
        backgroundColor: pageBg,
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
          {/* Header Card */}
          <Box
            sx={{
              mt: 0.5,
              mx: 0.5,
              position: "relative",
              overflow: "hidden",
              borderRadius: "16px",
              bgcolor: "#0a2342",
              color: "white",
              p: 2.5,
              boxShadow: "0 10px 40px rgba(10,35,66,0.35)",
            }}
          >
            <Box
              sx={{
                position: "absolute",
                top: 0,
                right: 0,
                width: 128,
                height: 128,
                bgcolor: "rgba(44,165,141,0.2)",
                borderRadius: "50%",
                filter: "blur(40px)",
                mr: -4,
                mt: -4,
              }}
            />
            <Box sx={{ position: "relative", zIndex: 1, display: "flex", justifyContent: "space-between", alignItems: "flex-start", gap: 2 }}>
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Typography variant="caption" sx={{ color: "rgba(44,165,141,0.9)", fontWeight: 600, textTransform: "uppercase", letterSpacing: 1.2 }}>
                  บริษัทคู่ค้า
                </Typography>
                <Typography variant="h6" sx={{ fontWeight: 700, mt: 0.5, fontSize: "1.2rem" }}>
                  สวัสดี {name}
                </Typography>
                <Typography variant="body2" sx={{ color: "rgba(255,255,255,0.7)", mt: 1 }}>
                  ยินดีต้อนรับสู่ระบบข้อมูลสำหรับลูกค้า
                </Typography>
              </Box>
              <Box sx={{ flexShrink: 0 }}>
                <Box
                  sx={{
                    width: 56,
                    height: 56,
                    borderRadius: "16px",
                    bgcolor: "rgba(255,255,255,0.12)",
                    color: "rgba(255,255,255,0.9)",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    border: "1px solid rgba(255,255,255,0.25)",
                    boxShadow: "0 8px 24px rgba(0,0,0,0.2)",
                  }}
                >
                  <HomeIcon sx={{ fontSize: 32 }} />
                </Box>
              </Box>
            </Box>
          </Box>

          {/* Stats Overall */}
          {dash && (
            <Box sx={{ mt: 1, px: 0.5 }}>
              <Typography variant="h6" fontWeight={700} sx={{ color: isDark ? "#2ca58d" : "#0a2342", mb: 1.5 }}>
                ภาพรวมวันนี้
              </Typography>
              <Box sx={{ display: "grid", gridTemplateColumns: "repeat(2, 1fr)", gap: 1.5 }}>
                {[
                  { label: "เหตุทั้งหมด", value: dash.total_incidents ?? 0, icon: <WarningAmber />, bg: "rgba(239, 68, 68, 0.15)", color: "#ef4444" },
                  { label: "เวรวันนี้", value: dash.today_schedules ?? 0, icon: <CalendarMonth />, bg: "rgba(59, 130, 246, 0.15)", color: "#3b82f6" },
                  { label: "บิลค้างชำระ", value: dash.pending_invoices ?? 0, icon: <ReceiptLong />, bg: "rgba(245, 158, 11, 0.15)", color: "#f59e0b" },
                  { label: "ใบเสร็จค้าง", value: dash.pending_receipts ?? 0, icon: <Receipt />, bg: "rgba(16, 185, 129, 0.15)", color: "#10b981" },
                ].map((item, idx) => (
                  <Card
                    key={idx}
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: "16px",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                    }}
                  >
                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1 }}>
                      <Box
                        sx={{
                          width: 40,
                          height: 40,
                          borderRadius: "12px",
                          bgcolor: item.bg,
                          color: item.color,
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        {item.icon}
                      </Box>
                      <Typography variant="h5" fontWeight={700} sx={{ color: labelColor, lineHeight: 1.2 }}>
                        {item.value}
                      </Typography>
                    </Box>
                    <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500, display: "block" }}>
                      {item.label}
                    </Typography>
                  </Card>
                ))}
              </Box>
            </Box>
          )}

          {/* Quick Actions */}
          <Box sx={{ mt: 3, px: 0.5 }}>
            <Typography variant="h6" fontWeight={700} sx={{ color: isDark ? "#2ca58d" : "#0a2342", mb: 1.5 }}>
              เมนูลัด
            </Typography>
            <Box sx={{ display: "grid", gridTemplateColumns: "repeat(3, 1fr)", gap: 1.5 }}>
              {quickActions.map((item) => (
                <Box
                  key={item.label}
                  onClick={() => item.path && navigate(item.path)}
                  role="button"
                  tabIndex={0}
                  onKeyDown={(e) => {
                    if ((e.key === "Enter" || e.key === " ") && item.path) {
                      e.preventDefault();
                      navigate(item.path);
                    }
                  }}
                  sx={{
                    p: 2,
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    justifyContent: "center",
                    gap: 1,
                    cursor: item.path ? "pointer" : "default",
                    borderRadius: "16px",
                    minHeight: 110,
                    transition: "all 0.2s ease",
                    bgcolor: isDark ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.8)",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.12)",
                    backdropFilter: "blur(8px)",
                    "&:hover": item.path
                      ? { bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)" }
                      : {},
                    "&:active": item.path ? { transform: "scale(0.98)" } : {},
                  }}
                >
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
                    <Typography variant="caption" sx={{ color: "#2ca58d", fontSize: "10px", display: "block", mt: 0.25 }}>
                      {item.subLabel}
                    </Typography>
                  </Box>
                </Box>
              ))}
            </Box>
          </Box>

        </Box>
      </Box>
    </AppLayout>
  );
};

export default ClientHome;

