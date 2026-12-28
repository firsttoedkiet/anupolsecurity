import { useState, useEffect, useContext, useRef } from "react";
import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Chip,
  Table,
  TableBody,
  TableCell,
  TableContainer,
  TableHead,
  TableRow,
  Button,
  IconButton,
  Alert,
  AlertTitle,
  useTheme,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  RadioGroup,
  FormControlLabel,
  Radio,
  TextField,
} from "@mui/material";
import {
  AttachFile,
  CameraAlt,
  InsertDriveFile,
  Close,
  LocalShipping,
  CheckCircle,
  ReportProblem,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const statusConfig: Record<string, { label: string; color: string; bg: string }> = {
  draft: { label: "แบบร่าง", color: "#757575", bg: "#e0e0e0" },
  pending: { label: "รออนุมัติ", color: "#ed6c02", bg: "#fff3e0" },
  submitted: { label: "รอเอกสารแนบ", color: "#e65100", bg: "#fff3e0" },
  pending_executive_approval: { label: "รอผู้บริหารอนุมัติ", color: "#0277bd", bg: "#e1f5fe" },
  approved: { label: "อนุมัติแล้ว", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  partially_disbursed: { label: "จ่ายบางส่วน", color: "#0288d1", bg: "#e1f5fe" },
  disbursed: { label: "จ่ายแล้ว", color: "#7b1fa2", bg: "#f3e5f5" },
  completed: { label: "รับแล้ว", color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  rejected: { label: "ปฏิเสธ", color: "#c62828", bg: "#ffebee" },
};

const StockRequisitionDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post, PostForm } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<any>(null);
  const [uploading, setUploading] = useState(false);
  const [disbursing, setDisbursing] = useState(false);
  const [signedFile, setSignedFile] = useState<File | null>(null);
  const [confirmDisburseOpen, setConfirmDisburseOpen] = useState(false);
  const [confirmReceiptOpen, setConfirmReceiptOpen] = useState(false);
  const [confirmingReceipt, setConfirmingReceipt] = useState(false);
  const [discrepancyOpen, setDiscrepancyOpen] = useState(false);
  const [discrepancyType, setDiscrepancyType] = useState<"shortage" | "wrong_item">("shortage");
  const [discrepancyNotes, setDiscrepancyNotes] = useState("");
  const [reportingDiscrepancy, setReportingDiscrepancy] = useState(false);

  const loadDetail = async () => {
    if (!id) return;
    try {
      setLoading(true);
      const res = await Get(`stock-requisition/manager/${id}`);
      if (res.data.success) {
        setDetail(res.data.data);
      } else {
        AddAlert("ไม่พบข้อมูล", "error");
        navigate("/stock-requisition-management");
      }
    } catch (error) {
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      navigate("/stock-requisition-management");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [id]);

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (e.target.files?.[0]) {
      const file = e.target.files[0];
      if (file.size > 5 * 1024 * 1024) {
        AddAlert("ไฟล์มีขนาดเกิน 5MB", "error");
        return;
      }
      setSignedFile(file);
    }
  };

  const handleUploadSigned = async () => {
    if (!id || !signedFile) {
      AddAlert("กรุณาเลือกรูปหรือไฟล์", "error");
      return;
    }
    try {
      setUploading(true);
      const fd = new FormData();
      fd.append("signed_attachment", signedFile);
      const res = await PostForm(`stock-requisition/manager/${id}/upload-signed`, fd);
      if (res.data.success) {
        AddAlert("แนบเอกสารเซ็นแล้วเรียบร้อย", "success");
        setDetail(res.data.data);
        setSignedFile(null);
        if (fileInputRef.current) fileInputRef.current.value = "";
      } else {
        AddAlert(res.data.message || "อัปโหลดไม่สำเร็จ", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setUploading(false);
    }
  };

  const handleDisburse = async () => {
    if (!id) return;
    try {
      setDisbursing(true);
      const res = await Post(`stock-requisition/manager/${id}/disburse`, {});
      if (res.data.success) {
        AddAlert("จ่ายสินค้าเรียบร้อย", "success");
        setDetail(res.data.data);
        setConfirmDisburseOpen(false);
      } else {
        AddAlert(res.data.message || "ไม่สำเร็จ", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setDisbursing(false);
    }
  };

  const handleConfirmReceipt = async () => {
    if (!id) return;
    try {
      setConfirmingReceipt(true);
      const res = await Post(`stock-requisition/manager/${id}/confirm-receipt`, {});
      if (res.data.success) {
        AddAlert("ยืนยันได้รับสินค้าครบถ้วนเรียบร้อย", "success");
        setDetail(res.data.data);
        setConfirmReceiptOpen(false);
        await loadDetail();
      } else {
        AddAlert(res.data.message || "ไม่สามารถยืนยันการรับสินค้าได้", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาดในการยืนยันรับสินค้า", "error");
    } finally {
      setConfirmingReceipt(false);
    }
  };

  const handleReportDiscrepancy = async () => {
    if (!id) return;
    const trimmedNotes = discrepancyNotes.trim();
    if (!trimmedNotes) {
      AddAlert("กรุณาระบุรายละเอียดสินค้าที่ไม่ครบหรือผิดรายการ", "error");
      return;
    }
    try {
      setReportingDiscrepancy(true);
      const res = await Post(`stock-requisition/manager/${id}/report-discrepancy`, {
        discrepancy_type: discrepancyType,
        discrepancy_notes: trimmedNotes,
      });
      if (res.data.success) {
        AddAlert("ส่งรายงานปัญหาการรับสินค้าเรียบร้อย", "success");
        setDetail(res.data.data);
        setDiscrepancyOpen(false);
        setDiscrepancyNotes("");
        setDiscrepancyType("shortage");
        await loadDetail();
      } else {
        AddAlert(res.data.message || "ไม่สามารถส่งรายงานปัญหาได้", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาดในการแจ้งปัญหา", "error");
    } finally {
      setReportingDiscrepancy(false);
    }
  };

  const canUploadSigned =
    detail?.status === "submitted" && !detail?.signed_attachment_url;
  const canDisburse =
    detail?.status === "approved" ||
    detail?.status === "partially_disbursed";
  const canConfirmReceiptAction =
    typeof detail?.can_confirm_receipt === "boolean"
      ? detail.can_confirm_receipt
      : ["disbursed", "partially_disbursed"].includes(detail?.status) &&
        !detail?.is_receipt_confirmed &&
        !["open", "reported"].includes(detail?.discrepancy_status);
  const canReportDiscrepancyAction =
    typeof detail?.can_report_discrepancy === "boolean"
      ? detail.can_report_discrepancy
      : canConfirmReceiptAction;

  const getStatusConfig = (status: string) =>
    statusConfig[status] || { label: status, color: "#757575", bg: "#e0e0e0" };

  const formatCurrency = (v: any): string => {
    if (v == null || v === "") return "0.00";
    const num =
      typeof v === "number"
        ? v
        : parseFloat(String(v).replace(/[^\d.-]/g, ""));
    return isNaN(num)
      ? "0.00"
      : num.toLocaleString(undefined, {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2,
        });
  };

  const isDarkLoading = theme.palette.mode === "dark";

  if (loading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title="รายละเอียดใบเบิก"
        containerSx={{ backgroundColor: isDarkLoading ? "#10221e" : "#f6f8f8" }}
      >
        <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", minHeight: 200 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      </AppLayout>
    );
  }

  if (!detail) return null;

  const cfg = getStatusConfig(detail.status);
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title="รายละเอียดใบเบิก"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 1,
        px: 0,
        pb: 14,
        overflowY: "auto",
      }}
    >
      <Box sx={{ px: 2 }}>
        <Paper
          elevation={0}
          sx={{
            borderRadius: "16px",
            p: 2.5,
            mb: 2,
            bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
          }}
        >
          <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 2 }}>
            <Typography sx={{ fontWeight: 700, fontSize: 18, color: "#2ca58d" }}>
              {detail.requisition_no}
            </Typography>
            <Chip
              label={cfg.label}
              size="small"
              sx={{
                fontWeight: 600,
                color: cfg.color,
                bgcolor: cfg.bg,
              }}
            />
          </Box>

          <Box sx={{ display: "flex", flexDirection: "column", gap: 1 }}>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>ผู้เบิก:</strong> {detail.requester_name}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>ตำแหน่ง:</strong> {detail.requester_position || "-"}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>สังกัด:</strong> {detail.requester_affiliation || "-"}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>วัตถุประสงค์:</strong> {detail.purpose_label}{detail.purpose_other ? ` (${detail.purpose_other})` : ""}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>คลัง:</strong> {detail.warehouse_name}</Typography>
            {detail.delivery_method_label && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>วิธีรับสินค้า:</strong> {detail.delivery_method_label}</Typography>
            )}
            {detail.billing_type && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>ประเภทใบเบิก:</strong>{" "}
                {detail.billing_type === "no_charge"
                  ? "ไม่หักค่าใช้จ่าย (No Charge)"
                  : "คิดค่าใช้จ่าย / หักเงินเดือน"}
              </Typography>
            )}
            {detail.payroll_deduction_status && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>สถานะหักเงินเดือน:</strong>{" "}
                {detail.payroll_deduction_status === "deducted"
                  ? "หักเงินเดือนแล้ว"
                  : detail.payroll_deduction_status === "pending_deduction"
                    ? "รอหักเงินเดือน"
                    : "ไม่หักเงินเดือน"}
              </Typography>
            )}
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>วันเบิก:</strong> {detail.requisition_date ?? detail.created_at}</Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor, opacity: 0.85 }}><strong>สร้างเมื่อ:</strong> {detail.created_at}</Typography>
          </Box>

          {(detail.status === "rejected" || detail.rejection_reason) && (
            <Alert severity="error" sx={{ mt: 2, borderRadius: "12px" }}>
              <AlertTitle sx={{ fontWeight: 700, fontSize: 14 }}>คำขอเบิกถูกปฏิเสธ</AlertTitle>
              <Typography sx={{ fontSize: 13 }}>
                {detail.rejection_reason || "ไม่ได้ระบุเหตุผล"}
              </Typography>
              {detail.rejected_at && (
                <Typography sx={{ fontSize: 12, mt: 0.5, opacity: 0.8 }}>
                  เมื่อ: {detail.rejected_at}
                </Typography>
              )}
            </Alert>
          )}

          {(detail.is_receipt_confirmed || detail.status === "completed") && (
            <Alert severity="success" sx={{ mt: 2, borderRadius: "12px" }}>
              <AlertTitle sx={{ fontWeight: 700, fontSize: 14 }}>ยืนยันได้รับสินค้าครบถ้วนแล้ว</AlertTitle>
              {(detail.receipt_confirmed_at || detail.received_at) && (
                <Typography sx={{ fontSize: 12 }}>
                  ยืนยันเมื่อ: {detail.receipt_confirmed_at || detail.received_at}
                </Typography>
              )}
            </Alert>
          )}

          {(detail.discrepancy_status || detail.discrepancy_type) && (
            <Alert
              severity={detail.discrepancy_status === "resolved" ? "info" : "warning"}
              sx={{ mt: 2, borderRadius: "12px" }}
            >
              <AlertTitle sx={{ fontWeight: 700, fontSize: 14 }}>
                {detail.discrepancy_status === "resolved"
                  ? "แก้ไขปัญหาการรับสินค้าแล้ว"
                  : "แจ้งปัญหาการรับสินค้า (รอคลังตรวจสอบ)"}
              </AlertTitle>
              <Typography sx={{ fontSize: 13, fontWeight: 600 }}>
                ประเภท:{" "}
                {detail.discrepancy_type_label ||
                  (detail.discrepancy_type === "wrong_item"
                    ? "ได้รับสินค้าผิดรายการ"
                    : detail.discrepancy_type === "both"
                      ? "ได้รับไม่ครบและไม่ตรงรายการ"
                      : "ได้รับสินค้าไม่ครบตามใบเบิก")}
              </Typography>
              {detail.discrepancy_notes && (
                <Typography sx={{ fontSize: 13, mt: 0.5 }}>
                  รายละเอียด: {detail.discrepancy_notes}
                </Typography>
              )}
              {detail.discrepancy_reported_at && (
                <Typography sx={{ fontSize: 12, mt: 0.5, opacity: 0.8 }}>
                  แจ้งเมื่อ: {detail.discrepancy_reported_at}
                  {detail.discrepancy_resolved_at ? ` • แก้ไขเมื่อ: ${detail.discrepancy_resolved_at}` : ""}
                </Typography>
              )}
            </Alert>
          )}

          {(canConfirmReceiptAction || canReportDiscrepancyAction) && (
            <Box sx={{ mt: 2, display: "flex", flexDirection: "column", gap: 1.25 }}>
              {canConfirmReceiptAction && (
                <Button
                  variant="contained"
                  fullWidth
                  startIcon={<CheckCircle />}
                  onClick={() => setConfirmReceiptOpen(true)}
                  disabled={confirmingReceipt || reportingDiscrepancy}
                  sx={{
                    py: 1.4,
                    borderRadius: "14px",
                    fontSize: 15,
                    fontWeight: 700,
                    bgcolor: "#2ca58d",
                    "&:hover": { bgcolor: "#248f7a" },
                  }}
                >
                  ยืนยันได้รับสินค้าครบถ้วน
                </Button>
              )}
              {canReportDiscrepancyAction && (
                <Button
                  variant="outlined"
                  fullWidth
                  color="error"
                  startIcon={<ReportProblem />}
                  onClick={() => setDiscrepancyOpen(true)}
                  disabled={confirmingReceipt || reportingDiscrepancy}
                  sx={{
                    py: 1.25,
                    borderRadius: "14px",
                    fontSize: 14,
                    fontWeight: 700,
                    borderWidth: 1.5,
                    "&:hover": { borderWidth: 1.5 },
                  }}
                >
                  แจ้งได้รับสินค้าไม่ครบ / ผิดรายการ
                </Button>
              )}
            </Box>
          )}

          {detail.signed_attachment_url && (
            <Box sx={{ mt: 2, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: 2, border: "1px solid rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: "#2ca58d" }}>เอกสารที่เซ็นแล้ว</Typography>
              <Box component="a" href={detail.signed_attachment_url} target="_blank" rel="noopener noreferrer" sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none" }}>
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>ดูไฟล์</Typography>
              </Box>
            </Box>
          )}

          {detail.received_attachment_url && (
            <Box sx={{ mt: 1.5, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: 2, border: "1px solid rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: "#2ca58d" }}>หลักฐานการรับสินค้า</Typography>
              <Box component="a" href={detail.received_attachment_url} target="_blank" rel="noopener noreferrer" sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none" }}>
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>ดูไฟล์</Typography>
              </Box>
            </Box>
          )}

          {canUploadSigned && (
            <Box sx={{ mt: 2, p: 2, bgcolor: "rgba(44,165,141,0.08)", borderRadius: 3, border: "2px dashed", borderColor: "rgba(44,165,141,0.3)" }}>
              <Typography sx={{ fontWeight: 600, fontSize: 15, mb: 1.5, color: labelColor }}>แนบเอกสารที่เซ็นแล้ว</Typography>
              <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 1.5 }}>
                อัปโหลดเอกสารที่เซ็นอนุมัติแล้ว (PDF, JPG, PNG สูงสุด 5MB)
              </Typography>
              <input
                type="file"
                ref={fileInputRef}
                onChange={handleFileSelect}
                accept=".pdf,.jpg,.jpeg,.png,image/*"
                capture="environment"
                hidden
              />
              {signedFile ? (
                <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, p: 1.5, bgcolor: isDark ? "rgba(10,35,66,0.5)" : "rgba(44,165,141,0.06)", borderRadius: 2, mb: 1.5, border: "1px solid rgba(44,165,141,0.2)" }}>
                  <InsertDriveFile sx={{ color: "#2ca58d", fontSize: 24 }} />
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }} noWrap>
                      {signedFile.name}
                    </Typography>
                    <Typography sx={{ fontSize: 12, color: secondaryColor }}>
                      {(signedFile.size / 1024).toFixed(1)} KB
                    </Typography>
                  </Box>
                  <IconButton
                    size="small"
                    onClick={() => { setSignedFile(null); fileInputRef.current!.value = ""; }}
                    sx={{ color: "#2ca58d" }}
                  >
                    <Close />
                  </IconButton>
                </Box>
              ) : (
                <Box
                  onClick={() => fileInputRef.current?.click()}
                  sx={{
                    py: 2,
                    border: "2px dashed",
                    borderColor: "rgba(44,165,141,0.3)",
                    borderRadius: 3,
                    textAlign: "center",
                    cursor: "pointer",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.08)", borderColor: "#2ca58d" },
                  }}
                >
                  <CameraAlt sx={{ fontSize: 36, color: "#2ca58d", mb: 0.5, opacity: 0.7 }} />
                  <Typography sx={{ fontSize: 14, color: secondaryColor }}>กดเพื่อถ่ายรูปหรือเลือกไฟล์</Typography>
                </Box>
              )}
              <Button
                variant="contained"
                fullWidth
                onClick={handleUploadSigned}
                disabled={!signedFile || uploading}
                sx={{ mt: 1.5, py: 1.5, borderRadius: 3, bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
              >
                {uploading ? (
                  <CircularProgress size={22} color="inherit" />
                ) : (
                  "อัปโหลดเอกสาร"
                )}
              </Button>
            </Box>
          )}

          {canDisburse && (
            <Button
              variant="contained"
              fullWidth
              startIcon={<LocalShipping />}
              onClick={() => setConfirmDisburseOpen(true)}
              sx={{ mt: 2, py: 1.5, borderRadius: 3, fontSize: 16, fontWeight: 700, bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
            >
              จ่ายสินค้า
            </Button>
          )}
        </Paper>

        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
          รายการสินค้า {detail.items?.length ? `(${detail.items.length} รายการ)` : ""}
        </Typography>
        <TableContainer
          component={Paper}
          elevation={0}
          sx={{
            mb: 2,
            borderRadius: "12px",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#ffffff",
            maxHeight: 320,
            overflow: "auto",
          }}
        >
          <Table size="small" stickyHeader>
            <TableHead>
              <TableRow sx={{ bgcolor: "rgba(44,165,141,0.12)" }}>
                <TableCell sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>
                  ลำดับ
                </TableCell>
                <TableCell sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>รหัส/รายการ</TableCell>
                <TableCell align="center" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>จำนวน</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>ราคา/หน่วย</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>รวม</TableCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {detail.items?.map((item: any, idx: number) => (
                <TableRow key={idx} sx={{ "&:hover": { bgcolor: "rgba(44,165,141,0.04)" } }}>
                  <TableCell sx={{ fontSize: 13, color: secondaryColor }}>{idx + 1}</TableCell>
                  <TableCell sx={{ fontSize: 13, color: labelColor }}>
                    {item.equipment_code} - {item.name}
                    {item.size ? ` (${item.size})` : ""}
                  </TableCell>
                  <TableCell align="center" sx={{ fontSize: 13, color: secondaryColor }}>{item.quantity} {item.unit}</TableCell>
                  <TableCell align="right" sx={{ fontSize: 13, color: secondaryColor }}>฿{formatCurrency(item.unit_price)}</TableCell>
                  <TableCell align="right" sx={{ fontSize: 13, color: labelColor }}>
                    ฿{formatCurrency(item.total_amount)}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
          <Box sx={{ p: 1.5, bgcolor: "rgba(44,165,141,0.08)", borderTop: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
            <Typography sx={{ fontWeight: 700, fontSize: 14, textAlign: "right", color: labelColor }}>
              รวมทั้งสิ้น: ฿{formatCurrency(detail.total_amount)}
            </Typography>
          </Box>
        </TableContainer>

        {(detail.disbursed_at || detail.received_at) && (
          <Paper elevation={0} sx={{ p: 2, borderRadius: "12px", bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
            {detail.disbursed_at && (
              <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 0.5 }}>
                <strong>ผู้อนุมัติจ่าย:</strong> {detail.disburser_name} ({detail.disbursed_at})
              </Typography>
            )}
            {detail.received_at && (
              <Typography sx={{ fontSize: 13, color: secondaryColor }}>
                <strong>ผู้รับวัสดุ:</strong> {detail.receiver_name} ({detail.received_at})
              </Typography>
            )}
          </Paper>
        )}
      </Box>

      <Dialog
        open={confirmDisburseOpen}
        onClose={() => !disbursing && setConfirmDisburseOpen(false)}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid rgba(44,165,141,0.2)",
          },
        }}
      >
        <DialogTitle sx={{ fontWeight: 700, color: labelColor }}>ยืนยันการจ่ายสินค้า</DialogTitle>
        <DialogContent>
          <Typography sx={{ color: secondaryColor, mb: 2 }}>
            เมื่อกดจ่ายสินค้าแล้วระบบจะบันทึกการจ่ายและหักสต็อก รายการจะเปลี่ยนเป็นสถานะ
            &quot;จ่ายแล้ว&quot; คุณต้องการดำเนินการต่อหรือไม่?
          </Typography>
          <Box sx={{ display: "flex", gap: 1.5, justifyContent: "flex-end" }}>
            <Button variant="outlined" onClick={() => setConfirmDisburseOpen(false)} disabled={disbursing} sx={{ borderColor: "#2ca58d", color: "#2ca58d", "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" } }}>
              ยกเลิก
            </Button>
            <Button
              variant="contained"
              startIcon={disbursing ? <CircularProgress size={18} color="inherit" /> : <CheckCircle />}
              onClick={handleDisburse}
              disabled={disbursing}
              sx={{ bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
            >
              ยืนยันจ่าย
            </Button>
          </Box>
        </DialogContent>
      </Dialog>

      {/* Confirm Receipt Dialog */}
      <Dialog
        open={confirmReceiptOpen}
        onClose={() => !confirmingReceipt && setConfirmReceiptOpen(false)}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid rgba(44,165,141,0.2)",
          },
        }}
      >
        <DialogTitle sx={{ fontWeight: 700, color: labelColor }}>
          ยืนยันได้รับสินค้าครบถ้วน
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ fontSize: 14, color: secondaryColor }}>
            คุณตรวจสอบรายการและจำนวนสินค้าตามใบเบิก <strong>{detail.requisition_no}</strong>{" "}
            ครบถ้วนถูกต้องแล้วใช่หรือไม่?
          </Typography>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2.5, gap: 1 }}>
          <Button
            variant="outlined"
            onClick={() => setConfirmReceiptOpen(false)}
            disabled={confirmingReceipt}
            sx={{ borderRadius: "10px", color: secondaryColor, borderColor: "divider" }}
          >
            ยกเลิก
          </Button>
          <Button
            variant="contained"
            startIcon={confirmingReceipt ? <CircularProgress size={16} color="inherit" /> : <CheckCircle />}
            onClick={handleConfirmReceipt}
            disabled={confirmingReceipt}
            sx={{ borderRadius: "10px", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
          >
            ยืนยันรับสินค้า
          </Button>
        </DialogActions>
      </Dialog>

      {/* Report Discrepancy Dialog */}
      <Dialog
        open={discrepancyOpen}
        onClose={() => !reportingDiscrepancy && setDiscrepancyOpen(false)}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
            border: "1px solid rgba(44,165,141,0.2)",
          },
        }}
      >
        <DialogTitle sx={{ fontWeight: 700, color: labelColor }}>
          แจ้งได้รับสินค้าไม่ครบ / ผิดรายการ
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 1.5 }}>
            เลือกประเภทปัญหาที่พบและระบุรายละเอียดเพื่อให้ฝ่ายคลังตรวจสอบแก้ไข
          </Typography>
          <RadioGroup
            value={discrepancyType}
            onChange={(e) => setDiscrepancyType(e.target.value as "shortage" | "wrong_item")}
            sx={{ mb: 1.5 }}
          >
            <FormControlLabel
              value="shortage"
              control={<Radio size="small" color="error" />}
              label={<Typography sx={{ fontSize: 14, color: labelColor }}>ได้รับสินค้าไม่ครบตามใบเบิก</Typography>}
            />
            <FormControlLabel
              value="wrong_item"
              control={<Radio size="small" color="error" />}
              label={<Typography sx={{ fontSize: 14, color: labelColor }}>ได้รับสินค้าผิดรายการ</Typography>}
            />
          </RadioGroup>
          <TextField
            label="รายละเอียดปัญหาที่พบ"
            placeholder="ระบุชื่อรายการ จำนวนที่ขาด หรือรายการที่ได้รับผิด"
            value={discrepancyNotes}
            onChange={(e) => setDiscrepancyNotes(e.target.value)}
            multiline
            rows={3}
            fullWidth
            required
            size="small"
          />
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2.5, gap: 1 }}>
          <Button
            variant="outlined"
            onClick={() => setDiscrepancyOpen(false)}
            disabled={reportingDiscrepancy}
            sx={{ borderRadius: "10px", color: secondaryColor, borderColor: "divider" }}
          >
            ยกเลิก
          </Button>
          <Button
            variant="contained"
            color="error"
            startIcon={reportingDiscrepancy ? <CircularProgress size={16} color="inherit" /> : <ReportProblem />}
            onClick={handleReportDiscrepancy}
            disabled={reportingDiscrepancy || !discrepancyNotes.trim()}
            sx={{ borderRadius: "10px" }}
          >
            ส่งแจ้งปัญหา
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default StockRequisitionDetail;
