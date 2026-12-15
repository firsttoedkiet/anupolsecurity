import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  useTheme,
  Divider,
  Fade,
  Grow,
  Button,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
} from "@mui/material";
import {
  Description,
  DateRange,
  PersonOutline,
  WorkOutline,
  MonetizationOnOutlined,
  CalendarMonth,
  AttachFile,
  ReceiptLong,
  Edit,
  Delete,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface InstallmentItem {
  installment_date: string;
  amount: number;
}

interface AcceptTheDebtDetailData {
  id: number;
  document_no: string;
  document_date: string;
  debtor_name: string;
  employee_code: string;
  start_date: string;
  department: string;
  company_name: string;
  amount: number;
  description: string;
  incident_date: string;
  status: string;
  status_label: string;
  attachment: string | null;
  attachment_url: string | null;
  installments: InstallmentItem[];
  created_at: string;
}

const AcceptTheDebtDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Put, Delete: DeleteApi } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<AcceptTheDebtDetailData | null>(null);
  const [deleteDialogOpen, setDeleteDialogOpen] = useState(false);
  const [deleteLoading, setDeleteLoading] = useState(false);

  const perms = auth?.user?.permissions ?? [];
  const canEdit = perms.includes("edit accept the debt") || perms.includes("manage accept the debt");
  const canDelete = perms.includes("delete accept the debt") || perms.includes("manage accept the debt");
  const canModify = detail?.status === "pending" && (canEdit || canDelete);

  useEffect(() => {
    const load = async () => {
      if (!id) return;
      try {
        setLoading(true);
        const res = await Get(`accept-the-debt/manager/${id}`);
        if (res.data.success) {
          setDetail(res.data.data);
        } else {
          AddAlert("ไม่พบข้อมูล", "error");
          navigate("/accept-the-debt-management");
        }
      } catch (error) {
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
        navigate("/accept-the-debt-management");
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [id]);

  const handleDelete = async () => {
    if (!id) return;
    try {
      setDeleteLoading(true);
      const res = await DeleteApi(`accept-the-debt/manager/${id}`, {});
      if (res?.data?.success) {
        AddAlert(res.data.message || "ลบสำเร็จ", "success");
        setDeleteDialogOpen(false);
        navigate("/accept-the-debt-management");
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถลบได้", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการลบ", "error");
    } finally {
      setDeleteLoading(false);
    }
  };

  if (loading) {
    return (
      <AppLayout showLogo={false} showHeader={true} showBackButton={true} onBackClick={() => navigate(-1)} title="รับสภาพหนี้">
        <Box sx={{ display: "flex", flexDirection: "column", justifyContent: "center", alignItems: "center", minHeight: 320, gap: 2 }}>
          <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
          <Typography sx={{ fontSize: 14, color: "#0a2342", fontWeight: 500 }}>กำลังโหลดรายละเอียด...</Typography>
        </Box>
      </AppLayout>
    );
  }

  if (!detail) return null;

  const isDark = theme.palette.mode === "dark";
  const textSecondary = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const textPrimary = isDark ? "white" : "#0a2342";

  const statusCfg =
    detail.status === "completed"
      ? { label: "เสร็จสิ้น", bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)", color: "#2ca58d", dot: "#2ca58d" }
      : detail.status === "pending"
        ? { label: "รอดำเนินการ", bg: isDark ? "rgba(245,158,11,0.15)" : "#fef3c7", color: "#d97706", dot: "#f59e0b" }
        : { label: detail.status_label || detail.status, bg: isDark ? "rgba(148,163,184,0.15)" : "rgba(44,165,141,0.08)", color: "#2ca58d", dot: "#94a3b8" };

  const formatCurrency = (v: number | null | undefined): string => {
    if (v == null) return "0.00";
    return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const SectionCard = ({ children, sx = {} }: { children: React.ReactNode; sx?: object }) => (
    <Box
      sx={{
        p: 2.5,
        borderRadius: "16px",
        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
        border: "1px solid",
        borderColor: "rgba(44,165,141,0.2)",
        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
        ...sx,
      }}
    >
      {children}
    </Box>
  );

  const Row = ({ label, value, icon }: { label: string; value: string | null | undefined; icon?: React.ReactNode }) => (
    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.15)", "&:last-child": { borderBottom: "none", pb: 0 } }}>
      <Box sx={{ display: "flex", alignItems: "center", gap: 1.2 }}>
        {icon && <Box sx={{ display: "flex", color: "#2ca58d" }}>{icon}</Box>}
        <Typography sx={{ fontSize: 13.5, color: textSecondary, fontWeight: 500 }}>{label}</Typography>
      </Box>
      <Typography sx={{ fontSize: 14, fontWeight: 600, color: textPrimary }}>{value || "-"}</Typography>
    </Box>
  );

  const SectionHeader = ({ icon, title }: { icon: React.ReactNode; title: string }) => (
    <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
      <Box
        sx={{
          width: 36,
          height: 36,
          borderRadius: "12px",
          bgcolor: "rgba(44,165,141,0.15)",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          color: "#2ca58d",
        }}
      >
        {icon}
      </Box>
      <Typography sx={{ fontWeight: 700, fontSize: 15, color: textPrimary }}>{title}</Typography>
    </Box>
  );

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title="รับสภาพหนี้"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 14,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Fade in={true} timeout={600}>
        <Box>
          <Box
            sx={{
              px: 2,
              pt: 2,
              pb: 3,
              background: isDark
                ? "linear-gradient(180deg, rgba(10,35,66,0.6) 0%, #10221e 100%)"
                : "linear-gradient(180deg, #ffffff 0%, #f6f8f8 100%)",
            }}
          >
            <Box
              sx={{
                p: { xs: 3, sm: 4 },
                borderRadius: "20px",
                background: isDark
                  ? "linear-gradient(135deg, rgba(44,165,141,0.25) 0%, rgba(10,35,66,0.8) 100%)"
                  : "linear-gradient(135deg, #2ca58d 0%, #248f7a 100%)",
                border: "1px solid",
                borderColor: "rgba(44,165,141,0.3)",
                boxShadow: isDark ? "0 10px 30px rgba(44,165,141,0.2)" : "0 12px 30px rgba(44,165,141,0.35)",
                textAlign: "center",
                position: "relative",
                overflow: "hidden",
              }}
            >
              <Box sx={{ position: "absolute", top: -30, right: -20, width: 100, height: 100, borderRadius: "50%", background: "rgba(255,255,255,0.1)", filter: "blur(4px)" }} />
              <Box sx={{ position: "absolute", bottom: -40, left: -20, width: 120, height: 120, borderRadius: "50%", background: "rgba(255,255,255,0.06)", filter: "blur(4px)" }} />

              <Box
                sx={{
                  position: "absolute",
                  top: 16,
                  right: 16,
                  px: 1.5,
                  py: 0.5,
                  borderRadius: 3,
                  bgcolor: isDark ? "rgba(0,0,0,0.3)" : "rgba(255,255,255,0.9)",
                  display: "flex",
                  alignItems: "center",
                  gap: 0.8,
                  backdropFilter: "blur(4px)",
                }}
              >
                <Box sx={{ width: 6, height: 6, borderRadius: "50%", bgcolor: statusCfg.dot, boxShadow: `0 0 6px ${statusCfg.dot}` }} />
                <Typography sx={{ fontSize: 12, fontWeight: 700, color: isDark ? "#fff" : statusCfg.color }}>{statusCfg.label}</Typography>
              </Box>

              <Typography sx={{ fontSize: 13, color: isDark ? "rgba(255,255,255,0.8)" : "rgba(255,255,255,0.9)", fontWeight: 500, mb: 0.5, mt: 1 }}>
                จำนวนเงินรวม
              </Typography>
              <Typography
                sx={{
                  fontWeight: 800,
                  fontSize: 40,
                  color: "#fff",
                  letterSpacing: "-0.02em",
                  lineHeight: 1.1,
                  textShadow: "0 2px 10px rgba(0,0,0,0.1)",
                  mb: 1,
                }}
              >
                <Box component="span" sx={{ fontSize: 24, fontWeight: 600, mr: 0.5, opacity: 0.9 }}>฿</Box>
                {formatCurrency(detail.amount)}
              </Typography>
              <Typography sx={{ fontSize: 12, color: "rgba(255,255,255,0.85)" }}>{detail.document_no || `#${detail.id}`}</Typography>
            </Box>
          </Box>

          <Box sx={{ px: 2, display: "flex", flexDirection: "column", gap: 2 }}>
            <Grow in={true} timeout={700}>
              <Box>
                <SectionCard>
                  <SectionHeader icon={<Description sx={{ fontSize: 20 }} />} title="ข้อมูลเอกสาร" />
                  <Row icon={<ReceiptLong sx={{ fontSize: 18 }} />} label="เลขที่เอกสาร" value={detail.document_no} />
                  <Row icon={<DateRange sx={{ fontSize: 18 }} />} label="วันที่เอกสาร" value={detail.document_date} />
                  <Row icon={<CalendarMonth sx={{ fontSize: 18 }} />} label="วันที่เกิดเหตุ" value={detail.incident_date} />
                  <Row icon={<DateRange sx={{ fontSize: 18 }} />} label="วันที่สร้าง" value={detail.created_at} />
                </SectionCard>
              </Box>
            </Grow>

            <Grow in={true} timeout={900}>
              <Box>
                <SectionCard>
                  <SectionHeader icon={<PersonOutline sx={{ fontSize: 20 }} />} title="ข้อมูลผู้ยอมรับสภาพหนี้" />
                  <Row icon={<PersonOutline sx={{ fontSize: 18 }} />} label="ชื่อ-นามสกุล" value={detail.debtor_name} />
                  <Row icon={<WorkOutline sx={{ fontSize: 18 }} />} label="รหัสพนักงาน" value={detail.employee_code} />
                  <Row icon={<WorkOutline sx={{ fontSize: 18 }} />} label="แผนก" value={detail.department} />
                  <Row icon={<WorkOutline sx={{ fontSize: 18 }} />} label="บริษัท" value={detail.company_name} />
                  <Row icon={<DateRange sx={{ fontSize: 18 }} />} label="วันที่เริ่มงาน" value={detail.start_date} />
                </SectionCard>
              </Box>
            </Grow>

            {detail.description && (
              <Grow in={true} timeout={1100}>
                <Box>
                  <SectionCard>
                    <SectionHeader icon={<Description sx={{ fontSize: 20 }} />} title="รายละเอียดเหตุการณ์" />
                    <Typography sx={{ fontSize: 14, color: textPrimary, lineHeight: 1.6 }}>{detail.description}</Typography>
                  </SectionCard>
                </Box>
              </Grow>
            )}

            {(detail.installments?.length ?? 0) > 0 && (
              <Grow in={true} timeout={1300}>
                <Box>
                  <SectionCard>
                    <SectionHeader icon={<MonetizationOnOutlined sx={{ fontSize: 20 }} />} title="งวดผ่อนชำระ" />
                    {detail.installments.map((inst, idx) => (
                      <Box
                        key={idx}
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          alignItems: "center",
                          py: 1.5,
                          borderBottom: idx < detail.installments!.length - 1 ? "1px dashed" : "none",
                          borderColor: "rgba(44,165,141,0.2)",
                        }}
                      >
                        <Typography sx={{ fontSize: 13.5, color: textSecondary }}>งวดที่ {idx + 1} · {inst.installment_date}</Typography>
                        <Typography sx={{ fontSize: 14, fontWeight: 700, color: textPrimary }}>฿{formatCurrency(inst.amount)}</Typography>
                      </Box>
                    ))}
                  </SectionCard>
                </Box>
              </Grow>
            )}

            {detail.attachment_url && (
              <Grow in={true} timeout={1500}>
                <Box>
                  <SectionCard>
                    <SectionHeader icon={<AttachFile sx={{ fontSize: 20 }} />} title="ไฟล์แนบ (เซ็นแล้ว)" />
                    <Button
                      variant="outlined"
                      fullWidth
                      href={detail.attachment_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      sx={{
                        borderRadius: "12px",
                        borderColor: "rgba(44,165,141,0.5)",
                        color: "#2ca58d",
                        fontWeight: 600,
                        "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
                      }}
                    >
                      <AttachFile sx={{ mr: 1, fontSize: 20 }} />
                      เปิดดูเอกสาร
                    </Button>
                  </SectionCard>
                </Box>
              </Grow>
            )}

            {canModify && (
              <Grow in={true} timeout={1600}>
                <Box sx={{ display: "flex", gap: 2, mt: 2 }}>
                  {canEdit && (
                    <Button
                      variant="contained"
                      startIcon={<Edit />}
                      onClick={() => navigate(`/accept-the-debt-management/${id}/edit`)}
                      fullWidth
                      sx={{ borderRadius: "12px", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
                    >
                      แก้ไข
                    </Button>
                  )}
                  {canDelete && (
                    <Button
                      variant="outlined"
                      color="error"
                      startIcon={<Delete />}
                      onClick={() => setDeleteDialogOpen(true)}
                      fullWidth
                      sx={{ borderRadius: "12px" }}
                    >
                      ลบ
                    </Button>
                  )}
                </Box>
              </Grow>
            )}

            <Grow in={true} timeout={1700}>
              <Box sx={{ py: 3, display: "flex", flexDirection: "column", alignItems: "center", gap: 1 }}>
                <Divider sx={{ width: "100%", mb: 1, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />
                <Typography sx={{ fontSize: 12, color: textSecondary, fontWeight: 500 }}>
                  เอกสารนี้สร้างโดยระบบ
                </Typography>
              </Box>
            </Grow>
          </Box>
        </Box>
      </Fade>

      <Dialog open={deleteDialogOpen} onClose={() => !deleteLoading && setDeleteDialogOpen(false)}>
        <DialogTitle>ยืนยันการลบ</DialogTitle>
        <DialogContent>
          <Typography>คุณต้องการลบหนังสือยอมรับสภาพหนี้นี้ใช่หรือไม่? การดำเนินการนี้ไม่สามารถย้อนกลับได้</Typography>
        </DialogContent>
        <DialogActions>
          <Button onClick={() => setDeleteDialogOpen(false)} disabled={deleteLoading}>ยกเลิก</Button>
          <Button onClick={handleDelete} color="error" variant="contained" disabled={deleteLoading}>
            {deleteLoading ? <CircularProgress size={20} /> : "ลบ"}
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default AcceptTheDebtDetail;
