import { useEffect, useMemo, useState, ChangeEvent, useContext } from "react";
import { useNavigate } from "react-router-dom";
import {
  Box,
  Button,
  TextField,
  Paper,
  Typography,
  IconButton,
  InputAdornment,
  MenuItem,
  Select,
  FormControl,
  InputLabel,
  SelectChangeEvent,
  LinearProgress,
  Avatar,
  FormLabel,
  RadioGroup,
  FormControlLabel,
  Radio,
  List,
  ListItem,
  ListItemText,
  ListItemIcon,
  FormHelperText,
} from "@mui/material";
import {
  ArrowBack,
  PhotoCamera,
  UploadFile,
  Delete,
  AddCircleOutline,
  CalendarMonth,
} from "@mui/icons-material";
import { styled } from "@mui/system";

import { HttpContext, MainContext } from "@/context/Context";
import { useThaiAddress } from "@/hooks/useThaiAddress";
import AppLayout from "@/_layout/Applayout";
import ApplicantSignaturePad from "@/components/leave/ApplicantSignaturePad";
import ProvinceSearchSelect from "@/components/ProvinceSearchSelect";

const COLORS = {
  primary: "#13ecc1",
  navyDeep: "#0a2342",
  tealBrand: "#2ca58d",
  backgroundLight: "#f6f8f8",
} as const;

// --- Styled Components ---
const StyledFormControl = styled(FormControl)(() => ({
  width: "100%",
  "& .MuiOutlinedInput-root": {
    borderRadius: "0.5rem",
    backgroundColor: "#fff",
    "&.Mui-focused fieldset": {
      borderColor: COLORS.tealBrand,
      borderWidth: 2,
    },
  },
  "& .MuiInputLabel-root.Mui-focused": {
    color: COLORS.tealBrand,
  },
}));

const StyledButton = styled(Button)({
  borderRadius: "0.5rem",
  textTransform: "none",
  fontWeight: 700,
  padding: "12px 16px",
  height: "48px",
});

const SectionCard = styled(Box)(() => ({
  borderRadius: 16,
  padding: 20,
  backgroundColor: "rgba(255, 255, 255, 0.9)",
  border: "1px solid rgba(44, 165, 141, 0.15)",
  boxShadow: "0 4px 24px rgba(10, 35, 66, 0.06)",
}));

const inputSx = {
  "& .MuiOutlinedInput-root": {
    borderRadius: 12,
    backgroundColor: "rgba(255, 255, 255, 0.8)",
    "&.Mui-focused fieldset": { borderColor: COLORS.tealBrand, borderWidth: 2 },
    "&:hover fieldset": { borderColor: "rgba(44, 165, 141, 0.5)" },
  },
};

// --- Initial State & Validation ---
const initialFormData = {
  application_date: new Date().toISOString().split("T")[0],
  position: "",
  expected_salary: "",
  available_start_date: "",
  first_name: "",
  last_name: "",
  nickname: "",
  age: "",
  date_of_birth: "",
  gender: "",
  nationality: "",
  religion: "",
  id_card_number: "",
  id_card_issued_date: "",
  id_card_expiry_date: "",
  email: "",
  phone_number: "",
  preferred_location_province: "",
  preferred_location_district: "",
  photo: null as File | null,
  registered_house_number: "",
  registered_moo: "",
  registered_road: "",
  registered_subdistrict: "",
  registered_district: "",
  registered_province: "",
  registered_zip_code: "",
  registered_country: "ไทย",
  registered_phone: "",
  father_first_name: "",
  father_last_name: "",
  father_house_number: "",
  father_moo: "",
  father_road: "",
  father_subdistrict: "",
  father_district: "",
  father_province: "",
  father_phone: "",
  mother_first_name: "",
  mother_last_name: "",
  mother_house_number: "",
  mother_moo: "",
  mother_road: "",
  mother_subdistrict: "",
  mother_district: "",
  mother_province: "",
  mother_phone: "",
  emergency_contact_first_name: "",
  emergency_contact_last_name: "",
  emergency_contact_phone: "",
  emergency_contact_house_number: "",
  emergency_contact_moo: "",
  emergency_contact_road: "",
  emergency_contact_subdistrict: "",
  emergency_contact_district: "",
  emergency_contact_province: "",
  marital_status: "",
  marital_status_other: "",
  military_status: "",
  military_reason: "",
  education_level: "",
  education_institution: "",
  education_graduation_year: "",
  education_district: "",
  education_province: "",
  spouse_title: "",
  spouse_first_name: "",
  spouse_last_name: "",
  spouse_house_number: "",
  spouse_moo: "",
  spouse_road: "",
  spouse_subdistrict: "",
  spouse_district: "",
  spouse_province: "",
  spouse_phone: "",
  work_experiences: [{ company_name: "", position: "", duration: "" }],
  vehicle_type: "",
  vehicle_type_other: "",
  driving_license_type: "",
  chronic_disease: "",
  chronic_disease_detail: "",
  criminal_record: "",
  criminal_details: "",
  social_security: "",
  social_security_hospital: "",
  application_channel: "",
  application_channel_other: "",
  other_documents: [] as File[],
};

type FormKeys = keyof typeof initialFormData;

/** ขั้นที่ต้องกรอกครบตาม Api\\JobApplicationController::store */
const REQUIRED_FIELDS_BY_STEP: Record<number, FormKeys[]> = {
  1: [
    "position",
    "application_date",
    "expected_salary",
    "available_start_date",
    "preferred_location_province",
    "preferred_location_district",
    "first_name",
    "last_name",
    "nickname",
    "age",
    "date_of_birth",
    "gender",
    "nationality",
    "religion",
    "id_card_number",
    "id_card_issued_date",
    "id_card_expiry_date",
    "email",
    "phone_number",
  ],
  2: [
    "registered_house_number",
    "registered_moo",
    "registered_road",
    "registered_province",
    "registered_district",
    "registered_subdistrict",
    "registered_zip_code",
    "registered_country",
    "registered_phone",
    "father_first_name",
    "father_last_name",
    "father_house_number",
    "father_moo",
    "father_road",
    "father_subdistrict",
    "father_district",
    "father_province",
    "father_phone",
    "mother_first_name",
    "mother_last_name",
    "mother_house_number",
    "mother_moo",
    "mother_road",
    "mother_subdistrict",
    "mother_district",
    "mother_province",
    "mother_phone",
    "emergency_contact_first_name",
    "emergency_contact_last_name",
    "emergency_contact_house_number",
    "emergency_contact_moo",
    "emergency_contact_road",
    "emergency_contact_subdistrict",
    "emergency_contact_district",
    "emergency_contact_province",
    "emergency_contact_phone",
  ],
  3: [
    "marital_status",
    "marital_status_other",
    "military_status",
    "military_reason",
    "education_level",
    "education_institution",
    "education_graduation_year",
    "education_district",
    "education_province",
    "spouse_title",
    "spouse_first_name",
    "spouse_last_name",
    "spouse_house_number",
    "spouse_moo",
    "spouse_road",
    "spouse_subdistrict",
    "spouse_district",
    "spouse_province",
    "spouse_phone",
  ],
  4: [
    "vehicle_type",
    "vehicle_type_other",
    "driving_license_type",
    "chronic_disease",
    "chronic_disease_detail",
    "criminal_record",
    "criminal_details",
    "social_security",
    "social_security_hospital",
  ],
};

const ALL_API_REQUIRED_FIELDS = Array.from(
  new Set([
    ...(REQUIRED_FIELDS_BY_STEP[1] ?? []),
    ...(REQUIRED_FIELDS_BY_STEP[2] ?? []),
    ...(REQUIRED_FIELDS_BY_STEP[3] ?? []),
    ...(REQUIRED_FIELDS_BY_STEP[4] ?? []),
  ]),
) as FormKeys[];

const SIMPLE_EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** รวมที่อยู่เป็นข้อความเดียว (เก็บใน father_address / mother_address ฯ ตาม schema เดิม) */
function composeStructuredAddress(parts: {
  house: string;
  moo: string;
  road: string;
  subdistrict: string;
  district: string;
  province: string;
}): string {
  const h = String(parts.house ?? "").trim();
  const mo = String(parts.moo ?? "").trim();
  const rd = String(parts.road ?? "").trim();
  const sub = String(parts.subdistrict ?? "").trim();
  const dist = String(parts.district ?? "").trim();
  const prov = String(parts.province ?? "").trim();
  const segments: string[] = [];
  if (h) segments.push(`เลขที่ ${h}`);
  if (mo) segments.push(`หมู่ที่ ${mo}`);
  if (rd) segments.push(rd);
  if (sub) segments.push(`แขวง/ต.${sub}`);
  if (dist) segments.push(`เขต/อ.${dist}`);
  if (prov) segments.push(`จ.${prov}`);
  return segments.join(" ");
}

/** ฟิลด์ย่อยที่ใช้ประกอบเป็นที่อยู่เท่านั้น — ไม่ส่งเข้า API โดยตรง */
const ADDRESS_COMPONENT_KEYS = [
  "father_house_number",
  "father_moo",
  "father_road",
  "father_subdistrict",
  "father_district",
  "father_province",
  "mother_house_number",
  "mother_moo",
  "mother_road",
  "mother_subdistrict",
  "mother_district",
  "mother_province",
  "emergency_contact_house_number",
  "emergency_contact_moo",
  "emergency_contact_road",
  "emergency_contact_subdistrict",
  "emergency_contact_district",
  "emergency_contact_province",
  "spouse_house_number",
  "spouse_moo",
  "spouse_road",
  "spouse_subdistrict",
  "spouse_district",
  "spouse_province",
] as const;

/** ตรวจความถูกต้องเลขบัตรประชาชนไทย 13 หลัก (หลัก checksum) */
function isValidThaiCitizenId(raw: string): boolean {
  const s = String(raw ?? "").trim();
  if (!/^\d{13}$/.test(s)) return false;
  let sum = 0;
  for (let i = 0; i < 12; i += 1) {
    sum += parseInt(s.charAt(i), 10) * (13 - i);
  }
  const check = (11 - (sum % 11)) % 10;
  return check === parseInt(s.charAt(12), 10);
}

