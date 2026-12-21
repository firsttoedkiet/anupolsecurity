import { useState, useContext, useRef } from "react";
import {
  Box,
  Card,
  Typography,
  Button,
  TextField,
  IconButton,
  Chip,
  Stack,
  CircularProgress,
  Alert,
  Divider,
} from "@mui/material";
import {
  QrCodeScanner,
  Search,
  Add,
  Remove,
  Videocam,
  VideocamOff,
  Inventory2,
  ArrowDownward,
  ArrowUpward,
  History,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { Scanner } from "@yudiel/react-qr-scanner";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface ScannedItem {
  id: number;
  equipment_code: string;
  barcode?: string | null;
  name: string;
  size?: string | null;
  warehouse_name?: string | null;
  category_name?: string | null;
  quantity?: number;
  unit_price?: number;
}

interface ScanLogEntry {
  id: number;
  time: string;
  code: string;
  name: string;
  action: "receive" | "issue";
  quantity: number;
  newStock?: number;
}

const StockScan = () => {
  const navigate = useNavigate();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [cameraOpen, setCameraOpen] = useState(true);
  const [cameraError, setCameraError] = useState<string | null>(null);
  const [codeInput, setCodeInput] = useState("");
  const [lookingUp, setLookingUp] = useState(false);
  const [submitting, setSubmitting] = useState(false);

  const [item, setItem] = useState<ScannedItem | null>(null);
  const [canTransact, setCanTransact] = useState(false);
  const [lookupError, setLookupError] = useState<string | null>(null);

  const [action, setAction] = useState<"receive" | "issue">("receive");
  const [quantity, setQuantity] = useState<number>(1);
  const [note, setNote] = useState("");
  const [scanLog, setScanLog] = useState<ScanLogEntry[]>([]);

  const lastScanRef = useRef<{ code: string; time: number }>({ code: "", time: 0 });

  const lookupItem = async (rawCode: string) => {
    const code = rawCode.trim();
    if (!code) {
      setLookupError("กรุณากรอกหรือสแกนรหัสสินค้า");
      return;
    }

    setLookingUp(true);
    setLookupError(null);
    setCodeInput(code);

    try {
      const res = await Get(`stock-barcode/lookup?code=${encodeURIComponent(code)}`);
      if (res?.data?.success && res?.data?.item) {
        setItem(res.data.item);
        setCanTransact(Boolean(res.data.can_transact));
        setQuantity(1);
        setNote("");
      } else {
        setItem(null);
        setCanTransact(false);
        setLookupError(res?.data?.message || `ไม่พบสินค้าสำหรับรหัส ${code}`);
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || `ไม่พบสินค้าสำหรับรหัส ${code}`;
      setItem(null);
      setCanTransact(false);
      setLookupError(msg);
    } finally {
      setLookingUp(false);
    }
  };

  const handleScanDetect = (detectedCodes: unknown[]) => {
    const first = detectedCodes?.[0] as { rawValue?: string; text?: string } | undefined;
    const text = (first?.rawValue ?? first?.text ?? "").trim();
    if (!text || lookingUp) return;

    const now = Date.now();
    if (lastScanRef.current.code === text && now - lastScanRef.current.time < 2000) {
      return;
    }
    lastScanRef.current = { code: text, time: now };
    void lookupItem(text);
  };

  const handleSubmit = async () => {
    if (!item) return;
    const qty = Math.max(1, Number.isFinite(quantity) ? Math.floor(quantity) : 1);
    const activeCode = (item.barcode || item.equipment_code || codeInput).trim();

    setSubmitting(true);
    try {
      const res = await Post("stock-barcode/action", {
        code: activeCode,
        action,
        quantity: qty,
        note: note.trim() || undefined,
      });

      if (res?.data?.success) {
        const updatedQty = res?.data?.item?.quantity;
        setItem((prev) =>
          prev
            ? {
                ...prev,
                quantity: typeof updatedQty === "number" ? updatedQty : prev.quantity,
              }
            : prev
        );
        AddAlert(res.data.message || "บันทึกรายการสำเร็จ", "success");
        const nowStr = new Date().toLocaleTimeString("th-TH", {
          hour: "2-digit",
          minute: "2-digit",
          second: "2-digit",
        });
        setScanLog((prev) =>
          [
            {
              id: Date.now(),
              time: nowStr,
              code: activeCode,
              name: item.name,
              action,
              quantity: qty,
              newStock: typeof updatedQty === "number" ? updatedQty : undefined,
            },
            ...prev,
          ].slice(0, 5)
        );
        setQuantity(1);
        setNote("");
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถบันทึกรายการได้", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการบันทึกรายการ", "error");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AppLayout
      showHeader={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showHomeButton={true}
      showLogoutButton={false}
      showSetting={false}
      showLogo={false}
      showSubmitButton={false}
      showBackgroundCircles={false}
    >
      <Box sx={{ p: 2, pb: 10, maxWidth: 640, mx: "auto" }}>
        <Stack direction="row" alignItems="center" justifyContent="space-between" sx={{ mb: 1.5 }}>
          <Stack direction="row" spacing={1} alignItems="center">
            <Box
              sx={{
                width: 36,
                height: 36,
                borderRadius: 2,
                bgcolor: "#e0f2fe",
                color: "#0284c7",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
              }}
            >
              <QrCodeScanner fontSize="small" />
            </Box>
            <Box>
              <Typography variant="subtitle1" fontWeight={700} lineHeight={1.2}>
                สแกน QR สินค้า
              </Typography>
              <Typography variant="caption" color="text.secondary">
                รับเข้า / จ่ายออกคลังได้ทันที
              </Typography>
            </Box>
          </Stack>
          <Button
            size="small"
            variant="outlined"
            startIcon={cameraOpen ? <VideocamOff /> : <Videocam />}
            onClick={() => {
              setCameraError(null);
              setCameraOpen((prev) => !prev);
            }}
            sx={{ borderRadius: 2, textTransform: "none" }}
          >
            {cameraOpen ? "ปิดกล้อง" : "เปิดกล้อง"}
          </Button>
        </Stack>

        {/* Camera Card */}
        <Card
          sx={{
            mb: 2,
            borderRadius: 3,
            overflow: "hidden",
            bgcolor: "#0f172a",
            border: "1px solid #1e293b",
          }}
        >
          {cameraOpen ? (
            <Box sx={{ position: "relative", height: 260 }}>
              <Scanner
                onScan={handleScanDetect}
                onError={() =>
                  setCameraError("ไม่สามารถเปิดกล้องได้ กรุณาอนุญาตสิทธิ์กล้องหรือพิมพ์รหัสสินค้าด้านล่าง")
                }
                constraints={{ facingMode: { ideal: "environment" } }}
                components={{ finder: true, torch: true, zoom: true }}
                styles={{
                  container: { width: "100%", height: "100%" },
                  video: { objectFit: "cover" },
                }}
              />
              {cameraError && (
                <Box
                  sx={{
                    position: "absolute",
                    inset: 0,
                    bgcolor: "rgba(15,23,42,0.92)",
                    color: "#f8fafc",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    p: 3,
                    textAlign: "center",
                  }}
                >
                  <Typography variant="body2">{cameraError}</Typography>
                </Box>
              )}
            </Box>
          ) : (
            <Box
              sx={{
                height: 120,
                display: "flex",
                flexDirection: "column",
                alignItems: "center",
                justifyContent: "center",
                color: "#94a3b8",
                gap: 0.5,
              }}
            >
              <VideocamOff />
              <Typography variant="body2">ปิดกล้องชั่วคราว — กด “เปิดกล้อง” เพื่อสแกน</Typography>
            </Box>
          )}
        </Card>

        {/* Manual Search */}
        <Card sx={{ p: 1.5, mb: 2, borderRadius: 3 }}>
          <Stack direction="row" spacing={1}>
            <TextField
              fullWidth
              size="small"
              placeholder="กรอกรหัสสินค้า หรือ Barcode (เช่น EQ-0004)"
              value={codeInput}
              onChange={(e) => setCodeInput(e.target.value)}
              onKeyDown={(e) => {
                if (e.key === "Enter") {
                  void lookupItem(codeInput);
                }
              }}
            />
            <Button
              variant="contained"
              onClick={() => void lookupItem(codeInput)}
              disabled={lookingUp}
              startIcon={lookingUp ? <CircularProgress size={16} color="inherit" /> : <Search />}
              sx={{ whiteSpace: "nowrap", borderRadius: 2, px: 2.5 }}
            >
              ค้นหา
            </Button>
          </Stack>
        </Card>

        {lookupError && (
          <Alert severity="warning" sx={{ mb: 2, borderRadius: 2 }}>
            {lookupError}
          </Alert>
        )}

        {/* Item Detail & Action Panel */}
        {item ? (
          <Card sx={{ p: 2, mb: 2, borderRadius: 3 }}>
            <Stack direction="row" justifyContent="space-between" alignItems="flex-start" spacing={1}>
              <Box sx={{ minWidth: 0 }}>
                <Typography variant="subtitle1" fontWeight={700}>
                  {item.name}
                </Typography>
                <Typography variant="caption" color="text.secondary" display="block">
                  รหัส: {item.equipment_code}
                  {item.barcode ? ` • Barcode: ${item.barcode}` : ""}
                </Typography>
              </Box>
              {typeof item.quantity === "number" && (
                <Chip
                  label={`คงเหลือ ${item.quantity}`}
                  color={item.quantity > 0 ? "primary" : "error"}
                  sx={{ fontWeight: 700, flexShrink: 0 }}
                />
              )}
            </Stack>

            <Stack direction="row" spacing={1} flexWrap="wrap" useFlexGap sx={{ mt: 1.25 }}>
              {item.warehouse_name && (
                <Chip size="small" variant="outlined" label={`คลัง: ${item.warehouse_name}`} />
              )}
              {item.category_name && (
                <Chip size="small" variant="outlined" label={`หมวด: ${item.category_name}`} />
              )}
              {item.size && <Chip size="small" variant="outlined" label={`ขนาด: ${item.size}`} />}
            </Stack>

            {canTransact && (
              <>
                <Divider sx={{ my: 2 }} />
                <Stack direction="row" spacing={1} sx={{ mb: 2 }}>
                  <Button
                    fullWidth
                    variant={action === "receive" ? "contained" : "outlined"}
                    color="success"
                    startIcon={<ArrowDownward />}
                    onClick={() => setAction("receive")}
                    sx={{ borderRadius: 2, fontWeight: 700, py: 1 }}
                  >
                    รับเข้าคลัง
                  </Button>
                  <Button
                    fullWidth
                    variant={action === "issue" ? "contained" : "outlined"}
                    color="error"
                    startIcon={<ArrowUpward />}
                    onClick={() => setAction("issue")}
                    sx={{ borderRadius: 2, fontWeight: 700, py: 1 }}
                  >
                    จ่ายออกคลัง
                  </Button>
                </Stack>

                <Typography variant="body2" fontWeight={600} sx={{ mb: 0.75 }}>
                  จำนวน
                </Typography>
                <Stack direction="row" alignItems="center" spacing={1.5} sx={{ mb: 2 }}>
                  <IconButton
                    color="primary"
                    onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                    sx={{ border: "1px solid #cbd5e1", borderRadius: 2 }}
                  >
                    <Remove />
                  </IconButton>
                  <TextField
                    type="number"
                    size="small"
                    value={quantity}
                    onChange={(e) => {
                      const val = parseInt(e.target.value, 10);
                      setQuantity(Number.isNaN(val) || val < 1 ? 1 : val);
                    }}
                    inputProps={{ min: 1, style: { textAlign: "center", fontWeight: 700 } }}
                    sx={{ width: 96 }}
                  />
                  <IconButton
                    color="primary"
                    onClick={() => setQuantity((q) => q + 1)}
                    sx={{ border: "1px solid #cbd5e1", borderRadius: 2 }}
                  >
                    <Add />
                  </IconButton>
                </Stack>

                <TextField
                  fullWidth
                  size="small"
                  label="หมายเหตุ (ไม่บังคับ)"
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  sx={{ mb: 2 }}
                />

                <Button
                  fullWidth
                  size="large"
                  variant="contained"
                  color={action === "receive" ? "success" : "error"}
                  disabled={submitting}
                  onClick={() => void handleSubmit()}
                  startIcon={submitting ? <CircularProgress size={18} color="inherit" /> : undefined}
                  sx={{ borderRadius: 2, fontWeight: 700, py: 1.25 }}
                >
                  {action === "receive"
                    ? `ยืนยันรับเข้า ${quantity} ชิ้น`
                    : `ยืนยันจ่ายออก ${quantity} ชิ้น`}
                </Button>
              </>
            )}
          </Card>
        ) : (
          !lookupError && (
            <Card sx={{ p: 3, mb: 2, borderRadius: 3, textAlign: "center", color: "text.secondary" }}>
              <Inventory2 sx={{ fontSize: 40, opacity: 0.4, mb: 1 }} />
              <Typography variant="body2">ส่องกล้องที่ QR สินค้า หรือพิมพ์รหัสสินค้าเพื่อเริ่มต้น</Typography>
            </Card>
          )
        )}

        {/* Recent Scan History */}
        {scanLog.length > 0 && (
          <Card sx={{ p: 2, borderRadius: 3 }}>
            <Stack direction="row" spacing={1} alignItems="center" sx={{ mb: 1 }}>
              <History fontSize="small" color="action" />
              <Typography variant="subtitle2" fontWeight={700}>
                รายการล่าสุดในรอบนี้ ({scanLog.length})
              </Typography>
            </Stack>
            <Stack divider={<Divider flexItem />} spacing={1}>
              {scanLog.map((entry) => (
                <Stack key={entry.id} direction="row" justifyContent="space-between" alignItems="center">
                  <Box sx={{ minWidth: 0, pr: 1 }}>
                    <Typography variant="body2" fontWeight={600} noWrap>
                      {entry.name}
                    </Typography>
                    <Typography variant="caption" color="text.secondary">
                      {entry.time} • {entry.code}
                      {typeof entry.newStock === "number" ? ` • คงเหลือ ${entry.newStock}` : ""}
                    </Typography>
                  </Box>
                  <Chip
                    size="small"
                    color={entry.action === "receive" ? "success" : "error"}
                    label={`${entry.action === "receive" ? "+" : "-"}${entry.quantity}`}
                    sx={{ fontWeight: 700 }}
                  />
                </Stack>
              ))}
            </Stack>
          </Card>
        )}
      </Box>
    </AppLayout>
  );
};

export default StockScan;
