import {
  Box,
  Typography,
  Card,
  Chip,
  CircularProgress,
  Divider,
  Dialog,
  DialogTitle,
  DialogContent,
  IconButton,
  Button,
  Stack,
  Pagination,
  useTheme,
  TextField,
  MenuItem,
  Snackbar,
  Alert,
  Avatar,
} from "@mui/material";
import {
  Close,
  FilterList,
  Refresh,
  EventBusy,
  CalendarMonth,
  Person,
  CheckCircle,
  Cancel,
  AttachFile,
  ArrowForward,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext } from "@/context/Context";

interface LeaveItem {
  id: number;
  guard_id: number;
  guard_name: string;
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
  attachment: string | null;
  parent_id: number;
  created_at: string;
}

const STATUS_CONFIG: Record<
  string,
  { label: string; color: string; bg: string }
> = {
  Pending: { label: "รอดำเนินการ", color: "#e65100", bg: "#fff3e0" },
  Approved: { label: "อนุมัติแล้ว", color: "#2e7d32", bg: "#e8f5e9" },
  Approve: { label: "อนุมัติแล้ว", color: "#2e7d32", bg: "#e8f5e9" },
  Reject: { label: "ปฏิเสธแล้ว", color: "#c62828", bg: "#ffebee" },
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
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get, Put } = useContext(HttpContext);

  const [leaves, setLeaves] = useState<LeaveItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState("");
  const [showFilter, setShowFilter] = useState(false);

  const [selectedLeave, setSelectedLeave] = useState<LeaveItem | null>(null);

  const [actionLoading, setActionLoading] = useState(false);
  const [snackbar, setSnackbar] = useState<{
    open: boolean;
    message: string;
    severity: "success" | "error";
  }>({
    open: false,
    message: "",
    severity: "success",
  });

  const fetchLeaves = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "8");
      if (filterStatus) params.set("status", filterStatus);
      const res = await Get(`super-admin/leave/list?${params.toString()}`);
      if (res?.data?.data) {
        setLeaves(res.data.data);
      }
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch leaves error:", err);
      setLeaves([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterStatus]);

  useEffect(() => {
    fetchLeaves();
  }, [fetchLeaves]);

  const handleApprove = async () => {
    if (!selectedLeave) return;
    setActionLoading(true);
    try {
      const res = await Put(
        `super-admin/leave/${selectedLeave.id}/approve`,
        {}
      );
      if (res?.data?.status === "success") {
        setSnackbar({
          open: true,
          message: res.data.message || "บันทึกผลแล้ว",
          severity: "success",
        });
        setSelectedLeave(null);
        fetchLeaves(pagination?.current_page ?? 1);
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
      const res = await Put(
        `super-admin/leave/${selectedLeave.id}/reject`,
        { rejection_reason: reason }
      );
      if (res?.data?.status === "success") {
        setSnackbar({
          open: true,
          message: "ปฏิเสธใบลาเรียบร้อย",
          severity: "success",
        });
        setSelectedLeave(null);
        fetchLeaves(pagination?.current_page ?? 1);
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
    const config = STATUS_CONFIG[status] || {
      label: status,
      color: "#757575",
      bg: "#f5f5f5",
    };
    return (
      <Chip
        label={config.label}
        size="small"
        sx={{
          fontSize: "0.65rem",
          height: 22,
          bgcolor: config.bg,
          color: config.color,
          fontWeight: 700,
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

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="ใบลา"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate("/admin/home")}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{
          pt: 2,
          pb: 10,
          justifyContent: "flex-start",
          alignItems: "stretch",
          overflowY: "auto",
          px: 0,
        }}
      >
        <Box
          sx={{
            pb: 10,
            bgcolor: isDark ? "#10221e" : "#f6f8f8",
            display: "flex",
            flexDirection: "column",
            maxWidth: { xs: "100%", sm: "600px" },
            mx: "auto",
            width: "100%",
          }}
        >
          <Box
            sx={{ p: 2, display: "flex", flexDirection: "column", gap: 2 }}
          >
            {/* Header + Filter */}
            <Box
              sx={{
                display: "flex",
                alignItems: "center",
                justifyContent: "space-between",
              }}
            >
              <Typography
                variant="h6"
                fontWeight="bold"
                sx={{ color: labelColor }}
              >
                รายการใบลา (ทั้งระบบ)
              </Typography>
              <Box sx={{ display: "flex", gap: 1 }}>
                <IconButton
                  size="small"
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{ color: primaryColor }}
                >
                  <FilterList />
                </IconButton>
                <IconButton size="small" onClick={() => fetchLeaves(pagination?.current_page ?? 1)} sx={{ color: primaryColor }}>
                  <Refresh />
                </IconButton>
              </Box>
            </Box>

            {/* Filter */}
            {showFilter && (
              <TextField
                select
                label="กรองสถานะ"
                value={filterStatus}
                onChange={(e) => setFilterStatus(e.target.value)}
                fullWidth
                size="small"
                InputLabelProps={{ sx: { color: secondaryColor } }}
                SelectProps={{
                  sx: {
                    color: labelColor,
                    "& .MuiOutlinedInput-notchedOutline": {
                      borderColor: "rgba(44,165,141,0.3)",
                    },
                  },
                }}
              >
                {FILTER_OPTIONS.map((opt) => (
                  <MenuItem key={opt.value} value={opt.value}>
                    {opt.label}
                  </MenuItem>
                ))}
              </TextField>
            )}

            {/* List */}
            {loading ? (
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  py: 8,
                  gap: 2,
                }}
              >
                <CircularProgress size={40} sx={{ color: primaryColor }} />
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  กำลังโหลดข้อมูล...
                </Typography>
              </Box>
            ) : leaves.length === 0 ? (
              <Box
                sx={{
                  py: 6,
                  textAlign: "center",
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                }}
              >
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  ไม่มีใบลา
                </Typography>
              </Box>
            ) : (
              <>
                <Stack spacing={1.5}>
                  {leaves.map((leave) => (
                  <Card
                    key={leave.id}
                    elevation={0}
                    onClick={() => setSelectedLeave(leave)}
                    sx={{
                      p: 2,
                      display: "flex",
                      gap: 2,
                      borderRadius: "16px",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                      boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                      cursor: "pointer",
                      "&:hover": {
                        borderColor: "rgba(44,165,141,0.4)",
                        boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(10,35,66,0.08)",
                      },
                    }}
                  >
                    <Avatar
                      sx={{
                        width: 44,
                        height: 44,
                        flexShrink: 0,
                        bgcolor: getLeaveTypeStyle(leave.leave_type).bg,
                        color: getLeaveTypeStyle(leave.leave_type).color,
                      }}
                    >
                      <EventBusy />
                    </Avatar>
                    <Box sx={{ flex: 1, minWidth: 0 }}>
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 1,
                          mb: 0.5,
                        }}
                      >
                        <Typography
                          variant="subtitle2"
                          fontWeight="bold"
                          noWrap
                          sx={{ flex: 1, color: labelColor }}
                        >
                          {leave.guard_name}
                        </Typography>
                        {getStatusChip(leave.status)}
                      </Box>
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 0.5,
                          mb: 0.3,
                        }}
                      >
                        <Chip
                          label={leave.type_label}
                          size="small"
                          sx={{
                            fontSize: "0.6rem",
                            height: 18,
                            bgcolor: getLeaveTypeStyle(leave.leave_type).bg,
                            color: getLeaveTypeStyle(leave.leave_type).color,
                            fontWeight: 600,
                          }}
                        />
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          {formatDuration(leave)}
                        </Typography>
                      </Box>
                      <Typography
                        variant="caption"
                        sx={{ fontSize: "0.7rem", color: secondaryColor }}
                      >
                        {leave.leave_unit === "hour"
                          ? `วันที่ ${formatDate(leave.start_date)}`
                          : (
                            <>
                              {formatDate(leave.start_date)}
                              <ArrowForward
                                sx={{
                                  fontSize: 10,
                                  mx: 0.5,
                                  verticalAlign: "middle",
                                }}
                              />
                              {formatDate(leave.end_date)}
                            </>
                          )}
                      </Typography>
                    </Box>
                  </Card>
                ))}
                </Stack>
                {pagination && pagination.total_pages > 1 && (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <Pagination
                      count={pagination.total_pages}
                      page={pagination.current_page}
                      onChange={(_, p) => fetchLeaves(p)}
                      color="primary"
                    />
                  </Box>
                )}
              </>
            )}
          </Box>
        </Box>
      </AppLayout>

      {/* Detail Dialog */}
      <Dialog
        open={selectedLeave !== null}
        onClose={() => !actionLoading && setSelectedLeave(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 2,
            mx: 1,
            maxHeight: "90vh",
            bgcolor: isDark ? "rgba(16,34,30,0.98)" : undefined,
          },
        }}
      >
        {selectedLeave && (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "flex-start",
                justifyContent: "space-between",
                gap: 1,
                pt: 2,
                pb: 1,
              }}
            >
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 1,
                    mb: 1,
                  }}
                >
                  {getStatusChip(selectedLeave.status)}
                  <Chip
                    label={selectedLeave.type_label}
                    size="small"
                    sx={{
                      fontSize: "0.65rem",
                      height: 22,
                      bgcolor: getLeaveTypeStyle(selectedLeave.leave_type).bg,
                      color: getLeaveTypeStyle(selectedLeave.leave_type).color,
                      fontWeight: 700,
                    }}
                  />
                </Box>
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  sx={{ lineHeight: 1.3, color: labelColor }}
                >
                  {selectedLeave.guard_name}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedLeave(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
                disabled={actionLoading}
              >
                <Close />
              </IconButton>
            </DialogTitle>

            <DialogContent sx={{ pt: 1, pb: 2 }}>
              {/* ช่วงเวลาลา */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <CalendarMonth sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ช่วงเวลาลา
                  </Typography>
                </Box>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 1,
                    p: 1.5,
                    bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)",
                    borderRadius: 2,
                    flexWrap: "wrap",
                  }}
                >
                  {selectedLeave.leave_unit === "hour" ? (
                    <>
                      <Box sx={{ textAlign: "center", flex: 1, minWidth: 100 }}>
                        <Typography variant="body2" fontWeight="bold" sx={{ color: labelColor }}>
                          {formatDate(selectedLeave.start_date)}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          วันที่
                        </Typography>
                      </Box>
                      <Divider orientation="vertical" flexItem sx={{ borderColor: "rgba(44,165,141,0.2)" }} />
                      <Box sx={{ textAlign: "center", px: 1 }}>
                        <Typography variant="h6" fontWeight="bold" sx={{ color: primaryColor }}>
                          {selectedLeave.hourly_hours != null ? Number(selectedLeave.hourly_hours).toFixed(1) : "-"}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          ชม.
                        </Typography>
                      </Box>
                    </>
                  ) : (
                    <>
                      <Box sx={{ textAlign: "center", flex: 1 }}>
                        <Typography variant="body2" fontWeight="bold" sx={{ color: labelColor }}>
                          {formatDate(selectedLeave.start_date)}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          วันเริ่มต้น
                        </Typography>
                      </Box>
                      <ArrowForward sx={{ fontSize: 18, color: secondaryColor }} />
                      <Box sx={{ textAlign: "center", flex: 1 }}>
                        <Typography variant="body2" fontWeight="bold" sx={{ color: labelColor }}>
                          {formatDate(selectedLeave.end_date)}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          วันสิ้นสุด
                        </Typography>
                      </Box>
                      <Divider orientation="vertical" flexItem sx={{ borderColor: "rgba(44,165,141,0.2)" }} />
                      <Box sx={{ textAlign: "center", px: 1 }}>
                        <Typography variant="h6" fontWeight="bold" sx={{ color: primaryColor }}>
                          {selectedLeave.duration}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor }}>
                          วัน
                        </Typography>
                      </Box>
                    </>
                  )}
                </Box>
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* เหตุผล */}
              <Box sx={{ mb: 2 }}>
                <Typography
                  variant="subtitle2"
                  fontWeight="bold"
                  sx={{ color: labelColor }}
                  gutterBottom
                >
                  เหตุผลการลา
                </Typography>
                <Typography variant="body2" sx={{ lineHeight: 1.6, color: labelColor }}>
                  {selectedLeave.reason || "-"}
                </Typography>
              </Box>

              {/* ไฟล์แนบ */}
              {selectedLeave.attachment && (
                <>
                  <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />
                  <Box sx={{ mb: 2 }}>
                    <Button
                      size="small"
                      href={selectedLeave.attachment}
                      target="_blank"
                      rel="noopener noreferrer"
                      startIcon={<AttachFile sx={{ fontSize: 14 }} />}
                      sx={{ textTransform: "none", fontSize: "0.8rem", color: primaryColor }}
                    >
                      ดูเอกสารแนบ
                    </Button>
                  </Box>
                </>
              )}

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* วันที่ส่ง */}
              <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                <Person
                  sx={{ fontSize: 12, mr: 0.5, verticalAlign: "middle", color: secondaryColor }}
                />
                ส่งคำขอเมื่อ {formatDate(selectedLeave.created_at)}
              </Typography>

              {/* ปุ่มอนุมัติ / ปฏิเสธ */}
              {selectedLeave.status === "Pending" && (
                <Box sx={{ display: "flex", gap: 1.5, mt: 2.5 }}>
                  <Button
                    variant="contained"
                    fullWidth
                    startIcon={actionLoading ? undefined : <CheckCircle />}
                    onClick={handleApprove}
                    disabled={actionLoading}
                    sx={{
                      borderRadius: 2,
                      py: 1.2,
                      textTransform: "none",
                      bgcolor: "#2e7d32",
                      "&:hover": { bgcolor: "#1b5e20" },
                    }}
                  >
                    {actionLoading ? (
                      <CircularProgress size={22} color="inherit" />
                    ) : (
                      "อนุมัติ"
                    )}
                  </Button>
                  <Button
                    variant="contained"
                    fullWidth
                    startIcon={actionLoading ? undefined : <Cancel />}
                    onClick={handleReject}
                    disabled={actionLoading}
                    sx={{
                      borderRadius: 2,
                      py: 1.2,
                      textTransform: "none",
                      bgcolor: "#c62828",
                      "&:hover": { bgcolor: "#b71c1c" },
                    }}
                  >
                    {actionLoading ? (
                      <CircularProgress size={22} color="inherit" />
                    ) : (
                      "ปฏิเสธ"
                    )}
                  </Button>
                </Box>
              )}

              {/* แสดงสถานะที่ดำเนินการแล้ว */}
              {(selectedLeave.status === "Approved" ||
                selectedLeave.status === "Approve" ||
                selectedLeave.status === "Reject") && (
                <Box
                  sx={{
                    mt: 2.5,
                    p: 1.5,
                    borderRadius: 2,
                    bgcolor:
                      selectedLeave.status === "Approved" || selectedLeave.status === "Approve"
                        ? "#e8f5e9"
                        : "#ffebee",
                    textAlign: "center",
                  }}
                >
                  <Typography
                    variant="subtitle2"
                    fontWeight="bold"
                    sx={{
                      color:
                        selectedLeave.status === "Approved" || selectedLeave.status === "Approve"
                          ? "#2e7d32"
                          : "#c62828",
                    }}
                  >
                    {(selectedLeave.status === "Approved" || selectedLeave.status === "Approve")
                      ? "อนุมัติแล้ว"
                      : "ปฏิเสธแล้ว"}
                  </Typography>
                </Box>
              )}
            </DialogContent>
          </>
        )}
      </Dialog>

      {/* Snackbar */}
      <Snackbar
        open={snackbar.open}
        autoHideDuration={3000}
        onClose={() => setSnackbar((s) => ({ ...s, open: false }))}
        anchorOrigin={{ vertical: "top", horizontal: "center" }}
      >
        <Alert
          onClose={() => setSnackbar((s) => ({ ...s, open: false }))}
          severity={snackbar.severity}
          variant="filled"
          sx={{ width: "100%" }}
        >
          {snackbar.message}
        </Alert>
      </Snackbar>
    </>
  );
};

export default LeaveManagement;