function validateApiField(
  field: FormKeys,
  data: typeof initialFormData,
): string | null {
  switch (field) {
    case "position": {
      const v = String(data.position ?? "").trim();
      if (!v) return "กรุณาเลือกตำแหน่งที่สมัคร";
      break;
    }
    case "application_date": {
      const v = String(data.application_date ?? "").trim();
      if (!v) return "กรุณาระบุวันที่สมัคร";
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
        return "รูปแบบวันที่ไม่ถูกต้อง";
      }
      break;
    }
    case "first_name": {
      const v = String(data.first_name ?? "").trim();
      if (!v) return "กรุณากรอกชื่อจริง";
      break;
    }
    case "last_name": {
      const v = String(data.last_name ?? "").trim();
      if (!v) return "กรุณากรอกนามสกุล";
      break;
    }
    case "email": {
      const v = String(data.email ?? "").trim();
      if (!v) return "กรุณากรอกอีเมล";
      if (!SIMPLE_EMAIL_REGEX.test(v)) return "รูปแบบอีเมลไม่ถูกต้อง";
      break;
    }
    case "phone_number": {
      const raw = String(data.phone_number ?? "");
      const digits = raw.replace(/\D/g, "");
      if (!raw.trim()) return "กรุณากรอกเบอร์โทรศัพท์";
      if (digits.length < 9 || digits.length > 15) {
        return "กรอกเบอร์โทรให้ครบอย่างน้อย 9 หลัก (ตัวเลขเท่านั้น)";
      }
      break;
    }
    case "expected_salary": {
      const raw = String(data.expected_salary ?? "").trim();
      if (!raw) return "กรุณาระบุเงินเดือนที่คาดหวัง";
      const n = Number(raw);
      if (!Number.isFinite(n) || Number.isNaN(n) || n < 0) {
        return "ระบุเป็นตัวเลขเท่านั้น (ไม่ติดลบ)";
      }
      if (n > 99_999_999) return "จำนวนเงินเดือนมากเกินไป";
      break;
    }
    case "available_start_date": {
      const v = String(data.available_start_date ?? "").trim();
      if (!v) return "กรุณาระบุวันที่พร้อมเริ่มงาน";
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return "รูปแบบวันที่ไม่ถูกต้อง";
      break;
    }
    case "nickname": {
      if (!String(data.nickname ?? "").trim()) return "กรุณากรอกชื่อเล่น";
      break;
    }
    case "age": {
      const raw = String(data.age ?? "").trim();
      if (!raw) return "กรุณากรอกอายุ";
      if (!/^\d+$/.test(raw))
        return "กรอกอายุเป็นจำนวนเต็ม (ปี)";
      const n = parseInt(raw, 10);
      if (n < 1 || n > 120)
        return "กรอกอายุเป็นจำนวนเต็ม 1–120 ปี";
      break;
    }
    case "date_of_birth": {
      const v = String(data.date_of_birth ?? "").trim();
      if (!v) return "กรุณาระบุวันเดือนปีเกิด";
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) return "รูปแบบวันที่ไม่ถูกต้อง";
      break;
    }
    case "gender": {
      const v = String(data.gender ?? "").trim();
      if (!v) return "กรุณาเลือกเพศ";
      if (!["male", "female", "other"].includes(v)) return "ค่าเพศไม่ถูกต้อง";
      break;
    }
    case "nationality": {
      if (!String(data.nationality ?? "").trim()) return "กรุณากรอกสัญชาติ";
      break;
    }
    case "religion": {
      if (!String(data.religion ?? "").trim()) return "กรุณากรอกศาสนา";
      break;
    }
    case "id_card_number": {
      const v = String(data.id_card_number ?? "").replace(/\D/g, "");
      if (!v) return "กรุณากรอกเลขบัตรประชาชน";
      if (!/^\d{13}$/.test(v)) return "เลขบัตรประชาชนต้องเป็นตัวเลข 13 หลัก";
      if (!isValidThaiCitizenId(v)) return "เลขบัตรประชาชนไม่ถูกต้อง (ตามหลักเลขคณิต)";
      break;
    }
    case "id_card_issued_date": {
      const v = String(data.id_card_issued_date ?? "").trim();
      if (!v) return "กรุณาระบุวันออกบัตรประชาชน";
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v))
        return "รูปแบบวันที่ออกบัตรไม่ถูกต้อง";
      break;
    }
    case "id_card_expiry_date": {
      const v = String(data.id_card_expiry_date ?? "").trim();
      if (!v) return "กรุณาระบุวันหมดอายุบัตรประชาชน";
      if (!/^\d{4}-\d{2}-\d{2}$/.test(v))
        return "รูปแบบวันที่หมดอายุไม่ถูกต้อง";
      break;
    }
    case "preferred_location_province":
    case "preferred_location_district": {
      const v = String(data[field] ?? "").trim();
      if (!v) {
        return field === "preferred_location_province"
          ? "กรุณาเลือกจังหวัดที่ประสงค์ปฏิบัติงาน"
          : "กรุณาเลือกเขต/อำเภอที่ประสงค์ปฏิบัติงาน";
      }
      break;
    }
    case "registered_province":
    case "registered_district":
    case "registered_subdistrict": {
      const v = String(data[field] ?? "").trim();
      if (!v)
        return field === "registered_province"
          ? "กรุณาเลือกจังหวัด"
          : field === "registered_district"
            ? "กรุณาเลือกเขต/อำเภอ"
            : "กรุณาเลือกแขวง/ตำบล";
      break;
    }
    case "registered_zip_code": {
      const v = String(data.registered_zip_code ?? "").trim();
      if (!v)
        return "กรุณาเลือกแขวง/ตำบลให้ถูกต้องเพื่อให้ได้รหัสไปรษณีย์อัตโนมัติ";
      break;
    }
    case "registered_country": {
      const v = String(data.registered_country ?? "").trim();
      if (!v) return "กรุณาระบุประเทศ";
      break;
    }
    case "registered_house_number":
      if (!String(data.registered_house_number ?? "").trim())
        return "กรุณาระบุบ้านเลขที่ (ทะเบียนบ้าน)";
      break;
    case "registered_moo":
      if (!String(data.registered_moo ?? "").trim())
        return "กรุณาระบุหมู่ที่ (ทะเบียนบ้าน) หรือใส่ - หากไม่มี";
      break;
    case "registered_road":
      if (!String(data.registered_road ?? "").trim())
        return "กรุณาระบุถนน/ซอย (ทะเบียนบ้าน)";
      break;
    case "registered_phone": {
      const raw = String(data.registered_phone ?? "");
      const digits = raw.replace(/\D/g, "");
      if (!raw.trim()) return "กรุณากรอกโทรศัพท์ติดต่อ (ทะเบียนบ้าน)";
      if (digits.length < 9 || digits.length > 15)
        return "โทรศัพท์ทะเบียนบ้านต้องเป็นตัวเลขอย่างน้อย 9–15 หลัก";
      break;
    }
    case "father_first_name":
      if (!String(data.father_first_name ?? "").trim())
        return "กรุณากรอกชื่อบิดา";
      break;
    case "father_last_name":
      if (!String(data.father_last_name ?? "").trim())
        return "กรุณากรอกนามสกุลบิดา";
      break;
    case "father_house_number":
      if (!String(data.father_house_number ?? "").trim())
        return "กรุณาระบุบ้านเลขที่ (บิดา)";
      break;
    case "father_moo":
      if (!String(data.father_moo ?? "").trim())
        return "กรุณาระบุหมู่ที่ (บิดา) หรือใส่ - หากไม่มี";
      break;
    case "father_road":
      if (!String(data.father_road ?? "").trim())
        return "กรุณาระบุถนน/ซอย (บิดา)";
      break;
    case "father_subdistrict":
      if (!String(data.father_subdistrict ?? "").trim())
        return "กรุณาระบุแขวง/ตำบล (บิดา)";
      break;
    case "father_district":
      if (!String(data.father_district ?? "").trim())
        return "กรุณาระบุเขต/อำเภอ (บิดา)";
      break;
    case "father_province":
      if (!String(data.father_province ?? "").trim())
        return "กรุณาระบุจังหวัด (บิดา)";
      break;
    case "father_phone": {
      const rawF = String(data.father_phone ?? "");
      const digF = rawF.replace(/\D/g, "");
      if (!rawF.trim()) return "กรุณากรอกเบอร์โทร (บิดา)";
      if (digF.length < 9 || digF.length > 15)
        return "เบอร์โทรบิดาต้องมีตัวเลขอย่างน้อย 9–15 หลัก";
      break;
    }
    case "mother_first_name":
      if (!String(data.mother_first_name ?? "").trim())
        return "กรุณากรอกชื่อมารดา";
      break;
    case "mother_last_name":
      if (!String(data.mother_last_name ?? "").trim())
        return "กรุณากรอกนามสกุลมารดา";
      break;
    case "mother_house_number":
      if (!String(data.mother_house_number ?? "").trim())
        return "กรุณาระบุบ้านเลขที่ (มารดา)";
      break;
    case "mother_moo":
      if (!String(data.mother_moo ?? "").trim())
        return "กรุณาระบุหมู่ที่ (มารดา) หรือใส่ - หากไม่มี";
      break;
    case "mother_road":
      if (!String(data.mother_road ?? "").trim())
        return "กรุณาระบุถนน/ซอย (มารดา)";
      break;
    case "mother_subdistrict":
      if (!String(data.mother_subdistrict ?? "").trim())
        return "กรุณาระบุแขวง/ตำบล (มารดา)";
      break;
    case "mother_district":
      if (!String(data.mother_district ?? "").trim())
        return "กรุณาระบุเขต/อำเภอ (มารดา)";
      break;
    case "mother_province":
      if (!String(data.mother_province ?? "").trim())
        return "กรุณาระบุจังหวัด (มารดา)";
      break;
    case "mother_phone": {
      const rawM = String(data.mother_phone ?? "");
      const digM = rawM.replace(/\D/g, "");
      if (!rawM.trim()) return "กรุณากรอกเบอร์โทร (มารดา)";
      if (digM.length < 9 || digM.length > 15)
        return "เบอร์โทรมารดาต้องมีตัวเลขอย่างน้อย 9–15 หลัก";
      break;
    }
    case "emergency_contact_first_name":
      if (!String(data.emergency_contact_first_name ?? "").trim())
        return "กรุณากรอกชื่อผู้ติดต่อฉุกเฉิน";
      break;
    case "emergency_contact_last_name":
      if (!String(data.emergency_contact_last_name ?? "").trim())
        return "กรุณากรอกนามสกุลผู้ติดต่อฉุกเฉิน";
      break;
    case "emergency_contact_house_number":
      if (!String(data.emergency_contact_house_number ?? "").trim())
        return "กรุณาระบุบ้านเลขที่ (ผู้ติดต่อฉุกเฉิน)";
      break;
    case "emergency_contact_moo":
      if (!String(data.emergency_contact_moo ?? "").trim())
        return "กรุณาระบุหมู่ที่ (ผู้ติดต่อฉุกเฉิน) หรือใส่ -";
      break;
    case "emergency_contact_road":
      if (!String(data.emergency_contact_road ?? "").trim())
        return "กรุณาระบุถนน/ซอย (ผู้ติดต่อฉุกเฉิน)";
      break;
    case "emergency_contact_subdistrict":
      if (!String(data.emergency_contact_subdistrict ?? "").trim())
        return "กรุณาระบุแขวง/ตำบล (ผู้ติดต่อฉุกเฉิน)";
      break;
    case "emergency_contact_district":
      if (!String(data.emergency_contact_district ?? "").trim())
        return "กรุณาระบุเขต/อำเภอ (ผู้ติดต่อฉุกเฉิน)";
      break;
    case "emergency_contact_province":
      if (!String(data.emergency_contact_province ?? "").trim())
        return "กรุณาระบุจังหวัด (ผู้ติดต่อฉุกเฉิน)";
      break;
    case "emergency_contact_phone": {
      const raw = String(data.emergency_contact_phone ?? "");
      const digits = raw.replace(/\D/g, "");
      if (!raw.trim()) return "กรุณากรอกเบอร์ผู้ติดต่อฉุกเฉิน";
      if (digits.length < 9 || digits.length > 15) {
        return "เบอร์ผู้ติดต่อฉุกเฉินต้องมีตัวเลขอย่างน้อย 9–15 หลัก";
      }
      break;
    }
    case "marital_status": {
      const v = String(data.marital_status ?? "").trim();
      if (!v) return "กรุณาระบุสถานภาพสมรส";
      if (!["single", "married", "divorced", "other"].includes(v))
        return "เลือกสถานภาพสมรสให้ถูกต้อง";
      break;
    }
    case "marital_status_other": {
      if (data.marital_status !== "other") break;
      if (!String(data.marital_status_other ?? "").trim())
        return "กรุณาระบุสถานภาพสมรสเมื่อเลือก “อื่นๆ”";
      break;
    }
    case "military_status": {
      const v = String(data.military_status ?? "").trim();
      if (!v) return "กรุณาระบุสถานภาพทางทหาร";
      if (!["completed", "not_completed"].includes(v))
        return "เลือกสถานภาพทางทหารให้ถูกต้อง";
      break;
    }
    case "military_reason": {
      if (data.military_status !== "not_completed") break;
      if (!String(data.military_reason ?? "").trim())
        return "กรุณาระบุเหตุผลเมื่อเลือก “ยังไม่ผ่าน” การเกณฑ์ทหาร";
      break;
    }
    case "education_level": {
      const v = String(data.education_level ?? "").trim();
      const levels = ["high_school", "diploma", "bachelor", "master", "doctorate"];
      if (!v) return "กรุณาเลือกระดับการศึกษาสูงสุด";
      if (!levels.includes(v))
        return "ระดับการศึกษาไม่ถูกต้อง";
      break;
    }
    case "education_institution": {
      if (!String(data.education_institution ?? "").trim())
        return "กรุณากรอกสถาบันการศึกษา";
      break;
    }
    case "education_graduation_year": {
      const raw = String(data.education_graduation_year ?? "").trim();
      if (!raw) return "กรุณาระบุปีที่สำเร็จการศึกษา";
      break;
    }
    case "education_district": {
      if (!String(data.education_district ?? "").trim())
        return "กรุณาระบุอำเภอ/เขตของสถาบันที่จบการศึกษา";
      break;
    }
    case "education_province": {
      if (!String(data.education_province ?? "").trim())
        return "กรุณาระบุจังหวัดของสถาบันที่จบการศึกษา";
      break;
    }
    case "spouse_title": {
      if (data.marital_status !== "married") break;
      const v = String(data.spouse_title ?? "").trim();
      if (!v) return "กรุณาเลือกคำนำหน้า (คู่สมรส)";
      if (!["mr", "mrs", "miss"].includes(v))
        return "คำนำหน้าคู่สมรสไม่ถูกต้อง";
      break;
    }
    case "spouse_first_name": {
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_first_name ?? "").trim())
        return "กรุณากรอกชื่อคู่สมรส";
      break;
    }
    case "spouse_last_name": {
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_last_name ?? "").trim())
        return "กรุณากรอกนามสกุลคู่สมรส";
      break;
    }
    case "spouse_house_number":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_house_number ?? "").trim())
        return "กรุณาระบุบ้านเลขที่ (คู่สมรส)";
      break;
    case "spouse_moo":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_moo ?? "").trim())
        return "กรุณาระบุหมู่ที่ (คู่สมรส) หรือใส่ -";
      break;
    case "spouse_road":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_road ?? "").trim())
        return "กรุณาระบุถนน/ซอย (คู่สมรส)";
      break;
    case "spouse_subdistrict":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_subdistrict ?? "").trim())
        return "กรุณาระบุแขวง/ตำบล (คู่สมรส)";
      break;
    case "spouse_district":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_district ?? "").trim())
        return "กรุณาระบุเขต/อำเภอ (คู่สมรส)";
      break;
    case "spouse_province":
      if (data.marital_status !== "married") break;
      if (!String(data.spouse_province ?? "").trim())
        return "กรุณาระบุจังหวัด (คู่สมรส)";
      break;
    case "spouse_phone": {
      if (data.marital_status !== "married") break;
      const rawS = String(data.spouse_phone ?? "");
      const digS = rawS.replace(/\D/g, "");
      if (!rawS.trim()) return "กรุณากรอกเบอร์โทร (คู่สมรส)";
      if (digS.length < 9 || digS.length > 15)
        return "เบอร์โทรคู่สมรสต้องมีตัวเลขอย่างน้อย 9–15 หลัก";
      break;
    }
    case "vehicle_type": {
      const v = String(data.vehicle_type ?? "").trim();
      if (!v) return "กรุณาเลือกยานพาหนะที่ใช้";
      if (!["none", "motorcycle", "car", "other"].includes(v))
        return "เลือกประเภทยานพาหนะให้ถูกต้อง";
      break;
    }
    case "vehicle_type_other": {
      if (data.vehicle_type !== "other") break;
      if (!String(data.vehicle_type_other ?? "").trim())
        return "กรุณาระบุยานพาหนะเมื่อเลือก “อื่นๆ”";
      break;
    }
    case "driving_license_type": {
      const v = String(data.driving_license_type ?? "").trim();
      if (!v) return "กรุณาเลือกใบอนุญาตขับขี่";
      if (!["none", "motorcycle", "car", "other"].includes(v))
        return "เลือกประเภทใบอนุญาตให้ถูกต้อง";
      break;
    }
    case "chronic_disease": {
      const v = String(data.chronic_disease ?? "").trim();
      if (!v) return "กรุณาระบุว่ามีโรคประจำตัวหรือไม่";
      if (!["no", "yes"].includes(v))
        return "ค่าโรคประจำตัวไม่ถูกต้อง";
      break;
    }
    case "chronic_disease_detail": {
      if (data.chronic_disease !== "yes") break;
      if (!String(data.chronic_disease_detail ?? "").trim())
        return "กรุณาระบุโรคประจำตัวเมื่อเลือก “มี”";
      break;
    }
    case "criminal_record": {
      const v = String(data.criminal_record ?? "").trim();
      if (!v) return "กรุณาระบุประวัติอาชญากรรม";
      if (!["no", "yes"].includes(v))
        return "ค่าประวัติอาชญากรรมไม่ถูกต้อง";
      break;
    }
    case "criminal_details": {
      if (data.criminal_record !== "yes") break;
      if (!String(data.criminal_details ?? "").trim())
        return "กรุณาระบุรายละเอียดเมื่อเลือกว่ามีประวัติ";
      break;
    }
    case "social_security": {
      const v = String(data.social_security ?? "").trim();
      if (!v) return "กรุณาระบุสิทธิ์ประกันสังคม";
      if (!["yes", "no"].includes(v))
        return "ค่าประกันสังคมไม่ถูกต้อง";
      break;
    }
    case "social_security_hospital": {
      if (data.social_security !== "yes") break;
      if (!String(data.social_security_hospital ?? "").trim())
        return "กรุณาระบุโรงพยาบาลตามสิทธิ์เมื่อมีประกันสังคม";
      break;
    }
    default:
      break;
  }
  return null;
}

