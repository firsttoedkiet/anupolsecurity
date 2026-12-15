import {
  Box,
  Typography,
  Card,
  Avatar,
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
} from "@mui/material";
import {
  Close,
  Phone,
  Email,
  Badge,
  CalendarMonth,
  Work,
  CheckCircle,
  Cancel,
  FilterList,
  Refresh,
  Person,
  Home,
  AttachFile,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext } from "@/context/Context";

interface ApplicationItem {
  id: number;
  application_number: string;
  applicant_name: string;
  email: string;
  phone_number: string;
  position: number;
  position_name: string;
  application_date: string;
  status: string;
  photo_url: string | null;
  parent_id: number;
  created_at: string;
}

interface ApplicationDetail {
  id: number;
  application_number: string;
  applicant_name: string;
  first_name: string;
  last_name: string;
  nickname: string | null;
  age: number | null;
  email: string;
  phone_number: string;
  position: number;
  position_name: string;
  expected_salary: string | null;
  available_start_date: string | null;
  application_date: string;
  date_of_birth: string | null;
  gender: string | null;
  nationality: string | null;
  religion: string | null;
  id_card_number: string | null;
  registered_house_number: string | null;
  registered_moo: string | null;
  registered_road: string | null;
  registered_subdistrict: string | null;
  registered_district: string | null;
  registered_province: string | null;
  registered_zip_code: string | null;
  registered_country: string | null;
  status: string;
  photo_url: string | null;
  other_documents: { name: string; path: string; url: string | null }[] | null;
  created_at: string;
}

const STATUS_CONFIG: Record<
  string,
  { label: string; color: string; bg: string }
> = {
  pending: { label: "รอดำเนินการ", color: "#e65100", bg: "#fff3e0" },
  accepted: { label: "อนุมัติแล้ว", color: "#2e7d32", bg: "#e8f5e9" },
  rejected: { label: "ปฏิเสธแล้ว", color: "#c62828", bg: "#ffebee" },
};

const FILTER_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "pending", label: "รอดำเนินการ" },
  { value: "accepted", label: "อนุมัติแล้ว" },
  { value: "rejected", label: "ปฏิเสธแล้ว" },
];

