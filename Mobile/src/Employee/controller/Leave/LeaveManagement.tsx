import { actsAsOwnerOrManager } from "@/utils/roleDelegation";
import {
  Box,
  Typography,
  Card,
  Chip,
  Pagination,
  CircularProgress,
  Divider,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  IconButton,
  Button,
  Stack,
  useTheme,
  TextField,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Snackbar,
  Alert,
  Avatar,
  Collapse,
  Paper,
  Fade
} from "@mui/material";
import {
  Close,
  FilterList,
  Refresh,
  CalendarMonth,
  Person,
  CheckCircle,
  Cancel,
  AttachFile,
  ArrowForward,
  PersonAdd,
  Phone,
  EventBusy,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";

interface LeaveItem {
  id: number;
  guard_id: number;
  guard_name: string;
  guard_phone?: string | null;
  applicant_type?: string | null;
  applicant_is_security_guard?: boolean;
  leave_type: string;
  type_label: string;
  leave_unit?: "day" | "hour";
  hourly_hours?: number;
  start_date: string;
  end_date: string;
  duration: number;
  reason: string;
  rejection_reason?: string;
  status: string;
  has_replacement?: boolean;
  attachment: string | null;
  created_at: string;
}

const STATUS_CONFIG: Record<string, { label: string; color: string; bg: string }> = {
  Pending: { label: "รอดำเนินการ", color: "#f59e0b", bg: "#fef3c7" },
  Approved: { label: "อนุมัติแล้ว", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  Approve: { label: "อนุมัติแล้ว", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  Reject: { label: "ปฏิเสธแล้ว", color: "#ef4444", bg: "#fee2e2" },
};

const FILTER_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "Pending", label: "รอดำเนินการ" },
  { value: "Approved", label: "อนุมัติแล้ว" },
  { value: "Reject", label: "ปฏิเสธแล้ว" },
];

const LeaveManagement = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get, Put, Post } = useContext(HttpContext);
  const { auth } = useContext(MainContext);

  const [leaves, setLeaves] = useState<LeaveItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState("");
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [showFilter, setShowFilter] = useState(false);

  const [replaceDialog, setReplaceDialog] = useState<LeaveItem | null>(null);
  const [replaceGuards, setReplaceGuards] = useState<{ id: number; name: string; phone_number?: string }[]>([]);
  const [replaceGuardId, setReplaceGuardId] = useState("");
  const [replaceLoading, setReplaceLoading] = useState(false);
  const [replaceSubmitting, setReplaceSubmitting] = useState(false);

  const [selectedLeave, setSelectedLeave] = useState<LeaveItem | null>(null);
  const [actionLoading, setActionLoading] = useState(false);
  const [snackbar, setSnackbar] = useState<{ open: boolean; message: string; severity: "success" | "error" }>({
    open: false,
    message: "",
    severity: "success",
  });

  const fetchLeaves = useCallback(async (page = 1, append = false) => {
    setLoading(!append);
    try {
      let url = "leave/list";
      const params: string[] = [];
      if (filterStatus) params.push(`status=${filterStatus}`);
      if (dateFrom) params.push(`date_from=${dateFrom}`);
      if (dateTo) params.push(`date_to=${dateTo}`);
      params.push(`per_page=4`);
      params.push(`page=${page}`);
      url += "?" + params.join("&");
      const res = await Get(url);
      const data = res?.data?.data ?? [];
      if (append) {
        setLeaves((prev) => [...prev, ...data]);
      } else {
        setLeaves(data);
      }
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch leaves error:", err);
      if (!append) setLeaves([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterStatus, dateFrom, dateTo]);

  useEffect(() => {
    fetchLeaves();
  }, [fetchLeaves]);

  const handleApprove = async () => {
    if (!selectedLeave) return;
    setActionLoading(true);
    try {
      const res = await Put(`leave/${selectedLeave.id}/approve`, {});
      if (res?.data?.status === "success" || res?.data?.message === "Action successful") {
        setSnackbar({ open: true, message: res.data.message || "บันทึกผลแล้ว", severity: "success" });
        setSelectedLeave(null);
        fetchLeaves();
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || "เกิดข้อผิดพลาด";
      setSnackbar({ open: true, message: msg, severity: "error" });
    } finally {
      setActionLoading(false);
    }
  };

  const handleReject = async () => {
    if (!selectedLeave) return;
    const reason = window.prompt("กรุณาระบุเหตุผลไม่อนุมัติ")?.trim();
    if (!reason) return;
    setActionLoading(true);
    try {
      const res = await Put(`leave/${selectedLeave.id}/reject`, { rejection_reason: reason });
      if (res?.data?.status === "success" || res?.data?.message === "Action successful") {
        setSnackbar({ open: true, message: "ปฏิเสธใบลาเรียบร้อย", severity: "success" });
        setSelectedLeave(null);
        fetchLeaves();
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || "เกิดข้อผิดพลาด";
      setSnackbar({ open: true, message: msg, severity: "error" });
    } finally {
      setActionLoading(false);
    }
  };

  const formatDate = (iso?: string | null) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
      });
    } catch {
      return iso;
    }
  };

  const getStatusChip = (status: string) => {
    const config = STATUS_CONFIG[status] || { label: status, color: "#6b7280", bg: "#f3f4f6" };
    return (
      <Chip
        label={config.label}
        size="small"
        sx={{
          fontSize: "0.75rem",
          height: 24,
          bgcolor: config.bg,
          color: config.color,
          fontWeight: 700,
          borderRadius: "8px",
          px: 1,
        }}
      />
    );
  };

  const getLeaveTypeStyle = (leaveType: string) => {
    if (leaveType === "sick") return { color: isDark ? "#fff" : "#ef4444", bg: isDark ? "#c62828" : "#fee2e2" };
    if (leaveType === "emergency_personal") return { color: isDark ? "#fff" : "#e65100", bg: isDark ? "#e65100" : "#fff3e0" };
    return { color: isDark ? "#fff" : "#2ca58d", bg: isDark ? "#2ca58d" : "rgba(44,165,141,0.15)" };
  };

  const formatDuration = (leave: LeaveItem) => {
    if (leave.leave_unit === "hour" && leave.hourly_hours != null) {
      return `${Number(leave.hourly_hours).toFixed(1)} ชม.`;
    }
    return `${leave.duration} วัน`;
  };

  const isSecurityGuardLeave = (leave: LeaveItem) =>
    leave.applicant_is_security_guard === true ||
    leave.applicant_type === "security guard" ||
    leave.applicant_type === "security_guard";

  const canReplace = (leave: LeaveItem) => {
    if (!isSecurityGuardLeave(leave)) return false;
    const today = new Date().toISOString().slice(0, 10);
    const isApproved = leave.status === "Approved" || leave.status === "Approve";
    return isApproved && leave.end_date >= today && !leave.has_replacement;
  };

  const openReplaceDialog = (leave: LeaveItem, e?: React.MouseEvent) => {
    e?.stopPropagation();
    setReplaceDialog(leave);
    setReplaceGuardId("");
    setReplaceGuards([]);
    setReplaceLoading(true);
    Get(`leave/available-replacement-guards?leave_id=${leave.id}`)
      .then((res: any) => {
        if (res?.data?.success) setReplaceGuards(res.data.data || []);
      })
      .catch(() => setReplaceGuards([]))
      .finally(() => setReplaceLoading(false));
  };

  const closeReplaceDialog = () => setReplaceDialog(null);

  const handleReplaceConfirm = async () => {
    if (!replaceDialog || !replaceGuardId) return;
    setReplaceSubmitting(true);
    try {
      const res = await Post("leave/replace-for-leave", {
        leave_id: replaceDialog.id,
        new_guard_id: parseInt(replaceGuardId, 10),
      });
      if (res?.data?.success) {
        setSnackbar({ open: true, message: res.data.message || "มอบหมายคนแทนสำเร็จ", severity: "success" });
        closeReplaceDialog();
        fetchLeaves();
      } else {
        setSnackbar({ open: true, message: res?.data?.message || "เกิดข้อผิดพลาด", severity: "error" });
      }
    } catch (err: any) {
      setSnackbar({ open: true, message: err?.response?.data?.message || "เกิดข้อผิดพลาด", severity: "error" });
    } finally {
      setReplaceSubmitting(false);
    }
  };

  const handleCall = (phone: string, e?: React.MouseEvent) => {
    e?.stopPropagation();
    if (phone) window.location.href = `tel:${phone}`;
  };

  const isOwnerOrManager = actsAsOwnerOrManager(auth);

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="จัดการใบลา"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate(EMPLOYEE_HOME_PATH)}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{
          pt: 2,
          pb: 12,
          justifyContent: "flex-start",
          alignItems: "stretch",
          overflowY: "auto",
          px: 0,
        }}
      >
        <Box sx={{ maxWidth: { xs: "100%", sm: "600px" }, mx: "auto", width: "100%" }}>
          <Box sx={{ p: 2, display: "flex", flexDirection: "column", gap: 2 }}>
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 1 }}>
              <Box>
                <Typography variant="h5" fontWeight="800" sx={{ color: labelColor, letterSpacing: "-0.5px" }}>
                  รายการใบลา
                </Typography>
                <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5 }}>
                  ตรวจสอบและจัดการใบลาของพนักงาน
                </Typography>
              </Box>
              <Box sx={{ display: "flex", gap: 1 }}>
                <IconButton
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{
                    bgcolor: showFilter ? "rgba(44,165,141,0.15)" : isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    color: "#2ca58d",
                    border: "1px solid rgba(44,165,141,0.2)",
                    transition: "all 0.2s",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.1)" },
                  }}
                >
                  <FilterList fontSize="small" />
                </IconButton>
                <IconButton
                  onClick={() => fetchLeaves()}
                  sx={{
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    color: "#2ca58d",
                    border: "1px solid rgba(44,165,141,0.2)",
                    transition: "all 0.2s",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.1)" },
                  }}
                >
                  <Refresh fontSize="small" />
                </IconButton>
              </Box>
            </Box>

            <Collapse in={showFilter}>
              <Paper
                elevation={0}
                sx={{
                  p: 2,
                  mb: 1,
                  borderRadius: "16px",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                }}
              >
                <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                  <Typography variant="subtitle2" fontWeight="700" sx={{ color: labelColor }}>
                    ตัวกรองข้อมูล
                  </Typography>
                  <FormControl fullWidth size="small" sx={{ "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                    <InputLabel sx={{ fontSize: "0.875rem" }}>สถานะ</InputLabel>
                    <Select
                      value={filterStatus}
                      label="สถานะ"
                      onChange={(e) => setFilterStatus(e.target.value)}
                      sx={{ borderRadius: 2 }}
                    >
                      {FILTER_OPTIONS.map((opt) => (
                        <MenuItem key={opt.value} value={opt.value}>
                          {opt.label}
                        </MenuItem>
                      ))}
                    </Select>
                  </FormControl>
                  <Box sx={{ display: "flex", gap: 1.5 }}>
                    <TextField
                      type="date"
                      size="small"
                      label="ตั้งแต่"
                      value={dateFrom}
                      onChange={(e) => setDateFrom(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{ flex: 1, "& .MuiOutlinedInput-root": { borderRadius: 2 }, "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
                    />
                    <TextField
                      type="date"
                      size="small"
                      label="ถึง"
                      value={dateTo}
                      onChange={(e) => setDateTo(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{ flex: 1, "& .MuiOutlinedInput-root": { borderRadius: 2 }, "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
                    />
                  </Box>
                </Box>
              </Paper>
            </Collapse>

            {loading ? (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 10, gap: 2 }}>
                <CircularProgress size={40} thickness={4} sx={{ color: "#2ca58d" }} />
                <Typography variant="body2" sx={{ color: secondaryColor, fontWeight: 500 }}>
                  กำลังดึงข้อมูลใบลา...
                </Typography>
              </Box>
            ) : leaves.length === 0 ? (
              <Fade in>
                <Box
                  sx={{
                    py: 10,
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    borderRadius: "16px",
                    border: "2px dashed",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <EventBusy sx={{ fontSize: 64, color: "#2ca58d", mb: 2, opacity: 0.5 }} />
                  <Typography variant="h6" fontWeight="bold" sx={{ color: labelColor }}>
                    ไม่มีข้อมูลใบลา
                  </Typography>
                  <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5 }}>
                    ในขณะนี้ยังไม่มีรายการใบลาให้แสดง
                  </Typography>
                </Box>
              </Fade>
            ) : (
              <>
              <Stack spacing={2}>
                {leaves.map((leave, index) => (
                  <Fade in key={leave.id} style={{ transitionDelay: `${index * 50}ms` }}>
                    <Card
                      elevation={0}
                      onClick={() => setSelectedLeave(leave)}
                      sx={{
                        p: 2.5,
                        borderRadius: "16px",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        cursor: "pointer",
                        position: "relative",
                        overflow: "hidden",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        transition: "all 0.3s cubic-bezier(0.4, 0, 0.2, 1)",
                        "&:hover": {
                          transform: "translateY(-2px)",
                          boxShadow: isDark ? "0 8px 24px rgba(0,0,0,0.2)" : "0 8px 24px rgba(44,165,141,0.12)",
                          borderColor: "rgba(44,165,141,0.4)",
                        },
                        "&::before": {
                          content: '""',
                          position: "absolute",
                          left: 0,
                          top: 0,
                          width: 4,
                          height: "100%",
                          bgcolor: getLeaveTypeStyle(leave.leave_type).color,
                          borderTopLeftRadius: 16,
                          borderBottomLeftRadius: 16,
                        },
                      }}
                    >
                      <Box sx={{ display: "flex", gap: 2, alignItems: "flex-start" }}>
                        <Avatar
                          variant="rounded"
                          sx={{
                            width: 56,
                            height: 56,
                            bgcolor: getLeaveTypeStyle(leave.leave_type).bg,
                            color: getLeaveTypeStyle(leave.leave_type).color,
                            borderRadius: 3,
                          }}
                        >
                          <CalendarMonth sx={{ fontSize: 28 }} />
                        </Avatar>

                        <Box sx={{ flex: 1, minWidth: 0 }}>
                          <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1, mb: 1 }}>
                            <Box sx={{ minWidth: 0 }}>
                              <Typography variant="subtitle1" fontWeight="800" sx={{ color: labelColor, lineHeight: 1.2 }}>
                                {leave.guard_name}
                              </Typography>
                              {leave.applicant_type && (
                                <Chip
                                  label={leave.applicant_type}
                                  size="small"
                                  sx={{
                                    mt: 0.5,
                                    height: 20,
                                    fontSize: "0.65rem",
                                    bgcolor: isDark ? "rgba(255,255,255,0.08)" : "#f3f4f6",
                                    color: secondaryColor,
                                  }}
                                />
                              )}
                            </Box>
                            {getStatusChip(leave.status)}
                          </Box>

                          <Box sx={{ display: "flex", alignItems: "center", gap: 1, flexWrap: "wrap", mb: 1 }}>
                            <Chip
                              label={leave.type_label}
                              size="small"
                              sx={{
                                fontSize: "0.75rem",
                                height: 24,
                                bgcolor: getLeaveTypeStyle(leave.leave_type).bg,
                                color: getLeaveTypeStyle(leave.leave_type).color,
                                fontWeight: 700,
                                borderRadius: "6px",
                              }}
                            />
                            <Typography variant="body2" sx={{ fontWeight: 600, color: secondaryColor }}>
                              • {formatDuration(leave)}
                            </Typography>
                          </Box>

                          <Typography variant="body2" sx={{ display: "flex", alignItems: "center", gap: 1, color: secondaryColor, fontWeight: 500, fontSize: "0.85rem" }}>
                            {leave.leave_unit === "hour"
                              ? `วันที่ ${formatDate(leave.start_date)}`
                              : (
                                <>
                                  {formatDate(leave.start_date)}
                                  <ArrowForward sx={{ fontSize: 14, color: "#cbd5e1" }} />
                                  {formatDate(leave.end_date)}
                                </>
                              )}
                          </Typography>
                        </Box>
                      </Box>

                      {isOwnerOrManager && (canReplace(leave) || leave.has_replacement || leave.guard_phone) && (
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mt: 2, pt: 2, borderTop: "1px dashed", borderColor: "rgba(44,165,141,0.2)" }}>
                          {canReplace(leave) && (
                            <Button
                              size="small"
                              variant="contained"
                              startIcon={<PersonAdd sx={{ fontSize: 18 }} />}
                              onClick={(e) => openReplaceDialog(leave, e)}
                              sx={{
                                fontSize: "0.8rem",
                                py: 0.8,
                                px: 2,
                                textTransform: "none",
                                borderRadius: 3,
                                fontWeight: 700,
                                bgcolor: "#2ca58d",
                                "&:hover": { bgcolor: "#248f7a" },
                              }}
                            >
                              หาคนแทน
                            </Button>
                          )}
                          {leave.has_replacement && (
                            <Chip
                              label="มีคนแทนแล้ว"
                              size="small"
                              icon={<CheckCircle sx={{ fontSize: 16 }} />}
                              sx={{
                                fontSize: "0.75rem",
                                height: 32,
                                bgcolor: "rgba(44,165,141,0.15)",
                                color: "#2ca58d",
                                fontWeight: 700,
                                borderRadius: 2,
                                px: 0.5,
                              }}
                            />
                          )}
                          {leave.guard_phone && (
                            <IconButton
                              size="medium"
                              onClick={(e) => handleCall(leave.guard_phone!, e)}
                              sx={{
                                ml: "auto",
                                color: "#2ca58d",
                                bgcolor: "rgba(44,165,141,0.15)",
                                width: 36,
                                height: 36,
                                borderRadius: 2,
                                "&:hover": {
                                  bgcolor: "#2ca58d",
                                  color: "#fff",
                                  transform: "scale(1.05)",
                                },
                                transition: "all 0.2s",
                              }}
                            >
                              <Phone sx={{ fontSize: 18 }} />
                            </IconButton>
                          )}
                        </Box>
                      )}
                    </Card>
                  </Fade>
                ))}
              </Stack>
              {pagination && pagination.total_pages > 1 && (
                <Box display="flex" justifyContent="center" py={2}>
                  <Pagination
                    count={pagination.total_pages}
                    page={pagination.current_page}
                    onChange={(_, p) => fetchLeaves(p)}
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
        </Box>
      </AppLayout>

      <Dialog
        open={selectedLeave !== null}
        onClose={() => !actionLoading && setSelectedLeave(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            mx: 2,
            maxHeight: "90vh",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid rgba(44,165,141,0.2)",
            boxShadow: isDark ? "0 25px 50px rgba(0,0,0,0.4)" : "0 25px 50px -12px rgba(0,0,0,0.15)",
          },
        }}
      >
        {selectedLeave && (
          <>
            <DialogTitle sx={{ pt: 3, pb: 2, px: 3, display: "flex", alignItems: "flex-start", justifyContent: "space-between" }}>
              <Box sx={{ flex: 1, pr: 2 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1.5 }}>
                  {getStatusChip(selectedLeave.status)}
                  <Chip
                    label={selectedLeave.type_label}
                    size="small"
                    sx={{
                      fontSize: "0.75rem",
                      height: 24,
                      bgcolor: getLeaveTypeStyle(selectedLeave.leave_type).bg,
                      color: getLeaveTypeStyle(selectedLeave.leave_type).color,
                      fontWeight: 700,
                      borderRadius: "6px",
                    }}
                  />
                </Box>
                <Typography variant="h5" fontWeight="800" sx={{ color: labelColor, lineHeight: 1.2 }}>
                  {selectedLeave.guard_name}
                </Typography>
                <Typography variant="caption" sx={{ color: secondaryColor, display: "flex", alignItems: "center", mt: 1 }}>
                  <Person sx={{ fontSize: 14, mr: 0.5 }} /> ส่งคำขอเมื่อ {formatDate(selectedLeave.created_at)}
                </Typography>
              </Box>
              <IconButton onClick={() => setSelectedLeave(null)} disabled={actionLoading} sx={{ bgcolor: "rgba(44,165,141,0.1)", color: "#2ca58d", "&:hover": { bgcolor: "rgba(44,165,141,0.2)" } }}>
                <Close />
              </IconButton>
            </DialogTitle>

            <DialogContent sx={{ px: 3, pb: 4 }}>
              <Box sx={{ mb: 3 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1.5 }}>
                  <CalendarMonth sx={{ fontSize: 20, color: "#2ca58d" }} />
                  <Typography variant="subtitle1" fontWeight="700" sx={{ color: labelColor }}>
                    ช่วงเวลาที่ลา
                  </Typography>
                </Box>
                <Box sx={{ display: "flex", alignItems: "center", gap: 2, p: 2, bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)", borderRadius: 3, border: "1px solid", borderColor: "rgba(44,165,141,0.2)", flexWrap: "wrap" }}>
                  {selectedLeave.leave_unit === "hour" ? (
                    <>
                      <Box sx={{ flex: 1, minWidth: 120 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, textTransform: "uppercase", letterSpacing: "0.5px" }}>วันที่</Typography>
                        <Typography variant="body1" fontWeight="700" sx={{ color: labelColor, mt: 0.5 }}>{formatDate(selectedLeave.start_date)}</Typography>
                      </Box>
                      <Box sx={{ px: 2, py: 1, bgcolor: "rgba(44,165,141,0.15)", borderRadius: 2, textAlign: "center" }}>
                        <Typography variant="h5" fontWeight="800" sx={{ color: "#2ca58d", lineHeight: 1 }}>
                          {selectedLeave.hourly_hours != null ? Number(selectedLeave.hourly_hours).toFixed(1) : "-"}
                        </Typography>
                        <Typography variant="caption" fontWeight="700" sx={{ color: "#2ca58d" }}>ชม.</Typography>
                      </Box>
                    </>
                  ) : (
                    <>
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, textTransform: "uppercase", letterSpacing: "0.5px" }}>เริ่มต้น</Typography>
                        <Typography variant="body1" fontWeight="700" sx={{ color: labelColor, mt: 0.5 }}>{formatDate(selectedLeave.start_date)}</Typography>
                      </Box>
                      <ArrowForward sx={{ color: secondaryColor }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, textTransform: "uppercase", letterSpacing: "0.5px" }}>สิ้นสุด</Typography>
                        <Typography variant="body1" fontWeight="700" sx={{ color: labelColor, mt: 0.5 }}>{formatDate(selectedLeave.end_date)}</Typography>
                      </Box>
                      <Box sx={{ px: 2, py: 1, bgcolor: "rgba(44,165,141,0.15)", borderRadius: 2, textAlign: "center" }}>
                        <Typography variant="h5" fontWeight="800" sx={{ color: "#2ca58d", lineHeight: 1 }}>{selectedLeave.duration}</Typography>
                        <Typography variant="caption" fontWeight="700" sx={{ color: "#2ca58d" }}>วัน</Typography>
                      </Box>
                    </>
                  )}
                </Box>
              </Box>

              <Divider sx={{ my: 3, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />

              <Box sx={{ mb: 3 }}>
                <Typography variant="subtitle1" fontWeight="700" sx={{ color: labelColor }} gutterBottom>
                  เหตุผลการลา
                </Typography>
                <Typography variant="body1" sx={{ color: secondaryColor, lineHeight: 1.6, bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)", p: 2, borderRadius: 3 }}>
                  {selectedLeave.reason || "ไม่ได้ระบุเหตุผล"}
                  {selectedLeave.rejection_reason && <span> • เหตุผลที่ไม่อนุมัติ {selectedLeave.rejection_reason}</span>}
                </Typography>
              </Box>

              {selectedLeave.attachment && (
                <Box sx={{ mb: 3 }}>
                  <Button
                    variant="outlined"
                    fullWidth
                    href={selectedLeave.attachment}
                    target="_blank"
                    rel="noopener noreferrer"
                    startIcon={<AttachFile />}
                    sx={{ py: 1.5, borderRadius: 3, textTransform: "none", fontWeight: 700, borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d", "&:hover": { bgcolor: "rgba(44,165,141,0.08)" } }}
                  >
                    ดูเอกสารหลักฐานแนบ
                  </Button>
                </Box>
              )}

              {selectedLeave.status === "Pending" && (
                <Box sx={{ display: "flex", gap: 2, mt: 4 }}>
                  <Button
                    variant="contained"
                    fullWidth
                    startIcon={actionLoading ? undefined : <CheckCircle />}
                    onClick={handleApprove}
                    disabled={actionLoading}
                    sx={{ py: 1.5, borderRadius: 3, textTransform: "none", fontWeight: 700, fontSize: "1rem", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                  >
                    {actionLoading ? <CircularProgress size={24} color="inherit" /> : "อนุมัติ"}
                  </Button>
                  <Button
                    variant="contained"
                    fullWidth
                    startIcon={actionLoading ? undefined : <Cancel />}
                    onClick={handleReject}
                    disabled={actionLoading}
                    sx={{ py: 1.5, borderRadius: 3, textTransform: "none", fontWeight: 700, fontSize: "1rem", bgcolor: "#ef4444", boxShadow: "0 4px 12px rgba(239, 68, 68, 0.25)", "&:hover": { bgcolor: "#dc2626", boxShadow: "0 6px 16px rgba(239, 68, 68, 0.35)" } }}
                  >
                    {actionLoading ? <CircularProgress size={24} color="inherit" /> : "ปฏิเสธ"}
                  </Button>
                </Box>
              )}

              {(selectedLeave.status === "Approved" || selectedLeave.status === "Reject" || selectedLeave.status === "Approve") && (
                <Box sx={{ mt: 3, p: 2, borderRadius: 3, bgcolor: selectedLeave.status === "Approved" || selectedLeave.status === "Approve" ? "rgba(44,165,141,0.12)" : "#fee2e2", textAlign: "center", border: "1px solid", borderColor: selectedLeave.status === "Approved" || selectedLeave.status === "Approve" ? "rgba(44,165,141,0.3)" : "#fecaca" }}>
                  <Typography variant="subtitle1" fontWeight="800" sx={{ color: selectedLeave.status === "Approved" || selectedLeave.status === "Approve" ? "#2ca58d" : "#dc2626" }}>
                    ใบลาถูก{selectedLeave.status === "Approved" || selectedLeave.status === "Approve" ? "อนุมัติ" : "ปฏิเสธ"}แล้ว
                  </Typography>
                </Box>
              )}

              {(selectedLeave.status === "Approved" || selectedLeave.status === "Approve") && isOwnerOrManager && (
                 <Box sx={{ display: "flex", gap: 1.5, mt: 3, flexWrap: "wrap", justifyContent: "center" }}>
                   {canReplace(selectedLeave) && (
                     <Button
                       variant="contained"
                       startIcon={<PersonAdd />}
                       onClick={() => {
                         setSelectedLeave(null);
                         openReplaceDialog(selectedLeave);
                       }}
                       sx={{
                         textTransform: "none",
                         bgcolor: "#2ca58d",
                         borderRadius: 3,
                         fontWeight: 700,
                         px: 3,
                         "&:hover": { bgcolor: "#248f7a" },
                       }}
                     >
                       หาคนแทน
                     </Button>
                   )}
                   {selectedLeave.has_replacement && (
                     <Chip label="มีคนแทนเรียบร้อยแล้ว" icon={<CheckCircle />} sx={{ bgcolor: "rgba(44,165,141,0.15)", color: "#2ca58d", fontWeight: 700, borderRadius: 2, height: 36, px: 1 }} />
                   )}
                   {selectedLeave.guard_phone && (
                     <Button
                       variant="outlined"
                       startIcon={<Phone />}
                       onClick={() => handleCall(selectedLeave.guard_phone!)}
                       sx={{ textTransform: "none", borderRadius: 3, fontWeight: 700, borderColor: "#2ca58d", color: "#2ca58d", "&:hover": { borderColor: "#248f7a", color: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" } }}
                     >
                       โทรติดต่อ
                     </Button>
                   )}
                 </Box>
               )}
            </DialogContent>
          </>
        )}
      </Dialog>

      <Dialog
        open={!!replaceDialog}
        onClose={closeReplaceDialog}
        maxWidth="xs"
        fullWidth
        PaperProps={{ sx: { borderRadius: "16px", p: 1, bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff", border: "1px solid rgba(44,165,141,0.2)" } }}
      >
        {replaceDialog && (
          <>
            <DialogTitle sx={{ display: "flex", alignItems: "center", gap: 1.5, pb: 1 }}>
              <Avatar sx={{ bgcolor: "rgba(44,165,141,0.2)", color: "#2ca58d", width: 40, height: 40 }}>
                <PersonAdd />
              </Avatar>
              <Typography variant="h6" fontWeight="800" sx={{ color: labelColor }}>
                หาคนแทนพนักงานพัก
              </Typography>
            </DialogTitle>
            <DialogContent>
              <Box sx={{ display: "flex", flexDirection: "column", gap: 2, pt: 1 }}>
                <Typography variant="body2" sx={{ color: secondaryColor, lineHeight: 1.6 }}>
                  กรุณาเลือกรปภ.ที่ว่างในช่วงวันที่ <b>{formatDate(replaceDialog.start_date)}</b> ถึง <b>{formatDate(replaceDialog.end_date)}</b>
                </Typography>
                
                {replaceLoading ? (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 4, flexDirection: "column", alignItems: "center", gap: 2 }}>
                    <CircularProgress size={32} thickness={4} sx={{ color: "#2ca58d" }} />
                    <Typography variant="body2" sx={{ color: secondaryColor, fontWeight: 600 }}>กำลังค้นหารปภ.ที่อยู่ในสถานะว่าง...</Typography>
                  </Box>
                ) : replaceGuards.length === 0 ? (
                  <Box sx={{ textAlign: "center", py: 3, bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)", borderRadius: 3, border: "1px dashed rgba(44,165,141,0.3)" }}>
                    <Typography variant="body2" fontWeight="600" sx={{ color: "#ef4444" }}>
                      ไม่พบรปภ.ที่ว่างในช่วงเวลานี้
                    </Typography>
                  </Box>
                ) : (
                  <FormControl fullWidth sx={{ "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                    <InputLabel id="guard-select-label">เลือกรปภ. สำหรับแทน</InputLabel>
                    <Select
                      labelId="guard-select-label"
                      value={replaceGuardId}
                      label="เลือกรปภ. สำหรับแทน"
                      onChange={(e) => setReplaceGuardId(e.target.value)}
                      sx={{ borderRadius: 3 }}
                      renderValue={(selected) => {
                        if (!selected) return "เลือกรปภ.";
                        const g = replaceGuards.find((x: any) => String(x.id) === selected);
                        return g ? `${g.name}${g.phone_number ? ` (${g.phone_number})` : ""}` : "";
                      }}
                    >
                      {replaceGuards.map((g: any) => (
                        <MenuItem key={g.id} value={String(g.id)} sx={{ alignItems: "flex-start", whiteSpace: "normal", py: 1.25 }}>
                          <Box>
                            <Typography variant="body2" fontWeight={700} sx={{ color: labelColor }}>
                              {g.name}
                              {g.phone_number ? ` (${g.phone_number})` : ""}
                            </Typography>
                            <Typography
                              variant="caption"
                              sx={{
                                color: secondaryColor,
                                display: "block",
                                mt: 0.5,
                                lineHeight: 1.45,
                                maxHeight: 120,
                                overflow: "auto",
                              }}
                            >
                              {Array.isArray(g.shifts_in_leave_period) && g.shifts_in_leave_period.length > 0
                                ? g.shifts_in_leave_period.map((s: { label: string }) => s.label).join(" · ")
                                : "ไม่มีงานที่มอบหมายในช่วงนี้"}
                            </Typography>
                          </Box>
                        </MenuItem>
                      ))}
                    </Select>
                  </FormControl>
                )}
              </Box>
            </DialogContent>
            <DialogActions sx={{ px: 3, pb: 3, pt: 0 }}>
              <Button onClick={closeReplaceDialog} disabled={replaceSubmitting} sx={{ color: secondaryColor, fontWeight: 700, textTransform: "none" }}>
                ยกเลิก
              </Button>
              <Button
                variant="contained"
                onClick={handleReplaceConfirm}
                disabled={!replaceGuardId || replaceGuards.length === 0 || replaceSubmitting}
                sx={{
                  bgcolor: "#2ca58d",
                  fontWeight: 700,
                  textTransform: "none",
                  borderRadius: 2,
                  px: 3,
                  "&:hover": { bgcolor: "#248f7a" },
                }}
              >
                {replaceSubmitting ? <CircularProgress size={22} color="inherit" /> : "ยืนยันการตั้งคนแทน"}
              </Button>
            </DialogActions>
          </>
        )}
      </Dialog>

      <Snackbar
        open={snackbar.open}
        autoHideDuration={4000}
        onClose={() => setSnackbar((s) => ({ ...s, open: false }))}
        anchorOrigin={{ vertical: "top", horizontal: "center" }}
      >
        <Alert
          onClose={() => setSnackbar((s) => ({ ...s, open: false }))}
          severity={snackbar.severity}
          variant="filled"
          sx={{ width: "100%", borderRadius: 3, fontWeight: "600", boxShadow: "0 10px 25px rgba(0,0,0,0.1)" }}
        >
          {snackbar.message}
        </Alert>
      </Snackbar>
    </>
  );
};

export default LeaveManagement;
