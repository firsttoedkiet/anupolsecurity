import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Chip,
  Divider,
  useTheme,
} from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  GUARD_ATTENDANCE_HISTORY_PATH,
  GUARD_HOME_PATH,
} from "@/constants/guardPaths";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

type Detail = {
  id: number;
  guard_name?: string;
  client_name?: string;
  location?: string;
  date?: string | null;
  start_time?: string | null;
  end_time?: string | null;
  working_duration?: string | null;
  status?: string;
  status_label?: string;
  notes?: string;
  late_fine?: number;
  check_in_photo_url?: string | null;
  check_out_photo_url?: string | null;
};

const Row = ({
  label,
  value,
  labelColor,
  secondaryColor,
}: {
  label: string;
  value: string;
  labelColor: string;
  secondaryColor: string;
}) => (
  <Box sx={{ display: "flex", justifyContent: "space-between", gap: 2, py: 0.75 }}>
    <Typography sx={{ fontSize: 13, color: secondaryColor }}>{label}</Typography>
    <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor, textAlign: "right" }}>
      {value}
    </Typography>
  </Box>
);

const GuardAttendanceDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<Detail | null>(null);

  const labelColor = isDark ? "#fff" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";
  const cardBg = isDark ? "rgba(255,255,255,0.06)" : "#fff";

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(GUARD_ATTENDANCE_HISTORY_PATH);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`attendance/my/${id}`);
        if (!cancelled) {
          if (res?.data?.success && res.data.data) {
            setDetail(res.data.data);
          } else {
            AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
            navigate(GUARD_ATTENDANCE_HISTORY_PATH);
          }
        }
      } catch {
        if (!cancelled) {
          AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
          navigate(GUARD_ATTENDANCE_HISTORY_PATH);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, Get, id, navigate]);

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showSetting
      showLogoutButton
      showBackButton
      onBackClick={() => navigate(GUARD_ATTENDANCE_HISTORY_PATH)}
      showBottomNav
      homePath={GUARD_HOME_PATH}
      containerSx={{ backgroundColor: isDark ? "#0b1220" : "#f4f6f8", minHeight: "100vh" }}
      contentSx={{ pt: 2, pb: 12, alignItems: "stretch", justifyContent: "flex-start" }}
    >
      <Box sx={{ px: 2, maxWidth: 480, mx: "auto", width: "100%" }}>
        <Typography sx={{ fontWeight: 800, fontSize: 20, color: labelColor, mb: 2 }}>
          รายละเอียดการเข้างาน
        </Typography>

        {loading || !detail ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} />
          </Box>
        ) : (
          <Box
            sx={{
              bgcolor: cardBg,
              borderRadius: 2.5,
              p: 2,
              boxShadow: isDark ? "none" : "0 2px 10px rgba(10,35,66,0.06)",
            }}
          >
            <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1.5 }}>
              <Typography sx={{ fontWeight: 800, fontSize: 16, color: labelColor, flex: 1 }}>
                {detail.guard_name || "-"}
              </Typography>
              <Chip
                size="small"
                label={detail.status_label || "-"}
                sx={{
                  bgcolor:
                    detail.status === "checked_out"
                      ? "rgba(44,165,141,0.15)"
                      : "rgba(245,158,11,0.18)",
                  color: detail.status === "checked_out" ? "#2ca58d" : "#d97706",
                }}
              />
            </Box>

            <Typography sx={{ fontWeight: 700, fontSize: 14, color: labelColor, mb: 0.5 }}>
              ข้อมูลการลงเวลา
            </Typography>
            <Row label="วันที่" value={detail.date || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />
            <Row label="เวลาเข้างาน" value={detail.start_time || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />
            <Row label="เวลาออกงาน" value={detail.end_time || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />
            <Row
              label="ระยะเวลาทำงาน"
              value={detail.working_duration || "-"}
              labelColor={labelColor}
              secondaryColor={secondaryColor}
            />

            <Divider sx={{ my: 1.5 }} />
            <Typography sx={{ fontWeight: 700, fontSize: 14, color: labelColor, mb: 0.5 }}>
              ข้อมูลงาน
            </Typography>
            <Row label="ลูกค้า" value={detail.client_name || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />
            <Row label="สถานที่" value={detail.location || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />
            {(detail.late_fine ?? 0) > 0 && (
              <Row
                label="ค่าปรับมาสาย"
                value={`฿${Number(detail.late_fine).toLocaleString("th-TH", { minimumFractionDigits: 2 })}`}
                labelColor="#dc2626"
                secondaryColor={secondaryColor}
              />
            )}
            <Row label="หมายเหตุ" value={detail.notes || "-"} labelColor={labelColor} secondaryColor={secondaryColor} />

            {(detail.check_in_photo_url || detail.check_out_photo_url) && (
              <>
                <Divider sx={{ my: 1.5 }} />
                <Typography sx={{ fontWeight: 700, fontSize: 14, color: labelColor, mb: 1 }}>
                  รูปถ่าย
                </Typography>
                <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                  {detail.check_in_photo_url && (
                    <Box
                      component="img"
                      src={resolveMediaUrl(detail.check_in_photo_url) || detail.check_in_photo_url}
                      alt="check-in"
                      sx={{ width: 140, height: 140, objectFit: "cover", borderRadius: 2 }}
                    />
                  )}
                  {detail.check_out_photo_url && (
                    <Box
                      component="img"
                      src={resolveMediaUrl(detail.check_out_photo_url) || detail.check_out_photo_url}
                      alt="check-out"
                      sx={{ width: 140, height: 140, objectFit: "cover", borderRadius: 2 }}
                    />
                  )}
                </Box>
              </>
            )}
          </Box>
        )}
      </Box>
    </AppLayout>
  );
};

export default GuardAttendanceDetail;
