import { useState, useContext, useRef } from "react";
import {
  Box,
  Typography,
  Button,
  TextField,
  IconButton,
  Stack,
  CircularProgress,
  ButtonBase,
} from "@mui/material";
import {
  Add,
  Remove,
  Videocam,
  VideocamOff,
  QrCodeScanner,
  Search,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { Scanner } from "@yudiel/react-qr-scanner";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";

// Design tokens: industrial handheld warehouse scanner
const INK_NAVY = "#0C1B2A";
const STAGE_FIELD = "#16283B";
const CANVAS_BG = "#F2F4F7";
const HAIRLINE = "#DDE3EC";
const MUTED_INK = "#52637A";
const SIGNAL_IN = "#0F766E";
const SIGNAL_IN_BG = "#CCFBF1";
const SIGNAL_OUT = "#C2410C";
const SIGNAL_OUT_BG = "#FFEDD5";
const RETICLE_CYAN = "#38BDF8";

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
  const { lang, setLang, t } = useWarehouseLang();

  const [cameraOpen, setCameraOpen] = useState(true);
  const [viewfinderExpanded, setViewfinderExpanded] = useState(true);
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
      setLookupError(t("กรุณาพิมพ์หรือสแกนรหัสของก่อนค้นหา", "Type or scan an item code first"));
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
        setViewfinderExpanded(false);
        setQuantity(1);
        setNote("");
      } else {
        setItem(null);
        setCanTransact(false);
        setLookupError(
          res?.data?.message || t(
            `ไม่พบรหัส "${code}" ลองเช็ครหัสแล้วสแกนหรือค้นหาใหม่`,
            `Code "${code}" not found. Check the code and try again.`
          )
        );
      }
    } catch (err: any) {
      const msg =
        err?.response?.data?.message ||
        t(
          `ไม่พบรหัส "${code}" ลองเช็ครหัสแล้วสแกนหรือค้นหาใหม่`,
          `Code "${code}" not found. Check the code and try again.`
        );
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

  const handleScanNext = () => {
    setCameraError(null);
    setLookupError(null);
    setCameraOpen(true);
    setViewfinderExpanded(true);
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
        AddAlert(
          action === "receive"
            ? t(`บันทึกรับเข้า ${qty} ชิ้นแล้ว`, `Checked in ${qty} item(s)`)
            : t(`บันทึกเบิกออก ${qty} ชิ้นแล้ว`, `Checked out ${qty} item(s)`),
          "success"
        );
        const nowStr = new Date().toLocaleTimeString(lang === "en" ? "en-US" : "th-TH", {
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
        AddAlert(res?.data?.message || t("บันทึกรายการไม่สำเร็จ", "Could not save"), "error");
      }
    } catch (err: any) {
      AddAlert(
        err?.response?.data?.message || t("เชื่อมต่อระบบไม่ได้ กรุณาลองอีกครั้ง", "Connection failed. Please try again."),
        "error"
      );
    } finally {
      setSubmitting(false);
    }
  };

  const activeColor = action === "receive" ? SIGNAL_IN : SIGNAL_OUT;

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
      <Box sx={{ bgcolor: CANVAS_BG, minHeight: "calc(100vh - 64px)", pb: 10 }}>
        <Box sx={{ maxWidth: 640, mx: "auto" }}>
          {/* Edge-to-Edge Scanner Stage */}
          <Box sx={{ bgcolor: INK_NAVY, color: "#FFFFFF" }}>
            {/* Top Bar inside Stage */}
            <Stack
              direction="row"
              alignItems="center"
              justifyContent="space-between"
              sx={{ px: 2, py: 1.25 }}
            >
              <Typography sx={{ fontSize: 16, fontWeight: 700, letterSpacing: "-0.01em" }}>
                {t("สแกนคิวอาร์โค้ด", "Scan QR Code")}
              </Typography>
              <Stack direction="row" alignItems="center" spacing={1}>
                <Box sx={{ display: "inline-flex", bgcolor: STAGE_FIELD, borderRadius: 99, p: "2px", border: "1px solid rgba(255,255,255,0.12)" }}>
                  {(["th", "en"] as const).map((code) => (
                    <ButtonBase
                      key={code}
                      onClick={() => setLang(code)}
                      sx={{
                        px: 1.1,
                        py: 0.35,
                        borderRadius: 99,
                        fontSize: 11,
                        fontWeight: 700,
                        bgcolor: lang === code ? SIGNAL_IN : "transparent",
                        color: lang === code ? "#FFFFFF" : "#94A3B8",
                      }}
                    >
                      {code.toUpperCase()}
                    </ButtonBase>
                  ))}
                </Box>
                {viewfinderExpanded && (
                  <ButtonBase
                    onClick={() => {
                      setCameraError(null);
                      setCameraOpen((prev) => !prev);
                    }}
                    sx={{
                      display: "inline-flex",
                      alignItems: "center",
                      gap: 0.75,
                      px: 1.5,
                      py: 0.6,
                      borderRadius: 99,
                      bgcolor: STAGE_FIELD,
                      color: "#E2E8F0",
                      fontSize: 13,
                      fontWeight: 600,
                      "&:focus-visible": { outline: `2px solid ${RETICLE_CYAN}`, outlineOffset: 2 },
                    }}
                  >
                    {cameraOpen ? <VideocamOff sx={{ fontSize: 16 }} /> : <Videocam sx={{ fontSize: 16 }} />}
                    <span>{cameraOpen ? t("ปิดกล้อง", "Camera Off") : t("เปิดกล้อง", "Camera On")}</span>
                  </ButtonBase>
                )}
              </Stack>
            </Stack>

            {/* Collapsible Camera Viewfinder / Compact Active Strip */}
            {viewfinderExpanded ? (
              cameraOpen ? (
                <Box sx={{ position: "relative", height: 248, bgcolor: "#061019", overflow: "hidden" }}>
                  <Scanner
                    onScan={handleScanDetect}
                    onError={() =>
                      setCameraError(t(
                        "เปิดกล้องไม่ได้ กรุณาอนุญาตการใช้กล้อง หรือพิมพ์รหัสของด้านล่าง",
                        "Camera could not open. Allow camera access or type the code below."
                      ))
                    }
                    constraints={{ facingMode: { ideal: "environment" } }}
                    components={{ finder: false, torch: true, zoom: true }}
                    styles={{
                      container: { width: "100%", height: "100%" },
                      video: { objectFit: "cover" },
                    }}
                  />
                  {/* Corner-bracket reticle */}
                  {!cameraError && (
                    <Box
                      sx={{
                        position: "absolute",
                        inset: 0,
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        pointerEvents: "none",
                      }}
                    >
                      <Box sx={{ position: "relative", width: 184, height: 184 }}>
                        <Box
                          sx={{
                            position: "absolute",
                            top: 0,
                            left: 0,
                            width: 26,
                            height: 26,
                            borderTop: `3px solid ${RETICLE_CYAN}`,
                            borderLeft: `3px solid ${RETICLE_CYAN}`,
                            borderTopLeftRadius: 6,
                          }}
                        />
                        <Box
                          sx={{
                            position: "absolute",
                            top: 0,
                            right: 0,
                            width: 26,
                            height: 26,
                            borderTop: `3px solid ${RETICLE_CYAN}`,
                            borderRight: `3px solid ${RETICLE_CYAN}`,
                            borderTopRightRadius: 6,
                          }}
                        />
                        <Box
                          sx={{
                            position: "absolute",
                            bottom: 0,
                            left: 0,
                            width: 26,
                            height: 26,
                            borderBottom: `3px solid ${RETICLE_CYAN}`,
                            borderLeft: `3px solid ${RETICLE_CYAN}`,
                            borderBottomLeftRadius: 6,
                          }}
                        />
                        <Box
                          sx={{
                            position: "absolute",
                            bottom: 0,
                            right: 0,
                            width: 26,
                            height: 26,
                            borderBottom: `3px solid ${RETICLE_CYAN}`,
                            borderRight: `3px solid ${RETICLE_CYAN}`,
                            borderBottomRightRadius: 6,
                          }}
                        />
                      </Box>
                    </Box>
                  )}
                  {cameraError && (
                    <Box
                      sx={{
                        position: "absolute",
                        inset: 0,
                        bgcolor: "rgba(12, 27, 42, 0.94)",
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        px: 3,
                        textAlign: "center",
                      }}
                    >
                      <Typography sx={{ fontSize: 14, color: "#E2E8F0", lineHeight: 1.5 }}>
                        {cameraError}
                      </Typography>
                    </Box>
                  )}
                </Box>
              ) : (
                <Box
                  sx={{
                    height: 84,
                    bgcolor: "#061019",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    gap: 1,
                    color: "#94A3B8",
                    px: 2,
                  }}
                >
                  <VideocamOff sx={{ fontSize: 18 }} />
                  <Typography sx={{ fontSize: 13 }}>{t("ปิดกล้องอยู่ กดเปิดกล้องเพื่อสแกนคิวอาร์โค้ด", "Camera is off. Tap Camera On to scan.")}</Typography>
                </Box>
              )
            ) : (
              <Stack
                direction="row"
                alignItems="center"
                justifyContent="space-between"
                sx={{
                  height: 52,
                  px: 2,
                  bgcolor: "#061019",
                  borderTop: "1px solid rgba(255,255,255,0.08)",
                }}
              >
                <Typography
                  noWrap
                  sx={{
                    fontSize: 13,
                    color: "#CBD5E1",
                    fontVariantNumeric: "tabular-nums",
                    pr: 1.5,
                  }}
                >
                  {t("กำลังดู:", "Showing:")} <Box component="span" sx={{ color: "#FFFFFF", fontWeight: 700 }}>{item?.equipment_code}</Box>
                </Typography>
                <ButtonBase
                  onClick={handleScanNext}
                  sx={{
                    display: "inline-flex",
                    alignItems: "center",
                    gap: 0.75,
                    px: 1.5,
                    py: 0.65,
                    borderRadius: 1.5,
                    bgcolor: STAGE_FIELD,
                    color: RETICLE_CYAN,
                    fontSize: 13,
                    fontWeight: 700,
                    flexShrink: 0,
                    "&:focus-visible": { outline: `2px solid ${RETICLE_CYAN}`, outlineOffset: 2 },
                  }}
                >
                  <QrCodeScanner sx={{ fontSize: 16 }} />
                  <span>{t("สแกนชิ้นถัดไป", "Scan Next")}</span>
                </ButtonBase>
              </Stack>
            )}

            {/* Attached Recessed Manual Code Bar */}
            <Box
              sx={{
                display: "flex",
                alignItems: "center",
                gap: 1,
                px: 2,
                py: 1.5,
                bgcolor: STAGE_FIELD,
              }}
            >
              <TextField
                fullWidth
                size="small"
                placeholder={t("พิมพ์รหัสของ เช่น EQ-0004", "Type item code, e.g. EQ-0004")}
                value={codeInput}
                onChange={(e) => setCodeInput(e.target.value)}
                onKeyDown={(e) => {
                  if (e.key === "Enter") {
                    void lookupItem(codeInput);
                  }
                }}
                sx={{
                  "& .MuiOutlinedInput-root": {
                    bgcolor: "rgba(12, 27, 42, 0.75)",
                    color: "#FFFFFF",
                    borderRadius: 1.5,
                    fontSize: 14,
                    "& fieldset": { borderColor: "rgba(255,255,255,0.18)" },
                    "&:hover fieldset": { borderColor: "rgba(255,255,255,0.35)" },
                    "&.Mui-focused fieldset": { borderColor: RETICLE_CYAN },
                  },
                  "& .MuiOutlinedInput-input::placeholder": {
                    color: "#94A3B8",
                    opacity: 1,
                  },
                }}
              />
              <Button
                variant="contained"
                disableElevation
                onClick={() => void lookupItem(codeInput)}
                disabled={lookingUp}
                startIcon={lookingUp ? <CircularProgress size={16} color="inherit" /> : <Search sx={{ fontSize: 18 }} />}
                sx={{
                  bgcolor: SIGNAL_IN,
                  "&:hover": { bgcolor: "#0D5F59" },
                  borderRadius: 1.5,
                  px: 2,
                  height: 40,
                  fontWeight: 700,
                  fontSize: 14,
                  whiteSpace: "nowrap",
                  textTransform: "none",
                }}
              >
                {t("ค้นหา", "Find")}
              </Button>
            </Box>
          </Box>

          {/* Unified Manifest Sheet */}
          <Box sx={{ bgcolor: "#FFFFFF", borderBottom: `1px solid ${HAIRLINE}` }}>
            {lookupError && (
              <Box
                sx={{
                  px: 2,
                  py: 1.5,
                  bgcolor: SIGNAL_OUT_BG,
                  borderBottom: `1px solid ${HAIRLINE}`,
                }}
              >
                <Typography sx={{ fontSize: 14, color: SIGNAL_OUT, fontWeight: 600, lineHeight: 1.45 }}>
                  {lookupError}
                </Typography>
              </Box>
            )}

            {item ? (
              <Box sx={{ px: 2, py: 2.25 }}>
                {/* Item Header Row */}
                <Stack direction="row" justifyContent="space-between" alignItems="flex-start" spacing={2}>
                  <Box sx={{ minWidth: 0, flex: 1 }}>
                    <Typography
                      sx={{
                        fontSize: 20,
                        fontWeight: 700,
                        color: INK_NAVY,
                        lineHeight: 1.25,
                        mb: 1,
                      }}
                    >
                      {item.name}
                    </Typography>
                    <Stack direction="row" flexWrap="wrap" gap={0.75}>
                      <Box
                        sx={{
                          px: 1,
                          py: 0.3,
                          borderRadius: 1,
                          bgcolor: CANVAS_BG,
                          color: MUTED_INK,
                          fontSize: 12,
                          fontWeight: 600,
                          fontVariantNumeric: "tabular-nums",
                        }}
                      >
                        {t("รหัส", "Code")} {item.equipment_code}
                      </Box>
                      {item.warehouse_name && (
                        <Box
                          sx={{
                            px: 1,
                            py: 0.3,
                            borderRadius: 1,
                            bgcolor: CANVAS_BG,
                            color: MUTED_INK,
                            fontSize: 12,
                            fontWeight: 600,
                          }}
                        >
                          {t("คลัง", "Warehouse")} {item.warehouse_name}
                        </Box>
                      )}
                      {item.size && (
                        <Box
                          sx={{
                            px: 1,
                            py: 0.3,
                            borderRadius: 1,
                            bgcolor: CANVAS_BG,
                            color: MUTED_INK,
                            fontSize: 12,
                            fontWeight: 600,
                          }}
                        >
                          {t("ขนาด", "Size")} {item.size}
                        </Box>
                      )}
                    </Stack>
                  </Box>

                  {typeof item.quantity === "number" && (
                    <Box sx={{ textAlign: "right", flexShrink: 0, minWidth: 68 }}>
                      <Typography
                        sx={{
                          fontSize: 28,
                          fontWeight: 800,
                          lineHeight: 1,
                          color: item.quantity > 0 ? INK_NAVY : SIGNAL_OUT,
                          fontVariantNumeric: "tabular-nums",
                        }}
                      >
                        {item.quantity}
                      </Typography>
                      <Typography sx={{ fontSize: 11, color: MUTED_INK, fontWeight: 600, mt: 0.5 }}>
                        {t("เหลืออยู่", "In Stock")}
                      </Typography>
                    </Box>
                  )}
                </Stack>

                {canTransact && (
                  <>
                    <Box sx={{ borderTop: `1px solid ${HAIRLINE}`, my: 2 }} />

                    {/* 2-Segment Receive / Issue Toggle */}
                    <Box
                      role="tablist"
                      aria-label={t("เลือกทำรายการ", "Choose action")}
                      sx={{
                        display: "grid",
                        gridTemplateColumns: "1fr 1fr",
                        bgcolor: CANVAS_BG,
                        p: 0.5,
                        borderRadius: 2,
                        mb: 2,
                      }}
                    >
                      <ButtonBase
                        role="tab"
                        aria-selected={action === "receive"}
                        onClick={() => setAction("receive")}
                        sx={{
                          py: 1.1,
                          borderRadius: 1.5,
                          fontSize: 14,
                          fontWeight: 700,
                          transition: "background-color 140ms ease, color 140ms ease",
                          bgcolor: action === "receive" ? SIGNAL_IN : "transparent",
                          color: action === "receive" ? "#FFFFFF" : MUTED_INK,
                          "&:focus-visible": { outline: `2px solid ${SIGNAL_IN}`, outlineOffset: 2 },
                        }}
                      >
                        {t("รับของเข้า", "Check In")}
                      </ButtonBase>
                      <ButtonBase
                        role="tab"
                        aria-selected={action === "issue"}
                        onClick={() => setAction("issue")}
                        sx={{
                          py: 1.1,
                          borderRadius: 1.5,
                          fontSize: 14,
                          fontWeight: 700,
                          transition: "background-color 140ms ease, color 140ms ease",
                          bgcolor: action === "issue" ? SIGNAL_OUT : "transparent",
                          color: action === "issue" ? "#FFFFFF" : MUTED_INK,
                          "&:focus-visible": { outline: `2px solid ${SIGNAL_OUT}`, outlineOffset: 2 },
                        }}
                      >
                        {t("เบิกออก", "Check Out")}
                      </ButtonBase>
                    </Box>

                    {/* Single-Row Quantity Stepper */}
                    <Stack direction="row" alignItems="center" justifyContent="space-between" sx={{ mb: 2 }}>
                      <Typography sx={{ fontSize: 15, fontWeight: 700, color: INK_NAVY }}>
                        {t("จำนวน", "Quantity")}
                      </Typography>
                      <Stack direction="row" alignItems="center" spacing={1}>
                        <IconButton
                          aria-label={t("ลดจำนวน", "Decrease quantity")}
                          onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                          sx={{
                            minWidth: 44,
                            height: 44,
                            border: `1px solid ${HAIRLINE}`,
                            borderRadius: 1.5,
                            color: INK_NAVY,
                            bgcolor: "#FFFFFF",
                          }}
                        >
                          <Remove fontSize="small" />
                        </IconButton>
                        <TextField
                          type="number"
                          size="small"
                          value={quantity}
                          onChange={(e) => {
                            const val = parseInt(e.target.value, 10);
                            setQuantity(Number.isNaN(val) || val < 1 ? 1 : val);
                          }}
                          inputProps={{
                            min: 1,
                            "aria-label": t("จำนวนชิ้น", "Item count"),
                            style: {
                              textAlign: "center",
                              fontWeight: 800,
                              fontSize: 18,
                              fontVariantNumeric: "tabular-nums",
                              paddingTop: 9,
                              paddingBottom: 9,
                            },
                          }}
                          sx={{
                            width: 84,
                            "& .MuiOutlinedInput-root": {
                              borderRadius: 1.5,
                              height: 44,
                              "& fieldset": { borderColor: HAIRLINE },
                            },
                          }}
                        />
                        <IconButton
                          aria-label={t("เพิ่มจำนวน", "Increase quantity")}
                          onClick={() => setQuantity((q) => q + 1)}
                          sx={{
                            minWidth: 44,
                            height: 44,
                            border: `1px solid ${HAIRLINE}`,
                            borderRadius: 1.5,
                            color: INK_NAVY,
                            bgcolor: "#FFFFFF",
                          }}
                        >
                          <Add fontSize="small" />
                        </IconButton>
                      </Stack>
                    </Stack>

                    {/* Minimal Note Field */}
                    <TextField
                      fullWidth
                      size="small"
                      placeholder={t("หมายเหตุ (ถ้ามี)", "Note (optional)")}
                      value={note}
                      onChange={(e) => setNote(e.target.value)}
                      sx={{
                        mb: 2,
                        "& .MuiOutlinedInput-root": {
                          borderRadius: 1.5,
                          fontSize: 14,
                          "& fieldset": { borderColor: HAIRLINE },
                          "&:hover fieldset": { borderColor: MUTED_INK },
                        },
                      }}
                    />

                    {/* Full-Width Primary CTA */}
                    <Button
                      fullWidth
                      disableElevation
                      variant="contained"
                      disabled={submitting}
                      onClick={() => void handleSubmit()}
                      startIcon={submitting ? <CircularProgress size={18} color="inherit" /> : undefined}
                      sx={{
                        height: 48,
                        borderRadius: 2,
                        fontSize: 15,
                        fontWeight: 700,
                        textTransform: "none",
                        bgcolor: activeColor,
                        "&:hover": {
                          bgcolor: action === "receive" ? "#0D5F59" : "#9A3412",
                        },
                        fontVariantNumeric: "tabular-nums",
                      }}
                    >
                      {action === "receive"
                        ? t(`บันทึกรับเข้า ${quantity} ชิ้น`, `Check In ${quantity}`)
                        : t(`บันทึกเบิกออก ${quantity} ชิ้น`, `Check Out ${quantity}`)}
                    </Button>
                  </>
                )}
              </Box>
            ) : (
              !lookupError && (
                <Box sx={{ px: 2, py: 3.5, textAlign: "center" }}>
                  <Typography sx={{ fontSize: 14, color: MUTED_INK, lineHeight: 1.55 }}>
                    {t(
                      "ส่องกล้องไปที่สติกเกอร์คิวอาร์โค้ด หรือพิมพ์รหัสของด้านบนเพื่อเริ่มทำรายการ",
                      "Point the camera at a QR sticker, or type the item code above to start."
                    )}
                  </Typography>
                </Box>
              )
            )}
          </Box>

          {/* Compact Session Ledger */}
          {scanLog.length > 0 && (
            <Box sx={{ px: 2, pt: 2.5 }}>
              <Typography
                sx={{
                  fontSize: 13,
                  fontWeight: 700,
                  color: MUTED_INK,
                  mb: 1,
                  fontVariantNumeric: "tabular-nums",
                }}
              >
                {t(`รายการรอบนี้ (${scanLog.length})`, `Done in this session (${scanLog.length})`)}
              </Typography>
              <Box sx={{ bgcolor: "#FFFFFF", borderTop: `1px solid ${HAIRLINE}`, borderBottom: `1px solid ${HAIRLINE}` }}>
                {scanLog.map((entry, idx) => (
                  <Stack
                    key={entry.id}
                    direction="row"
                    justifyContent="space-between"
                    alignItems="center"
                    sx={{
                      px: 2,
                      py: 1.25,
                      borderTop: idx > 0 ? `1px solid ${HAIRLINE}` : "none",
                    }}
                  >
                    <Box sx={{ minWidth: 0, pr: 1.5 }}>
                      <Typography noWrap sx={{ fontSize: 14, fontWeight: 600, color: INK_NAVY }}>
                        {entry.name}
                      </Typography>
                      <Stack direction="row" spacing={1.25} sx={{ mt: 0.25 }}>
                        <Typography sx={{ fontSize: 12, color: MUTED_INK, fontVariantNumeric: "tabular-nums" }}>
                          {entry.code}
                        </Typography>
                        <Typography sx={{ fontSize: 12, color: MUTED_INK, fontVariantNumeric: "tabular-nums" }}>
                          {entry.time}
                        </Typography>
                        {typeof entry.newStock === "number" && (
                          <Typography sx={{ fontSize: 12, color: MUTED_INK, fontVariantNumeric: "tabular-nums" }}>
                            {t("เหลือ", "Stock")} {entry.newStock}
                          </Typography>
                        )}
                      </Stack>
                    </Box>
                    <Box
                      sx={{
                        px: 1.1,
                        py: 0.35,
                        borderRadius: 1,
                        bgcolor: entry.action === "receive" ? SIGNAL_IN_BG : SIGNAL_OUT_BG,
                        color: entry.action === "receive" ? SIGNAL_IN : SIGNAL_OUT,
                        fontSize: 14,
                        fontWeight: 800,
                        fontVariantNumeric: "tabular-nums",
                        flexShrink: 0,
                      }}
                    >
                      {entry.action === "receive" ? `+${entry.quantity}` : `-${entry.quantity}`}
                    </Box>
                  </Stack>
                ))}
              </Box>
            </Box>
          )}
        </Box>
      </Box>
    </AppLayout>
  );
};

export default StockScan;
