import { useState, useEffect, useContext, useCallback } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Chip,
  Paper,
  IconButton,
  useTheme,
  Stack,
  Button,
} from "@mui/material";
import {
  Place,
  Phone,
  Schedule,
  Refresh,
  ChevronRight,
  AssignmentOutlined,
  CheckCircleOutline,
  WarningAmberRounded,
} from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

export interface PatrolSurveyItem {
  id: number;
  survey_no: string;
  establishment_name: string;
  establishment_type: string;
  location: string;
  employer_representative: string;
  contact_phone: string;
  status: string;
  status_label: string;
  is_submitted: boolean;
  can_accept: boolean;
  is_accepted: boolean;
  must_accept_before_edit: boolean;
  patrol_assigned_at: string | null;
  patrol_accepted_at: string | null;
  patrol_draft_saved_at: string | null;
  appointment_at: string | null;
  patrol_submitted_at: string | null;
  patrol_user_name: string | null;
  op_review_status: string | null;
  op_review_note: string | null;
  guard_headcount: number | null;
  shift_info: string;
  special_points: string;
  equipment_notes: string;
  equipment_items: Array<{
    stock_item_id?: number | string;
    name?: string;
    quantity?: number;
    unit?: string;
  }>;
  latitude: string;
  longitude: string;
  survey_result_notes: string;
}

const FILTER_TABS: Array<{ key: "all" | "pending" | "submitted"; label: string }> = [
  { key: "all", label: "ทั้งหมด" },
  { key: "pending", label: "รอดำเนินการ" },
  { key: "submitted", label: "ส่งผลแล้ว" },
];

function getStatusColor(status: string): { bg: string; color: string } {
  switch (status) {
    case "returned":
      return { bg: "#dcfce7", color: "#15803d" };
    case "patrol_completed":
      return { bg: "#e0f2fe", color: "#0369a1" };
    case "patrol_returned":
      return { bg: "#fee2e2", color: "#b91c1c" };
    case "in_progress":
      return { bg: "#fef3c7", color: "#b45309" };
    case "patrol_assigned":
      return { bg: "#ccfbf1", color: "#0f766e" };
    default:
      return { bg: "#f1f5f9", color: "#475569" };
  }
}

