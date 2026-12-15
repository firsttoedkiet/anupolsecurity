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
import { History as HistoryIcon, ChevronRight } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_TRAINING_LIST_PATH } from "@/constants/employeePaths";
import type { TrainingEnrollmentRow } from "./trainingTypes";

/** สอดคล้องกับ TrainingEnrollment::STATUS_* */
const STATUS_LABEL: Record<string, string> = {
  not_started: "ยังไม่เริ่ม",
  in_progress: "กำลังทำ",
  passed: "ผ่านแล้ว",
  failed: "ไม่ผ่าน",
  expired: "หมดอายุ",
};

const TrainingHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const [loading, setLoading] = useState(true);
  const [items, setItems] = useState<TrainingEnrollmentRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get("training/history");
        const list = res?.data?.data;
        if (!cancelled) {
          setItems(Array.isArray(list) ? list : []);
        }
      } catch {
        if (!cancelled) {
          AddAlert("ไม่สามารถโหลดประวัติได้", "error");
          setItems([]);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [Get, AddAlert]);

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
        <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
          <Box
            sx={{
              width: 48,
              height: 48,
              borderRadius: 3,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              background: "linear-gradient(135deg, #10b981 0%, #059669 100%)",
              boxShadow: "0 4px 10px rgba(16, 185, 129, 0.4)",
            }}
          >
            <HistoryIcon sx={{ fontSize: 26, color: "#fff" }} />
          </Box>
          <Typography variant="h6" fontWeight={800}>
            ประวัติการอบรม
          </Typography>
        </Box>
        <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
          เลือกคอร์สเพื่อดูรายการครั้งที่สอบและผลคะแนน
        </Typography>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : items.length === 0 ? (
          <Card variant="outlined" sx={{ borderRadius: 2, p: 2, textAlign: "center" }}>
            <Typography color="text.secondary">ยังไม่มีประวัติการอบรม</Typography>
          </Card>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
            {items.map((row) => {
              const name = row.course?.name ?? `คอร์ส #${row.training_course_id}`;
              const st = STATUS_LABEL[row.status] ?? row.status;
              const attemptsUsed = typeof row.attempts_used === "number" ? row.attempts_used : 0;
              return (
                <Card key={row.id} sx={{ borderRadius: 4, overflow: "hidden", border: "none", boxShadow: theme.palette.mode === "dark" ? "0 4px 12px rgba(0,0,0,0.3)" : "0 8px 24px rgba(149, 157, 165, 0.15)" }}>
                  <CardActionArea
                    onClick={() =>
                      navigate(`${EMPLOYEE_TRAINING_LIST_PATH}/${row.training_course_id}/attempts`, {
                        state: { backTo: "history" as const },
                      })
                    }
                  >
                    <CardContent sx={{ display: "flex", alignItems: "center", gap: 2, py: 2.5, px: 2.5 }}>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Typography variant="subtitle1" fontWeight={800} noWrap sx={{ mb: 0.5 }}>
                          {name}
                        </Typography>
                        {row.course?.code && (
                          <Typography variant="caption" color="text.secondary" sx={{ display: "block", mb: 1 }}>
                            รหัส: {row.course.code}
                          </Typography>
                        )}
                        <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1 }}>
                          <Chip size="small" label={st} sx={{ fontWeight: 700, borderRadius: 1.5, ...((row.status === "passed") ? { bgcolor: "success.light", color: "success.dark" } : row.status === "failed" ? { bgcolor: "error.light", color: "error.dark" } : row.status === "in_progress" ? { bgcolor: "info.light", color: "info.dark" } : {}) }} />
                          {attemptsUsed > 0 && (
                            <Chip size="small" variant="outlined" label={`สอบ ${attemptsUsed} ครั้ง`} sx={{ borderRadius: 1.5, fontWeight: 600 }} />
                          )}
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

        <Button fullWidth variant="outlined" sx={{ mt: 3, borderRadius: 3, py: 1.5, fontWeight: 700 }} onClick={() => navigate(EMPLOYEE_TRAINING_LIST_PATH)}>
          กลับรายการคอร์ส
        </Button>
      </Box>
    </AppLayout>
  );
};

export default TrainingHistory;
