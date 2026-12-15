import { Box, Card, CardActionArea, CircularProgress, Stack, Typography, useTheme, Chip, Avatar } from "@mui/material";
import { Campaign, NotificationsActive, AccessTime } from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_NOTES_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

interface NoteRow {
  id: number;
  title?: string | null;
  type_label?: string;
  description?: string | null;
  created_at?: string | null;
}

const ClientNotes = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<NoteRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get("client-portal/notes?per_page=50");
        const notes = res?.data?.data?.notes as NoteRow[] | undefined;
        if (!cancelled && res?.data?.status === "success" && Array.isArray(notes)) {
          setRows(notes);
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
              bgcolor: "rgba(168, 85, 247, 0.15)", // Purple theme
              color: "#a855f7",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(168, 85, 247, 0.15)",
            }}
          >
            <NotificationsActive sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              ประกาศ
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              ข้อมูลข่าวสารและประกาศจากองค์กร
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
              border: "2px dashed rgba(168, 85, 247,0.2)",
              bgcolor: isDark ? "rgba(168, 85, 247,0.05)" : "rgba(168, 85, 247,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีประกาศในขณะนี้</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {rows.map((r, index) => {
              const isHighlight = index === 0; // Highlight the newest/first one slightly
              
              return (
                <Card 
                  key={r.id} 
                  elevation={0} 
                  sx={{
                    position: "relative",
                    borderRadius: "16px",
                    border: "1px solid",
                    borderColor: isHighlight ? "rgba(168, 85, 247,0.3)" : "rgba(44,165,141,0.2)",
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                    transition: "all 0.2s ease",
                    "&:hover": {
                      borderColor: "rgba(168, 85, 247,0.5)",
                      boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
                    }
                  }}
                >
                  <CardActionArea
                    onClick={() => navigate(`${CLIENT_NOTES_PATH}/${r.id}`)}
                    sx={{ p: 2 }}
                  >
                    <Stack direction="row" spacing={2} alignItems="center" justifyContent="space-between">
                      <Stack direction="row" spacing={2} alignItems="flex-start" sx={{ flex: 1, minWidth: 0 }}>
                        <Avatar
                          sx={{
                            width: 48,
                            height: 48,
                            bgcolor: isHighlight ? "#a855f7" : "rgba(168, 85, 247, 0.1)",
                            color: isHighlight ? "#fff" : "#a855f7",
                            borderRadius: "12px",
                            flexShrink: 0
                          }}
                        >
                          <Campaign sx={{ fontSize: 24 }} />
                        </Avatar>
                        
                        <Box sx={{ minWidth: 0 }}>
                          {(r.type_label || isHighlight) && (
                            <Box sx={{ mb: 0.5, display: "flex", gap: 0.5 }}>
                              {isHighlight && (
                                <Chip label="ใหม่" size="small" sx={{ height: 18, fontSize: "0.6rem", fontWeight: 700, bgcolor: "#ef4444", color: "#fff" }} />
                              )}
                              {r.type_label && (
                                <Chip label={r.type_label} size="small" sx={{ height: 18, fontSize: "0.6rem", fontWeight: 700, bgcolor: "rgba(168, 85, 247, 0.15)", color: isDark ? "#d8b4fe" : "#9333ea" }} />
                              )}
                            </Box>
                          )}
                          
                          <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 0.25, lineHeight: 1.3 }} noWrap>
                            {r.title ?? "(ไม่มีหัวข้อ)"}
                          </Typography>
                          
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.5 }}>
                            <AccessTime sx={{ fontSize: 12, color: secondaryColor }} />
                            <Typography variant="caption" sx={{ color: secondaryColor }} display="block" noWrap>
                              {r.created_at ? r.created_at : "ไม่ระบุเวลา"}
                            </Typography>
                          </Box>
                        </Box>
                      </Stack>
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

export default ClientNotes;
