import {
  Box,
  Typography,
  Card,
  Chip,
  Pagination,
  CircularProgress,
  Dialog,
  DialogContent,
  IconButton,
  Button,
  Stack,
  Fab,
  useTheme,
  Collapse,
  Paper,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  TextField,
} from "@mui/material";
import {
  Close,
  Refresh,
  Gavel,
  FilterList,
  Person,
  AttachFile,
  OpenInNew,
  ChevronRight,
  Schedule,
  Add,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback, useMemo } from "react";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";

interface ComplainantAttachment {
  id: number;
  name: string;
  url: string;
}

interface ComplainantItem {
  id: number;
  title: string;
  reported_by_id?: number;
  against_id?: number;
  reported_by_name: string;
  against_name: string;
  priority: string;
  priority_label: string;
  status: string;
  status_label: string;
  attachments: ComplainantAttachment[];
  created_at: string;
}

type ComplaintUserRole = "reported" | "against";

const COMPLAINT_ROLE_STYLE: Record<
  ComplaintUserRole,
  { label: string; color: string; bg: string; border: string }
> = {
  reported: {
    label: "คุณรายงาน",
    color: "#0284c7",
    bg: "rgba(2,132,199,0.14)",
    border: "rgba(2,132,199,0.4)",
  },
  against: {
    label: "ถูกร้องเรียน",
    color: "#d97706",
    bg: "rgba(217,119,6,0.14)",
    border: "rgba(217,119,6,0.45)",
  },
};

function getComplaintRoleForUser(
  item: { reported_by_id?: number; against_id?: number },
  userId: number
): ComplaintUserRole | null {
  if (!userId) return null;
  if (item.reported_by_id === userId) return "reported";
  if (item.against_id === userId) return "against";
  return null;
}

interface ComplainantDetail extends ComplainantItem {
  description: string;
  reported_by_id: number;
  against_id: number;
  updated_at: string;
  can_edit_status?: boolean;
}

const STATUS_EDIT_OPTIONS = [
  { value: "pending", label: "รอดำเนินการ" },
  { value: "inprogress", label: "กำลังดำเนินการ" },
  { value: "resolved", label: "แก้ไขแล้ว" },
  { value: "closed", label: "ปิด" },
];

const PRIORITY_CONFIG: Record<string, { label: string; color: string; bg: string }> = {
  low: { label: "ต่ำ", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  medium: { label: "ปานกลาง", color: "#e65100", bg: "#fff3e0" },
  high: { label: "สูง", color: "#c62828", bg: "#ffebee" },
};

const STATUS_CONFIG: Record<string, { label: string; color: string; bg: string }> = {
  pending: { label: "รอดำเนินการ", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  inprogress: { label: "กำลังดำเนินการ", color: "#e65100", bg: "#fff3e0" },
  resolved: { label: "แก้ไขแล้ว", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  closed: { label: "ปิด", color: "#616161", bg: "#f5f5f5" },
};

const FILTER_STATUS_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "pending", label: "รอดำเนินการ" },
  { value: "inprogress", label: "กำลังดำเนินการ" },
  { value: "resolved", label: "แก้ไขแล้ว" },
  { value: "closed", label: "ปิด" },
];

const FILTER_PRIORITY_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "low", label: "ต่ำ" },
  { value: "medium", label: "ปานกลาง" },
  { value: "high", label: "สูง" },
];

type ComplainantManagementProps = {
  homePath?: string;
  formPath?: string;
  /** แอปรปภ. — สร้าง/ดูได้โดยไม่ต้องมี permission แก้ไขสถานะ */
  portal?: "guard" | "employee";
};

