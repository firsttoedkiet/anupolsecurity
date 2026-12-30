import { actsAsOwnerOrManager } from "@/utils/roleDelegation";
import { useState, useEffect, useContext, useCallback } from "react";
import {
  Box,
  Typography,
  TextField,
  InputAdornment,
  CircularProgress,
  Chip,
  useTheme,
  Fade,
  Grow,
  IconButton,
  Pagination,
  Collapse,
  Paper,
  Button,
} from "@mui/material";
import {
  Search,
  Place,
  Person,
  FilterList,
  Refresh,
  ChevronRight,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface SiteDaySpotSummary {
  key: string;
  client_location_id: number;
  date: string;
  date_display: string;
  site_name: string;
  distinct_points_checked?: number;
  total_points_on_site?: number;
  total_records?: number;
  guard_names?: string[];
  guard_count?: number;
  has_abnormal?: boolean;
  time_range_display?: string;
  max_round_count?: number;
}

const SpotCheckTracking = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const isOwnerOrManager = actsAsOwnerOrManager(auth);

  const [searchQuery, setSearchQuery] = useState("");
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [showFilter, setShowFilter] = useState(false);
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<SiteDaySpotSummary[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);

  const fetchList = useCallback(async (page = 1) => {
    if (!isOwnerOrManager) return;
    setLoading(true);
    try {
      const params: string[] = [];
      if (dateFrom) params.push(`date_from=${encodeURIComponent(dateFrom)}`);
      if (dateTo) params.push(`date_to=${encodeURIComponent(dateTo)}`);
      params.push("mode=site_day");
      params.push("per_page=6");
      params.push(`page=${page}`);
      const queryString = params.length ? "?" + params.join("&") : "";
      const res = await Get(`spot-check/manager/list${queryString}`);
      if (res?.data?.success) {
        setData(res.data.data || []);
        setPagination(res.data.pagination ?? null);
      } else {
        AddAlert("ไม่สามารถดึงข้อมูลตรวจจุดได้", "error");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
      setData([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, AddAlert, isOwnerOrManager, dateFrom, dateTo]);

  useEffect(() => {
    fetchList(1);
  }, [fetchList]);

  const clearFilter = () => {
    setDateFrom("");
    setDateTo("");
  };

  const hasActiveFilter = dateFrom || dateTo;

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const groupedData = searchQuery
    ? data.filter((row) => {
        const q = searchQuery.toLowerCase();
        return (
          row.site_name?.toLowerCase().includes(q) ||
          row.date_display?.toLowerCase().includes(q) ||
          row.date?.includes(searchQuery.trim()) ||
          (row.guard_names ?? []).some((n) => n.toLowerCase().includes(q))
        );
      })
    : data;

  if (!isOwnerOrManager) {
    return (
      <AppLayout title="ตรวจจุด" showBackButton onBackClick={() => navigate(-1)} containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}>
        <Box sx={{ p: 3, textAlign: "center" }}>
          <Typography sx={{ color: secondaryColor }}>ไม่มีสิทธิ์เข้าถึงหน้านี้</Typography>
        </Box>
      </AppLayout>
    );
  }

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
      title="ตรวจจุด"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 20,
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
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2.5 }}>
              <Box sx={{ width: 48, height: 48, borderRadius: 4, bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center" }}>
                <Place sx={{ color: "#fff", fontSize: 26 }} />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 22, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                  ตรวจจุด
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                  สรุปตามไซต์และวัน ({pagination?.total ?? groupedData.length} รายการ)
                </Typography>
              </Box>
              <Box sx={{ flex: 1, display: "flex", justifyContent: "flex-end", gap: 0.5 }}>
                <IconButton
                  size="small"
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{
                    color: "#2ca58d",
                    bgcolor: showFilter ? "rgba(44,165,141,0.2)" : "transparent",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.15)" },
                  }}
                >
                  <FilterList sx={{ fontSize: 22 }} />
                </IconButton>
                <IconButton
                  size="small"
                  onClick={() => fetchList(1)}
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
              placeholder="ค้นหาชื่อไซต์ / วันที่ / ยาม..."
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

            <Collapse in={showFilter}>
              <Paper
                elevation={0}
                sx={{
                  p: 2,
                  mt: 2,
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
                      ตัวกรองข้อมูล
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
                        ล้างตัวกรอง
                      </Button>
                    )}
                  </Box>
                  <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap", alignItems: "center" }}>
                    <TextField
                      type="date"
                      size="small"
                      label="ตั้งแต่"
                      value={dateFrom}
                      onChange={(e) => setDateFrom(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{
                        minWidth: 140,
                        flex: 1,
                        "& .MuiInputBase-root": { fontSize: 13, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#fff", borderRadius: 2 },
                        "& .MuiOutlinedInput-input": { py: 0.75 },
                        "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                        "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                      }}
                    />
                    <TextField
                      type="date"
                      size="small"
                      label="ถึง"
                      value={dateTo}
                      onChange={(e) => setDateTo(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{
                        minWidth: 140,
                        flex: 1,
                        "& .MuiInputBase-root": { fontSize: 13, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#fff", borderRadius: 2 },
                        "& .MuiOutlinedInput-input": { py: 0.75 },
                        "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                        "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                      }}
                    />
                  </Box>
                </Box>
              </Paper>
            </Collapse>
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
        ) : groupedData.length === 0 ? (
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
                <Place sx={{ fontSize: 36, color: "#2ca58d", opacity: 0.6 }} />
              </Box>
              <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 700, mb: 0.5 }}>
                {searchQuery ? "ไม่พบรายการที่ค้นหา" : "ยังไม่มีรายการตรวจจุด"}
              </Typography>
              <Typography sx={{ color: secondaryColor, fontSize: 14 }}>
                {searchQuery ? "ลองเปลี่ยนคำค้นหาหรือตัวกรองดู" : "รายการตรวจจุดจะแสดงเมื่อรปภ. ตรวจจุด"}
              </Typography>
            </Box>
          </Fade>
        ) : (
          <>
            {groupedData.map((row, index) => {
              const checkedPts = row.distinct_points_checked ?? 0;
              const totalPts = row.total_points_on_site ?? 0;
              const detailUrl = `/spot-check-tracking/detail?client_location_id=${row.client_location_id}&date=${encodeURIComponent(row.date)}`;
              const guardsText =
                row.guard_names && row.guard_names.length > 0 ? row.guard_names.join(", ") : "—";
              return (
                <Grow in={true} timeout={400 + Math.min(index, 5) * 150} key={row.key}>
                  <Box
                    onClick={() => navigate(detailUrl)}
                    sx={{
                      borderRadius: "16px",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      borderLeft: "4px solid",
                      borderLeftColor: "#2ca58d",
                      boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      overflow: "hidden",
                      cursor: "pointer",
                      transition: "transform 0.2s, box-shadow 0.2s",
                      "&:hover": {
                        borderColor: "rgba(44,165,141,0.4)",
                        boxShadow: isDark ? "0 8px 24px rgba(0,0,0,0.3)" : "0 6px 24px rgba(44,165,141,0.12)",
                      },
                    }}
                  >
                    <Box sx={{ p: 3, display: "flex", alignItems: "flex-start", gap: 2 }}>
                      <Box
                        sx={{
                          width: 42,
                          height: 42,
                          borderRadius: "12px",
                          bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          flexShrink: 0,
                        }}
                      >
                        <Place sx={{ color: "#2ca58d", fontSize: 20 }} />
                      </Box>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Typography sx={{ fontSize: 16, fontWeight: 700, color: labelColor }}>{row.site_name}</Typography>
                        <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500, mt: 0.5 }}>
                          {row.date_display}
                        </Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.75 }}>
                          <Person sx={{ fontSize: 14, color: secondaryColor, flexShrink: 0 }} />
                          <Typography sx={{ fontSize: 11, color: secondaryColor, lineHeight: 1.35 }} noWrap title={guardsText}>
                            {guardsText}
                          </Typography>
                        </Box>
                        {row.time_range_display && row.time_range_display !== "-" && (
                          <Typography sx={{ fontSize: 11, color: secondaryColor, mt: 0.5 }}>
                            {row.time_range_display}
                            {typeof row.total_records === "number" ? ` · ${row.total_records} บันทึก` : ""}
                          </Typography>
                        )}
                        <Box sx={{ display: "flex", gap: 1, mt: 1.5, flexWrap: "wrap", alignItems: "center" }}>
                          <Box
                            sx={{
                              px: 1.5,
                              py: 0.5,
                              borderRadius: 3,
                              bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(0,0,0,0.04)",
                            }}
                          >
                            <Typography sx={{ fontSize: 12, fontWeight: 600, color: secondaryColor }}>
                              {checkedPts}/{totalPts} จุด
                              {(row.max_round_count ?? 0) > 0 ? ` · สูงสุด ${row.max_round_count} รอบ` : ""}
                            </Typography>
                          </Box>
                        </Box>
                      </Box>
                      <Box sx={{ display: "flex", alignItems: "center", flexShrink: 0 }}>
                        <Typography sx={{ fontSize: 13, fontWeight: 600, color: "#2ca58d", mr: 0.5 }}>ดูรายละเอียด</Typography>
                        <ChevronRight sx={{ color: "#2ca58d", fontSize: 22 }} />
                      </Box>
                    </Box>
                  </Box>
                </Grow>
              );
            })}
            {pagination && pagination.total_pages > 1 && (
              <Box display="flex" justifyContent="center" py={2}>
                <Pagination
                  count={pagination.total_pages}
                  page={pagination.current_page}
                  onChange={(_, p) => fetchList(p)}
                  color="primary"
                  sx={{
                    "& .MuiPaginationItem-root.Mui-selected": { backgroundColor: "#2ca58d" },
                  }}
                />
              </Box>
            )}
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default SpotCheckTracking;
