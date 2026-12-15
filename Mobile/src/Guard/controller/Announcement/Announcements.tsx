import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Chip,
  Pagination,
  Divider,
  useTheme,
} from "@mui/material";
import { Campaign, NotificationsActive, ChevronRight } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  GUARD_ANNOUNCEMENT_DETAIL_PATH,
  GUARD_HOME_PATH,
} from "@/constants/guardPaths";

type NoteItem = {
  id: number;
  title: string;
  type?: string;
  description?: string;
  created_at?: string;
};

const TYPE_LABELS: Record<string, string> = {
  urgent: "แจ้งเตือนด่วน",
  announcement: "ประกาศ",
};

const GuardAnnouncements = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [notes, setNotes] = useState<NoteItem[]>([]);
  const [pagination, setPagination] = useState({ current_page: 1, total_pages: 1, total: 0 });

  const labelColor = isDark ? "#fff" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";
  const cardBg = isDark ? "rgba(255,255,255,0.06)" : "#fff";

  const fetchNotes = async (page = 1) => {
    setLoading(true);
    try {
      const res = await Get(`notes?page=${page}&per_page=15`);
      if (res?.data?.status === "success") {
        setNotes(res.data.data?.notes || []);
        setPagination(res.data.pagination || { current_page: 1, total_pages: 1, total: 0 });
      } else {
        setNotes([]);
        AddAlert(res?.data?.message || "ไม่สามารถโหลดประกาศได้", "error");
      }
    } catch {
      setNotes([]);
      AddAlert("เกิดข้อผิดพลาดในการโหลดประกาศ", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchNotes(1);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const formatDate = (iso?: string) => {
    if (!iso) return "-";
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return "-";
    return d.toLocaleDateString("th-TH", { day: "2-digit", month: "short", year: "numeric" });
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showLogoutButton
      showBackButton={false}
      showBottomNav
      homePath={GUARD_HOME_PATH}
      containerSx={{ backgroundColor: isDark ? "#0b1220" : "#f4f6f8", minHeight: "100vh" }}
      contentSx={{ pt: 2, pb: 12, alignItems: "stretch", justifyContent: "flex-start" }}
    >
      <Box sx={{ px: 2, maxWidth: 480, mx: "auto", width: "100%" }}>
        <Typography sx={{ fontWeight: 800, fontSize: 20, color: labelColor, mb: 0.5 }}>
          ข้อความ / ประกาศ
        </Typography>
        <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 2 }}>
          ประกาศและแจ้งเตือนจากบริษัท
        </Typography>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} />
          </Box>
        ) : notes.length === 0 ? (
          <Box sx={{ textAlign: "center", py: 6 }}>
            <Typography sx={{ color: secondaryColor }}>ยังไม่มีประกาศ</Typography>
          </Box>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.25 }}>
            {notes.map((note) => {
              const isUrgent = note.type === "urgent";
              return (
                <Box
                  key={note.id}
                  onClick={() =>
                    navigate(GUARD_ANNOUNCEMENT_DETAIL_PATH(note.id), { state: note })
                  }
                  sx={{
                    bgcolor: cardBg,
                    borderRadius: 2,
                    p: 1.75,
                    boxShadow: isDark ? "none" : "0 2px 10px rgba(10,35,66,0.06)",
                    cursor: "pointer",
                    display: "flex",
                    alignItems: "center",
                    gap: 1.25,
                  }}
                >
                  <Box
                    sx={{
                      width: 40,
                      height: 40,
                      borderRadius: 2,
                      display: "grid",
                      placeItems: "center",
                      bgcolor: isUrgent ? "rgba(198,40,40,0.12)" : "rgba(44,165,141,0.15)",
                      color: isUrgent ? "#c62828" : "#2ca58d",
                      flexShrink: 0,
                    }}
                  >
                    {isUrgent ? <NotificationsActive fontSize="small" /> : <Campaign fontSize="small" />}
                  </Box>
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.35 }}>
                      <Chip
                        size="small"
                        label={TYPE_LABELS[note.type || "announcement"] || "ประกาศ"}
                        sx={{
                          height: 20,
                          fontSize: 10,
                          bgcolor: isUrgent ? "rgba(198,40,40,0.12)" : "rgba(44,165,141,0.15)",
                          color: isUrgent ? "#c62828" : "#2ca58d",
                        }}
                      />
                      <Typography sx={{ fontSize: 11, color: secondaryColor }}>
                        {formatDate(note.created_at)}
                      </Typography>
                    </Box>
                    <Typography
                      sx={{
                        fontWeight: 700,
                        fontSize: 14,
                        color: labelColor,
                        overflow: "hidden",
                        textOverflow: "ellipsis",
                        whiteSpace: "nowrap",
                      }}
                    >
                      {note.title || "-"}
                    </Typography>
                  </Box>
                  <ChevronRight sx={{ color: secondaryColor }} />
                </Box>
              );
            })}
          </Box>
        )}

        {pagination.total_pages > 1 && (
          <>
            <Divider sx={{ my: 2 }} />
            <Box sx={{ display: "flex", justifyContent: "center" }}>
              <Pagination
                count={pagination.total_pages}
                page={pagination.current_page}
                onChange={(_, page) => fetchNotes(page)}
                color="primary"
                size="small"
              />
            </Box>
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default GuardAnnouncements;
