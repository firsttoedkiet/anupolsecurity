import { useContext, useState } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  IconButton,
  useTheme,
} from "@mui/material";
import { Add, DeleteOutline } from "@mui/icons-material";
import { HttpContext, MainContext } from "@/context/Context";

export type SlipLine = { label: string; amount: string };

export type SlipFieldsState = {
  slip_bonus: string;
  slip_position_allowance: string;
  slip_welfare: string;
  slip_holiday_pay: string;
  slip_travel_allowance: string;
  slip_night_shift_allowance: string;
  slip_diligence_allowance: string;
  slip_housing_deduction: string;
  slip_loan_deduction: string;
  slip_extra_earnings: SlipLine[];
  slip_extra_deductions: SlipLine[];
};

const numStr = (v: unknown): string => {
  const n = parseFloat(String(v ?? 0));
  return isNaN(n) ? "0" : String(n);
};

export const slipFieldsFromApi = (raw: Record<string, unknown> | undefined): SlipFieldsState => {
  const extraEarn = Array.isArray(raw?.slip_extra_earnings)
    ? (raw!.slip_extra_earnings as Array<{ label?: string; amount?: number }>).map((r) => ({
        label: r.label ?? "",
        amount: numStr(r.amount),
      }))
    : [{ label: "", amount: "" }];
  const extraDed = Array.isArray(raw?.slip_extra_deductions)
    ? (raw!.slip_extra_deductions as Array<{ label?: string; amount?: number }>).map((r) => ({
        label: r.label ?? "",
        amount: numStr(r.amount),
      }))
    : [{ label: "", amount: "" }];

  return {
    slip_bonus: numStr(raw?.slip_bonus),
    slip_position_allowance: numStr(raw?.slip_position_allowance),
    slip_welfare: numStr(raw?.slip_welfare),
    slip_holiday_pay: numStr(raw?.slip_holiday_pay),
    slip_travel_allowance: numStr(raw?.slip_travel_allowance),
    slip_night_shift_allowance: numStr(raw?.slip_night_shift_allowance),
    slip_diligence_allowance: numStr(raw?.slip_diligence_allowance),
    slip_housing_deduction: numStr(raw?.slip_housing_deduction),
    slip_loan_deduction: numStr(raw?.slip_loan_deduction),
    slip_extra_earnings: extraEarn.length ? extraEarn : [{ label: "", amount: "" }],
    slip_extra_deductions: extraDed.length ? extraDed : [{ label: "", amount: "" }],
  };
};

type Props = {
  payrollId: string | number;
  initialFields: SlipFieldsState;
  onSaved: () => void;
  onCancel: () => void;
};

