import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  TextField,
  InputAdornment,
  CircularProgress,
  Chip,
  useTheme,
  Fade,
  Stack,
  Pagination,
  Dialog,
  DialogContent,
  IconButton,
  Button,
} from "@mui/material";
import {
  Search,
  AccountBalanceWalletOutlined,
  PaymentsOutlined,
  ChevronRight,
  Schedule,
  Block,
  Close,
  CheckCircle,
  Cancel,
  AddCircleOutline,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { getWithdrawalTypeListAccent } from "@/utils/withdrawMoneyUi";

interface WithdrawItem {
  source?: "withdraw" | "reserve";
  id: number;
  guard_id: number;
  guard_name: string;
  withdrawal_type: string;
  withdrawal_type_label: string;
  amount: number;
  withdraw_date: string;
  withdraw_date_display: string;
  status: string;
  status_label: string;
  notes?: string | null;
  created_at: string;
  request_attachment_url?: string | null;
  request_attachment_name?: string | null;
  item_count?: number;
}

const WithdrawMoneyManagement = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Put } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [searchQuery, setSearchQuery] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [withdrawalTypeFilter, setWithdrawalTypeFilter] = useState("");
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<WithdrawItem[]>([]);
  const [pagination, setPagination] = useState({
    current_page: 1,
    total_pages: 1,
    total: 0,
    per_page: 15,
  });
  const [detailModalOpen, setDetailModalOpen] = useState(false);
  const [selectedItem, setSelectedItem] = useState<WithdrawItem | null>(null);
  const [statusUpdating, setStatusUpdating] = useState(false);

  const fetchList = async (page = 1, status = "", withdrawalType = "") => {
    try {
      setLoading(page === 1);
      let queryString = `page=${page}&per_page=15`;
      if (status) queryString += `&status=${encodeURIComponent(status)}`;
      if (withdrawalType) queryString += `&withdrawal_type=${encodeURIComponent(withdrawalType)}`;
      const response = await Get(`withdraw-money/manager/list?${queryString}`);
      if (response.data.success) {
        setData(response.data.data);
        setPagination(response.data.pagination);
      } else {
        AddAlert("ไม่สามารถดึงรายการเบิกเงินได้", "error");
      }
    } catch (error) {
      AddAlert("เกิดข้อผิดพลาดในการดึงรายการเบิกเงิน", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchList(1, statusFilter, withdrawalTypeFilter);
  }, [statusFilter, withdrawalTypeFilter]);

  const handlePageChange = (_event: React.ChangeEvent<unknown>, page: number) => {
    fetchList(page, statusFilter, withdrawalTypeFilter);
  };

  const handleStatusUpdate = async (newStatus: "Approved" | "Rejected") => {
    if (!selectedItem || statusUpdating) return;
    if (isReserveItem(selectedItem)) {
      if (newStatus === "Rejected" || selectedItem.status !== "Pending") {
        AddAlert("รายการสำรองเบิก: อนุมัติหรือลบได้เท่านั้น", "info");
        return;
      }
    }
    const isRevision = selectedItem.status !== "Pending" && selectedItem.status !== newStatus;
    if (isRevision) {
      const msg =
        newStatus === "Approved"
          ? "เปลี่ยนเป็นอนุมัติ? ระบบจะบันทึกค่าใช้จ่ายตามวันเบิก"
          : "เปลี่ยนเป็นไม่อนุมัติ? ระบบจะหักค่าใช้จ่ายตามวันเบิก (ถ้าเคยอนุมัติแล้ว)";
      if (!window.confirm(msg)) {
        return;
      }
    }
    try {
      setStatusUpdating(true);
      const res = await Put(`withdraw-money/manager/${selectedItem.id}/status`, {
        status: newStatus,
        source: selectedItem.source ?? "withdraw",
      });
      if (res.data.success) {
        AddAlert(res.data.message || "อัปเดตสถานะเรียบร้อยแล้ว", "success");
        setSelectedItem((prev) => (prev ? { ...prev, status: newStatus, status_label: newStatus === "Approved" ? "อนุมัติแล้ว" : "ไม่อนุมัติ" } : null));
        fetchList(pagination.current_page, statusFilter, withdrawalTypeFilter);
        setDetailModalOpen(false);
      } else {
        AddAlert(res.data.message || "ไม่สามารถอัปเดตสถานะได้", "error");
      }
    } catch (err: unknown) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      AddAlert(msg || "เกิดข้อผิดพลาดในการอัปเดตสถานะ", "error");
    } finally {
      setStatusUpdating(false);
    }
  };

  const formatCurrency = (v: number): string => {
    return v.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";

  const statusConfig: Record<string, { label: string; color: string; bg: string; icon: React.ReactNode }> = {
    Pending: {
      label: "รออนุมัติ",
      color: isDark ? "#fbbf24" : "#b45309",
      bg: isDark ? "rgba(251,191,36,0.2)" : "#fef3c7",
      icon: <Schedule sx={{ fontSize: 16 }} />,
    },
    Approved: {
      label: "อนุมัติแล้ว",
      color: isDark ? "#34d399" : "#059669",
      bg: isDark ? "rgba(52,211,153,0.2)" : "#d1fae5",
      icon: <PaymentsOutlined sx={{ fontSize: 16 }} />,
    },
    Rejected: {
      label: "ไม่อนุมัติ",
      color: isDark ? "#f87171" : "#dc2626",
      bg: isDark ? "rgba(248,113,113,0.2)" : "#fee2e2",
      icon: <Block sx={{ fontSize: 16 }} />,
    },
  };

  const getStatusConfig = (status: string) =>
    statusConfig[status] || {
      label: status,
      color: secondaryColor,
      bg: isDark ? "rgba(255,255,255,0.08)" : "#f1f5f9",
      icon: <Schedule sx={{ fontSize: 16 }} />,
    };

  const statusDetailConfig: Record<string, { color: string; bg: string }> = {
    Pending: { color: isDark ? "#fbbf24" : "#d97706", bg: isDark ? "rgba(251,191,36,0.2)" : "#fef3c7" },
    Approved: { color: isDark ? "#34d399" : "#059669", bg: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.12)" },
    Rejected: { color: isDark ? "#f87171" : "#dc2626", bg: isDark ? "rgba(248,113,113,0.2)" : "#fee2e2" },
  };

  const handleItemClick = (item: WithdrawItem) => {
    setSelectedItem(item);
    setDetailModalOpen(true);
  };

  const handleCloseDetailModal = () => {
    setDetailModalOpen(false);
    setSelectedItem(null);
  };

  const filteredData = searchQuery
    ? data.filter(
        (item) =>
          item.withdraw_date_display?.includes(searchQuery) ||
          item.amount?.toString().includes(searchQuery) ||
          item.withdrawal_type_label?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.guard_name?.toLowerCase().includes(searchQuery.toLowerCase()) ||
          item.notes?.toLowerCase().includes(searchQuery.toLowerCase())
      )
    : data;

  const totalApproved = data
    .filter((i) => i.status === "Approved")
    .reduce((sum, i) => sum + i.amount, 0);
  const totalPending = data
    .filter((i) => i.status === "Pending")
    .reduce((sum, i) => sum + i.amount, 0);

  const userPermissions: string[] = Array.isArray(auth?.user?.permissions) ? auth.user.permissions : [];
  const canCreateWithdraw = userPermissions.includes("create withdraw money");
  const canCreateReserve = userPermissions.includes("create reserve money");
  const canApproveReserve = userPermissions.includes("approve reserve money");
  const isReserveItem = (item: WithdrawItem) => item.source === "reserve";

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
      title="การเบิกเงิน"
      containerSx={{ backgroundColor: isDark ? "#0f172a" : "#f1f5f9" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 24,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Fade in={true} timeout={400}>
        <Box sx={{ px: 2.5, pt: 3, pb: 2 }}>
          <Box sx={{ display: "flex", alignItems: "center", gap: 2, mb: 3 }}>
            <Box
              sx={{
                width: 56,
                height: 56,
                borderRadius: "16px",
                background: "linear-gradient(135deg, #2ca58d 0%, #1e8b76 100%)",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                boxShadow: "0 4px 16px rgba(44,165,141,0.4)",
              }}
            >
              <AccountBalanceWalletOutlined sx={{ color: "#fff", fontSize: 30 }} />
            </Box>
            <Box>
              <Typography sx={{ fontSize: 24, fontWeight: 800, color: labelColor, letterSpacing: -0.3 }}>
                การเบิกเงิน
              </Typography>
              <Typography sx={{ fontSize: 15, color: secondaryColor, fontWeight: 500 }}>
                อนุมัติคำขอเบิกเงิน · {pagination.total} รายการ
              </Typography>
            </Box>
          </Box>

          {(canCreateWithdraw || canCreateReserve) && (
            <Button
              fullWidth
              variant="contained"
              startIcon={<AddCircleOutline />}
              onClick={() => navigate("/withdraw-money-management/form")}
              sx={{
                mb: 3,
                py: 1.5,
                borderRadius: "14px",
                fontWeight: 700,
                fontSize: 16,
                bgcolor: "#0f766e",
                boxShadow: "0 4px 14px rgba(15,118,110,0.35)",
                "&:hover": { bgcolor: "#0d9488" },
              }}
            >
              ยื่นคำขอเบิกเงิน
            </Button>
          )}

          {!loading && data.length > 0 && (
            <Stack direction="row" spacing={2} sx={{ mb: 3 }}>
              <Box
                sx={{
                  flex: 1,
                  p: 2.5,
                  borderRadius: "16px",
                  bgcolor: isDark ? "rgba(52,211,153,0.12)" : "#d1fae5",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(52,211,153,0.25)" : "rgba(5,150,105,0.2)",
                }}
              >
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 600, mb: 0.5 }}>
                  อนุมัติแล้ว
                </Typography>
                <Typography sx={{ fontSize: 20, fontWeight: 800, color: isDark ? "#34d399" : "#059669" }}>
                  ฿{formatCurrency(totalApproved)}
                </Typography>
              </Box>
              <Box
                sx={{
                  flex: 1,
                  p: 2.5,
                  borderRadius: "16px",
                  bgcolor: isDark ? "rgba(251,191,36,0.12)" : "#fef3c7",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(251,191,36,0.25)" : "rgba(180,83,9,0.2)",
                }}
              >
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 600, mb: 0.5 }}>
                  รออนุมัติ
                </Typography>
                <Typography sx={{ fontSize: 20, fontWeight: 800, color: isDark ? "#fbbf24" : "#b45309" }}>
                  ฿{formatCurrency(totalPending)}
                </Typography>
              </Box>
            </Stack>
          )}

          <TextField
            fullWidth
            placeholder="ค้นหาชื่อพนักงาน / วันที่ / จำนวน..."
            value={searchQuery}
            onChange={(e) => setSearchQuery(e.target.value)}
            size="medium"
            sx={{
              mb: 2,
              "& .MuiOutlinedInput-root": {
                borderRadius: "14px",
                bgcolor: isDark ? "rgba(15,23,42,0.8)" : "#fff",
                fontSize: 16,
                minHeight: 52,
                "& fieldset": { borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)" },
                "&:hover fieldset": { borderColor: "rgba(44,165,141,0.4)" },
                "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 2 },
              },
            }}
            InputProps={{
              startAdornment: (
                <InputAdornment position="start">
                  <Search sx={{ color: "#2ca58d", fontSize: 24 }} />
                </InputAdornment>
              ),
            }}
          />

          <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mb: 2 }}>
            {[
              { val: "", label: "ทั้งหมด" },
              { val: "Pending", label: "รออนุมัติ" },
              { val: "Approved", label: "อนุมัติแล้ว" },
              { val: "Rejected", label: "ไม่อนุมัติ" },
            ].map((s) => {
              const isSelected = statusFilter === s.val;
              return (
                <Chip
                  key={s.val || "all"}
                  label={s.label}
                  onClick={() => setStatusFilter(s.val)}
                  sx={{
                    fontWeight: isSelected ? 700 : 500,
                    fontSize: 14,
                    height: 40,
                    px: 1.5,
                    borderRadius: "12px",
                    bgcolor: isSelected ? "#2ca58d" : isDark ? "rgba(255,255,255,0.06)" : "#fff",
                    color: isSelected ? "#fff" : secondaryColor,
                    border: "1px solid",
                    borderColor: isSelected ? "transparent" : isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)",
                    "&:hover": { bgcolor: isSelected ? "#248f7a" : "rgba(44,165,141,0.1)" },
                  }}
                />
              );
            })}
          </Box>

          <Typography sx={{ fontSize: 13, fontWeight: 600, color: secondaryColor, mb: 1 }}>
            ประเภทการเบิก
          </Typography>
          <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mb: 2 }}>
            {[
              { val: "", label: "ทั้งหมด" },
              { val: "normal", label: "เบิกเงิน" },
              { val: "cash", label: "เบิกเงินสด" },
              { val: "rent_withdraw", label: "ค่าห้องเช่า" },
              { val: "fuel_withdraw", label: "น้ำมัน" },
              { val: "non_security_guard", label: "ยกเว้น รปภ." },
              { val: "reserve_general", label: "สำรองทั่วไป" },
              { val: "reserve_fuel", label: "สำรองน้ำมัน" },
            ].map((t) => {
              const isSelected = withdrawalTypeFilter === t.val;
              return (
                <Chip
                  key={t.val || "type-all"}
                  label={t.label}
                  onClick={() => setWithdrawalTypeFilter(t.val)}
                  sx={{
                    fontWeight: isSelected ? 700 : 500,
                    fontSize: 13,
                    height: 36,
                    px: 1.25,
                    borderRadius: "10px",
                    bgcolor: isSelected ? "#0f766e" : isDark ? "rgba(255,255,255,0.06)" : "#fff",
                    color: isSelected ? "#fff" : secondaryColor,
                    border: "1px solid",
                    borderColor: isSelected ? "transparent" : isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)",
                    "&:hover": { bgcolor: isSelected ? "#0d9488" : "rgba(15,118,110,0.12)" },
                  }}
                />
              );
            })}
          </Box>
        </Box>
      </Fade>

      <Box sx={{ px: 2.5, display: "flex", flexDirection: "column", gap: 2 }}>
        {loading ? (
          <Fade in={true}>
            <Box sx={{ textAlign: "center", py: 12, display: "flex", flexDirection: "column", alignItems: "center" }}>
              <CircularProgress size={48} sx={{ color: "#2ca58d" }} thickness={3.5} />
              <Typography sx={{ mt: 2, color: secondaryColor, fontSize: 16 }}>
                กำลังโหลด...
              </Typography>
            </Box>
          </Fade>
        ) : filteredData.length === 0 ? (
          <Fade in={true}>
            <Box
              sx={{
                textAlign: "center",
                py: 10,
                px: 4,
                borderRadius: "24px",
                bgcolor: isDark ? "rgba(15,23,42,0.6)" : "#fff",
                border: "2px dashed",
                borderColor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.2)",
              }}
            >
              <Box
                sx={{
                  width: 88,
                  height: 88,
                  borderRadius: "50%",
                  bgcolor: "rgba(44,165,141,0.1)",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  mx: "auto",
                  mb: 2.5,
                }}
              >
                <AccountBalanceWalletOutlined sx={{ fontSize: 44, color: "#2ca58d", opacity: 0.8 }} />
              </Box>
              <Typography sx={{ color: labelColor, fontSize: 18, fontWeight: 700, mb: 0.5 }}>
                {searchQuery ? "ไม่พบรายการที่ค้นหา" : "ยังไม่มีคำขอเบิกเงิน"}
              </Typography>
              <Typography sx={{ color: secondaryColor, fontSize: 15 }}>
                {searchQuery ? "ลองเปลี่ยนคำค้นหาหรือตัวกรอง" : "รอพนักงานยื่นคำขอเบิกเงิน"}
              </Typography>
            </Box>
          </Fade>
        ) : (
          filteredData.map((item: WithdrawItem, index: number) => {
            const cfg = getStatusConfig(item.status);
            const typeAccent = getWithdrawalTypeListAccent(item.withdrawal_type);
            return (
              <Fade in={true} key={item.id} timeout={300 + index * 80}>
                <Box
                  onClick={() => handleItemClick(item)}
                  sx={{
                    p: 2.5,
                    borderRadius: "18px",
                    bgcolor: isDark ? "rgba(15,23,42,0.8)" : "#fff",
                    border: "1px solid",
                    borderColor: isDark ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.06)",
                    boxShadow: isDark ? "none" : "0 2px 16px rgba(0,0,0,0.06)",
                    cursor: "pointer",
                    display: "flex",
                    alignItems: "center",
                    gap: 2.5,
                    transition: "all 0.2s",
                    "&:active": { transform: "scale(0.99)" },
                    "&:hover": {
                      borderColor: "rgba(44,165,141,0.3)",
                      boxShadow: isDark ? "0 0 0 1px rgba(44,165,141,0.2)" : "0 4px 20px rgba(44,165,141,0.12)",
                    },
                  }}
                >
                  <Box
                    sx={{
                      width: 56,
                      height: 56,
                      borderRadius: "16px",
                      bgcolor: typeAccent.bg,
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "center",
                      flexShrink: 0,
                    }}
                  >
                    <AccountBalanceWalletOutlined
                      sx={{
                        fontSize: 28,
                        color: typeAccent.color,
                      }}
                    />
                  </Box>
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", gap: 1, mb: 0.5 }}>
                      <Typography sx={{ fontWeight: 700, fontSize: 20, color: labelColor }}>
                        ฿{formatCurrency(item.amount)}
                      </Typography>
                      <Chip
                        icon={cfg.icon as React.ReactElement}
                        label={item.status_label}
                        sx={{
                          height: 28,
                          fontSize: 13,
                          fontWeight: 600,
                          bgcolor: cfg.bg,
                          color: cfg.color,
                          border: "none",
                          "& .MuiChip-icon": { color: "inherit", fontSize: 16 },
                        }}
                      />
                    </Box>
                    <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                      {item.guard_name} · {item.withdrawal_type_label} · {item.withdraw_date_display}
                    </Typography>
                    {item.notes && (
                      <Typography sx={{ fontSize: 13, color: secondaryColor, opacity: 0.85 }} noWrap>
                        {item.notes}
                      </Typography>
                    )}
                  </Box>
                  <ChevronRight sx={{ color: secondaryColor, fontSize: 26, opacity: 0.6 }} />
                </Box>
              </Fade>
            );
          })
        )}

        {!loading && filteredData.length > 0 && pagination.total_pages > 1 && (
          <Box sx={{ display: "flex", justifyContent: "center", py: 3 }}>
            <Pagination
              count={pagination.total_pages}
              page={pagination.current_page}
              onChange={handlePageChange}
              color="primary"
              size="large"
              siblingCount={0}
              boundaryCount={1}
              sx={{
                "& .MuiPaginationItem-root": { fontSize: 15, minWidth: 40, height: 40 },
                "& .Mui-selected": { bgcolor: "#2ca58d !important", color: "#fff !important" },
                "& .MuiPaginationItem-icon": { fontSize: 24 },
              }}
            />
          </Box>
        )}

        {!loading && filteredData.length > 0 && (
          <Typography sx={{ textAlign: "center", color: secondaryColor, fontSize: 13, pb: 2 }}>
            แสดง {((pagination.current_page - 1) * pagination.per_page) + 1}-{Math.min(pagination.current_page * pagination.per_page, pagination.total)} จาก {pagination.total} รายการ
          </Typography>
        )}
      </Box>

      <Dialog
        open={detailModalOpen}
        onClose={handleCloseDetailModal}
        fullWidth
        maxWidth="xs"
        PaperProps={{
          sx: {
            borderRadius: "20px",
            mx: 2,
            bgcolor: isDark ? "rgba(15,23,42,0.98)" : "#fff",
            border: "1px solid",
            borderColor: isDark ? "rgba(255,255,255,0.08)" : "rgba(0,0,0,0.06)",
            boxShadow: isDark ? "0 8px 32px rgba(0,0,0,0.4)" : "0 8px 32px rgba(0,0,0,0.12)",
          },
        }}
      >
        <DialogContent sx={{ p: 0, "&:first-of-type": { py: 0 } }}>
          {selectedItem && (
            <>
              <Box sx={{ display: "flex", justifyContent: "flex-end", pt: 1.5, pr: 1.5 }}>
                <IconButton onClick={handleCloseDetailModal} size="small" sx={{ color: secondaryColor }}>
                  <Close />
                </IconButton>
              </Box>
              <Box sx={{ px: 3, pb: 3, pt: 0 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 2, mb: 3 }}>
                  <Box
                    sx={{
                      width: 56,
                      height: 56,
                      borderRadius: "16px",
                      bgcolor: getWithdrawalTypeListAccent(selectedItem.withdrawal_type).bg,
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "center",
                    }}
                  >
                    <AccountBalanceWalletOutlined
                      sx={{ color: getWithdrawalTypeListAccent(selectedItem.withdrawal_type).color, fontSize: 30 }}
                    />
                  </Box>
                  <Box>
                    <Typography sx={{ fontSize: 24, fontWeight: 800, color: labelColor }}>
                      ฿{formatCurrency(selectedItem.amount)}
                    </Typography>
                    <Chip
                      label={selectedItem.status_label}
                      size="small"
                      sx={{
                        mt: 0.5,
                        fontWeight: 600,
                        fontSize: 12,
                        bgcolor: (statusDetailConfig[selectedItem.status] || statusDetailConfig.Pending).bg,
                        color: (statusDetailConfig[selectedItem.status] || statusDetailConfig.Pending).color,
                        border: "none",
                      }}
                    />
                  </Box>
                </Box>

                <Stack spacing={2}>
                  <Box>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>
                      {isReserveItem(selectedItem) ? "ชื่อผู้ขอเบิก" : "พนักงาน"}
                    </Typography>
                    <Typography sx={{ fontSize: 15, fontWeight: 600, color: labelColor }}>
                      {selectedItem.guard_name}
                    </Typography>
                  </Box>
                  {isReserveItem(selectedItem) && selectedItem.item_count != null && selectedItem.item_count > 0 && (
                    <Box>
                      <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>จำนวนรายการย่อย</Typography>
                      <Typography sx={{ fontSize: 15, fontWeight: 600, color: labelColor }}>
                        {selectedItem.item_count} รายการ
                      </Typography>
                    </Box>
                  )}
                  <Box>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>ประเภท</Typography>
                    <Typography sx={{ fontSize: 15, fontWeight: 600, color: labelColor }}>
                      {selectedItem.withdrawal_type_label}
                    </Typography>
                  </Box>
                  <Box>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>วันที่เบิก</Typography>
                    <Typography sx={{ fontSize: 15, fontWeight: 600, color: labelColor }}>
                      {selectedItem.withdraw_date_display}
                    </Typography>
                  </Box>
                  <Box>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>วันที่ยื่นคำขอ</Typography>
                    <Typography sx={{ fontSize: 15, fontWeight: 600, color: labelColor }}>
                      {selectedItem.created_at}
                    </Typography>
                  </Box>
                  {selectedItem.request_attachment_url && (
                    <Box>
                      <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>หลักฐานการขอเบิก</Typography>
                      <Button
                        component="a"
                        href={selectedItem.request_attachment_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        variant="outlined"
                        size="small"
                        sx={{
                          borderRadius: "10px",
                          borderColor: "rgba(14,165,233,0.4)",
                          color: "#0ea5e9",
                          textTransform: "none",
                        }}
                      >
                        {selectedItem.request_attachment_name || "ดูไฟล์หลักฐาน"}
                      </Button>
                    </Box>
                  )}
                  {selectedItem.notes && (
                    <Box>
                      <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.25 }}>หมายเหตุ</Typography>
                      <Typography sx={{ fontSize: 15, color: labelColor }}>{selectedItem.notes}</Typography>
                    </Box>
                  )}
                </Stack>

                {selectedItem.status === "Pending" &&
                  (!isReserveItem(selectedItem) || canApproveReserve) && (
                  <Stack direction="row" spacing={1.5} sx={{ mt: 3 }}>
                    <Button
                      fullWidth
                      variant="contained"
                      startIcon={<CheckCircle />}
                      onClick={() => handleStatusUpdate("Approved")}
                      disabled={statusUpdating}
                      sx={{
                        py: 1.5,
                        borderRadius: "12px",
                        bgcolor: "#2ca58d",
                        fontWeight: 700,
                        "&:hover": { bgcolor: "#248f7a" },
                      }}
                    >
                      {statusUpdating ? <CircularProgress size={22} sx={{ color: "#fff" }} /> : "อนุมัติ"}
                    </Button>
                    {!isReserveItem(selectedItem) && (
                    <Button
                      fullWidth
                      variant="outlined"
                      startIcon={<Cancel />}
                      onClick={() => handleStatusUpdate("Rejected")}
                      disabled={statusUpdating}
                      sx={{
                        py: 1.5,
                        borderRadius: "12px",
                        borderColor: "#dc2626",
                        color: "#dc2626",
                        fontWeight: 700,
                        "&:hover": { borderColor: "#b91c1c", bgcolor: "rgba(220,38,38,0.08)" },
                      }}
                    >
                      ไม่อนุมัติ
                    </Button>
                    )}
                  </Stack>
                )}
                {selectedItem.status === "Approved" && !isReserveItem(selectedItem) && (
                  <Box sx={{ mt: 3 }}>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 1 }}>
                      เปลี่ยนสถานะจะปรับยอดค่าใช้จ่ายตามวันเบิกอัตโนมัติ
                    </Typography>
                    <Button
                      fullWidth
                      variant="outlined"
                      startIcon={<Cancel />}
                      onClick={() => handleStatusUpdate("Rejected")}
                      disabled={statusUpdating}
                      sx={{
                        py: 1.5,
                        borderRadius: "12px",
                        borderColor: "#dc2626",
                        color: "#dc2626",
                        fontWeight: 700,
                        "&:hover": { borderColor: "#b91c1c", bgcolor: "rgba(220,38,38,0.08)" },
                      }}
                    >
                      {statusUpdating ? <CircularProgress size={22} /> : "เปลี่ยนเป็นไม่อนุมัติ"}
                    </Button>
                  </Box>
                )}
                {selectedItem.status === "Rejected" && !isReserveItem(selectedItem) && (
                  <Box sx={{ mt: 3 }}>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 1 }}>
                      เปลี่ยนสถานะจะปรับยอดค่าใช้จ่ายตามวันเบิกอัตโนมัติ
                    </Typography>
                    <Button
                      fullWidth
                      variant="contained"
                      startIcon={<CheckCircle />}
                      onClick={() => handleStatusUpdate("Approved")}
                      disabled={statusUpdating}
                      sx={{
                        py: 1.5,
                        borderRadius: "12px",
                        bgcolor: "#2ca58d",
                        fontWeight: 700,
                        "&:hover": { bgcolor: "#248f7a" },
                      }}
                    >
                      {statusUpdating ? <CircularProgress size={22} sx={{ color: "#fff" }} /> : "เปลี่ยนเป็นอนุมัติ"}
                    </Button>
                  </Box>
                )}
              </Box>
            </>
          )}
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
};

export default WithdrawMoneyManagement;
