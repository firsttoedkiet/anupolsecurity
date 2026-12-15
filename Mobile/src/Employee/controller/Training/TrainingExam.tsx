import { useContext, useEffect, useMemo, useState } from "react";
import {
  Box,
  Typography,
  Button,
  Card,
  CardContent,
  Radio,
  RadioGroup,
  FormControlLabel,
  Checkbox,
  FormGroup,
  TextField,
  CircularProgress,
  LinearProgress,
  useTheme,
} from "@mui/material";
import { Navigate, useLocation, useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_TRAINING_LIST_PATH } from "@/constants/employeePaths";
import type { TrainingExamQuestion, TrainingAttemptResult } from "./trainingTypes";

type AnswerValue =
  | { option_id: number }
  | { option_ids: number[] }
  | { text: string };

const TrainingExam = () => {
  const { courseId, attemptId } = useParams<{ courseId: string; attemptId: string }>();
  const navigate = useNavigate();
  const location = useLocation();
  const theme = useTheme();
  const { Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const state = location.state as
    | {
        questions?: TrainingExamQuestion[];
        timeLimitMinutes?: number | null;
        courseName?: string;
        showResultImmediately?: boolean;
        passingScore?: number;
      }
    | undefined;

  const questions = state?.questions ?? [];
  const timeLimitMinutes = state?.timeLimitMinutes ?? null;
  const courseName = state?.courseName ?? "";

  const [answers, setAnswers] = useState<Record<number, AnswerValue>>({});
  const [submitting, setSubmitting] = useState(false);
  const [result, setResult] = useState<TrainingAttemptResult | null>(null);
  const [submittedPending, setSubmittedPending] = useState(false);
  const [startedAt] = useState(() => Date.now());
  const [now, setNow] = useState(() => Date.now());

  const aid = attemptId ? parseInt(attemptId, 10) : NaN;

  useEffect(() => {
    if (timeLimitMinutes == null || timeLimitMinutes <= 0) return;
    const t = setInterval(() => setNow(Date.now()), 1000);
    return () => clearInterval(t);
  }, [timeLimitMinutes]);

  const secondsLeft = useMemo(() => {
    if (timeLimitMinutes == null || timeLimitMinutes <= 0) return null;
    const limitSec = timeLimitMinutes * 60;
    const elapsed = Math.floor((now - startedAt) / 1000);
    return Math.max(0, limitSec - elapsed);
  }, [timeLimitMinutes, now, startedAt]);

  const formatMmSs = (sec: number) => {
    const m = Math.floor(sec / 60);
    const s = sec % 60;
    return `${m}:${s.toString().padStart(2, "0")}`;
  };

  const setMcAnswer = (qid: number, optionId: number) => {
    setAnswers((prev) => ({ ...prev, [qid]: { option_id: optionId } }));
  };

  const toggleMsOption = (qid: number, optionId: number, checked: boolean) => {
    setAnswers((prev) => {
      const cur = prev[qid];
      let ids: number[] = [];
      if (cur && "option_ids" in cur) {
        ids = [...cur.option_ids];
      }
      if (checked) {
        if (!ids.includes(optionId)) ids.push(optionId);
      } else {
        ids = ids.filter((x) => x !== optionId);
      }
      ids.sort((a, b) => a - b);
      return { ...prev, [qid]: { option_ids: ids } };
    });
  };

  const setTextAnswer = (qid: number, text: string) => {
    setAnswers((prev) => ({ ...prev, [qid]: { text } }));
  };

  const buildSubmitPayload = (): Record<string, unknown> => {
    const out: Record<string, unknown> = {};
    for (const q of questions) {
      const a = answers[q.id];
      if (!a) continue;
      out[String(q.id)] = a;
    }
    return out;
  };

  const handleSubmit = async () => {
    if (!Number.isFinite(aid)) return;
    const timeSpent = Math.floor((Date.now() - startedAt) / 1000);
    setSubmitting(true);
    try {
      const res = await Post(`training/attempts/${aid}/submit`, {
        answers: buildSubmitPayload(),
        time_spent_seconds: timeSpent,
      });
      const data = res?.data?.data;
      if (data && typeof data === "object" && "submitted" in data && (data as { submitted?: boolean }).submitted === true) {
        setSubmittedPending(true);
        AddAlert(res?.data?.message || "ส่งคำตอบแล้ว", "success");
        return;
      }
      if (data && typeof data === "object" && "id" in data) {
        setResult(data as TrainingAttemptResult);
        AddAlert("ส่งข้อสอบแล้ว", "success");
      } else {
        AddAlert("ส่งแล้ว แต่ไม่มีข้อมูลผลกลับมา", "warning");
      }
    } catch (e: unknown) {
      const msg =
        (e as { response?: { data?: { message?: string } } })?.response?.data?.message ??
        "ส่งข้อสอบไม่สำเร็จ";
      AddAlert(msg, "error");
    } finally {
      setSubmitting(false);
    }
  };

  if (!questions.length) {
    return (
      <Navigate
        to={courseId ? `${EMPLOYEE_TRAINING_LIST_PATH}/${courseId}` : EMPLOYEE_TRAINING_LIST_PATH}
        replace
      />
    );
  }

  const renderQuestion = (q: TrainingExamQuestion, index: number) => {
    const qn = index + 1;
    const a = answers[q.id];

    if (q.type === "multiple_choice" || q.type === "true_false") {
      const val =
        a && "option_id" in a ? String(a.option_id) : "";
      return (
        <Card key={q.id} sx={{ borderRadius: 4, mb: 2, border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.1)" }}>
          <CardContent>
            <Typography variant="subtitle2" color="text.secondary" gutterBottom>
              ข้อ {qn} · {q.points} คะแนน
            </Typography>
            <Typography variant="body1" fontWeight={600} sx={{ mb: 1.5, whiteSpace: "pre-wrap" }}>
              {q.question_text}
            </Typography>
            <RadioGroup
              value={val}
              onChange={(_, v) => setMcAnswer(q.id, parseInt(v, 10))}
            >
              {q.options.map((o) => (
                <FormControlLabel
                  key={o.id}
                  value={String(o.id)}
                  control={<Radio color="success" />}
                  label={o.label}
                />
              ))}
            </RadioGroup>
          </CardContent>
        </Card>
      );
    }

    if (q.type === "multiple_select") {
      const selected = a && "option_ids" in a ? new Set(a.option_ids) : new Set<number>();
      return (
        <Card key={q.id} sx={{ borderRadius: 4, mb: 2, border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.1)" }}>
          <CardContent>
            <Typography variant="subtitle2" color="text.secondary" gutterBottom>
              ข้อ {qn} · {q.points} คะแนน (เลือกได้มากกว่า 1)
            </Typography>
            <Typography variant="body1" fontWeight={600} sx={{ mb: 1.5, whiteSpace: "pre-wrap" }}>
              {q.question_text}
            </Typography>
            <FormGroup>
              {q.options.map((o) => (
                <FormControlLabel
                  key={o.id}
                  control={
                    <Checkbox
                      checked={selected.has(o.id)}
                      onChange={(_, checked) => toggleMsOption(q.id, o.id, checked)}
                      color="success"
                    />
                  }
                  label={o.label}
                />
              ))}
            </FormGroup>
          </CardContent>
        </Card>
      );
    }

    if (q.type === "text") {
      const textVal = a && "text" in a ? a.text : "";
      return (
        <Card key={q.id} sx={{ borderRadius: 4, mb: 2, border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.1)" }}>
          <CardContent>
            <Typography variant="subtitle2" color="text.secondary" gutterBottom>
              ข้อ {qn} · {q.points} คะแนน
            </Typography>
            <Typography variant="body1" fontWeight={600} sx={{ mb: 1.5, whiteSpace: "pre-wrap" }}>
              {q.question_text}
            </Typography>
            <TextField
              fullWidth
              multiline
              minRows={2}
              value={textVal}
              onChange={(e) => setTextAnswer(q.id, e.target.value)}
              placeholder="พิมพ์คำตอบ"
            />
          </CardContent>
        </Card>
      );
    }

    return (
      <Card key={q.id} variant="outlined" sx={{ borderRadius: 2, mb: 2 }}>
        <CardContent>
          <Typography color="error">ประเภทคำถามไม่รองรับ: {q.type}</Typography>
        </CardContent>
      </Card>
    );
  };

  if (result || submittedPending) {
    return (
      <AppLayout
        showHeader
        showBackButton={false}
        showBottomNav
        containerSx={{
          background: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
          minHeight: "100vh",
        }}
        contentSx={{ pt: 3, pb: 10, px: 2 }}
      >
        <Box sx={{ maxWidth: 420, mx: "auto", textAlign: "center" }}>
          <Box sx={{ display: "inline-flex", alignItems: "center", justifyContent: "center", width: 72, height: 72, borderRadius: 4, background: "linear-gradient(135deg, #10b981 0%, #059669 100%)", boxShadow: "0 8px 16px rgba(16, 185, 129, 0.4)", mb: 2 }}>
              <Typography variant="h4" sx={{ color: "#fff" }}>✓</Typography>
          </Box>
          <Typography variant="h5" fontWeight={800} gutterBottom>
            {submittedPending ? "ส่งคำตอบแล้ว" : "ผลการสอบ"}
          </Typography>
          {result && (
            <>
              {typeof result.score_percent === "number" && (
                <Typography variant="h3" fontWeight={800} sx={{ color: "#2ca58d", my: 2 }}>
                  {result.score_percent}%
                </Typography>
              )}
              {result.passed === true && (
                <Typography color="success.main" fontWeight={700}>
                  ผ่านเกณฑ์
                </Typography>
              )}
              {result.passed === false && (
                <Typography color="error" fontWeight={700}>
                  ยังไม่ผ่านเกณฑ์
                </Typography>
              )}
            </>
          )}
          {submittedPending && (
            <Typography variant="body2" color="text.secondary" sx={{ mt: 2 }}>
              ระบบจะแจ้งผลเมื่อตรวจครบ (ถ้าองค์กรปิดการแสดงคะแนนทันที)
            </Typography>
          )}
          <Button
            fullWidth
            variant="outlined"
            sx={{ mt: 4, py: 1.5, borderRadius: 3, fontWeight: 700 }}
            onClick={() => navigate(EMPLOYEE_TRAINING_LIST_PATH)}
          >
            กลับรายการอบรม
          </Button>
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showHeader
      showBackButton
      showBottomNav={false}
      onBackClick={() =>
        navigate(courseId ? `${EMPLOYEE_TRAINING_LIST_PATH}/${courseId}` : EMPLOYEE_TRAINING_LIST_PATH)
      }
      containerSx={{
        background: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{ pt: 2, pb: 10, px: 2 }}
    >
      <Box sx={{ maxWidth: 420, mx: "auto", width: "100%" }}>
        <Typography variant="subtitle2" color="text.secondary" noWrap>
          {courseName}
        </Typography>
        <Typography variant="h6" fontWeight={700} sx={{ mb: 1 }}>
          ข้อสอบ
        </Typography>
        {secondsLeft !== null && (
          <Box sx={{ mb: 2 }}>
            <Typography
              variant="body2"
              fontWeight={700}
              color={secondsLeft < 120 ? "error" : "text.primary"}
            >
              เหลือเวลา {formatMmSs(secondsLeft)}
            </Typography>
            <LinearProgress
              variant="determinate"
              value={
                timeLimitMinutes
                  ? (secondsLeft / (timeLimitMinutes * 60)) * 100
                  : 0
              }
              sx={{ mt: 0.5, borderRadius: 1, height: 6 }}
            />
          </Box>
        )}

        {questions.map((q, i) => renderQuestion(q, i))}

        <Button
          fullWidth
          variant="contained"
          size="large"
          disabled={submitting}
          onClick={handleSubmit}
          sx={{
            py: 2,
            mt: 2,
            borderRadius: 4,
            fontWeight: 800,
            background: submitting ? undefined : "linear-gradient(135deg, #2563eb 0%, #1e40af 100%)",
            boxShadow: submitting ? "none" : "0 8px 24px rgba(37, 99, 235, 0.4)",
          }}
        >
          {submitting ? <CircularProgress size={26} color="inherit" /> : "ส่งคำตอบ"}
        </Button>
      </Box>
    </AppLayout>
  );
};

export default TrainingExam;
