import {
  Box,
  Typography,
  Card,
  Avatar,
  Chip,
  CircularProgress,
  Dialog,
  DialogTitle,
  DialogContent,
  IconButton,
  Button,
  useTheme,
} from "@mui/material";
import {
  Security,
  People,
  EventBusy,
  CalendarMonth,
  AttachMoney,
  HowToReg,
  Campaign,
  ReportProblem,
  ChevronRight,
  Close,
  LocationOn,
  PersonAdd,
  Gavel,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useRef } from "react";
import { MainContext, HttpContext } from "@/context/Context";

interface DashboardStats {
  total_guards: number;
  total_clients: number;
  today_leaves: number;
  pending_leaves: number;
  total_expense: number;
  today_schedules: number;
  today_attendance: number;
  today_checked_in: number;
  total_incidents: number;
  total_notes: number;
  recent_incidents: {
    id: number;
    name: string;
    severity: string;
    date_time: string;
    incident_location: string;
    created_at: string;
  }[];
  recent_notes: {
    id: number;
    title: string;
    type: string;
    description: string;
    attachment?: string;
    attachment_url?: string | null;
    image_url?: string | null;
    created_at: string;
  }[];
}

interface ExpenseChart {
  labels: string[];
  expenses: number[];
}

const NOTE_TYPE_LABELS: Record<string, string> = {
  urgent: "แจ้งเตือนด่วน",
  announcement: "ประกาศ",
};

function getNoteTypeLabel(type?: string): string {
  return (type && NOTE_TYPE_LABELS[type]) ? NOTE_TYPE_LABELS[type] : NOTE_TYPE_LABELS.announcement;
}

function formatNoteDateShort(iso?: string): string {
  if (!iso) return "-";
  try {
    const d = new Date(iso);
    return d.toLocaleDateString("th-TH", {
      day: "numeric",
      month: "short",
      year: "numeric",
    });
  } catch {
    return iso;
  }
}

interface LocationData {
  address: string;
  lat: number;
  lng: number;
}

function parseLocationData(description: string): LocationData | null {
  if (!description) return null;
  try {
    const parsed = JSON.parse(description);
    if (
      parsed &&
      typeof parsed.lat === "number" &&
      typeof parsed.lng === "number"
    ) {
      return {
        address: parsed.address || "",
        lat: parsed.lat,
        lng: parsed.lng,
      };
    }
  } catch {
    // ไม่ใช่ JSON — ข้อความธรรมดา
  }
  return null;
}

function getStaticMapUrl(lat: number, lng: number, zoom = 15): string {
  const n = Math.pow(2, zoom);
  const x = Math.floor(((lng + 180) / 360) * n);
  const y = Math.floor(
    ((1 -
      Math.log(
        Math.tan((lat * Math.PI) / 180) +
          1 / Math.cos((lat * Math.PI) / 180)
      ) /
        Math.PI) /
      2) *
      n
  );
  return `https://tile.openstreetmap.org/${zoom}/${x}/${y}.png`;
}

function openGoogleMaps(lat: number, lng: number) {
  window.open(
    `https://www.google.com/maps?q=${lat},${lng}`,
    "_blank",
    "noopener,noreferrer"
  );
}

