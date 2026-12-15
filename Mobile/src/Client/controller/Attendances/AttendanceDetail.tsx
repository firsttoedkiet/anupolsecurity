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
  AccessTime, 
  CalendarMonth, 
  LocationOn, 
  Person, 
  Notes as NotesIcon, 
  Gavel, 
  CameraAlt 
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_ATTENDANCES_PATH, CLIENT_HOME_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface AttendanceDetailData {
  id: number;
  date?: string | null;
  start_time?: string | null;
  end_time?: string | null;
  notes?: string | null;
  late_fine?: string | number | null;
  guard?: { id: number; name?: string } | null;
  location?: { id: number; site_name?: string | null; location?: string | null } | null;
  check_in_photo_url?: string | null;
  check_out_photo_url?: string | null;
  check_in_latitude?: string | null;
  check_in_longitude?: string | null;
}

const ClientAttendanceDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<AttendanceDetailData | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(-1);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`client-portal/attendances/${id}`);
        const payload = res?.data?.data as AttendanceDetailData | undefined;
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

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_ATTENDANCES_PATH)}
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
            รายละเอียดการเข้างาน
          </Typography>
        </Box>
        {loading || !data ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            {/* Main Info Card */}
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
                    ? "linear-gradient(135deg, rgba(14,165,233,0.2) 0%, rgba(10,35,66,0.8) 100%)"
                    : "linear-gradient(135deg, rgba(14,165,233,0.15) 0%, rgba(255,255,255,1) 100%)",
                  px: 2.5,
                  py: 3,
                  borderBottom: "1px solid rgba(14,165,233,0.1)",
                  display: "flex",
                  alignItems: "center",
                  gap: 2
                }}
              >
                <Avatar
                  sx={{
                    width: 56,
                    height: 56,
                    bgcolor: "rgba(14, 165, 233, 0.15)",
                    color: "#0ea5e9",
                  }}
                >
                  <AccessTime sx={{ fontSize: 32 }} />
                </Avatar>
                <Box>
                  <Typography variant="h4" fontWeight={800} sx={{ color: labelColor, fontFamily: "monospace", letterSpacing: -0.5 }}>
                    {data.start_time ?? "--:--"} <Typography component="span" variant="h6" sx={{ color: secondaryColor, mx: 0.5 }}>-</Typography> {data.end_time ?? "--:--"}
                  </Typography>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.5 }}>
                    <CalendarMonth sx={{ fontSize: 16, color: accentTeal }} />
                    <Typography variant="subtitle2" sx={{ color: secondaryColor, fontWeight: 600 }}>
                      {data.date ?? "-"}
                    </Typography>
                  </Box>
                </Box>
              </Box>

              <Box sx={{ p: 2 }}>
                <Stack spacing={2}>
                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <Person sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        พนักงาน รปภ.
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.guard?.name || "-"}
                      </Typography>
                    </Box>
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <LocationOn sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        ไซต์งาน / พื้นที่
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.location?.site_name ?? data.location?.location ?? "-"}
                      </Typography>
                    </Box>
                  </Box>

                  {data.late_fine != null && data.late_fine !== "" && data.late_fine !== "0" && data.late_fine !== 0 && (
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                      <Gavel sx={{ fontSize: 20, color: "error.main", mt: 0.25 }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: "error.main", fontWeight: 600 }}>
                          ค่าปรับ
                        </Typography>
                        <Typography variant="body2" fontWeight={700} sx={{ color: "error.dark", mt: 0.25 }}>
                          {String(data.late_fine)} บาท
                        </Typography>
                      </Box>
                    </Box>
                  )}

                  {data.notes && (
                    <>
                      <Divider sx={{ my: 1, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />
                      <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                        <NotesIcon sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                        <Box sx={{ flex: 1 }}>
                          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                            หมายเหตุ
                          </Typography>
                          <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, whiteSpace: "pre-wrap", bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.02)", p: 1.5, borderRadius: 2 }}>
                            {data.notes}
                          </Typography>
                        </Box>
                      </Box>
                    </>
                  )}
                </Stack>
              </Box>
            </Card>

            {/* Photos Section */}
            {(data.check_in_photo_url || data.check_out_photo_url) && (
              <Box sx={{ pt: 1 }}>
                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 1.5, display: "flex", alignItems: "center", gap: 1 }}>
                  <CameraAlt sx={{ color: accentTeal, fontSize: 20 }} /> รูปภาพยืนยัน
                </Typography>
                <Stack spacing={2}>
                  {data.check_in_photo_url && (
                    <Box>
                      <Chip label="CHECK-IN" size="small" sx={{ mb: 1, bgcolor: "rgba(14, 165, 233, 0.15)", color: "#0ea5e9", fontWeight: 700, borderRadius: 1 }} />
                      <Box
                        component="img"
                        src={resolveMediaUrl(data.check_in_photo_url)}
                        alt="รูปเข้า"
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
                    </Box>
                  )}
                  {data.check_out_photo_url && (
                    <Box>
                      <Chip label="CHECK-OUT" size="small" sx={{ mb: 1, bgcolor: "rgba(44, 165, 141, 0.15)", color: "#2ca58d", fontWeight: 700, borderRadius: 1 }} />
                      <Box
                        component="img"
                        src={resolveMediaUrl(data.check_out_photo_url)}
                        alt="รูปออก"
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
                    </Box>
                  )}
                </Stack>
              </Box>
            )}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientAttendanceDetail;
