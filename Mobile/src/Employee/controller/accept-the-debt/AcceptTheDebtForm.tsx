import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  useTheme,
  IconButton,
  InputAdornment,
  Fade,
  Paper,
} from "@mui/material";
import {
  Add,
  Delete,
  Description,
  PersonOutline,
  MonetizationOnOutlined,
  ReceiptLong,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

interface GuardOption {
  id: number;
  name: string;
}

interface InstallmentRow {
  installment_date: string;
  amount: string;
}

const inputSx = (isDark: boolean) => ({
  "& .MuiOutlinedInput-root": {
    borderRadius: "12px",
    bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#ffffff",
    "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
    "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
    "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 2 },
  },
  "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
});

const AcceptTheDebtForm = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post, Put } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const isEdit = !!id;

  const [formLoading, setFormLoading] = useState(true);
  const [submitLoading, setSubmitLoading] = useState(false);
  const [guards, setGuards] = useState<GuardOption[]>([]);

  const [document_date, setDocument_date] = useState("");
  const [document_no, setDocument_no] = useState("");
  const [guard_id, setGuard_id] = useState<string>("");
  const [debtor_name, setDebtor_name] = useState("");
  const [employee_code, setEmployee_code] = useState("");
  const [start_date, setStart_date] = useState("");
  const [department, setDepartment] = useState("");
  const [company_name, setCompany_name] = useState("");
  const [description, setDescription] = useState("");
  const [incident_date, setIncident_date] = useState("");
  const [amount, setAmount] = useState("");
  const [installments, setInstallments] = useState<InstallmentRow[]>([
    { installment_date: "", amount: "" },
    { installment_date: "", amount: "" },
    { installment_date: "", amount: "" },
  ]);

  useEffect(() => {
    const today = new Date().toISOString().slice(0, 10);
    if (!isEdit) {
      setDocument_date(today);
      setIncident_date(today);
    }
  }, [isEdit]);

  useEffect(() => {
    const load = async () => {
      try {
        setFormLoading(true);
        const [formRes, detailRes] = await Promise.all([
          Get("accept-the-debt/manager/form-data"),
          isEdit && id ? Get(`accept-the-debt/manager/${id}`) : Promise.resolve(null),
        ]);

        if (formRes?.data?.success) {
          setGuards(formRes.data.data.guards || []);
        }

        if (isEdit && id && detailRes?.data?.success) {
          const d = detailRes.data.data;
          setDocument_date(d.document_date_ymd || d.document_date?.split("/").reverse().join("-") || "");
          setDocument_no(d.document_no || "");
          setGuard_id(String(d.guard_id || ""));
          setDebtor_name(d.debtor_name || "");
          setEmployee_code(d.employee_code || "");
          setStart_date(d.start_date_ymd || d.start_date?.split("/").reverse().join("-") || "");
          setDepartment(d.department || "");
          setCompany_name(d.company_name || "");
          setDescription(d.description || "");
          setIncident_date(d.incident_date_ymd || d.incident_date?.split("/").reverse().join("-") || "");
          setAmount(String(d.amount ?? ""));
          const inst = (d.installments || []).map((i: { installment_date: string; installment_date_ymd?: string; amount: number }) => ({
            installment_date: i.installment_date_ymd || i.installment_date?.split("/").reverse().join("-") || "",
            amount: String(i.amount ?? ""),
          }));
          setInstallments(inst.length > 0 ? inst : [{ installment_date: "", amount: "" }]);
        }
      } catch (e) {
        AddAlert("ไม่สามารถโหลดข้อมูลได้", "error");
        navigate("/accept-the-debt-management");
      } finally {
        setFormLoading(false);
      }
    };
    load();
  }, [isEdit, id]);

  useEffect(() => {
    if (guard_id) {
      Get(`accept-the-debt/manager/guard-details/${guard_id}`)
        .then((res) => {
          if (res?.data?.success) {
            const d = res.data.data;
            setDebtor_name(d.debtor_name || "");
            setEmployee_code(d.employee_code || "");
            setStart_date(d.start_date || "");
            setDepartment(d.department || "");
            setCompany_name(d.company_name || "");
          }
        })
        .catch(() => {});
    } else if (!guard_id) {
      setDebtor_name("");
      setEmployee_code("");
      setStart_date("");
      setDepartment("");
      setCompany_name("");
    }
  }, [guard_id]);

  const addInstallment = () => {
    setInstallments((prev) => [...prev, { installment_date: "", amount: "" }]);
  };

  const removeInstallment = (idx: number) => {
    if (installments.length <= 1) return;
    setInstallments((prev) => prev.filter((_, i) => i !== idx));
  };

  const updateInstallment = (idx: number, field: "installment_date" | "amount", value: string) => {
    setInstallments((prev) => {
      const next = [...prev];
      next[idx] = { ...next[idx], [field]: value };
      return next;
    });
  };

  const handleSubmit = async () => {
    if (!document_date) {
      AddAlert("กรุณาระบุวันที่เอกสาร", "error");
      return;
    }
    if (!guard_id) {
      AddAlert("กรุณาเลือกเจ้าหน้าที่", "error");
      return;
    }
    if (!debtor_name) {
      AddAlert("กรุณาระบุชื่อผู้รับสภาพหนี้", "error");
      return;
    }
    const amt = parseFloat(amount);
    if (isNaN(amt) || amt < 0) {
      AddAlert("กรุณาระบุจำนวนเงินที่ถูกต้อง", "error");
      return;
    }

    const instPayload = installments
      .filter((i) => i.installment_date || parseFloat(i.amount) > 0)
      .map((i) => ({
        installment_date: i.installment_date || null,
        amount: parseFloat(i.amount) || 0,
      }));

    try {
      setSubmitLoading(true);
      const payload = {
        document_date,
        document_no: document_no || undefined,
        guard_id: parseInt(guard_id, 10),
        debtor_name,
        employee_code: employee_code || undefined,
        start_date: start_date || undefined,
        department: department || undefined,
        company_name: company_name || undefined,
        description: description || undefined,
        incident_date: incident_date || undefined,
        amount: amt,
        installments: instPayload,
      };

      if (isEdit && id) {
        const res = await Put(`accept-the-debt/manager/${id}`, payload);
        if (res?.data?.success) {
          AddAlert(res.data.message || "แก้ไขสำเร็จ", "success");
          navigate("/accept-the-debt-management");
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถแก้ไขได้", "error");
        }
      } else {
        const res = await Post("accept-the-debt/manager/store", payload);
        if (res?.data?.success) {
          AddAlert(res.data.message || "สร้างสำเร็จ", "success");
          navigate("/accept-the-debt-management");
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถสร้างได้", "error");
        }
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาด", "error");
    } finally {
      setSubmitLoading(false);
    }
  };

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const SectionCard = ({ children, sx = {} }: { children: React.ReactNode; sx?: object }) => (
    <Paper
      elevation={0}
      sx={{
        p: 2.5,
        borderRadius: "16px",
        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
        border: "1px solid",
        borderColor: "rgba(44,165,141,0.2)",
        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
        ...sx,
      }}
    >
      {children}
    </Paper>
  );

  const SectionHeader = ({ icon, title }: { icon: React.ReactNode; title: string }) => (
    <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
      <Box
        sx={{
          width: 36,
          height: 36,
          borderRadius: "12px",
          bgcolor: "rgba(44,165,141,0.15)",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          color: "#2ca58d",
        }}
      >
        {icon}
      </Box>
      <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>{title}</Typography>
    </Box>
  );

  if (formLoading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showBottomNav={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title={isEdit ? "แก้ไขรับสภาพหนี้" : "สร้างรับสภาพหนี้"}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{ pt: 0, px: 0, justifyContent: "center" }}
      >
        <Box sx={{ display: "flex", flexDirection: "column", justifyContent: "center", alignItems: "center", minHeight: 280, gap: 2 }}>
          <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
          <Typography sx={{ fontSize: 14, color: secondaryColor, fontWeight: 500 }}>กำลังโหลดฟอร์ม...</Typography>
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title={isEdit ? "แก้ไขรับสภาพหนี้" : "สร้างรับสภาพหนี้"}
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{ pt: 0, px: 0, pb: 18, overflowY: "auto", alignItems: "stretch" }}
    >
      <Fade in={true} timeout={400}>
        <Box>
          {/* Header */}
          <Box
            sx={{
              px: { xs: 2.5, sm: 3 },
              pt: 3,
              pb: 4,
              borderBottomLeftRadius: 30,
              borderBottomRightRadius: 30,
              background: isDark
                ? "linear-gradient(135deg, rgba(44,165,141,0.15) 0%, rgba(16,34,30,1) 40%, #10221e 100%)"
                : "linear-gradient(135deg, rgba(44,165,141,0.08) 0%, #ffffff 35%, rgba(44,165,141,0.04) 100%)",
              boxShadow: isDark ? "0 4px 20px rgba(0,0,0,0.2)" : "0 4px 24px rgba(44,165,141,0.06)",
              mb: 3,
              position: "relative",
              overflow: "hidden",
            }}
          >
            <Box sx={{ position: "absolute", top: -40, right: -30, width: 140, height: 140, borderRadius: "50%", background: "rgba(44,165,141,0.1)", filter: "blur(8px)" }} />
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, position: "relative" }}>
              <Box sx={{ width: 48, height: 48, borderRadius: "12px", bgcolor: "#2ca58d", display: "flex", alignItems: "center", justifyContent: "center", boxShadow: "0 4px 14px rgba(44,165,141,0.4)" }}>
                <Description sx={{ color: "#fff", fontSize: 26 }} />
              </Box>
              <Box>
                <Typography sx={{ fontSize: 20, fontWeight: 800, color: labelColor, letterSpacing: -0.5 }}>
                  {isEdit ? "แก้ไขรับสภาพหนี้" : "สร้างรับสภาพหนี้"}
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, fontWeight: 500 }}>
                  หนังสือยอมรับสภาพหนี้
                </Typography>
              </Box>
            </Box>
          </Box>
        </Box>
      </Fade>

      <Box sx={{ px: { xs: 2.5, sm: 3 }, display: "flex", flexDirection: "column", gap: 2.5 }}>
        {/* ข้อมูลเอกสาร */}
        <SectionCard>
            <SectionHeader icon={<ReceiptLong sx={{ fontSize: 20 }} />} title="ข้อมูลเอกสาร" />
            <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
              <TextField
                label="วันที่เอกสาร"
                type="date"
                value={document_date}
                onChange={(e) => setDocument_date(e.target.value)}
                required
                fullWidth
                InputLabelProps={{ shrink: true }}
                sx={{ flex: 1, minWidth: 140, ...inputSx(isDark) }}
              />
              <TextField
                label="เลขที่เอกสาร"
                value={document_no}
                onChange={(e) => setDocument_no(e.target.value)}
                placeholder="ระบบสร้างอัตโนมัติถ้าว่าง"
                fullWidth
                sx={{ flex: 1, minWidth: 140, ...inputSx(isDark) }}
              />
            </Box>
          </SectionCard>

        {/* ข้อมูลพนักงาน */}
        <SectionCard>
            <SectionHeader icon={<PersonOutline sx={{ fontSize: 20 }} />} title="ข้อมูลพนักงาน" />
            <FormControl fullWidth required sx={{ mb: 2, ...inputSx(isDark) }}>
              <InputLabel>เลือกเจ้าหน้าที่</InputLabel>
              <Select value={guard_id} onChange={(e) => setGuard_id(e.target.value)} label="เลือกเจ้าหน้าที่">
                <MenuItem value="">เลือกเจ้าหน้าที่</MenuItem>
                {guards.map((g) => (
                  <MenuItem key={g.id} value={String(g.id)}>{g.name}</MenuItem>
                ))}
              </Select>
            </FormControl>
            <TextField label="ชื่อผู้รับสภาพหนี้" value={debtor_name} required fullWidth inputProps={{ readOnly: true }} placeholder="เลือกเจ้าหน้าที่เพื่อโหลดข้อมูล" sx={inputSx(isDark)} />
            <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap", mt: 2 }}>
              <TextField label="รหัสพนักงาน" value={employee_code} fullWidth sx={{ flex: 1, ...inputSx(isDark) }} inputProps={{ readOnly: true }} />
              <TextField label="วันเริ่มงาน" type="date" value={start_date} fullWidth sx={{ flex: 1, ...inputSx(isDark) }} InputLabelProps={{ shrink: true }} inputProps={{ readOnly: true }} />
            </Box>
            <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap", mt: 2 }}>
              <TextField label="ประจำหน่วยงาน" value={department} fullWidth sx={{ flex: 1, ...inputSx(isDark) }} inputProps={{ readOnly: true }} />
              <TextField label="บริษัท" value={company_name} fullWidth sx={{ flex: 1, ...inputSx(isDark) }} inputProps={{ readOnly: true }} />
            </Box>
          </SectionCard>

        {/* รายละเอียดหนี้ */}
        <SectionCard>
            <SectionHeader icon={<Description sx={{ fontSize: 20 }} />} title="รายละเอียดหนี้" />
            <TextField
              label="ยินยอมรับสภาพหนี้ความเสียหายที่เกิดขึ้น เรื่อง"
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              multiline
              rows={2}
              fullWidth
              sx={{ mb: 2, ...inputSx(isDark) }}
            />
            <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
              <TextField
                label="เหตุเกิดเมื่อวันที่"
                type="date"
                value={incident_date}
                onChange={(e) => setIncident_date(e.target.value)}
                fullWidth
                sx={{ flex: 1, ...inputSx(isDark) }}
                InputLabelProps={{ shrink: true }}
              />
              <TextField
                label="ค่าเสียหาย (บาท)"
                type="number"
                value={amount}
                onChange={(e) => setAmount(e.target.value)}
                required
                fullWidth
                sx={{ flex: 1, ...inputSx(isDark) }}
                inputProps={{ min: 0, step: 0.01 }}
                InputProps={{ startAdornment: <InputAdornment position="start">฿</InputAdornment> }}
              />
            </Box>
          </SectionCard>

        {/* ตารางผ่อนชำระ */}
        <SectionCard>
            <SectionHeader icon={<MonetizationOnOutlined sx={{ fontSize: 20 }} />} title="ตารางผ่อนชำระ" />
            <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 2 }}>หลังจากการสอบสวนแล้ว ข้าพเจ้ายินยอมให้หักเงินค่าแรงเป็นงวดๆ ดังนี้</Typography>
            {installments.map((inst, idx) => (
              <Box key={idx} sx={{ display: "flex", gap: 1.5, alignItems: "center", flexWrap: "wrap", mb: 1.5 }}>
                <Box sx={{ width: 32, height: 32, borderRadius: "10px", bgcolor: "rgba(44,165,141,0.12)", display: "flex", alignItems: "center", justifyContent: "center" }}>
                  <Typography sx={{ fontSize: 13, fontWeight: 700, color: "#2ca58d" }}>{idx + 1}</Typography>
                </Box>
                <TextField
                  label="งวดวันที่"
                  type="date"
                  value={inst.installment_date}
                  onChange={(e) => updateInstallment(idx, "installment_date", e.target.value)}
                  sx={{ flex: 1, minWidth: 140, ...inputSx(isDark) }}
                  InputLabelProps={{ shrink: true }}
                  size="small"
                />
                <TextField
                  label="จำนวนเงิน"
                  type="number"
                  value={inst.amount}
                  onChange={(e) => updateInstallment(idx, "amount", e.target.value)}
                  sx={{ flex: 1, minWidth: 100, ...inputSx(isDark) }}
                  inputProps={{ min: 0, step: 0.01 }}
                  size="small"
                />
                <IconButton onClick={() => removeInstallment(idx)} disabled={installments.length <= 1} sx={{ color: "#ef4444", "&:hover": { bgcolor: "rgba(239,68,68,0.08)" } }} size="small">
                  <Delete fontSize="small" />
                </IconButton>
              </Box>
            ))}
            <Button startIcon={<Add />} onClick={addInstallment} variant="outlined" size="small" sx={{ mt: 1, borderRadius: "10px", borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d", "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" } }}>
              เพิ่มงวด
            </Button>
          </SectionCard>

        {/* ปุ่ม */}
        <Box sx={{ display: "flex", gap: 2, mt: 1, mb: 2 }}>
            <Button
              variant="outlined"
              onClick={() => navigate(-1)}
              fullWidth
              sx={{ py: 1.5, borderRadius: "14px", borderColor: "rgba(44,165,141,0.5)", color: "#2ca58d", fontWeight: 600, "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" } }}
            >
              ยกเลิก
            </Button>
            <Button
              variant="contained"
              onClick={handleSubmit}
              disabled={submitLoading}
              fullWidth
              sx={{ py: 1.5, borderRadius: "14px", bgcolor: "#2ca58d", fontWeight: 700, boxShadow: "0 4px 20px rgba(44,165,141,0.35)", "&:hover": { bgcolor: "#248f7a", boxShadow: "0 6px 24px rgba(44,165,141,0.4)" } }}
            >
              {submitLoading ? <CircularProgress size={24} sx={{ color: "#fff" }} /> : isEdit ? "บันทึก" : "สร้าง"}
            </Button>
          </Box>
      </Box>
    </AppLayout>
  );
};

export default AcceptTheDebtForm;