const JobApplication = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get, Put } = useContext(HttpContext);

  const [applications, setApplications] = useState<ApplicationItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState("");
  const [showFilter, setShowFilter] = useState(false);

  const [selectedApp, setSelectedApp] = useState<ApplicationDetail | null>(
    null
  );
  const [detailLoading, setDetailLoading] = useState(false);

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

  const fetchApplications = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "5");
      if (filterStatus) params.set("status", filterStatus);
      const res = await Get(`super-admin/job-applications?${params.toString()}`);
      if (res?.data?.data) {
        setApplications(res.data.data);
      }
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch applications error:", err);
      setApplications([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterStatus]);

  useEffect(() => {
    fetchApplications();
  }, [fetchApplications]);

  const handleOpenDetail = async (id: number) => {
    setDetailLoading(true);
    setSelectedApp(null);
    try {
      const res = await Get(`super-admin/job-applications/${id}`);
      if (res?.data?.data) {
        setSelectedApp(res.data.data);
      }
    } catch (err) {
      console.error("Fetch detail error:", err);
      setSnackbar({
        open: true,
        message: "ไม่สามารถโหลดรายละเอียดได้",
        severity: "error",
      });
    } finally {
      setDetailLoading(false);
    }
  };

  const handleApprove = async () => {
    if (!selectedApp) return;
    setActionLoading(true);
    try {
      const res = await Put(
        `super-admin/job-applications/${selectedApp.id}/approve`,
        {}
      );
      if (res?.data?.status === "success") {
        setSnackbar({
          open: true,
          message: "อนุมัติใบสมัครเรียบร้อย",
          severity: "success",
        });
        setSelectedApp(null);
        fetchApplications(pagination?.current_page ?? 1);
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || "เกิดข้อผิดพลาด";
      setSnackbar({ open: true, message: msg, severity: "error" });
    } finally {
      setActionLoading(false);
    }
  };

  const handleReject = async () => {
    if (!selectedApp) return;
    setActionLoading(true);
    try {
      const res = await Put(
        `super-admin/job-applications/${selectedApp.id}/reject`,
        {}
      );
      if (res?.data?.status === "success") {
        setSnackbar({
          open: true,
          message: "ปฏิเสธใบสมัครเรียบร้อย",
          severity: "success",
        });
        setSelectedApp(null);
        fetchApplications(pagination?.current_page ?? 1);
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || "เกิดข้อผิดพลาด";
      setSnackbar({ open: true, message: msg, severity: "error" });
    } finally {
      setActionLoading(false);
    }
  };

  const formatPhone = (phone: string) => {
    if (!phone) return "-";
    const digits = phone.replace(/\D/g, "");
    if (digits.length === 10)
      return `${digits.slice(0, 3)}-${digits.slice(3, 6)}-${digits.slice(6)}`;
    if (digits.length === 9)
      return `${digits.slice(0, 2)}-${digits.slice(2, 5)}-${digits.slice(5)}`;
    return phone;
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

  const formatCurrency = (val?: string | null) => {
    if (!val) return "-";
    const num = parseFloat(val);
    if (isNaN(num)) return val;
    return new Intl.NumberFormat("th-TH", {
      style: "currency",
      currency: "THB",
      minimumFractionDigits: 0,
      maximumFractionDigits: 0,
    }).format(num);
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

  const renderDetailRow = (label: string, value: React.ReactNode) => {
    if (!value || value === "-") return null;
    return (
      <Box sx={{ display: "flex", gap: 1, py: 0.5 }}>
        <Typography
          variant="caption"
          sx={{ minWidth: 100, flexShrink: 0, color: secondaryColor }}
        >
          {label}
        </Typography>
        <Typography variant="body2" fontWeight={500} sx={{ flex: 1, color: labelColor }}>
          {value}
        </Typography>
      </Box>
    );
  };

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="การสมัครงาน"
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
                รายการใบสมัคร (ทั้งระบบ)
              </Typography>
              <Box sx={{ display: "flex", gap: 1 }}>
                <IconButton
                  size="small"
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{ color: primaryColor }}
                >
                  <FilterList />
                </IconButton>
                <IconButton size="small" onClick={() => fetchApplications(pagination?.current_page ?? 1)} sx={{ color: primaryColor }}>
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
            ) : applications.length === 0 ? (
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
                  ไม่มีใบสมัคร
                </Typography>
              </Box>
            ) : (
              <>
              <Stack spacing={1.5}>
                {applications.map((app) => (
                  <Card
                    key={app.id}
                    elevation={0}
                    onClick={() => handleOpenDetail(app.id)}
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
                      src={app.photo_url || undefined}
                      sx={{
                        width: 48,
                        height: 48,
                        flexShrink: 0,
                        bgcolor: "rgba(44,165,141,0.15)",
                        color: primaryColor,
                      }}
                    >
                      <Person />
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
                          {app.applicant_name}
                        </Typography>
                        {getStatusChip(app.status)}
                      </Box>
                      <Typography variant="caption" sx={{ color: secondaryColor, display: "block" }}>
                        {app.application_number} &middot; {app.position_name}
                      </Typography>
                      <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                        {formatPhone(app.phone_number)} &middot;{" "}
                        {formatDate(app.application_date)}
                      </Typography>
                    </Box>
                  </Card>
                ))}
              </Stack>
              {pagination && pagination.total_pages > 1 && (
                <Box sx={{ display: "flex", justifyContent: "center", mt: 2 }}>
                  <Pagination
                    count={pagination.total_pages}
                    page={pagination.current_page}
                    onChange={(_e, p) => fetchApplications(p)}
                    color="primary"
                    size="small"
                    siblingCount={0}
                    boundaryCount={1}
                    sx={{
                      "& .MuiPaginationItem-root": {
                        color: labelColor,
                      },
                      "& .Mui-selected": {
                        bgcolor: `${primaryColor} !important`,
                        color: "#fff !important",
                      },
                    }}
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
        open={selectedApp !== null || detailLoading}
        onClose={() => !actionLoading && setSelectedApp(null)}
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
        {detailLoading ? (
          <Box
            sx={{
              display: "flex",
              justifyContent: "center",
              alignItems: "center",
              py: 8,
            }}
          >
            <CircularProgress size={36} sx={{ color: primaryColor }} />
          </Box>
        ) : selectedApp ? (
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
                  {getStatusChip(selectedApp.status)}
                  <Typography variant="caption" sx={{ color: secondaryColor }}>
                    {selectedApp.application_number}
                  </Typography>
                </Box>
                <Box
                  sx={{ display: "flex", alignItems: "center", gap: 1.5 }}
                >
                  <Avatar
                    src={selectedApp.photo_url || undefined}
                    sx={{
                      width: 48,
                      height: 48,
                      bgcolor: "rgba(44,165,141,0.15)",
                      color: primaryColor,
                    }}
                  >
                    <Person />
                  </Avatar>
                  <Box>
                    <Typography
                      variant="h6"
                      fontWeight="bold"
                      sx={{ lineHeight: 1.2, color: labelColor }}
                    >
                      {selectedApp.applicant_name}
                    </Typography>
                    {selectedApp.nickname && (
                      <Typography variant="caption" sx={{ color: secondaryColor }}>
                        ({selectedApp.nickname})
                      </Typography>
                    )}
                  </Box>
                </Box>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedApp(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
                disabled={actionLoading}
              >
                <Close />
              </IconButton>
            </DialogTitle>

            <DialogContent sx={{ pt: 1, pb: 2 }}>
              {/* ข้อมูลตำแหน่ง */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <Work sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ข้อมูลตำแหน่ง
                  </Typography>
                </Box>
                {renderDetailRow("ตำแหน่ง", selectedApp.position_name)}
                {renderDetailRow(
                  "วันที่สมัคร",
                  formatDate(selectedApp.application_date)
                )}
                {renderDetailRow(
                  "เงินเดือนที่คาดหวัง",
                  formatCurrency(selectedApp.expected_salary)
                )}
                {renderDetailRow(
                  "เริ่มงานได้",
                  formatDate(selectedApp.available_start_date)
                )}
              </Box>

              <Divider sx={{ my: 1.5 }} />

              {/* ข้อมูลส่วนตัว */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <Badge sx={{ fontSize: 16, color: "primary.main" }} />
                  <Typography
                    variant="subtitle2"
                    fontWeight="bold"
                    color="primary.main"
                  >
                    ข้อมูลส่วนตัว
                  </Typography>
                </Box>
                {renderDetailRow(
                  "ชื่อ-สกุล",
                  `${selectedApp.first_name} ${selectedApp.last_name}`
                )}
                {renderDetailRow(
                  "เพศ",
                  selectedApp.gender === "male"
                    ? "ชาย"
                    : selectedApp.gender === "female"
                      ? "หญิง"
                      : selectedApp.gender
                )}
                {renderDetailRow(
                  "อายุ",
                  selectedApp.age ? `${selectedApp.age} ปี` : null
                )}
                {renderDetailRow(
                  "วันเกิด",
                  formatDate(selectedApp.date_of_birth)
                )}
                {renderDetailRow("สัญชาติ", selectedApp.nationality)}
                {renderDetailRow("ศาสนา", selectedApp.religion)}
                {renderDetailRow("เลขบัตร ปชช.", selectedApp.id_card_number)}
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* ข้อมูลการติดต่อ */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <Phone sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ข้อมูลการติดต่อ
                  </Typography>
                </Box>
                <Box sx={{ display: "flex", gap: 1, py: 0.5 }}>
                  <Email sx={{ fontSize: 16, color: secondaryColor, mt: 0.3 }} />
                  <Typography variant="body2" sx={{ color: labelColor }}>
                    {selectedApp.email}
                  </Typography>
                </Box>
                <Box sx={{ display: "flex", gap: 1, py: 0.5 }}>
                  <Phone sx={{ fontSize: 16, color: secondaryColor, mt: 0.3 }} />
                  <Typography variant="body2" sx={{ color: labelColor }}>
                    {formatPhone(selectedApp.phone_number)}
                  </Typography>
                </Box>
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* ที่อยู่ */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <Home sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ที่อยู่ตามทะเบียนบ้าน
                  </Typography>
                </Box>
                <Typography variant="body2" sx={{ lineHeight: 1.6, color: labelColor }}>
                  {[
                    selectedApp.registered_house_number,
                    selectedApp.registered_moo
                      ? `หมู่ ${selectedApp.registered_moo}`
                      : null,
                    selectedApp.registered_road,
                    selectedApp.registered_subdistrict,
                    selectedApp.registered_district,
                    selectedApp.registered_province,
                    selectedApp.registered_zip_code,
                    selectedApp.registered_country,
                  ]
                    .filter(Boolean)
                    .join(" ") || "-"}
                </Typography>
              </Box>

              {/* เอกสารแนบ */}
              {selectedApp.other_documents &&
                selectedApp.other_documents.length > 0 && (
                    <>
                    <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />
                    <Box sx={{ mb: 2 }}>
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 0.5,
                          mb: 1,
                        }}
                      >
                        <AttachFile sx={{ fontSize: 16, color: primaryColor }} />
                        <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                          เอกสารแนบ
                        </Typography>
                      </Box>
                      <Stack spacing={0.5}>
                        {selectedApp.other_documents.map((doc, i) => (
                          <Button
                            key={i}
                            size="small"
                            href={doc.url || "#"}
                            target="_blank"
                            rel="noopener noreferrer"
                            startIcon={<AttachFile sx={{ fontSize: 14 }} />}
                            sx={{
                              justifyContent: "flex-start",
                              textTransform: "none",
                              fontSize: "0.8rem",
                              py: 0.5,
                              color: primaryColor,
                            }}
                          >
                            {doc.name || `เอกสาร ${i + 1}`}
                          </Button>
                        ))}
                      </Stack>
                    </Box>
                  </>
                )}

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* วันที่สมัคร */}
              <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                <CalendarMonth
                  sx={{ fontSize: 12, mr: 0.5, verticalAlign: "middle", color: secondaryColor }}
                />
                สมัครเมื่อ {formatDate(selectedApp.created_at)}
              </Typography>

              {/* ปุ่มอนุมัติ / ปฏิเสธ */}
              {selectedApp.status === "pending" && (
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
              {(selectedApp.status === "accepted" ||
                selectedApp.status === "rejected") && (
                <Box
                  sx={{
                    mt: 2.5,
                    p: 1.5,
                    borderRadius: 2,
                    bgcolor:
                      selectedApp.status === "accepted"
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
                        selectedApp.status === "accepted"
                          ? "#2e7d32"
                          : "#c62828",
                    }}
                  >
                    {selectedApp.status === "accepted"
                      ? "อนุมัติแล้ว"
                      : "ปฏิเสธแล้ว"}
                  </Typography>
                </Box>
              )}
            </DialogContent>
          </>
        ) : null}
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

export default JobApplication;
