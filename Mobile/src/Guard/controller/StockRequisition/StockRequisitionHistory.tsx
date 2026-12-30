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
  Fab,
  useTheme,
} from "@mui/material";
import {
  Search,
  Add,
  Inventory2,
  CheckCircleOutline,
  HourglassTop,
  LocalShipping,
  Assignment,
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
      const response = await Get(`stock-requisition/history?${queryString}`);
      if (response.data.success) {
        if (append) {
          setData((prev) => [...prev, ...response.data.data]);
        } else {
          setData(response.data.data);
        }
        setPagination(response.data.pagination);
      } else {
        AddAlert(t("โหลดประวัติการเบิกไม่สำเร็จ", "Could not load history"), "error");
      }
    } catch (error) {
      console.error("Error fetching stock requisition history:", error);
      AddAlert(t("เกิดข้อผิดพลาดในการโหลดประวัติการเบิก", "Could not load history"), "error");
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

  const isDark = theme.palette.mode === "dark";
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
      color: isDark ? "#64b5f6" : "#1565c0",
      bg: isDark ? "rgba(33,150,243,0.2)" : "#e3f2fd",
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
      color: isDark ? "#81c784" : "#2e7d32",
      bg: isDark ? "rgba(46,125,50,0.3)" : "#e8f5e9",
      icon: <CheckCircleOutline sx={{ fontSize: 14 }} />,
    },
  };

  const getStatusConfig = (status: string) =>
    statusConfig[status] || {
      label: status,
      color: isDark ? "#bdbdbd" : "#616161",
      bg: isDark ? "rgba(255,255,255,0.08)" : "#f5f5f5",
      icon: null,
    };

  const labelColor = theme.palette.mode === "dark" ? "white" : "#0a2342";
  const secondaryColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342";

  const filteredData = searchQuery
    ? data.filter(
        (item) =>
          item.requisition_no?.toLowerCase().includes(searchQuery.toLowerCase()) ||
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
      title={t("ประวัติการเบิกของ", "My Requests")}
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
        <Typography
          sx={{
            fontWeight: 700,
            fontSize: 22,
            color: labelColor,
            textAlign: "center",
            mb: 2,
            letterSpacing: 0.2,
          }}
        >
          {t("ประวัติการเบิกชุดและอุปกรณ์", "Uniform & Gear Request History")}
        </Typography>

        <TextField
          fullWidth
          placeholder={t("ค้นหาเลขที่ / วันเบิก / จุดประสงค์ / คลัง...", "Search number / date / reason / warehouse...")}
          value={searchQuery}
          onChange={(e) => setSearchQuery(e.target.value)}
          size="small"
          sx={{
            mb: 2,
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

        <Box
          sx={{
            display: "flex",
            gap: 0.75,
            flexWrap: "wrap",
            mb: 1.5,
            "& .MuiChip-root": { borderRadius: "10px" },
          }}
        >
          {["", "draft", "submitted", "disbursed", "completed"].map((s) => (
            <Chip
              key={s || "all"}
              label={s ? (statusConfig[s]?.label ?? s) : t("ทั้งหมด", "All")}
              size="small"
              onClick={() => setStatusFilter(s)}
              sx={{
                fontWeight: statusFilter === s ? 700 : 500,
                fontSize: 12,
                height: 28,
                bgcolor: statusFilter === s ? "#2ca58d" : (theme.palette.mode === "dark" ? "rgba(10,35,66,0.5)" : "white"),
                color: statusFilter === s ? "white" : secondaryColor,
                border: statusFilter === s ? "none" : "1px solid",
                borderColor: "rgba(44,165,141,0.25)",
                "&:hover": {
                  bgcolor: statusFilter === s ? "#248f7a" : "rgba(44,165,141,0.08)",
                },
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
              mb: 2,
            }}
          >
            <Inventory2 sx={{ fontSize: 40, color: "#2ca58d", opacity: 0.8 }} />
          </Box>
          <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 600 }}>
            {searchQuery ? t("ไม่พบผลการค้นหา", "No matching requests") : t("ยังไม่มีประวัติการเบิก", "No requests yet")}
          </Typography>
          <Typography sx={{ color: secondaryColor, fontSize: 14, mt: 0.5 }}>
            {searchQuery ? t("ลองเปลี่ยนคำค้นหาดูนะ", "Try a different search word") : t("กดปุ่ม + เพื่อสร้างใบเบิกใหม่", "Tap + to make a new request")}
          </Typography>
        </Box>
      ) : (
        <Box sx={{ px: 2, display: "flex", flexDirection: "column", gap: 2.5 }}>
          {filteredData.map((item: any) => {
            const cfg = getStatusConfig(item.status);
            return (
              <Paper
                key={item.id}
                elevation={0}
                onClick={() => navigate(`/driver/stock-requisition/${item.id}`)}
                sx={{
                  borderRadius: "16px",
                  p: 3,
                  bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  boxShadow: isDark ? "none" : "0 2px 12px rgba(10,35,66,0.06)",
                  cursor: "pointer",
                  transition: "all 0.2s ease",
                  "&:hover": {
                    boxShadow: isDark ? "none" : "0 4px 16px rgba(44,165,141,0.12)",
                    borderColor: "rgba(44,165,141,0.35)",
                  },
                  "&:active": { transform: "scale(0.99)" },
                }}
              >
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1.75 }}>
                  <Typography
                    sx={{
                      fontWeight: 700,
                      fontSize: 18,
                      color: "#2ca58d",
                      letterSpacing: 0.3,
                    }}
                  >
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
                      borderRadius: "10px",
                      "& .MuiChip-icon": { color: cfg.color, ml: 0.5, mr: 0.25 },
                    }}
                  />
                </Box>

                <Typography
                  sx={{
                    fontSize: 15,
                    color: labelColor,
                    lineHeight: 1.6,
                    mb: 2,
                  }}
                >
                  {item.purpose_label} • {item.warehouse_name}
                  {item.payment_method_label ? ` • ${item.payment_method_label}` : ""}
                </Typography>

                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                  <Box>
                    <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                      {item.item_count} {t("รายการ", "items")}
                    </Typography>
                    <Typography sx={{ fontSize: 13, color: secondaryColor, mt: 0.5, opacity: 0.8 }}>
                      {t("วันเบิก", "Date")} {item.requisition_date ?? item.created_at}
                    </Typography>
                  </Box>
                  <Typography
                    sx={{
                      fontSize: 18,
                      fontWeight: 700,
                      color: labelColor,
                      letterSpacing: 0.2,
                    }}
                  >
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
                  sx={{
                    minWidth: 140,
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
                  {loadingMore ? <CircularProgress size={20} sx={{ color: "#2ca58d" }} /> : t(`โหลดเพิ่ม (${data.length}/${pagination.total})`, `Load more (${data.length}/${pagination.total})`)}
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
                      "&.Mui-selected": { bgcolor: "#2ca58d", color: "white" },
                    },
                  }}
                />
              )}
            </Box>
          )}
        </Box>
      )}

      <Fab
        onClick={() => navigate("/driver/stock-requisition/form")}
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
          "&:active": { transform: "scale(0.95)" },
        }}
      >
        <Add sx={{ fontSize: 28 }} />
      </Fab>
    </AppLayout>
  );
};

export default StockRequisitionHistory;
