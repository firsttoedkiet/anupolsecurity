import { useState, useEffect, useContext, useCallback } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  Paper,
  CircularProgress,
  Chip,
  Stack,
  IconButton,
  MenuItem,
  Alert,
  useTheme,
  Divider,
} from "@mui/material";
import {
  Phone,
  Map as MapIcon,
  MyLocation,
  PlayArrow,
  Send,
  Add,
  DeleteOutline,
  CheckCircleOutline,
  SaveOutlined,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import type { PatrolSurveyItem } from "./PatrolSurveyList";

interface StockItemOption {
  id: number;
  code: string;
  name: string;
  quantity: number;
}

interface EquipRow {
  stock_item_id: string;
  quantity: number;
  unit: string;
}

const PatrolSurveyDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, Post, ErrorResponse } = useContext(HttpContext);
  const { AddAlert, useLang } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [savingDraft, setSavingDraft] = useState(false);
  const [accepting, setAccepting] = useState(false);
  const [gpsLoading, setGpsLoading] = useState(false);
  const [survey, setSurvey] = useState<PatrolSurveyItem | null>(null);
  const [stockItems, setStockItems] = useState<StockItemOption[]>([]);

  const [guardHeadcount, setGuardHeadcount] = useState<string>("4");
  const [shiftInfo, setShiftInfo] = useState<string>("กลางวัน 2 นาย / กลางคืน 2 นาย");
  const [specialPoints, setSpecialPoints] = useState<string>("");
  const [equipmentNotes, setEquipmentNotes] = useState<string>("");
  const [equipRows, setEquipRows] = useState<EquipRow[]>([
    { stock_item_id: "", quantity: 1, unit: "ชิ้น" },
  ]);
  const [latitude, setLatitude] = useState<string>("");
  const [longitude, setLongitude] = useState<string>("");
  const [resultNotes, setResultNotes] = useState<string>("");

  const loadDetail = useCallback(async () => {
    if (!id) return;
    setLoading(true);
    try {
      const res = await Get(`patrol-surveys/${id}`);
      if (res?.data?.success && res.data.data) {
        const sv: PatrolSurveyItem = res.data.data;
        setSurvey(sv);
        setStockItems(Array.isArray(res.data.stock_items) ? res.data.stock_items : []);
        // เคยบันทึกร่างแล้วให้แสดงค่าที่บันทึกจริง ไม่เติมค่าตัวอย่างทับช่องที่เว้นว่างไว้
        const hasDraft = Boolean(sv.patrol_draft_saved_at);
        setGuardHeadcount(String(sv.guard_headcount || (hasDraft ? "" : 4)));
        setShiftInfo(sv.shift_info || (hasDraft ? "" : "กลางวัน 2 นาย / กลางคืน 2 นาย"));
        setSpecialPoints(sv.special_points || "");
        setEquipmentNotes(sv.equipment_notes || "");
        setLatitude(sv.latitude || "");
        setLongitude(sv.longitude || "");
        setResultNotes(sv.survey_result_notes || "");
        if (Array.isArray(sv.equipment_items) && sv.equipment_items.length > 0) {
          setEquipRows(
            sv.equipment_items.map((r) => ({
              stock_item_id: r.stock_item_id ? String(r.stock_item_id) : "",
              quantity: Math.max(1, Number(r.quantity || 1)),
              unit: r.unit || "ชิ้น",
            }))
          );
        } else {
          setEquipRows([{ stock_item_id: "", quantity: 1, unit: "ชิ้น" }]);
        }
      } else {
        AddAlert(res?.data?.message || "ไม่พบข้อมูลใบสำรวจหน้างาน", "error");
        navigate("/patrol-surveys");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  }, [Get, AddAlert, id, navigate]);

  useEffect(() => {
    loadDetail();
  }, [loadDetail]);

  const handleAccept = async () => {
    if (!survey) return;
    setAccepting(true);
    try {
      const res = await Post(`patrol-surveys/${survey.id}/accept`, {});
      if (res?.data?.success) {
        AddAlert(res.data.message || "รับงานสำรวจหน้างานเรียบร้อยแล้ว", "success");
        await loadDetail();
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถรับงานได้", "error");
      }
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setAccepting(false);
    }
  };

  const handleCaptureGps = () => {
    if (!navigator.geolocation) {
      AddAlert("อุปกรณ์นี้ไม่รองรับการดึงพิกัด GPS", "warning");
      return;
    }
    setGpsLoading(true);
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        setLatitude(pos.coords.latitude.toFixed(6));
        setLongitude(pos.coords.longitude.toFixed(6));
        setGpsLoading(false);
        AddAlert("ดึงพิกัด GPS ปัจจุบันเรียบร้อยแล้ว", "success");
      },
      () => {
        setGpsLoading(false);
        AddAlert("ไม่สามารถดึงพิกัดได้ กรุณาอนุญาตการเข้าถึงตำแหน่ง", "error");
      },
      { enableHighAccuracy: true, timeout: 12000 }
    );
  };

  const surveyPayload = () => ({
    shift_info: shiftInfo.trim() || null,
    special_points: specialPoints.trim() || null,
    equipment_items: equipRows
      .filter((r) => r.stock_item_id !== "")
      .map((r) => ({
        stock_item_id: Number(r.stock_item_id),
        quantity: Math.max(1, Number(r.quantity || 1)),
        unit: r.unit.trim() || "ชิ้น",
      })),
    equipment_notes: equipmentNotes.trim() || null,
    latitude: latitude.trim() !== "" ? Number(latitude) : null,
    longitude: longitude.trim() !== "" ? Number(longitude) : null,
    survey_result_notes: resultNotes.trim() || null,
  });

  const handleSaveDraft = async () => {
    if (!survey || !survey.is_accepted || survey.is_submitted) return;
    setSavingDraft(true);
    try {
      const res = await Post(`patrol-surveys/${survey.id}/draft`, {
        ...surveyPayload(),
        guard_headcount: guardHeadcount.trim() !== "" ? Number(guardHeadcount) : null,
      });
      if (res?.data?.success) {
        AddAlert(res.data.message || "บันทึกแบบร่างแล้ว", "success");
        setSurvey(res.data.data);
        // เซิร์ฟเวอร์ต่อชื่ออุปกรณ์ไว้ในข้อความให้แล้ว จึงใช้ค่าที่ส่งกลับมา
        setEquipmentNotes(res.data.data?.equipment_notes || "");
      } else {
        AddAlert(res?.data?.message || "บันทึกแบบร่างไม่สำเร็จ", "error");
      }
    } catch (err: unknown) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setSavingDraft(false);
    }
  };

  const handleSubmit = async () => {
    if (!survey || !survey.is_accepted || survey.is_submitted) return;
    const headcountNum = parseInt(guardHeadcount, 10);
    if (!headcountNum || headcountNum < 1) {
      AddAlert("กรุณาระบุจำนวนกำลังพลอย่างน้อย 1 นาย", "warning");
      return;
    }
    if (!shiftInfo.trim()) {
      AddAlert("กรุณาระบุรายละเอียดกะการทำงาน", "warning");
      return;
    }

    setSubmitting(true);
    try {
      const res = await Post(`patrol-surveys/${survey.id}/submit`, {
        ...surveyPayload(),
        guard_headcount: headcountNum,
      });

      if (res?.data?.success) {
        AddAlert(res.data.message || "ส่งผลสำรวจเรียบร้อยแล้ว", "success");
        await loadDetail();
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถส่งผลสำรวจได้", "error");
      }
    } catch (err: any) {
      const msg = err?.response?.data?.message || "เกิดข้อผิดพลาดในการส่งผลสำรวจ";
      AddAlert(msg, "error");
    } finally {
      setSubmitting(false);
    }
  };

  const openMap = () => {
    if (!survey) return;
    const q =
      latitude && longitude
        ? `${latitude},${longitude}`
        : survey.location || survey.establishment_name;
    if (q) {
      window.open(
        `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(q)}`,
        "_blank",
        "noopener,noreferrer"
      );
    }
  };

  const isSubmitted = Boolean(survey?.is_submitted);
  // ต้องกดรับงานก่อนจึงแก้ฟอร์มได้ รวมถึงงานที่ OP ส่งกลับ
  const isLocked = isSubmitted || !survey?.is_accepted;
  const isReturnedWork = survey?.status === "patrol_returned";
  const busy = submitting || savingDraft;
  const acceptHint = useLang(
    isReturnedWork ? "ขั้นตอนที่ 1: กดรับงานแก้ไขก่อนแก้ผลสำรวจ" : "ขั้นตอนที่ 1: กดรับงานก่อนเริ่มสำรวจพื้นที่",
    isReturnedWork ? "Step 1: Accept the correction before editing" : "Step 1: Accept the job before surveying"
  );
  const acceptLabel = useLang(
    isReturnedWork ? "รับทราบ/รับงานแก้ไข" : "กดรับงานและเริ่มลงพื้นที่",
    isReturnedWork ? "Acknowledge & Accept Correction" : "Accept & Start On-Site Survey"
  );
  const acceptedAtLabel = useLang("รับงานเมื่อ", "Accepted at");
  const draftSavedLabel = useLang("บันทึกร่างล่าสุด", "Draft last saved");
  const draftButtonLabel = useLang("บันทึกแบบร่าง", "Save Draft");
  const savingLabel = useLang("กำลังบันทึก...", "Saving...");

  return (
    <AppLayout
      title={survey ? `${useLang("สำรวจ", "Survey")} ${survey.survey_no}` : useLang("รายละเอียดใบสำรวจ", "Survey Details")}
      showBackButton={true}
      showHeader={true}
      showLogo={false}
      showBottomNav={true}
      containerSx={{
        backgroundColor: isDark ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{
        pt: 2,
        pb: 10,
        px: 2,
        justifyContent: "flex-start",
        alignItems: "stretch",
      }}
    >
      {loading || !survey ? (
        <Box sx={{ display: "flex", justifyContent: "center", py: 8 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      ) : (
        <Stack spacing={2} sx={{ width: "100%", minWidth: 0 }}>
          {/* Site Header Card */}
          <Paper
            elevation={0}
            sx={{
              p: 2,
              borderRadius: 3,
              border: "1px solid",
              borderColor: "divider",
            }}
          >
            <Box sx={{ display: "flex", flexWrap: "wrap", justifyContent: "space-between", alignItems: "center", gap: 0.75, mb: 1 }}>
              <Chip
                label={survey.survey_no}
                size="small"
                sx={{ bgcolor: "#0f2942", color: "#fff", fontWeight: 700, flexShrink: 0 }}
              />
              <Chip
                label={survey.status_label}
                size="small"
                color={isSubmitted ? "success" : survey.status === "patrol_returned" ? "error" : "info"}
                variant="outlined"
                sx={{
                  height: "auto",
                  minHeight: 24,
                  maxWidth: "100%",
                  py: 0.25,
                  "& .MuiChip-label": {
                    whiteSpace: "normal",
                    overflowWrap: "anywhere",
                    lineHeight: 1.3,
                  },
                }}
              />
            </Box>

            <Typography variant="h6" fontWeight={700} sx={{ lineHeight: 1.3 }}>
              {survey.establishment_name}
            </Typography>
            {survey.location && (
              <Typography variant="body2" color="text.secondary" sx={{ mt: 0.5 }}>
                {survey.location}
              </Typography>
            )}
            {survey.appointment_at && (
              <Typography variant="caption" color="text.secondary" display="block" sx={{ mt: 0.5 }}>
                วันเวลานัดเข้าสำรวจ: <strong>{survey.appointment_at}</strong>
              </Typography>
            )}

            <Stack direction="row" spacing={1} sx={{ mt: 1.5 }}>
              {survey.contact_phone && (
                <Button
                  component="a"
                  href={`tel:${survey.contact_phone}`}
                  variant="contained"
                  size="small"
                  startIcon={<Phone />}
                  sx={{ bgcolor: "#059669", "&:hover": { bgcolor: "#047857" }, flex: 1 }}
                >
                  {useLang("โทรติดต่อ", "Call")}
                </Button>
              )}
              <Button
                variant="outlined"
                size="small"
                startIcon={<MapIcon />}
                onClick={openMap}
                sx={{ flex: 1 }}
              >
                {useLang("เปิดแผนที่", "Open Map")}
              </Button>
            </Stack>

            {survey.op_review_status === "rejected" && survey.op_review_note && (
              <Alert severity="error" sx={{ mt: 1.5, py: 0.5 }}>
                <strong>{useLang("OP ส่งกลับให้แก้ไข:", "Returned by OP:")}</strong> {survey.op_review_note}
              </Alert>
            )}

            {isSubmitted ? (
              <Alert
                severity="success"
                icon={<CheckCircleOutline />}
                sx={{ mt: 1.5, borderRadius: 2 }}
              >
                {survey.status === "returned"
                  ? useLang("ผลสำรวจผ่านการตรวจสอบจาก OP และส่งให้ฝ่ายการตลาดเรียบร้อยแล้ว", "Approved by OP and sent to Marketing")
                  : useLang("ส่งผลสำรวจให้ฝ่ายปฏิบัติการ (OP) ตรวจสอบเรียบร้อยแล้ว", "Submitted to Operations (OP) for review")}
              </Alert>
            ) : survey.can_accept ? (
              <Box sx={{ mt: 1.5 }}>
              <Typography variant="body2" fontWeight={600} sx={{ mb: 1 }}>
                {acceptHint}
              </Typography>
              <Button
                fullWidth
                variant="contained"
                startIcon={<PlayArrow />}
                disabled={accepting}
                onClick={handleAccept}
                sx={{
                  bgcolor: "#d97706",
                  "&:hover": { bgcolor: "#b45309" },
                  fontWeight: 700,
                }}
              >
                {accepting ? savingLabel : acceptLabel}
              </Button>
              </Box>
            ) : null}
            {!isSubmitted && survey.is_accepted && survey.patrol_accepted_at && (
              <Typography variant="caption" color="text.secondary" display="block" sx={{ mt: 1.5 }}>
                {acceptedAtLabel} {survey.patrol_accepted_at}
              </Typography>
            )}
            {!isSubmitted && survey.is_accepted && survey.patrol_draft_saved_at && (
              <Typography variant="caption" color="text.secondary" display="block">
                {draftSavedLabel}: {survey.patrol_draft_saved_at}
              </Typography>
            )}
          </Paper>

          {/* Field Survey Form */}
          <Paper
            elevation={0}
            sx={{
              p: 2,
              borderRadius: 3,
              border: "1px solid",
              borderColor: "divider",
            }}
          >
            <Typography variant="subtitle1" fontWeight={700} sx={{ mb: 1.5 }}>
              {useLang("บันทึกข้อมูลจากการลงสำรวจพื้นที่จริง", "On-Site Survey Findings")}
            </Typography>

            <Stack spacing={2}>
              <TextField
                label={useLang("จำนวนกำลังพลที่ต้องการ (นาย) *", "Required Guards *")}
                type="number"
                size="small"
                fullWidth
                disabled={isLocked}
                value={guardHeadcount}
                onChange={(e) => setGuardHeadcount(e.target.value)}
                inputProps={{ min: 1 }}
              />

              <TextField
                label={useLang("รายละเอียดกะการทำงาน *", "Shift Details *")}
                size="small"
                fullWidth
                disabled={isLocked}
                value={shiftInfo}
                onChange={(e) => setShiftInfo(e.target.value)}
                placeholder={useLang("เช่น กลางวัน 2 นาย / กลางคืน 2 นาย", "e.g. Day 2 / Night 2")}
              />

              <TextField
                label={useLang("จุดพิเศษหน้างาน", "Special Site Points")}
                size="small"
                fullWidth
                multiline
                rows={2}
                disabled={isLocked}
                value={specialPoints}
                onChange={(e) => setSpecialPoints(e.target.value)}
                placeholder={useLang("เช่น จุดจราจร 1 จุด, ประตูหลัก, จุดเสี่ยง", "e.g. 1 traffic point, main gate")}
              />

              <Divider />

              {/* Warehouse Stock Items Picker */}
              <Box>
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1 }}>
                  <Typography variant="subtitle2" fontWeight={700}>
                    {useLang("อุปกรณ์ที่แนะนำจากคลังสินค้า", "Recommended Warehouse Equipment")}
                  </Typography>
                  {!isLocked && (
                    <Button
                      size="small"
                      startIcon={<Add />}
                      onClick={() =>
                        setEquipRows((prev) => [...prev, { stock_item_id: "", quantity: 1, unit: "ชิ้น" }])
                      }
                    >
                      {useLang("เพิ่มรายการ", "Add Item")}
                    </Button>
                  )}
                </Box>

                <Stack spacing={1.25}>
                  {equipRows.map((row, idx) => (
                    <Box
                      key={idx}
                      sx={{
                        p: 1.25,
                        borderRadius: 2,
                        border: "1px solid",
                        borderColor: "divider",
                        bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#f8fafc",
                      }}
                    >
                      <TextField
                        select
                        size="small"
                        fullWidth
                        label="เลือกอุปกรณ์ในคลัง"
                        disabled={isLocked}
                        value={row.stock_item_id}
                        onChange={(e) => {
                          const val = e.target.value;
                          setEquipRows((prev) =>
                            prev.map((r, i) => (i === idx ? { ...r, stock_item_id: val } : r))
                          );
                        }}
                        sx={{ mb: 1 }}
                      >
                        <MenuItem value="">-- ไม่เลือก / กรอกด้านล่าง --</MenuItem>
                        {stockItems.map((si) => (
                          <MenuItem key={si.id} value={String(si.id)}>
                            {si.code ? `[${si.code}] ` : ""}
                            {si.name} (คงเหลือ {si.quantity})
                          </MenuItem>
                        ))}
                      </TextField>

                      <Stack direction="row" spacing={1} alignItems="center">
                        <TextField
                          label="จำนวน"
                          type="number"
                          size="small"
                          disabled={isLocked}
                          value={row.quantity}
                          onChange={(e) => {
                            const val = Math.max(1, Number(e.target.value || 1));
                            setEquipRows((prev) =>
                              prev.map((r, i) => (i === idx ? { ...r, quantity: val } : r))
                            );
                          }}
                          inputProps={{ min: 1 }}
                          sx={{ width: 95 }}
                        />
                        <TextField
                          label="หน่วย"
                          size="small"
                          disabled={isLocked}
                          value={row.unit}
                          onChange={(e) => {
                            const val = e.target.value;
                            setEquipRows((prev) =>
                              prev.map((r, i) => (i === idx ? { ...r, unit: val } : r))
                            );
                          }}
                          sx={{ flex: 1 }}
                        />
                        {!isLocked && equipRows.length > 1 && (
                          <IconButton
                            size="small"
                            color="error"
                            onClick={() =>
                              setEquipRows((prev) => prev.filter((_, i) => i !== idx))
                            }
                          >
                            <DeleteOutline fontSize="small" />
                          </IconButton>
                        )}
                      </Stack>
                    </Box>
                  ))}
                </Stack>
              </Box>

              <TextField
                label="อุปกรณ์เพิ่มเติม (ข้อความ)"
                size="small"
                fullWidth
                multiline
                rows={2}
                disabled={isLocked}
                value={equipmentNotes}
                onChange={(e) => setEquipmentNotes(e.target.value)}
                placeholder="เช่น เสื้อจราจร 4 ตัว, ไฟฉาย 2 กระบอก"
              />

              <Divider />

              {/* GPS Capture */}
              <Box>
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 1 }}>
                  <Typography variant="subtitle2" fontWeight={700}>
                    พิกัดสถานที่ตั้ง (GPS)
                  </Typography>
                  {!isLocked && (
                    <Button
                      size="small"
                      variant="outlined"
                      startIcon={gpsLoading ? <CircularProgress size={14} /> : <MyLocation />}
                      disabled={gpsLoading}
                      onClick={handleCaptureGps}
                    >
                      ดึงพิกัดปัจจุบัน
                    </Button>
                  )}
                </Box>
                <Stack direction="row" spacing={1}>
                  <TextField
                    label="Latitude"
                    size="small"
                    fullWidth
                    disabled={isLocked}
                    value={latitude}
                    onChange={(e) => setLatitude(e.target.value)}
                  />
                  <TextField
                    label="Longitude"
                    size="small"
                    fullWidth
                    disabled={isLocked}
                    value={longitude}
                    onChange={(e) => setLongitude(e.target.value)}
                  />
                </Stack>
              </Box>

              <TextField
                label="หมายเหตุ / สภาพแวดล้อมหน้างาน"
                size="small"
                fullWidth
                multiline
                rows={3}
                disabled={isLocked}
                value={resultNotes}
                onChange={(e) => setResultNotes(e.target.value)}
              />

              {!isLocked && (
                <Button
                  fullWidth
                  variant="outlined"
                  size="large"
                  startIcon={savingDraft ? <CircularProgress size={18} color="inherit" /> : <SaveOutlined />}
                  disabled={busy}
                  onClick={handleSaveDraft}
                  sx={{ color: isDark ? "#5fd0b8" : "#1d7a68", borderColor: "#2ca58d", fontWeight: 700, borderRadius: 2 }}
                >
                  {savingDraft ? savingLabel : draftButtonLabel}
                </Button>
              )}

              {!isLocked && (
                <Button
                  fullWidth
                  variant="contained"
                  size="large"
                  startIcon={submitting ? <CircularProgress size={18} color="inherit" /> : <Send />}
                  disabled={busy}
                  onClick={handleSubmit}
                  sx={{
                    bgcolor: "#2ca58d",
                    "&:hover": { bgcolor: "#1f8a75" },
                    fontWeight: 700,
                    py: 1.25,
                    borderRadius: 2,
                  }}
                >
                  {submitting ? useLang("กำลังส่งผลสำรวจ...", "Submitting...") : useLang("ยืนยันผลสำรวจส่งให้ OP ตรวจ", "Submit Survey to OP")}
                </Button>
              )}
            </Stack>
          </Paper>
        </Stack>
      )}
    </AppLayout>
  );
};

export default PatrolSurveyDetail;
