/** รูปแบบตัวเลขเงินกลางของแอป: 100,000.00 รับข้อความที่มีลูกน้ำหรือ ฿ อยู่แล้วได้ */
export function formatMoney(value: unknown, decimals = 2, fallback = "0.00"): string {
  if (value === null || value === undefined) return fallback;
  const cleaned = typeof value === "string" ? value.replace(/[,\s฿]|บาท/g, "") : value;
  if (cleaned === "") return fallback;
  const num = Number(cleaned);
  if (!Number.isFinite(num)) return fallback;
  return num.toLocaleString("en-US", {
    minimumFractionDigits: decimals,
    maximumFractionDigits: decimals,
  });
}

export function formatTHB(value: unknown, decimals = 2): string {
  return `฿${formatMoney(value, decimals)}`;
}