function hasAnyErrorForFields(
  err: Partial<Record<FormKeys, string>>,
  fields: readonly FormKeys[],
): boolean {
  return fields.some((f) => Boolean(err[f]));
}

const Register = () => {
  const { PostForm, Get, ErrorResponse }: any = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const navigate = useNavigate();
  const [step, setStep] = useState(1);
  const [formData, setFormData] = useState(initialFormData);
  const [errors, setErrors] = useState<Partial<Record<FormKeys, string>>>({});
  const [loading, setLoading] = useState(false);
  const [photoPreview, setPhotoPreview] = useState<string | null>(null);
  const [guardTypes, setGuardTypes] = useState<
    Array<{ id: number; name: string }>
  >([]);
  const [loadingGuardTypes, setLoadingGuardTypes] = useState(false);
  const [applicantSignature, setApplicantSignature] = useState("");
  const [signatureTouched, setSignatureTouched] = useState(false);

  const {
    loading: loadingAddress,
    provinces,
    getDistricts,
    getSubDistricts,
    getZipCode,
  } = useThaiAddress();

  useEffect(() => {
    const fetchGuardTypes = async () => {
      try {
        setLoadingGuardTypes(true);
        const res = await Get("guard-types");
        const data = res?.data?.data;
        setGuardTypes(Array.isArray(data) ? data : []);
      } catch (e: any) {
        console.error("Failed to fetch guard types:", e);
        AddAlert("ไม่สามารถโหลดรายการตำแหน่งได้", "error");
      } finally {
        setLoadingGuardTypes(false);
      }
    };

    fetchGuardTypes();
  }, [Get, AddAlert]);

  const districts = useMemo(
    () => getDistricts(formData.registered_province),
    [getDistricts, formData.registered_province],
  );
  const subDistricts = useMemo(
    () =>
      getSubDistricts(
        formData.registered_province,
        formData.registered_district,
      ),
    [
      getSubDistricts,
      formData.registered_province,
      formData.registered_district,
    ],
  );
  const preferredDistricts = useMemo(
    () => getDistricts(formData.preferred_location_province),
    [getDistricts, formData.preferred_location_province],
  );

  /** ตรวจฟิลด์บังคับในแต่ละขั้น (ฟิลด์จาก Api::store เท่านั้นใน step 1–2) */
  const validateStep = (currentStep: number): boolean => {
    const keys = REQUIRED_FIELDS_BY_STEP[currentStep] ?? [];
    const additions: Partial<Record<FormKeys, string>> = {};
    let ok = true;
    keys.forEach((field) => {
      const msg = validateApiField(field, formData);
      if (msg) {
        additions[field] = msg;
        ok = false;
      }
    });
    setErrors((prev) => {
      const next = { ...prev };
      keys.forEach((k) => {
        delete next[k];
      });
      return { ...next, ...additions };
    });
    return ok;
  };

  /** ใช้เมื่อส่งจากขั้น 4: ตรวจครบทุกฟิลด์บังคับ + พาไปขั้นที่ยังผิดอยู่ */
  const validateFullSubmission = (): boolean => {
    const combined: Partial<Record<FormKeys, string>> = {};
    ALL_API_REQUIRED_FIELDS.forEach((field) => {
      const msg = validateApiField(field, formData);
      if (msg) combined[field] = msg;
    });
    const valid = Object.keys(combined).length === 0;
    setErrors((prev) => {
      const next = { ...prev };
      ALL_API_REQUIRED_FIELDS.forEach((k) => {
        delete next[k];
      });
      return { ...next, ...combined };
    });
    if (!valid) {
      if (hasAnyErrorForFields(combined, REQUIRED_FIELDS_BY_STEP[1] ?? [])) {
        setStep(1);
      } else if (
        hasAnyErrorForFields(combined, REQUIRED_FIELDS_BY_STEP[2] ?? [])
      ) {
        setStep(2);
      } else if (
        hasAnyErrorForFields(combined, REQUIRED_FIELDS_BY_STEP[3] ?? [])
      ) {
        setStep(3);
      } else if (
        hasAnyErrorForFields(combined, REQUIRED_FIELDS_BY_STEP[4] ?? [])
      ) {
        setStep(4);
      }
      AddAlert(
        "กรุณากรอกข้อมูลที่มีเครื่องหมายจำเป็นให้ครบ (รวมยานพาหนะ / สุขภาพ และประกันสังคม ในขั้นที่ 4)",
        "error",
      );
    }
    return valid;
  };

  const updatePreferredAddressField = (
    name: "preferred_location_province" | "preferred_location_district",
    value: string,
  ) => {
    setErrors((prev) => {
      const next = { ...prev };
      if (name === "preferred_location_province") {
        delete next.preferred_location_province;
        delete next.preferred_location_district;
      } else if (name === "preferred_location_district") {
        delete next.preferred_location_district;
      }
      return next;
    });
    setFormData((prev) => {
      const newState = { ...prev, [name]: value };
      if (name === "preferred_location_province") {
        newState.preferred_location_district = "";
      }
      return newState;
    });
  };

  const handleSubmit = async () => {
    if (!applicantSignature.trim()) {
      setSignatureTouched(true);
      setStep(4);
      AddAlert("กรุณาลงลายเซ็นผู้สมัคร", "error");
      return;
    }
    if (!validateFullSubmission()) return;
    setLoading(true);

    const composedAddresses = {
      father_address: composeStructuredAddress({
        house: formData.father_house_number,
        moo: formData.father_moo,
        road: formData.father_road,
        subdistrict: formData.father_subdistrict,
        district: formData.father_district,
        province: formData.father_province,
      }),
      mother_address: composeStructuredAddress({
        house: formData.mother_house_number,
        moo: formData.mother_moo,
        road: formData.mother_road,
        subdistrict: formData.mother_subdistrict,
        district: formData.mother_district,
        province: formData.mother_province,
      }),
      emergency_contact_address: composeStructuredAddress({
        house: formData.emergency_contact_house_number,
        moo: formData.emergency_contact_moo,
        road: formData.emergency_contact_road,
        subdistrict: formData.emergency_contact_subdistrict,
        district: formData.emergency_contact_district,
        province: formData.emergency_contact_province,
      }),
      spouse_address:
        formData.marital_status === "married"
          ? composeStructuredAddress({
              house: formData.spouse_house_number,
              moo: formData.spouse_moo,
              road: formData.spouse_road,
              subdistrict: formData.spouse_subdistrict,
              district: formData.spouse_district,
              province: formData.spouse_province,
            })
          : "",
    };

    const skipKeys = new Set<string>(ADDRESS_COMPONENT_KEYS as unknown as string[]);

    const submissionData = new FormData();
    Object.entries(formData).forEach(([key, value]) => {
      if (skipKeys.has(key)) return;
      if (key === "photo" && value instanceof File) {
        submissionData.append(key, value);
      } else if (key === "other_documents" && Array.isArray(value)) {
        value.forEach((file) => {
          submissionData.append("other_documents[]", file);
        });
      } else if (key === "work_experiences" && Array.isArray(value)) {
        submissionData.append(key, JSON.stringify(value));
      } else if (value !== null && value !== undefined) {
        submissionData.append(key, String(value));
      }
    });

    Object.entries(composedAddresses).forEach(([k, v]) => {
      submissionData.append(k, v);
    });
    submissionData.append("signature_applicant", applicantSignature);

    try {
      const response = await PostForm("job-application", submissionData);
      AddAlert(response?.data?.message || "ส่งใบสมัครเรียบร้อยแล้ว", "success");
      navigate("/verifyotp"); // Or a success page
    } catch (err: any) {
      console.error("Submission failed:", err);
      const errorMsg =
        err.response?.data?.message ||
        ErrorResponse(err) ||
        "เกิดข้อผิดพลาดในการส่งใบสมัคร";
      AddAlert(errorMsg, "error");
    } finally {
      setLoading(false);
    }
  };

  // --- Handlers ---
  const updateRegisteredAddressField = (
    name: "registered_province" | "registered_district" | "registered_subdistrict",
    value: string,
  ) => {
    setErrors((prev) => {
      const next = { ...prev };
      if (name === "registered_province") {
        delete next.registered_province;
        delete next.registered_district;
        delete next.registered_subdistrict;
        delete next.registered_zip_code;
      } else if (name === "registered_district") {
        delete next.registered_district;
        delete next.registered_subdistrict;
        delete next.registered_zip_code;
      } else if (name === "registered_subdistrict") {
        delete next.registered_subdistrict;
        delete next.registered_zip_code;
      }
      return next;
    });
    setFormData((prev) => {
      const newState = { ...prev, [name]: value };

      if (name === "registered_province") {
        newState.registered_district = "";
        newState.registered_subdistrict = "";
        newState.registered_zip_code = "";
      } else if (name === "registered_district") {
        newState.registered_subdistrict = "";
        newState.registered_zip_code = "";
      } else if (name === "registered_subdistrict") {
        const zip = getZipCode(
          newState.registered_province,
          newState.registered_district,
          value,
        );
        if (zip) {
          newState.registered_zip_code = zip;
        }
      }
      return newState;
    });
  };

  const handleChange = (
    e:
      | ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
      | SelectChangeEvent<string>,
  ) => {
    const { name, value } = e.target;

    // Skip if this is an address field that should be handled by handleAddressChange
    if (
      [
        "registered_province",
        "registered_district",
        "registered_subdistrict",
        "preferred_location_province",
        "preferred_location_district",
      ].includes(name)
    ) {
      return;
    }

    setFormData((prev) => ({ ...prev, [name]: value }));
    if (errors[name as FormKeys]) {
      setErrors((prev) => {
        const next = { ...prev };
        delete next[name as FormKeys];
        return next;
      });
    }
  };

  const handleFileChange = (e: ChangeEvent<HTMLInputElement>) => {
    const { name, files } = e.target;
    if (name === "photo" && files && files[0]) {
      const file = files[0];
      setFormData((prev) => ({ ...prev, photo: file }));
      const reader = new FileReader();
      reader.onloadend = () => setPhotoPreview(reader.result as string);
      reader.readAsDataURL(file);
    } else if (name === "other_documents" && files) {
      setFormData((prev) => ({
        ...prev,
        other_documents: [...prev.other_documents, ...Array.from(files)],
      }));
    }
  };

  const handleRemoveDocument = (index: number) => {
    setFormData((prev) => ({
      ...prev,
      other_documents: prev.other_documents.filter((_, i) => i !== index),
    }));
  };

  const handleWorkExperienceChange = (
    index: number,
    e: ChangeEvent<HTMLInputElement>,
  ) => {
    const { name, value } = e.target;
    const updatedExperiences = [...formData.work_experiences];
    updatedExperiences[index] = { ...updatedExperiences[index], [name]: value };
    setFormData((prev) => ({ ...prev, work_experiences: updatedExperiences }));
  };

  const addWorkExperience = () => {
    setFormData((prev) => ({
      ...prev,
      work_experiences: [
        ...prev.work_experiences,
        { company_name: "", position: "", duration: "" },
      ],
    }));
  };

  const removeWorkExperience = (index: number) => {
    setFormData((prev) => ({
      ...prev,
      work_experiences: prev.work_experiences.filter((_, i) => i !== index),
    }));
  };

  const handleNext = () => {
    if (validateStep(step)) {
      setStep(step < 4 ? step + 1 : step);
    }
  };
  const handleBack = () => (step > 1 ? setStep(step - 1) : navigate(-1));

  // --- Render Functions ---
  const renderStepContent = () => {
    switch (step) {
      case 1:
        return (
          <Step1
            formData={formData}
            handleChange={handleChange}
            updatePreferredAddressField={updatePreferredAddressField}
            handleFileChange={handleFileChange}
            photoPreview={photoPreview}
            errors={errors}
            guardTypes={guardTypes}
            loadingGuardTypes={loadingGuardTypes}
            provinces={provinces}
            preferredDistricts={preferredDistricts}
            loadingAddress={loadingAddress}
          />
        );
      case 2:
        return (
          <Step2
            formData={formData}
            handleChange={handleChange}
            updateRegisteredAddressField={updateRegisteredAddressField}
            provinces={provinces}
            districts={districts}
            subDistricts={subDistricts}
            loadingAddress={loadingAddress}
            errors={errors}
          />
        );
      case 3:
        return (
          <Step3
            formData={formData}
            handleChange={handleChange}
            handleWorkExperienceChange={handleWorkExperienceChange}
            addWorkExperience={addWorkExperience}
            removeWorkExperience={removeWorkExperience}
            errors={errors}
          />
        );
      case 4:
        return (
          <Step4
            formData={formData}
            handleChange={handleChange}
            handleFileChange={handleFileChange}
            handleRemoveDocument={handleRemoveDocument}
            errors={errors}
            applicantSignature={applicantSignature}
            onApplicantSignatureChange={(url: string) => {
              setApplicantSignature(url);
              if (url) setSignatureTouched(false);
            }}
            signatureTouched={signatureTouched}
          />
        );
      default:
        return null;
    }
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={false}
      showSubmitButton={false}
      showBackgroundCircles={false}
      containerSx={{
        bgcolor: COLORS.backgroundLight,
        backgroundImage: `
          radial-gradient(at 0% 0%, rgba(19, 236, 193, 0.12) 0px, transparent 50%),
          radial-gradient(at 100% 100%, rgba(10, 35, 66, 0.08) 0px, transparent 50%),
          radial-gradient(at 100% 0%, rgba(44, 165, 141, 0.08) 0px, transparent 50%)
        `,
      }}
      contentSx={{ px: 0, py: 0, alignItems: "stretch", overflowY: "auto" }}
    >
      <Box sx={{ width: "100%" }}>
        {/* Header & Progress */}
        <Box
          sx={{
            position: "sticky",
            top: 0,
            zIndex: 10,
            bgcolor: "rgba(255, 255, 255, 0.95)",
            backdropFilter: "blur(16px)",
            borderBottom: "1px solid rgba(44, 165, 141, 0.12)",
            boxShadow: "0 2px 20px rgba(10, 35, 66, 0.04)",
          }}
        >
          <Box sx={{ px: 1, pt: 1, pb: 0.5, display: "flex", alignItems: "center" }}>
            <IconButton
              onClick={handleBack}
              sx={{
                color: COLORS.navyDeep,
                "&:hover": { bgcolor: "rgba(44, 165, 141, 0.1)" },
              }}
            >
              <ArrowBack />
            </IconButton>
            <Typography
              variant="h6"
              sx={{
                fontWeight: 700,
                flex: 1,
                textAlign: "center",
                mr: 6,
                color: COLORS.navyDeep,
                letterSpacing: "-0.02em",
              }}
            >
              สมัครงาน
            </Typography>
          </Box>
          <Box sx={{ px: 2, pb: 2, pt: 1 }}>
            <Box sx={{ display: "flex", justifyContent: "space-between", mb: 1.5 }}>
              {[1, 2, 3, 4].map((s) => (
                <Box
                  key={s}
                  sx={{
                    flex: 1,
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    gap: 0.5,
                  }}
                >
                  <Box
                    sx={{
                      width: 28,
                      height: 28,
                      borderRadius: "50%",
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "center",
                      fontSize: 12,
                      fontWeight: 700,
                      backgroundColor: step >= s ? COLORS.navyDeep : "rgba(10, 35, 66, 0.08)",
                      color: step >= s ? COLORS.primary : "#64748b",
                      transition: "all 0.25s ease",
                    }}
                  >
                    {s}
                  </Box>
                  <Typography
                    variant="caption"
                    sx={{
                      fontSize: 10,
                      color: step >= s ? COLORS.tealBrand : "#94a3b8",
                      fontWeight: step === s ? 600 : 500,
                    }}
                  >
                    ขั้นที่{s}
                  </Typography>
                </Box>
              ))}
            </Box>
            <LinearProgress
              variant="determinate"
              value={(step / 4) * 100}
              sx={{
                height: 6,
                borderRadius: 999,
                bgcolor: "rgba(10, 35, 66, 0.06)",
                "& .MuiLinearProgress-bar": {
                  borderRadius: 999,
                  bgcolor: COLORS.tealBrand,
                  transition: "transform 0.4s ease",
                },
              }}
            />
          </Box>
        </Box>

        {/* Form Content */}
        <Box sx={{ p: 2, pb: "calc(120px + env(safe-area-inset-bottom))", maxWidth: 480, mx: "auto" }}>
          {renderStepContent()}
        </Box>

        {/* Footer Buttons */}
        <Paper
          elevation={0}
          square
          sx={{
            position: "fixed",
            bottom: 0,
            left: 0,
            right: 0,
            p: 2,
            pt: 2,
            bgcolor: "rgba(255, 255, 255, 0.97)",
            backdropFilter: "blur(20px)",
            borderTop: "1px solid rgba(44, 165, 141, 0.12)",
            boxShadow: "0 -4px 24px rgba(10, 35, 66, 0.06)",
            display: "flex",
            gap: 2,
            pb: "calc(1rem + env(safe-area-inset-bottom))",
            zIndex: 12,
          }}
        >
          <StyledButton
            variant="contained"
            onClick={handleBack}
            fullWidth
            disabled={loading}
            sx={{
              bgcolor: "#e2e8f0",
              color: COLORS.navyDeep,
              boxShadow: "none",
              "&:hover": { bgcolor: "#cbd5e1", boxShadow: "none" },
            }}
          >
            ย้อนกลับ
          </StyledButton>
          <StyledButton
            variant="contained"
            onClick={step === 4 ? handleSubmit : handleNext}
            fullWidth
            disabled={loading}
            sx={{
              bgcolor: COLORS.navyDeep,
              color: "#fff",
              boxShadow: "none",
              "&:hover": { bgcolor: "#071a2e", color: "#fff", boxShadow: "none" },
            }}
          >
            {loading ? "กำลังส่ง..." : step === 4 ? "ส่งใบสมัคร" : "ถัดไป"}
          </StyledButton>
        </Paper>
      </Box>
    </AppLayout>
  );
};

