import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  InputAdornment,
  CircularProgress,
  Pagination,
  Chip,
  Fab,
  useTheme,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import {
  Search,
  Add,
  CalendarMonth,
  ArrowForward,
  EventBusy,
  CheckCircleOutline,
  CancelOutlined,
  HourglassTop,
  BlockOutlined,
  AttachFile,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";

interface LeaveHistoryItem {
  id: number;
  leave_id: number;
  leave_type: string;
  leave_unit?: "day" | "hour";
  type?: string;
  type_label?: string;
  start_date: string;
  end_date: string;
  duration: string;
  reason?: string;
  status: string;
  attachment?: string | null;
  created_at?: string;
}

type LeaveHistoryScreenProps = {
  formPath: string;
};

const LeaveHistoryScreen = ({ formPath }: LeaveHistoryScreenProps) => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [searchQuery, setSearchQuery] = useState("");
  const [loading, setLoading] = useState(true);
  const [leaveHistoryData, setLeaveHistoryData] = useState<LeaveHistoryItem[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
  });

  const fetchLeaveHistory = async (page = 1, search = "") => {
    try {
      setLoading(page === 1);
      let queryString = `page=${page}&per_page=10`;
      if (search) {
        queryString += `&search=${encodeURIComponent(search)}`;
      }
      const response = await Get(`leave/history?${queryString}`);
      const res = response?.data;
      if (res?.success) {
        setLeaveHistoryData(res.data ?? []);
        setPagination(res.pagination ?? { current_page: 1, total_pages: 1, total: 0 });
      } else {
        AddAlert("ไม่สามารถดึงประวัติการลาได้", "error");
      }
    } catch (error) {
      console.error("Error fetching leave history:", error);
      AddAlert("เกิดข้อผิดพลาดในการดึงประวัติการลา", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchLeaveHistory();
  }, []);

  useEffect(() => {
    const timeoutId = setTimeout(() => {
      fetchLeaveHistory(1, searchQuery);
    }, 500);
    return () => clearTimeout(timeoutId);
  }, [searchQuery]);

  const handlePageChange = (_event: any, page: number) => {
    fetchLeaveHistory(page, searchQuery);
  };

  const statusLabelMap: Record<string, string> = {
    Pending: "รออนุมัติ",
    Approve: "อนุมัติแล้ว",
    Approved: "อนุมัติแล้ว",
    Reject: "ไม่อนุมัติ",
    Rejected: "ไม่อนุมัติ",
    Cancel: "ยกเลิก",
  };

  const getStatusLabel = (status: string) => statusLabelMap[status] || status;

  const isDark = theme.palette.mode === "dark";
  const getStatusConfig = (status: string) => {
    const pal = theme.palette as any;
    switch (status) {
      case "Approve":
      case "Approved":
        return {
          color: isDark ? "#fff" : (pal.success?.dark ?? "#2e7d32"),
          bg: isDark ? (pal.success?.main ?? "#2e7d32") : (pal.success?.light ?? "#e8f5e9"),
          icon: <CheckCircleOutline sx={{ fontSize: 15 }} />,
        };
      case "Reject":
      case "Rejected":
        return {
          color: isDark ? "#fff" : (pal.error?.dark ?? "#c62828"),
          bg: isDark ? (pal.error?.main ?? "#c62828") : (pal.error?.light ?? "#ffebee"),
          icon: <CancelOutlined sx={{ fontSize: 15 }} />,
        };
      case "Cancel":
        return {
          color: pal.text?.secondary ?? "#757575",
          bg: theme.palette.action.hover,
          icon: <BlockOutlined sx={{ fontSize: 15 }} />,
        };
      default:
        return {
          color: isDark ? "#fff" : (pal.warning?.dark ?? "#e65100"),
          bg: isDark ? (pal.warning?.main ?? "#e65100") : (pal.warning?.light ?? "#fff3e0"),
          icon: <HourglassTop sx={{ fontSize: 15 }} />,
        };
    }
  };

  const getTypeConfig = (type: string) => {
    if (type === "ลาป่วย") {
      return { color: isDark ? "#fff" : "#c62828", bg: isDark ? "#c62828" : "#ffebee" };
    }
    if (type === "ลากิจฉุกเฉิน") {
      return { color: isDark ? "#fff" : "#e65100", bg: isDark ? "#e65100" : "#fff3e0" };
    }
    return { color: isDark ? "#fff" : "#2ca58d", bg: isDark ? "#2ca58d" : "rgba(44,165,141,0.15)" };
  };

  const labelColor = theme.palette.mode === "dark" ? "white" : "#0a2342";
  const secondaryColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342";

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title="ประวัติการลา"
      containerSx={{
        backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
      }}
    >
      <Box sx={{ px: 2, pt: 1, pb: 2 }}>
        <Typography
          sx={{
            fontWeight: 700,
            fontSize: 20,
            color: labelColor,
            textAlign: "center",
            mb: 2,
          }}
        >
          ประวัติการลา
        </Typography>

        <TextField
          fullWidth
          placeholder="ค้นหาประวัติการลา..."
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          size="small"
          sx={{
            "& .MuiOutlinedInput-root": {
              borderRadius: "12px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              fontSize: 14,
              "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
              "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
              "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
            },
          }}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <Search sx={{ color: "#2ca58d", fontSize: 20 }} />
              </InputAdornment>
            ),
          }}
        />

        <Typography
          sx={{
            fontSize: 13,
            color: secondaryColor,
            mt: 1.5,
            fontWeight: 500,
          }}
        >
          ทั้งหมด {pagination.total} รายการ
        </Typography>
      </Box>

      {loading ? (
        <Box sx={{ textAlign: "center", py: 6 }}>
          <CircularProgress size={36} sx={{ color: "#2ca58d" }} />
          <Typography sx={{ mt: 1.5, color: secondaryColor, fontSize: 14 }}>
            กำลังโหลด...
          </Typography>
        </Box>
      ) : leaveHistoryData.length === 0 ? (
        <Box sx={{ textAlign: "center", py: 6, px: 3 }}>
          <EventBusy sx={{ fontSize: 64, color: "#2ca58d", opacity: 0.5, mb: 1.5 }} />
          <Typography sx={{ color: labelColor, fontSize: 15, fontWeight: 500 }}>
            {searchQuery ? "ไม่พบผลการค้นหา" : "ยังไม่มีประวัติการลา"}
          </Typography>
          <Typography sx={{ color: secondaryColor, fontSize: 13, mt: 0.5 }}>
            {searchQuery ? "ลองเปลี่ยนคำค้นหาดูนะ" : "กดปุ่ม + เพื่อยื่นใบลา"}
          </Typography>
        </Box>
      ) : (
        <Box sx={{ px: 2, display: "flex", flexDirection: "column", gap: 1.5 }}>
          {leaveHistoryData.map((item: LeaveHistoryItem) => {
            const typeLabel = item.type ?? item.type_label ?? "";
            const statusCfg = getStatusConfig(item.status);
            const typeCfg = getTypeConfig(typeLabel);
            const isHourly = item.leave_unit === "hour";

            return (
              <Paper
                key={item.id}
                elevation={0}
                sx={{
                  borderRadius: "16px",
                  p: 2,
                  bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  boxShadow: theme.palette.mode === "dark" ? "none" : "0 2px 12px rgba(10,35,66,0.06)",
                }}
              >
                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "space-between",
                    alignItems: "center",
                    mb: 1.5,
                  }}
                >
                  <Chip
                    label={typeLabel}
                    size="small"
                    sx={{
                      fontWeight: 600,
                      fontSize: 12,
                      color: typeCfg.color,
                      bgcolor: typeCfg.bg,
                      height: 26,
                      borderRadius: "10px",
                    }}
                  />
                  <Chip
                    icon={statusCfg.icon}
                    label={getStatusLabel(item.status)}
                    size="small"
                    sx={{
                      fontWeight: 600,
                      fontSize: 12,
                      color: statusCfg.color,
                      bgcolor: statusCfg.bg,
                      height: 26,
                      borderRadius: "10px",
                      "& .MuiChip-icon": {
                        color: statusCfg.color,
                        ml: 0.5,
                      },
                    }}
                  />
                </Box>

                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    flexWrap: "wrap",
                    gap: 0.8,
                    mb: 1,
                  }}
                >
                  <CalendarMonth sx={{ fontSize: 16, color: "#2ca58d" }} />
                  <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                    {isHourly ? `วันที่ ${item.start_date}` : item.start_date}
                  </Typography>
                  {!isHourly && (
                    <>
                      <ArrowForward sx={{ fontSize: 14, color: "rgba(44,165,141,0.5)" }} />
                      <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                        {item.end_date}
                      </Typography>
                    </>
                  )}
                  <Typography
                    sx={{
                      fontSize: 13,
                      color: "#2ca58d",
                      fontWeight: 600,
                      ml: "auto",
                    }}
                  >
                    {item.duration}
                  </Typography>
                </Box>

                {item.reason && (
                  <Typography
                    sx={{
                      fontSize: 13,
                      color: secondaryColor,
                      overflow: "hidden",
                      textOverflow: "ellipsis",
                      whiteSpace: "nowrap",
                    }}
                  >
                    {item.reason}
                  </Typography>
                )}

                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "space-between",
                    alignItems: "center",
                    mt: 1,
                  }}
                >
                  <Typography sx={{ fontSize: 11, color: secondaryColor, opacity: 0.8 }}>
                    #{item.leave_id}
                  </Typography>
                  {item.attachment && (
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.3 }}>
                      <AttachFile
                        sx={{
                          fontSize: 14,
                          color: "#2ca58d",
                          transform: "rotate(45deg)",
                        }}
                      />
                      <Typography sx={{ fontSize: 11, color: secondaryColor }}>
                        แนบเอกสาร
                      </Typography>
                    </Box>
                  )}
                </Box>
              </Paper>
            );
          })}

          {pagination.total_pages > 1 && (
            <Box sx={{ display: "flex", justifyContent: "center", mt: 2, mb: 2 }}>
              <Pagination
                count={pagination.total_pages}
                page={pagination.current_page}
                onChange={handlePageChange}
                size="small"
                sx={{
                  "& .MuiPaginationItem-root": {
                    fontWeight: 600,
                    "&.Mui-selected": {
                      bgcolor: "#2ca58d",
                      color: "white",
                    },
                  },
                }}
              />
            </Box>
          )}
        </Box>
      )}

      <Fab
        onClick={() => navigate(formPath)}
        sx={{
          position: "fixed",
          bottom: "calc(120px + env(safe-area-inset-bottom, 0px))",
          right: 20,
          bgcolor: "#2ca58d",
          color: "white",
          boxShadow: "0 4px 20px rgba(44,165,141,0.4)",
          "&:hover": {
            bgcolor: "#248f7a",
            boxShadow: "0 6px 24px rgba(44,165,141,0.5)",
          },
        }}
      >
        <Add />
      </Fab>
    </AppLayout>
  );
};

export default LeaveHistoryScreen;
