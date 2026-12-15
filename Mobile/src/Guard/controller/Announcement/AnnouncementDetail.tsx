import {
  Box,
  Typography,
  Chip,
  Button,
  Card,
  Divider,
  useTheme,
} from "@mui/material";
import {
  Schedule,
  Visibility,
  ChevronRight,
  Campaign,
  Download,
} from "@mui/icons-material";
import { useParams, useNavigate, useLocation } from "react-router-dom";
import { useContext, useEffect, useState } from "react";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";

interface NoteItem {
  id: number;
  title: string;
  type?: "urgent" | "announcement";
  description: string;
  attachment?: string;
  attachment_url?: string | null;
  image_url?: string | null;
  created_at?: string;
  updated_at?: string;
}

const NOTE_TYPE_LABELS: Record<string, string> = {
  urgent: "แจ้งเตือนด่วน",
  announcement: "ข่าวสาร",
};

function getNoteTypeLabel(type?: string): string {
  return type && NOTE_TYPE_LABELS[type] ? NOTE_TYPE_LABELS[type] : NOTE_TYPE_LABELS.announcement;
}

function formatDate(iso?: string) {
  if (!iso) return "-";
  try {
    const d = new Date(iso);
    return d.toLocaleDateString("th-TH", {
      day: "numeric",
      month: "short",
      year: "numeric",
    });
  } catch {
    return iso;
  }
}

function estimateReadTime(text: string): number {
  const wordsPerMinute = 200;
  const words = text.trim().split(/\s+/).filter(Boolean).length;
  return Math.max(1, Math.ceil(words / wordsPerMinute));
}

const AnnouncementDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const noteFromState = location.state as NoteItem | undefined;

  const [note, setNote] = useState<NoteItem | null>(null);
  const [relatedNotes, setRelatedNotes] = useState<NoteItem[]>([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    if (noteFromState) {
      setNote(noteFromState);
      setLoading(false);
      return;
    }
    if (!id) {
      setLoading(false);
      return;
    }
    setLoading(true);
    Get("notes")
      .then((res) => {
        const data = res?.data?.data;
        const notes = data?.notes ?? [];
        const found = notes.find((n: NoteItem) => String(n.id) === id);
        if (found) {
          setNote(found);
          setRelatedNotes(notes.filter((n: NoteItem) => n.id !== found.id).slice(0, 5));
        } else {
          AddAlert("ไม่พบประกาศ", "error");
        }
      })
      .catch(() => AddAlert("โหลดข้อมูลไม่สำเร็จ", "error"))
      .finally(() => setLoading(false));
  }, [id, noteFromState]);

  useEffect(() => {
    if (!note) return;
    Get("notes")
      .then((res) => {
        const data = res?.data?.data;
        const notes = (data?.notes ?? []).filter((n: NoteItem) => n.id !== note.id);
        setRelatedNotes(notes.slice(0, 5));
      })
      .catch(() => {});
  }, [note?.id]);

  const handleBack = () => navigate(-1);

  if (loading || !note) {
    return (
      <AppLayout showBackButton={true} showBottomNav={false} onBackClick={handleBack}>
        <Box sx={{ py: 8, textAlign: "center" }}>
          {loading ? (
            <Typography color="text.secondary">กำลังโหลด...</Typography>
          ) : (
            <Typography color="text.secondary">ไม่พบประกาศ</Typography>
          )}
        </Box>
      </AppLayout>
    );
  }

  const readTime = estimateReadTime(note.description || "");

  return (
    <AppLayout
      showBackButton={true}
      showBottomNav={true}
      onBackClick={handleBack}
      showBackgroundCircles={true}
      containerSx={{
        background:
          theme.palette.mode === "dark"
            ? "linear-gradient(180deg, #0f1419 0%, #1a1f26 50%, #0f1419 100%)"
            : "linear-gradient(160deg, #f0f9ff 0%, #e0f2fe 30%, #f8fafc 70%, #ffffff 100%)",
        minHeight: "100vh",
      }}
      contentSx={{
        width: "100%",
        alignSelf: "stretch",
      }}
    >
      <Box
        sx={{
          width: "100%",
          maxWidth: 480,
          mx: "auto",
          px: 2,
          pb: 6,
          position: "relative",
          zIndex: 1,
          flexShrink: 0,
        }}
      >
        {/* Card - รวมรูป + เนื้อหาทั้งหมด */}
        <Card
          elevation={0}
          sx={{
            borderRadius: 3,
            overflow: "hidden",
            width: "100%",
            flexShrink: 0,
            background:
              theme.palette.mode === "dark"
                ? "rgba(30,41,59,0.7)"
                : "white",
            border: "1px solid",
            borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.06)",
            boxShadow:
              theme.palette.mode === "dark"
                ? "0 4px 24px rgba(0,0,0,0.2)"
                : "0 4px 20px rgba(0,0,0,0.06), 0 1px 3px rgba(0,0,0,0.04)",
          }}
        >
          {/* รูป Thumbnail - ใช้ img + width/height เพื่อให้ layout คำนวณทันที ไม่ต้องรอโหลดรูป */}
          <Box
            sx={{
              position: "relative",
              width: "100%",
              height: 160,
              minHeight: 160,
              flexShrink: 0,
              overflow: "hidden",
              background:
                !note.image_url && (note.type === "urgent"
                  ? "linear-gradient(145deg, #f87171 0%, #dc2626 100%)"
                  : "linear-gradient(145deg, #60a5fa 0%, #3b82f6 100%)"),
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            {note.image_url ? (
              <Box
                component="img"
                src={note.image_url}
                alt=""
                sx={{
                  position: "absolute",
                  top: 0,
                  left: 0,
                  width: "100%",
                  height: "100%",
                  objectFit: "cover",
                }}
                loading="eager"
                width={480}
                height={160}
              />
            ) : null}
            <Chip
              label={getNoteTypeLabel(note.type)}
              size="small"
              sx={{
                position: "absolute",
                top: 12,
                left: 12,
                fontSize: "0.75rem",
                height: 28,
                px: 1.5,
                fontWeight: 600,
                borderRadius: "999px",
                bgcolor: note.type === "urgent" ? "#dc2626" : "#3b82f6",
                color: "white",
              }}
            />
            {!note.image_url && (
              <Campaign sx={{ fontSize: 56, color: "white" }} />
            )}
          </Box>

          {/* เนื้อหา */}
          <Box sx={{ p: 2.5 }}>
            <Typography variant="h6" fontWeight={700} sx={{ color: "text.primary", lineHeight: 1.4, mb: 1.5 }}>
              {note.title}
            </Typography>

            {/* Metadata */}
            <Box sx={{ display: "flex", alignItems: "center", gap: 2, flexWrap: "wrap", mb: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                <Schedule sx={{ fontSize: 16, color: "text.secondary" }} />
                <Typography variant="caption" color="text.secondary">
                  {formatDate(note.created_at)}
                </Typography>
              </Box>
              <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                <Visibility sx={{ fontSize: 16, color: "text.secondary" }} />
                <Typography variant="caption" color="text.secondary">
                  อ่าน
                </Typography>
              </Box>
              <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                <Schedule sx={{ fontSize: 16, color: "text.secondary" }} />
                <Typography variant="caption" color="text.secondary">
                  {readTime} นาที
                </Typography>
              </Box>
            </Box>

            <Divider sx={{ mb: 2 }} />

            {/* Body */}
            <Typography
              variant="body2"
              sx={{
                whiteSpace: "pre-wrap",
                color: "text.primary",
                lineHeight: 1.8,
              }}
            >
              {note.description || "-"}
            </Typography>

            {note.attachment_url && (
              <Button
                size="small"
                href={note.attachment_url}
                target="_blank"
                rel="noopener noreferrer"
                startIcon={<Download />}
                sx={{
                  mt: 2,
                  color: "primary.main",
                  textTransform: "none",
                  fontWeight: 600,
                }}
              >
                ดาวน์โหลดไฟล์แนบ
              </Button>
            )}
          </Box>
        </Card>

        {/* Related News */}
        {relatedNotes.length > 0 && (
          <Box sx={{ mt: 4 }}>
            <Typography variant="subtitle1" fontWeight={700} sx={{ mb: 2, color: "text.primary" }}>
              ข่าวที่เกี่ยวข้อง
            </Typography>
            <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
              {relatedNotes.map((related) => (
                <Box
                  key={related.id}
                  onClick={() =>
                    navigate(`/mobile/guard/announcement/${related.id}`, { state: related })
                  }
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 1.5,
                    p: 2,
                    borderRadius: 3,
                    background:
                      theme.palette.mode === "dark"
                        ? "rgba(51,65,85,0.5)"
                        : "white",
                    backdropFilter: "blur(8px)",
                    cursor: "pointer",
                    border: "1px solid",
                    borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.06)",
                    boxShadow:
                      theme.palette.mode === "dark"
                        ? "0 2px 8px rgba(0,0,0,0.15)"
                        : "0 2px 12px rgba(0,0,0,0.04), 0 1px 3px rgba(0,0,0,0.02)",
                    transition: "all 0.2s ease",
                    "&:hover": {
                      boxShadow:
                        theme.palette.mode === "dark"
                          ? "0 4px 16px rgba(0,0,0,0.25)"
                          : "0 4px 20px rgba(0,0,0,0.08)",
                    },
                  }}
                >
                  <Box
                    sx={{
                      width: 44,
                      height: 44,
                      borderRadius: 2,
                      flexShrink: 0,
                      background:
                        related.type === "urgent"
                          ? "linear-gradient(135deg, #f87171 0%, #dc2626 100%)"
                          : "linear-gradient(135deg, #60a5fa 0%, #3b82f6 100%)",
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "center",
                    }}
                  >
                    <Campaign sx={{ fontSize: 22, color: "white" }} />
                  </Box>
                  <Typography
                    variant="body2"
                    fontWeight={600}
                    sx={{
                      flex: 1,
                      minWidth: 0,
                      overflow: "hidden",
                      textOverflow: "ellipsis",
                      whiteSpace: "nowrap",
                      color: theme.palette.mode === "dark" ? "text.primary" : "#1e293b",
                    }}
                  >
                    {related.title}
                  </Typography>
                  <ChevronRight sx={{ color: "text.disabled", flexShrink: 0 }} />
                </Box>
              ))}
            </Box>
          </Box>
        )}
      </Box>
    </AppLayout>
  );
};

export default AnnouncementDetail;