const Home = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { auth }: any = useContext(MainContext);
  const { Get } = useContext(HttpContext);

  const [stats, setStats] = useState<DashboardStats | null>(null);
  const [expenseChart, setExpenseChart] = useState<ExpenseChart | null>(null);
  const [loading, setLoading] = useState(true);
  const [selectedExpenseMonth, setSelectedExpenseMonth] = useState<
    number | null
  >(null);
  const [selectedNote, setSelectedNote] = useState<
    DashboardStats["recent_notes"][number] | null
  >(null);
  const [selectedIncident, setSelectedIncident] = useState<
    DashboardStats["recent_incidents"][number] | null
  >(null);
  const announcementScrollRef = useRef<HTMLDivElement>(null);

  useEffect(() => {
    if (!auth?.status || !auth?.user) return;

    const fetchDashboard = async () => {
      setLoading(true);
      try {
        const [statsRes, expenseRes] = await Promise.all([
          Get("dashboard/super-admin/stats"),
          Get("dashboard/super-admin/expense-by-month"),
        ]);
        if (statsRes?.data?.data) setStats(statsRes.data.data);
        if (expenseRes?.data?.data) setExpenseChart(expenseRes.data.data);
      } catch (err) {
        console.error("Dashboard fetch error:", err);
      } finally {
        setLoading(false);
      }
    };

    fetchDashboard();
  }, [auth?.status, auth?.user, Get]);

  const formatNumber = (num: number) =>
    num >= 1000 ? `${(num / 1000).toFixed(1)}k` : String(num);

  const isDark = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const formatCurrency = (num: number) =>
    new Intl.NumberFormat("th-TH", {
      style: "currency",
      currency: "THB",
      minimumFractionDigits: 0,
      maximumFractionDigits: 0,
    }).format(num);

  const formatDate = (iso?: string) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
    } catch {
      return iso;
    }
  };

  const formatDateTime = (iso?: string) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    } catch {
      return iso;
    }
  };

  const statCards = [
    { label: "พนักงานรักษาความปลอดภัย", value: stats?.total_guards ?? 0, icon: <Security /> },
    { label: "ลูกค้า", value: stats?.total_clients ?? 0, icon: <People /> },
    { label: "ตารางงานวันนี้", value: stats?.today_schedules ?? 0, icon: <CalendarMonth /> },
    { label: "เข้าเวรวันนี้", value: stats?.today_attendance ?? 0, icon: <HowToReg /> },
    { label: "ลาวันนี้", value: stats?.today_leaves ?? 0, icon: <EventBusy /> },
    {
      label: "ค่าใช้จ่ายรวม",
      value: formatCurrency(stats?.total_expense ?? 0),
      icon: <AttachMoney />,
      isText: true,
    },
  ];

  const quickActions: {
    label: string;
    subLabel: string;
    icon: React.ReactNode;
    iconBg: string;
    iconColor: string;
    path?: string;
  }[] = [
    {
      label: "การสมัครงาน",
      subLabel: "สมัครงานออนไลน์",
      icon: <PersonAdd sx={{ fontSize: 30 }} />,
      iconBg: "#dbeafe",
      iconColor: "#1d4ed8",
      path: "/admin/job-application",
    },
    {
      label: "ใบลา",
      subLabel: "อนุมัติ / ตรวจสอบ",
      icon: <EventBusy sx={{ fontSize: 30 }} />,
      iconBg: "#fce7f3",
      iconColor: "#be185d",
      path: "/admin/leave-management",
    },
    {
      label: "เหตุการณ์",
      subLabel: "รายงานเหตุการณ์",
      icon: <ReportProblem sx={{ fontSize: 30 }} />,
      iconBg: "#d1fae5",
      iconColor: "#047857",
      path: "/admin/incident-management",
    },
    {
      label: "ประกาศ",
      subLabel: "จัดการประกาศ",
      icon: <Campaign sx={{ fontSize: 30 }} />,
      iconBg: "#ccfbf1",
      iconColor: "#0d9488",
      path: "/admin/announcement-management",
    },
    {
      label: "ผู้ร้องเรียน",
      subLabel: "รายการผู้ร้องเรียน",
      icon: <Gavel sx={{ fontSize: 30 }} />,
      iconBg: "#fef3c7",
      iconColor: "#d97706",
      path: "/admin/complainant-management",
    },
  ];

  const maxExpense = expenseChart
    ? Math.max(...expenseChart.expenses, 1)
    : 1;

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showLogoutButton={true}
        showBackButton={false}
        showSubmitButton={false}
        showBackgroundCircles={false}
        onSettingClick={() => navigate("/profile")}
        showHomeButton={false}
        showBottomNav={true}
        containerSx={{
          backgroundColor: isDark ? "#10221e" : "#f6f8f8",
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
            {loading ? (
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  justifyContent: "center",
                  py: 8,
                  gap: 2,
                }}
              >
                <CircularProgress size={40} sx={{ color: "#2ca58d" }} />
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  กำลังโหลดข้อมูล Dashboard...
                </Typography>
              </Box>
            ) : (
              <>
                {/* Dashboard ภาพรวม - แบบ Employee Home */}
                <Box>
                  <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 1.5 }}>
                    <Typography variant="h6" fontWeight={700} sx={{ color: isDark ? "#2ca58d" : "#0a2342" }}>
                      ภาพรวม
                    </Typography>
                    <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500 }}>
                      อัปเดตล่าสุด: วันนี้
                    </Typography>
                  </Box>
                  <Box sx={{ display: "grid", gridTemplateColumns: "repeat(2, 1fr)", gap: 1.5 }}>
                    {statCards.map((item) => (
                      <Card
                        key={item.label}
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
                              bgcolor: "rgba(44,165,141,0.15)",
                              color: "#2ca58d",
                              display: "flex",
                              alignItems: "center",
                              justifyContent: "center",
                            }}
                          >
                            {item.icon}
                          </Box>
                          <Typography variant="h5" fontWeight={700} sx={{ color: labelColor, lineHeight: 1.2 }}>
                            {(item as any).isText ? item.value : formatNumber(item.value as number)}
                          </Typography>
                        </Box>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500, display: "block" }}>
                          {item.label}
                        </Typography>
                      </Card>
                    ))}
                  </Box>
                </Box>

                {/* เมนูลัด - แบบ Employee Home */}
                <Box sx={{ mt: 3 }}>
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
                          minHeight: 100,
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
                          <Typography variant="caption" sx={{ color: "#2ca58d", fontSize: "10px", display: "block" }}>
                            {item.subLabel}
                          </Typography>
                        </Box>
                      </Box>
                    ))}
                  </Box>
                </Box>

                {/* ค่าใช้จ่ายรายเดือน - แบบ Employee Home */}
                {expenseChart && (
                  <Box sx={{ mt: 3 }}>
                    <Card
                      elevation={0}
                      sx={{
                        p: 2.5,
                        borderRadius: "16px",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      }}
                    >
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 2 }}>
                        <Box>
                          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700, display: "block" }}>
                            ค่าใช้จ่ายรายเดือน ({new Date().getFullYear()})
                          </Typography>
                          <Typography variant="h4" fontWeight={700} sx={{ color: labelColor }}>
                            {selectedExpenseMonth !== null
                              ? formatCurrency(expenseChart.expenses[selectedExpenseMonth])
                              : formatCurrency(expenseChart.expenses.reduce((a, b) => a + b, 0))}
                          </Typography>
                        </Box>
                        <Chip
                          label="ยอดรวมปี"
                          size="small"
                          sx={{
                            bgcolor: "rgba(44,165,141,0.15)",
                            color: "#2ca58d",
                            fontSize: "10px",
                            fontWeight: 700,
                            textTransform: "uppercase",
                          }}
                        />
                      </Box>
                      <Box sx={{ display: "flex", alignItems: "flex-end", gap: 0.5, height: 128, px: 0.5 }}>
                        {expenseChart.expenses.map((val, idx) => {
                          const pct = maxExpense > 0 ? Math.max((val / maxExpense) * 100, val > 0 ? 8 : 4) : 4;
                          const isCurrent = idx === new Date().getMonth();
                          const isSelected = selectedExpenseMonth === idx;
                          return (
                            <Box
                              key={idx}
                              onClick={() => setSelectedExpenseMonth(selectedExpenseMonth === idx ? null : idx)}
                              sx={{
                                flex: 1,
                                height: "100%",
                                display: "flex",
                                alignItems: "flex-end",
                                justifyContent: "center",
                                cursor: "pointer",
                              }}
                            >
                              <Box
                                sx={{
                                  width: "100%",
                                  maxWidth: 24,
                                  height: `${pct}%`,
                                  minHeight: val > 0 ? 8 : 4,
                                  borderRadius: "6px 6px 0 0",
                                  bgcolor: isSelected || isCurrent ? "#2ca58d" : isDark ? "rgba(255,255,255,0.15)" : "rgba(10,35,66,0.12)",
                                  opacity: selectedExpenseMonth !== null && !isSelected && !isCurrent ? 0.5 : 1,
                                }}
                              />
                            </Box>
                          );
                        })}
                      </Box>
                      <Box sx={{ display: "flex", justifyContent: "space-between", mt: 1, px: 0.5 }}>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ม.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>เม.ย.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: "#2ca58d", fontWeight: 700 }}>มิ.ย.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ส.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ต.ค.</Typography>
                        <Typography variant="caption" sx={{ fontSize: "10px", color: secondaryColor }}>ธ.ค.</Typography>
                      </Box>
                    </Card>
                  </Box>
                )}

                {/* ลาที่รอการอนุมัติ */}
                {(stats?.pending_leaves ?? 0) > 0 && (
                  <Card
                    elevation={0}
                    onClick={() => navigate("/admin/leave-management")}
                    sx={{
                      p: 2,
                      borderRadius: 3,
                      overflow: "hidden",
                      border: "1px solid",
                      borderColor: theme.palette.mode === "dark" ? "rgba(255,167,38,0.3)" : "rgba(245,158,11,0.4)",
                      bgcolor:
                        theme.palette.mode === "dark"
                          ? "rgba(255,167,38,0.08)"
                          : "#fff8e1",
                      cursor: "pointer",
                      boxShadow:
                        theme.palette.mode === "dark"
                          ? "0 4px 24px rgba(0,0,0,0.2)"
                          : "0 4px 20px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04)",
                      "&:hover": { boxShadow: 2 },
                    }}
                  >
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                      }}
                    >
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 1.5,
                        }}
                      >
                        <Avatar
                          sx={{
                            width: 40,
                            height: 40,
                            bgcolor: "#fff3e0",
                            color: "#e65100",
                          }}
                        >
                          <EventBusy />
                        </Avatar>
                        <Box>
                          <Typography variant="subtitle2" fontWeight="bold">
                            ใบลารออนุมัติ
                          </Typography>
                          <Typography variant="caption" sx={{ color: secondaryColor }}>
                            มี {stats?.pending_leaves} รายการที่รอดำเนินการ
                          </Typography>
                        </Box>
                      </Box>
                      <ChevronRight sx={{ color: secondaryColor }} />
                    </Box>
                  </Card>
                )}

                {/* ข่าวสารและประกาศ - แบบ Employee Home */}
                <Box sx={{ overflow: "hidden" }}>
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.5, px: 0.5 }}>
                    <Typography variant="subtitle1" fontWeight={700} sx={{ color: labelColor }}>
                      ข่าวสารและประกาศ
                    </Typography>
                    <Typography
                      component="span"
                      variant="caption"
                      fontWeight={700}
                      sx={{ color: "#2ca58d", cursor: "pointer", "&:hover": { textDecoration: "underline" } }}
                      onClick={() => navigate("/admin/announcement-management")}
                    >
                      ดูทั้งหมด
                    </Typography>
                  </Box>

                  {!stats?.recent_notes || stats.recent_notes.length === 0 ? (
                    <Box sx={{ py: 5, textAlign: "center", borderRadius: "16px", border: "2px dashed", borderColor: "rgba(44,165,141,0.2)", bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)" }}>
                      <Campaign sx={{ fontSize: 48, color: "#2ca58d", mb: 1.5, opacity: 0.5 }} />
                      <Typography variant="body2" sx={{ color: secondaryColor }}>ไม่มีประกาศขณะนี้</Typography>
                    </Box>
                  ) : (
                    <Box
                      ref={announcementScrollRef}
                      sx={{
                        display: "flex",
                        gap: 2,
                        overflowX: "auto",
                        overflowY: "hidden",
                        pb: 2,
                        scrollSnapType: "x mandatory",
                        "&::-webkit-scrollbar": { display: "none" },
                        msOverflowStyle: "none",
                        scrollbarWidth: "none",
                      }}
                    >
                      {stats.recent_notes.map((note) => (
                        <Box
                          key={note.id}
                          onClick={() => navigate(`/announcement/${note.id}`, { state: note })}
                          role="button"
                          tabIndex={0}
                          onKeyDown={(e) => {
                            if (e.key === "Enter" || e.key === " ") {
                              e.preventDefault();
                              navigate(`/announcement/${note.id}`, { state: note });
                            }
                          }}
                          sx={{
                            flexShrink: 0,
                            width: 280,
                            cursor: "pointer",
                            borderRadius: "16px",
                            overflow: "hidden",
                            scrollSnapAlign: "start",
                            bgcolor: isDark ? "rgba(10,35,66,0.25)" : "rgba(255,255,255,0.9)",
                            border: "1px solid rgba(44,165,141,0.15)",
                            backdropFilter: "blur(8px)",
                            display: "flex",
                            flexDirection: "column",
                            transition: "all 0.2s ease",
                            "&:hover": { boxShadow: "0 4px 20px rgba(0,0,0,0.08)" },
                          }}
                        >
                          <Box
                            sx={{
                              position: "relative",
                              width: "100%",
                              height: 160,
                              background: note.image_url
                                ? `url("${note.image_url}") center/cover`
                                : note.type === "urgent"
                                  ? "linear-gradient(135deg, #f87171 0%, #dc2626 100%)"
                                  : "linear-gradient(135deg, #2ca58d 0%, #0d9488 100%)",
                            }}
                          >
                            <Chip
                              label={getNoteTypeLabel(note.type)}
                              size="small"
                              sx={{
                                position: "absolute",
                                top: 12,
                                left: 12,
                                fontSize: "10px",
                                height: 22,
                                fontWeight: 700,
                                bgcolor: note.type === "urgent" ? "#dc2626" : "rgba(44,165,141,0.25)",
                                color: note.type === "urgent" ? "#fff" : "#2ca58d",
                                border: "none",
                              }}
                            />
                          </Box>
                          <Box sx={{ p: 1.5, flex: 1, display: "flex", flexDirection: "column" }}>
                            <Typography
                              variant="subtitle2"
                              fontWeight={700}
                              sx={{
                                color: labelColor,
                                lineHeight: 1.4,
                                mb: 0.5,
                                display: "-webkit-box",
                                WebkitLineClamp: 2,
                                WebkitBoxOrient: "vertical",
                                overflow: "hidden",
                                fontSize: "0.875rem",
                              }}
                            >
                              {note.title}
                            </Typography>
                            <Typography
                              variant="caption"
                              sx={{
                                color: secondaryColor,
                                display: "-webkit-box",
                                WebkitLineClamp: 2,
                                WebkitBoxOrient: "vertical",
                                overflow: "hidden",
                                fontSize: "0.75rem",
                              }}
                            >
                              {note.description || ""}
                            </Typography>
                            <Box
                              sx={{
                                display: "flex",
                                alignItems: "center",
                                justifyContent: "space-between",
                                mt: "auto",
                                pt: 1.5,
                                borderTop: "1px solid",
                                borderColor: "rgba(44,165,141,0.1)",
                              }}
                            >
                              <Typography variant="caption" sx={{ color: secondaryColor, fontSize: "10px" }}>
                                {formatNoteDateShort(note.created_at)}
                              </Typography>
                              <Typography variant="caption" fontWeight={700} sx={{ color: labelColor, display: "flex", alignItems: "center", gap: 0.25, fontSize: "0.75rem" }}>
                                อ่านต่อ
                                <ChevronRight sx={{ fontSize: 16 }} />
                              </Typography>
                            </Box>
                          </Box>
                        </Box>
                      ))}
                    </Box>
                  )}
                </Box>

                {/* เหตุการณ์ล่าสุด - แบบการ์ดแยก (แสดง 3 รายการ) */}
                <Box>
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.5 }}>
                    <Typography variant="h6" fontWeight={700} sx={{ color: labelColor }}>
                      เหตุการณ์ล่าสุด
                    </Typography>
                    <Typography
                      component="span"
                      variant="caption"
                      fontWeight={700}
                      sx={{ color: "#2ca58d", cursor: "pointer", "&:hover": { textDecoration: "underline" } }}
                      onClick={() => navigate("/admin/incident-management")}
                    >
                      ดูทั้งหมด
                    </Typography>
                  </Box>
                  {stats?.recent_incidents && stats.recent_incidents.length > 0 ? (
                    <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
                      {stats.recent_incidents.slice(0, 3).map((inc) => {
                        const loc = parseLocationData(inc.incident_location);
                        const locationText = loc ? (loc.address || `${loc.lat.toFixed(4)}, ${loc.lng.toFixed(4)}`) : (inc.incident_location || "-");
                        const isHigh = inc.severity === "High";
                        const isMedium = inc.severity === "Medium";
                        const tagLabel = isHigh ? "URGENT" : isMedium ? "MEDIUM" : "GENERAL";
                        const tagBg = isHigh ? "#c62828" : isMedium ? "#e65100" : "#2e7d32";
                        const iconBg = isHigh ? "#ffebee" : isMedium ? "#fff3e0" : "#e8f5e9";
                        const iconColor = isHigh ? "#c62828" : isMedium ? "#e65100" : "#2e7d32";
                        return (
                          <Card
                            key={inc.id}
                            elevation={0}
                            onClick={() => setSelectedIncident(inc)}
                            sx={{
                              p: 2,
                              position: "relative",
                              cursor: "pointer",
                              borderRadius: "16px",
                              border: "1px solid",
                              borderColor: "rgba(44,165,141,0.2)",
                              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                              boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                              "&:hover": { boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(10,35,66,0.08)" },
                            }}
                          >
                            <Chip
                              label={tagLabel}
                              size="small"
                              sx={{
                                position: "absolute",
                                top: 12,
                                right: 12,
                                fontSize: "10px",
                                fontWeight: 700,
                                letterSpacing: "0.05em",
                                height: 22,
                                bgcolor: tagBg,
                                color: "#fff",
                                border: "none",
                              }}
                            />
                            <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5, pr: 5 }}>
                              <Box
                                sx={{
                                  width: 44,
                                  height: 44,
                                  borderRadius: "12px",
                                  bgcolor: iconBg,
                                  color: iconColor,
                                  display: "flex",
                                  alignItems: "center",
                                  justifyContent: "center",
                                  flexShrink: 0,
                                }}
                              >
                                <ReportProblem sx={{ fontSize: 22 }} />
                              </Box>
                              <Box sx={{ flex: 1, minWidth: 0 }}>
                                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 0.25 }}>
                                  {inc.name}
                                </Typography>
                                <Typography variant="body2" sx={{ color: secondaryColor, fontSize: "0.8125rem", mb: 0.5 }}>
                                  {formatDate(inc.date_time)}
                                </Typography>
                                <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                                  <LocationOn sx={{ fontSize: 14, color: secondaryColor, flexShrink: 0 }} />
                                  <Typography variant="caption" sx={{ color: secondaryColor, fontSize: "0.75rem" }} noWrap>
                                    {locationText}
                                  </Typography>
                                </Box>
                              </Box>
                            </Box>
                          </Card>
                        );
                      })}
                    </Box>
                  ) : (
                    <Box
                      sx={{
                        py: 4,
                        textAlign: "center",
                        borderRadius: "16px",
                        border: "2px dashed",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                      }}
                    >
                      <ReportProblem sx={{ fontSize: 40, color: "#2ca58d", mb: 1, opacity: 0.5 }} />
                      <Typography variant="body2" sx={{ color: secondaryColor }}>
                        ไม่มีเหตุการณ์
                      </Typography>
                    </Box>
                  )}
                </Box>
              </>
            )}
          </Box>
        </Box>
      </AppLayout>

      {/* Note Detail Dialog */}
      <Dialog
        open={selectedNote !== null}
        onClose={() => setSelectedNote(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{ sx: { borderRadius: 2, mx: 1 } }}
      >
        {selectedNote && (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "flex-start",
                justifyContent: "space-between",
                gap: 1,
                pt: 2,
                pb: 0,
              }}
            >
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Chip
                  label={
                    NOTE_TYPE_LABELS[selectedNote.type] ??
                    NOTE_TYPE_LABELS.announcement
                  }
                  size="small"
                  sx={{
                    mb: 1,
                    fontSize: "0.7rem",
                    height: 22,
                    bgcolor:
                      selectedNote.type === "urgent"
                        ? "error.main"
                        : "primary.main",
                    color: "#fff",
                  }}
                />
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  component="span"
                  display="block"
                >
                  {selectedNote.title}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedNote(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
              >
                <Close />
              </IconButton>
            </DialogTitle>
            <DialogContent sx={{ pt: 1.5, pb: 2 }}>
              {(() => {
                const loc = parseLocationData(selectedNote.description);
                if (loc) {
                  return (
                    <>
                      {loc.address && (
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "flex-start",
                            gap: 1,
                            mb: 2,
                          }}
                        >
                          <LocationOn
                            sx={{
                              fontSize: 20,
                              color: "error.main",
                              mt: 0.3,
                              flexShrink: 0,
                            }}
                          />
                          <Typography
                            variant="body2"
                            sx={{ color: labelColor, lineHeight: 1.6 }}
                          >
                            {loc.address}
                          </Typography>
                        </Box>
                      )}
                      <Box
                        onClick={() => openGoogleMaps(loc.lat, loc.lng)}
                        sx={{
                          position: "relative",
                          width: "100%",
                          height: 200,
                          borderRadius: 2,
                          overflow: "hidden",
                          cursor: "pointer",
                          bgcolor: theme.palette.action.hover,
                          "&:hover": { opacity: 0.92 },
                        }}
                      >
                        <Box
                          component="img"
                          src={getStaticMapUrl(loc.lat, loc.lng)}
                          alt="แผนที่"
                          sx={{
                            width: "100%",
                            height: "100%",
                            objectFit: "cover",
                          }}
                        />
                        <Box
                          sx={{
                            position: "absolute",
                            top: "50%",
                            left: "50%",
                            transform: "translate(-50%, -90%)",
                            display: "flex",
                            flexDirection: "column",
                            alignItems: "center",
                            pointerEvents: "none",
                          }}
                        >
                          <LocationOn
                            sx={{
                              fontSize: 40,
                              color: "error.main",
                              filter:
                                "drop-shadow(0 2px 4px rgba(0,0,0,0.4))",
                            }}
                          />
                          <Box
                            sx={{
                              width: 8,
                              height: 8,
                              borderRadius: "50%",
                              bgcolor: "rgba(0,0,0,0.25)",
                              mt: -0.5,
                            }}
                          />
                        </Box>
                        <Box
                          sx={{
                            position: "absolute",
                            bottom: 0,
                            left: 0,
                            right: 0,
                            py: 0.5,
                            textAlign: "center",
                            fontSize: "0.75rem",
                            fontWeight: "bold",
                            color: "white",
                            background:
                              "linear-gradient(transparent, rgba(0,0,0,0.6))",
                            borderBottomLeftRadius: 8,
                            borderBottomRightRadius: 8,
                          }}
                        >
                          แตะเพื่อเปิด Google Maps
                        </Box>
                      </Box>
                      <Typography
                        variant="caption"
                        color="text.disabled"
                        sx={{ display: "block", mt: 1, fontSize: "0.7rem" }}
                      >
                        พิกัด: {loc.lat.toFixed(6)}, {loc.lng.toFixed(6)}
                      </Typography>
                    </>
                  );
                }
                return (
                  <Typography
                    variant="body2"
                    sx={{
                      whiteSpace: "pre-wrap",
                      color: labelColor,
                      lineHeight: 1.6,
                    }}
                  >
                    {selectedNote.description || "-"}
                  </Typography>
                );
              })()}
              <Typography
                variant="caption"
                display="block"
                sx={{ mt: 2, color: secondaryColor, fontSize: "0.75rem" }}
              >
                {formatDateTime(selectedNote.created_at)}
              </Typography>
              {selectedNote.attachment_url && (
                <Button
                  size="small"
                  href={selectedNote.attachment_url}
                  target="_blank"
                  rel="noopener noreferrer"
                  sx={{
                    mt: 1.5,
                    p: 0,
                    minHeight: 0,
                    color: isDark ? labelColor : primaryColor,
                    fontSize: "0.8125rem",
                    textTransform: "none",
                    textDecoration: "underline",
                    textUnderlineOffset: 2,
                    "&:hover": {
                      bgcolor: "transparent",
                      textDecoration: "underline",
                    },
                  }}
                >
                  ดาวน์โหลดไฟล์แนบ
                </Button>
              )}
            </DialogContent>
          </>
        )}
      </Dialog>

      {/* Incident Detail Dialog */}
      <Dialog
        open={selectedIncident !== null}
        onClose={() => setSelectedIncident(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{ sx: { borderRadius: 2, mx: 1 } }}
      >
        {selectedIncident && (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "flex-start",
                justifyContent: "space-between",
                gap: 1,
                pt: 2,
                pb: 0,
              }}
            >
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Chip
                  label={selectedIncident.severity || "-"}
                  size="small"
                  sx={{
                    mb: 1,
                    fontSize: "0.7rem",
                    height: 22,
                    bgcolor:
                      selectedIncident.severity === "High"
                        ? "#c62828"
                        : selectedIncident.severity === "Medium"
                          ? "#e65100"
                          : "#2e7d32",
                    color: "#fff",
                  }}
                />
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  component="span"
                  display="block"
                >
                  {selectedIncident.name}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedIncident(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
              >
                <Close />
              </IconButton>
            </DialogTitle>
            <DialogContent sx={{ pt: 1.5, pb: 2 }}>
              {(() => {
                const loc = parseLocationData(
                  selectedIncident.incident_location
                );
                return (
                  <Box
                    sx={{
                      display: "flex",
                      flexDirection: "column",
                      gap: 1.5,
                    }}
                  >
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>
                        สถานที่เกิดเหตุ
                      </Typography>
                      {loc ? (
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "flex-start",
                            gap: 0.5,
                            mt: 0.5,
                          }}
                        >
                          <LocationOn
                            sx={{
                              fontSize: 18,
                              color: "error.main",
                              mt: 0.2,
                              flexShrink: 0,
                            }}
                          />
                          <Typography variant="body2" fontWeight="bold">
                            {loc.address ||
                              `${loc.lat.toFixed(4)}, ${loc.lng.toFixed(4)}`}
                          </Typography>
                        </Box>
                      ) : (
                        <Typography variant="body2" fontWeight="bold">
                          {selectedIncident.incident_location || "-"}
                        </Typography>
                      )}
                    </Box>

                    {loc && (
                      <Box
                        onClick={() => openGoogleMaps(loc.lat, loc.lng)}
                        sx={{
                          position: "relative",
                          width: "100%",
                          height: 200,
                          borderRadius: 2,
                          overflow: "hidden",
                          cursor: "pointer",
                          bgcolor: theme.palette.action.hover,
                          "&:hover": { opacity: 0.92 },
                        }}
                      >
                        <Box
                          component="img"
                          src={getStaticMapUrl(loc.lat, loc.lng)}
                          alt="แผนที่"
                          sx={{
                            width: "100%",
                            height: "100%",
                            objectFit: "cover",
                          }}
                        />
                        <Box
                          sx={{
                            position: "absolute",
                            top: "50%",
                            left: "50%",
                            transform: "translate(-50%, -90%)",
                            display: "flex",
                            flexDirection: "column",
                            alignItems: "center",
                            pointerEvents: "none",
                          }}
                        >
                          <LocationOn
                            sx={{
                              fontSize: 40,
                              color: "error.main",
                              filter:
                                "drop-shadow(0 2px 4px rgba(0,0,0,0.4))",
                            }}
                          />
                          <Box
                            sx={{
                              width: 8,
                              height: 8,
                              borderRadius: "50%",
                              bgcolor: "rgba(0,0,0,0.25)",
                              mt: -0.5,
                            }}
                          />
                        </Box>
                        <Box
                          sx={{
                            position: "absolute",
                            bottom: 0,
                            left: 0,
                            right: 0,
                            py: 0.5,
                            textAlign: "center",
                            fontSize: "0.75rem",
                            fontWeight: "bold",
                            color: "white",
                            background:
                              "linear-gradient(transparent, rgba(0,0,0,0.6))",
                            borderBottomLeftRadius: 8,
                            borderBottomRightRadius: 8,
                          }}
                        >
                          แตะเพื่อเปิด Google Maps
                        </Box>
                      </Box>
                    )}

                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>
                        วันที่/เวลา
                      </Typography>
                      <Typography variant="body2" fontWeight="bold">
                        {formatDateTime(selectedIncident.date_time)}
                      </Typography>
                    </Box>

                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>
                        ความรุนแรง
                      </Typography>
                      <Typography variant="body2" fontWeight="bold">
                        {selectedIncident.severity || "-"}
                      </Typography>
                    </Box>
                  </Box>
                );
              })()}
              <Typography
                variant="caption"
                display="block"
                sx={{ mt: 2, color: secondaryColor, fontSize: "0.75rem" }}
              >
                รายงานเมื่อ {formatDateTime(selectedIncident.created_at)}
              </Typography>
              <Button
                variant="text"
                fullWidth
                onClick={() => setSelectedIncident(null)}
                sx={{ mt: 2, color: secondaryColor }}
              >
                ปิด
              </Button>
            </DialogContent>
          </>
        )}
      </Dialog>
    </>
  );
};

export default Home;
