import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Button,
  Card,
  CardContent,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Chip,
  useTheme,
  IconButton,
} from "@mui/material";
import {
  MenuBook,
  Quiz,
  CheckCircle,
  OpenInNew,
  Download,
  Close as CloseIcon,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";
import { buildVideoEmbed, type VideoEmbed } from "@/utils/trainingMediaViewer";
import { EMPLOYEE_TRAINING_LIST_PATH } from "@/constants/employeePaths";
import type {
  TrainingContentRow,
  TrainingCourseDetail,
  TrainingExamQuestion,
} from "./trainingTypes";

const TrainingCourse = () => {
  const { courseId } = useParams<{ courseId: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [course, setCourse] = useState<TrainingCourseDetail | null>(null);
  const [contents, setContents] = useState<TrainingContentRow[]>([]);
  const [progress, setProgress] = useState<Record<string, string>>({});
  const [starting, setStarting] = useState(false);
  const [attemptsUsed, setAttemptsUsed] = useState(0);
  const [inProgressAttemptId, setInProgressAttemptId] = useState<number | null>(null);
  const [textDialog, setTextDialog] = useState<{ title: string; body: string } | null>(null);
  const [mediaViewer, setMediaViewer] = useState<
    | { kind: "image"; title: string; url: string }
    | { kind: "video"; title: string; embed: VideoEmbed }
    | null
  >(null);

  const cid = courseId ? parseInt(courseId, 10) : NaN;

  const parseContentProgress = (raw: unknown): Record<string, string> => {
    if (raw == null || typeof raw !== "object" || Array.isArray(raw)) {
      return {};
    }
    const out: Record<string, string> = {};
    for (const key of Object.keys(raw as Record<string, unknown>)) {
      const v = (raw as Record<string, unknown>)[key];
      if (v != null && v !== "") {
        out[String(key)] = String(v);
      }
    }
    return out;
  };

  const load = async () => {
    if (!Number.isFinite(cid)) return;
    setLoading(true);
    try {
      const [detailRes, contentsRes] = await Promise.all([
        Get(`training/courses/${cid}`),
        Get(`training/courses/${cid}/contents`),
      ]);
      const payload = detailRes?.data?.data;
      if (payload?.course) {
        setCourse(payload.course);
      }
      const list = contentsRes?.data?.data;
      setContents(Array.isArray(list) ? list : []);
      const enrollmentFromContents = (contentsRes?.data as {
        enrollment?: {
          content_progress?: unknown;
          attempts_used?: number;
          in_progress_attempt_id?: number | null;
        };
      })?.enrollment;
      const enDetail = payload?.enrollment as
        | {
            content_progress?: unknown;
            attempts_used?: number;
            in_progress_attempt_id?: number | null;
          }
        | undefined;
      const fromDetail = enDetail ? parseContentProgress(enDetail.content_progress) : {};
      const fromContentsList = enrollmentFromContents
        ? parseContentProgress(enrollmentFromContents.content_progress)
        : {};
      setProgress({ ...fromContentsList, ...fromDetail });
      if (typeof enDetail?.attempts_used === "number") {
        setAttemptsUsed(enDetail.attempts_used);
      } else if (typeof enrollmentFromContents?.attempts_used === "number") {
        setAttemptsUsed(enrollmentFromContents.attempts_used);
      } else {
        setAttemptsUsed(0);
      }
      const ip =
        typeof enDetail?.in_progress_attempt_id === "number"
          ? enDetail.in_progress_attempt_id
          : typeof enrollmentFromContents?.in_progress_attempt_id === "number"
            ? enrollmentFromContents.in_progress_attempt_id
            : null;
      setInProgressAttemptId(ip);
    } catch {
      AddAlert("ไม่สามารถโหลดคอร์สได้", "error");
      setCourse(null);
      setContents([]);
      setAttemptsUsed(0);
      setInProgressAttemptId(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
  }, [cid]);

  const isContentDone = (id: number) =>
    Boolean(progress[String(id)] ?? progress[String(Number(id))]);

  const allContentDone =
    contents.length === 0 || contents.every((c) => isContentDone(c.id));

  const needContentFirst = course?.require_content_complete_before_exam && !allContentDone;

  const maxAttempts = Math.max(1, course?.max_attempts ?? 1);
  const maxAttemptsReached =
    attemptsUsed >= maxAttempts && (inProgressAttemptId == null || inProgressAttemptId === 0);

  const downloadPdfDocument = (url: string, title: string) => {
    const base = (title || "document").replace(/[\\/:*?"<>|]+/g, "_").trim() || "document";
    const filename = base.toLowerCase().endsWith(".pdf") ? base : `${base}.pdf`;
    const a = document.createElement("a");
    a.href = url;
    a.setAttribute("download", filename);
    a.target = "_blank";
    a.rel = "noopener noreferrer";
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
  };

  const handleComplete = async (contentId: number) => {
    try {
      const res = await Post(`training/courses/${cid}/contents/complete`, {
        content_id: contentId,
      });
      const fromApi = parseContentProgress(res?.data?.data?.enrollment?.content_progress);
      if (Object.keys(fromApi).length > 0) {
        setProgress(fromApi);
      } else {
        setProgress((prev) => ({
          ...prev,
          [String(contentId)]: new Date().toISOString(),
        }));
      }
      AddAlert("บันทึกการเรียนเนื้อหาแล้ว", "success");
      await load();
    } catch (e: unknown) {
      AddAlert(
        (e as { response?: { data?: { message?: string } } })?.response?.data?.message ??
          "ไม่สามารถบันทึกได้",
        "error"
      );
    }
  };

  const openContent = (c: TrainingContentRow) => {
    if (c.type === "video" && c.external_url) {
      setMediaViewer({
        kind: "video",
        title: c.title || "วิดีโอ",
        embed: buildVideoEmbed(c.external_url),
      });
      return;
    }
    if (c.type === "pdf" && c.media_url) {
      const url = resolveMediaUrl(c.media_url);
      if (!url) {
        AddAlert("ไม่พบลิงก์เนื้อหา", "warning");
        return;
      }
      downloadPdfDocument(url, c.title || "เอกสาร");
      return;
    }
    if (c.type === "image" && c.media_url) {
      const url = resolveMediaUrl(c.media_url);
      if (!url) {
        AddAlert("ไม่พบลิงก์เนื้อหา", "warning");
        return;
      }
      setMediaViewer({ kind: "image", title: c.title || "รูปภาพ", url });
      return;
    }
    if (c.type === "text") {
      setTextDialog({
        title: c.title || "เนื้อหา",
        body: c.body || "",
      });
      return;
    }
    AddAlert("ไม่พบลิงก์เนื้อหา", "warning");
  };

  const handleStartExam = async () => {
    if (!Number.isFinite(cid)) return;
    setStarting(true);
    try {
      const res = await Post(`training/courses/${cid}/attempts`, {});
      const data = res?.data?.data;
      const attemptId = data?.attempt_id;
      const questions = data?.questions as TrainingExamQuestion[] | undefined;
      const timeLimit = data?.time_limit_minutes ?? course?.time_limit_minutes ?? null;
      if (!attemptId || !Array.isArray(questions)) {
        AddAlert(res?.data?.message || "ไม่สามารถเริ่มสอบได้", "error");
        return;
      }
      navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}/exam/${attemptId}`, {
        state: {
          questions,
          timeLimitMinutes: timeLimit,
          courseName: course?.name ?? "",
        },
      });
    } catch (e: unknown) {
      const msg =
        (e as { response?: { data?: { message?: string } } })?.response?.data?.message ??
        "ไม่สามารถเริ่มสอบได้";
      AddAlert(msg, "error");
    } finally {
      setStarting(false);
    }
  };

  return (
    <AppLayout
      showHeader
      showBackButton
      showBottomNav
      onBackClick={() => navigate(EMPLOYEE_TRAINING_LIST_PATH)}
      containerSx={{
        background: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{ pt: 2, pb: 10, px: 2 }}
    >
      <Box sx={{ maxWidth: 420, mx: "auto", width: "100%" }}>
        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 8 }}>
            <CircularProgress />
          </Box>
        ) : !course ? (
          <Typography color="text.secondary">ไม่พบคอร์ส</Typography>
        ) : (
          <>
            <Typography variant="h5" fontWeight={900} gutterBottom sx={{ background: "linear-gradient(to right, #4c1d95, #7c3aed)", WebkitBackgroundClip: "text", WebkitTextFillColor: "transparent" }}>
              {course.name}
            </Typography>
            {course.description && (
              <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                {course.description}
              </Typography>
            )}
            <Box sx={{ display: "flex", flexWrap: "wrap", gap: 0.5, mb: 2 }}>
              {course.category_label && (
                <Chip size="small" label={course.category_label} variant="outlined" />
              )}
              {typeof course.passing_score === "number" && (
                <Chip size="small" label={`เกณฑ์ผ่าน ${course.passing_score}%`} />
              )}
              {course.time_limit_minutes != null && course.time_limit_minutes > 0 && (
                <Chip size="small" label={`จำกัดเวลา ${course.time_limit_minutes} นาที`} />
              )}
              <Chip
                size="small"
                variant="outlined"
                label={`สอบได้สูงสุด ${maxAttempts} ครั้ง · ใช้ไป ${attemptsUsed}`}
              />
            </Box>

            <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1, mt: 2 }}>
              <MenuBook sx={{ color: "#2ca58d" }} />
              <Typography variant="subtitle1" fontWeight={700}>
                เนื้อหา
              </Typography>
            </Box>
            {contents.length === 0 ? (
              <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                ไม่มีเนื้อหาในคอร์สนี้
              </Typography>
            ) : (
              <Box sx={{ display: "flex", flexDirection: "column", gap: 1, mb: 3 }}>
                {contents.map((c) => {
                  const done = isContentDone(c.id);
                  return (
                    <Card key={c.id} sx={{ borderRadius: 4, mb: 1.5, border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.1)" }}>
                      <CardContent sx={{ py: 2, "&:last-child": { pb: 2 } }}>
                        <Typography variant="subtitle1" fontWeight={800}>
                          {c.title || `เนื้อหา #${c.id}`}
                        </Typography>
                        <Typography variant="caption" color="text.secondary" display="block" sx={{ mb: 1 }}>
                          {c.type}
                          {c.estimated_minutes != null ? ` · ~${c.estimated_minutes} นาที` : ""}
                        </Typography>
                        <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mt: 1 }}>
                          <Button
                            size="small"
                            variant="outlined"
                            startIcon={c.type === "pdf" ? <Download /> : <OpenInNew />}
                            onClick={() => openContent(c)}
                            sx={{ borderRadius: 2, fontWeight: 700 }}
                          >
                            {c.type === "pdf" ? "เอกสาร" : "เปิดดู"}
                          </Button>
                          {!done && (
                            <Button
                              size="small"
                              variant="contained"
                              color="success"
                              startIcon={<CheckCircle />}
                              onClick={() => handleComplete(c.id)}
                              sx={{ borderRadius: 2, fontWeight: 700, boxShadow: "none" }}
                            >
                              ทำแล้ว
                            </Button>
                          )}
                          {done && (
                            <Chip size="small" color="success" label="เรียนแล้ว" icon={<CheckCircle />} sx={{ borderRadius: 1.5, fontWeight: 700 }} />
                          )}
                        </Box>
                      </CardContent>
                    </Card>
                  );
                })}
              </Box>
            )}

            <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1 }}>
              <Quiz sx={{ color: "#7c3aed" }} />
              <Typography variant="subtitle1" fontWeight={700}>
                ข้อสอบ
              </Typography>
            </Box>
            {needContentFirst && (
              <Typography variant="body2" color="warning.main" sx={{ mb: 1 }}>
                ต้องทำเนื้อหาให้ครบก่อนเริ่มสอบ
              </Typography>
            )}
            {maxAttemptsReached && (
              <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                ใช้สิทธิ์สอบครบจำนวนสูงสุดแล้ว ({attemptsUsed}/{maxAttempts} ครั้ง)
              </Typography>
            )}
            {inProgressAttemptId != null && inProgressAttemptId > 0 && !maxAttemptsReached && (
              <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                มีข้อสอบที่ยังทำไม่จบ — กดปุ่มด้านล่างเพื่อทำต่อ
              </Typography>
            )}
            <Button
              fullWidth
              variant="contained"
              size="large"
              disabled={starting || needContentFirst || maxAttemptsReached}
              onClick={handleStartExam}
              sx={{
                py: 2,
                borderRadius: 4,
                fontWeight: 800,
                background: starting || needContentFirst || maxAttemptsReached ? undefined : "linear-gradient(135deg, #7c3aed 0%, #4c1d95 100%)",
                boxShadow: starting || needContentFirst || maxAttemptsReached ? "none" : "0 8px 24px rgba(124, 58, 237, 0.4)",
              }}
            >
              {starting ? (
                <CircularProgress size={24} color="inherit" />
              ) : inProgressAttemptId != null && inProgressAttemptId > 0 ? (
                "ทำข้อสอบต่อ"
              ) : (
                "เริ่มทำข้อสอบ"
              )}
            </Button>
            <Button
              fullWidth
              variant="text"
              size="small"
              onClick={() =>
                navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}/attempts`, { state: { backTo: "course" as const } })
              }
              sx={{ mt: 2, fontWeight: 700, borderRadius: 2 }}
            >
              ดูประวัติการสอบคอร์สนี้
            </Button>
          </>
        )}
      </Box>

      <Dialog open={Boolean(textDialog)} onClose={() => setTextDialog(null)} fullWidth maxWidth="sm">
        {textDialog && (
          <>
            <DialogTitle>{textDialog.title}</DialogTitle>
            <DialogContent dividers>
              <Typography
                variant="body2"
                sx={{ whiteSpace: "pre-wrap" }}
                component="div"
              >
                {textDialog.body}
              </Typography>
            </DialogContent>
            <DialogActions>
              <Button onClick={() => setTextDialog(null)}>ปิด</Button>
            </DialogActions>
          </>
        )}
      </Dialog>

      <Dialog
        open={Boolean(mediaViewer)}
        onClose={() => setMediaViewer(null)}
        fullWidth
        maxWidth="md"
        PaperProps={{
          sx: {
            bgcolor: "background.default",
            maxHeight: "90vh",
            display: "flex",
            flexDirection: "column",
          },
        }}
      >
        {mediaViewer && (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "center",
                justifyContent: "space-between",
                gap: 1,
                py: 1.5,
                pr: 1,
              }}
            >
              <Typography variant="subtitle1" fontWeight={700} noWrap sx={{ flex: 1 }}>
                {mediaViewer.title}
              </Typography>
              <IconButton edge="end" onClick={() => setMediaViewer(null)} aria-label="ปิด">
                <CloseIcon />
              </IconButton>
            </DialogTitle>
            <DialogContent
              sx={{
                p: 1,
                flex: 1,
                display: "flex",
                flexDirection: "column",
                overflow: "hidden",
              }}
            >
              {mediaViewer.kind === "image" && (
                <Box
                  component="img"
                  src={mediaViewer.url}
                  alt={mediaViewer.title}
                  sx={{
                    width: "100%",
                    height: "auto",
                    maxHeight: "min(70vh, 560px)",
                    objectFit: "contain",
                    display: "block",
                    mx: "auto",
                  }}
                />
              )}
              {mediaViewer.kind === "video" && mediaViewer.embed.variant === "iframe" && (
                <Box
                  sx={{
                    position: "relative",
                    width: "100%",
                    height: "min(70vh, 560px)",
                    minHeight: 200,
                    mx: "auto",
                  }}
                >
                  <Box
                    component="iframe"
                    src={mediaViewer.embed.src}
                    title={mediaViewer.title}
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    allowFullScreen
                    sx={{
                      position: "absolute",
                      inset: 0,
                      width: "100%",
                      height: "100%",
                      border: 0,
                      borderRadius: 1,
                    }}
                  />
                </Box>
              )}
              {mediaViewer.kind === "video" && mediaViewer.embed.variant === "video" && (
                <Box
                  component="video"
                  controls
                  playsInline
                  src={mediaViewer.embed.src}
                  sx={{
                    width: "100%",
                    height: "auto",
                    maxHeight: "min(70vh, 560px)",
                    objectFit: "contain",
                    display: "block",
                    mx: "auto",
                    borderRadius: 1,
                  }}
                />
              )}
            </DialogContent>
            <DialogActions sx={{ justifyContent: "space-between", px: 2, py: 1.5 }}>
              <Button
                size="small"
                startIcon={<OpenInNew />}
                onClick={() => {
                  if (mediaViewer.kind === "image") {
                    window.open(mediaViewer.url, "_blank", "noopener,noreferrer");
                  } else {
                    window.open(mediaViewer.embed.src, "_blank", "noopener,noreferrer");
                  }
                }}
              >
                เปิดในแท็บใหม่
              </Button>
              <Button variant="contained" onClick={() => setMediaViewer(null)}>
                ปิด
              </Button>
            </DialogActions>
          </>
        )}
      </Dialog>
    </AppLayout>
  );
};

export default TrainingCourse;
