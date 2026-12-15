import { useState, useContext, useEffect } from "react";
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
  FormControlLabel,
  Switch,
} from "@mui/material";
import { Add } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const PayrollForm = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [formDataLoading, setFormDataLoading] = useState(true);
  const [guardTypes, setGuardTypes] = useState<{ id: string; name: string }[]>([]);
  const [guards, setGuards] = useState<{ id: string; name: string }[]>([]);
  const [staffUsers, setStaffUsers] = useState<{ id: string; name: string }[]>([]);
  const [payrollTarget, setPayrollTarget] = useState<"guard" | "user">("guard");
  const [generateMode, setGenerateMode] = useState<"guard_type" | "individual">("guard_type");
  const [guardType, setGuardType] = useState<string>("");
  const [guardId, setGuardId] = useState<string>("");
  const [payrollType, setPayrollType] = useState<"monthly" | "manually">("monthly");
  const getInitialMonth = () => {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;
  };
  const getDatesFromMonth = (month: string) => {
    if (!month) return { start: "", end: "" };
    const [y, m] = month.split("-").map(Number);
    const first = new Date(y, m - 1, 1);
    const last = new Date(y, m, 0);
    return {
      start: first.toISOString().slice(0, 10),
      end: last.toISOString().slice(0, 10),
    };
  };

  const initialMonth = getInitialMonth();
  const initialDates = getDatesFromMonth(initialMonth);
  const [salaryMonth, setSalaryMonth] = useState(initialMonth);
  const [startDate, setStartDate] = useState(initialDates.start);
  const [endDate, setEndDate] = useState(initialDates.end);

  const updateDatesFromMonth = (month: string) => {
    const { start, end } = getDatesFromMonth(month);
    setStartDate(start);
    setEndDate(end);
  };

  useEffect(() => {
    const loadFormData = async () => {
      try {
        setFormDataLoading(true);
        const res = await Get("payroll/manager/form-data");
        if (res.data.success) {
          setGuardTypes(res.data.data.guard_types || []);
          setGuards(res.data.data.guards || []);
          setStaffUsers(res.data.data.staff_users || []);
        }
      } catch {
        AddAlert("ไม่สามารถโหลดข้อมูลได้", "error");
      } finally {
        setFormDataLoading(false);
      }
    };
    loadFormData();
  }, []);

  useEffect(() => {
    if (payrollType === "monthly" && salaryMonth) {
      updateDatesFromMonth(salaryMonth);
    }
  }, [payrollType, salaryMonth]);

  const handleSubmit = async () => {
    if (!startDate || !endDate) {
      AddAlert("กรุณาระบุช่วงวันที่ให้ครบถ้วน", "error");
      return;
    }
    if (generateMode === "individual") {
      if (payrollTarget === "user" && !guardId) {
        AddAlert("กรุณาเลือกพนักงาน (บัญชีพนักงาน)", "error");
        return;
      }
      if (payrollTarget === "guard" && !guardId) {
        AddAlert("กรุณาเลือกรปภ.เมื่อเลือกรายบุคคล", "error");
        return;
      }
    }
    if (new Date(startDate) > new Date(endDate)) {
      AddAlert("วันที่เริ่มต้นต้องไม่เกินวันที่สิ้นสุด", "error");
      return;
    }

    try {
      setLoading(true);
      const payload: Record<string, string> = {
        payroll_type: payrollType,
        start_date: startDate,
        end_date: endDate,
        salary_month: payrollType === "monthly" ? salaryMonth : "",
        payroll_target: payrollTarget,
      };
      if (generateMode === "individual") {
        payload.generate_mode = "individual";
        if (guardId) {
          if (payrollTarget === "user") {
            payload.user_id = guardId;
          } else {
            payload.guard_id = guardId;
          }
        }
      } else if (payrollTarget === "guard" && guardType) {
        payload.guard_type = guardType;
      }

      const res = await Post("payroll/manager/store", payload);
      if (res.data.success) {
        AddAlert(res.data.message || "สร้าง Payroll เรียบร้อยแล้ว", "success");
        navigate("/payroll-management");
      } else {
        AddAlert(res.data.message || "ไม่สามารถสร้าง Payroll ได้", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการสร้าง Payroll", "error");
    } finally {
      setLoading(false);
    }
  };

  const isDarkLoading = theme.palette.mode === "dark";

  if (formDataLoading) {
    return (
      <AppLayout showLogo={false} showHeader showBackButton onBackClick={() => navigate(-1)} title="สร้างสลิปเงินเดือน" containerSx={{ backgroundColor: isDarkLoading ? "#10221e" : "#f6f8f8" }}>
        <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", minHeight: 200 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      </AppLayout>
    );
  }

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showBottomNav
      showBackButton
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title="สร้างสลิปเงินเดือน"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 1,
        px: 0,
        pb: 18,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Box sx={{ px: 2.5, py: 2 }}>
        <Typography sx={{ fontWeight: 700, fontSize: 18, color: labelColor, mb: 2 }}>
          สร้างสลิปเงินเดือน (Generate Payroll)
        </Typography>

        <Paper
          elevation={0}
          sx={{
            borderRadius: "16px",
            p: 2.5,
            mb: 2,
            bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.2)",
          }}
        >
          <Typography sx={{ fontWeight: 600, fontSize: 14, mb: 1.5, color: secondaryColor }}>ประเภทบัญชี</Typography>
          <FormControlLabel
            control={
              <Switch
                checked={payrollTarget === "user"}
                onChange={(e) => {
                  setPayrollTarget(e.target.checked ? "user" : "guard");
                  setGuardId("");
                  setGuardType("");
                  setGenerateMode("individual");
                }}
                sx={{ "& .MuiSwitch-switchBase.Mui-checked": { color: "#2ca58d" }, "& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track": { bgcolor: "#2ca58d" } }}
              />
            }
            label={
              <Typography sx={{ fontSize: 14, fontWeight: 500, color: labelColor }}>
                {payrollTarget === "user" ? "บัญชีเงินเดือนพนักงาน (ลงเวลา/ตรวจ)" : "บัญชีเงินเดือน รปภ."}
              </Typography>
            }
            sx={{ mb: 2 }}
          />

          <Typography sx={{ fontWeight: 600, fontSize: 14, mb: 1.5, color: secondaryColor }}>โหมดการสร้าง</Typography>
          <FormControlLabel
            control={
              <Switch
                checked={generateMode === "individual"}
                onChange={(e) => {
                  setGenerateMode(e.target.checked ? "individual" : "guard_type");
                  if (e.target.checked) {
                    setGuardType("");
                  } else {
                    setGuardId("");
                  }
                }}
                disabled={payrollTarget === "user"}
                sx={{ "& .MuiSwitch-switchBase.Mui-checked": { color: "#2ca58d" }, "& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track": { bgcolor: "#2ca58d" } }}
              />
            }
            label={
              <Typography sx={{ fontSize: 14, fontWeight: 500, color: labelColor }}>
                {payrollTarget === "user" ? "รายบุคคล (พนักงาน)" : generateMode === "individual" ? "รายบุคคล" : "ตามประเภทพนักงาน"}
              </Typography>
            }
            sx={{ mb: 2 }}
          />

          {payrollTarget === "user" || generateMode === "individual" ? (
            <>
              <Typography sx={{ fontWeight: 600, fontSize: 14, mb: 2, color: secondaryColor }}>
                {payrollTarget === "user" ? "พนักงาน (บัญชีพนักงาน)" : "รปภ."}
              </Typography>
              <FormControl fullWidth size="medium" sx={{ mb: 2, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                <InputLabel>{payrollTarget === "user" ? "เลือกพนักงาน" : "เลือกรปภ."}</InputLabel>
                <Select
                  value={guardId}
                  label={payrollTarget === "user" ? "เลือกพนักงาน" : "เลือกรปภ."}
                  onChange={(e) => setGuardId(e.target.value)}
                >
                  {(payrollTarget === "user" ? staffUsers : guards).map((g) => (
                    <MenuItem key={g.id} value={g.id}>
                      {g.name}
                    </MenuItem>
                  ))}
                </Select>
              </FormControl>
            </>
          ) : (
            <>
              <Typography sx={{ fontWeight: 600, fontSize: 14, mb: 2, color: secondaryColor }}>ประเภทพนักงาน</Typography>
              <FormControl fullWidth size="medium" sx={{ mb: 2, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}>
                <InputLabel>ประเภทพนักงาน</InputLabel>
                <Select
                  value={guardType}
                  label="ประเภทพนักงาน"
                  onChange={(e) => setGuardType(e.target.value)}
                >
                  {guardTypes.map((g) => (
                    <MenuItem key={g.id || "all"} value={g.id}>
                      {g.name}
                    </MenuItem>
                  ))}
                </Select>
              </FormControl>
            </>
          )}

          <Typography sx={{ fontWeight: 600, fontSize: 14, mb: 1.5, color: secondaryColor }}>ประเภทรอบบัญชี</Typography>
          <FormControlLabel
            control={
              <Switch
                checked={payrollType === "manually"}
                onChange={(e) => setPayrollType(e.target.checked ? "manually" : "monthly")}
                sx={{ "& .MuiSwitch-switchBase.Mui-checked": { color: "#2ca58d" }, "& .MuiSwitch-switchBase.Mui-checked + .MuiSwitch-track": { bgcolor: "#2ca58d" } }}
              />
            }
            label={<Typography sx={{ fontSize: 14, fontWeight: 500, color: labelColor }}>{payrollType === "manually" ? "กำหนดช่วงวันที่เอง" : "รายเดือน"}</Typography>}
            sx={{ mb: 2 }}
          />

          {payrollType === "monthly" ? (
            <TextField
              fullWidth
              type="month"
              label="เดือนที่ต้องการสร้าง"
              value={salaryMonth}
              onChange={(e) => setSalaryMonth(e.target.value)}
              InputLabelProps={{ shrink: true }}
              sx={{ mb: 2, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
            />
          ) : (
            <Box sx={{ display: "flex", gap: 2, mb: 2, flexDirection: { xs: "column", sm: "row" } }}>
              <TextField
                fullWidth
                type="date"
                label="วันที่เริ่มต้น"
                value={startDate}
                onChange={(e) => setStartDate(e.target.value)}
                InputLabelProps={{ shrink: true }}
                sx={{ "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
              />
              <TextField
                fullWidth
                type="date"
                label="วันที่สิ้นสุด"
                value={endDate}
                onChange={(e) => setEndDate(e.target.value)}
                InputLabelProps={{ shrink: true }}
                sx={{ "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" }, "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" } }}
              />
            </Box>
          )}

          {payrollType === "monthly" && (
            <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 1 }}>
              ช่วงวันที่: {startDate && endDate ? `${startDate} ถึง ${endDate}` : "-"}
            </Typography>
          )}

          <Button
            fullWidth
            variant="contained"
            size="large"
            startIcon={loading ? <CircularProgress size={20} color="inherit" /> : <Add />}
            disabled={loading}
            onClick={handleSubmit}
            sx={{ mt: 2, py: 1.5, fontWeight: 700, borderRadius: 2, bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }}
          >
            {loading ? "กำลังสร้าง..." : "สร้าง Payroll"}
          </Button>
        </Paper>
      </Box>
    </AppLayout>
  );
};

export default PayrollForm;
