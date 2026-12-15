import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  TextField,
  InputAdornment,
  CircularProgress,
  Pagination,
  Chip,
  Button,
  Fab,
  useTheme,
  Fade,
  Grow,
  Divider,
} from "@mui/material";
import {
  Search,
  Description,
  DateRange,
  ChevronRight,
  MonetizationOnOutlined,
  Person,
  Add,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface AcceptTheDebtItem {
  id: number;
  document_no: string;
  document_date: string;
  debtor_name: string;
  guard_name: string;
  amount: number;
  status: string;
  status_label: string;
  created_at: string;
}

const AcceptTheDebtHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const perms = auth?.user?.permissions ?? [];
  const canCreate = perms.includes("create accept the debt") || perms.includes("manage accept the debt");

  const [searchQuery, setSearchQuery] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [data, setData] = useState<AcceptTheDebtItem[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
  });

  const fetchList = async (page = 1, status = "", append = false) => {
    try {
      if (append) {
        setLoadingMore(true);
      } else {
        setLoading(page === 1);
      }
      let queryString = `page=${page}&per_page=10`;
      if (status) queryString += `&status=${encodeURIComponent(status)}`;
      const response = await Get(`accept-the-debt/manager/list?${queryString}`);
      if (response.data.success) {
        if (append) {
          setData((prev) => [...prev, ...response.data.data]);
        } else {
          setData(response.data.data);
        }
        setPagination(response.data.pagination);
      } else {
        AddAlert("ไม่สามารถดึงข้อมูลรับสภาพหนี้ได้", "error");
      }
    } catch (error) {
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
      setLoadingMore(false);
    }
  };

  useEffect(() => {
    fetchList();
  }, []);

  useEffect(() => {
    fetchList(1, statusFilter);
  }, [statusFilter]);

  const handlePageChange = (_event: unknown, page: number) => {
    fetchList(page, statusFilter);
  };

  const handleLoadMore = () => {
    if (pagination.current_page < pagination.total_pages) {
      fetchList(pagination.current_page + 1, statusFilter, true);
    }
  };

  const formatCurrency = (v: number | null | undefined): string => {
    if (v == null) return "0.00";
    return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const statusConfig: Record<string, { label: string; color: string; bg: string; dot: string }> = {
    completed: {
      label: "เสร็จสิ้น",
      color: isDark ? "#fff" : "#0d9488",
      bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)",
      dot: "#2ca58d",
    },
    pending: {
      label: "รอดำเนินการ",
      color: isDark ? "#fff" : "#d97706",
      bg: isDark ? "rgba(245,158,11,0.2)" : "#fef3c7",
      dot: "#f59e0b",
    },
  };

  const getStatusConfig = (status: string) =>
    statusConfig[status] || {
      label: status,
      color: secondaryColor,
      bg: isDark ? "rgba(148,163,184,0.2)" : "#f1f5f9",
      dot: "#94a3b8",
    };

  const filteredData = searchQuery
    ? data.filter(
        (item) =>
          item.document_no?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.document_date?.includes(searchQuery) ||
          item.debtor_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.guard_name?.toLowerCase().includes(searchQuery.toLowerCase())
      )
    : data;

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
      title="รับสภาพหนี้"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 10,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Fade in={true} timeout={500}>
        <Box>
          <Box
            sx={{
              px: { xs: 2.5, sm: 3 },
              pt: 3,
              pb: 4,
              borderBottomLeftRadius: 30,
              borderBottomRightRadius: 30,
              background: isDark
                ? "linear-gradient(135deg, rgba(44,165,141,0.15) 0%, rgba(16,34,30,1) 40%, #10221e 100%)"
                : "linear-gradient(135deg, rgba(44,165,141,0.08) 0%, #ffffff 35%, rgba(44,165,141,0.04) 100%)",
              boxShadow: isDark ? "0 4px 20px rgba(0,0,0,0.2)" : "0 4px 24px rgba(44,165,141,0.06)",
              mb: 3,
              position: "relative",
              overflow: "hidden",
            }}
          >
            <Box sx={{ position: "absolute", top: -40, right: -30, width: 140, height: 140, borderRadius: "50%", background: "rgba(44,165,141,0.1)", filter: "blur(8px)" }} />
            <Box sx={{ position: "absolute", bottom: -20, left: -20, width: 80, height: 80, borderRadius: "50%", background: "rgba(44,165,141,0.06)", filter: "blur(6px)" }} />
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2.5, position: "relative" }}>
              <Box sx={{ width: 48, height: 48, borderRadius: 4, bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center" }}>
                <Description sx={{ color: "#fff", fontSize: 26 }} />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 22, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                  รับสภาพหนี้
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                  รายการหนังสือยอมรับสภาพหนี้ทั้งหมด {pagination.total} รายการ
                </Typography>
              </Box>
            </Box>

            <TextField
              fullWidth
              placeholder="ค้นหาเลขที่ / ชื่อพนักงาน / วันที่..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              size="medium"
              sx={{
                "& .MuiOutlinedInput-root": {
                  borderRadius: 4,
                  bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#ffffff",
                  fontSize: 14.5,
                  boxShadow: isDark ? "inset 0 2px 4px rgba(0,0,0,0.2)" : "0 2px 10px rgba(0,0,0,0.02)",
                  "& fieldset": { borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(44,165,141,0.2)", borderWidth: 1.5 },
                  "&:hover fieldset": { borderColor: "#2ca58d", borderWidth: 1.5 },
                  "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 2 },
                  "& input::placeholder": {
                    color: isDark ? "rgba(255,255,255,0.4)" : "rgba(0,0,0,0.4)",
                    opacity: 1,
                  },
                },
              }}
              InputProps={{
                startAdornment: (
                  <InputAdornment position="start">
                    <Search sx={{ color: "#2ca58d", fontSize: 22 }} />
                  </InputAdornment>
                ),
              }}
            />

            <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mt: 2.5, position: "relative" }}>
              {[
                { val: "", label: "ทั้งหมด" },
                { val: "pending", label: "รอดำเนินการ" },
                { val: "completed", label: "เสร็จสิ้น" },
              ].map((s) => {
                const isSelected = statusFilter === s.val;
                const chipBg = isSelected ? "#2ca58d" : isDark ? "rgba(255,255,255,0.05)" : "#ffffff";
                return (
                  <Chip
                    key={s.val || "all"}
                    label={s.label}
                    onClick={() => setStatusFilter(s.val)}
                    sx={{
                      fontWeight: isSelected ? 700 : 500,
                      fontSize: 13,
                      height: 36,
                      px: 1,
                      borderRadius: 2.5,
                      bgcolor: chipBg,
                      color: isSelected ? "#ffffff" : secondaryColor,
                      boxShadow: isSelected ? "0 4px 12px rgba(44,165,141,0.35)" : "0 2px 6px rgba(0,0,0,0.02)",
                      border: "1px solid",
                      borderColor: isSelected ? "transparent" : "rgba(44,165,141,0.2)",
                      transition: "all 0.2s",
                    }}
                  />
                );
              })}
            </Box>
          </Box>
        </Box>
      </Fade>

      <Box sx={{ px: { xs: 2.5, sm: 3 }, display: "flex", flexDirection: "column", gap: 2 }}>
        {loading ? (
          <Fade in={true}>
            <Box sx={{ textAlign: "center", py: 8, display: "flex", flexDirection: "column", alignItems: "center" }}>
              <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
              <Typography sx={{ mt: 2, color: secondaryColor, fontSize: 14, fontWeight: 500 }}>
                กำลังโหลดข้อมูล...
              </Typography>
            </Box>
          </Fade>
        ) : filteredData.length === 0 ? (
          <Fade in={true}>
            <Box
              sx={{
                textAlign: "center",
                py: 8,
                px: 3,
                display: "flex",
                flexDirection: "column",
                alignItems: "center",
                bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                borderRadius: "16px",
                border: "2px dashed",
                borderColor: "rgba(44,165,141,0.2)",
              }}
            >
              <Box sx={{ width: 80, height: 80, borderRadius: "50%", bgcolor: "rgba(44,165,141,0.1)", display: "flex", alignItems: "center", justifyContent: "center", mb: 2.5 }}>
                <Description sx={{ fontSize: 36, color: "#2ca58d", opacity: 0.6 }} />
              </Box>
              <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 700, mb: 0.5 }}>
                {searchQuery ? "ไม่พบเอกสารที่ค้นหา" : "ยังไม่มีหนังสือรับสภาพหนี้"}
              </Typography>
              <Typography sx={{ color: secondaryColor, fontSize: 14 }}>
                {searchQuery ? "ลองเปลี่ยนคำค้นหาหรือตัวกรองดู" : "เอกสารจะแสดงที่นี่เมื่อมีการสร้าง"}
              </Typography>
            </Box>
          </Fade>
        ) : (
          <>
            {filteredData.map((item, index) => {
              const cfg = getStatusConfig(item.status);
              return (
                <Grow in={true} timeout={400 + Math.min(index, 5) * 150} key={item.id}>
                  <Box
                    onClick={() => navigate(`/accept-the-debt-management/${item.id}`)}
                    sx={{
                      p: 3,
                      borderRadius: "16px",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      borderLeft: "4px solid",
                      borderLeftColor: item.status === "completed" ? "#2ca58d" : item.status === "pending" ? "#f59e0b" : "rgba(44,165,141,0.3)",
                      boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      cursor: "pointer",
                      position: "relative",
                      overflow: "hidden",
                      transition: "transform 0.2s, box-shadow 0.2s",
                      "&:active": { transform: "scale(0.98)" },
                      "&:hover": {
                        borderColor: "rgba(44,165,141,0.4)",
                        boxShadow: isDark ? "0 8px 24px rgba(0,0,0,0.3)" : "0 6px 24px rgba(44,165,141,0.12)",
                      },
                    }}
                  >
                    <Box
                      sx={{
                        position: "absolute",
                        top: 20,
                        right: 20,
                        px: 1.5,
                        py: 0.5,
                        borderRadius: 3,
                        bgcolor: cfg.bg,
                        display: "flex",
                        alignItems: "center",
                        gap: 0.8,
                      }}
                    >
                      <Box sx={{ width: 6, height: 6, borderRadius: "50%", bgcolor: cfg.dot, boxShadow: `0 0 4px ${cfg.dot}` }} />
                      <Typography sx={{ fontSize: 12, fontWeight: 700, color: cfg.color }}>{cfg.label}</Typography>
                    </Box>

                    <Box sx={{ display: "flex", alignItems: "center", gap: 2, mb: 2 }}>
                      <Box
                        sx={{
                          width: 42,
                          height: 42,
                          borderRadius: "12px",
                          bgcolor: item.status === "completed" ? (isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)") : item.status === "pending" ? (isDark ? "rgba(245,158,11,0.2)" : "#fef3c7") : isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <MonetizationOnOutlined sx={{ color: item.status === "completed" ? "#2ca58d" : item.status === "pending" ? "#d97706" : "#2ca58d", fontSize: 20 }} />
                      </Box>
                      <Box>
                        <Typography sx={{ fontSize: 16, fontWeight: 700, color: labelColor, pr: 8 }}>{item.document_no || `#${item.id}`}</Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 0.5 }}>
                          <Person sx={{ fontSize: 14, color: secondaryColor }} />
                          <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500 }}>
                            {item.debtor_name} • {item.guard_name} • ออกเมื่อ: {item.created_at}
                          </Typography>
                        </Box>
                      </Box>
                    </Box>

                    <Divider sx={{ my: 2, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />

                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-end", gap: 3 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1.2, mb: 1 }}>
                          <DateRange sx={{ fontSize: 14, color: secondaryColor }} />
                          <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>วันที่เอกสาร</Typography>
                        </Box>
                        <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 600 }}>{item.document_date || "-"}</Typography>
                      </Box>
                      <Box sx={{ textAlign: "right", display: "flex", flexDirection: "column", alignItems: "flex-end", gap: 1, flexShrink: 0 }}>
                        <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500 }}>จำนวนเงิน</Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                          <Typography
                            sx={{
                              fontSize: 22,
                              fontWeight: 800,
                              color: item.status === "completed" ? "#2ca58d" : item.status === "pending" ? "#d97706" : labelColor,
                              letterSpacing: "-0.02em",
                            }}
                          >
                            <Box component="span" sx={{ fontSize: 13, fontWeight: 600, mr: 1, opacity: 0.8 }}>฿</Box>
                            {formatCurrency(item.amount)}
                          </Typography>
                          <ChevronRight sx={{ fontSize: 20, color: secondaryColor }} />
                        </Box>
                      </Box>
                    </Box>
                  </Box>
                </Grow>
              );
            })}

            {(pagination.total_pages > 1 || pagination.current_page < pagination.total_pages) && (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, mt: 1, mb: 1 }}>
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                  หน้า {pagination.current_page} จาก {pagination.total_pages} • รวม {pagination.total} รายการ
                </Typography>
                {pagination.current_page < pagination.total_pages && (
                  <Button
                    variant="outlined"
                    onClick={handleLoadMore}
                    disabled={loadingMore}
                    sx={{
                      minWidth: 160,
                      borderRadius: 3,
                      borderWidth: 1.5,
                      fontWeight: 600,
                      borderColor: "#2ca58d",
                      color: "#2ca58d",
                      "&:hover": { borderWidth: 1.5, borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" },
                    }}
                  >
                    {loadingMore ? <CircularProgress size={20} color="inherit" /> : `โหลดเพิ่มเติม (${data.length}/${pagination.total})`}
                  </Button>
                )}
                {pagination.total_pages > 1 && (
                  <Pagination
                    count={pagination.total_pages}
                    page={pagination.current_page}
                    onChange={handlePageChange}
                    size="medium"
                    shape="rounded"
                    showFirstButton
                    showLastButton
                    siblingCount={1}
                    boundaryCount={1}
                    sx={{
                      "& .MuiPaginationItem-root": {
                        fontWeight: 600,
                        "&.Mui-selected": {
                          bgcolor: "#2ca58d",
                          color: "#fff",
                          boxShadow: "0 4px 10px rgba(44,165,141,0.3)",
                          "&:hover": { bgcolor: "#248f7a" },
                        },
                      },
                    }}
                  />
                )}
              </Box>
            )}
          </>
        )}
      </Box>

      {canCreate && (
        <Fab
          onClick={() => navigate("/accept-the-debt-management/create")}
          sx={{
            position: "fixed",
            bottom: 88,
            right: 20,
            width: 58,
            height: 58,
            bgcolor: "#2ca58d",
            color: "#fff",
            boxShadow: "0 4px 24px rgba(44,165,141,0.45)",
            "&:hover": { bgcolor: "#248f7a", boxShadow: "0 6px 28px rgba(44,165,141,0.5)" },
            "&:active": { transform: "scale(0.95)" },
          }}
        >
          <Add sx={{ fontSize: 32 }} />
        </Fab>
      )}
    </AppLayout>
  );
};

export default AcceptTheDebtHistory;
