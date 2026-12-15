import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Button,
  Card,
  CardContent,
  Chip,
  useTheme,
} from "@mui/material";
import { EmojiEvents } from "@mui/icons-material";
import { useLocation, useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_TRAINING_LIST_PATH } from "@/constants/employeePaths";
import type { TrainingAttemptResult } from "./trainingTypes";

const STATE_LABEL: Record<string, string> = {
  in_progress: "กำลังทำข้อสอบ",
  submitted: "ส่งแล้ว — รอคะแนน",
  pending_manual_grading: "รอตรวจข้อเขียน",
  graded: "ตรวจแล้ว",
};

const TrainingResultDetail = () => {
  const { courseId, attemptId } = useParams<{ courseId: string; attemptId: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const [loading, setLoading] = useState(true);
  const [result, setResult] = useState<TrainingAttemptResult | null>(null);

  const aid = attemptId ? parseInt(attemptId, 10) : NaN;
  const cid = courseId ? parseInt(courseId, 10) : NaN;
  const backTo = (location.state as { backTo?: "course" | "history" } | null)?.backTo;

  useEffect(() => {
    if (!Number.isFinite(aid)) return;
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get(`training/attempts/${aid}/result`);
        const data = res?.data?.data;
        if (!cancelled && data && typeof data === "object" && "id" in data) {
          setResult(data as TrainingAttemptResult);
        }
      } catch (e: unknown) {
        if (!cancelled) {
          const msg =
            (e as { response?: { data?: { message?: string } } })?.response?.data?.message ??
            "ไม่สามารถโหลดผลสอบได้";
          AddAlert(msg, "error");
          setResult(null);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [aid, Get, AddAlert]);

  const formatWhen = (iso?: string | null) => {
    if (!iso) return "—";
    try {
      return new Date(iso).toLocaleString("th-TH", {
        dateStyle: "short",
        timeStyle: "short",
      });
    } catch {
      return iso;
    }
  };

  return (
    <AppLayout
      showHeader
      showBackButton
      showBottomNav
      onBackClick={() => {
        if (!Number.isFinite(cid)) {
          navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/history`);
          return;
        }
        navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}/attempts`, {
          state: backTo ? { backTo } : undefined,
        });
      }}
      containerSx={{
        background: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{ pt: 2, pb: 10, px: 2 }}
    >
      <Box sx={{ maxWidth: 420, mx: "auto", width: "100%", textAlign: "center" }}>
        <Box sx={{ mb: 3, mt: 2 }}>
          <Box sx={{ display: "inline-flex", alignItems: "center", justifyContent: "center", width: 72, height: 72, borderRadius: 4, background: "linear-gradient(135deg, #2563eb 0%, #1e40af 100%)", boxShadow: "0 8px 16px rgba(37, 99, 235, 0.4)", mb: 2 }}>
            <EmojiEvents sx={{ fontSize: 40, color: "#fff" }} />
          </Box>
          <Typography variant="h5" fontWeight={800} gutterBottom>
            ผลการสอบ
          </Typography>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 8 }}>
            <CircularProgress />
          </Box>
        ) : !result ? (
          <Typography color="text.secondary">ไม่พบข้อมูลผลสอบ</Typography>
        ) : (
          <Card sx={{ borderRadius: 4, textAlign: "left", border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 32px rgba(149, 157, 165, 0.15)" }}>
            <CardContent sx={{ p: 4, textAlign: "center" }}>
              <Typography variant="subtitle2" color="text.secondary" gutterBottom>
                ครั้งที่ {result.attempt_no ?? result.id}
              </Typography>
              
              <Box sx={{ display: "flex", flexWrap: "wrap", justifyContent: "center", gap: 1, mb: 3, mt: 1 }}>
                {result.state && (
                  <Chip
                    sx={{ fontWeight: 700, borderRadius: 3 }}
                    label={STATE_LABEL[result.state] ?? result.state}
                    color={result.state === "graded" ? "success" : "warning"}
                  />
                )}
                {result.passed === true && (
                  <Chip
                    sx={{ fontWeight: 800, borderRadius: 3, px: 1, bgcolor: "#4ade80", color: "#166534" }}
                    label="ผ่านเกณฑ์"
                  />
                )}
                {result.passed === false && (
                  <Chip
                    sx={{ fontWeight: 800, borderRadius: 3, px: 1, bgcolor: "#f87171", color: "#991b1b" }}
                    label="ยังไม่ผ่านเกณฑ์"
                  />
                )}
              </Box>

              {typeof result.score_percent === "number" && (
                <Typography variant="h2" fontWeight={900} sx={{ background: "linear-gradient(to right, #059669, #10b981)", WebkitBackgroundClip: "text", WebkitTextFillColor: "transparent", mb: 3 }}>
                  {result.score_percent}%
                </Typography>
              )}
              {result.score_percent == null && result.state !== "in_progress" && (
                <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
                  ยังไม่มีคะแนน (อาจรอตรวจหรือปิดการแสดงผลทันที)
                </Typography>
              )}
              
              <Box sx={{ bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.05)" : "#f8fafc", p: 2.5, borderRadius: 3, textAlign: "left" }}>
                <Typography variant="body2" color="text.secondary" display="block" sx={{ mb: 1 }}>
                  เริ่ม: <Typography component="span" fontWeight={600} color="text.primary">{formatWhen(result.started_at)}</Typography>
                </Typography>
                <Typography variant="body2" color="text.secondary" display="block" sx={{ mb: 1 }}>
                  ส่ง: <Typography component="span" fontWeight={600} color="text.primary">{formatWhen(result.submitted_at)}</Typography>
                </Typography>
                {result.time_spent_seconds != null && result.time_spent_seconds > 0 && (
                  <Typography variant="body2" color="text.secondary" display="block">
                    ใช้เวลา <Typography component="span" fontWeight={600} color="text.primary">{Math.floor(result.time_spent_seconds / 60)} นาที {result.time_spent_seconds % 60} วินาที</Typography>
                  </Typography>
                )}
              </Box>
            </CardContent>
          </Card>
        )}

        <Button
          fullWidth
          variant="text"
          sx={{ mt: 3, py: 1.5, fontWeight: 700, color: "text.primary" }}
          onClick={() =>
            Number.isFinite(cid)
              ? navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}/attempts`, {
                  state: backTo ? { backTo } : undefined,
                })
              : navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/history`)
          }
        >
          กลับรายการครั้งที่สอบ
        </Button>
      </Box>
    </AppLayout>
  );
};

export default TrainingResultDetail;
