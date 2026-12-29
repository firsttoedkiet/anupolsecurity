import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  MenuItem,
  Button,
  CircularProgress,
  Alert,
} from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";

interface EligibleItem {
  requisition_id: number;
  requisition_no: string;
  stock_item_id: number;
  item_name: string;
  quantity: number;
  original_price: number;
}

const UniformReturnForm = () => {
  const { id } = useParams<{ id?: string }>();
  const isResubmit = Boolean(id);
  const navigate = useNavigate();
  const { Get, PostForm } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { t } = useWarehouseLang();

  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [eligible, setEligible] = useState<EligibleItem[]>([]);
  const [selectedKey, setSelectedKey] = useState("");
  const [quantity, setQuantity] = useState(1);
  const [notes, setNotes] = useState("");
  const [photos, setPhotos] = useState<File[]>([]);
  const [sendbackReason, setSendbackReason] = useState<string | null>(null);
  const [itemLabel, setItemLabel] = useState("");

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        setLoading(true);
        if (isResubmit && id) {
          const res = await Get(`uniform-return/${id}`);
          if (active && res.data?.success) {
            const d = res.data.data;
            setQuantity(Number(d.quantity) || 1);
            setSendbackReason(d.sendback_reason || null);
            setItemLabel(`${d.item_name}${d.item_size ? ` (${d.item_size})` : ""}`);
          }
        } else {
          const res = await Get("uniform-return/eligible-items");
          if (active && res.data?.success) {
            setEligible(res.data.data || []);
          }
        }
      } catch {
        if (active) {
          AddAlert(t("โหลดข้อมูลไม่สำเร็จ", "Failed to load form data"), "error");
        }
      } finally {
        if (active) setLoading(false);
      }
    })();
    return () => {
      active = false;
    };
  }, [id, isResubmit]);

  const handlePhotoChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(e.target.files || []);
    if (files.length > 5) {
      AddAlert(t("แนบรูปชุดได้ไม่เกิน 5 รูป", "Maximum 5 photos allowed"), "warning");
      setPhotos(files.slice(0, 5));
      return;
    }
    setPhotos(files);
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (submitting) return;

    if (!isResubmit && !selectedKey) {
      AddAlert(t("กรุณาเลือกชุดที่จะขายคืน", "Please select a uniform item"), "warning");
      return;
    }

    const fd = new FormData();
    if (!isResubmit) {
      const [reqId, itemId] = selectedKey.split(":");
      fd.append("source_requisition_id", reqId);
      fd.append("stock_item_id", itemId);
    }
    fd.append("quantity", String(Math.max(1, quantity)));
    if (notes.trim()) fd.append("notes", notes.trim());
    photos.forEach((f) => fd.append("photos[]", f));

    try {
      setSubmitting(true);
      const url = isResubmit && id ? `uniform-return/${id}/resubmit` : "uniform-return";
      const res = await PostForm(url, fd);
      if (res.data?.success) {
        AddAlert(
          res.data.message || t("ส่งคำขอเรียบร้อยแล้ว", "Request submitted"),
          "success"
        );
        navigate(`/driver/uniform-return/${res.data.data?.id || id}`, { replace: true });
      } else {
        AddAlert(res.data?.message || t("บันทึกไม่สำเร็จ", "Submission failed"), "error");
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || t("เกิดข้อผิดพลาดในการส่งคำขอ", "Error submitting request");
      AddAlert(msg, "error");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AppLayout title={isResubmit ? t("แก้ไขและส่งคำขอขายคืนใหม่", "Edit & Resubmit Buyback") : t("ขอขายคืนชุด", "Request Uniform Buyback")}>
      <Box sx={{ p: 2, pb: 8 }}>
        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : (
          <Paper sx={{ p: 2.5, borderRadius: 2 }}>
            {sendbackReason && (
              <Alert severity="warning" sx={{ mb: 2 }}>
                {t("เหตุผลที่ส่งกลับ", "Sent back reason")}: {sendbackReason}
              </Alert>
            )}

            {!isResubmit && eligible.length === 0 ? (
              <Typography color="text.secondary">
                {t("ไม่พบชุดที่คุณเคยเบิกในระบบ กรุณาติดต่อฝ่ายคลัง", "No eligible uniforms found in your requisition history")}
              </Typography>
            ) : (
              <form onSubmit={handleSubmit}>
                {isResubmit ? (
                  <TextField
                    fullWidth
                    label={t("รายการชุด", "Uniform Item")}
                    value={itemLabel}
                    disabled
                    sx={{ mb: 2 }}
                  />
                ) : (
                  <TextField
                    select
                    fullWidth
                    required
                    label={t("ชุดที่จะขายคืน", "Uniform to Sell Back")}
                    value={selectedKey}
                    onChange={(e) => setSelectedKey(e.target.value)}
                    sx={{ mb: 2 }}
                  >
                    {eligible.map((row) => {
                      const key = `${row.requisition_id}:${row.stock_item_id}`;
                      return (
                        <MenuItem key={key} value={key}>
                          {row.item_name} — {row.requisition_no} ({t("เบิก", "Issued")} {row.quantity})
                        </MenuItem>
                      );
                    })}
                  </TextField>
                )}

                <TextField
                  fullWidth
                  required
                  type="number"
                  label={t("จำนวนที่คืน", "Quantity")}
                  inputProps={{ min: 1 }}
                  value={quantity}
                  onChange={(e) => setQuantity(Math.max(1, Number(e.target.value) || 1))}
                  sx={{ mb: 2 }}
                />

                <TextField
                  fullWidth
                  multiline
                  rows={2}
                  label={t("หมายเหตุ", "Notes")}
                  value={notes}
                  onChange={(e) => setNotes(e.target.value)}
                  sx={{ mb: 2 }}
                />

                <Box sx={{ mb: 2.5 }}>
                  <Typography variant="body2" fontWeight={600} sx={{ mb: 0.5 }}>
                    {t("แนบรูปชุด (ไม่บังคับ สูงสุด 5 รูป)", "Attach Uniform Photos (Optional, max 5)")}
                  </Typography>
                  <input
                    type="file"
                    accept="image/jpeg,image/png,image/webp"
                    multiple
                    onChange={handlePhotoChange}
                  />
                  {photos.length > 0 && (
                    <Typography variant="caption" display="block" color="text.secondary" sx={{ mt: 0.5 }}>
                      {t("เลือกแล้ว", "Selected")}: {photos.length} {t("รูป", "photo(s)")}
                    </Typography>
                  )}
                </Box>

                <Box sx={{ display: "flex", gap: 1.5 }}>
                  <Button variant="outlined" fullWidth onClick={() => navigate(-1)} disabled={submitting}>
                    {t("ยกเลิก", "Cancel")}
                  </Button>
                  <Button type="submit" variant="contained" fullWidth disabled={submitting}>
                    {submitting
                      ? t("กำลังส่ง...", "Submitting...")
                      : isResubmit
                        ? t("ส่งคำขอใหม่ให้คลังตรวจ", "Resubmit for Inspection")
                        : t("ส่งคำขอขายคืน", "Submit Request")}
                  </Button>
                </Box>
              </form>
            )}
          </Paper>
        )}
      </Box>
    </AppLayout>
  );
};

export default UniformReturnForm;
