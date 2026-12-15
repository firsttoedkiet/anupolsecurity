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
  useTheme,
  Fade,
  Grow,
  Divider
} from "@mui/material";
import { 
  Search, 
  ReceiptLong, 
  DateRange, 
  ChevronRight,
  AccountBalanceWalletOutlined
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const PayrollHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [searchQuery, setSearchQuery] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [data, setData] = useState<any[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
  });

  const fetchHistory = async (page = 1, status = "", append = false) => {
    try {
      if (append) {
        setLoadingMore(true);
      } else {
        setLoading(page === 1);
      }
      let queryString = `page=${page}&per_page=4`;
      if (status) queryString += `&status=${encodeURIComponent(status)}`;
      const response = await Get(`payroll/history?${queryString}`);
      if (response.data.success) {
        if (append) {
          setData((prev) => [...prev, ...response.data.data]);
        } else {
          setData(response.data.data);
        }
        setPagination(response.data.pagination);
      } else {
        AddAlert("ไม่สามารถดึงข้อมูลสลิปเงินเดือนได้", "error");
      }
    } catch (error) {
      console.error("Error fetching payroll history:", error);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
      setLoadingMore(false);
    }
  };

  useEffect(() => {
    fetchHistory();
  }, []);

  useEffect(() => {
    fetchHistory(1, statusFilter);
  }, [statusFilter]);

  const handlePageChange = (_event: any, page: number) => {
    fetchHistory(page, statusFilter);
  };

  const handleLoadMore = () => {
    if (pagination.current_page < pagination.total_pages) {
      fetchHistory(pagination.current_page + 1, statusFilter, true);
    }
  };

  const formatCurrency = (v: any): string => {
    if (v == null || v === '') return '0.00';
    const num = typeof v === 'number' ? v : parseFloat(String(v).replace(/[^\d.-]/g, ''));
    return isNaN(num) ? '0.00' : num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const isDark = theme.palette.mode === "dark";
  
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.8)" : "#0a2342";

  const statusConfig: Record<string, { label: string; color: string; bg: string; dot: string }> = {
    Paid: {
      label: "ชำระแล้ว",
      color: isDark ? "#fff" : "#0d9488",
      bg: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.12)",
      dot: "#2ca58d",
    },
    Unpaid: {
      label: "รอชำระ",
      color: isDark ? "#fff" : "#d97706",
      bg: isDark ? "rgba(245,158,11,0.2)" : "#fef3c7",
      dot: "#f59e0b",
    },
  };

  const getStatusConfig = (status: string) =>
    statusConfig[status] || {
      label: status,
      color: isDark ? "#fff" : "#64748b",
      bg: isDark ? "rgba(148,163,184,0.2)" : "#f1f5f9",
      dot: "#94a3b8",
    };

  const filteredData = searchQuery
    ? data.filter(
        (item) =>
          item.payroll_no?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.start_date?.includes(searchQuery) ||
          item.end_date?.includes(searchQuery) ||
          item.payment_date?.includes(searchQuery) ||
          (item.salary_month && String(item.salary_month).toLowerCase().includes(searchQuery.toLowerCase()))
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
      title="ประวัติสลิปเงินเดือน"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 18,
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
                ? "linear-gradient(135deg, rgba(44,165,141,0.15) 0%, rgba(10,35,66,0.95) 40%, #10221e 100%)"
                : "linear-gradient(135deg, rgba(44,165,141,0.1) 0%, #ffffff 35%, #f6f8f8 100%)",
              boxShadow: isDark ? "0 4px 20px rgba(0,0,0,0.2)" : "0 4px 24px rgba(44,165,141,0.08)",
              mb: 3,
              position: "relative",
              overflow: "hidden",
            }}
          >
            <Box sx={{ position: "absolute", top: -40, right: -30, width: 140, height: 140, borderRadius: "50%", background: "rgba(44,165,141,0.12)", filter: "blur(8px)" }} />
            <Box sx={{ position: "absolute", bottom: -20, left: -20, width: 80, height: 80, borderRadius: "50%", background: "rgba(44,165,141,0.08)", filter: "blur(6px)" }} />
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2.5, position: "relative" }}>
              <Box sx={{ width: 48, height: 48, borderRadius: "12px", bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center", boxShadow: "0 4px 14px rgba(44,165,141,0.4)" }}>
                <AccountBalanceWalletOutlined sx={{ color: "#fff", fontSize: 26 }} />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 22, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                  ประวัติสลิปเงินเดือน
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                  สรุปรวมเอกสารรายได้ทั้งหมด {pagination.total} รายการ
                </Typography>
              </Box>
            </Box>

            <TextField
              fullWidth
              placeholder="ค้นหาเลขที่ / วันที่ / วันที่จ่าย / เดือน-ปี..."
              value={searchQuery}
              onChange={(e) => setSearchQuery(e.target.value)}
              size="medium"
              sx={{
                "& .MuiOutlinedInput-root": {
                  borderRadius: "12px",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                  fontSize: 14.5,
                  "& fieldset": { borderColor: "rgba(44,165,141,0.25)", borderWidth: 1.5 },
                  "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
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
                { val: "", label: "ทั้งหมด", color: "primary" },
                { val: "Paid", label: "ชำระแล้ว", color: "green" },
                { val: "Unpaid", label: "รอชำระ", color: "amber" },
              ].map((s) => {
                const isSelected = statusFilter === s.val;
                const chipBg = isSelected
                  ? s.color === "green"
                    ? "#2ca58d"
                    : s.color === "amber"
                      ? (isDark ? "rgba(245,158,11,0.4)" : "#d97706")
                      : "#2ca58d"
                  : isDark ? "rgba(255,255,255,0.06)" : "white";
                const chipBorder = isSelected ? "transparent" : "rgba(44,165,141,0.25)";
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
                      borderRadius: "10px",
                      bgcolor: chipBg,
                      color: isSelected ? "#ffffff" : secondaryColor,
                      border: "1px solid",
                      borderColor: chipBorder,
                      transition: "all 0.2s",
                      "&:hover": { bgcolor: isSelected ? chipBg : "rgba(44,165,141,0.08)" },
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
                bgcolor: isDark ? "rgba(10,35,66,0.3)" : "white",
                borderRadius: "16px",
                border: "1px dashed",
                borderColor: "rgba(44,165,141,0.3)",
              }}
            >
              <Box
                sx={{
                  width: 80,
                  height: 80,
                  borderRadius: "50%",
                  bgcolor: "rgba(44,165,141,0.12)",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  mb: 2.5,
                }}
              >
                <ReceiptLong sx={{ fontSize: 36, color: "#2ca58d", opacity: 0.9 }} />
              </Box>
              <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 700, mb: 0.5 }}>
                {searchQuery ? "ไม่พบเอกสารที่ค้นหา" : "ยังไม่มีประวัติสลิปเงินเดือน"}
              </Typography>
              <Typography sx={{ color: secondaryColor, fontSize: 14 }}>
                {searchQuery ? "ลองเปลี่ยนคำค้นหาหรือตัวกรองดูนะ" : "สลิปเงินเดือนจะแสดงที่นี่เมื่อมีการสร้าง"}
              </Typography>
            </Box>
          </Fade>
        ) : (
          <>
            {filteredData.map((item: any, index: number) => {
              const cfg = getStatusConfig(item.status);
              const statusText = item.status_label || cfg.label;
              return (
                <Grow in={true} timeout={400 + (Math.min(index, 5) * 150)} key={item.id}>
                  <Box
                    onClick={() => navigate(`/driver/payroll/${item.id}`)}
                    sx={{
                      p: 3,
                      borderRadius: "16px",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      borderLeft: "4px solid",
                      borderLeftColor: item.status === "Paid" ? "#2ca58d" : item.status === "Unpaid" ? "#f59e0b" : "rgba(44,165,141,0.4)",
                      boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      cursor: "pointer",
                      position: "relative",
                      overflow: "hidden",
                      transition: "transform 0.2s, box-shadow 0.2s",
                      "&:active": { transform: "scale(0.98)" },
                      "&:hover": {
                        boxShadow: isDark ? "none" : "0 6px 24px rgba(44,165,141,0.12)",
                        borderColor: "rgba(44,165,141,0.35)",
                      },
                    }}
                  >
                    {/* Status Badge */}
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
                      <Typography sx={{ fontSize: 12, fontWeight: 700, color: cfg.color }}>
                        {statusText}
                      </Typography>
                    </Box>

                    <Box sx={{ display: "flex", alignItems: "center", gap: 2, mb: 2 }}>
                      <Box
                        sx={{
                          width: 42,
                          height: 42,
                          borderRadius: "12px",
                          bgcolor: item.status === "Paid" ? "rgba(44,165,141,0.15)" : item.status === "Unpaid" ? (isDark ? "rgba(245,158,11,0.2)" : "#fef3c7") : "rgba(44,165,141,0.1)",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <ReceiptLong sx={{ color: item.status === "Paid" ? "#2ca58d" : item.status === "Unpaid" ? "#d97706" : "#2ca58d", fontSize: 20 }} />
                      </Box>
                      <Box>
                        <Typography sx={{ fontSize: 16, fontWeight: 700, color: labelColor, pr: 8 }}>
                          {item.payroll_no}
                        </Typography>
                        <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500, opacity: 0.9 }}>
                          ออกเมื่อ: {item.created_at}
                        </Typography>
                      </Box>
                    </Box>

                    <Divider sx={{ my: 2, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />

                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-end", gap: 3 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1.2, mb: 1 }}>
                          <DateRange sx={{ fontSize: 14, color: "#2ca58d" }} />
                          <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                            รอบบิล
                          </Typography>
                        </Box>
                        <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 600 }}>
                          {item.start_date && item.end_date ? `${item.start_date} ถึง ${item.end_date}` : "-"}
                        </Typography>
                        {item.salary_month ? (
                          <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500, mt: 0.5 }}>
                            เดือน/ปี: {item.salary_month}
                          </Typography>
                        ) : null}
                        {item.payment_date ? (
                          <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500, mt: 0.25 }}>
                            วันที่จ่าย: {item.payment_date}
                          </Typography>
                        ) : null}
                      </Box>
                      <Box sx={{ textAlign: "right", display: "flex", flexDirection: "column", alignItems: "flex-end", gap: 1, flexShrink: 0 }}>
                        <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500 }}>
                          ยอดสุทธิ
                        </Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                          <Typography
                            sx={{
                              fontSize: 22,
                              fontWeight: 800,
                              color: item.status === "Paid" ? "#2ca58d" : item.status === "Unpaid" ? "#d97706" : labelColor,
                              letterSpacing: "-0.02em",
                            }}
                          >
                            <Typography component="span" sx={{ fontSize: 13, fontWeight: 600, mr: 1, opacity: 0.8 }}>฿</Typography>
                            {formatCurrency(item.salary)}
                          </Typography>
                          <ChevronRight sx={{ fontSize: 20, color: secondaryColor, opacity: 0.7 }} />
                        </Box>
                      </Box>
                    </Box>
                  </Box>
                </Grow>
              );
            })}

            {(pagination.total_pages > 1 || pagination.current_page < pagination.total_pages) && (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, mt: 1, mb: 1 }}>
                {pagination.current_page < pagination.total_pages && (
                  <Button
                    variant="outlined"
                    onClick={handleLoadMore}
                    disabled={loadingMore}
                    sx={{
                      minWidth: 160,
                      borderRadius: "12px",
                      borderColor: "rgba(44,165,141,0.5)",
                      color: "#2ca58d",
                      fontWeight: 600,
                      "&:hover": {
                        borderColor: "#2ca58d",
                        bgcolor: "rgba(44,165,141,0.08)",
                      },
                    }}
                  >
                    {loadingMore ? <CircularProgress size={20} sx={{ color: "#2ca58d" }} /> : `โหลดเพิ่มเติม (${data.length}/${pagination.total})`}
                  </Button>
                )}
                {pagination.total_pages > 1 && (
                  <Pagination
                    count={pagination.total_pages}
                    page={pagination.current_page}
                    onChange={handlePageChange}
                    size="medium"
                    shape="rounded"
                    sx={{
                      "& .MuiPaginationItem-root": {
                        fontWeight: 600,
                        "&.Mui-selected": {
                          bgcolor: "#2ca58d",
                          color: "#fff",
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
    </AppLayout>
  );
};

export default PayrollHistory;
