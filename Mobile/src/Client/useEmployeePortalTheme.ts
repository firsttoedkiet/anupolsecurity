import { useTheme } from "@mui/material";

/**
 * สีและพื้นหลังให้สอดคล้องกับ Employee (เช่น Profile.tsx, Home.tsx)
 */
export function useEmployeePortalTheme() {
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";

  return {
    theme,
    isDark,
    labelColor: isDark ? "white" : "#0a2342",
    secondaryColor: isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)",
    pageBg: isDark ? "#10221e" : "#f6f8f8",
    cardSurface: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    cardBorder: "rgba(44,165,141,0.2)",
    cardShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
    accentTeal: "#2ca58d",
    navy: "#0a2342",
    /** พื้นหลังช่องกรอก (ให้สอดคล้อง Employee + App outlined input) */
    inputBg: isDark ? "rgba(10,35,66,0.35)" : "#ffffff",
  };
}