const ComplainantManagement = ({
  homePath = EMPLOYEE_HOME_PATH,
  formPath = "/complainant-management/form",
  portal = "employee",
}: ComplainantManagementProps) => {
  const isGuardPortal = portal === "guard";
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get, Put } = useContext(HttpContext);
  const { auth, AddAlert } = useContext(MainContext);
  const authUserId = Number(auth?.user?.id ?? 0);

  const userPermissions: string[] = Array.isArray(auth?.user?.permissions)
    ? auth.user.permissions
    : [];
  const canCreate = isGuardPortal
    ? true
    : userPermissions.length === 0 ||
      userPermissions.includes("create complainant") ||
      userPermissions.includes("manage complainant");
  const canManageComplaints =
    userPermissions.includes("edit complainant") ||
    userPermissions.includes("manage complainant");
  const canEditStatus = !isGuardPortal && canManageComplaints;
  const showRoleColorLegend = authUserId > 0;

  const [list, setList] = useState<ComplainantItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [showFilter, setShowFilter] = useState(false);
  const [filterStatus, setFilterStatus] = useState("");
  const [filterPriority, setFilterPriority] = useState("");
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [selectedDetail, setSelectedDetail] = useState<ComplainantDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);
  const [editStatus, setEditStatus] = useState("");
  const [statusUpdating, setStatusUpdating] = useState(false);

  const fetchList = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("per_page", "7");
      params.set("page", String(page));
      if (filterStatus) params.set("status", filterStatus);
      if (filterPriority) params.set("priority", filterPriority);
      if (dateFrom) params.set("date_from", dateFrom);
      if (dateTo) params.set("date_to", dateTo);
      const res = await Get(`complainant/list?${params.toString()}`);
      const data = (res?.data?.data ?? []) as ComplainantItem[];
      setList(data);
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch complainant list error:", err);
      setList([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterStatus, filterPriority, dateFrom, dateTo]);

  const clearFilter = () => {
    setFilterStatus("");
    setFilterPriority("");
    setDateFrom("");
    setDateTo("");
  };

  const hasActiveFilter = filterStatus || filterPriority || dateFrom || dateTo;

  useEffect(() => {
    fetchList(1);
  }, [fetchList]);

  useEffect(() => {
    if (selectedDetail) {
      setEditStatus(selectedDetail.status);
    }
  }, [selectedDetail]);

  const handleOpenDetail = async (id: number) => {
    setDetailLoading(true);
    setSelectedDetail(null);
    try {
      const res = await Get(`complainant/${id}`);
      if (res?.data?.data) {
        setSelectedDetail(res.data.data);
      }
    } catch (err) {
      console.error("Fetch complainant detail error:", err);
    } finally {
      setDetailLoading(false);
    }
  };

  const formatDateTime = (iso?: string | null) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    } catch {
      return iso;
    }
  };

  const getStatusColor = (status: string) =>
    STATUS_CONFIG[status] || { color: "#757575", bg: "#f5f5f5" };

  const getPriorityColor = (priority: string) =>
    PRIORITY_CONFIG[priority] || { color: "#757575", bg: "#f5f5f5" };

  const handleStatusUpdate = async () => {
    if (!selectedDetail || statusUpdating || !editStatus) return;
    if (editStatus === selectedDetail.status) {
      AddAlert("สถานะไม่มีการเปลี่ยนแปลง", "info");
      return;
    }
    try {
      setStatusUpdating(true);
      const res = await Put(`complainant/${selectedDetail.id}/status`, { status: editStatus });
      if (res?.data?.status === "success") {
        const updated = res.data.data;
        const statusLabel =
          STATUS_CONFIG[updated.status]?.label ?? updated.status_label ?? editStatus;
        AddAlert(res?.data?.message || "อัปเดตสถานะเรียบร้อยแล้ว", "success");
        setSelectedDetail((prev) =>
          prev
            ? {
                ...prev,
                status: updated.status,
                status_label: statusLabel,
                updated_at: updated.updated_at ?? prev.updated_at,
              }
            : null
        );
        setList((prev) =>
          prev.map((item) =>
            item.id === selectedDetail.id
              ? { ...item, status: updated.status, status_label: statusLabel }
              : item
          )
        );
        fetchList(pagination?.current_page ?? 1);
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถอัปเดตสถานะได้", "error");
      }
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
        "เกิดข้อผิดพลาดในการอัปเดตสถานะ";
      AddAlert(msg, "error");
    } finally {
      setStatusUpdating(false);
    }
  };

  const showStatusEditor =
    selectedDetail &&
    (canEditStatus || selectedDetail.can_edit_status === true);

  const selectedDetailUserRole = useMemo(() => {
    if (!selectedDetail) return null;
    return getComplaintRoleForUser(selectedDetail, authUserId);
  }, [selectedDetail, authUserId]);

  const selectedDetailRoleStyle = selectedDetailUserRole
    ? COMPLAINT_ROLE_STYLE[selectedDetailUserRole]
    : null;

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="ผู้ร้องเรียน"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate(homePath)}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{ pt: 0, pb: 10, px: 0 }}
      >
        <Box sx={{ maxWidth: 560, mx: "auto" }}>
          {/* Header strip */}
          <Box
            sx={{
              px: 2,
              pt: 2,
              pb: 2,
              background: isDark
                ? "linear-gradient(180deg, rgba(44,165,141,0.15) 0%, transparent 100%)"
                : "linear-gradient(180deg, rgba(44,165,141,0.08) 0%, transparent 100%)",
              borderRadius: "0 0 20px 20px",
              mb: 2,
            }}
          >
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                <Box
                  sx={{
                    width: 40,
                    height: 40,
                    borderRadius: 2,
                    bgcolor: "#2ca58d",
                    color: "#fff",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                  }}
                >
                  <Gavel sx={{ fontSize: 22 }} />
                </Box>
                <Box>
                  <Typography variant="subtitle1" fontWeight="bold" sx={{ color: labelColor }}>
                    {isGuardPortal ? "เรื่องร้องเรียนของฉัน" : "รายการผู้ร้องเรียน"}
                  </Typography>
                  <Typography variant="caption" sx={{ color: secondaryColor }}>
                    {!isGuardPortal && canManageComplaints
                      ? `${pagination?.total ?? list.length} รายการ`
                      : `ที่คุณรายงานหรือถูกร้องเรียนต่อ · ${pagination?.total ?? list.length} รายการ`}
                  </Typography>
                </Box>
              </Box>
              <Box sx={{ display: "flex", gap: 0.5 }}>
                <IconButton
                  onClick={() => setShowFilter(!showFilter)}
                  size="medium"
                  aria-label="ตัวกรอง"
                  sx={{
                    color: "#2ca58d",
                    bgcolor: showFilter ? "rgba(44,165,141,0.2)" : isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.2)" },
                  }}
                >
                  <FilterList />
                </IconButton>
                <IconButton
                  onClick={() => fetchList(1)}
                  size="medium"
                  aria-label="รีเฟรช"
                  sx={{
                    color: "#2ca58d",
                    bgcolor: isDark ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.2)" },
                  }}
                >
                  <Refresh />
                </IconButton>
              </Box>
            </Box>

            <Collapse in={showFilter}>
              <Paper
                elevation={0}
                sx={{
                  p: 2,
                  mb: 1.5,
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
                  <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                    <FormControl size="small" sx={{ minWidth: 140, "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                      <InputLabel>สถานะ</InputLabel>
                      <Select
                        value={filterStatus}
                        label="สถานะ"
                        onChange={(e) => setFilterStatus(e.target.value)}
                        sx={{ borderRadius: 2 }}
                      >
                        {FILTER_STATUS_OPTIONS.map((opt) => (
                          <MenuItem key={opt.value} value={opt.value}>
                            {opt.label}
                          </MenuItem>
                        ))}
                      </Select>
                    </FormControl>
                    <FormControl size="small" sx={{ minWidth: 140, "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                      <InputLabel>ความสำคัญ</InputLabel>
                      <Select
                        value={filterPriority}
                        label="ความสำคัญ"
                        onChange={(e) => setFilterPriority(e.target.value)}
                        sx={{ borderRadius: 2 }}
                      >
                        {FILTER_PRIORITY_OPTIONS.map((opt) => (
                          <MenuItem key={opt.value} value={opt.value}>
                            {opt.label}
                          </MenuItem>
                        ))}
                      </Select>
                    </FormControl>
                  </Box>
                  <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                    <TextField
                      type="date"
                      size="small"
                      label="ตั้งแต่"
                      value={dateFrom}
                      onChange={(e) => setDateFrom(e.target.value)}
                      InputLabelProps={{ shrink: true }}
                      sx={{
                        flex: 1,
                        minWidth: 140,
                        "& .MuiOutlinedInput-root": { borderRadius: 2 },
                        "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                        "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                        "& input[type=date]::-webkit-datetime-edit": { color: "inherit" },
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
                        flex: 1,
                        minWidth: 140,
                        "& .MuiOutlinedInput-root": { borderRadius: 2 },
                        "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                        "& input[type=date]::-webkit-calendar-picker-indicator": { filter: isDark ? "invert(0)" : "invert(1)", opacity: 0.8 },
                        "& input[type=date]::-webkit-datetime-edit": { color: "inherit" },
                      }}
                    />
                  </Box>
                </Box>
              </Paper>
            </Collapse>
          </Box>

          {showRoleColorLegend && (
            <Box sx={{ px: 2, mb: 1.5, display: "flex", gap: 1, flexWrap: "wrap" }}>
              {(Object.keys(COMPLAINT_ROLE_STYLE) as ComplaintUserRole[]).map((role) => {
                const style = COMPLAINT_ROLE_STYLE[role];
                return (
                  <Chip
                    key={role}
                    label={style.label}
                    size="small"
                    sx={{
                      height: 26,
                      fontWeight: 600,
                      bgcolor: style.bg,
                      color: style.color,
                      border: "1px solid",
                      borderColor: style.border,
                    }}
                  />
                );
              })}
            </Box>
          )}

          <Box sx={{ px: 2 }}>
            {loading ? (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", py: 10, gap: 2 }}>
                <CircularProgress size={44} thickness={4} sx={{ color: "#2ca58d" }} />
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  กำลังโหลดข้อมูล...
                </Typography>
              </Box>
            ) : list.length === 0 ? (
              <Card
                elevation={0}
                sx={{
                  py: 6,
                  px: 3,
                  textAlign: "center",
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                }}
              >
                <Gavel sx={{ fontSize: 48, color: "#2ca58d", mb: 1, opacity: 0.5 }} />
                <Typography variant="body1" fontWeight="bold" sx={{ color: labelColor }} gutterBottom>
                  ไม่มีรายการผู้ร้องเรียน
                </Typography>
                <Typography variant="caption" sx={{ color: secondaryColor }}>
                  ลองเปลี่ยนตัวกรองหรือรอรายการใหม่
                </Typography>
              </Card>
            ) : (
              <>
              <Stack spacing={1.5}>
                {list.map((item) => {
                  const statusStyle = getStatusColor(item.status);
                  const userRole = getComplaintRoleForUser(item, authUserId);
                  const roleStyle = userRole ? COMPLAINT_ROLE_STYLE[userRole] : null;
                  return (
                    <Card
                      key={item.id}
                      elevation={0}
                      onClick={() => handleOpenDetail(item.id)}
                      sx={{
                        overflow: "hidden",
                        borderRadius: "16px",
                        border: "1px solid",
                        borderColor: roleStyle?.border ?? "rgba(44,165,141,0.2)",
                        bgcolor: roleStyle
                          ? isDark
                            ? roleStyle.bg
                            : roleStyle.bg
                          : isDark
                            ? "rgba(10,35,66,0.4)"
                            : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        cursor: "pointer",
                        transition: "all 0.2s ease",
                        "&:active": { transform: "scale(0.99)" },
                        "&:hover": {
                          borderColor: roleStyle?.border ?? "rgba(44,165,141,0.4)",
                          boxShadow: isDark
                            ? "0 4px 16px rgba(0,0,0,0.2)"
                            : "0 6px 24px rgba(44,165,141,0.12)",
                        },
                      }}
                    >
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "stretch",
                          minHeight: 72,
                        }}
                      >
                        <Box
                          sx={{
                            width: 4,
                            flexShrink: 0,
                            bgcolor: roleStyle?.color ?? statusStyle.color,
                            borderRadius: "4px 0 0 4px",
                          }}
                        />
                        <Box sx={{ flex: 1, minWidth: 0, p: 2, display: "flex", flexDirection: "column", justifyContent: "center" }}>
                          <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                            <Typography
                              variant="subtitle2"
                              fontWeight="bold"
                              sx={{
                                flex: 1,
                                minWidth: 0,
                                display: "-webkit-box",
                                WebkitLineClamp: 2,
                                WebkitBoxOrient: "vertical",
                                overflow: "hidden",
                                lineHeight: 1.3,
                                color: labelColor,
                              }}
                            >
                              {item.title}
                            </Typography>
                            <ChevronRight sx={{ color: secondaryColor, flexShrink: 0, mt: 0.25 }} />
                          </Box>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.75, flexWrap: "wrap" }}>
                            {roleStyle && (
                              <Chip
                                label={roleStyle.label}
                                size="small"
                                sx={{
                                  height: 20,
                                  fontSize: "0.7rem",
                                  fontWeight: 700,
                                  bgcolor: roleStyle.bg,
                                  color: roleStyle.color,
                                  border: "1px solid",
                                  borderColor: roleStyle.border,
                                }}
                              />
                            )}
                            <Chip
                              label={STATUS_CONFIG[item.status]?.label ?? item.status}
                              size="small"
                              sx={{
                                height: 20,
                                fontSize: "0.7rem",
                                fontWeight: 600,
                                bgcolor: statusStyle.bg,
                                color: statusStyle.color,
                              }}
                            />
                            <Chip
                              label={PRIORITY_CONFIG[item.priority]?.label ?? item.priority}
                              size="small"
                              sx={{
                                height: 20,
                                fontSize: "0.7rem",
                                fontWeight: 600,
                                bgcolor: getPriorityColor(item.priority).bg,
                                color: getPriorityColor(item.priority).color,
                              }}
                            />
                            {item.attachments && item.attachments.length > 0 && (
                              <Box
                                sx={{
                                  display: "inline-flex",
                                  alignItems: "center",
                                  gap: 0.25,
                                  color: "#2ca58d",
                                  fontSize: "0.7rem",
                                }}
                              >
                                <AttachFile sx={{ fontSize: 14 }} />
                                <Typography component="span" variant="caption" fontWeight={600}>
                                  {item.attachments.length}
                                </Typography>
                              </Box>
                            )}
                          </Box>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.75 }}>
                            <Schedule sx={{ fontSize: 14, color: secondaryColor }} />
                            <Typography variant="caption" sx={{ color: secondaryColor }}>
                              {item.reported_by_name} → {item.against_name} · {formatDateTime(item.created_at)}
                            </Typography>
                          </Box>
                        </Box>
                      </Box>
                    </Card>
                  );
                })}
              </Stack>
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
        </Box>
      </AppLayout>

      <Dialog
        open={selectedDetail !== null || detailLoading}
        onClose={() => setSelectedDetail(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            mx: 1,
            maxHeight: "92vh",
            overflow: "hidden",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid",
            borderColor: selectedDetailRoleStyle?.border ?? "rgba(44,165,141,0.2)",
          },
        }}
      >
        {detailLoading ? (
          <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", py: 10 }}>
            <CircularProgress size={40} thickness={4} sx={{ color: "#2ca58d" }} />
          </Box>
        ) : selectedDetail ? (
          <>
            <Box
              sx={{
                background: selectedDetailRoleStyle
                  ? `linear-gradient(135deg, ${selectedDetailRoleStyle.bg} 0%, transparent 100%)`
                  : "linear-gradient(135deg, rgba(44,165,141,0.12) 0%, rgba(44,165,141,0.04) 100%)",
                px: 2,
                pt: 2,
                pb: 1,
                borderBottom: selectedDetailRoleStyle ? "1px solid" : "none",
                borderColor: selectedDetailRoleStyle?.border,
              }}
            >
              <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Box sx={{ display: "flex", gap: 0.75, mb: 1, flexWrap: "wrap" }}>
                    {selectedDetailRoleStyle && (
                      <Chip
                        label={selectedDetailRoleStyle.label}
                        size="small"
                        sx={{
                          height: 24,
                          fontWeight: 700,
                          bgcolor: selectedDetailRoleStyle.bg,
                          color: selectedDetailRoleStyle.color,
                          border: "1px solid",
                          borderColor: selectedDetailRoleStyle.border,
                        }}
                      />
                    )}
                    <Chip
                      label={STATUS_CONFIG[selectedDetail.status]?.label ?? selectedDetail.status}
                      size="small"
                      sx={{
                        height: 24,
                        fontWeight: 600,
                        bgcolor: getStatusColor(selectedDetail.status).bg,
                        color: getStatusColor(selectedDetail.status).color,
                      }}
                    />
                    <Chip
                      label={PRIORITY_CONFIG[selectedDetail.priority]?.label ?? selectedDetail.priority}
                      size="small"
                      sx={{
                        height: 24,
                        fontWeight: 600,
                        bgcolor: getPriorityColor(selectedDetail.priority).bg,
                        color: getPriorityColor(selectedDetail.priority).color,
                      }}
                    />
                  </Box>
                  <Typography variant="h6" fontWeight="bold" sx={{ lineHeight: 1.35, color: labelColor }}>
                    {selectedDetail.title}
                  </Typography>
                </Box>
                <IconButton
                  aria-label="ปิด"
                  onClick={() => setSelectedDetail(null)}
                  size="small"
                  sx={{
                    color: "#2ca58d",
                    bgcolor: "rgba(44,165,141,0.1)",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.2)" },
                  }}
                >
                  <Close />
                </IconButton>
              </Box>
            </Box>

            <DialogContent sx={{ pt: 2, pb: 3, px: 2 }}>
              <Stack spacing={2}>
                {showStatusEditor && (
                  <Card
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: "12px",
                      bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.25)",
                    }}
                  >
                    <Typography variant="subtitle2" fontWeight="bold" sx={{ color: "#2ca58d", mb: 1.5 }}>
                      จัดการสถานะ
                    </Typography>
                    <FormControl
                      fullWidth
                      size="small"
                      sx={{
                        mb: 1.5,
                        "& .MuiOutlinedInput-root.Mui-focused .MuiOutlinedInput-notchedOutline": {
                          borderColor: "#2ca58d",
                        },
                        "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
                      }}
                    >
                      <InputLabel>สถานะ</InputLabel>
                      <Select
                        value={editStatus}
                        label="สถานะ"
                        onChange={(e) => setEditStatus(e.target.value)}
                        sx={{ borderRadius: 2 }}
                      >
                        {STATUS_EDIT_OPTIONS.map((opt) => (
                          <MenuItem key={opt.value} value={opt.value}>
                            {opt.label}
                          </MenuItem>
                        ))}
                      </Select>
                    </FormControl>
                    <Button
                      fullWidth
                      variant="contained"
                      disabled={statusUpdating || editStatus === selectedDetail.status}
                      onClick={handleStatusUpdate}
                      sx={{
                        borderRadius: 2,
                        bgcolor: "#2ca58d",
                        textTransform: "none",
                        fontWeight: 600,
                        "&:hover": { bgcolor: "#248f7a" },
                      }}
                    >
                      {statusUpdating ? (
                        <CircularProgress size={22} color="inherit" />
                      ) : (
                        "บันทึกสถานะ"
                      )}
                    </Button>
                  </Card>
                )}

                {/* ข้อมูลผู้เกี่ยวข้อง */}
                <Card
                  elevation={0}
                  sx={{
                    p: 2,
                    borderRadius: "12px",
                    bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
                    <Person sx={{ fontSize: 18, color: "#2ca58d" }} />
                    <Typography variant="subtitle2" fontWeight="bold" sx={{ color: "#2ca58d" }}>
                      ข้อมูลผู้เกี่ยวข้อง
                    </Typography>
                  </Box>
                  <Box sx={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 1 }}>
                    <Box
                      sx={{
                        p: 1,
                        borderRadius: 1.5,
                        ...(selectedDetailUserRole === "reported" &&
                        selectedDetailRoleStyle
                          ? {
                              bgcolor: selectedDetailRoleStyle.bg,
                              border: "1px solid",
                              borderColor: selectedDetailRoleStyle.border,
                            }
                          : {}),
                      }}
                    >
                      <Typography
                        variant="caption"
                        sx={{
                          color:
                            selectedDetailUserRole === "reported" && selectedDetailRoleStyle
                              ? selectedDetailRoleStyle.color
                              : secondaryColor,
                        }}
                      >
                        ร้องโดย
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor }}>
                        {selectedDetail.reported_by_name || "-"}
                      </Typography>
                    </Box>
                    <Box
                      sx={{
                        p: 1,
                        borderRadius: 1.5,
                        ...(selectedDetailUserRole === "against" &&
                        selectedDetailRoleStyle
                          ? {
                              bgcolor: selectedDetailRoleStyle.bg,
                              border: "1px solid",
                              borderColor: selectedDetailRoleStyle.border,
                            }
                          : {}),
                      }}
                    >
                      <Typography
                        variant="caption"
                        sx={{
                          color:
                            selectedDetailUserRole === "against" && selectedDetailRoleStyle
                              ? selectedDetailRoleStyle.color
                              : secondaryColor,
                        }}
                      >
                        ร้องต่อ
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor }}>
                        {selectedDetail.against_name || "-"}
                      </Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>สร้างเมื่อ</Typography>
                      <Typography variant="body2" sx={{ color: labelColor }}>{formatDateTime(selectedDetail.created_at)}</Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>อัปเดตเมื่อ</Typography>
                      <Typography variant="body2" sx={{ color: labelColor }}>{formatDateTime(selectedDetail.updated_at)}</Typography>
                    </Box>
                  </Box>
                </Card>

                {/* รายละเอียด */}
                <Card
                  elevation={0}
                  sx={{
                    p: 2,
                    borderRadius: "12px",
                    bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: labelColor }} gutterBottom>
                    รายละเอียด
                  </Typography>
                  <Typography variant="body2" sx={{ whiteSpace: "pre-wrap", lineHeight: 1.7, color: secondaryColor }}>
                    {selectedDetail.description || "-"}
                  </Typography>
                </Card>

                {/* ไฟล์แนบ */}
                {selectedDetail.attachments && selectedDetail.attachments.length > 0 && (
                  <Card
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: "12px",
                      bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
                      <AttachFile sx={{ fontSize: 18, color: "#2ca58d" }} />
                      <Typography variant="subtitle2" fontWeight="bold" sx={{ color: "#2ca58d" }}>
                        ไฟล์แนบ ({selectedDetail.attachments.length})
                      </Typography>
                    </Box>
                    <Stack spacing={0.75}>
                      {selectedDetail.attachments.map((att) => (
                        <Button
                          key={att.id}
                          fullWidth
                          size="small"
                          href={att.url}
                          target="_blank"
                          rel="noopener noreferrer"
                          startIcon={<AttachFile sx={{ fontSize: 18 }} />}
                          endIcon={<OpenInNew sx={{ fontSize: 16 }} />}
                          sx={{
                            justifyContent: "space-between",
                            textTransform: "none",
                            py: 1.25,
                            px: 1.5,
                            borderRadius: 1.5,
                            bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)",
                            color: labelColor,
                            fontWeight: 500,
                            "&:hover": { bgcolor: "rgba(44,165,141,0.15)" },
                          }}
                        >
                          <Typography
                            variant="body2"
                            noWrap
                            sx={{
                              flex: 1,
                              textAlign: "left",
                              overflow: "hidden",
                              textOverflow: "ellipsis",
                              mr: 1,
                            }}
                          >
                            {att.name}
                          </Typography>
                        </Button>
                      ))}
                    </Stack>
                  </Card>
                )}
              </Stack>
            </DialogContent>
          </>
        ) : null}
      </Dialog>

      {canCreate && (
        <Fab
          onClick={() => navigate(formPath)}
          aria-label="สร้างเรื่องร้องเรียน"
          sx={{
            position: "fixed",
            bottom: 88,
            right: 20,
            bgcolor: "#2ca58d",
            color: "#fff",
            zIndex: 1200,
            "&:hover": { bgcolor: "#248f7a" },
          }}
        >
          <Add />
        </Fab>
      )}
    </>
  );
};

export default ComplainantManagement;
