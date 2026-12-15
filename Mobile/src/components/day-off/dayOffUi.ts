import dayjs from "dayjs";
import "dayjs/locale/th";

dayjs.locale("th");

export const DAY_OFF_PRIMARY = "#2ca58d";
export const DAY_OFF_RANGE_ACCENT = "#4fc3f7";

export function dayOffThemeSurfaces(isDarkMode: boolean) {
  return {
    bgColor: isDarkMode ? "#0a1929" : "#f1f5f9",
    cardBg: isDarkMode ? "#132f4c" : "#ffffff",
    labelColor: isDarkMode ? "rgba(255,255,255,0.95)" : "#1e293b",
    secondaryColor: isDarkMode ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)",
  };
}

export function formatDayOffThaiDate(dateStr?: string | null): string {
  if (!dateStr) return "";
  return dayjs(dateStr).format("DD MMM YYYY");
}

/** แสดงบนการ์ดประวัติ — ใช้วันที่รูปแบบไทยจากฟิลด์หลัก ไม่ใช้ label ดิบจาก API */
export function dayOffCardTitleLine(row: {
  entry_type: string;
  off_date?: string | null;
  range_start?: string | null;
  range_end?: string | null;
  label?: string;
}): string {
  if (row.entry_type === "single") {
    const fromField = formatDayOffThaiDate(row.off_date);
    if (fromField) return fromField;
    return (row.label ?? "").trim();
  }
  const a = formatDayOffThaiDate(row.range_start);
  const b = formatDayOffThaiDate(row.range_end);
  if (a && b) return `${a} — ${b}`;
  return (row.label ?? "").trim();
}

export function dayOffDateFieldSx(isDarkMode: boolean, primaryColor = DAY_OFF_PRIMARY) {
  const secondaryColor = isDarkMode ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)";
  return {
    "& .MuiOutlinedInput-root": {
      borderRadius: "16px",
      bgcolor: isDarkMode ? "rgba(22,33,46,0.6)" : "#f8fafc",
      fontSize: 15,
      transition: "all 0.2s ease-in-out",
      "& fieldset": {
        borderColor: isDarkMode ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.06)",
        borderWidth: "1.5px",
      },
      "&:hover fieldset": { borderColor: primaryColor },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: primaryColor },
      "&.Mui-focused": {
        bgcolor: isDarkMode ? "rgba(44,165,141,0.05)" : "#ffffff",
        boxShadow: `0 4px 12px ${secondaryColor}`,
      },
    },
  };
}
