import { useState, useEffect, useContext, useRef } from "react";
import {
  Box,
  Typography,
  TextField,
  CircularProgress,
  useTheme,
  Fade,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Button,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  IconButton,
  Pagination,
  Collapse,
  Paper,
} from "@mui/material";
import {
  Schedule,
  Warning,
  Cancel,
  TrackChanges,
  PersonAdd,
  Phone,
  FilterList,
  Refresh,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface TrackingData {
  not_checked_in: any[];
  late: any[];
  absent: any[];
  date: string;
}

const localDate = () => {
  const d = new Date();
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}-${String(d.getDate()).padStart(2, "0")}`;
};

const AttendanceTracking = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post } = useContext(HttpContext);
  const { auth, AddAlert } = useContext(MainContext);

  const [showFilter, setShowFilter] = useState(true);
  const [trackingDate, setTrackingDate] = useState(localDate);
  const [clientId, setClientId] = useState("");
  const [clients, setClients] = useState<{ id: number; name: string }[]>([]);
  const [tracking, setTracking] = useState<TrackingData | null>(null);
  const [loading, setLoading] = useState(false);
  const trackingRequest = useRef(0);
  const [replaceDialog, setReplaceDialog] = useState<{
    open: boolean;
    item: any;
    type: "not_checked_in" | "absent";
  } | null>(null);
  const [replaceGuards, setReplaceGuards] = useState<{ id: number; name: string; phone_number?: string }[]>([]);
  const [replaceStartDate, setReplaceStartDate] = useState("");
  const [replaceEndDate, setReplaceEndDate] = useState("");
  const [replaceGuardId, setReplaceGuardId] = useState("");
  const [replaceLoading, setReplaceLoading] = useState(false);
  const [replaceSubmitting, setReplaceSubmitting] = useState(false);

  const PER_PAGE = 5;
  const [pageNotCheckedIn, setPageNotCheckedIn] = useState(1);
  const [pageLate, setPageLate] = useState(1);
  const [pageAbsent, setPageAbsent] = useState(1);

  const isOwnerOrManager = auth?.role === "owner" || auth?.role === "manager";

  const fetchTracking = async (silent = false) => {
    if (!isOwnerOrManager) return;
    const request = ++trackingRequest.current;
    try {
      if (!silent) setLoading(true);
      let url = `attendance/manager/tracking?date=${trackingDate}`;
      if (clientId) url += `&client_id=${encodeURIComponent(clientId)}`;
      const res = await Get(url);
      if (request !== trackingRequest.current) return;
      if (res.data.success) {
        setTracking(res.data.data);
      } else {
        setTracking(null);
      }
    } catch {
      if (request === trackingRequest.current && !silent) setTracking(null);
    } finally {
      if (request === trackingRequest.current) setLoading(false);
    }
  };

  const fetchClients = async () => {
    if (!isOwnerOrManager) return;
    try {
      const res = await Get("attendance/manager/clients");
      if (res.data.success) setClients(res.data.data || []);
    } catch {
      setClients([]);
    }
  };

  useEffect(() => {
    fetchClients();
  }, [isOwnerOrManager]);

  useEffect(() => {
    if (!isOwnerOrManager) return;
    fetchTracking();
    const timer = window.setInterval(() => fetchTracking(true), 25000);
    return () => {
      window.clearInterval(timer);
      trackingRequest.current++;
    };
  }, [isOwnerOrManager, trackingDate, clientId]);

  useEffect(() => {
    setPageNotCheckedIn(1);
    setPageLate(1);
    setPageAbsent(1);
  }, [trackingDate, clientId]);

  useEffect(() => {
    if (!tracking) return;
    setPageNotCheckedIn((page) => Math.min(page, Math.max(1, Math.ceil(tracking.not_checked_in.length / PER_PAGE))));
    setPageLate((page) => Math.min(page, Math.max(1, Math.ceil(tracking.late.length / PER_PAGE))));
    setPageAbsent((page) => Math.min(page, Math.max(1, Math.ceil(tracking.absent.length / PER_PAGE))));
  }, [tracking]);

  const openReplaceDialog = (item: any, type: "not_checked_in" | "absent") => {
    setReplaceDialog({ open: true, item, type });
    setReplaceStartDate(trackingDate);
    setReplaceEndDate(trackingDate);
    setReplaceGuardId("");
    setReplaceGuards([]);
    setReplaceLoading(true);
    Get(`attendance/manager/available-replacement-guards?scheduling_id=${item.scheduling_id}&date=${trackingDate}`)
      .then((res: any) => {
        if (res.data.success) setReplaceGuards(res.data.data || []);
      })
      .catch(() => setReplaceGuards([]))
      .finally(() => setReplaceLoading(false));
  };

  const closeReplaceDialog = () => {
    setReplaceDialog(null);
  };

  const handleReplaceConfirm = async () => {
    if (!replaceDialog || !replaceGuardId || !replaceStartDate || !replaceEndDate) return;
    setReplaceSubmitting(true);
    try {
      const res = await Post("attendance/manager/replace-absent-guard", {
        scheduling_id: replaceDialog.item.scheduling_id,
        new_guard_id: parseInt(replaceGuardId, 10),
        replacement_start_date: replaceStartDate,
        replacement_end_date: replaceEndDate,
      });
      if (res.data?.success) {
        AddAlert("มอบหมายคนแทนสำเร็จ", "success");
        closeReplaceDialog();
        fetchTracking();
      } else {
        AddAlert(res.data?.message || "เกิดข้อผิดพลาด", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setReplaceSubmitting(false);
    }
  };

  const handleCall = (phone: string) => {
    if (phone) window.location.href = `tel:${phone}`;
  };

  const clearFilter = () => {
    const today = localDate();
    setTrackingDate(today);
    setClientId("");
  };

  const hasActiveFilter = clientId || trackingDate !== localDate();

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  if (!isOwnerOrManager) {
    return (
      <AppLayout
        showLogo={false}
        showHeader
        showBackButton
        onBackClick={() => navigate(-1)}
        title="ติดตามลงเวลา"
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      >
        <Box sx={{ p: 3, textAlign: "center" }}>
          <Typography sx={{ color: secondaryColor }}>ไม่มีการเข้าถึงหน้านี้</Typography>
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showBottomNav
      showBackButton
      onBackClick={() => navigate(-1)}
      title="ติดตามลงเวลา"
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
            }}
          >
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                <Box sx={{ width: 48, height: 48, borderRadius: 4, bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center" }}>
                  <TrackChanges sx={{ color: "#fff", fontSize: 26 }} />
                </Box>
                <Box>
                  <Typography sx={{ fontSize: 22, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                    ติดตามลงเวลา
                  </Typography>
                  <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                    ยังไม่เช็คอิน • เช็คอินแล้วแต่มาสาย • ขาดงาน
                  </Typography>
                </Box>
              </Box>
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
                  onClick={() => fetchTracking()}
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
            </Box>

            <Collapse in={showFilter}>
              <Paper
                elevation={0}
                sx={{
                  p: 2,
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
                      label="วันที่"
                      value={trackingDate}
                      onChange={(e) => setTrackingDate(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{
                        minWidth: 160,
                        flex: 1,
                        "& .MuiInputBase-root": { fontSize: 14, borderRadius: 2 },
                        "& .MuiOutlinedInput-input": { py: 1 },
                        "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                        "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                      }}
                    />
                    <FormControl size="small" sx={{ minWidth: 160, flex: 1, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                      <InputLabel id="tracking-client">ลูกค้า</InputLabel>
                      <Select
                        labelId="tracking-client"
                        value={clientId}
                        label="ลูกค้า"
                        onChange={(e) => setClientId(e.target.value)}
                        sx={{ fontSize: 14, "& .MuiSelect-select": { py: 1 }, borderRadius: 2 }}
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
          </Box>

          <Box sx={{ px: { xs: 2.5, sm: 3 } }}>
            {loading ? (
              <Box sx={{ display: "flex", justifyContent: "center", py: 8 }}>
                <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
              </Box>
            ) : (
              <>
                <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mb: 3 }}>
                  <Box
                    sx={{
                      flex: 1,
                      minWidth: 100,
                      p: 2,
                      borderRadius: 3,
                      bgcolor: isDark ? "rgba(245,158,11,0.15)" : "#fef3c7",
                      border: "1px solid",
                      borderColor: isDark ? "rgba(245,158,11,0.3)" : "#fcd34d",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.5 }}>
                      <Schedule sx={{ fontSize: 20, color: "#d97706" }} />
                      <Typography sx={{ fontSize: 13, fontWeight: 600, color: "#d97706" }}>ยังไม่เช็คอิน</Typography>
                    </Box>
                    <Typography sx={{ fontSize: 24, fontWeight: 800, color: "#b45309" }}>
                      {tracking?.not_checked_in?.length ?? 0}
                    </Typography>
                  </Box>
                  <Box
                    sx={{
                      flex: 1,
                      minWidth: 100,
                      p: 2,
                      borderRadius: 3,
                      bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.3)",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.5 }}>
                      <Warning sx={{ fontSize: 20, color: "#2ca58d" }} />
                      <Typography sx={{ fontSize: 13, fontWeight: 600, color: "#2ca58d" }}>เช็คอินแล้วแต่มาสาย</Typography>
                    </Box>
                    <Typography sx={{ fontSize: 24, fontWeight: 800, color: "#2ca58d" }}>
                      {tracking?.late?.length ?? 0}
                    </Typography>
                  </Box>
                  <Box
                    sx={{
                      flex: 1,
                      minWidth: 100,
                      p: 2,
                      borderRadius: 3,
                      bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2",
                      border: "1px solid",
                      borderColor: isDark ? "rgba(239,68,68,0.3)" : "#fca5a5",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.5 }}>
                      <Cancel sx={{ fontSize: 20, color: "#dc2626" }} />
                      <Typography sx={{ fontSize: 13, fontWeight: 600, color: "#dc2626" }}>ขาดงาน</Typography>
                    </Box>
                    <Typography sx={{ fontSize: 24, fontWeight: 800, color: "#b91c1c" }}>
                      {tracking?.absent?.length ?? 0}
                    </Typography>
                  </Box>
                </Box>

                {tracking && (tracking.not_checked_in?.length > 0 || tracking.late?.length > 0 || tracking.absent?.length > 0) ? (
                  <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                    {tracking.not_checked_in?.length > 0 && (
                      <Box sx={{ p: 2, borderRadius: "16px", bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#d97706", mb: 1.5 }}>
                          ยังไม่เช็คอิน ({tracking.not_checked_in.length})
                        </Typography>
                        {(tracking.not_checked_in as any[]).slice((pageNotCheckedIn - 1) * PER_PAGE, pageNotCheckedIn * PER_PAGE).map((item: any) => (
                          <Box
                            key={item.scheduling_id}
                            sx={{
                              py: 1.5,
                              px: 2,
                              borderRadius: 2,
                              bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.03)",
                              mb: 1,
                              display: "flex",
                              justifyContent: "space-between",
                              alignItems: "center",
                              gap: 1,
                              "&:last-child": { mb: 0 },
                            }}
                          >
                            <Box sx={{ flex: 1, minWidth: 0 }}>
                              <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>{item.guard_name}</Typography>
                              <Typography sx={{ fontSize: 13, color: secondaryColor }}>{item.client_name} • {item.location} • {item.from_time || "-"} - {item.to_time || "-"}</Typography>
                            </Box>
                            <Box sx={{ display: "flex", gap: 0.5 }}>
                              <Button
                                size="small"
                                variant="contained"
                                startIcon={<PersonAdd sx={{ fontSize: 18 }} />}
                                onClick={(e) => { e.stopPropagation(); openReplaceDialog(item, "not_checked_in"); }}
                                sx={{ fontSize: 12, py: 0.5, textTransform: "none", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                              >
                                หาคนแทน
                              </Button>
                              {item.guard_phone && (
                                <IconButton size="small" onClick={() => handleCall(item.guard_phone)} sx={{ color: "#2ca58d", border: "1px solid", borderColor: "#2ca58d" }}>
                                  <Phone sx={{ fontSize: 18 }} />
                                </IconButton>
                              )}
                            </Box>
                          </Box>
                        ))}
                        {tracking.not_checked_in.length > PER_PAGE && (
                          <Box display="flex" justifyContent="center" py={1.5}>
                            <Pagination
                              count={Math.ceil(tracking.not_checked_in.length / PER_PAGE)}
                              page={pageNotCheckedIn}
                              onChange={(_, p) => setPageNotCheckedIn(p)}
                              color="primary"
                              size="small"
                              sx={{ "& .MuiPaginationItem-root.Mui-selected": { backgroundColor: "#2ca58d" } }}
                            />
                          </Box>
                        )}
                      </Box>
                    )}
                    {tracking.late?.length > 0 && (
                      <Box sx={{ p: 2, borderRadius: "16px", bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#2ca58d", mb: 1.5 }}>
                          เช็คอินแล้วแต่มาสาย ({tracking.late.length})
                        </Typography>
                        {(tracking.late as any[]).slice((pageLate - 1) * PER_PAGE, pageLate * PER_PAGE).map((item: any) => (
                          <Box
                            key={item.id}
                            sx={{
                              py: 1.5,
                              px: 2,
                              borderRadius: 2,
                              bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.03)",
                              mb: 1,
                              display: "flex",
                              justifyContent: "space-between",
                              alignItems: "center",
                              gap: 1,
                              "&:last-child": { mb: 0 },
                            }}
                          >
                            <Box onClick={() => navigate(`/attendance-management/${item.id}`)} sx={{ flex: 1, minWidth: 0, cursor: "pointer" }}>
                              <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>{item.guard_name}</Typography>
                              <Typography sx={{ fontSize: 13, color: secondaryColor }}>{item.start_time} • ฿{Number(item.late_fine).toLocaleString()} • {item.location}</Typography>
                            </Box>
                            {item.guard_phone && (
                              <IconButton size="small" onClick={() => handleCall(item.guard_phone)} sx={{ color: "#2ca58d", border: "1px solid", borderColor: "#2ca58d" }}>
                                <Phone sx={{ fontSize: 18 }} />
                              </IconButton>
                            )}
                          </Box>
                        ))}
                        {tracking.late.length > PER_PAGE && (
                          <Box display="flex" justifyContent="center" py={1.5}>
                            <Pagination
                              count={Math.ceil(tracking.late.length / PER_PAGE)}
                              page={pageLate}
                              onChange={(_, p) => setPageLate(p)}
                              color="primary"
                              size="small"
                              sx={{ "& .MuiPaginationItem-root.Mui-selected": { backgroundColor: "#2ca58d" } }}
                            />
                          </Box>
                        )}
                      </Box>
                    )}
                    {tracking.absent?.length > 0 && (
                      <Box sx={{ p: 2, borderRadius: "16px", bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626", mb: 1.5 }}>
                          ขาดงาน ({tracking.absent.length})
                        </Typography>
                        {(tracking.absent as any[]).slice((pageAbsent - 1) * PER_PAGE, pageAbsent * PER_PAGE).map((item: any) => (
                          <Box
                            key={item.scheduling_id}
                            sx={{
                              py: 1.5,
                              px: 2,
                              borderRadius: 2,
                              bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.03)",
                              mb: 1,
                              display: "flex",
                              justifyContent: "space-between",
                              alignItems: "center",
                              gap: 1,
                              "&:last-child": { mb: 0 },
                            }}
                          >
                            <Box sx={{ flex: 1, minWidth: 0 }}>
                              <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>{item.guard_name}</Typography>
                              <Typography sx={{ fontSize: 13, color: secondaryColor }}>{item.client_name} • {item.location} • {item.from_time || "-"} - {item.to_time || "-"}</Typography>
                            </Box>
                            <Box sx={{ display: "flex", gap: 0.5 }}>
                              <Button
                                size="small"
                                variant="contained"
                                startIcon={<PersonAdd sx={{ fontSize: 18 }} />}
                                onClick={(e) => { e.stopPropagation(); openReplaceDialog(item, "absent"); }}
                                sx={{ fontSize: 12, py: 0.5, textTransform: "none", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                              >
                                หาคนแทน
                              </Button>
                              {item.guard_phone && (
                                <IconButton size="small" onClick={() => handleCall(item.guard_phone)} sx={{ color: "#2ca58d", border: "1px solid", borderColor: "#2ca58d" }}>
                                  <Phone sx={{ fontSize: 18 }} />
                                </IconButton>
                              )}
                            </Box>
                          </Box>
                        ))}
                        {tracking.absent.length > PER_PAGE && (
                          <Box display="flex" justifyContent="center" py={1.5}>
                            <Pagination
                              count={Math.ceil(tracking.absent.length / PER_PAGE)}
                              page={pageAbsent}
                              onChange={(_, p) => setPageAbsent(p)}
                              color="primary"
                              size="small"
                              sx={{ "& .MuiPaginationItem-root.Mui-selected": { backgroundColor: "#2ca58d" } }}
                            />
                          </Box>
                        )}
                      </Box>
                    )}
                  </Box>
                ) : (
                  <Box
                    sx={{
                      py: 8,
                      px: 3,
                      textAlign: "center",
                      bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                      borderRadius: "16px",
                      border: "2px dashed",
                      borderColor: "rgba(44,165,141,0.2)",
                    }}
                  >
                    <TrackChanges sx={{ fontSize: 48, color: "#2ca58d", mb: 1.5, opacity: 0.6 }} />
                    <Typography sx={{ fontSize: 16, fontWeight: 700, color: labelColor }}>ไม่มีรายการในวันที่เลือก</Typography>
                    <Typography sx={{ fontSize: 14, color: secondaryColor }}>ทุกคนลงเวลาครบหรือยังไม่มีกำหนดงาน</Typography>
                  </Box>
                )}
              </>
            )}
          </Box>
        </Box>
      </Fade>

      <Dialog
        open={!!replaceDialog}
        onClose={closeReplaceDialog}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid rgba(44,165,141,0.2)",
          },
        }}
      >
        <DialogTitle sx={{ color: labelColor }}>หาคนแทน</DialogTitle>
        <DialogContent>
          {replaceDialog && (
            <>
              <Typography sx={{ mb: 2, fontSize: 14, color: secondaryColor }}>
                แทน: {replaceDialog.item.guard_name} | {replaceDialog.item.client_name} - {replaceDialog.item.location}
              </Typography>
              <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                <Box>
                  <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 1, color: labelColor }}>ช่วงวันที่มอบหมายแทน</Typography>
                  <Box sx={{ display: "flex", gap: 1 }}>
                    <TextField
                      type="date"
                      size="small"
                      label="ตั้งแต่"
                      value={replaceStartDate}
                      onChange={(e) => setReplaceStartDate(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      inputProps={{
                        min: replaceDialog?.item?.scheduling_start_date || trackingDate,
                        max: replaceDialog?.item?.scheduling_end_date || trackingDate,
                      }}
                      fullWidth
                      sx={{ "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
                    />
                    <TextField
                      type="date"
                      size="small"
                      label="ถึง"
                      value={replaceEndDate}
                      onChange={(e) => setReplaceEndDate(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      inputProps={{
                        min: replaceDialog?.item?.scheduling_start_date || trackingDate,
                        max: replaceDialog?.item?.scheduling_end_date || trackingDate,
                      }}
                      fullWidth
                      sx={{ "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
                    />
                  </Box>
                </Box>
                <FormControl fullWidth size="small" sx={{ "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                  <InputLabel>เลือกรปภ.แทน</InputLabel>
                  <Select
                    value={replaceGuardId}
                    label="เลือกรปภ.แทน"
                    onChange={(e) => setReplaceGuardId(e.target.value)}
                    disabled={replaceLoading}
                    renderValue={(selected) => {
                      if (!selected) return replaceLoading ? "กำลังโหลด..." : "เลือกรปภ.";
                      const g = replaceGuards.find((x: any) => String(x.id) === selected);
                      return g ? `${g.name}${g.phone_number ? ` (${g.phone_number})` : ""}` : "";
                    }}
                  >
                    <MenuItem value="">
                      {replaceLoading ? "กำลังโหลด..." : "เลือกรปภ."}
                    </MenuItem>
                    {replaceGuards.map((g: any) => (
                      <MenuItem key={g.id} value={String(g.id)} sx={{ alignItems: "flex-start", whiteSpace: "normal", py: 1.25 }}>
                        <Box>
                          <Typography variant="body2" fontWeight={600} sx={{ color: labelColor }}>
                            {g.name} {g.phone_number ? `(${g.phone_number})` : ""}
                          </Typography>
                          <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mt: 0.5, lineHeight: 1.4 }}>
                            {Array.isArray(g.shifts_on_date) && g.shifts_on_date.length > 0
                              ? g.shifts_on_date.map((s: { label: string }) => s.label).join(" · ")
                              : "ไม่มีงานอื่นในวันนี้"}
                          </Typography>
                        </Box>
                      </MenuItem>
                    ))}
                  </Select>
                </FormControl>
              </Box>
            </>
          )}
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2 }}>
          <Button onClick={closeReplaceDialog} sx={{ color: secondaryColor }}>ยกเลิก</Button>
          <Button
            variant="contained"
            onClick={handleReplaceConfirm}
            disabled={!replaceGuardId || !replaceStartDate || !replaceEndDate || replaceSubmitting}
            sx={{ bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
          >
            {replaceSubmitting ? <CircularProgress size={20} sx={{ color: "#fff" }} /> : "ยืนยันแทน"}
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default AttendanceTracking;
