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
  useTheme,
} from "@mui/material";
import { AttachFile, CameraAlt, InsertDriveFile, Close, CheckCircle } from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const statusConfig: Record<string, { label: string; color: string; bg: string }> = {
  draft: { label: "แบบร่าง", color: "#757575", bg: "#e0e0e0" },
  submitted: { label: "รอเอกสารแนบ", color: "#e65100", bg: "#fff3e0" },
  approved: { label: "อนุมัติแล้ว", color: "#1565c0", bg: "#e3f2fd" },
  disbursed: { label: "จ่ายแล้ว", color: "#7b1fa2", bg: "#f3e5f5" },
  completed: { label: "รับแล้ว", color: "#2e7d32", bg: "#e8f5e9" },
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
  const [receiving, setReceiving] = useState(false);
  const [receiptFile, setReceiptFile] = useState<File | null>(null);

  const loadDetail = async () => {
    if (!id) return;
    try {
      setLoading(true);
      const res = await Get(`stock-requisition/${id}`);
      if (res.data.success) {
        setDetail(res.data.data);
      } else {
        AddAlert("ไม่พบข้อมูล", "error");
        navigate("/driver/stock-requisition/history");
      }
    } catch (error) {
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      navigate("/driver/stock-requisition/history");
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
      setReceiptFile(file);
    }
  };

  const handleUploadReceived = async () => {
    if (!id || !receiptFile) {
      AddAlert("กรุณาเลือกรูปหรือไฟล์", "error");
      return;
    }
    try {
      setUploading(true);
      const fd = new FormData();
      fd.append("received_attachment", receiptFile);
      const res = await PostForm(`stock-requisition/${id}/upload-received`, fd);
      if (res.data.success) {
        AddAlert("แนบหลักฐานการรับสินค้าเรียบร้อย", "success");
        setDetail(res.data.data);
        setReceiptFile(null);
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

  const handleReceive = async () => {
    if (!id) return;
    try {
      setReceiving(true);
      const res = await Post(`stock-requisition/${id}/receive`, {});
      if (res.data.success) {
        AddAlert("บันทึกการรับสินค้าเรียบร้อย", "success");
        setDetail(res.data.data);
      } else {
        AddAlert(res.data.message || "ไม่สำเร็จ", "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setReceiving(false);
    }
  };

  const canUploadReceipt = detail?.status === "disbursed" && !detail?.received_attachment_url;
  const canConfirmReceive = detail?.status === "disbursed" && detail?.received_attachment_url;

  const getStatusConfig = (status: string) =>
    statusConfig[status] || { label: status, color: "#757575", bg: "#e0e0e0" };

  if (loading) {
    return (
      <AppLayout showLogo={false} showHeader={true} showBackButton={true} onBackClick={() => navigate(-1)} title="รายละเอียดใบเบิก">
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
  const secondaryColor = isDark ? "rgba(255,255,255,0.8)" : "#0a2342";

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title="รายละเอียดใบเบิก"
      containerSx={{
        backgroundColor: isDark ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        overflowY: "auto",
        justifyContent: "flex-start",
        alignItems: "stretch",
      }}
    >
      <Box sx={{ px: 2 }}>
        <Paper
          elevation={0}
          sx={{
            borderRadius: "16px",
            p: 2.5,
            mb: 2,
            bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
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
                borderRadius: "10px",
              }}
            />
          </Box>

          <Box sx={{ display: "flex", flexDirection: "column", gap: 1 }}>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>ผู้เบิก:</strong> {detail.requester_name}
            </Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>ตำแหน่ง:</strong> {detail.requester_position || "-"}
            </Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>สังกัด:</strong> {detail.requester_affiliation || "-"}
            </Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>วัตถุประสงค์:</strong> {detail.purpose_label}
              {detail.purpose_other ? ` (${detail.purpose_other})` : ""}
            </Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>คลัง:</strong> {detail.warehouse_name}
            </Typography>
            <Typography sx={{ fontSize: 14, color: secondaryColor }}>
              <strong>วันเบิก:</strong> {detail.requisition_date ?? detail.created_at}
            </Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor, opacity: 0.85 }}>
              <strong>สร้างเมื่อ:</strong> {detail.created_at}
            </Typography>
          </Box>

          {detail.signed_attachment_url && (
            <Box sx={{ mt: 2, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: "12px", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: labelColor }}>
                เอกสารที่เซ็นแล้ว
              </Typography>
              <Box
                component="a"
                href={detail.signed_attachment_url}
                target="_blank"
                rel="noopener noreferrer"
                sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none", fontWeight: 600 }}
              >
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>ดูไฟล์</Typography>
              </Box>
            </Box>
          )}

          {detail.received_attachment_url && (
            <Box sx={{ mt: 1.5, p: 1.5, bgcolor: "rgba(44,165,141,0.12)", borderRadius: "12px", border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, mb: 0.5, color: labelColor }}>
                หลักฐานการรับสินค้า
              </Typography>
              <Box
                component="a"
                href={detail.received_attachment_url}
                target="_blank"
                rel="noopener noreferrer"
                sx={{ display: "flex", alignItems: "center", gap: 0.5, color: "#2ca58d", textDecoration: "none", fontWeight: 600 }}
              >
                <AttachFile sx={{ fontSize: 16 }} />
                <Typography sx={{ fontSize: 13 }}>ดูไฟล์</Typography>
              </Box>
            </Box>
          )}

          {canUploadReceipt && (
            <Box sx={{ mt: 2, p: 2, bgcolor: "rgba(44,165,141,0.06)", borderRadius: "16px", border: "2px dashed", borderColor: "rgba(44,165,141,0.4)" }}>
              <Typography sx={{ fontWeight: 600, fontSize: 15, mb: 1.5, color: labelColor }}>
                แนบหลักฐานการรับสินค้า
              </Typography>
              <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 1.5 }}>
                ถ่ายรูปหรือสแกนหลักฐานการรับสินค้า (PDF, JPG, PNG สูงสุด 5MB)
              </Typography>
              <input
                type="file"
                ref={fileInputRef}
                onChange={handleFileSelect}
                accept=".pdf,.jpg,.jpeg,.png,image/*"
                capture="environment"
                hidden
              />
              {receiptFile ? (
                <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, p: 1.5, bgcolor: isDark ? "rgba(10,35,66,0.5)" : "white", borderRadius: "12px", mb: 1.5, border: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
                  <InsertDriveFile sx={{ color: "#2ca58d", fontSize: 24 }} />
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }} noWrap>{receiptFile.name}</Typography>
                    <Typography sx={{ fontSize: 12, color: secondaryColor }}>
                      {(receiptFile.size / 1024).toFixed(1)} KB
                    </Typography>
                  </Box>
                  <IconButton size="small" onClick={() => { setReceiptFile(null); fileInputRef.current!.value = ""; }} sx={{ color: secondaryColor }}>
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
                    borderRadius: "16px",
                    textAlign: "center",
                    cursor: "pointer",
                    bgcolor: isDark ? "rgba(10,35,66,0.3)" : "transparent",
                    "&:hover": { bgcolor: "rgba(44,165,141,0.08)", borderColor: "#2ca58d" },
                  }}
                >
                  <CameraAlt sx={{ fontSize: 36, color: "#2ca58d", mb: 0.5 }} />
                  <Typography sx={{ fontSize: 14, color: secondaryColor }}>กดเพื่อถ่ายรูปหรือเลือกไฟล์</Typography>
                </Box>
              )}
              <Button
                variant="contained"
                fullWidth
                onClick={handleUploadReceived}
                disabled={!receiptFile || uploading}
                sx={{
                  mt: 1.5,
                  py: 1.5,
                  borderRadius: "16px",
                  bgcolor: "#2ca58d",
                  fontWeight: 700,
                  "&:hover": { bgcolor: "#248f7a" },
                  "&:disabled": { bgcolor: "grey.400", color: "white" },
                }}
              >
                {uploading ? <CircularProgress size={22} color="inherit" /> : "อัปโหลดหลักฐาน"}
              </Button>
            </Box>
          )}

          {canConfirmReceive && (
            <Button
              variant="contained"
              fullWidth
              startIcon={<CheckCircle />}
              onClick={handleReceive}
              disabled={receiving}
              sx={{
                mt: 2,
                py: 1.5,
                borderRadius: "16px",
                fontSize: 16,
                fontWeight: 700,
                bgcolor: "#2ca58d",
                "&:hover": { bgcolor: "#248f7a" },
                "&:disabled": { bgcolor: "grey.400", color: "white" },
              }}
            >
              {receiving ? <CircularProgress size={22} color="inherit" /> : "รับสินค้าแล้ว"}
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
            borderRadius: "16px",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
            maxHeight: 320,
            overflow: "auto",
            bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
          }}
        >
          <Table size="small" stickyHeader>
            <TableHead>
              <TableRow sx={{ bgcolor: "rgba(44,165,141,0.12)" }}>
                <TableCell sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>ลำดับ</TableCell>
                <TableCell sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>รหัส/รายการ</TableCell>
                <TableCell align="center" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>จำนวน</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>ราคาขาย</TableCell>
                <TableCell align="right" sx={{ fontWeight: 700, fontSize: 12, bgcolor: "rgba(44,165,141,0.12)", color: labelColor }}>รวม</TableCell>
              </TableRow>
            </TableHead>
            <TableBody>
              {detail.items?.map((item: any, idx: number) => (
                <TableRow key={idx} sx={{ "&:hover": { bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)" } }}>
                  <TableCell sx={{ fontSize: 13, color: secondaryColor }}>{idx + 1}</TableCell>
                  <TableCell sx={{ fontSize: 13, color: secondaryColor }}>
                    {item.equipment_code} - {item.name}
                    {item.size ? ` (${item.size})` : ""}
                  </TableCell>
                  <TableCell align="center" sx={{ fontSize: 13, color: secondaryColor }}>{item.quantity} {item.unit}</TableCell>
                  <TableCell align="right" sx={{ fontSize: 13, color: secondaryColor }}>฿{Number(item.unit_price).toLocaleString()}</TableCell>
                  <TableCell align="right" sx={{ fontSize: 13, color: secondaryColor }}>฿{Number(item.total_amount).toLocaleString()}</TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
          <Box sx={{ p: 1.5, bgcolor: "rgba(44,165,141,0.1)", borderTop: "1px solid", borderColor: "rgba(44,165,141,0.2)" }}>
            <Typography sx={{ fontWeight: 700, fontSize: 14, textAlign: "right", color: "#2ca58d" }}>
              รวมทั้งสิ้น: ฿{Number(detail.total_amount).toLocaleString()}
            </Typography>
          </Box>
        </TableContainer>

        {(detail.disbursed_at || detail.received_at) && (
          <Paper
            elevation={0}
            sx={{
              p: 2,
              borderRadius: "16px",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
            }}
          >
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
    </AppLayout>
  );
};

export default StockRequisitionDetail;
