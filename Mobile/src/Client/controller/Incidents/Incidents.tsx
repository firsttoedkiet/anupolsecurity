import { Box, Card, CardActionArea, CircularProgress, Stack, Typography, useTheme, Chip } from "@mui/material";
import { ReportProblem, LocationOn } from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_INCIDENTS_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

interface IncidentRow {
  id: number;
  name?: string | null;
  incident_no?: string | null;
  date_time?: string | null;
  severity?: string;
  incident_location?: string | null;
  guard?: { id: number; name?: string } | null;
}

const ClientIncidents = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<IncidentRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get("client-portal/incidents?per_page=50");
        const items = res?.data?.data?.items as IncidentRow[] | undefined;
        if (!cancelled && res?.data?.status === "success" && Array.isArray(items)) {
          setRows(items);
        } else if (!cancelled) {
          setRows([]);
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          setRows([]);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get]);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_HOME_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        
        {/* Modern Header Section */}
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(220, 38, 38, 0.15)",
              color: "#dc2626",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(220, 38, 38, 0.15)",
            }}
          >
            <ReportProblem sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              เหตุการณ์
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              รายงานเหตุที่เกี่ยวข้องกับองค์กรของคุณ
            </Typography>
          </Box>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : rows.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              borderRadius: "16px",
              border: "2px dashed rgba(220,38,38,0.2)",
              bgcolor: isDark ? "rgba(220,38,38,0.05)" : "rgba(220,38,38,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีรายการเหตุการณ์</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {rows.map((r) => {
              const isHigh = r.severity === "High";
              const isMedium = r.severity === "Medium";
              const tagLabel = isHigh ? "URGENT" : isMedium ? "MEDIUM" : "GENERAL";
              const tagBg = isHigh ? "#dc2626" : isMedium ? "#f59e0b" : "#10b981";
              const iconBg = isHigh ? "rgba(220, 38, 38, 0.15)" : isMedium ? "rgba(245, 158, 11, 0.15)" : "rgba(16, 185, 129, 0.15)";
              const iconColor = isHigh ? "#dc2626" : isMedium ? "#f59e0b" : "#10b981";

              return (
                <Card 
                  key={r.id} 
                  elevation={0} 
                  sx={{
                    position: "relative",
                    borderRadius: "16px",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                    transition: "all 0.2s ease",
                    "&:hover": {
                      borderColor: "rgba(44,165,141,0.4)",
                      boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
                    }
                  }}
                >
                  <CardActionArea
                    onClick={() => navigate(`${CLIENT_INCIDENTS_PATH}/${r.id}`)}
                    sx={{ p: 2 }}
                  >
                    <Chip 
                      label={r.severity || tagLabel} 
                      size="small" 
                      sx={{ 
                        position: "absolute", 
                        top: 12, 
                        right: 12, 
                        height: 22, 
                        fontSize: "0.65rem", 
                        fontWeight: 700, 
                        letterSpacing: "0.05em",
                        bgcolor: tagBg, 
                        color: "#fff",
                        border: "none"
                      }} 
                    />
                    <Stack direction="row" spacing={2} alignItems="center">
                      <Box
                        sx={{
                          width: 48,
                          height: 48,
                          borderRadius: "12px",
                          bgcolor: iconBg,
                          color: iconColor,
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                          flexShrink: 0,
                        }}
                      >
                        <ReportProblem sx={{ fontSize: 24 }} />
                      </Box>
                      <Box sx={{ flex: 1, minWidth: 0, pr: 5 }}>
                        <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 0.25, pr: 1 }} noWrap>
                          {r.name ?? "-"}
                        </Typography>
                        <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mb: 0.5 }}>
                          {r.date_time ?? "-"} · {r.incident_no ?? `#${r.id}`}
                        </Typography>
                        {r.incident_location && (
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                            <LocationOn sx={{ fontSize: 14, color: secondaryColor }} />
                            <Typography variant="caption" sx={{ color: secondaryColor }} noWrap>
                              {r.incident_location}
                            </Typography>
                          </Box>
                        )}
                      </Box>
                    </Stack>
                  </CardActionArea>
                </Card>
              );
            })}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientIncidents;
