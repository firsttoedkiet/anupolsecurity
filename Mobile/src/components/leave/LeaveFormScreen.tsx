import React, { useState, useContext, useRef, useEffect } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  InputAdornment,
  IconButton,
  Paper,
  useTheme,
} from "@mui/material";
import { MobileDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import {
  CalendarToday,
  AttachFile,
  InsertDriveFile,
  Close,
  MedicalServices,
  Work,
  HistoryOutlined,
  WarningAmber,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import ApplicantSignaturePad from "@/components/leave/ApplicantSignaturePad";

type LeaveType = "personal" | "emergency_personal" | "sick" | "vacation";
type LeaveUnit = "day" | "hour" | "half_day";

type LeaveFormScreenProps = {
  historyPath: string;
  showApplicantSignature?: boolean;
};

const LeaveFormScreen = ({ historyPath, showApplicantSignature = false }: LeaveFormScreenProps) => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { PostForm, Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [leaveType, setLeaveType] = useState<LeaveType>("personal");
  const [leaveUnit, setLeaveUnit] = useState<LeaveUnit>("day");
  const [startDate, setStartDate] = useState<Dayjs | null>(null);
  const [endDate, setEndDate] = useState<Dayjs | null>(null);
  const [returnToWorkDate, setReturnToWorkDate] = useState<Dayjs | null>(null);
  const [reason, setReason] = useState("");
  const [attachment, setAttachment] = useState<File | null>(null);
  const [contactDuringLeave, setContactDuringLeave] = useState("");
  const fileInputRef = useRef<HTMLInputElement>(null);

  const [hourlyDate, setHourlyDate] = useState<Dayjs | null>(null);
  const [hourlyFromTime, setHourlyFromTime] = useState("");
  const [hourlyToTime, setHourlyToTime] = useState("");
  const [hourlyHours, setHourlyHours] = useState("");

  const [position, setPosition] = useState("");
  const [employeeCode, setEmployeeCode] = useState("");
  const [department, setDepartment] = useState("");
  const [division, setDivision] = useState("");
  const [applicantSignature, setApplicantSignature] = useState("");
  const [signatureTouched, setSignatureTouched] = useState(false);

  useEffect(() => {
    Get("leave/my-guard-details")
      .then((res) => {
        if (res?.data?.success && res?.data?.data) {
          const d = res.data.data;
          setPosition(d.position ?? "");
          setEmployeeCode(d.employee_code ?? "");
          setDepartment(d.department ?? "");
          setDivision(d.division ?? "");
        }
      })
      .catch(() => {});
  }, [Get]);

  useEffect(() => {
    if (!hourlyFromTime || !hourlyToTime) {
      setHourlyHours("");
      return;
    }
    const [fh, fm] = hourlyFromTime.split(":").map(Number);
    const [th, tm] = hourlyToTime.split(":").map(Number);
    const fromMins = (fh || 0) * 60 + (fm || 0);
    let toMins = (th || 0) * 60 + (tm || 0);
    if (toMins <= fromMins) toMins += 24 * 60;
    const diffMins = toMins - fromMins;
    const hours = Math.round((diffMins / 60) * 2) / 2;
    setHourlyHours(hours > 0 ? String(hours) : "");
  }, [hourlyFromTime, hourlyToTime]);

  const handleSubmit = async () => {
    if (leaveUnit !== "hour") {
      if (!startDate) {
        AddAlert("กรุณาเลือกวันที่เริ่มต้น", "error");
        return;
      }
      if (!endDate && leaveUnit === "day") {
        AddAlert("กรุณาเลือกวันที่สิ้นสุด", "error");
        return;
      }
    } else {
      if (!hourlyDate) {
        AddAlert("กรุณาเลือกวันที่ลา", "error");
        return;
      }
      if (!hourlyFromTime || !hourlyToTime) {
        AddAlert("กรุณาระบุเวลาเริ่มต้นและสิ้นสุด", "error");
        return;
      }
    }
    if (!reason.trim()) {
      AddAlert("กรุณาระบุเหตุผลการลา", "error");
      return;
    }
    if (showApplicantSignature && !applicantSignature) {
      setSignatureTouched(true);
      AddAlert("กรุณาลงลายเซ็นผู้ขอลา", "error");
      return;
    }

    try {
      setLoading(true);
      const fd = new FormData();
      fd.append("leave_type", leaveType);
      fd.append("leave_unit", leaveUnit);

      if (leaveUnit !== "hour") {
        fd.append("start_date", startDate!.format("YYYY-MM-DD"));
        fd.append("end_date", (leaveUnit === "half_day" ? startDate! : endDate!).format("YYYY-MM-DD"));
        if (returnToWorkDate) {
          fd.append("return_to_work_date", returnToWorkDate.format("YYYY-MM-DD"));
        }
      } else {
        fd.append("hourly_leave_date", hourlyDate!.format("YYYY-MM-DD"));
        fd.append("hourly_from_time", hourlyFromTime);
        fd.append("hourly_to_time", hourlyToTime);
        if (hourlyHours) fd.append("hourly_hours", hourlyHours);
      }

      fd.append("reason", reason);
      if (position.trim()) fd.append("position", position.trim());
      if (employeeCode.trim()) fd.append("employee_code", employeeCode.trim());
      if (department.trim()) fd.append("department", department.trim());
      if (division.trim()) fd.append("division", division.trim());
      if (contactDuringLeave.trim()) fd.append("contact_during_leave", contactDuringLeave.trim());
      if (attachment) fd.append("attachment", attachment);
      if (showApplicantSignature && applicantSignature) {
        fd.append("signature_applicant", applicantSignature);
      }

      const response = await PostForm("leave/submit", fd);

      if (response.data.success) {
        AddAlert("ส่งคำขอลาเรียบร้อยแล้ว", "success");
        navigate(historyPath);
      } else {
        AddAlert(response.data.message || "ไม่สามารถส่งคำขอลาได้", "error");
      }
    } catch (error: any) {
      const errorMessage =
        error?.response?.data?.message || "เกิดข้อผิดพลาดในการส่งคำขอลา";
      AddAlert(errorMessage, "error");
    } finally {
      setLoading(false);
    }
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (e.target.files && e.target.files[0]) {
      const file = e.target.files[0];
      if (file.size > 10 * 1024 * 1024) {
        AddAlert("ไฟล์มีขนาดเกิน 10MB", "error");
        return;
      }
      setAttachment(file);
    }
  };

  const removeAttachment = () => {
    setAttachment(null);
    if (fileInputRef.current) fileInputRef.current.value = "";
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
      title="ยื่นคำขอลา"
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
          ยื่นใบลา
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
        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
          ข้อมูลผู้ขอลา
        </Typography>
        <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5, mb: 3 }}>
          <Box>
            <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>ตำแหน่ง</Typography>
            <TextField
              fullWidth
              size="small"
              value={position}
              onChange={(e) => setPosition(e.target.value)}
              placeholder="ตำแหน่ง"
              sx={dateFieldSx}
            />
          </Box>
          <Box sx={{ display: "flex", gap: 1.5 }}>
            <Box sx={{ flex: 1 }}>
              <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>รหัส</Typography>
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
              <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>ฝ่าย</Typography>
              <TextField
                fullWidth
                size="small"
                value={division}
                onChange={(e) => setDivision(e.target.value)}
                placeholder="ฝ่าย"
                sx={dateFieldSx}
              />
            </Box>
          </Box>
          <Box>
            <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>หน่วยงาน</Typography>
            <TextField
              fullWidth
              size="small"
              value={department}
              onChange={(e) => setDepartment(e.target.value)}
              placeholder="กรอกหน่วยงาน"
              sx={dateFieldSx}
            />
          </Box>
        </Box>

        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
          ประเภทการลา
        </Typography>
        <Box sx={{ display: "flex", gap: 0, mb: 3, bgcolor: "rgba(44,165,141,0.08)", borderRadius: "12px", p: "4px" }}>
          <Button
            fullWidth
            disableElevation
            disableRipple
            onClick={() => setLeaveType("personal")}
            startIcon={<Work sx={{ fontSize: "18px !important", color: leaveType === "personal" ? "#2ca58d" : secondaryColor }} />}
            sx={{
              borderRadius: "10px",
              py: 1.1,
              textTransform: "none",
              fontWeight: leaveType === "personal" ? 700 : 500,
              fontSize: 15,
              transition: "all 0.2s ease",
              bgcolor: leaveType === "personal" ? (theme.palette.mode === "dark" ? "rgba(44,165,141,0.2)" : "white") : "transparent",
              color: leaveType === "personal" ? "#2ca58d" : secondaryColor,
              boxShadow: leaveType === "personal" ? (theme.palette.mode === "dark" ? "none" : "0 2px 8px rgba(0,0,0,0.06)") : "none",
              "&:hover": { bgcolor: leaveType === "personal" ? (theme.palette.mode === "dark" ? "rgba(44,165,141,0.25)" : "white") : "rgba(44,165,141,0.06)" },
            }}
          >
            ลากิจ
          </Button>
          <Button
            fullWidth
            disableElevation
            disableRipple
            onClick={() => setLeaveType("emergency_personal")}
            startIcon={<WarningAmber sx={{ fontSize: "18px !important", color: leaveType === "emergency_personal" ? "#f59e0b" : secondaryColor }} />}
            sx={{
              borderRadius: "10px",
              py: 1.1,
              textTransform: "none",
              fontWeight: leaveType === "emergency_personal" ? 700 : 500,
              fontSize: 15,
              transition: "all 0.2s ease",
              bgcolor: leaveType === "emergency_personal" ? (theme.palette.mode === "dark" ? "rgba(245,158,11,0.2)" : "white") : "transparent",
              color: leaveType === "emergency_personal" ? "#f59e0b" : secondaryColor,
              boxShadow: leaveType === "emergency_personal" ? (theme.palette.mode === "dark" ? "none" : "0 2px 8px rgba(0,0,0,0.06)") : "none",
              "&:hover": { bgcolor: leaveType === "emergency_personal" ? (theme.palette.mode === "dark" ? "rgba(245,158,11,0.25)" : "white") : "rgba(44,165,141,0.06)" },
            }}
          >
            ลากิจฉุกเฉิน
          </Button>
          <Button fullWidth variant={leaveType === "vacation" ? "contained" : "outlined"} onClick={() => setLeaveType("vacation")}>พักร้อน</Button>
            <Button
            fullWidth
            disableElevation
            disableRipple
            onClick={() => setLeaveType("sick")}
            startIcon={<MedicalServices sx={{ fontSize: "18px !important", color: leaveType === "sick" ? "#e07c4c" : secondaryColor }} />}
            sx={{
              borderRadius: "10px",
              py: 1.1,
              textTransform: "none",
              fontWeight: leaveType === "sick" ? 700 : 500,
              fontSize: 15,
              transition: "all 0.2s ease",
              bgcolor: leaveType === "sick" ? (theme.palette.mode === "dark" ? "rgba(224,124,76,0.2)" : "white") : "transparent",
              color: leaveType === "sick" ? "#e07c4c" : secondaryColor,
              boxShadow: leaveType === "sick" ? (theme.palette.mode === "dark" ? "none" : "0 2px 8px rgba(0,0,0,0.06)") : "none",
              "&:hover": { bgcolor: leaveType === "sick" ? (theme.palette.mode === "dark" ? "rgba(224,124,76,0.25)" : "white") : "rgba(44,165,141,0.06)" },
            }}
          >
            ลาป่วย
          </Button>
        </Box>

        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
          รูปแบบการลา
        </Typography>
        <Box sx={{ display: "flex", gap: 1, mb: 3 }}>
          <Button
            fullWidth
            variant={leaveUnit === "day" ? "contained" : "outlined"}
            onClick={() => setLeaveUnit("day")}
            sx={{
              borderRadius: "10px",
              textTransform: "none",
              fontWeight: 600,
              fontSize: 14,
              py: 1,
              ...(leaveUnit === "day" ? { bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } } : { borderColor: "rgba(44,165,141,0.5)", color: secondaryColor }),
            }}
          >
            ลาวัน
          </Button>
          <Button fullWidth variant={leaveUnit === "half_day" ? "contained" : "outlined"} onClick={() => setLeaveUnit("half_day")}>ครึ่งวัน</Button>
            <Button
            fullWidth
            variant={leaveUnit === "hour" ? "contained" : "outlined"}
            onClick={() => setLeaveUnit("hour")}
            sx={{
              borderRadius: "10px",
              textTransform: "none",
              fontWeight: 600,
              fontSize: 14,
              py: 1,
              ...(leaveUnit === "hour" ? { bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } } : { borderColor: "rgba(44,165,141,0.5)", color: secondaryColor }),
            }}
          >
            ลาชั่วโมง
          </Button>
        </Box>

        {leaveUnit !== "hour" ? (
          <>
            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>ช่วงวันที่ลา</Typography>
            <Box sx={{ display: "flex", gap: 1.5, mb: 2 }}>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>วันที่เริ่มต้น</Typography>
                <MobileDatePicker
                  value={startDate}
                  onChange={(val) => {
                    setStartDate(val);
                    if (val && endDate && val.isAfter(endDate)) setEndDate(val);
                  }}
                  closeOnSelect={false}
                  views={["year", "month", "day"]}
                  minDate={dayjs()}
                  format="DD/MM/BBBB"
                  slots={{
                    textField: (params) => (
                      <TextField
                        {...params}
                        fullWidth
                        size="small"
                        placeholder="เลือกวันที่"
                        value={startDate ? startDate.format("DD/MM/BBBB") : ""}
                        InputProps={{
                          ...params.InputProps,
                          readOnly: true,
                          endAdornment: <InputAdornment position="end"><CalendarToday sx={{ fontSize: 17, color: "#2ca58d" }} /></InputAdornment>,
                        }}
                        sx={dateFieldSx}
                      />
                    ),
                  }}
                  slotProps={{ calendarHeader: { format: "MMMM BBBB" }, actionBar: { actions: ["clear", "cancel", "accept"] } }}
                />
              </Box>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>วันที่สิ้นสุด</Typography>
                <MobileDatePicker
                  value={endDate}
                  onChange={(val) => setEndDate(val)}
                  closeOnSelect={false}
                  views={["year", "month", "day"]}
                  minDate={startDate || dayjs()}
                  format="DD/MM/BBBB"
                  slots={{
                    textField: (params) => (
                      <TextField
                        {...params}
                        fullWidth
                        size="small"
                        placeholder="เลือกวันที่"
                        value={endDate ? endDate.format("DD/MM/BBBB") : ""}
                        InputProps={{
                          ...params.InputProps,
                          readOnly: true,
                          endAdornment: <InputAdornment position="end"><CalendarToday sx={{ fontSize: 17, color: "#2ca58d" }} /></InputAdornment>,
                        }}
                        sx={dateFieldSx}
                      />
                    ),
                  }}
                  slotProps={{ calendarHeader: { format: "MMMM BBBB" }, actionBar: { actions: ["clear", "cancel", "accept"] } }}
                />
              </Box>
            </Box>
            <Box sx={{ mb: 3 }}>
              <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>วันที่กลับเข้าปฏิบัติหน้าที่</Typography>
              <MobileDatePicker
                value={returnToWorkDate}
                onChange={(val) => setReturnToWorkDate(val)}
                closeOnSelect={false}
                views={["year", "month", "day"]}
                minDate={endDate || dayjs()}
                format="DD/MM/BBBB"
                slots={{
                  textField: (params) => (
                    <TextField
                      {...params}
                      fullWidth
                      size="small"
                      placeholder="เลือกวันที่ (เมื่อครบกำหนดการลา)"
                      value={returnToWorkDate ? returnToWorkDate.format("DD/MM/BBBB") : ""}
                      InputProps={{
                        ...params.InputProps,
                        readOnly: true,
                        endAdornment: <InputAdornment position="end"><CalendarToday sx={{ fontSize: 17, color: "#2ca58d" }} /></InputAdornment>,
                      }}
                      sx={dateFieldSx}
                    />
                  ),
                }}
                slotProps={{ calendarHeader: { format: "MMMM BBBB" }, actionBar: { actions: ["clear", "cancel", "accept"] } }}
              />
            </Box>
          </>
        ) : (
          <>
            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>ช่วงวันและเวลาลา</Typography>
            <Box sx={{ display: "flex", gap: 1.5, mb: 2 }}>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>วันที่ลา</Typography>
                <MobileDatePicker
                  value={hourlyDate}
                  onChange={(val) => setHourlyDate(val)}
                  closeOnSelect={false}
                  views={["year", "month", "day"]}
                  minDate={dayjs()}
                  format="DD/MM/BBBB"
                  slots={{
                    textField: (params) => (
                      <TextField
                        {...params}
                        fullWidth
                        size="small"
                        placeholder="เลือกวันที่"
                        value={hourlyDate ? hourlyDate.format("DD/MM/BBBB") : ""}
                        InputProps={{
                          ...params.InputProps,
                          readOnly: true,
                          endAdornment: <InputAdornment position="end"><CalendarToday sx={{ fontSize: 17, color: "#2ca58d" }} /></InputAdornment>,
                        }}
                        sx={dateFieldSx}
                      />
                    ),
                  }}
                  slotProps={{ calendarHeader: { format: "MMMM BBBB" }, actionBar: { actions: ["clear", "cancel", "accept"] } }}
                />
              </Box>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>จำนวนชั่วโมง (คำนวณอัตโนมัติ)</Typography>
                <TextField
                  fullWidth
                  size="small"
                  type="number"
                  inputProps={{ step: 0.5, min: 0, readOnly: true }}
                  value={hourlyHours}
                  placeholder="ชม."
                  sx={{ ...dateFieldSx, "& .MuiInputBase-input.Mui-readOnly": { cursor: "default", WebkitTextFillColor: "inherit" } }}
                />
              </Box>
            </Box>
            <Box sx={{ display: "flex", gap: 1.5, mb: 3 }}>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>ตั้งแต่เวลา</Typography>
                <TextField
                  fullWidth
                  size="small"
                  type="time"
                  value={hourlyFromTime}
                  onChange={(e) => setHourlyFromTime(e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  sx={dateFieldSx}
                />
              </Box>
              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5, fontWeight: 500 }}>ถึงเวลา</Typography>
                <TextField
                  fullWidth
                  size="small"
                  type="time"
                  value={hourlyToTime}
                  onChange={(e) => setHourlyToTime(e.target.value)}
                  InputLabelProps={{ shrink: true }}
                  sx={dateFieldSx}
                />
              </Box>
            </Box>
          </>
        )}

        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>เหตุผลการลา</Typography>
        <TextField
          fullWidth
          multiline
          rows={4}
          value={reason}
          onChange={(e) => setReason(e.target.value)}
          placeholder="ระบุเหตุผลการลา..."
          sx={{
            mb: 2,
            "& .MuiOutlinedInput-root": {
              borderRadius: "12px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              fontSize: 14,
              "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
              "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
              "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
            },
          }}
        />

        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>ติดต่อได้ระหว่างลา (ถ้ามี)</Typography>
        <TextField
          fullWidth
          multiline
          rows={2}
          value={contactDuringLeave}
          onChange={(e) => setContactDuringLeave(e.target.value)}
          placeholder="ที่อยู่หรือเบอร์โทรติดต่อ..."
          sx={{
            mb: 3,
            "& .MuiOutlinedInput-root": {
              borderRadius: "12px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              fontSize: 14,
              "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
              "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
              "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
            },
          }}
        />

        <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>เอกสารแนบ</Typography>
        <input type="file" hidden ref={fileInputRef} onChange={handleFileSelect} accept="image/*,.pdf" />
        {attachment ? (
          <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, p: 1.5, bgcolor: "rgba(44,165,141,0.08)", borderRadius: "12px", border: "1px solid", borderColor: "rgba(44,165,141,0.25)" }}>
            <Box sx={{ width: 36, height: 36, borderRadius: 2, bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center" }}>
              <InsertDriveFile sx={{ color: "white", fontSize: 20 }} />
            </Box>
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor, overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>{attachment.name}</Typography>
              <Typography sx={{ fontSize: 11, color: secondaryColor }}>{(attachment.size / 1024).toFixed(0)} KB</Typography>
            </Box>
            <IconButton size="small" onClick={removeAttachment} sx={{ bgcolor: "rgba(44,165,141,0.1)", "&:hover": { bgcolor: "rgba(239,68,68,0.15)" } }}>
              <Close sx={{ fontSize: 16, color: secondaryColor }} />
            </IconButton>
          </Box>
        ) : (
          <Box
            onClick={() => fileInputRef.current?.click()}
            sx={{
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              justifyContent: "center",
              gap: 0.8,
              py: 2.5,
              border: "2px dashed",
              borderColor: "rgba(44,165,141,0.3)",
              borderRadius: "16px",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "rgba(44,165,141,0.04)",
              cursor: "pointer",
              transition: "all 0.2s ease",
              "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
              "&:active": { transform: "scale(0.99)" },
            }}
          >
            <AttachFile sx={{ color: "#2ca58d", fontSize: 22, transform: "rotate(45deg)" }} />
            <Typography sx={{ color: secondaryColor, fontSize: 14, fontWeight: 500 }}>แนบใบรับรองแพทย์ (ถ้ามี)</Typography>
          </Box>
        )}

        {showApplicantSignature && (
          <Box sx={{ mt: 3 }}>
            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 15, mb: 1.5 }}>
              ลงชื่อผู้ขอลา <Typography component="span" sx={{ color: "#ef4444", fontSize: 14 }}>*</Typography>
            </Typography>
            <ApplicantSignaturePad
              value={applicantSignature}
              onChange={(url) => {
                setApplicantSignature(url);
                if (url) setSignatureTouched(false);
              }}
              error={signatureTouched && !applicantSignature}
            />
          </Box>
        )}
      </Paper>

      <Box sx={{ px: 2, pt: 2, display: "flex", justifyContent: "flex-end" }}>
        <Button
          size="small"
          endIcon={<HistoryOutlined sx={{ fontSize: "16px !important" }} />}
          onClick={() => navigate(historyPath)}
          sx={{ textTransform: "none", fontWeight: 600, fontSize: 13, color: "#2ca58d", borderRadius: "12px", px: 1.5, "&:hover": { bgcolor: "rgba(44,165,141,0.08)" } }}
        >
          ดูประวัติการลา
        </Button>
      </Box>

      <Box sx={{ px: 3, pt: 2, pb: 8, display: "flex", justifyContent: "center" }}>
        <Button
          variant="contained"
          sx={{
            width: "90%",
            minWidth: 300,
            maxWidth: 360,
            py: 1.8,
            borderRadius: "16px",
            textTransform: "none",
            fontWeight: 700,
            fontSize: 17,
            letterSpacing: 0.5,
            bgcolor: "#2ca58d",
            color: "white",
            boxShadow: "0 4px 20px rgba(44,165,141,0.35)",
            transition: "all 0.2s ease",
            "&:hover": { bgcolor: "#248f7a", boxShadow: "0 6px 24px rgba(44,165,141,0.4)" },
            "&:active": { transform: "scale(0.98)" },
            "&:disabled": { bgcolor: "grey.400", color: "white", boxShadow: "none" },
          }}
          onClick={handleSubmit}
          disabled={loading}
        >
          {loading ? (
            <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
              <CircularProgress size={20} color="inherit" />
              กำลังส่งคำขอ...
            </Box>
          ) : (
            "ส่งคำขอ"
          )}
        </Button>
      </Box>
    </AppLayout>
  );
};

export default LeaveFormScreen;
