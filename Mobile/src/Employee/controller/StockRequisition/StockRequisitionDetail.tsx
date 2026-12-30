import { useState, useEffect, useContext } from "react";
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
  LocalShipping,
  CheckCircle,
  ReportProblem,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import ApplicantSignaturePad from "@/components/leave/ApplicantSignaturePad";
import { useWarehouseLang } from "@/utils/warehouseI18n";
import { formatMoney } from "../../../utils/formatMoney";

const getStatusMap = (t: (th: string, en: string) => string): Record<string, { label: string; color: string; bg: string }> => ({
  draft: { label: t("แบบร่าง", "Draft"), color: "#757575", bg: "#e0e0e0" },
  pending: { label: t("รออนุมัติ", "Waiting for Approval"), color: "#ed6c02", bg: "#fff3e0" },
  submitted: { label: t("รออนุมัติ", "Waiting for Approval"), color: "#e65100", bg: "#fff3e0" },
  pending_executive_approval: { label: t("รอผู้บริหารอนุมัติ", "Waiting for Boss Approval"), color: "#0277bd", bg: "#e1f5fe" },
  approved: { label: t("อนุมัติแล้ว", "Approved"), color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  partially_disbursed: { label: t("จ่ายบางส่วนแล้ว", "Partially Handed Out"), color: "#0288d1", bg: "#e1f5fe" },
  disbursed: { label: t("จัดส่งสินค้าแล้ว", "Delivered"), color: "#7b1fa2", bg: "#f3e5f5" },
  completed: { label: t("จัดส่งสินค้าสำเร็จ", "Delivery Completed"), color: "#2ca58d", bg: "rgba(44,165,141,0.15)" },
  rejected: { label: t("ไม่อนุมัติ", "Rejected"), color: "#c62828", bg: "#ffebee" },
});

const StockRequisitionDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { lang, setLang, t } = useWarehouseLang();

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<any>(null);
  const [approving, setApproving] = useState(false);
  const [approvalNote, setApprovalNote] = useState("");
  const [disbursing, setDisbursing] = useState(false);
  const [signature, setSignature] = useState("");
  const [confirmDisburseOpen, setConfirmDisburseOpen] = useState(false);
  const [deliveryMethod, setDeliveryMethod] = useState("");
  const [confirmReceiptOpen, setConfirmReceiptOpen] = useState(false);
  const [confirmingReceipt, setConfirmingReceipt] = useState(false);
  const [discrepancyOpen, setDiscrepancyOpen] = useState(false);
  const [discrepancyType, setDiscrepancyType] = useState<"shortage" | "wrong_item">("shortage");
  const [discrepancyNotes, setDiscrepancyNotes] = useState("");
  const [receivedQty, setReceivedQty] = useState<Record<string, string>>({});
  const [reportingDiscrepancy, setReportingDiscrepancy] = useState(false);

  const loadDetail = async () => {
    if (!id) return;
    try {
      setLoading(true);
      const res = await Get(`stock-requisition/manager/${id}`);
      if (res.data.success) {
        setDetail(res.data.data);
      } else {
        AddAlert(t("ไม่พบข้อมูลใบเบิก", "Request not found"), "error");
        navigate("/stock-requisition-management");
      }
    } catch (error) {
      AddAlert(t("โหลดข้อมูลไม่สำเร็จ", "Could not load details"), "error");
      navigate("/stock-requisition-management");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [id]);

  const handleApprove = async () => {
    if (!id) return;
    try {
      setApproving(true);
      const res = await Post(`stock-requisition/manager/${id}/approve`, { signature: signature || null, approval_note: approvalNote.trim() || null });
      if (res.data.success) {
        AddAlert(res.data.message || t("อนุมัติใบเบิกแล้ว", "Request approved"), "success");
        setDetail(res.data.data);
        setSignature("");
        setApprovalNote("");
      } else {
        AddAlert(res.data.message || t("อนุมัติไม่สำเร็จ", "Approval failed"), "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("เกิดข้อผิดพลาด", "Something went wrong"), "error");
    } finally {
      setApproving(false);
    }
  };

  const handleDisburse = async () => {
    if (!id) return;
    try {
      setDisbursing(true);
      const res = await Post(`stock-requisition/manager/${id}/disburse`, { delivery_method: deliveryMethod || detail?.delivery_method });
      if (res.data.success) {
        AddAlert(t("จ่ายของเรียบร้อยแล้ว", "Items handed out"), "success");
        setDetail(res.data.data);
        setConfirmDisburseOpen(false);
      } else {
        AddAlert(res.data.message || t("ทำรายการไม่สำเร็จ", "Action failed"), "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("เกิดข้อผิดพลาด", "Something went wrong"), "error");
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
        AddAlert(t("ยืนยันรับของครบเรียบร้อย", "Confirmed all items received"), "success");
        setDetail(res.data.data);
        setConfirmReceiptOpen(false);
        await loadDetail();
      } else {
        AddAlert(res.data.message || t("ยืนยันรับของไม่สำเร็จ", "Could not confirm receipt"), "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("เกิดข้อผิดพลาดในการยืนยันรับของ", "Could not confirm receipt"), "error");
    } finally {
      setConfirmingReceipt(false);
    }
  };

  const issuedItems: any[] = (detail?.items ?? []).filter((item: any) => item.disbursed_qty > 0);

  const handleReportDiscrepancy = async () => {
    if (!id) return;
    const trimmedNotes = discrepancyNotes.trim();
    if (!trimmedNotes) {
      AddAlert(t("กรุณาบอกว่าของขาดหรือได้ผิดชิ้น", "Please tell us what is missing or wrong"), "error");
      return;
    }
    const received: Record<string, number> = {};
    for (const item of issuedItems) {
      const raw = receivedQty[item.id] ?? String(item.disbursed_qty);
      const qty = Number(raw);
      if (raw === "" || !Number.isInteger(qty) || qty < 0 || qty > item.disbursed_qty) {
        AddAlert(t("กรุณาตรวจจำนวนที่ได้รับ", "Please check the received quantities"), "error");
        return;
      }
      received[item.id] = qty;
    }
    try {
      setReportingDiscrepancy(true);
      const res = await Post(`stock-requisition/manager/${id}/report-discrepancy`, {
        discrepancy_type: discrepancyType,
        discrepancy_notes: trimmedNotes,
        received_qty: received,
      });
      if (res.data.success) {
        AddAlert(t("ส่งแจ้งปัญหาเรียบร้อยแล้ว", "Problem report sent"), "success");
        setDetail(res.data.data);
        setDiscrepancyOpen(false);
        setDiscrepancyNotes("");
        setReceivedQty({});
        setDiscrepancyType("shortage");
        await loadDetail();
      } else {
        AddAlert(res.data.message || t("ส่งแจ้งปัญหาไม่สำเร็จ", "Could not send report"), "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("เกิดข้อผิดพลาดในการแจ้งปัญหา", "Could not send report"), "error");
    } finally {
      setReportingDiscrepancy(false);
    }
  };

  const canApprove = detail?.can_approve === true;
  const canDisburse = detail?.can_disburse === true;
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

  const statusConfig = getStatusMap(t);
  const getStatusConfig = (status: string) =>
    statusConfig[status] || { label: status, color: "#757575", bg: "#e0e0e0" };

  const isDarkLoading = theme.palette.mode === "dark";

  if (loading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title={t("รายละเอียดใบเบิก", "Request Details")}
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
      title={t("รายละเอียดใบเบิก", "Request Details")}
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 1,
        px: 0,
        pb: 14,
        overflowY: "auto",
      }}
    >
      <Box sx={{ px: 2 }}>
        <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 1 }}>
          <Box sx={{ display: "inline-flex", bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(10,35,66,0.06)", borderRadius: "99px", p: "2px", border: "1px solid rgba(44,165,141,0.25)" }}>
            {(["th", "en"] as const).map((code) => (
              <Box
                key={code}
                component="button"
                type="button"
                onClick={() => setLang(code)}
                sx={{
                  border: "none",
                  cursor: "pointer",
                  px: 1.25,
                  py: 0.35,
                  borderRadius: "99px",
                  fontSize: 11,
                  fontWeight: 700,
                  bgcolor: lang === code ? "#2ca58d" : "transparent",
                  color: lang === code ? "#fff" : secondaryColor,
                  transition: "all 0.15s ease",
                }}
              >
                {code.toUpperCase()}
              </Box>
            ))}
          </Box>
        </Box>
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
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("ผู้เบิก:", "Requested by:")}</strong> {detail.requester_name}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("ตำแหน่ง:", "Role:")}</strong> {detail.requester_position || "-"}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("สังกัด:", "Team / Site:")}</strong> {detail.requester_affiliation || "-"}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("จุดประสงค์:", "Reason:")}</strong> {detail.purpose_label}{detail.purpose_other ? ` (${detail.purpose_other})` : ""}</Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("คลัง:", "Warehouse:")}</strong> {detail.warehouse_name}</Typography>
            {detail.delivery_method_label && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("วิธีรับของ:", "Delivery:")}</strong> {detail.delivery_method_label}</Typography>
            )}
            {detail.billing_type && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>{t("ประเภทใบเบิก:", "Charge Type:")}</strong>{" "}
                {detail.billing_type === "no_charge"
                  ? t("ไม่คิดค่าใช้จ่าย", "No Charge")
                  : t("คิดค่าใช้จ่าย", "Chargeable")}
              </Typography>
            )}
            {detail.contract && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>{t("สัญญา:", "Contract:")}</strong> {detail.contract.contract_no} {detail.contract.employer_company_name}
              </Typography>
            )}
            {detail.payment_method_label && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>{t("วิธีชำระเงิน:", "Payment:")}</strong> {detail.payment_method_label}
                {detail.payment_method === "cash" && ` (${detail.cash_payment_status === "paid" ? t("ชำระแล้ว", "Paid") : t("ยังไม่ชำระ", "Not paid yet")})`}
              </Typography>
            )}
            {detail.payment_method !== "cash" && detail.payroll_deduction_status && (
              <Typography sx={{ fontSize: 14, color: secondaryColor }}>
                <strong>{t("สถานะหักเงินเดือน:", "Salary Deduction:")}</strong>{" "}
                {detail.payroll_deduction_status === "deducted"
                  ? t("หักเงินเดือน", "Deducted")
                  : detail.payroll_deduction_status === "pending_deduction"
                    ? t("ยังไม่หักเงินเดือน", "Not Deducted Yet")
                    : "-"}
              </Typography>
            )}
            <Typography sx={{ fontSize: 14, color: secondaryColor }}><strong>{t("วันเบิก:", "Request Date:")}</strong> {detail.requisition_date ?? detail.created_at}</Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor, opacity: 0.85 }}><strong>{t("สร้างเมื่อ:", "Created:")}</strong> {detail.created_at}</Typography>
          </Box>

          {(detail.status === "rejected" || detail.rejection_reason) && (
            <Alert severity="error" sx={{ mt: 2, borderRadius: "12px" }}>
              <AlertTitle sx={{ fontWeight: 700, fontSize: 14 }}>{t("ใบเบิกนี้ไม่อนุมัติ", "Request Rejected")}</AlertTitle>
              <Typography sx={{ fontSize: 13 }}>
                {detail.rejection_reason || t("ไม่ได้ระบุเหตุผล", "No reason given")}
              </Typography>
              {detail.rejected_at && (
                <Typography sx={{ fontSize: 12, mt: 0.5, opacity: 0.8 }}>
                  {t("เมื่อ:", "When:")} {detail.rejected_at}
                </Typography>
              )}
            </Alert>
          )}

          {(detail.is_receipt_confirmed || detail.status === "completed") && (
            <Alert severity="success" sx={{ mt: 2, borderRadius: "12px" }}>
              <AlertTitle sx={{ fontWeight: 700, fontSize: 14 }}>{t("ยืนยันรับของครบแล้ว", "All Items Confirmed Received")}</AlertTitle>
              {(detail.receipt_confirmed_at || detail.received_at) && (
                <Typography sx={{ fontSize: 12 }}>
                  {t("ยืนยันเมื่อ:", "Confirmed:")} {detail.receipt_confirmed_at || detail.received_at}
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
                  ? t("แก้ไขปัญหาเรียบร้อยแล้ว", "Problem Resolved")
                  : t("แจ้งของไม่ครบ / ไม่ตรง (รอคลังตรวจสอบ)", "Reported Missing / Wrong Items (Checking)")}
              </AlertTitle>
              <Typography sx={{ fontSize: 13, fontWeight: 600 }}>
                {t("ปัญหาที่แจ้ง:", "Issue:")}{" "}
                {detail.discrepancy_type_label ||
                  (detail.discrepancy_type === "wrong_item"
                    ? t("ได้ของผิดชิ้น", "Wrong item received")
                    : detail.discrepancy_type === "both"
                      ? t("ได้ของไม่ครบและผิดชิ้น", "Missing and wrong items")
                      : t("ได้ของไม่ครบตามใบเบิก", "Missing items"))}
              </Typography>
              {detail.discrepancy_check_note && (
                <Typography sx={{ fontSize: 13, mt: 0.5 }}>
                  {t("ผลที่คลังตรวจ:", "Warehouse check:")} {detail.discrepancy_check_note}
                </Typography>
              )}
              {detail.discrepancy_notes && (
                <Typography sx={{ fontSize: 13, mt: 0.5 }}>
                  {t("รายละเอียด:", "Details:")} {detail.discrepancy_notes}
                </Typography>
              )}
              {detail.discrepancy_reported_at && (
                <Typography sx={{ fontSize: 12, mt: 0.5, opacity: 0.8 }}>
                  {t("แจ้งเมื่อ:", "Reported:")} {detail.discrepancy_reported_at}
                  {detail.discrepancy_resolved_at ? ` • ${t("แก้ไขเมื่อ:", "Resolved:")} ${detail.discrepancy_resolved_at}` : ""}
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
                  {t("ยืนยันรับของครบ", "Confirm All Received")}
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
                  {t("แจ้งของไม่ครบ/ไม่ตรง", "Report Missing/Wrong Items")}
                </Button>
              )}
            </Box>
          )}

          {detail.signed_attachment_url && (
            <Box sx={{ mt: 2, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: 2, border: "1px solid rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: "#2ca58d" }}>{t("เอกสารที่เซ็นแล้ว", "Signed Form")}</Typography>
              <Box component="a" href={detail.signed_attachment_url} target="_blank" rel="noopener noreferrer" sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none" }}>
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>{t("ดูไฟล์", "View File")}</Typography>
              </Box>
            </Box>
          )}

          {detail.received_attachment_url && (
            <Box sx={{ mt: 1.5, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: 2, border: "1px solid rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: "#2ca58d" }}>{t("หลักฐานการรับของ", "Receipt Photo / File")}</Typography>
              <Box component="a" href={detail.received_attachment_url} target="_blank" rel="noopener noreferrer" sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none" }}>
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>{t("ดูไฟล์", "View File")}</Typography>
              </Box>
            </Box>
          )}

          {canApprove && (
            <Box sx={{ mt: 2, p: 2, bgcolor: "rgba(44,165,141,0.08)", borderRadius: 3, border: "1px solid rgba(44,165,141,0.3)" }}>
              <Typography sx={{ fontWeight: 600, fontSize: 15, mb: 1.5, color: labelColor }}>{detail.approval_stage === "staff" ? t("เจ้าหน้าที่คลังตรวจใบเบิก", "Warehouse Staff Check") : t("อนุมัติใบเบิก", "Approve Request")}</Typography>
              <TextField
                fullWidth
                multiline
                minRows={2}
                label={t("หมายเหตุ (ไม่บังคับ)", "Note (optional)")}
                value={approvalNote}
                onChange={(e) => setApprovalNote(e.target.value)}
                inputProps={{ maxLength: 2000 }}
                sx={{ mb: 1.5 }}
              />
              <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 0.5 }}>{t("ลายเซ็น (ไม่บังคับ) ถ้าไม่เซ็น ระบบใช้ลายเซ็นที่ตั้งไว้ หรือใช้ชื่อของคุณแทน", "Signature (optional). If left blank, your saved signature or your name is used.")}</Typography>
              <ApplicantSignaturePad value={signature} onChange={setSignature} />
              <Button
                variant="contained"
                fullWidth
                onClick={handleApprove}
                disabled={approving}
                sx={{ mt: 1.5, py: 1.5, borderRadius: 3, bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
              >
                {approving ? <CircularProgress size={22} color="inherit" /> : t("อนุมัติ", "Approve")}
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
              {t("จ่ายของ", "Hand Out Items")}
            </Button>
          )}
        </Paper>

        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
          {t("รายการของที่เบิก", "Items")} {detail.items?.length ? `(${detail.items.length} ${t("รายการ", "items")})` : ""}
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
                  {t("#", "#")}
                </TableCell>
                <TableCell sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>{t("รหัส/รายการ", "Item")}</TableCell>
                <TableCell align="center" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>{t("จำนวน", "Qty")}</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>{t("ราคา/ชิ้น", "Price")}</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>{t("รวม", "Total")}</TableCell>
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
                  <TableCell align="right" sx={{ fontSize: 13, color: secondaryColor }}>฿{formatMoney(item.unit_price)}</TableCell>
                  <TableCell align="right" sx={{ fontSize: 13, color: labelColor }}>
                    ฿{formatMoney(item.total_amount)}
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
          <Box sx={{ p: 1.5, bgcolor: "rgba(44,165,141,0.08)", borderTop: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
            <Typography sx={{ fontWeight: 700, fontSize: 14, textAlign: "right", color: labelColor }}>
              {t("รวมทั้งหมด:", "Grand Total:")} ฿{formatMoney(detail.total_amount)}
            </Typography>
          </Box>
        </TableContainer>

        {(detail.disbursed_at || detail.received_at) && (
          <Paper elevation={0} sx={{ p: 2, borderRadius: "12px", bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
            {detail.disbursed_at && (
              <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 0.5 }}>
                <strong>{t("คนจ่ายของ:", "Handed out by:")}</strong> {detail.disburser_name} ({detail.disbursed_at})
              </Typography>
            )}
            {detail.received_at && (
              <Typography sx={{ fontSize: 13, color: secondaryColor }}>
                <strong>{t("คนรับของ:", "Received by:")}</strong> {detail.receiver_name} ({detail.received_at})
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
        <DialogTitle sx={{ fontWeight: 700, color: labelColor }}>{t("ยืนยันจ่ายของ", "Confirm Hand Out")}</DialogTitle>
        <DialogContent>
          <Typography sx={{ color: secondaryColor, mb: 2 }}>
            {t(
              'ระบบจะบันทึกว่าจ่ายของแล้วและตัดสต็อก สถานะจะเปลี่ยนเป็น "จัดส่งสินค้าแล้ว" ต้องการทำต่อไหม?',
              'This will save the hand out and update stock. Status will change to "Delivered". Continue?'
            )}
          </Typography>
          <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>{t("ช่องทางจัดส่ง", "Delivery method")}</Typography>
          <RadioGroup
            value={deliveryMethod || detail.delivery_method || ""}
            onChange={(e) => setDeliveryMethod(e.target.value)}
            sx={{ mb: 1.5 }}
          >
            {[
              ["office", t("รับที่ออฟฟิศ", "Pick up at office")],
              ["post", t("ส่งไปรษณีย์", "Post")],
              ["courier", t("ฝากส่ง / พนักงานส่งของ", "Courier")],
            ].map(([value, label]) => (
              <FormControlLabel
                key={value}
                value={value}
                control={<Radio size="small" />}
                label={<Typography sx={{ fontSize: 14, color: labelColor }}>{label}</Typography>}
              />
            ))}
          </RadioGroup>
          <Box sx={{ display: "flex", gap: 1.5, justifyContent: "flex-end" }}>
            <Button variant="outlined" onClick={() => setConfirmDisburseOpen(false)} disabled={disbursing} sx={{ borderColor: "#2ca58d", color: "#2ca58d", "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" } }}>
              {t("ยกเลิก", "Cancel")}
            </Button>
            <Button
              variant="contained"
              startIcon={disbursing ? <CircularProgress size={18} color="inherit" /> : <CheckCircle />}
              onClick={handleDisburse}
              disabled={disbursing || !(deliveryMethod || detail.delivery_method)}
              sx={{ bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
            >
              {t("ยืนยันจ่ายของ", "Confirm")}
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
          {t("ยืนยันรับของครบ", "Confirm All Received")}
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ fontSize: 14, color: secondaryColor }}>
            {lang === "en" ? (
              <>Have you checked that all items for request <strong>{detail.requisition_no}</strong> are correct and complete?</>
            ) : (
              <>คุณตรวจสอบรายการและจำนวนของตามใบเบิก <strong>{detail.requisition_no}</strong> ครบถ้วนถูกต้องแล้วใช่ไหม?</>
            )}
          </Typography>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2.5, gap: 1 }}>
          <Button
            variant="outlined"
            onClick={() => setConfirmReceiptOpen(false)}
            disabled={confirmingReceipt}
            sx={{ borderRadius: "10px", color: secondaryColor, borderColor: "divider" }}
          >
            {t("ยกเลิก", "Cancel")}
          </Button>
          <Button
            variant="contained"
            startIcon={confirmingReceipt ? <CircularProgress size={16} color="inherit" /> : <CheckCircle />}
            onClick={handleConfirmReceipt}
            disabled={confirmingReceipt}
            sx={{ borderRadius: "10px", bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
          >
            {t("ยืนยันรับของครบ", "Confirm")}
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
          {t("แจ้งของไม่ครบ/ไม่ตรง", "Report Missing/Wrong Items")}
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 1.5 }}>
            {t("เลือกปัญหาที่พบและเขียนรายละเอียดเพื่อให้คลังช่วยตรวจสอบ", "Pick the problem and describe it so the warehouse team can fix it.")}
          </Typography>
          <RadioGroup
            value={discrepancyType}
            onChange={(e) => setDiscrepancyType(e.target.value as "shortage" | "wrong_item")}
            sx={{ mb: 1.5 }}
          >
            <FormControlLabel
              value="shortage"
              control={<Radio size="small" color="error" />}
              label={<Typography sx={{ fontSize: 14, color: labelColor }}>{t("ได้ของไม่ครบตามใบเบิก", "Missing items")}</Typography>}
            />
            <FormControlLabel
              value="wrong_item"
              control={<Radio size="small" color="error" />}
              label={<Typography sx={{ fontSize: 14, color: labelColor }}>{t("ได้ของผิดชิ้น", "Wrong item received")}</Typography>}
            />
          </RadioGroup>
          {issuedItems.map((item) => (
            <TextField
              key={item.id}
              label={`${item.name ?? "-"}${item.size ? ` (${item.size})` : ""}`}
              helperText={t(`คลังจ่าย ${item.disbursed_qty} ${item.unit} กรอกจำนวนที่ได้รับถูกต้อง`, `Issued ${item.disbursed_qty}. Enter how many you received correctly.`)}
              type="number"
              value={receivedQty[item.id] ?? String(item.disbursed_qty)}
              onChange={(e) => setReceivedQty((prev) => ({ ...prev, [item.id]: e.target.value }))}
              inputProps={{ min: 0, max: item.disbursed_qty, inputMode: "numeric" }}
              fullWidth
              size="small"
              sx={{ mb: 1.5 }}
            />
          ))}
          <TextField
            label={t("รายละเอียดปัญหา", "What went wrong?")}
            placeholder={t("เช่น ชื่อของ จำนวนที่ขาด หรือของที่ได้ผิด", "e.g. item name, how many are missing, or what was sent instead")}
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
            {t("ยกเลิก", "Cancel")}
          </Button>
          <Button
            variant="contained"
            color="error"
            startIcon={reportingDiscrepancy ? <CircularProgress size={16} color="inherit" /> : <ReportProblem />}
            onClick={handleReportDiscrepancy}
            disabled={reportingDiscrepancy || !discrepancyNotes.trim()}
            sx={{ borderRadius: "10px" }}
          >
            {t("ส่งแจ้งปัญหา", "Send Report")}
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default StockRequisitionDetail;
