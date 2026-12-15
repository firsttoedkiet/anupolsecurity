import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Card,
  CardActionArea,
  CardContent,
  Chip,
  Button,
  useTheme,
} from "@mui/material";
import { ChevronRight, Quiz } from "@mui/icons-material";
import { useLocation, useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_TRAINING_LIST_PATH } from "@/constants/employeePaths";
import type { TrainingAttemptSummary } from "./trainingTypes";

const STATE_LABEL: Record<string, string> = {
  in_progress: "กำลังทำ",
  submitted: "ส่งแล้ว รอคะแนน",
  pending_manual_grading: "รอตรวจข้อเขียน",
  graded: "ตรวจแล้ว",
};

const TrainingAttemptList = () => {
  const { courseId } = useParams<{ courseId: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const [loading, setLoading] = useState(true);
  const [items, setItems] = useState<TrainingAttemptSummary[]>([]);
  const [courseName, setCourseName] = useState("");

  const cid = courseId ? parseInt(courseId, 10) : NaN;
  const backTo = (location.state as { backTo?: "course" | "history" } | null)?.backTo;

  useEffect(() => {
    if (!Number.isFinite(cid)) return;
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const [detailRes, attemptsRes] = await Promise.all([
          Get(`training/courses/${cid}`),
          Get(`training/courses/${cid}/attempts`),
        ]);
        if (!cancelled) {
          const name = detailRes?.data?.data?.course?.name;
          if (typeof name === "string") setCourseName(name);
          const list = attemptsRes?.data?.data;
          setItems(Array.isArray(list) ? list : []);
        }
      } catch {
        if (!cancelled) {
          AddAlert("ไม่สามารถโหลดรายการสอบได้", "error");
          setItems([]);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [cid, Get, AddAlert]);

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
      onBackClick={() =>
        backTo === "course" && Number.isFinite(cid)
          ? navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}`)
          : navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/history`)
      }
      containerSx={{
        background: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{ pt: 2, pb: 10, px: 2 }}
    >
      <Box sx={{ maxWidth: 420, mx: "auto", width: "100%" }}>
        <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 1 }}>
          <Box
            sx={{
              width: 48,
              height: 48,
              borderRadius: 3,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              background: "linear-gradient(135deg, #f59e0b 0%, #d97706 100%)",
              boxShadow: "0 4px 10px rgba(245, 158, 11, 0.4)",
            }}
          >
            <Quiz sx={{ fontSize: 26, color: "#fff" }} />
          </Box>
          <Typography variant="h6" fontWeight={800}>
            ครั้งที่สอบ
          </Typography>
        </Box>
        {courseName && (
          <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }} noWrap>
            {courseName}
          </Typography>
        )}

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : items.length === 0 ? (
          <Card variant="outlined" sx={{ borderRadius: 2, p: 2, textAlign: "center" }}>
            <Typography color="text.secondary">ยังไม่มีประวัติการสอบในคอร์สนี้</Typography>
          </Card>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
            {items.map((row) => {
              const stateLabel = STATE_LABEL[row.state ?? ""] ?? row.state ?? "—";
              const scoreLabel = typeof row.score_percent === "number" ? `${row.score_percent}%` : null;
              return (
                <Card key={row.id} sx={{ borderRadius: 4, overflow: "hidden", border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.15)" }}>
                  <CardActionArea
                    onClick={() =>
                      navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}/result/${row.id}`, {
                        state: backTo ? { backTo } : undefined,
                      })
                    }
                  >
                    <CardContent sx={{ display: "flex", alignItems: "center", gap: 2, py: 2.5, px: 2.5 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Typography variant="subtitle1" fontWeight={800} sx={{ mb: 0.5 }}>
                          ครั้งที่ {row.attempt_no ?? row.id}
                        </Typography>
                        <Typography variant="caption" color="text.secondary" display="block" sx={{ mb: 1 }}>
                          {row.state === "in_progress"
                            ? `เริ่มเมื่อ ${formatWhen(row.started_at)}`
                            : `ส่งเมื่อ ${formatWhen(row.submitted_at ?? row.started_at)}`}
                        </Typography>
                        <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1 }}>
                          <Chip size="small" label={stateLabel} sx={{ fontWeight: 600, borderRadius: 1.5, ...(row.state === "in_progress" ? { bgcolor: "warning.light", color: "warning.dark" } : row.state === "graded" ? { bgcolor: "success.light", color: "success.dark" } : {}) }} />
                          {scoreLabel != null && (
                            <Chip size="small" color="primary" variant="outlined" label={`คะแนน ${scoreLabel}`} sx={{ borderRadius: 1.5, fontWeight: 700 }} />
                          )}
                          {row.passed === true && <Chip size="small" color="success" label="ผ่าน" sx={{ borderRadius: 1.5, fontWeight: 700 }} />}
                          {row.passed === false && <Chip size="small" color="error" label="ไม่ผ่าน" sx={{ borderRadius: 1.5, fontWeight: 700 }} />}
                        </Box>
                      </Box>
                      <Box sx={{ width: 36, height: 36, borderRadius: "50%", bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)", display: "flex", alignItems: "center", justifyContent: "center" }}>
                        <ChevronRight color="primary" />
                      </Box>
                    </CardContent>
                  </CardActionArea>
                </Card>
              );
            })}
          </Box>
        )}

        <Button
          fullWidth
          variant="outlined"
          sx={{ mt: 3, borderRadius: 3, py: 1.5, fontWeight: 700 }}
          onClick={() =>
            backTo === "course" && Number.isFinite(cid)
              ? navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${cid}`)
              : navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/history`)
          }
        >
          {backTo === "course" ? "กลับคอร์ส" : "กลับประวัติ"}
        </Button>
      </Box>
    </AppLayout>
  );
};

export default TrainingAttemptList;
