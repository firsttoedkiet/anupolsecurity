import {
  Avatar,
  Box,
  Card,
  CircularProgress,
  Stack,
  Typography,
  Chip,
  Button,
  useTheme,
  Divider
} from "@mui/material";
import { 
  Campaign, 
  AccessTime, 
  Attachment,
  Subject
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_NOTES_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface NoteDetailData {
  id: number;
  title?: string | null;
  type_label?: string;
  description?: string | null;
  attachment_url?: string | null;
  image_url?: string | null;
  created_at?: string | null;
}

const ClientNoteDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<NoteDetailData | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(-1);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`client-portal/notes/${id}`);
        const payload = res?.data?.data as NoteDetailData | undefined;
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
      onBackClick={() => navigate(CLIENT_NOTES_PATH)}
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
            รายละเอียดประกาศ
          </Typography>
        </Box>
        
        {loading || !data ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            {/* Main Content Card */}
            <Card
              elevation={0}
              sx={{
                borderRadius: "16px",
                border: "1px solid",
                borderColor: "rgba(168, 85, 247, 0.2)",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                boxShadow: isDark ? "none" : "0 8px 32px rgba(10,35,66,0.06)",
                overflow: "hidden"
              }}
            >
              {/* Header Info */}
              <Box
                sx={{
                  background: isDark 
                    ? `linear-gradient(135deg, rgba(168,85,247,0.2) 0%, rgba(10,35,66,0.8) 100%)`
                    : `linear-gradient(135deg, rgba(168,85,247,0.1) 0%, rgba(255,255,255,1) 100%)`,
                  px: 2.5,
                  py: 3,
                  borderBottom: "1px solid rgba(168,85,247,0.1)",
                  position: "relative"
                }}
              >
                {data.type_label && (
                  <Chip 
                    label={data.type_label} 
                    size="small" 
                    sx={{ 
                      position: "absolute", 
                      top: 16, 
                      right: 16, 
                      height: 24, 
                      fontSize: "0.7rem", 
                      fontWeight: 700, 
                      bgcolor: "rgba(168, 85, 247, 0.15)",
                      color: isDark ? "#d8b4fe" : "#9333ea",
                      border: "1px solid rgba(168, 85, 247, 0.3)"
                    }} 
                  />
                )}
                
                <Box sx={{ display: "flex", gap: 2, alignItems: "flex-start", pr: data.type_label ? 8 : 0 }}>
                  <Avatar
                    sx={{
                      width: 56,
                      height: 56,
                      bgcolor: isDark ? "rgba(255,255,255,0.1)" : "rgba(255,255,255,0.7)",
                      color: "#a855f7",
                      boxShadow: isDark ? "none" : "0 4px 10px rgba(168,85,247,0.1)"
                    }}
                  >
                    <Campaign sx={{ fontSize: 32 }} />
                  </Avatar>
                  <Box>
                    <Typography variant="h6" fontWeight={800} sx={{ color: labelColor, lineHeight: 1.3, mb: 1 }}>
                      {data.title ?? "(ไม่มีหัวข้อ)"}
                    </Typography>
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                      <AccessTime sx={{ fontSize: 14, color: secondaryColor }} />
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500 }}>
                        {data.created_at ?? "ไม่ระบุเวลา"}
                      </Typography>
                    </Box>
                  </Box>
                </Box>
              </Box>

              {/* Cover Image */}
              {data.image_url && (
                <Box sx={{ width: "100%", bgcolor: isDark ? "#000" : "#f8fafc" }}>
                  <Box
                    component="img"
                    src={resolveMediaUrl(data.image_url)}
                    alt="Announcement Image"
                    sx={{ 
                      width: "100%", 
                      maxHeight: "300px",
                      objectFit: "contain",
                      display: "block",
                      borderBottom: "1px solid rgba(168,85,247,0.1)"
                    }}
                  />
                </Box>
              )}

              {/* Description Body */}
              <Box sx={{ p: 3 }}>
                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 1.5, display: "flex", alignItems: "center", gap: 1 }}>
                  <Subject sx={{ color: "#a855f7", fontSize: 20 }} /> เนื้อหาประกาศ
                </Typography>
                
                {data.description ? (
                  <Typography 
                    variant="body2" 
                    sx={{ 
                      color: labelColor, 
                      whiteSpace: "pre-wrap", 
                      lineHeight: 1.6,
                      bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(168,85,247,0.02)", 
                      p: 2, 
                      borderRadius: "12px",
                      border: "1px solid",
                      borderColor: "rgba(168,85,247,0.05)"
                    }}
                  >
                    {data.description}
                  </Typography>
                ) : (
                  <Typography variant="body2" sx={{ color: secondaryColor, fontStyle: "italic" }}>
                    ไม่มีรายละเอียดเพิ่มเติม
                  </Typography>
                )}

                {/* Attachment Section */}
                {data.attachment_url && (
                  <>
                    <Divider sx={{ my: 3, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, display: "block", mb: 1 }}>
                        ไฟล์เอกสารแนบ:
                      </Typography>
                      <Button 
                        variant="outlined" 
                        fullWidth
                        href={resolveMediaUrl(data.attachment_url)} 
                        target="_blank" 
                        rel="noopener noreferrer"
                        startIcon={<Attachment />}
                        sx={{ 
                          borderRadius: "10px", 
                          borderColor: "rgba(168,85,247,0.5)",
                          color: "#9333ea",
                          fontWeight: 700,
                          py: 1,
                          "&:hover": {
                            bgcolor: "rgba(168,85,247,0.05)",
                            borderColor: "#9333ea",
                          }
                        }}
                      >
                        เปิดดูเอกสารแนบ
                      </Button>
                    </Box>
                  </>
                )}
              </Box>
            </Card>
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientNoteDetail;
