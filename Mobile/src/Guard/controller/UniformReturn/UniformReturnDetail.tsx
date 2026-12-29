import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  Chip,
  Button,
  CircularProgress,
  Alert,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
} from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";

interface UniformReturnDetailData {
  id: number;
  return_no: string;
  item_name: string;
  item_code: string;
  item_size?: string | null;
  quantity: number;
  condition_status: string;
  rejection_reason?: string | null;
  original_price: number;
  refund_rate: number;
  refund_amount: number;
  approval_status: string;
  stage_label: string;
  employee_agreed?: boolean | null;
  sendback_reason?: string | null;
  finance_review_status?: string | null;
  finance_paid_amount?: number | null;
  item_return_status?: string | null;
  item_return_note?: string | null;
  notes?: string | null;
  photo_urls: string[];
  returned_at?: string | null;
  can_agree: boolean;
  can_resubmit: boolean;
  can_acknowledge_return: boolean;
}

const UniformReturnDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { t } = useWarehouseLang();

  const [loading, setLoading] = useState(true);
  const [busy, setBusy] = useState(false);
  const [detail, setDetail] = useState<UniformReturnDetailData | null>(null);
  const [confirmDeclineOpen, setConfirmDeclineOpen] = useState(false);

  const loadDetail = async () => {
    if (!id) return;
    try {
      setLoading(true);
      const res = await Get(`uniform-return/${id}`);
      if (res.data?.success) {
        setDetail(res.data.data);
      } else {
        AddAlert(res.data?.message || t("ไม่พบคำขอรับซื้อคืน", "Request not found"), "error");
      }
    } catch {
      AddAlert(t("โหลดรายละเอียดไม่สำเร็จ", "Failed to load details"), "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [id]);

  const handleAgreement = async (agreed: boolean) => {
    if (!id || busy) return;
    try {
      setBusy(true);
      setConfirmDeclineOpen(false);
      const res = await Post(`uniform-return/${id}/agreement`, { agreed });
      if (res.data?.success) {
        AddAlert(res.data.message || t("บันทึกผลเรียบร้อย", "Saved"), "success");
        setDetail(res.data.data);
      } else {
        AddAlert(res.data?.message || t("ดำเนินการไม่สำเร็จ", "Action failed"), "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || t("เกิดข้อผิดพลาด", "Error"), "error");
    } finally {
      setBusy(false);
    }
  };

  const handleAcknowledgeReturn = async () => {
    if (!id || busy) return;
    try {
      setBusy(true);
      const res = await Post(`uniform-return/${id}/acknowledge-return`, {});
      if (res.data?.success) {
        AddAlert(res.data.message || t("บันทึกการรับคืนชุดเรียบร้อย", "Return acknowledged"), "success");
        setDetail(res.data.data);
      } else {
        AddAlert(res.data?.message || t("ดำเนินการไม่สำเร็จ", "Action failed"), "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || t("เกิดข้อผิดพลาด", "Error"), "error");
    } finally {
      setBusy(false);
    }
  };

  return (
    <AppLayout title={detail?.return_no || t("รายละเอียดขายคืนชุด", "Buyback Detail")}>
      <Box sx={{ p: 2, pb: 8 }}>
        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : !detail ? (
          <Alert severity="error">{t("ไม่พบคำขอขายคืนชุด", "Buyback request not found")}</Alert>
        ) : (
          <Paper sx={{ p: 2.5, borderRadius: 2 }}>
            <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 2 }}>
              <Typography variant="h6" fontWeight={700}>
                {detail.return_no}
              </Typography>
              <Chip label={detail.stage_label} color="primary" size="small" />
            </Box>

            <Typography variant="body2" sx={{ mb: 0.5 }}>
              <strong>{t("รายการชุด", "Item")}:</strong> {detail.item_name}
              {detail.item_size ? ` (${detail.item_size})` : ""}
            </Typography>
            <Typography variant="body2" sx={{ mb: 0.5 }}>
              <strong>{t("จำนวน", "Quantity")}:</strong> {detail.quantity}
            </Typography>
            <Typography variant="body2" sx={{ mb: 1.5 }}>
              <strong>{t("วันที่ขอคืน", "Request Date")}:</strong> {detail.returned_at || "-"}
            </Typography>

            {detail.refund_amount > 0 && (
              <Alert severity="info" sx={{ mb: 2 }}>
                <Typography variant="body2" fontWeight={700}>
                  {t("ยอดเสนอรับซื้อคืน", "Offered Buyback Amount")}:{" "}
                  {detail.refund_amount.toLocaleString(undefined, { minimumFractionDigits: 2 })} {t("บาท", "THB")}
                </Typography>
              </Alert>
            )}

            {detail.sendback_reason && (
              <Alert severity="warning" sx={{ mb: 2 }}>
                <strong>{t("เหตุผลส่งกลับแก้ไข", "Sent Back Reason")}:</strong> {detail.sendback_reason}
              </Alert>
            )}

            {detail.rejection_reason && (
              <Alert severity="error" sx={{ mb: 2 }}>
                <strong>{t("เหตุผลไม่ผ่าน/ไม่อนุมัติ", "Rejection Reason")}:</strong> {detail.rejection_reason}
              </Alert>
            )}

            {detail.photo_urls && detail.photo_urls.length > 0 && (
              <Box sx={{ mb: 2 }}>
                <Typography variant="body2" fontWeight={600} sx={{ mb: 1 }}>
                  {t("รูปชุดที่แนบ", "Attached Photos")}
                </Typography>
                <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap" }}>
                  {detail.photo_urls.map((url, idx) => (
                    <a key={idx} href={url} target="_blank" rel="noreferrer">
                      <img
                        src={url}
                        alt={`photo-${idx + 1}`}
                        style={{ width: 72, height: 72, objectFit: "cover", borderRadius: 8 }}
                      />
                    </a>
                  ))}
                </Box>
              </Box>
            )}

            {detail.can_agree && (
              <Box sx={{ display: "flex", gap: 1.5, mt: 2 }}>
                <Button
                  variant="contained"
                  color="success"
                  fullWidth
                  disabled={busy}
                  onClick={() => handleAgreement(true)}
                >
                  {t("ตกลงขายคืน", "Agree to Sell Back")}
                </Button>
                <Button
                  variant="outlined"
                  color="error"
                  fullWidth
                  disabled={busy}
                  onClick={() => setConfirmDeclineOpen(true)}
                >
                  {t("ไม่ตกลงขายคืน", "Decline")}
                </Button>
              </Box>
            )}

            {detail.can_resubmit && (
              <Button
                variant="contained"
                fullWidth
                sx={{ mt: 2 }}
                onClick={() => navigate(`/driver/uniform-return/edit/${detail.id}`)}
              >
                {t("แก้ไขและส่งคำขอใหม่", "Edit & Resubmit")}
              </Button>
            )}

            {detail.can_acknowledge_return && (
              <Button
                variant="contained"
                color="success"
                fullWidth
                disabled={busy}
                sx={{ mt: 2 }}
                onClick={handleAcknowledgeReturn}
              >
                {t("ยืนยันได้รับชุดคืนและรับทราบเหตุผลแล้ว", "Confirm Uniform Returned")}
              </Button>
            )}
          </Paper>
        )}

        <Dialog open={confirmDeclineOpen} onClose={() => setConfirmDeclineOpen(false)}>
          <DialogTitle>{t("ยืนยันไม่ตกลงขายคืน", "Confirm Decline")}</DialogTitle>
          <DialogContent>
            <Typography variant="body2">
              {t("หากไม่ตกลงขายคืน คำขอจะถูกยกเลิกและคลังจะคืนชุดให้คุณ ต้องการดำเนินการต่อหรือไม่?", "If you decline, the request will be cancelled and the warehouse will return your uniform. Continue?")}
            </Typography>
          </DialogContent>
          <DialogActions>
            <Button onClick={() => setConfirmDeclineOpen(false)}>{t("ยกเลิก", "Cancel")}</Button>
            <Button color="error" variant="contained" onClick={() => handleAgreement(false)} disabled={busy}>
              {t("ยืนยันไม่ตกลง", "Confirm Decline")}
            </Button>
          </DialogActions>
        </Dialog>
      </Box>
    </AppLayout>
  );
};

export default UniformReturnDetail;
