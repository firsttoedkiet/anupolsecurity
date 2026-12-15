import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  InputAdornment,
  CircularProgress,
  Pagination,
  Fab,
  useTheme,
  Chip,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import { Search, Add, CalendarMonth, ArrowForward, Description } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";

interface ResignationHistoryItem {
  id: number;
  form_no: string;
  full_name?: string;
  form_date?: string;
  resign_effective_date?: string;
  resignation_reason?: string;
  created_at?: string;
}

type ResignationHistoryScreenProps = {
  formPath: string;
  detailPath: string;
};

const ResignationHistoryScreen = ({ formPath, detailPath }: ResignationHistoryScreenProps) => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [searchQuery, setSearchQuery] = useState("");
  const [loading, setLoading] = useState(true);
  const [historyData, setHistoryData] = useState<ResignationHistoryItem[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
  });

  const fetchHistory = async (page = 1, search = "") => {
    try {
      setLoading(page === 1);
      let queryString = `page=${page}&per_page=10`;
      if (search) {
        queryString += `&search=${encodeURIComponent(search)}`;
      }
      const response = await Get(`resignation-form/history?${queryString}`);
      const res = response?.data;
      if (res?.success) {
        setHistoryData(res.data ?? []);
        setPagination(res.pagination ?? { current_page: 1, total_pages: 1, total: 0 });
      } else {
        AddAlert("ไม่สามารถดึงประวัติใบลาออกได้", "error");
      }
    } catch (error) {
      console.error("Error fetching resignation history:", error);
      AddAlert("เกิดข้อผิดพลาดในการดึงประวัติใบลาออก", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchHistory();
  }, []);

  useEffect(() => {
    const timeoutId = setTimeout(() => {
      fetchHistory(1, searchQuery);
    }, 500);
    return () => clearTimeout(timeoutId);
  }, [searchQuery]);

  const handlePageChange = (_event: unknown, page: number) => {
    fetchHistory(page, searchQuery);
  };

  const labelColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342";
  const secondaryColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#64748b";

  const formatDisplayDate = (ymd?: string) => {
    if (!ymd) return "-";
    const [y, m, d] = ymd.split("-");
    if (!y || !m || !d) return ymd;
    return `${d}/${m}/${y}`;
  };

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
      title="ประวัติใบลาออก"
      containerSx={{
        backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        pb: 10,
      }}
    >
      <Box sx={{ px: 2, pt: 1, pb: 2 }}>
        <Typography
          sx={{
            fontWeight: 800,
            fontSize: "22px",
            color: labelColor,
            textAlign: "center",
            letterSpacing: "0.5px",
            mb: 0.5,
          }}
        >
          ประวัติใบลาออก
        </Typography>
        <Typography
          sx={{
            fontSize: 13,
            color: secondaryColor,
            textAlign: "center",
            mb: 2.5,
            opacity: 0.8,
          }}
        >
          รายการคำขอลาออกทั้งหมดที่ยื่นในระบบ
        </Typography>

        <TextField
          fullWidth
          placeholder="ค้นหาเลขที่ใบ / ชื่อ / เหตุผล..."
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          size="small"
          sx={{
            "& .MuiOutlinedInput-root": {
              borderRadius: "16px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "white",
              fontSize: 14,
              border: "1px solid",
              borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.08)" : "rgba(44,165,141,0.15)",
              boxShadow: theme.palette.mode === "dark" ? "none" : "0 4px 16px rgba(10,35,66,0.04)",
              transition: "all 0.3s ease",
              "& fieldset": { border: "none" },
              "&:hover": {
                borderColor: "rgba(44,165,141,0.4)",
                boxShadow: "0 6px 20px rgba(44,165,141,0.08)",
              },
              "&.Mui-focused": {
                borderColor: "#2ca58d",
                boxShadow: "0 8px 24px rgba(44,165,141,0.15)",
              },
            },
          }}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <Search sx={{ color: "#2ca58d", fontSize: 20, ml: 0.5 }} />
              </InputAdornment>
            ),
          }}
        />

        <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mt: 2, px: 0.5 }}>
          <Typography
            sx={{
              fontSize: 13,
              color: secondaryColor,
              fontWeight: 600,
            }}
          >
            ทั้งหมด {pagination.total} รายการ
          </Typography>
        </Box>
      </Box>

      {loading ? (
        <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      ) : historyData.length === 0 ? (
        <Box sx={{ textAlign: "center", py: 6, px: 3 }}>
          <Description sx={{ fontSize: 48, color: secondaryColor, mb: 1 }} />
          <Typography sx={{ color: secondaryColor }}>ยังไม่มีประวัติใบลาออก</Typography>
        </Box>
      ) : (
        <Box sx={{ px: 2, display: "flex", flexDirection: "column", gap: 1.5 }}>
          {historyData.map((item) => (
            <Paper
              key={item.id}
              elevation={0}
              onClick={() => navigate(`${detailPath}/${item.id}`)}
              sx={{
                p: 2.5,
                borderRadius: "18px",
                bgcolor: theme.palette.mode === "dark" ? "rgba(16,34,30,0.6)" : "white",
                border: "1px solid",
                borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.05)" : "rgba(44,165,141,0.12)",
                boxShadow: theme.palette.mode === "dark" ? "0 4px 20px rgba(0,0,0,0.15)" : "0 4px 16px rgba(10,35,66,0.04)",
                cursor: "pointer",
                position: "relative",
                overflow: "hidden",
                transition: "all 0.3s cubic-bezier(0.4, 0, 0.2, 1)",
                "&:hover, &:active": {
                  transform: "translateY(-3px)",
                  borderColor: "rgba(44,165,141,0.35)",
                  boxShadow: theme.palette.mode === "dark" 
                    ? "0 8px 30px rgba(44,165,141,0.15)" 
                    : "0 8px 24px rgba(44,165,141,0.12)",
                },
                "&::before": {
                  content: '""',
                  position: "absolute",
                  left: 0,
                  top: 0,
                  bottom: 0,
                  width: "5px",
                  background: "linear-gradient(180deg, #2ca58d 0%, #1a7f6c 100%)",
                }
              }}
            >
              <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1.5 }}>
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Typography sx={{ fontWeight: 800, color: "#2ca58d", fontSize: "16px", letterSpacing: "0.5px" }}>
                    {item.form_no}
                  </Typography>
                  <Typography sx={{ fontSize: "13px", color: secondaryColor, fontWeight: 500, mt: 0.5 }}>
                    {item.full_name}
                  </Typography>
                </Box>
                
                <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                  <Chip
                    label="ใบลาออก"
                    size="small"
                    sx={{
                      fontWeight: 600,
                      fontSize: "11px",
                      color: "#2ca58d",
                      bgcolor: theme.palette.mode === "dark" ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)",
                      border: "1px solid rgba(44,165,141,0.2)",
                      height: 22,
                      borderRadius: "6px",
                    }}
                  />
                  <ArrowForward sx={{ color: secondaryColor, fontSize: 16, opacity: 0.6 }} />
                </Box>
              </Box>

              <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
                <CalendarMonth sx={{ fontSize: 16, color: "#2ca58d" }} />
                <Typography sx={{ fontSize: "13px", color: labelColor, fontWeight: 500 }}>
                  มีผลลาออกวันที่: <Box component="span" sx={{ color: "#2ca58d", fontWeight: 700 }}>{formatDisplayDate(item.resign_effective_date)}</Box>
                </Typography>
              </Box>

              {item.resignation_reason && (
                <Box 
                  sx={{ 
                    p: 1.25, 
                    borderRadius: "10px", 
                    bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.03)" : "rgba(44,165,141,0.04)",
                    borderLeft: "2px solid rgba(44,165,141,0.3)",
                    mb: 1.5
                  }}
                >
                  <Typography
                    sx={{
                      fontSize: "12px",
                      color: secondaryColor,
                      fontStyle: "italic",
                      overflow: "hidden",
                      textOverflow: "ellipsis",
                      whiteSpace: "nowrap",
                    }}
                  >
                    "{item.resignation_reason}"
                  </Typography>
                </Box>
              )}

              {item.created_at && (
                <Box sx={{ display: "flex", justifyContent: "flex-end" }}>
                  <Typography sx={{ fontSize: "11px", color: secondaryColor, opacity: 0.75 }}>
                    ส่งคำขอเมื่อ {item.created_at}
                  </Typography>
                </Box>
              )}
            </Paper>
          ))}

          {pagination.total_pages > 1 && (
            <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
              <Pagination
                count={pagination.total_pages}
                page={pagination.current_page}
                onChange={handlePageChange}
                color="primary"
                size="small"
              />
            </Box>
          )}
        </Box>
      )}

      <Fab
        color="primary"
        aria-label="add"
        variant="extended"
        onClick={() => navigate(formPath)}
        sx={{
          position: "fixed",
          bottom: "calc(88px + env(safe-area-inset-bottom, 0px))",
          right: 20,
          background: "linear-gradient(135deg, #2ca58d 0%, #1a7f6c 100%)",
          color: "white",
          px: 2.5,
          fontWeight: 700,
          boxShadow: "0 6px 20px rgba(44,165,141,0.4)",
          "&:hover, &:active": {
            background: "linear-gradient(135deg, #238f7a 0%, #156d5c 100%)",
            boxShadow: "0 8px 24px rgba(44,165,141,0.5)",
            transform: "scale(1.03)",
          },
          transition: "all 0.2s ease-in-out",
        }}
      >
        <Add sx={{ mr: 1, fontSize: 20 }} />
        เขียนใบลาออก
      </Fab>
    </AppLayout>
  );
};

export default ResignationHistoryScreen;
