import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Pagination,
  Fab,
  IconButton,
  Dialog,
  Button,
  useTheme,
  Fade,
  Chip
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import { Add, Edit, DeleteOutline, EventBusy, CalendarMonth, DateRange } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { normalizePortalRole } from "@/Employee/employeePortalRoles";
import {
  DAY_OFF_PRIMARY,
  DAY_OFF_RANGE_ACCENT,
  dayOffCardTitleLine,
  dayOffThemeSurfaces,
} from "@/components/day-off/dayOffUi";

interface DayOffItem {
  id: number;
  entry_type: string;
  off_date?: string | null;
  range_start?: string | null;
  range_end?: string | null;
  note?: string | null;
  label?: string;
}

const DayOffHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Delete } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const isPatrolUser =
    auth?.user?.is_patrol_role === true ||
    normalizePortalRole(auth?.role) === "patrol" ||
    normalizePortalRole(auth?.user?.type) === "patrol";

  /** สายตรวจ: ลด padding ข้างให้การ์ดกว้างขึ้นเต็มความกว้างหน้าจอมากขึ้น */
  const pageGutterX = isPatrolUser ? 2 : 3;
  const listGutterX = isPatrolUser ? 1 : 2.5;
  const emptyStateMx = isPatrolUser ? 1 : 3;

  const [loading, setLoading] = useState(true);
  const [items, setItems] = useState<DayOffItem[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
  });
  const [deleteId, setDeleteId] = useState<number | null>(null);
  const [deleting, setDeleting] = useState(false);

  const fetchList = async (page = 1) => {
    try {
      setLoading(page === 1);
      const response = await Get(`guard/day-off?page=${page}&per_page=10`);
      const res = response?.data;
      if (res?.success) {
        setItems(res.data ?? []);
        setPagination(
          res.pagination ?? {
            current_page: 1,
            total_pages: 1,
            total: 0,
          }
        );
      } else {
        AddAlert(res?.message || "ไม่สามารถโหลดรายการวันหยุดได้", "error");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchList();
  }, []);

  const handlePageChange = (_: unknown, page: number) => {
    fetchList(page);
  };

  const confirmDelete = async () => {
    if (deleteId == null) return;
    try {
      setDeleting(true);
      const res = await Delete(`guard/day-off/${deleteId}`, {});
      if (res.data?.success) {
        AddAlert("ลบวันหยุดแล้ว", "success");
        setDeleteId(null);
        fetchList(pagination.current_page);
      } else {
        AddAlert(res.data?.message || "ลบไม่สำเร็จ", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "ลบไม่สำเร็จ", "error");
    } finally {
      setDeleting(false);
    }
  };

  const isDarkMode = theme.palette.mode === "dark";
  const primaryColor = DAY_OFF_PRIMARY;
  const { bgColor, cardBg: cardBgColor, labelColor } = dayOffThemeSurfaces(isDarkMode);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title="ประวัติการลาหยุด"
      containerSx={{
        backgroundColor: bgColor,
      }}
      contentSx={{ pt: 2, px: 0, pb: 12, overflowY: "auto" }}
    >
      <Box sx={{ px: pageGutterX, pt: 1, pb: 2 }}>
        <Typography sx={{ fontWeight: 800, fontSize: 24, color: labelColor, letterSpacing: -0.5 }}>
          ประวัติการลาหยุด
        </Typography>
        <Typography variant="body2" sx={{ mt: 1, color: isDarkMode ? "rgba(255,255,255,0.6)" : "#64748b", lineHeight: 1.5 }}>
          รายการแจ้งวันหยุดที่บันทึกในระบบ
        </Typography>
      </Box>

      {loading ? (
        <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", height: "40vh" }}>
          <CircularProgress sx={{ color: primaryColor }} />
        </Box>
      ) : items.length === 0 ? (
        <Fade in={true}>
          <Box sx={{ textAlign: "center", py: 8, px: pageGutterX, mt: 4, mx: emptyStateMx, borderRadius: "24px", bgcolor: isDarkMode ? "rgba(255,255,255,0.02)" : "rgba(0,0,0,0.02)" }}>
            <Box sx={{ width: 80, height: 80, borderRadius: "50%", bgcolor: isDarkMode ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.08)", display: "flex", alignItems: "center", justifyContent: "center", mx: "auto", mb: 2 }}>
              <EventBusy sx={{ fontSize: 36, color: primaryColor }} />
            </Box>
            <Typography sx={{ fontWeight: 600, fontSize: 16, color: labelColor, mb: 0.5 }}>ยังไม่มีประวัติการลา</Typography>
            <Typography variant="body2" color="text.secondary">แตะปุ่ม + ด้านล่างเพื่อเพิ่มการลาหยุดใหม่</Typography>
          </Box>
        </Fade>
      ) : (
        <Box sx={{ px: listGutterX, display: "flex", flexDirection: "column", gap: 2 }}>
          {items.map((row, index) => (
            <Fade in={true} style={{ transitionDelay: `${index * 50}ms` }} key={row.id}>
              <Paper
                elevation={0}
                sx={{
                  position: "relative",
                  overflow: "hidden",
                  borderRadius: "20px",
                  bgcolor: cardBgColor,
                  border: "1px solid",
                  borderColor: isDarkMode ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
                  boxShadow: isDarkMode ? "none" : "0 4px 20px rgba(0,0,0,0.03)",
                  transition: "all 0.2s ease-in-out",
                  "&:hover": {
                    transform: "translateY(-2px)",
                    boxShadow: isDarkMode ? "0 4px 20px rgba(0,0,0,0.2)" : "0 8px 30px rgba(0,0,0,0.06)",
                    borderColor: isDarkMode ? "rgba(44,165,141,0.3)" : "rgba(44,165,141,0.2)",
                  }
                }}
              >
                <Box sx={{ 
                  position: "absolute", 
                  left: 0, 
                  top: 0, 
                  bottom: 0, 
                  width: "6px", 
                  bgcolor: row.entry_type === "single" ? primaryColor : DAY_OFF_RANGE_ACCENT 
                }} />
                
                <Box sx={{ p: 2.5, pl: 3.5 }}>
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1.5 }}>
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                      <Box sx={{ 
                        display: "flex", 
                        alignItems: "center", 
                        justifyContent: "center",
                        width: 36,
                        height: 36,
                        borderRadius: "10px",
                        bgcolor: isDarkMode ? "rgba(255,255,255,0.05)" : "#f8fafc",
                        color: row.entry_type === "single" ? primaryColor : DAY_OFF_RANGE_ACCENT
                      }}>
                        {row.entry_type === "single" ? <CalendarMonth fontSize="small" /> : <DateRange fontSize="small" />}
                      </Box>
                      <Box>
                        <Chip 
                          label={row.entry_type === "single" ? "ลาหยุดรายวัน" : "ลาหยุดช่วงวัน"} 
                          size="small"
                          sx={{ 
                            height: 22, 
                            fontSize: "11px", 
                            fontWeight: 600,
                            bgcolor: row.entry_type === "single" ? "rgba(44,165,141,0.1)" : "rgba(79,195,247,0.1)",
                            color: row.entry_type === "single" ? primaryColor : (isDarkMode ? "#81d4fa" : "#0288d1"),
                            mb: 0.5
                          }} 
                        />
                        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 16 }}>
                          {dayOffCardTitleLine(row)}
                        </Typography>
                      </Box>
                    </Box>

                    <Box sx={{ display: "flex", gap: 0.5, bgcolor: isDarkMode ? "rgba(0,0,0,0.2)" : "#f8fafc", borderRadius: "12px", p: 0.5 }}>
                      <IconButton
                        size="small"
                        aria-label="edit"
                        onClick={() => navigate(`/driver/day-off/edit/${row.id}`)}
                        sx={{ 
                          color: primaryColor,
                          "&:hover": { bgcolor: "rgba(44,165,141,0.1)" }
                        }}
                      >
                        <Edit sx={{ fontSize: 18 }} />
                      </IconButton>
                      <IconButton
                        size="small"
                        aria-label="delete"
                        onClick={() => setDeleteId(row.id)}
                        sx={{ 
                          color: theme.palette.error.main,
                          "&:hover": { bgcolor: "rgba(211,47,47,0.1)" }
                        }}
                      >
                        <DeleteOutline sx={{ fontSize: 18 }} />
                      </IconButton>
                    </Box>
                  </Box>

                  {row.note && (
                    <Box sx={{ 
                      mt: 1.5, 
                      p: 1.5, 
                      borderRadius: "12px", 
                      bgcolor: isDarkMode ? "rgba(255,255,255,0.03)" : "#f8fafc",
                      border: "1px dashed",
                      borderColor: isDarkMode ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)"
                    }}>
                      <Typography variant="body2" sx={{ color: isDarkMode ? "rgba(255,255,255,0.7)" : "#475569", display: "flex", alignItems: "flex-start", gap: 1 }}>
                        <span style={{ opacity: 0.7 }}>หมายเหตุ:</span> {row.note}
                      </Typography>
                    </Box>
                  )}
                </Box>
              </Paper>
            </Fade>
          ))}
        </Box>
      )}

      {pagination.total_pages > 1 && (
        <Box sx={{ display: "flex", justifyContent: "center", pt: 4, pb: 2 }}>
          <Pagination
            count={pagination.total_pages}
            page={pagination.current_page}
            onChange={handlePageChange}
            color="primary"
            sx={{ 
              "& .MuiPaginationItem-root": { 
                borderRadius: "10px",
                fontWeight: 600,
              },
              "& .Mui-selected": {
                bgcolor: `${primaryColor} !important`,
                color: "#fff",
                boxShadow: `0 4px 12px ${isDarkMode ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.3)"}`
              }
            }}
          />
        </Box>
      )}

      <Fab
        color="primary"
        aria-label="add"
        onClick={() => navigate("/driver/day-off/form")}
        sx={{
          position: "fixed",
          bottom: 88,
          right: 24,
          bgcolor: primaryColor,
          boxShadow: `0 8px 24px ${isDarkMode ? "rgba(44,165,141,0.3)" : "rgba(44,165,141,0.4)"}`,
          "&:hover": { 
            bgcolor: "#248a75",
            transform: "scale(1.05)"
          },
          transition: "all 0.2s",
          width: 60,
          height: 60,
        }}
      >
        <Add sx={{ fontSize: 28 }} />
      </Fab>

      <Dialog 
        open={deleteId !== null} 
        onClose={() => !deleting && setDeleteId(null)}
        PaperProps={{
          sx: {
            borderRadius: "24px",
            bgcolor: cardBgColor,
            backgroundImage: "none",
            width: "100%",
            maxWidth: 400,
            m: 2
          }
        }}
      >
        <Box sx={{ p: 3, textAlign: "center" }}>
          <Box sx={{ 
            width: 64, 
            height: 64, 
            borderRadius: "50%", 
            bgcolor: "rgba(211,47,47,0.1)", 
            display: "flex", 
            alignItems: "center", 
            justifyContent: "center", 
            mx: "auto", 
            mb: 2 
          }}>
            <DeleteOutline sx={{ fontSize: 32, color: theme.palette.error.main }} />
          </Box>
          <Typography sx={{ fontWeight: 800, fontSize: 20, color: labelColor, mb: 1 }}>
            ยืนยันการลบ
          </Typography>
          <Typography sx={{ color: isDarkMode ? "rgba(255,255,255,0.7)" : "#64748b", mb: 3 }}>
            คุณต้องการลบรายการวันหยุดนี้ใช่หรือไม่?<br/>การกระทำนี้ไม่สามารถย้อนกลับได้
          </Typography>
          <Box sx={{ display: "flex", gap: 1.5 }}>
            <Button 
              fullWidth
              variant="outlined"
              onClick={() => setDeleteId(null)} 
              disabled={deleting}
              sx={{ 
                borderRadius: "14px", 
                py: 1.2, 
                fontWeight: 600,
                borderColor: isDarkMode ? "rgba(255,255,255,0.2)" : "rgba(0,0,0,0.1)",
                color: labelColor,
                "&:hover": {
                  borderColor: isDarkMode ? "rgba(255,255,255,0.3)" : "rgba(0,0,0,0.2)",
                  bgcolor: isDarkMode ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.02)",
                }
              }}
            >
              ยกเลิก
            </Button>
            <Button 
              fullWidth
              variant="contained"
              color="error" 
              onClick={confirmDelete} 
              disabled={deleting}
              disableElevation
              sx={{ 
                borderRadius: "14px", 
                py: 1.2, 
                fontWeight: 600,
                "&:hover": {
                  boxShadow: "0 4px 12px rgba(211,47,47,0.2)"
                }
              }}
            >
              {deleting ? <CircularProgress size={24} color="inherit" /> : "ลบรายการ"}
            </Button>
          </Box>
        </Box>
      </Dialog>
    </AppLayout>
  );
};

export default DayOffHistory;
