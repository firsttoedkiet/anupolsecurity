import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Chip,
  Button,
  useTheme,
} from "@mui/material";
import { AccessTime, Place, ArrowBack } from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { GUARD_HOME_PATH, GUARD_PATROL_HISTORY_PATH } from "@/constants/guardPaths";

type PatrolVisitRow = {
  id: number;
  site_label?: string;
  client_name?: string;
  check_in_display?: string | null;
  check_out_display?: string | null;
  duration_text?: string | null;
  status?: string;
  status_label?: string;
  check_in_photo_url?: string | null;
  check_out_photo_url?: string | null;
};

const PatrolWorkHistoryDetail = () => {
  const { date } = useParams<{ date: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [dayLabel, setDayLabel] = useState("");
  const [visits, setVisits] = useState<PatrolVisitRow[]>([]);

  const labelColor = isDark ? "#fff" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";
  const cardBg = isDark ? "rgba(255,255,255,0.06)" : "#fff";

  useEffect(() => {
    if (!date) return;
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get(`patrol-work/mobile/history/${encodeURIComponent(date)}`);
        if (cancelled) return;
        if (res?.data?.status === "success") {
          setDayLabel(res.data.data?.visit_day_display || date);
          setVisits(res.data.data?.visits || []);
        } else {
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
        }
      } catch {
        if (!cancelled) AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [Get, AddAlert, date]);

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showBackButton
      onBackClick={() => navigate(GUARD_PATROL_HISTORY_PATH)}
      showBottomNav={false}
      homePath={GUARD_HOME_PATH}
      title="รายละเอียดสายตรวจ"
      containerSx={{ backgroundColor: isDark ? "#0b1220" : "#f4f6f8", minHeight: "100vh" }}
      contentSx={{ pt: 2, pb: 4, alignItems: "stretch", justifyContent: "flex-start" }}
    >
      <Box sx={{ px: 2, maxWidth: 480, mx: "auto", width: "100%" }}>
        <Button
          startIcon={<ArrowBack />}
          onClick={() => navigate(GUARD_PATROL_HISTORY_PATH)}
          sx={{ mb: 2, textTransform: "none", color: secondaryColor }}
        >
          กลับ
        </Button>
        <Typography sx={{ fontWeight: 800, fontSize: 20, color: labelColor, mb: 0.5 }}>
          {dayLabel || date}
        </Typography>
        <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 2 }}>
          รายการเยี่ยมไซต์ในวันนี้
        </Typography>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} />
          </Box>
        ) : visits.length === 0 ? (
          <Typography sx={{ color: secondaryColor, textAlign: "center", py: 4 }}>
            ไม่มีข้อมูล
          </Typography>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
            {visits.map((v) => (
              <Box
                key={v.id}
                sx={{
                  bgcolor: cardBg,
                  borderRadius: 2,
                  p: 2,
                  boxShadow: isDark ? "none" : "0 2px 10px rgba(10,35,66,0.06)",
                }}
              >
                <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1 }}>
                  <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor, flex: 1 }}>
                    {v.site_label || "-"}
                  </Typography>
                  <Chip
                    size="small"
                    label={v.status_label || "-"}
                    sx={{
                      height: 22,
                      fontSize: 11,
                      bgcolor:
                        v.status === "completed"
                          ? "rgba(44,165,141,0.15)"
                          : "rgba(245,158,11,0.18)",
                      color: v.status === "completed" ? "#2ca58d" : "#d97706",
                    }}
                  />
                </Box>
                <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 0.5 }}>
                  <Place sx={{ fontSize: 14, verticalAlign: "middle", mr: 0.5 }} />
                  {v.client_name || "-"}
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 0.5 }}>
                  <AccessTime sx={{ fontSize: 14, verticalAlign: "middle", mr: 0.5 }} />
                  เข้า: {v.check_in_display || "-"}
                </Typography>
                <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 1 }}>
                  ออก: {v.check_out_display || "-"}
                  {v.duration_text ? ` · ${v.duration_text}` : ""}
                </Typography>
                <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap" }}>
                  {v.check_in_photo_url && (
                    <Button
                      size="small"
                      variant="outlined"
                      href={v.check_in_photo_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      sx={{ textTransform: "none" }}
                    >
                      รูปเช็คอิน
                    </Button>
                  )}
                  {v.check_out_photo_url && (
                    <Button
                      size="small"
                      variant="outlined"
                      href={v.check_out_photo_url}
                      target="_blank"
                      rel="noopener noreferrer"
                      sx={{ textTransform: "none" }}
                    >
                      รูปเช็คเอาท์
                    </Button>
                  )}
                </Box>
              </Box>
            ))}
          </Box>
        )}
      </Box>
    </AppLayout>
  );
};

export default PatrolWorkHistoryDetail;