const PayrollSlipEditForm = ({ payrollId, initialFields, onSaved, onCancel }: Props) => {
  const theme = useTheme();
  const { Put } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const [fields, setFields] = useState<SlipFieldsState>(initialFields);
  const [saving, setSaving] = useState(false);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const setFixed = (key: keyof SlipFieldsState, value: string) => {
    setFields((prev) => ({ ...prev, [key]: value }));
  };

  const updateLine = (
    kind: "slip_extra_earnings" | "slip_extra_deductions",
    index: number,
    key: "label" | "amount",
    value: string
  ) => {
    setFields((prev) => {
      const rows = [...prev[kind]];
      rows[index] = { ...rows[index], [key]: value };
      return { ...prev, [kind]: rows };
    });
  };

  const addLine = (kind: "slip_extra_earnings" | "slip_extra_deductions") => {
    setFields((prev) => ({ ...prev, [kind]: [...prev[kind], { label: "", amount: "" }] }));
  };

  const removeLine = (kind: "slip_extra_earnings" | "slip_extra_deductions", index: number) => {
    setFields((prev) => {
      const rows = prev[kind].filter((_, i) => i !== index);
      return { ...prev, [kind]: rows.length ? rows : [{ label: "", amount: "" }] };
    });
  };

  const handleSave = async () => {
    try {
      setSaving(true);
      const payload = {
        slip_bonus: fields.slip_bonus,
        slip_position_allowance: fields.slip_position_allowance,
        slip_welfare: fields.slip_welfare,
        slip_holiday_pay: fields.slip_holiday_pay,
        slip_travel_allowance: fields.slip_travel_allowance,
        slip_night_shift_allowance: fields.slip_night_shift_allowance,
        slip_diligence_allowance: fields.slip_diligence_allowance,
        slip_housing_deduction: fields.slip_housing_deduction,
        slip_loan_deduction: fields.slip_loan_deduction,
        slip_extra_earnings: fields.slip_extra_earnings.map((r) => ({
          label: r.label,
          amount: r.amount || "0",
        })),
        slip_extra_deductions: fields.slip_extra_deductions.map((r) => ({
          label: r.label,
          amount: r.amount || "0",
        })),
      };
      const res = await Put(`payroll/manager/${payrollId}/slip`, payload);
      if (res.data.success) {
        AddAlert(res.data.message || "บันทึกรายการสลิปเรียบร้อยแล้ว", "success");
        onSaved();
      } else {
        AddAlert(res.data.message || "บันทึกไม่สำเร็จ", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการบันทึก", "error");
    } finally {
      setSaving(false);
    }
  };

  const fixedField = (label: string, key: keyof SlipFieldsState) => (
    <TextField
      key={key}
      fullWidth
      size="small"
      type="number"
      label={label}
      value={fields[key] as string}
      onChange={(e) => setFixed(key, e.target.value)}
      inputProps={{ min: 0, step: "0.01" }}
      sx={{ mb: 1.5, "& .Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d" } }}
    />
  );

  const lineBlock = (
    title: string,
    kind: "slip_extra_earnings" | "slip_extra_deductions",
    addLabel: string
  ) => (
    <Box sx={{ mb: 2 }}>
      <Typography sx={{ fontSize: 13, fontWeight: 600, color: secondaryColor, mb: 1 }}>{title}</Typography>
      {fields[kind].map((row, idx) => (
        <Box key={`${kind}-${idx}`} sx={{ display: "flex", gap: 1, mb: 1, alignItems: "flex-start" }}>
          <TextField
            size="small"
            label="รายการ"
            value={row.label}
            onChange={(e) => updateLine(kind, idx, "label", e.target.value)}
            sx={{ flex: 1.2 }}
          />
          <TextField
            size="small"
            type="number"
            label="จำนวน"
            value={row.amount}
            onChange={(e) => updateLine(kind, idx, "amount", e.target.value)}
            inputProps={{ min: 0, step: "0.01" }}
            sx={{ flex: 0.8 }}
          />
          <IconButton size="small" onClick={() => removeLine(kind, idx)} sx={{ mt: 0.5 }} aria-label="ลบแถว">
            <DeleteOutline fontSize="small" />
          </IconButton>
        </Box>
      ))}
      <Button size="small" startIcon={<Add />} onClick={() => addLine(kind)} sx={{ color: "#2ca58d", textTransform: "none" }}>
        {addLabel}
      </Button>
    </Box>
  );

  return (
    <Box
      sx={{
        p: 2,
        borderRadius: "12px",
        bgcolor: isDark ? "rgba(10,35,66,0.5)" : "#fff",
        border: "1px solid rgba(44,165,141,0.35)",
        mb: 2,
      }}
    >
      <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor, mb: 2 }}>แก้ไขรายการรับ/หัก</Typography>
      <Typography sx={{ fontSize: 12, fontWeight: 600, color: "#2ca58d", mb: 1 }}>รายได้</Typography>
      {fixedField("ค่าตอบแทน", "slip_bonus")}
      {fixedField("ค่าตำแหน่ง", "slip_position_allowance")}
      {fixedField("ค่าบริการ", "slip_welfare")}
      {fixedField("ค่าประสบการณ์", "slip_holiday_pay")}
      {fixedField("ค่าน้ำมัน", "slip_travel_allowance")}
      {fixedField("ค่าโทรศัพท์", "slip_night_shift_allowance")}
      {fixedField("เบี้ยขยัน", "slip_diligence_allowance")}
      {lineBlock("รายได้อื่น (ระบุเอง)", "slip_extra_earnings", "เพิ่มรายได้อื่น")}
      <Typography sx={{ fontSize: 12, fontWeight: 600, color: "#dc2626", mb: 1, mt: 1 }}>รายการหัก</Typography>
      {fixedField("หักเงินค่าบ้านพัก", "slip_housing_deduction")}
      {fixedField("หักเงินกู้", "slip_loan_deduction")}
      {lineBlock("รายการหักอื่น (ระบุเอง)", "slip_extra_deductions", "เพิ่มรายการหัก")}
      <Typography sx={{ fontSize: 11, color: secondaryColor, mb: 2 }}>
        ภาษี ประกันสังคม และเบิกล่วงหน้าคำนวณจากระบบ — เงินได้สุทธิจะคำนวณใหม่เมื่อบันทึก
      </Typography>
      <Box sx={{ display: "flex", gap: 1.5 }}>
        <Button variant="outlined" fullWidth onClick={onCancel} disabled={saving} sx={{ borderRadius: 2, textTransform: "none" }}>
          ยกเลิก
        </Button>
        <Button
          variant="contained"
          fullWidth
          disabled={saving}
          onClick={handleSave}
          sx={{ borderRadius: 2, bgcolor: "#2ca58d", textTransform: "none", "&:hover": { bgcolor: "#248f7a" } }}
        >
          {saving ? <CircularProgress size={22} color="inherit" /> : "บันทึก"}
        </Button>
      </Box>
    </Box>
  );
};

export default PayrollSlipEditForm;
