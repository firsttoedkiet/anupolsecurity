import {
  Avatar,
  Box,
  Card,
  CircularProgress,
  Stack,
  Typography,
  Chip,
  Divider,
  useTheme
} from "@mui/material";
import { 
  ReportProblem,
  LocationOn,
  Person,
  CameraAlt,
  CalendarMonth,
  HelpOutline,
  Assignment,
  Phone,
  Business
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_INCIDENTS_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface IncidentDetailData {
  id: number;
  name?: string | null;
  incident_no?: string | null;
  date_time?: string | null;
  severity?: string;
  incident_location?: string | null;
  incident_occurred_reason?: string | null;
  incident_occurred_place?: string | null;
  injury_or_damage_note?: string | null;
  guard?: { id: number; name?: string } | null;
  reporter_institution_name?: string | null;
  reporter_phone_number?: string | null;
  photo_urls?: string[];
}

const ClientIncidentDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<IncidentDetailData | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(-1);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`client-portal/incidents/${id}`);
        const payload = res?.data?.data as IncidentDetailData | undefined;
        if (!cancelled) {
          if (res?.data?.status === "success" && payload) {
            setData(payload);
          } else {
            AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
            navigate(-1);
          }
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          navigate(-1);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get, id, navigate]);

  const isHigh = data?.severity === "High";
  const isMedium = data?.severity === "Medium";
  const tagLabel = isHigh ? "URGENT" : isMedium ? "MEDIUM" : "GENERAL";
  const tagBg = isHigh ? "#dc2626" : isMedium ? "#f59e0b" : "#10b981";
  const iconColor = isHigh ? "#dc2626" : isMedium ? "#f59e0b" : "#10b981";
  const gradientStart = isHigh ? "rgba(220,38,38,0.2)" : isMedium ? "rgba(245,158,11,0.2)" : "rgba(16,185,129,0.2)";
  const gradientStartLight = isHigh ? "rgba(220,38,38,0.1)" : isMedium ? "rgba(245,158,11,0.1)" : "rgba(16,185,129,0.1)";

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_INCIDENTS_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        <Box sx={{ py: 3 }}>
          <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
            รายละเอียดเหตุการณ์
          </Typography>
        </Box>
        
        {loading || !data ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            <Card
              elevation={0}
              sx={{
                borderRadius: "16px",
                border: "1px solid",
                borderColor: "rgba(44,165,141,0.2)",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                boxShadow: isDark ? "none" : "0 8px 32px rgba(10,35,66,0.06)",
                overflow: "hidden"
              }}
            >
              <Box
                sx={{
                  background: isDark 
                    ? `linear-gradient(135deg, ${gradientStart} 0%, rgba(10,35,66,0.8) 100%)`
                    : `linear-gradient(135deg, ${gradientStartLight} 0%, rgba(255,255,255,1) 100%)`,
                  px: 2.5,
                  py: 3,
                  borderBottom: `1px solid ${gradientStartLight}`,
                  position: "relative"
                }}
              >
                <Chip 
                  label={data.severity || tagLabel} 
                  size="small" 
                  sx={{ 
                    position: "absolute", 
                    top: 16, 
                    right: 16, 
                    height: 24, 
                    fontSize: "0.7rem", 
                    fontWeight: 700, 
                    letterSpacing: "0.05em",
                    bgcolor: tagBg, 
                    color: "#fff",
                    border: "none"
                  }} 
                />
                
                <Box sx={{ display: "flex", gap: 2, alignItems: "flex-start", pr: 8 }}>
                  <Avatar
                    sx={{
                      width: 56,
                      height: 56,
                      bgcolor: isDark ? "rgba(255,255,255,0.1)" : "rgba(255,255,255,0.5)",
                      color: iconColor,
                    }}
                  >
                    <ReportProblem sx={{ fontSize: 32 }} />
                  </Avatar>
                  <Box>
                    <Typography variant="h6" fontWeight={800} sx={{ color: labelColor, lineHeight: 1.3, mb: 0.5 }}>
                      {data.name ?? "-"}
                    </Typography>
                    <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700, fontFamily: "monospace", letterSpacing: 0.5 }}>
                      {data.incident_no ?? `#${data.id}`}
                    </Typography>
                  </Box>
                </Box>
              </Box>

              <Box sx={{ p: 2 }}>
                <Stack spacing={2.5}>
                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <CalendarMonth sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        วันและเวลาที่เกิดเหตุ
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.date_time ?? "-"}
                      </Typography>
                    </Box>
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <LocationOn sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        สถานที่ และจุดเกิดเหตุ
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.incident_location ?? "-"}
                      </Typography>
                      {data.incident_occurred_place && (
                        <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5 }}>
                          จุดเกิดเหตุ: {data.incident_occurred_place}
                        </Typography>
                      )}
                    </Box>
                  </Box>

                  {(data.incident_occurred_reason || data.injury_or_damage_note) && (
                    <>
                      <Divider sx={{ my: 0.5, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />
                      {data.incident_occurred_reason && (
                        <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                          <HelpOutline sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                          <Box sx={{ flex: 1 }}>
                            <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                              สาเหตุที่เกิด
                            </Typography>
                            <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, whiteSpace: "pre-wrap", bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.02)", p: 1.5, borderRadius: 2 }}>
                              {data.incident_occurred_reason}
                            </Typography>
                          </Box>
                        </Box>
                      )}
                      {data.injury_or_damage_note && (
                        <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                          <Assignment sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                          <Box sx={{ flex: 1 }}>
                            <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                              การบาดเจ็บ / ความเสียหาย
                            </Typography>
                            <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, whiteSpace: "pre-wrap", bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.02)", p: 1.5, borderRadius: 2 }}>
                              {data.injury_or_damage_note}
                            </Typography>
                          </Box>
                        </Box>
                      )}
                    </>
                  )}

                  <Divider sx={{ my: 0.5, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />

                  {data.guard?.name && (
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                      <Person sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          รปภ. ผู้เกี่ยวข้อง
                        </Typography>
                        <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                          {data.guard.name}
                        </Typography>
                      </Box>
                    </Box>
                  )}

                  {(data.reporter_institution_name || data.reporter_phone_number) && (
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                      <Business sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          ข้อมูลผู้แจ้ง
                        </Typography>
                        {data.reporter_institution_name && (
                          <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                            {data.reporter_institution_name}
                          </Typography>
                        )}
                        {data.reporter_phone_number && (
                          <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5, display: "flex", alignItems: "center", gap: 0.5 }}>
                            <Phone sx={{ fontSize: 14 }} /> {data.reporter_phone_number}
                          </Typography>
                        )}
                      </Box>
                    </Box>
                  )}
                </Stack>
              </Box>
            </Card>

            {/* Photos Section */}
            {(data.photo_urls ?? []).length > 0 && (
              <Box sx={{ pt: 1 }}>
                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 1.5, display: "flex", alignItems: "center", gap: 1 }}>
                  <CameraAlt sx={{ color: accentTeal, fontSize: 20 }} /> รูปภาพประกอบ
                </Typography>
                <Stack spacing={2}>
                  {(data.photo_urls ?? []).map((url, i) => (
                    <Box
                      key={i}
                      component="img"
                      src={resolveMediaUrl(url)}
                      alt="รูปภาพ"
                      sx={{ 
                        width: "100%", 
                        borderRadius: "16px", 
                        border: "1px solid", 
                        borderColor: "rgba(44,165,141,0.2)",
                        boxShadow: "0 4px 12px rgba(0,0,0,0.05)",
                        display: "block",
                        objectFit: "cover"
                      }}
                    />
                  ))}
                </Stack>
              </Box>
            )}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};
export default ClientIncidentDetail;
