/**
 * สีไอคอน/พื้นหลังการ์ดตาม withdrawal_type (สอดคล้องหน้าเว็บ)
 */
export function getWithdrawalTypeListAccent(withdrawalType: string): { bg: string; color: string } {
  switch (withdrawalType) {
    case "cash":
      return { bg: "rgba(59,130,246,0.15)", color: "#3b82f6" };
    case "non_security_guard":
      return { bg: "rgba(124,58,237,0.15)", color: "#7c3aed" };
    case "rent_withdraw":
      return { bg: "rgba(14,165,233,0.15)", color: "#0ea5e9" };
    case "mts_salary":
      return { bg: "rgba(245,158,11,0.15)", color: "#d97706" };
    case "fuel_withdraw":
      return { bg: "rgba(234,88,12,0.15)", color: "#ea580c" };
    case "reserve_general":
      return { bg: "rgba(6,182,212,0.15)", color: "#0891b2" };
    case "reserve_fuel":
      return { bg: "rgba(14,116,144,0.15)", color: "#0e7490" };
    default:
      return { bg: "rgba(44,165,141,0.15)", color: "#2ca58d" };
  }
}