// --- Step Components ---

const Step1 = ({
  formData,
  handleChange,
  updatePreferredAddressField,
  handleFileChange,
  photoPreview,
  errors,
  guardTypes,
  loadingGuardTypes,
  provinces,
  preferredDistricts,
  loadingAddress,
}: any) => (
  <Box sx={{ display: "flex", flexDirection: "column", gap: 3 }}>
    <SectionCard sx={{ textAlign: "center", py: 3 }}>
      <IconButton component="label" sx={{ p: 0, position: "relative" }}>
        <Avatar
          src={photoPreview || undefined}
          sx={{
            width: 120,
            height: 120,
            border: "3px solid",
            borderColor: COLORS.tealBrand,
            transition: "border-color 0.2s",
            bgcolor: photoPreview ? undefined : "rgba(44, 165, 141, 0.08)",
          }}
        >
          {!photoPreview && (
            <PhotoCamera sx={{ fontSize: 40, color: COLORS.tealBrand }} />
          )}
        </Avatar>
        <input
          type="file"
          name="photo"
          accept="image/*"
          hidden
          onChange={handleFileChange}
        />
        <Box
          sx={{
            position: "absolute",
            bottom: 0,
            right: 0,
            width: 36,
            height: 36,
            borderRadius: "50%",
            bgcolor: COLORS.navyDeep,
            display: "flex",
            alignItems: "center",
            justifyContent: "center",
            boxShadow: "0 2px 8px rgba(10, 35, 66, 0.3)",
          }}
        >
          <PhotoCamera sx={{ color: COLORS.primary, fontSize: 18 }} />
        </Box>
      </IconButton>
      <Typography variant="body2" sx={{ mt: 1.5, color: "#64748b", fontWeight: 500 }}>
        คลิกเพื่ออัปโหลดรูปถ่าย
      </Typography>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        ข้อมูลตำแหน่งงาน
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <StyledFormControl
          disabled={loadingGuardTypes}
          sx={inputSx}
          error={Boolean(errors.position)}
          required
        >
          <InputLabel id="register-position-label">ตำแหน่งที่สมัคร *</InputLabel>
          <Select
            name="position"
            labelId="register-position-label"
            value={formData.position || ""}
            label="ตำแหน่งที่สมัคร *"
            onChange={handleChange}
          >
            {guardTypes.map((gt) => (
              <MenuItem key={gt.id} value={String(gt.id)}>{gt.name}</MenuItem>
            ))}
          </Select>
          <FormHelperText sx={{ mx: 0 }} error={Boolean(errors.position)}>
            {errors.position || "เลือกตำแหน่งตามที่เปิดรับ"}
          </FormHelperText>
        </StyledFormControl>
        <TextField
          name="application_date"
          label="วันที่สมัคร *"
          type="date"
          value={formData.application_date || ""}
          onChange={handleChange}
          required
          error={Boolean(errors.application_date)}
          helperText={errors.application_date || "ควรระบุวันที่ให้ตรงกับเอกสารใบสมัคร"}
          InputLabelProps={{ shrink: true }}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <CalendarMonth sx={{ color: COLORS.tealBrand, fontSize: 22 }} />
              </InputAdornment>
            ),
          }}
          sx={inputSx}
        />
        <TextField
          name="expected_salary"
          label="เงินเดือนที่คาดหวัง (บาท) *"
          type="number"
          value={formData.expected_salary}
          onChange={handleChange}
          required
          inputProps={{ min: 0 }}
          error={Boolean(errors.expected_salary)}
          helperText={errors.expected_salary || "ระบุเป็นตัวเลข (บาท)"}
          sx={inputSx}
        />
        <TextField
          name="available_start_date"
          label="วันที่พร้อมเริ่มงาน *"
          type="date"
          value={formData.available_start_date}
          onChange={handleChange}
          required
          error={Boolean(errors.available_start_date)}
          helperText={errors.available_start_date || "วันที่สามารถเริ่มปฏิบัติงานได้"}
          InputLabelProps={{ shrink: true }}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <CalendarMonth sx={{ color: COLORS.tealBrand, fontSize: 22 }} />
              </InputAdornment>
            ),
          }}
          sx={inputSx}
        />
        <Typography variant="subtitle2" sx={{ color: COLORS.navyDeep, fontWeight: 600, mb: -0.5 }}>
          สถานที่ที่มีความประสงค์ปฏิบัติงาน *
        </Typography>
        <ProvinceSearchSelect
          label="จังหวัด"
          options={provinces}
          value={formData.preferred_location_province || ""}
          onChange={(v) => updatePreferredAddressField("preferred_location_province", v)}
          required
          error={Boolean(errors.preferred_location_province)}
          helperText={errors.preferred_location_province || "แตะช่องนี้แล้วเลือกจากรายการ หรือพิมพ์ค้นหา"}
          searchPlaceholder="พิมพ์ค้นหาจังหวัด..."
        />
        <ProvinceSearchSelect
          label="อำเภอ/เขต"
          options={preferredDistricts}
          value={formData.preferred_location_district || ""}
          onChange={(v) => updatePreferredAddressField("preferred_location_district", v)}
          disabled={!formData.preferred_location_province}
          required
          error={Boolean(errors.preferred_location_district)}
          helperText={
            errors.preferred_location_district ||
            (!formData.preferred_location_province
              ? "เลือกจังหวัดก่อน"
              : loadingAddress && preferredDistricts.length === 0
                ? "กำลังโหลดอำเภอ..."
                : preferredDistricts.length === 0
                  ? "ยังโหลดอำเภอไม่ได้ กรุณาลองใหม่"
                  : "แตะช่องนี้แล้วเลือกจากรายการ หรือพิมพ์ค้นหา")
          }
          emptyText={loadingAddress ? "กำลังโหลดอำเภอ..." : "ไม่พบอำเภอ"}
          searchPlaceholder="พิมพ์ค้นหาอำเภอ/เขต..."
        />
      </Box>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        ข้อมูลส่วนตัว
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="first_name" label="ชื่อจริง *" value={formData.first_name} onChange={handleChange} required error={Boolean(errors.first_name)} helperText={errors.first_name || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="last_name" label="นามสกุล *" value={formData.last_name} onChange={handleChange} required error={Boolean(errors.last_name)} helperText={errors.last_name || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="nickname" label="ชื่อเล่น *" value={formData.nickname} onChange={handleChange} required error={Boolean(errors.nickname)} helperText={errors.nickname || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="age" label="อายุ (ปี) *" type="number" inputProps={{ min: 1, max: 120 }} value={formData.age} onChange={handleChange} required error={Boolean(errors.age)} helperText={errors.age || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField
          name="date_of_birth"
          label="วันเดือนปีเกิด *"
          type="date"
          value={formData.date_of_birth}
          onChange={handleChange}
          required
          error={Boolean(errors.date_of_birth)}
          helperText={errors.date_of_birth || ""}
          InputLabelProps={{ shrink: true }}
          InputProps={{
            startAdornment: (
              <InputAdornment position="start">
                <CalendarMonth sx={{ color: COLORS.tealBrand, fontSize: 22 }} />
              </InputAdornment>
            ),
          }}
          sx={inputSx}
        />
        <StyledFormControl sx={inputSx} error={Boolean(errors.gender)} required>
          <InputLabel id="gender-label">เพศ *</InputLabel>
          <Select name="gender" labelId="gender-label" value={formData.gender || ""} label="เพศ *" onChange={handleChange}>
            <MenuItem value="" disabled sx={{ fontStyle: "italic" }}>
              เลือกเพศ
            </MenuItem>
            <MenuItem value="male">ชาย</MenuItem>
            <MenuItem value="female">หญิง</MenuItem>
            <MenuItem value="other">อื่นๆ</MenuItem>
          </Select>
          <FormHelperText sx={{ mx: 0 }} error={Boolean(errors.gender)}>
            {errors.gender || " "}
          </FormHelperText>
        </StyledFormControl>
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="nationality" label="สัญชาติ *" value={formData.nationality} onChange={handleChange} required error={Boolean(errors.nationality)} helperText={errors.nationality || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="religion" label="ศาสนา *" value={formData.religion} onChange={handleChange} required error={Boolean(errors.religion)} helperText={errors.religion || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField name="id_card_number" label="เลขบัตรประชาชน (13 หลัก) *" inputMode="numeric" placeholder="เลขบัตรประชาชน 13 หลัก" value={formData.id_card_number} onChange={handleChange} required error={Boolean(errors.id_card_number)} helperText={errors.id_card_number || "ตามหลักตรวจสอบความถูกต้องของเลขบัตร"} sx={inputSx} />
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField
            name="id_card_issued_date"
            label="วันออกบัตรประชาชน *"
            type="date"
            value={formData.id_card_issued_date}
            onChange={handleChange}
            required
            error={Boolean(errors.id_card_issued_date)}
            helperText={errors.id_card_issued_date || ""}
            InputLabelProps={{ shrink: true }}
            InputProps={{
              startAdornment: (
                <InputAdornment position="start">
                  <CalendarMonth sx={{ color: COLORS.tealBrand, fontSize: 22 }} />
                </InputAdornment>
              ),
            }}
            sx={{ flex: 1, ...inputSx }}
          />
          <TextField
            name="id_card_expiry_date"
            label="วันหมดอายุบัตรประชาชน *"
            type="date"
            value={formData.id_card_expiry_date}
            onChange={handleChange}
            required
            error={Boolean(errors.id_card_expiry_date)}
            helperText={errors.id_card_expiry_date || ""}
            InputLabelProps={{ shrink: true }}
            InputProps={{
              startAdornment: (
                <InputAdornment position="start">
                  <CalendarMonth sx={{ color: COLORS.tealBrand, fontSize: 22 }} />
                </InputAdornment>
              ),
            }}
            sx={{ flex: 1, ...inputSx }}
          />
        </Box>
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="email" label="อีเมล *" type="email" value={formData.email} onChange={handleChange} required error={Boolean(errors.email)} helperText={errors.email || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="phone_number" label="เบอร์โทรศัพท์ *" value={formData.phone_number} onChange={handleChange} required inputMode="tel" placeholder="0891234567" error={Boolean(errors.phone_number)} helperText={errors.phone_number || "ตัวเลขอย่างน้อย 9 หลัก"} sx={{ flex: 1, ...inputSx }} />
        </Box>
      </Box>
    </SectionCard>
  </Box>
);

const Step2 = ({
  formData,
  handleChange,
  updateRegisteredAddressField,
  provinces,
  districts,
  subDistricts,
  loadingAddress,
  errors,
}: any) => (
  <Box sx={{ display: "flex", flexDirection: "column", gap: 3 }}>
    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        ที่อยู่ตามทะเบียนบ้าน
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
          <TextField
            name="registered_house_number"
            label="บ้านเลขที่ *"
            value={formData.registered_house_number}
            onChange={handleChange}
            required
            error={Boolean(errors.registered_house_number)}
            helperText={errors.registered_house_number || ""}
            sx={{ flex: "1 1 100px", minWidth: 100, ...inputSx }}
          />
          <TextField
            name="registered_moo"
            label="หมู่ที่ *"
            value={formData.registered_moo}
            onChange={handleChange}
            required
            error={Boolean(errors.registered_moo)}
            helperText={errors.registered_moo || ""}
            sx={{ flex: "1 1 80px", minWidth: 80, ...inputSx }}
          />
        </Box>
        <TextField
          name="registered_road"
          label="ถนน/ซอย *"
          value={formData.registered_road}
          onChange={handleChange}
          required
          error={Boolean(errors.registered_road)}
          helperText={errors.registered_road || ""}
          sx={inputSx}
        />
        <ProvinceSearchSelect
          label="จังหวัด"
          options={provinces}
          value={formData.registered_province || ""}
          onChange={(v) => updateRegisteredAddressField("registered_province", v)}
          required
          error={Boolean(errors.registered_province)}
          helperText={errors.registered_province || "แตะช่องนี้แล้วเลือกจากรายการ หรือพิมพ์ค้นหา"}
          searchPlaceholder="พิมพ์ค้นหาจังหวัด..."
        />
        <ProvinceSearchSelect
          label="เขต/อำเภอ"
          options={districts}
          value={formData.registered_district || ""}
          onChange={(v) => updateRegisteredAddressField("registered_district", v)}
          disabled={!formData.registered_province}
          required
          error={Boolean(errors.registered_district)}
          helperText={
            errors.registered_district ||
            (!formData.registered_province
              ? "เลือกจังหวัดก่อน"
              : loadingAddress && districts.length === 0
                ? "กำลังโหลดอำเภอ..."
                : districts.length === 0
                  ? "ยังโหลดอำเภอไม่ได้ กรุณาลองใหม่"
                  : "แตะช่องนี้แล้วเลือกจากรายการ หรือพิมพ์ค้นหา")
          }
          emptyText={loadingAddress ? "กำลังโหลดอำเภอ..." : "ไม่พบอำเภอ"}
          searchPlaceholder="พิมพ์ค้นหาอำเภอ/เขต..."
        />
        <ProvinceSearchSelect
          label="แขวง/ตำบล"
          options={subDistricts}
          value={formData.registered_subdistrict || ""}
          onChange={(v) => updateRegisteredAddressField("registered_subdistrict", v)}
          disabled={!formData.registered_district}
          required
          error={Boolean(errors.registered_subdistrict)}
          helperText={
            errors.registered_subdistrict ||
            (!formData.registered_district
              ? "เลือกอำเภอก่อน"
              : loadingAddress && subDistricts.length === 0
                ? "กำลังโหลดตำบล..."
                : subDistricts.length === 0
                  ? "ยังโหลดตำบลไม่ได้ กรุณาลองใหม่"
                  : "แตะช่องนี้แล้วเลือกจากรายการ หรือพิมพ์ค้นหา")
          }
          emptyText={loadingAddress ? "กำลังโหลดตำบล..." : "ไม่พบตำบล"}
          searchPlaceholder="พิมพ์ค้นหาแขวง/ตำบล..."
        />
        <Box sx={{ display: "flex", gap: 2 }}>
          <TextField name="registered_zip_code" label="รหัสไปรษณีย์ *" value={formData.registered_zip_code || ""} InputProps={{ readOnly: true }} error={Boolean(errors.registered_zip_code)} helperText={errors.registered_zip_code || "กำหนดอัตโนมัติเมื่อเลือกตำบล"} sx={{ flex: 1, ...inputSx }} />
          <TextField name="registered_country" label="ประเทศ *" value={formData.registered_country || ""} onChange={handleChange} required error={Boolean(errors.registered_country)} helperText={errors.registered_country || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField
          name="registered_phone"
          label="โทรศัพท์ (ตามทะเบียนบ้าน) *"
          inputMode="tel"
          value={formData.registered_phone}
          onChange={handleChange}
          required
          error={Boolean(errors.registered_phone)}
          helperText={errors.registered_phone || ""}
          sx={inputSx}
        />
      </Box>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        ข้อมูลบิดา
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <Box sx={{ display: "flex", gap: 2 }}>
          <TextField name="father_first_name" label="ชื่อบิดา *" value={formData.father_first_name} onChange={handleChange} required error={Boolean(errors.father_first_name)} helperText={errors.father_first_name || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="father_last_name" label="นามสกุลบิดา *" value={formData.father_last_name} onChange={handleChange} required error={Boolean(errors.father_last_name)} helperText={errors.father_last_name || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <Typography variant="caption" sx={{ color: "#64748b", fontWeight: 600 }}>ที่อยู่บิดา *</Typography>
        <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
          <TextField name="father_house_number" label="บ้านเลขที่ *" value={formData.father_house_number} onChange={handleChange} required error={Boolean(errors.father_house_number)} helperText={errors.father_house_number || ""} sx={{ flex: "1 1 100px", minWidth: 100, ...inputSx }} />
          <TextField name="father_moo" label="หมู่ที่ *" value={formData.father_moo} onChange={handleChange} required error={Boolean(errors.father_moo)} helperText={errors.father_moo || ""} sx={{ flex: "1 1 80px", minWidth: 80, ...inputSx }} />
        </Box>
        <TextField name="father_road" label="ถนน/ซอย *" value={formData.father_road} onChange={handleChange} required error={Boolean(errors.father_road)} helperText={errors.father_road || ""} sx={inputSx} />
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="father_subdistrict" label="แขวง/ตำบล *" value={formData.father_subdistrict} onChange={handleChange} required error={Boolean(errors.father_subdistrict)} helperText={errors.father_subdistrict || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="father_district" label="เขต/อำเภอ *" value={formData.father_district} onChange={handleChange} required error={Boolean(errors.father_district)} helperText={errors.father_district || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField name="father_province" label="จังหวัด *" value={formData.father_province} onChange={handleChange} required error={Boolean(errors.father_province)} helperText={errors.father_province || ""} sx={inputSx} />
        <TextField name="father_phone" label="โทรศัพท์ (บิดา) *" inputMode="tel" value={formData.father_phone} onChange={handleChange} required error={Boolean(errors.father_phone)} helperText={errors.father_phone || ""} sx={inputSx} />
      </Box>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        ข้อมูลมารดา
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <Box sx={{ display: "flex", gap: 2 }}>
          <TextField name="mother_first_name" label="ชื่อมารดา *" value={formData.mother_first_name} onChange={handleChange} required error={Boolean(errors.mother_first_name)} helperText={errors.mother_first_name || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="mother_last_name" label="นามสกุลมารดา *" value={formData.mother_last_name} onChange={handleChange} required error={Boolean(errors.mother_last_name)} helperText={errors.mother_last_name || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <Typography variant="caption" sx={{ color: "#64748b", fontWeight: 600 }}>ที่อยู่มารดา *</Typography>
        <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
          <TextField name="mother_house_number" label="บ้านเลขที่ *" value={formData.mother_house_number} onChange={handleChange} required error={Boolean(errors.mother_house_number)} helperText={errors.mother_house_number || ""} sx={{ flex: "1 1 100px", minWidth: 100, ...inputSx }} />
          <TextField name="mother_moo" label="หมู่ที่ *" value={formData.mother_moo} onChange={handleChange} required error={Boolean(errors.mother_moo)} helperText={errors.mother_moo || ""} sx={{ flex: "1 1 80px", minWidth: 80, ...inputSx }} />
        </Box>
        <TextField name="mother_road" label="ถนน/ซอย *" value={formData.mother_road} onChange={handleChange} required error={Boolean(errors.mother_road)} helperText={errors.mother_road || ""} sx={inputSx} />
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="mother_subdistrict" label="แขวง/ตำบล *" value={formData.mother_subdistrict} onChange={handleChange} required error={Boolean(errors.mother_subdistrict)} helperText={errors.mother_subdistrict || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="mother_district" label="เขต/อำเภอ *" value={formData.mother_district} onChange={handleChange} required error={Boolean(errors.mother_district)} helperText={errors.mother_district || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField name="mother_province" label="จังหวัด *" value={formData.mother_province} onChange={handleChange} required error={Boolean(errors.mother_province)} helperText={errors.mother_province || ""} sx={inputSx} />
        <TextField name="mother_phone" label="โทรศัพท์ (มารดา) *" inputMode="tel" value={formData.mother_phone} onChange={handleChange} required error={Boolean(errors.mother_phone)} helperText={errors.mother_phone || ""} sx={inputSx} />
      </Box>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        บุคคลที่สามารถติดต่อได้ (ฉุกเฉิน)
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <Box sx={{ display: "flex", gap: 2 }}>
          <TextField name="emergency_contact_first_name" label="ชื่อ *" value={formData.emergency_contact_first_name} onChange={handleChange} required error={Boolean(errors.emergency_contact_first_name)} helperText={errors.emergency_contact_first_name || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="emergency_contact_last_name" label="นามสกุล *" value={formData.emergency_contact_last_name} onChange={handleChange} required error={Boolean(errors.emergency_contact_last_name)} helperText={errors.emergency_contact_last_name || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <Typography variant="caption" sx={{ color: "#64748b", fontWeight: 600 }}>ที่อยู่ผู้ติดต่อ *</Typography>
        <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
          <TextField name="emergency_contact_house_number" label="บ้านเลขที่ *" value={formData.emergency_contact_house_number} onChange={handleChange} required error={Boolean(errors.emergency_contact_house_number)} helperText={errors.emergency_contact_house_number || ""} sx={{ flex: "1 1 100px", minWidth: 100, ...inputSx }} />
          <TextField name="emergency_contact_moo" label="หมู่ที่ *" value={formData.emergency_contact_moo} onChange={handleChange} required error={Boolean(errors.emergency_contact_moo)} helperText={errors.emergency_contact_moo || ""} sx={{ flex: "1 1 80px", minWidth: 80, ...inputSx }} />
        </Box>
        <TextField name="emergency_contact_road" label="ถนน/ซอย *" value={formData.emergency_contact_road} onChange={handleChange} required error={Boolean(errors.emergency_contact_road)} helperText={errors.emergency_contact_road || ""} sx={inputSx} />
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="emergency_contact_subdistrict" label="แขวง/ตำบล *" value={formData.emergency_contact_subdistrict} onChange={handleChange} required error={Boolean(errors.emergency_contact_subdistrict)} helperText={errors.emergency_contact_subdistrict || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="emergency_contact_district" label="เขต/อำเภอ *" value={formData.emergency_contact_district} onChange={handleChange} required error={Boolean(errors.emergency_contact_district)} helperText={errors.emergency_contact_district || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
        <TextField name="emergency_contact_province" label="จังหวัด *" value={formData.emergency_contact_province} onChange={handleChange} required error={Boolean(errors.emergency_contact_province)} helperText={errors.emergency_contact_province || ""} sx={inputSx} />
        <TextField name="emergency_contact_phone" label="โทรศัพท์ผู้ติดต่อฉุกเฉิน *" inputMode="tel" placeholder="0891234567" value={formData.emergency_contact_phone} onChange={handleChange} required error={Boolean(errors.emergency_contact_phone)} helperText={errors.emergency_contact_phone || "ตัวเลขอย่างน้อย 9 หลัก"} sx={inputSx} />
      </Box>
    </SectionCard>
  </Box>
);

const Step3 = ({
  formData,
  handleChange,
  handleWorkExperienceChange,
  addWorkExperience,
  removeWorkExperience,
  errors,
}: any) => (
  <Box
    sx={{
      display: "flex",
      flexDirection: "column",
      gap: 3,
      "& .MuiRadio-root.Mui-checked": { color: COLORS.tealBrand },
    }}
  >
    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        สถานภาพสมรส *
      </Typography>
      <FormControl component="fieldset" fullWidth required error={Boolean(errors.marital_status)}>
        <RadioGroup row name="marital_status" value={formData.marital_status} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="single" control={<Radio />} label="โสด" sx={{ color: "#475569" }} />
          <FormControlLabel value="married" control={<Radio />} label="สมรส" sx={{ color: "#475569" }} />
          <FormControlLabel value="divorced" control={<Radio />} label="หย่าร้าง" sx={{ color: "#475569" }} />
          <FormControlLabel value="other" control={<Radio />} label="อื่นๆ" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.marital_status)} sx={{ mx: 0 }}>
          {errors.marital_status || " "}
        </FormHelperText>
      </FormControl>
      {formData.marital_status === "other" && (
        <TextField name="marital_status_other" label="ระบุสถานภาพสมรสอื่น ๆ *" value={formData.marital_status_other} onChange={handleChange} fullWidth sx={{ mt: 2, ...inputSx }} required error={Boolean(errors.marital_status_other)} helperText={errors.marital_status_other || ""} />
      )}
      {formData.marital_status === "married" && (
        <SectionCard sx={{ mt: 2, bgcolor: "rgba(44, 165, 141, 0.06)", borderColor: "rgba(44, 165, 141, 0.25)" }}>
          <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
            ข้อมูลคู่สมรส *
          </Typography>
          <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
            <StyledFormControl sx={inputSx} required error={Boolean(errors.spouse_title)}>
              <InputLabel id="spouse-title-label">คำนำหน้า *</InputLabel>
              <Select name="spouse_title" labelId="spouse-title-label" value={formData.spouse_title || ""} label="คำนำหน้า *" onChange={handleChange}>
                <MenuItem value="" disabled sx={{ fontStyle: "italic" }}>เลือก</MenuItem>
                <MenuItem value="mr">นาย</MenuItem>
                <MenuItem value="mrs">นาง</MenuItem>
                <MenuItem value="miss">นางสาว</MenuItem>
              </Select>
              <FormHelperText error={Boolean(errors.spouse_title)} sx={{ mx: 0 }}>{errors.spouse_title || " "}</FormHelperText>
            </StyledFormControl>
            <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
              <TextField name="spouse_first_name" label="ชื่อ *" value={formData.spouse_first_name} onChange={handleChange} required error={Boolean(errors.spouse_first_name)} helperText={errors.spouse_first_name || ""} sx={{ flex: 1, ...inputSx }} />
              <TextField name="spouse_last_name" label="นามสกุล *" value={formData.spouse_last_name} onChange={handleChange} required error={Boolean(errors.spouse_last_name)} helperText={errors.spouse_last_name || ""} sx={{ flex: 1, ...inputSx }} />
            </Box>
            <Typography variant="caption" sx={{ color: "#64748b", fontWeight: 600 }}>ที่อยู่คู่สมรส *</Typography>
            <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
              <TextField name="spouse_house_number" label="บ้านเลขที่ *" value={formData.spouse_house_number} onChange={handleChange} required error={Boolean(errors.spouse_house_number)} helperText={errors.spouse_house_number || ""} sx={{ flex: "1 1 100px", minWidth: 100, ...inputSx }} />
              <TextField name="spouse_moo" label="หมู่ที่ *" value={formData.spouse_moo} onChange={handleChange} required error={Boolean(errors.spouse_moo)} helperText={errors.spouse_moo || ""} sx={{ flex: "1 1 80px", minWidth: 80, ...inputSx }} />
            </Box>
            <TextField name="spouse_road" label="ถนน/ซอย *" value={formData.spouse_road} onChange={handleChange} required error={Boolean(errors.spouse_road)} helperText={errors.spouse_road || ""} sx={inputSx} />
            <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
              <TextField name="spouse_subdistrict" label="แขวง/ตำบล *" value={formData.spouse_subdistrict} onChange={handleChange} required error={Boolean(errors.spouse_subdistrict)} helperText={errors.spouse_subdistrict || ""} sx={{ flex: 1, ...inputSx }} />
              <TextField name="spouse_district" label="เขต/อำเภอ *" value={formData.spouse_district} onChange={handleChange} required error={Boolean(errors.spouse_district)} helperText={errors.spouse_district || ""} sx={{ flex: 1, ...inputSx }} />
            </Box>
            <TextField name="spouse_province" label="จังหวัด *" value={formData.spouse_province} onChange={handleChange} required error={Boolean(errors.spouse_province)} helperText={errors.spouse_province || ""} sx={inputSx} />
            <TextField name="spouse_phone" label="โทรศัพท์ (คู่สมรส) *" inputMode="tel" value={formData.spouse_phone} onChange={handleChange} required error={Boolean(errors.spouse_phone)} helperText={errors.spouse_phone || ""} sx={inputSx} />
          </Box>
        </SectionCard>
      )}
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        สถานภาพทางทหาร *
      </Typography>
      <FormControl component="fieldset" fullWidth required error={Boolean(errors.military_status)}>
        <RadioGroup row name="military_status" value={formData.military_status} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="completed" control={<Radio />} label="ผ่านการเกณฑ์แล้ว" sx={{ color: "#475569" }} />
          <FormControlLabel value="not_completed" control={<Radio />} label="ยังไม่ผ่าน" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.military_status)} sx={{ mx: 0 }}>
          {errors.military_status || " "}
        </FormHelperText>
      </FormControl>
      {formData.military_status === "not_completed" && (
        <TextField name="military_reason" label="เหตุผลที่ยังไม่ผ่านการเกณฑ์ทหาร *" value={formData.military_reason} onChange={handleChange} fullWidth sx={{ mt: 2, ...inputSx }} required error={Boolean(errors.military_reason)} helperText={errors.military_reason || ""} />
      )}
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        การศึกษา *
      </Typography>
      <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
        <StyledFormControl sx={inputSx} error={Boolean(errors.education_level)} required>
          <InputLabel id="edu-level-label">ระดับการศึกษาสูงสุด *</InputLabel>
          <Select name="education_level" labelId="edu-level-label" value={formData.education_level || ""} label="ระดับการศึกษาสูงสุด *" onChange={handleChange}>
            <MenuItem value="" disabled sx={{ fontStyle: "italic" }}>
              เลือกระดับการศึกษา
            </MenuItem>
            <MenuItem value="high_school">มัธยมศึกษา</MenuItem>
            <MenuItem value="diploma">อนุปริญญา/ปวส.</MenuItem>
            <MenuItem value="bachelor">ปริญญาตรี</MenuItem>
            <MenuItem value="master">ปริญญาโท</MenuItem>
            <MenuItem value="doctorate">ปริญญาเอก</MenuItem>
          </Select>
          <FormHelperText error={Boolean(errors.education_level)} sx={{ mx: 0 }}>
            {errors.education_level || " "}
          </FormHelperText>
        </StyledFormControl>
        <TextField name="education_institution" label="สถาบันการศึกษา *" value={formData.education_institution} onChange={handleChange} required error={Boolean(errors.education_institution)} helperText={errors.education_institution || ""} sx={inputSx} />
        <TextField name="education_graduation_year" label="ปีที่สำเร็จการศึกษา (พ.ศ.) *" value={formData.education_graduation_year} onChange={handleChange} required error={Boolean(errors.education_graduation_year)} helperText={errors.education_graduation_year || "เช่น 2555"} sx={inputSx} />
        <Box sx={{ display: "flex", gap: 2, flexDirection: { xs: "column", sm: "row" } }}>
          <TextField name="education_district" label="อำเภอ/เขต (สถาบันที่จบการศึกษา) *" value={formData.education_district} onChange={handleChange} required error={Boolean(errors.education_district)} helperText={errors.education_district || ""} sx={{ flex: 1, ...inputSx }} />
          <TextField name="education_province" label="จังหวัด (สถาบันที่จบการศึกษา) *" value={formData.education_province} onChange={handleChange} required error={Boolean(errors.education_province)} helperText={errors.education_province || ""} sx={{ flex: 1, ...inputSx }} />
        </Box>
      </Box>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        ประสบการณ์ทำงาน
      </Typography>
      {formData.work_experiences.map((exp: any, index: number) => (
        <Box
          key={index}
          sx={{
            p: 2,
            mb: 2,
            borderRadius: 12,
            border: "1px solid rgba(44, 165, 141, 0.25)",
            bgcolor: "rgba(255, 255, 255, 0.6)",
            position: "relative",
          }}
        >
          {formData.work_experiences.length > 1 && (
            <IconButton
              onClick={() => removeWorkExperience(index)}
              size="small"
              sx={{
                position: "absolute",
                top: 8,
                right: 8,
                color: "#94a3b8",
                "&:hover": { color: "#dc2626" },
              }}
            >
              <Delete fontSize="small" />
            </IconButton>
          )}
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
            <TextField name="company_name" label="ชื่อบริษัท" value={exp.company_name} onChange={(e) => handleWorkExperienceChange(index, e)} fullWidth size="small" sx={inputSx} />
            <TextField name="position" label="ตำแหน่ง" value={exp.position} onChange={(e) => handleWorkExperienceChange(index, e)} fullWidth size="small" sx={inputSx} />
            <TextField name="duration" label="ระยะเวลา (เช่น 2 ปี 3 เดือน)" value={exp.duration} onChange={(e) => handleWorkExperienceChange(index, e)} fullWidth size="small" sx={inputSx} />
          </Box>
        </Box>
      ))}
      <Button
        startIcon={<AddCircleOutline />}
        onClick={addWorkExperience}
        variant="outlined"
        sx={{
          borderColor: COLORS.tealBrand,
          color: COLORS.tealBrand,
          fontWeight: 600,
          borderRadius: 12,
          "&:hover": { borderColor: COLORS.tealBrand, bgcolor: "rgba(44, 165, 141, 0.08)" },
        }}
      >
        เพิ่มประสบการณ์ทำงาน
      </Button>
    </SectionCard>
  </Box>
);

const Step4 = ({
  formData,
  handleChange,
  handleFileChange,
  handleRemoveDocument,
  errors,
  applicantSignature,
  onApplicantSignatureChange,
  signatureTouched,
}: any) => (
  <Box
    sx={{
      display: "flex",
      flexDirection: "column",
      gap: 3,
      "& .MuiRadio-root.Mui-checked": { color: COLORS.tealBrand },
    }}
  >
    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        ยานพาหนะและใบอนุญาต *
      </Typography>
      <FormControl component="fieldset" fullWidth sx={{ mb: 2 }} error={Boolean(errors.vehicle_type)} required>
        <FormLabel sx={{ color: COLORS.navyDeep, mb: 1 }}>ยานพาหนะ *</FormLabel>
        <RadioGroup row name="vehicle_type" value={formData.vehicle_type} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="none" control={<Radio />} label="ไม่มี" sx={{ color: "#475569" }} />
          <FormControlLabel value="motorcycle" control={<Radio />} label="รถจักรยานยนต์" sx={{ color: "#475569" }} />
          <FormControlLabel value="car" control={<Radio />} label="รถยนต์" sx={{ color: "#475569" }} />
          <FormControlLabel value="other" control={<Radio />} label="อื่นๆ" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.vehicle_type)} sx={{ mx: 0 }}>
          {errors.vehicle_type || " "}
        </FormHelperText>
      </FormControl>
      {formData.vehicle_type === "other" && (
        <TextField name="vehicle_type_other" label="ระบุยานพาหนะอื่น ๆ *" value={formData.vehicle_type_other} onChange={handleChange} fullWidth sx={{ mb: 2, ...inputSx }} required error={Boolean(errors.vehicle_type_other)} helperText={errors.vehicle_type_other || ""} />
      )}
      <FormControl component="fieldset" fullWidth error={Boolean(errors.driving_license_type)} required>
        <FormLabel sx={{ color: COLORS.navyDeep, mb: 1 }}>ใบอนุญาตขับขี่ *</FormLabel>
        <RadioGroup row name="driving_license_type" value={formData.driving_license_type} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="none" control={<Radio />} label="ไม่มี" sx={{ color: "#475569" }} />
          <FormControlLabel value="motorcycle" control={<Radio />} label="จักรยานยนต์" sx={{ color: "#475569" }} />
          <FormControlLabel value="car" control={<Radio />} label="รถยนต์" sx={{ color: "#475569" }} />
          <FormControlLabel value="other" control={<Radio />} label="อื่นๆ" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.driving_license_type)} sx={{ mx: 0 }}>
          {errors.driving_license_type || " "}
        </FormHelperText>
      </FormControl>
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        สุขภาพและประวัติ *
      </Typography>
      <FormControl component="fieldset" fullWidth sx={{ mb: 2 }} error={Boolean(errors.chronic_disease)} required>
        <FormLabel sx={{ color: COLORS.navyDeep, mb: 1 }}>มีโรคประจำตัวหรือไม่ *</FormLabel>
        <RadioGroup row name="chronic_disease" value={formData.chronic_disease} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="no" control={<Radio />} label="ไม่มี" sx={{ color: "#475569" }} />
          <FormControlLabel value="yes" control={<Radio />} label="มี" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.chronic_disease)} sx={{ mx: 0 }}>
          {errors.chronic_disease || " "}
        </FormHelperText>
      </FormControl>
      {formData.chronic_disease === "yes" && (
        <TextField name="chronic_disease_detail" label="ระบุโรคประจำตัว *" value={formData.chronic_disease_detail} onChange={handleChange} fullWidth sx={{ mb: 2, ...inputSx }} required error={Boolean(errors.chronic_disease_detail)} helperText={errors.chronic_disease_detail || ""} />
      )}
      <FormControl component="fieldset" fullWidth error={Boolean(errors.criminal_record)} required>
        <FormLabel sx={{ color: COLORS.navyDeep, mb: 1 }}>มีประวัติอาชญากรรมหรือไม่ *</FormLabel>
        <RadioGroup row name="criminal_record" value={formData.criminal_record} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="no" control={<Radio />} label="ไม่มี" sx={{ color: "#475569" }} />
          <FormControlLabel value="yes" control={<Radio />} label="มี" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.criminal_record)} sx={{ mx: 0 }}>
          {errors.criminal_record || " "}
        </FormHelperText>
      </FormControl>
      {formData.criminal_record === "yes" && (
        <TextField name="criminal_details" label="ระบุรายละเอียดคดี *" value={formData.criminal_details} onChange={handleChange} fullWidth sx={{ mt: 2, ...inputSx }} required error={Boolean(errors.criminal_details)} helperText={errors.criminal_details || ""} />
      )}
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        ประกันสังคม *
      </Typography>
      <FormControl component="fieldset" fullWidth error={Boolean(errors.social_security)} required>
        <RadioGroup row name="social_security" value={formData.social_security} onChange={handleChange} sx={{ gap: 1 }}>
          <FormControlLabel value="yes" control={<Radio />} label="มี" sx={{ color: "#475569" }} />
          <FormControlLabel value="no" control={<Radio />} label="ไม่มี" sx={{ color: "#475569" }} />
        </RadioGroup>
        <FormHelperText error={Boolean(errors.social_security)} sx={{ mx: 0 }}>
          {errors.social_security || " "}
        </FormHelperText>
      </FormControl>
      {formData.social_security === "yes" && (
        <TextField name="social_security_hospital" label="โรงพยาบาลตามสิทธิ์ *" value={formData.social_security_hospital} onChange={handleChange} fullWidth sx={{ mt: 2, ...inputSx }} required error={Boolean(errors.social_security_hospital)} helperText={errors.social_security_hospital || ""} />
      )}
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 2 }}>
        ช่องทางการสมัครงาน
      </Typography>
      <FormControl component="fieldset" fullWidth>
        <RadioGroup row name="application_channel" value={formData.application_channel} onChange={handleChange} sx={{ gap: 1, flexWrap: "wrap" }}>
          <FormControlLabel value="online" control={<Radio />} label="ออนไลน์" sx={{ color: "#475569" }} />
          <FormControlLabel value="walk_in" control={<Radio />} label="Walk-in" sx={{ color: "#475569" }} />
          <FormControlLabel value="referral" control={<Radio />} label="แนะนำ" sx={{ color: "#475569" }} />
          <FormControlLabel value="job_posting" control={<Radio />} label="ประกาศงาน" sx={{ color: "#475569" }} />
          <FormControlLabel value="other" control={<Radio />} label="อื่นๆ" sx={{ color: "#475569" }} />
        </RadioGroup>
      </FormControl>
      {formData.application_channel === "other" && (
        <TextField name="application_channel_other" label="ระบุช่องทางอื่น ๆ" value={formData.application_channel_other} onChange={handleChange} fullWidth sx={{ mt: 2, ...inputSx }} />
      )}
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.navyDeep, mb: 1 }}>
        ลายเซ็นผู้สมัคร *
      </Typography>
      <Typography variant="body2" sx={{ color: "#64748b", mb: 2, fontSize: 13, lineHeight: 1.5 }}>
        ข้าพเจ้าขอรับรองว่าข้อความในใบสมัครเป็นความจริงทุกประการ และยินยอมปฏิบัติตามระเบียบของบริษัท
      </Typography>
      <ApplicantSignaturePad
        value={applicantSignature}
        onChange={onApplicantSignatureChange}
        error={signatureTouched && !applicantSignature}
        errorMessage="กรุณาลงลายเซ็นผู้สมัคร"
      />
    </SectionCard>

    <SectionCard>
      <Typography variant="subtitle1" fontWeight={600} sx={{ color: COLORS.tealBrand, mb: 2 }}>
        เอกสารอื่น ๆ (ถ้ามี)
      </Typography>
      <Button
        variant="outlined"
        component="label"
        fullWidth
        startIcon={<UploadFile />}
        sx={{
          py: 2.5,
          borderRadius: 12,
          borderColor: "rgba(44, 165, 141, 0.5)",
          borderStyle: "dashed",
          color: COLORS.tealBrand,
          "&:hover": {
            borderColor: COLORS.tealBrand,
            bgcolor: "rgba(44, 165, 141, 0.06)",
          },
        }}
      >
        คลิกเพื่อแนบไฟล์
        <input type="file" name="other_documents" hidden multiple onChange={handleFileChange} />
      </Button>
      {formData.other_documents.length > 0 && (
        <List sx={{ mt: 2 }}>
          {formData.other_documents.map((file: File, index: number) => (
            <ListItem
              key={index}
              sx={{
                borderRadius: 12,
                bgcolor: "rgba(255, 255, 255, 0.8)",
                mb: 1,
                border: "1px solid rgba(44, 165, 141, 0.2)",
              }}
              secondaryAction={
                <IconButton edge="end" onClick={() => handleRemoveDocument(index)} size="small" sx={{ color: "#94a3b8" }}>
                  <Delete />
                </IconButton>
              }
            >
              <ListItemIcon sx={{ minWidth: 36 }}>
                <UploadFile sx={{ color: COLORS.tealBrand, fontSize: 20 }} />
              </ListItemIcon>
              <ListItemText primary={file.name} secondary={`${(file.size / 1024).toFixed(2)} KB`} sx={{ color: COLORS.navyDeep }} />
            </ListItem>
          ))}
        </List>
      )}
    </SectionCard>
  </Box>
);

export default Register;
