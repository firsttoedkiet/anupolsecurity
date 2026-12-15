import { useState, useImperativeHandle, forwardRef } from "react";
import {
  Box,
  Typography,
  TextField,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Button,
  IconButton,
  useTheme,
} from "@mui/material";
import { Add, Delete, AttachFile } from "@mui/icons-material";
import { MobileDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";

export interface BankOption {
  value: string;
  label: string;
}

export interface ReserveRequesterUser {
  id: number;
  name: string;
}

export type ReserveWithdrawMode = "general" | "fuel";

export interface ReserveWithdrawFormHandle {
  validate: () => string | null;
  appendToFormData: (fd: FormData) => void;
}

interface Props {
  mode: ReserveWithdrawMode;
  banks: BankOption[];
  requesterUsers?: ReserveRequesterUser[];
  defaultRequesterUserId?: number;
  lockRequester?: boolean;
}

const emptyGeneralRow = () => ({
  item_date: "",
  item_name: "",
  item_amount: "",
  item_notes: "",
});

const emptyFuelRow = () => ({
  item_date: "",
  item_name: "",
  item_amount: "",
  item_work_task: "",
  item_origin_district: "",
  item_destination_district: "",
  item_distance_km: "",
  odometerFile: null as File | null,
});

const ReserveWithdrawFormFields = forwardRef<ReserveWithdrawFormHandle, Props>(function ReserveWithdrawFormFields(
  { mode, banks, requesterUsers = [], defaultRequesterUserId, lockRequester = false },
  ref,
) {
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const initialRequesterId =
    defaultRequesterUserId ??
    (requesterUsers.length === 1 ? requesterUsers[0].id : "");
  const [requesterUserId, setRequesterUserId] = useState<number | "">(initialRequesterId);
  const [reserveDate, setReserveDate] = useState<Dayjs | null>(dayjs());
  const [transferAccount, setTransferAccount] = useState("");
  const [accountNumber, setAccountNumber] = useState("");
  const [generalRows, setGeneralRows] = useState([emptyGeneralRow()]);
  const [fuelRows, setFuelRows] = useState([emptyFuelRow()]);
  const [attachments, setAttachments] = useState<File[]>([]);

  const fieldSx = {
    mb: 2,
    "& .MuiOutlinedInput-root": {
      borderRadius: "12px",
      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
      "& fieldset": { borderColor: "rgba(44,165,141,0.3)" },
    },
  };

  useImperativeHandle(ref, () => ({
    validate: () => {
      if (!requesterUserId) {
        return "กรุณาเลือกผู้ขอเบิก";
      }
      if (!reserveDate) {
        return "กรุณาเลือกวันที่";
      }
      const rows = mode === "general" ? generalRows : fuelRows;
      const hasLine = rows.some((r) => {
        const amt = parseFloat("item_amount" in r ? r.item_amount : "0");
        const name = "item_name" in r ? r.item_name.trim() : "";
        const date = r.item_date;
        return name !== "" || amt > 0 || date !== "";
      });
      if (!hasLine) {
        return "กรุณากรอกอย่างน้อย 1 รายการในตาราง";
      }
      return null;
    },
    appendToFormData: (fd: FormData) => {
      fd.append("requester_user_id", String(requesterUserId));
      fd.append("reserve_date", reserveDate!.format("YYYY-MM-DD"));
      if (transferAccount) {
        fd.append("transfer_account", transferAccount);
      }
      if (accountNumber.trim()) {
        fd.append("account_number", accountNumber.trim());
      }
      if (mode === "general") {
        generalRows.forEach((r) => {
          fd.append("item_date[]", r.item_date);
          fd.append("item_name[]", r.item_name);
          fd.append("item_amount[]", r.item_amount || "0");
          fd.append("item_notes[]", r.item_notes);
        });
      } else {
        fuelRows.forEach((r, i) => {
          fd.append("item_date[]", r.item_date);
          fd.append("item_name[]", r.item_name);
          fd.append("item_amount[]", r.item_amount || "0");
          fd.append("item_work_task[]", r.item_work_task);
          fd.append("item_origin_district[]", r.item_origin_district);
          fd.append("item_destination_district[]", r.item_destination_district);
          fd.append("item_distance_km[]", r.item_distance_km);
          if (r.odometerFile) {
            fd.append(`item_odometer_photo[${i}]`, r.odometerFile);
          }
        });
      }
      attachments.forEach((file) => {
        fd.append("attachments[]", file);
      });
    },
  }));

  const formatAccount = (v: string) => {
    const digits = v.replace(/\D/g, "");
    if (digits.length <= 3) {
      return digits;
    }
    return `${digits.slice(0, 3)}-${digits.slice(3, 12)}`;
  };

  return (
    <Box>
      <Box
        sx={{
          mb: 2,
          p: 2,
          borderRadius: "16px",
          bgcolor: isDark ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.06)",
          border: "1px solid",
          borderColor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.2)",
        }}
      >
        <Typography sx={{ fontSize: 13, color: secondaryColor, lineHeight: 1.45 }}>
          {mode === "general"
            ? "สำรองเบิกเงินทั่วไป — เมื่ออนุมัติระบบบันทึกค่าใช้จ่ายตามวันที่รายการ"
            : "สำรองเบิกเงินค่าน้ำมัน — กรอกรายการและแนบรูปไมล์ (ถ้ามี)"}
        </Typography>
      </Box>

      <FormControl fullWidth required sx={fieldSx}>
        <InputLabel id="rm-requester-label">ชื่อผู้ขอเบิก</InputLabel>
        <Select
          labelId="rm-requester-label"
          value={requesterUserId === "" ? "" : requesterUserId}
          label="ชื่อผู้ขอเบิก"
          onChange={(e) => setRequesterUserId(e.target.value as number)}
          disabled={lockRequester && requesterUsers.length <= 1}
        >
          <MenuItem value="">
            <em>เลือกพนักงาน</em>
          </MenuItem>
          {requesterUsers.map((u) => (
            <MenuItem key={u.id} value={u.id}>
              {u.name}
            </MenuItem>
          ))}
        </Select>
      </FormControl>

      <MobileDatePicker
        label="วันที่"
        value={reserveDate}
        onChange={(v) => setReserveDate(v)}
        slotProps={{
          textField: {
            fullWidth: true,
            required: true,
            sx: fieldSx,
          },
        }}
      />

      <FormControl fullWidth sx={fieldSx}>
        <InputLabel id="rm-bank-label">โอนเงินเข้าบัญชี</InputLabel>
        <Select
          labelId="rm-bank-label"
          value={transferAccount}
          label="โอนเงินเข้าบัญชี"
          onChange={(e) => setTransferAccount(e.target.value)}
        >
          <MenuItem value="">
            <em>เลือกธนาคาร</em>
          </MenuItem>
          {banks.map((b) => (
            <MenuItem key={b.value} value={b.value}>
              {b.label}
            </MenuItem>
          ))}
        </Select>
      </FormControl>

      <TextField
        fullWidth
        label="เลขที่บัญชี"
        value={accountNumber}
        onChange={(e) => setAccountNumber(formatAccount(e.target.value))}
        placeholder="เช่น 123-4567890"
        inputProps={{ maxLength: 12 }}
        sx={fieldSx}
        helperText="10 หลัก"
      />

      <Typography sx={{ fontSize: 14, fontWeight: 700, color: labelColor, mb: 1 }}>
        รายการ
      </Typography>

      {mode === "general" &&
        generalRows.map((row, idx) => (
          <Box
            key={idx}
            sx={{
              mb: 2,
              p: 2,
              borderRadius: "12px",
              border: "1px solid",
              borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)",
            }}
          >
            <Box sx={{ display: "flex", justifyContent: "space-between", mb: 1 }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor }}>
                แถว {idx + 1}
              </Typography>
              {generalRows.length > 1 && (
                <IconButton
                  size="small"
                  onClick={() => setGeneralRows((rows) => rows.filter((_, i) => i !== idx))}
                  aria-label="ลบแถว"
                >
                  <Delete fontSize="small" />
                </IconButton>
              )}
            </Box>
            <TextField
              fullWidth
              type="date"
              label="วันที่สำรองจ่าย"
              value={row.item_date}
              onChange={(e) =>
                setGeneralRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_date: e.target.value } : r)),
                )
              }
              InputLabelProps={{ shrink: true }}
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="รายการ"
              value={row.item_name}
              onChange={(e) =>
                setGeneralRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_name: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="จำนวนเงิน"
              type="number"
              value={row.item_amount}
              onChange={(e) =>
                setGeneralRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_amount: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="หมายเหตุ"
              value={row.item_notes}
              onChange={(e) =>
                setGeneralRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_notes: e.target.value } : r)),
                )
              }
              sx={{ mb: 0 }}
            />
          </Box>
        ))}

      {mode === "fuel" &&
        fuelRows.map((row, idx) => (
          <Box
            key={idx}
            sx={{
              mb: 2,
              p: 2,
              borderRadius: "12px",
              border: "1px solid",
              borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.08)",
            }}
          >
            <Box sx={{ display: "flex", justifyContent: "space-between", mb: 1 }}>
              <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor }}>
                แถว {idx + 1}
              </Typography>
              {fuelRows.length > 1 && (
                <IconButton
                  size="small"
                  onClick={() => setFuelRows((rows) => rows.filter((_, i) => i !== idx))}
                  aria-label="ลบแถว"
                >
                  <Delete fontSize="small" />
                </IconButton>
              )}
            </Box>
            <TextField
              fullWidth
              type="date"
              label="วันที่สำรองจ่าย"
              value={row.item_date}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_date: e.target.value } : r)),
                )
              }
              InputLabelProps={{ shrink: true }}
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="รายการ"
              value={row.item_name}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_name: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="จำนวนเงิน"
              type="number"
              value={row.item_amount}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_amount: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="รายการปฏิบัติงาน"
              value={row.item_work_task}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_work_task: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="ตำบลต้นทาง"
              value={row.item_origin_district}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_origin_district: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="ตำบลปลายทาง"
              value={row.item_destination_district}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) =>
                    i === idx ? { ...r, item_destination_district: e.target.value } : r,
                  ),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <TextField
              fullWidth
              label="กม."
              type="number"
              value={row.item_distance_km}
              onChange={(e) =>
                setFuelRows((rows) =>
                  rows.map((r, i) => (i === idx ? { ...r, item_distance_km: e.target.value } : r)),
                )
              }
              sx={{ ...fieldSx, mb: 1.5 }}
            />
            <Button variant="outlined" component="label" fullWidth sx={{ borderRadius: "12px", mb: 0 }}>
              {row.odometerFile ? row.odometerFile.name : "รูปไมล์ (ถ้ามี)"}
              <input
                type="file"
                hidden
                accept="image/*"
                onChange={(e) => {
                  const f = e.target.files?.[0] ?? null;
                  setFuelRows((rows) =>
                    rows.map((r, i) => (i === idx ? { ...r, odometerFile: f } : r)),
                  );
                }}
              />
            </Button>
          </Box>
        ))}

      <Button
        startIcon={<Add />}
        variant="outlined"
        fullWidth
        sx={{ mb: 2, borderRadius: "12px" }}
        onClick={() => {
          if (mode === "general") {
            setGeneralRows((rows) => [...rows, emptyGeneralRow()]);
          } else {
            setFuelRows((rows) => [...rows, emptyFuelRow()]);
          }
        }}
      >
        เพิ่มแถว
      </Button>

      <Button variant="outlined" component="label" fullWidth startIcon={<AttachFile />} sx={{ borderRadius: "12px" }}>
        แนบหลักฐาน/ใบเสร็จ
        <input
          type="file"
          hidden
          multiple
          accept=".pdf,.jpg,.jpeg,.png"
          onChange={(e) => {
            const files = e.target.files ? Array.from(e.target.files) : [];
            if (files.length) {
              setAttachments((prev) => [...prev, ...files]);
            }
          }}
        />
      </Button>
      {attachments.length > 0 && (
        <Typography sx={{ fontSize: 12, color: secondaryColor, mt: 1 }}>
          แนบแล้ว {attachments.length} ไฟล์
        </Typography>
      )}
    </Box>
  );
});

export default ReserveWithdrawFormFields;
