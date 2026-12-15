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
  Divider,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Collapse,
  Paper,
  IconButton,
} from "@mui/material";
import {
  Search,
  AccessTime,
  DateRange,
  ChevronRight,
  HowToReg,
  Person,
  Place,
  FilterList,
  Refresh,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const AttendanceHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [searchQuery, setSearchQuery] = useState("");
  const [showFilter, setShowFilter] = useState(false);
  const [statusFilter, setStatusFilter] = useState("");
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [clientId, setClientId] = useState("");
  const [clients, setClients] = useState<{ id: number; name: string }[]>([]);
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
      let queryString = `page=${page}&per_page=4`;
      if (status) queryString += `&status=${encodeURIComponent(status)}`;
      if (dateFrom) queryString += `&date_from=${encodeURIComponent(dateFrom)}`;
      if (dateTo) queryString += `&date_to=${encodeURIComponent(dateTo)}`;
      if (clientId) queryString += `&client_id=${encodeURIComponent(clientId)}`;
      const response = await Get(`attendance/manager/list?${queryString}`);
      if (response.data.success) {
        if (append) {
          setData((prev) => [...prev, ...response.data.data]);
        } else {
          setData(response.data.data);
        }
        setPagination(response.data.pagination);
      } else {
        AddAlert("ไม่สามารถดึงข้อมูลลงเวลาทำงานได้", "error");
      }
    } catch (error) {
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
      setLoadingMore(false);
    }
  };

  const fetchClients = async () => {
    if (auth?.role !== "owner" && auth?.role !== "manager") return;
    try {
      const res = await Get("attendance/manager/clients");
      if (res.data.success) setClients(res.data.data || []);
    } catch {
      setClients([]);
    }
  };

  useEffect(() => {
    fetchClients();
  }, [auth?.role]);

  useEffect(() => {
    fetchList(1, statusFilter);
  }, [statusFilter, dateFrom, dateTo, clientId]);

  const handlePageChange = (_event: any, page: number) => {
    fetchList(page, statusFilter);
  };

  const handleLoadMore = () => {
    if (pagination.current_page < pagination.total_pages) {
      fetchList(pagination.current_page + 1, statusFilter, true);
    }
  };

  const clearFilter = () => {
    setStatusFilter("");
    setDateFrom("");
    setDateTo("");
    setClientId("");
  };

  const hasActiveFilter = statusFilter || dateFrom || dateTo || clientId;

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const statusConfig: Record<string, { label: string; color: string; bg: string; dot: string }> = {
    checked_out: {
      label: "เช็คเอาท์แล้ว",
      color: isDark ? "#fff" : "#16a34a",
      bg: isDark ? "rgba(34,197,94,0.2)" : "#dcfce7",
      dot: "#22c55e",
    },
    checked_in: {
      label: "กำลังทำงาน",
      color: isDark ? "#fff" : "#2ca58d",
      bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)",
      dot: "#2ca58d",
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
          item.guard_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.client_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.location?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.date?.includes(searchQuery)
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
      title="ลงเวลาทำงาน"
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
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2.5, position: "relative" }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                <Box
                  sx={{
                    width: 48,
                    height: 48,
                    borderRadius: 4,
                    bgcolor: "#2ca58d",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                  }}
                >
                  <HowToReg sx={{ color: "#fff", fontSize: 26 }} />
                </Box>
                <Box>
                  <Typography sx={{ fontSize: 22, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                    ลงเวลาทำงาน
                  </Typography>
                  <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                    รายการลงเวลาทั้งหมด {pagination.total} รายการ
                  </Typography>
                </Box>
              </Box>
              {(auth?.role === "owner" || auth?.role === "manager") && (
                <Box sx={{ display: "flex", gap: 0.5 }}>
                  <IconButton
                    onClick={() => setShowFilter(!showFilter)}
                    size="small"
                    sx={{
                      color: "#2ca58d",
                      bgcolor: showFilter ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.1)",
                      "&:hover": { bgcolor: "rgba(44,165,141,0.2)" },
                    }}
                  >
                    <FilterList sx={{ fontSize: 22 }} />
                  </IconButton>
                  <IconButton
                    onClick={() => fetchList(1, statusFilter)}
                    size="small"
                    sx={{
                      color: "#2ca58d",
                      bgcolor: "rgba(44,165,141,0.1)",
                      "&:hover": { bgcolor: "rgba(44,165,141,0.2)" },
                    }}
                  >
                    <Refresh sx={{ fontSize: 22 }} />
                  </IconButton>
                </Box>
              )}
            </Box>

            <TextField
              fullWidth
              placeholder="ค้นหาชื่อพนักงาน / ลูกค้า / สถานที่ / วันที่..."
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

            {(auth?.role === "owner" || auth?.role === "manager") && (
              <Collapse in={showFilter}>
                <Paper
                  elevation={0}
                  sx={{
                    p: 2,
                    mt: 2,
                    mb: 1,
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
                    <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", alignItems: "center" }}>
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
                    <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                      <FormControl size="small" sx={{ minWidth: 160, flex: 1, "& .MuiInputBase-root": { bgcolor: isDark ? "rgba(0,0,0,0.2)" : "#fff", borderRadius: 2 }, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                        <InputLabel id="client-filter">ลูกค้า</InputLabel>
                        <Select
                          labelId="client-filter"
                          value={clientId}
                          label="ลูกค้า"
                          onChange={(e) => setClientId(e.target.value)}
                          sx={{ fontSize: 13, "& .MuiSelect-select": { py: 0.75 } }}
                        >
                          <MenuItem value="">ทั้งหมด</MenuItem>
                          {clients.map((c) => (
                            <MenuItem key={c.id} value={String(c.id)}>
                              {c.name}
                            </MenuItem>
                          ))}
                        </Select>
                      </FormControl>
                    </Box>
                  </Box>
                </Paper>
              </Collapse>
            )}

            <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mt: 2, position: "relative" }}>
              {(auth?.role === "owner" || auth?.role === "manager") && (
                <Chip
                  label="ติดตามลงเวลา"
                  onClick={() => navigate("/attendance-tracking")}
                  sx={{
                    fontWeight: 500,
                    fontSize: 13,
                    height: 36,
                    borderRadius: 2.5,
                    bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)",
                    color: "#2ca58d",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.4)",
                  }}
                />
              )}
              {[
                { val: "", label: "ทั้งหมด" },
                { val: "checked_in", label: "กำลังทำงาน" },
                { val: "checked_out", label: "เช็คเอาท์แล้ว" },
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
              <Box
                sx={{
                  width: 80,
                  height: 80,
                  borderRadius: "50%",
                  bgcolor: "rgba(44,165,141,0.1)",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  mb: 2.5,
                }}
              >
                <HowToReg sx={{ fontSize: 36, color: "#2ca58d", opacity: 0.6 }} />
              </Box>
              <Typography sx={{ color: labelColor, fontSize: 16, fontWeight: 700, mb: 0.5 }}>
                {searchQuery ? "ไม่พบรายการที่ค้นหา" : "ยังไม่มีรายการลงเวลา"}
              </Typography>
              <Typography sx={{ color: secondaryColor, fontSize: 14 }}>
                {searchQuery ? "ลองเปลี่ยนคำค้นหาหรือตัวกรองดู" : "รายการลงเวลาจะแสดงเมื่อรปภ. เช็คอิน/เช็คเอาท์"}
              </Typography>
            </Box>
          </Fade>
        ) : (
          <>
            {filteredData.map((item: any, index: number) => {
              const cfg = getStatusConfig(item.status);
              return (
                <Grow in={true} timeout={400 + Math.min(index, 5) * 150} key={item.id}>
                  <Box
                    onClick={() => navigate(`/attendance-management/${item.id}`)}
                    sx={{
                      p: 3,
                      borderRadius: "16px",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      borderLeft: "4px solid",
                      borderLeftColor: item.status === "checked_out" ? "#22c55e" : "#2ca58d",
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
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 2, mb: 2 }}>
                      <Box
                        sx={{
                          width: 42,
                          height: 42,
                          borderRadius: "12px",
                          bgcolor: item.status === "checked_out" ? (isDark ? "rgba(34,197,94,0.2)" : "#dcfce7") : (isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)"),
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          flexShrink: 0,
                        }}
                      >
                        <AccessTime
                          sx={{
                            color: item.status === "checked_out" ? "#16a34a" : "#2ca58d",
                            fontSize: 20,
                          }}
                        />
                      </Box>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Typography sx={{ fontSize: 16, fontWeight: 700, color: labelColor }}>
                          {item.guard_name}
                        </Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 0.5 }}>
                          <Person sx={{ fontSize: 14, color: secondaryColor }} />
                          <Typography sx={{ fontSize: 12, color: secondaryColor, fontWeight: 500 }}>
                            {item.client_name} • {item.date}
                          </Typography>
                        </Box>
                      </Box>
                      <Box
                        sx={{
                          px: 1.5,
                          py: 0.5,
                          borderRadius: 3,
                          bgcolor: cfg.bg,
                          display: "flex",
                          alignItems: "center",
                          gap: 0.8,
                          flexShrink: 0,
                        }}
                      >
                        <Box sx={{ width: 6, height: 6, borderRadius: "50%", bgcolor: cfg.dot, boxShadow: `0 0 4px ${cfg.dot}` }} />
                        <Typography sx={{ fontSize: 12, fontWeight: 700, color: cfg.color }}>{cfg.label}</Typography>
                      </Box>
                    </Box>

                    <Divider sx={{ my: 2, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />

                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-end", gap: 3 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1.2, mb: 1 }}>
                          <Place sx={{ fontSize: 14, color: secondaryColor }} />
                          <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                            {item.location}
                          </Typography>
                        </Box>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                          <DateRange sx={{ fontSize: 14, color: secondaryColor }} />
                          <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 600 }}>
                            {item.start_time} - {item.end_time || "..."}
                          </Typography>
                        </Box>
                      </Box>
                      <ChevronRight sx={{ fontSize: 20, color: secondaryColor, flexShrink: 0 }} />
                    </Box>
                  </Box>
                </Grow>
              );
            })}

            {pagination.total > 0 && (
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  gap: 2,
                  mt: 3,
                  mb: 2,
                  py: 2,
                  borderTop: "1px dashed",
                  borderColor: "rgba(44,165,141,0.2)",
                }}
              >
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
                    {loadingMore ? (
                      <CircularProgress size={20} color="inherit" />
                    ) : (
                      `โหลดเพิ่มเติม (${data.length}/${pagination.total})`
                    )}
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
    </AppLayout>
  );
};

export default AttendanceHistory;