const PatrolSurveyList = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get } = useContext(HttpContext);
  const { AddAlert, useLang } = useContext(MainContext);

  const [filter, setFilter] = useState<"all" | "pending" | "submitted">("all");
  const [loading, setLoading] = useState(true);
  const [items, setItems] = useState<PatrolSurveyItem[]>([]);

  const fetchSurveys = useCallback(async () => {
    setLoading(true);
    try {
      const res = await Get(`patrol-surveys?status=${filter}`);
      if (res?.data?.success) {
        setItems(Array.isArray(res.data.data) ? res.data.data : []);
      } else {
        AddAlert(res?.data?.message || useLang("ไม่สามารถดึงรายการงานสำรวจหน้างานได้", "Unable to load site surveys"), "error");
        setItems([]);
      }
    } catch {
      AddAlert(useLang("เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์", "Server connection error"), "error");
      setItems([]);
    } finally {
      setLoading(false);
    }
  }, [Get, AddAlert, useLang, filter]);

  useEffect(() => {
    fetchSurveys();
  }, [fetchSurveys]);

  const filterLabels: Record<"all" | "pending" | "submitted", string> = {
    all: useLang("ทั้งหมด", "All"),
    pending: useLang("รอดำเนินการ", "Pending"),
    submitted: useLang("ส่งผลแล้ว", "Submitted"),
  };

  return (
    <AppLayout
      title={useLang("งานสำรวจหน้างาน", "Site Surveys")}
      showBackButton={true}
      showHeader={true}
      showLogo={false}
      showBottomNav={true}
      containerSx={{
        backgroundColor: isDark ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
      }}
      contentSx={{
        pt: 2,
        pb: 10,
        px: 2,
        justifyContent: "flex-start",
        alignItems: "stretch",
      }}
    >
      {/* Header Strip */}
      <Box
        sx={{
          display: "flex",
          justifyContent: "space-between",
          alignItems: "center",
          mb: 1.5,
        }}
      >
        <Box>
          <Typography variant="subtitle1" fontWeight={700}>
            {useLang("ใบสำรวจหน้างาน (สายตรวจ)", "Site Surveys (Patrol)")}
          </Typography>
          <Typography variant="caption" color="text.secondary">
            {useLang("รับงาน ลงพื้นที่เก็บข้อมูล และส่งผลกลับให้ฝ่ายปฏิบัติการ (OP)", "Accept assignments, inspect on-site, and submit to Operations (OP)")}
          </Typography>
        </Box>
        <IconButton onClick={fetchSurveys} size="small" aria-label={useLang("รีเฟรช", "Refresh")}>
          <Refresh fontSize="small" />
        </IconButton>
      </Box>

      {/* Filter Chips */}
      <Stack direction="row" spacing={1} sx={{ mb: 2 }}>
        {FILTER_TABS.map((tab) => {
          const active = filter === tab.key;
          return (
            <Chip
              key={tab.key}
              label={filterLabels[tab.key]}
              onClick={() => setFilter(tab.key)}
              sx={{
                fontWeight: active ? 700 : 500,
                bgcolor: active ? "#2ca58d" : isDark ? "#1e293b" : "#ffffff",
                color: active ? "#ffffff" : "text.primary",
                border: active ? "1px solid #2ca58d" : "1px solid rgba(148,163,184,0.35)",
                "&:hover": {
                  bgcolor: active ? "#1f8a75" : undefined,
                },
              }}
            />
          );
        })}
      </Stack>

      {loading ? (
        <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      ) : items.length === 0 ? (
        <Paper
          elevation={0}
          sx={{
            p: 4,
            textAlign: "center",
            borderRadius: 3,
            border: "1px solid",
            borderColor: "divider",
          }}
        >
          <AssignmentOutlined sx={{ fontSize: 44, color: "text.disabled", mb: 1 }} />
          <Typography variant="subtitle2" fontWeight={600} gutterBottom>
            {useLang("ยังไม่มีงานสำรวจหน้างานในหมวดนี้", "No site surveys in this category")}
          </Typography>
          <Typography variant="caption" color="text.secondary" display="block" mb={2}>
            {useLang("เมื่อฝ่ายปฏิบัติการ (OP) มอบหมายงานสำรวจ รายการจะแสดงที่นี่ทันที", "Assigned site surveys from Operations (OP) will appear here")}
          </Typography>
          <Button size="small" variant="outlined" onClick={fetchSurveys}>
            {useLang("โหลดข้อมูลใหม่", "Reload")}
          </Button>
        </Paper>
      ) : (
        <Stack spacing={1.5} sx={{ width: "100%", minWidth: 0 }}>
          {items.map((sv) => {
            const pill = getStatusColor(sv.status);
            return (
              <Paper
                key={sv.id}
                elevation={0}
                onClick={() => navigate(`/patrol-surveys/${sv.id}`)}
                sx={{
                  p: 2,
                  borderRadius: 3,
                  border: "1px solid",
                  borderColor: sv.status === "patrol_returned" ? "#fca5a5" : "divider",
                  cursor: "pointer",
                  transition: "border-color 0.15s ease",
                  "&:active": { opacity: 0.92 },
                }}
              >
                <Box
                  sx={{
                    display: "flex",
                    flexWrap: "wrap",
                    justifyContent: "space-between",
                    alignItems: "center",
                    gap: 0.75,
                    mb: 0.75,
                  }}
                >
                  <Chip
                    label={sv.survey_no}
                    size="small"
                    sx={{
                      bgcolor: "#0f2942",
                      color: "#ffffff",
                      fontWeight: 700,
                      fontSize: "0.72rem",
                      height: 22,
                      flexShrink: 0,
                    }}
                  />
                  <Chip
                    label={sv.status_label}
                    size="small"
                    icon={
                      sv.is_submitted ? (
                        <CheckCircleOutline sx={{ fontSize: "14px !important", color: `${pill.color} !important` }} />
                      ) : sv.status === "patrol_returned" ? (
                        <WarningAmberRounded sx={{ fontSize: "14px !important", color: `${pill.color} !important` }} />
                      ) : undefined
                    }
                    sx={{
                      bgcolor: pill.bg,
                      color: pill.color,
                      fontWeight: 600,
                      fontSize: "0.72rem",
                      height: "auto",
                      minHeight: 24,
                      maxWidth: "100%",
                      py: 0.25,
                      "& .MuiChip-label": {
                        whiteSpace: "normal",
                        overflowWrap: "anywhere",
                        lineHeight: 1.3,
                      },
                    }}
                  />
                </Box>

                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                  <Box sx={{ minWidth: 0, pr: 1 }}>
                    <Typography variant="subtitle1" fontWeight={700} noWrap>
                      {sv.establishment_name}
                    </Typography>
                    {sv.location && (
                      <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.35, color: "text.secondary" }}>
                        <Place sx={{ fontSize: 15, flexShrink: 0 }} />
                        <Typography variant="caption" noWrap>
                          {sv.location}
                        </Typography>
                      </Box>
                    )}
                    <Stack direction="row" spacing={1.5} sx={{ mt: 0.75, flexWrap: "wrap" }}>
                      {sv.appointment_at && (
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.4, color: "text.secondary" }}>
                          <Schedule sx={{ fontSize: 14 }} />
                          <Typography variant="caption">นัด: {sv.appointment_at}</Typography>
                        </Box>
                      )}
                      {sv.contact_phone && (
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.4, color: "#0f766e" }}>
                          <Phone sx={{ fontSize: 14 }} />
                          <Typography variant="caption">{sv.contact_phone}</Typography>
                        </Box>
                      )}
                    </Stack>
                  </Box>
                  <ChevronRight sx={{ color: "text.disabled", flexShrink: 0 }} />
                </Box>

                {sv.op_review_status === "rejected" && sv.op_review_note && (
                  <Box
                    sx={{
                      mt: 1,
                      p: 1,
                      borderRadius: 1.5,
                      bgcolor: "#fef2f2",
                      border: "1px solid #fecaca",
                    }}
                  >
                    <Typography variant="caption" sx={{ color: "#b91c1c", fontWeight: 600 }}>
                      OP ส่งกลับแก้ไข: {sv.op_review_note}
                    </Typography>
                  </Box>
                )}
              </Paper>
            );
          })}
        </Stack>
      )}
    </AppLayout>
  );
};

export default PatrolSurveyList;
