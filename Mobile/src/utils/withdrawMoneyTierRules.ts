import { formatMoney } from "./formatMoney";
export type NormalTier = "new" | "under_2_months" | "over_2_months";

export interface NormalTierOption {
  tier: NormalTier;
  label: string;
}

/** เพดานรอบจ่าย (จันทร์ / พฤหัส) — สอดคล้อง WithdrawMoneyService::UNDER_PERIOD_CAP */
export const UNDER_2_MONTHS_PERIOD_CAP = 500;

/** เพดานรวมต่อสัปดาห์ — สอดคล้อง WithdrawMoneyService::UNDER_WEEKLY_CAP */
export const UNDER_2_MONTHS_WEEKLY_CAP = 1000;

export const DEFAULT_NORMAL_TIER_OPTIONS: NormalTierOption[] = [
  { tier: "new", label: "พนักงานใหม่ (7 วันแรก · สูงสุด 200/วัน)" },
  {
    tier: "under_2_months",
    label: "เข้างานยังไม่ถึง 2 เดือน (1,000/สัปดาห์ · จ 500/พฤ 500)",
  },
  { tier: "over_2_months", label: "เข้างาน 2 เดือนขึ้นไป (1,000/สัปดาห์ · วัน 7/22)" },
];

export const NORMAL_TIER_SHORT_LABELS: Record<NormalTier, string> = {
  new: "พนักงานใหม่",
  under_2_months: "ยังไม่ถึง 2 เดือน",
  over_2_months: "ครบ 2 เดือนขึ้นไป",
};

export const UNDER_2_MONTHS_RULES_TEXT =
  "ยังไม่ถึง 2 เดือน: จันทร์และพฤหัสบดี (เบิกล่วงหน้า เสาร์–อาทิตย์ก่อนจันทร์ / อังคาร–พุธก่อนพฤหัส — บันทึกเป็นวันจ่ายจริง) · สัปดาห์ละไม่เกิน 1,000 บาท (จันทร์ 500 / พฤหัส 500)";

export function tierShortLabel(tierKey: NormalTier): string {
  return NORMAL_TIER_SHORT_LABELS[tierKey];
}

export function normalTierAmountHelperText(tier: NormalTier | ""): string | undefined {
  if (tier === "under_2_months") {
    return `ต่อรอบจันทร์หรือพฤหัสไม่เกิน ${formatMoney(UNDER_2_MONTHS_PERIOD_CAP)} บาท (รวมสัปดาห์ไม่เกิน ${formatMoney(UNDER_2_MONTHS_WEEKLY_CAP)} บาท)`;
  }
  if (tier === "new") {
    return "ไม่เกิน 200 บาท/วัน";
  }
  if (tier === "over_2_months") {
    return "สัปดาห์ละไม่เกิน 1,000 บาท (วันที่ 7 และ 22)";
  }
  return undefined;
}

/** ตรวจยอดก่อนส่ง — คืนข้อความ error หรือ null ถ้าผ่าน */
export function validateNormalTierAmount(tier: NormalTier | "", amount: number): string | null {
  if (tier === "under_2_months" && amount > UNDER_2_MONTHS_PERIOD_CAP + 0.001) {
    return `ช่วงยังไม่ถึง 2 เดือน: เบิกได้ไม่เกิน ${formatMoney(UNDER_2_MONTHS_PERIOD_CAP)} บาทต่อรอบ (จันทร์ / พฤหัส)`;
  }
  if (tier === "new" && amount > 200 + 0.001) {
    return "ช่วงพนักงานใหม่: เบิกได้ไม่เกิน 200 บาทต่อวัน";
  }
  if (tier === "over_2_months" && amount > 1000 + 0.001) {
    return "ช่วง 2 เดือนขึ้นไป: เบิกได้ไม่เกิน 1,000 บาทต่อสัปดาห์";
  }
  return null;
}
