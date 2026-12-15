import React, { useState, useContext, useEffect } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  Paper,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  useTheme,
} from "@mui/material";
import { MobileDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import { HistoryOutlined } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import ApplicantSignaturePad from "@/components/leave/ApplicantSignaturePad";

type TitlePrefix = "mr" | "mrs" | "miss";

type ResignationFormScreenProps = {
  historyPath: string;
};

const TITLE_PREFIX_OPTIONS: { value: TitlePrefix; label: string }[] = [
  { value: "mr", label: "นาย" },
  { value: "mrs", label: "นาง" },
  { value: "miss", label: "นางสาว" },
];

const ResignationFormScreen = ({ historyPath }: ResignationFormScreenProps) => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Post, Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [prefillLoading, setPrefillLoading] = useState(true);
  const [titlePrefix, setTitlePrefix] = useState<TitlePrefix>("mr");
  const [fullName, setFullName] = useState("");
  const [employeeCode, setEmployeeCode] = useState("");
  const [position, setPosition] = useState("");
  const [department, setDepartment] = useState("");
  const [phone, setPhone] = useState("");
  const [formDate, setFormDate] = useState<Dayjs | null>(dayjs());
  const [resignEffectiveDate, setResignEffectiveDate] = useState<Dayjs | null>(null);
  const [resignationReason, setResignationReason] = useState("");
  const [applicantSignature, setApplicantSignature] = useState("");
  const [signatureTouched, setSignatureTouched] = useState(false);

  useEffect(() => {
    Get("resignation-form/my-details")
      .then((res) => {
        if (res?.data?.success && res?.data?.data) {
          const d = res.data.data;
          if (d.title_prefix === "mr" || d.title_prefix === "mrs" || d.title_prefix === "miss") {
            setTitlePrefix(d.title_prefix);
          }
          setFullName(d.full_name ?? "");
          setEmployeeCode(d.employee_code ?? "");
          setPosition(d.position ?? "");
          setDepartment(d.department ?? "");
          setPhone(d.phone ?? "");
        }
      })
      .catch(() => {})
      .finally(() => setPrefillLoading(false));
  }, [Get]);

  const handleSubmit = async () => {
    if (!fullName.trim()) {
      AddAlert("กรุณาระบุชื่อ-นามสกุล", "error");
      return;
    }
    if (!formDate) {
      AddAlert("กรุณาเลือกวันที่เขียนใบ", "error");
      return;
    }
    if (!resignEffectiveDate) {
      AddAlert("กรุณาเลือกวันที่มีผลลาออก", "error");
      return;
    }
    if (!applicantSignature) {
      setSignatureTouched(true);
      AddAlert("กรุณาลงลายเซ็นผู้ขอลาออก", "error");
      return;
    }

    try {
      setLoading(true);
      const payload = {
        title_prefix: titlePrefix,
        full_name: fullName.trim(),
        employee_code: employeeCode.trim() || undefined,
        position: position.trim() || undefined,
        department: department.trim() || undefined,
        phone: phone.trim() || undefined,
        form_date: formDate.format("YYYY-MM-DD"),
        resign_effective_date: resignEffectiveDate.format("YYYY-MM-DD"),
        resignation_reason: resignationReason.trim() || undefined,
        signature_applicant: applicantSignature,
      };

      const response = await Post("resignation-form/submit", payload);

      if (response.data.success) {
        AddAlert("บันทึกใบลาออกเรียบร้อย", "success");
        navigate(historyPath);
      } else {
        AddAlert(response.data.message || "ไม่สามารถบันทึกใบลาออกได้", "error");
      }
    } catch (error: unknown) {
      const err = error as { response?: { data?: { message?: string } } };
      const errorMessage =
        err?.response?.data?.message || "เกิดข้อผิดพลาดในการบันทึกใบลาออก";
      AddAlert(errorMessage, "error");
    } finally {
      setLoading(false);
    }
  };

  const dateFieldSx = {
    "& .MuiOutlinedInput-root": {
      borderRadius: "12px",
      bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
      fontSize: 14,
      "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
    },
  };

  const labelColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342";
  const secondaryColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342";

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
      title="ใบลาออก"
      containerSx={{
        backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
      }}
    >
      <Box sx={{ textAlign: "center", pt: 1, pb: 2 }}>
        <Typography sx={{ fontWeight: 700, fontSize: 20, color: labelColor, letterSpacing: 0.3 }}>
          ยื่นใบลาออก
        </Typography>
      </Box>

      <Paper
        elevation={0}
        sx={{
          mx: 2,
          borderRadius: "16px",
          p: 2.5,
          bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
          border: "1px solid",
          borderColor: "rgba(44,165,141,0.2)",
          boxShadow: theme.palette.mode === "dark" ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
        }}
      >
        {prefillLoading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
            <CircularProgress size={32} sx={{ color: "#2ca58d" }} />
          </Box>
        ) : (
          <>
            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
              ข้อมูลผู้ขอลาออก
            </Typography>
            <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5, mb: 3 }}>
              <FormControl fullWidth size="small" sx={dateFieldSx}>
                <InputLabel id="title-prefix-label">คำนำหน้า</InputLabel>
                <Select
                  labelId="title-prefix-label"
                  label="คำนำหน้า"
                  value={titlePrefix}
                  onChange={(e) => setTitlePrefix(e.target.value as TitlePrefix)}
                >
                  {TITLE_PREFIX_OPTIONS.map((opt) => (
                    <MenuItem key={opt.value} value={opt.value}>
                      {opt.label}
                    </MenuItem>
                  ))}
                </Select>
              </FormControl>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  ชื่อ-นามสกุล <span style={{ color: "#e53935" }}>*</span>
                </Typography>
                <TextField
                  fullWidth
                  size="small"
                  required
                  value={fullName}
                  onChange={(e) => setFullName(e.target.value)}
                  placeholder="ชื่อ-นามสกุล"
                  sx={dateFieldSx}
                />
              </Box>
              <Box sx={{ display: "flex", gap: 1.5 }}>
                <Box sx={{ flex: 1 }}>
                  <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                    รหัสพนักงาน
                  </Typography>
                  <TextField
                    fullWidth
                    size="small"
                    value={employeeCode}
                    onChange={(e) => setEmployeeCode(e.target.value)}
                    placeholder="รหัสพนักงาน"
                    sx={dateFieldSx}
                  />
                </Box>
                <Box sx={{ flex: 1 }}>
                  <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                    เบอร์โทร
                  </Typography>
                  <TextField
                    fullWidth
                    size="small"
                    value={phone}
                    onChange={(e) => setPhone(e.target.value)}
                    placeholder="เบอร์โทร"
                    sx={dateFieldSx}
                  />
                </Box>
              </Box>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  ตำแหน่ง
                </Typography>
                <TextField
                  fullWidth
                  size="small"
                  value={position}
                  onChange={(e) => setPosition(e.target.value)}
                  placeholder="ตำแหน่ง"
                  sx={dateFieldSx}
                />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  หน่วยงาน
                </Typography>
                <TextField
                  fullWidth
                  size="small"
                  value={department}
                  onChange={(e) => setDepartment(e.target.value)}
                  placeholder="หน่วยงาน"
                  sx={dateFieldSx}
                />
              </Box>
            </Box>

            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
              รายละเอียดการลาออก
            </Typography>
            <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5, mb: 3 }}>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  วันที่เขียนใบ <span style={{ color: "#e53935" }}>*</span>
                </Typography>
                <MobileDatePicker
                  value={formDate}
                  onChange={(v) => setFormDate(v)}
                  slotProps={{
                    textField: { fullWidth: true, size: "small", sx: dateFieldSx },
                  }}
                />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  มีผลลาออกตั้งแต่วันที่ <span style={{ color: "#e53935" }}>*</span>
                </Typography>
                <MobileDatePicker
                  value={resignEffectiveDate}
                  onChange={(v) => setResignEffectiveDate(v)}
                  slotProps={{
                    textField: { fullWidth: true, size: "small", sx: dateFieldSx },
                  }}
                />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>
                  เหตุผลการลาออก
                </Typography>
                <TextField
                  fullWidth
                  multiline
                  minRows={3}
                  value={resignationReason}
                  onChange={(e) => setResignationReason(e.target.value)}
                  placeholder="ระบุเหตุผลการลาออก"
                  sx={dateFieldSx}
                />
              </Box>
            </Box>

            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1 }}>
              ลายเซ็นผู้ขอลาออก <span style={{ color: "#e53935" }}>*</span>
            </Typography>
            <ApplicantSignaturePad
              value={applicantSignature}
              onChange={(v) => {
                setApplicantSignature(v);
                if (v) setSignatureTouched(false);
              }}
              error={signatureTouched && !applicantSignature}
            />

            <Button
              fullWidth
              variant="contained"
              disabled={loading}
              onClick={handleSubmit}
              sx={{
                mt: 3,
                py: 1.4,
                borderRadius: "12px",
                textTransform: "none",
                fontWeight: 700,
                fontSize: 16,
                bgcolor: "#2ca58d",
                "&:hover": { bgcolor: "#238f7a" },
              }}
            >
              {loading ? <CircularProgress size={24} color="inherit" /> : "บันทึกใบลาออก"}
            </Button>

            <Button
              fullWidth
              variant="text"
              startIcon={<HistoryOutlined />}
              onClick={() => navigate(historyPath)}
              sx={{
                mt: 1,
                textTransform: "none",
                color: secondaryColor,
                fontWeight: 600,
              }}
            >
              ดูประวัติใบลาออก
            </Button>
          </>
        )}
      </Paper>
    </AppLayout>
  );
};

export default ResignationFormScreen;
