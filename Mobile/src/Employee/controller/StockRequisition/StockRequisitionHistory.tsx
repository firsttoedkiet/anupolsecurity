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
  Button,
  useTheme,
  Collapse,
  IconButton,
} from "@mui/material";
import {
  Search,
  Inventory2,
  CheckCircleOutline,
  HourglassTop,
  LocalShipping,
  Assignment,
  FilterList,
  Refresh,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";
import { formatTHB } from "../../../utils/formatMoney";

const StockRequisitionHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { lang, setLang, t } = useWarehouseLang();

  const [searchQuery, setSearchQuery] = useState("");
  const [showFilter, setShowFilter] = useState(false);
  const [statusFilter, setStatusFilter] = useState("");
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [loading, setLoading] = useState(true);
  const [loadingMore, setLoadingMore] = useState(false);
  const [data, setData] = useState<any[]>([]);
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
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "4");
      if (status) params.set("status", status);
      if (dateFrom) params.set("date_from", dateFrom);
      if (dateTo) params.set("date_to", dateTo);
      const response = await Get(`stock-requisition/manager/list?${params.toString()}`);
      if (response.data.success) {
        if (append) {
          setData((prev) => [...prev, ...response.data.data]);
        } else {
          setData(response.data.data);
        }
        setPagination(response.data.pagination);
      } else {
        AddAlert(t("โหลดรายการใบเบิกไม่สำเร็จ", "Could not load requests"), "error");
      }
    } catch (error) {
      AddAlert(t("เกิดข้อผิดพลาดในการโหลดรายการใบเบิก", "Could not load requests"), "error");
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
  }, [statusFilter, dateFrom, dateTo]);

  const clearFilter = () => {
    setStatusFilter("");
    setDateFrom("");
    setDateTo("");
  };

  const hasActiveFilter = statusFilter || dateFrom || dateTo;

  const handlePageChange = (_event: any, page: number) => {
    fetchList(page, statusFilter);
  };

  const handleLoadMore = () => {
    if (pagination.current_page < pagination.total_pages) {
      fetchList(pagination.current_page + 1, statusFilter, true);
    }
  };

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const statusConfig: Record<string, { label: string; color: string; bg: string; icon: any }> = {
    draft: {
      label: t("แบบร่าง", "Draft"),
      color: isDark ? "#bdbdbd" : "#616161",
      bg: isDark ? "rgba(255,255,255,0.08)" : "#f5f5f5",
      icon: <Assignment sx={{ fontSize: 14 }} />,
    },
    submitted: {
      label: t("รออนุมัติ", "Waiting for Approval"),
      color: isDark ? "#ffb74d" : "#e65100",
      bg: isDark ? "rgba(255,152,0,0.2)" : "#fff3e0",
      icon: <HourglassTop sx={{ fontSize: 14 }} />,
    },
    approved: {
      label: t("อนุมัติแล้ว", "Approved"),
      color: isDark ? "#fff" : "#2ca58d",
      bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)",
      icon: <CheckCircleOutline sx={{ fontSize: 14 }} />,
    },
    disbursed: {
      label: t("จัดส่งสินค้าแล้ว", "Delivered"),
      color: isDark ? "#ce93d8" : "#7b1fa2",
      bg: isDark ? "rgba(156,39,176,0.2)" : "#f3e5f5",
      icon: <LocalShipping sx={{ fontSize: 14 }} />,
    },
    completed: {
      label: t("จัดส่งสินค้าสำเร็จ", "Delivery Completed"),
      color: isDark ? "#fff" : "#2ca58d",
      bg: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.15)",
      icon: <CheckCircleOutline sx={{ fontSize: 14 }} />,
    },
  };

  const getStatusConfig = (status: string) =>
    statusConfig[status] || {
      label: status,
      color: secondaryColor,
      bg: isDark ? "rgba(255,255,255,0.08)" : "#f5f5f5",
      icon: null,
    };

  const filteredData = searchQuery
    ? data.filter(
        (item) =>
          item.requisition_no?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.requester_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.purpose_label?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.warehouse_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          String(item.requisition_date ?? "").toLowerCase().includes(searchQuery.toLowerCase())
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
      title={t("การเบิกของ", "Requests")}
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 1,
        px: 0,
        pb: 18,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
      }}
    >
      <Box sx={{ width: "80%", maxWidth: "100%", alignSelf: "center", mx: "auto" }}>
      <Box sx={{ px: 2, pt: 1.5, pb: 2 }}>
        <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 1 }}>
          <Box sx={{ display: "inline-flex", bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(10,35,66,0.06)", borderRadius: "99px", p: "2px", border: "1px solid rgba(44,165,141,0.25)" }}>
            {(["th", "en"] as const).map((code) => (
              <Box
                key={code}
                component="button"
                type="button"
                onClick={() => setLang(code)}
                sx={{
                  border: "none",
                  cursor: "pointer",
                  px: 1.25,
                  py: 0.35,
                  borderRadius: "99px",
                  fontSize: 11,
                  fontWeight: 700,
                  bgcolor: lang === code ? "#2ca58d" : "transparent",
                  color: lang === code ? "#fff" : secondaryColor,
                  transition: "all 0.15s ease",
                }}
              >
                {code.toUpperCase()}
              </Box>
            ))}
          </Box>
        </Box>
        <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2 }}>
          <Typography sx={{ fontWeight: 700, fontSize: 22, color: labelColor, letterSpacing: 0.2, flex: 1, textAlign: "center" }}>
            {t("รายการใบเบิกชุดและอุปกรณ์", "Uniform & Gear Requests")}
          </Typography>
          <Box sx={{ display: "flex", gap: 0.5 }}>
            <IconButton
              onClick={() => setShowFilter(!showFilter)}
              size="small"
              sx={{
                color: "#2ca58d",
                bgcolor: showFilter ? "rgba(44,165,141,0.2)" : "transparent",
                "&:hover": { bgcolor: "rgba(44,165,141,0.15)" },
              }}
            >
              <FilterList sx={{ fontSize: 22 }} />
            </IconButton>
            <IconButton
              onClick={() => fetchList(1, statusFilter)}
              size="small"
              sx={{
                color: "#2ca58d",
                "&:hover": { bgcolor: "rgba(44,165,141,0.15)" },
              }}
            >
              <Refresh sx={{ fontSize: 22 }} />
            </IconButton>
          </Box>
        </Box>

        <TextField
          fullWidth
          placeholder={t("ค้นหาเลขที่ / ผู้เบิก / วันเบิก / จุดประสงค์ / คลัง...", "Search number / name / date / reason / warehouse...")}
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          size="small"
          sx={{
            mb: 2,
            "& .MuiOutlinedInput-root": {
              borderRadius: 3,
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
              fontSize: 14,
              boxShadow: 0,
              "& fieldset": { borderColor: "rgba(44,165,141,0.2)" },
              "&:hover fieldset": { borderColor: "#2ca58d", borderWidth: 1 },
              "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 1.5 },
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

        <Collapse in={showFilter}>
          <Paper
            elevation={0}
            sx={{
              p: 2,
              mb: 2,
              borderRadius: "16px",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
            }}
          >
            <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
                <Typography variant="subtitle2" fontWeight="700" sx={{ color: labelColor }}>
                  {t("ตัวกรอง", "Filters")}
                </Typography>
                {hasActiveFilter && (
                  <Button
                    size="small"
                    onClick={clearFilter}
                    sx={{
                      fontSize: "0.75rem",
                      color: secondaryColor,
                      textTransform: "none",
                      "&:hover": { color: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
                    }}
                  >
                    {t("ล้างตัวกรอง", "Clear")}
                  </Button>
                )}
              </Box>
              <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                <TextField
                  type="date"
                  size="small"
                  label={t("ตั้งแต่", "From")}
                  value={dateFrom}
                  onChange={(e) => setDateFrom(e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  sx={{
                    minWidth: 140,
                    flex: 1,
                    "& .MuiInputBase-root": { fontSize: 13, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#fff", borderRadius: 2 },
                    "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                    "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                  }}
                />
                <TextField
                  type="date"
                  size="small"
                  label={t("ถึง", "To")}
                  value={dateTo}
                  onChange={(e) => setDateTo(e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  sx={{
                    minWidth: 140,
                    flex: 1,
                    "& .MuiInputBase-root": { fontSize: 13, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#fff", borderRadius: 2 },
                    "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                    "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                  }}
                />
              </Box>
            </Box>
          </Paper>
        </Collapse>

        <Box sx={{ display: "flex", gap: 0.75, flexWrap: "wrap", mb: 1.5, "& .MuiChip-root": { borderRadius: 2.5 } }}>
          {["", "submitted", "approved", "disbursed", "completed"].map((s) => (
            <Chip
              key={s || "all"}
              label={s ? (statusConfig[s]?.label ?? s) : t("ทั้งหมด", "All")}
              size="small"
              onClick={() => setStatusFilter(s)}
              sx={{
                fontWeight: statusFilter === s ? 700 : 500,
                fontSize: 12,
                height: 28,
                bgcolor: statusFilter === s ? "#2ca58d" : isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                color: statusFilter === s ? "#fff" : secondaryColor,
                border: statusFilter === s ? "none" : "1px solid",
                borderColor: "rgba(44,165,141,0.2)",
                "&:hover": { bgcolor: statusFilter === s ? "#248f7a" : "rgba(44,165,141,0.08)" },
              }}
            />
          ))}
        </Box>

        <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
          {t(`ทั้งหมด ${pagination.total} รายการ`, `${pagination.total} requests`)}
        </Typography>
      </Box>

      {loading ? (
        <Box sx={{ textAlign: "center", py: 8 }}>
          <CircularProgress size={40} sx={{ color: "#2ca58d" }} />
          <Typography sx={{ mt: 2, color: secondaryColor, fontSize: 14, fontWeight: 500 }}>
            {t("กำลังโหลด...", "Loading...")}
          </Typography>
        </Box>
      ) : filteredData.length === 0 ? (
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
            mx: 2,
            border: "2px dashed",
            borderColor: "rgba(44,165,141,0.2)",
          }}
        >
          <Box sx={{ width: 80, height: 80, borderRadius: "50%", bgcolor: "rgba(44,165,141,0.1)", display: "flex", alignItems: "center", justifyContent: "center", mb: 2 }}>
            <Inventory2 sx={{ fontSize: 40, color: "#2ca58d", opacity: 0.6 }} />
          </Box>
          <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 600 }}>
            {searchQuery ? t("ไม่พบผลการค้นหา", "No matching requests") : t("ยังไม่มีใบเบิก", "No requests yet")}
          </Typography>
          <Typography sx={{ color: secondaryColor, fontSize: 14, mt: 0.5 }}>
            {searchQuery ? t("ลองเปลี่ยนคำค้นหาดูนะ", "Try a different search word") : t("พนักงานจะสร้างใบเบิกผ่านแอปได้", "Staff can submit requests in the app")}
          </Typography>
        </Box>
      ) : (
        <Box sx={{ width: "95%", alignSelf: "stretch", px: 1, display: "flex", flexDirection: "column", gap: 3 }}>
          {filteredData.map((item: any) => {
            const cfg = getStatusConfig(item.status);
            return (
              <Paper
                key={item.id}
                elevation={0}
                onClick={() => navigate(`/stock-requisition-management/${item.id}`)}
                sx={{
                  width: "100%",
                  borderRadius: "16px",
                  p: 4,
                  minHeight: 170,
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                  boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  cursor: "pointer",
                  transition: "all 0.2s ease",
                  "&:hover": {
                    borderColor: "rgba(44,165,141,0.4)",
                    boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(44,165,141,0.12)",
                  },
                  "&:active": { transform: "scale(0.99)" },
                }}
              >
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 2 }}>
                  <Typography sx={{ fontWeight: 700, fontSize: 18, color: "#2ca58d", letterSpacing: 0.3 }}>
                    {item.requisition_no}
                  </Typography>
                  <Chip
                    icon={cfg.icon}
                    label={cfg.label}
                    size="small"
                    sx={{
                      fontWeight: 600,
                      fontSize: 13,
                      color: cfg.color,
                      bgcolor: cfg.bg,
                      height: 32,
                      borderRadius: 2.5,
                      "& .MuiChip-icon": { color: cfg.color, ml: 0.5, mr: 0.25 },
                    }}
                  />
                </Box>

                <Typography sx={{ fontSize: 14, color: secondaryColor, mb: 0.75 }}>{t("ผู้เบิก:", "By:")} {item.requester_name}</Typography>
                <Typography sx={{ fontSize: 15, color: labelColor, lineHeight: 1.6, mb: 2.25 }}>
                  {item.purpose_label} • {item.warehouse_name}
                </Typography>

                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                  <Box>
                    <Typography sx={{ fontSize: 14, color: secondaryColor }}>{item.item_count} {t("รายการ", "items")}</Typography>
                    <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 0.5, opacity: 0.85 }}>
                      {t("วันเบิก", "Date")} {item.requisition_date ?? item.created_at}
                    </Typography>
                  </Box>
                  <Typography sx={{ fontSize: 18, fontWeight: 700, color: labelColor, letterSpacing: 0.2 }}>
                    {formatTHB(item.total_amount)}
                  </Typography>
                </Box>
              </Paper>
            );
          })}

          {(pagination.total_pages > 1 || pagination.current_page < pagination.total_pages) && (
            <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 1.5, mt: 2, mb: 2 }}>
              {pagination.current_page < pagination.total_pages && (
                <Button
                  variant="outlined"
                  size="small"
                  onClick={handleLoadMore}
                  disabled={loadingMore}
                  sx={{ minWidth: 140, borderColor: "#2ca58d", color: "#2ca58d", "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" } }}
                >
                  {loadingMore ? <CircularProgress size={20} /> : t(`โหลดเพิ่ม (${data.length}/${pagination.total})`, `Load more (${data.length}/${pagination.total})`)}
                </Button>
              )}
              {pagination.total_pages > 1 && (
                <Pagination
                  count={pagination.total_pages}
                  page={pagination.current_page}
                  onChange={handlePageChange}
                  size="small"
                  sx={{
                    "& .MuiPaginationItem-root": {
                      fontWeight: 600,
                      "&.Mui-selected": { bgcolor: "#2ca58d", color: "#fff", "&:hover": { bgcolor: "#248f7a" } },
                    },
                  }}
                />
              )}
            </Box>
          )}
        </Box>
      )}
      </Box>
    </AppLayout>
  );
};

export default StockRequisitionHistory;
