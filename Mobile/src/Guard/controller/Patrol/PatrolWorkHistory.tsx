import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  Chip,
  Divider,
  Pagination,
  TextField,
  Button,
  useTheme,
} from "@mui/material";
import { AccessTime, Place, ChevronRight, DateRange, Map } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  GUARD_HOME_PATH,
  GUARD_PATROL_HISTORY_DETAIL_PATH,
} from "@/constants/guardPaths";

type PatrolDayRow = {
  visit_day: string;
  visit_day_display?: string | null;
  visits_count?: number;
  sites_count?: number;
  first_check_in_display?: string | null;
  last_check_in_display?: string | null;
};

const PatrolWorkHistory = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<PatrolDayRow[]>([]);
  const [dateFrom, setDateFrom] = useState("");
  const [dateTo, setDateTo] = useState("");
  const [pagination, setPagination] = useState({ current_page: 1, total_pages: 1, total: 0 });

  const labelColor = isDark ? "#fff" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";
  const cardBg = isDark ? "rgba(255,255,255,0.06)" : "#fff";

  const fetchList = async (page = 1) => {
    setLoading(true);
    try {
      const qs = new URLSearchParams({ page: String(page), per_page: "15" });
      if (dateFrom) qs.set("date_from", dateFrom);
      if (dateTo) qs.set("date_to", dateTo);
      const res = await Get(`patrol-work/mobile/history?${qs.toString()}`);
      if (res?.data?.status === "success") {
        setRows(res.data.data || []);
        setPagination(res.data.pagination || { current_page: 1, total_pages: 1, total: 0 });
      } else {
        setRows([]);
        AddAlert(res?.data?.message || "ไม่สามารถโหลดประวัติสายตรวจได้", "error");
      }
    } catch {
      setRows([]);
      AddAlert("เกิดข้อผิดพลาดในการโหลดประวัติสายตรวจ", "error");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchList(1);
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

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
          ประวัติสายตรวจ
        </Typography>
        <Typography sx={{ fontSize: 13, color: secondaryColor, mb: 2 }}>
          สรุปการเยี่ยมไซต์รายวันของคุณ
        </Typography>

        <Box sx={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 1, mb: 1.5 }}>
          <TextField
            size="small"
            type="date"
            label="จากวันที่"
            InputLabelProps={{ shrink: true }}
            value={dateFrom}
            onChange={(e) => setDateFrom(e.target.value)}
          />
          <TextField
            size="small"
            type="date"
            label="ถึงวันที่"
            InputLabelProps={{ shrink: true }}
            value={dateTo}
            onChange={(e) => setDateTo(e.target.value)}
          />
        </Box>
        <Button
          fullWidth
          variant="outlined"
          startIcon={<DateRange />}
          onClick={() => fetchList(1)}
          sx={{ mb: 2, textTransform: "none" }}
        >
          ค้นหา
        </Button>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} />
          </Box>
        ) : rows.length === 0 ? (
          <Box sx={{ textAlign: "center", py: 6 }}>
            <Typography sx={{ color: secondaryColor }}>ยังไม่มีประวัติสายตรวจ</Typography>
          </Box>
        ) : (
          <Box sx={{ display: "flex", flexDirection: "column", gap: 1.25 }}>
            {rows.map((row) => (
              <Box
                key={row.visit_day}
                onClick={() =>
                  row.visit_day && navigate(GUARD_PATROL_HISTORY_DETAIL_PATH(row.visit_day))
                }
                sx={{
                  bgcolor: cardBg,
                  borderRadius: 2,
                  p: 1.75,
                  boxShadow: isDark ? "none" : "0 2px 10px rgba(10,35,66,0.06)",
                  cursor: "pointer",
                  display: "flex",
                  alignItems: "center",
                  gap: 1,
                }}
              >
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.5 }}>
                    <Typography sx={{ fontWeight: 700, fontSize: 14, color: labelColor }}>
                      {row.visit_day_display || row.visit_day || "-"}
                    </Typography>
                    <Chip
                      size="small"
                      label={`${row.visits_count ?? 0} ครั้ง`}
                      sx={{
                        height: 22,
                        fontSize: 11,
                        bgcolor: "rgba(234,88,12,0.15)",
                        color: "#ea580c",
                      }}
                    />
                  </Box>
                  <Typography
                    sx={{
                      fontSize: 13,
                      color: secondaryColor,
                      display: "flex",
                      alignItems: "center",
                      gap: 0.5,
                      mb: 0.25,
                    }}
                  >
                    <Map sx={{ fontSize: 14 }} /> ไซต์ {row.sites_count ?? 0} แห่ง
                  </Typography>
                  <Typography
                    sx={{
                      fontSize: 13,
                      color: secondaryColor,
                      display: "flex",
                      alignItems: "center",
                      gap: 0.5,
                    }}
                  >
                    <AccessTime sx={{ fontSize: 14 }} />
                    {row.first_check_in_display || "-"}
                    {row.last_check_in_display ? ` – ${row.last_check_in_display}` : ""}
                  </Typography>
                </Box>
                <ChevronRight sx={{ color: secondaryColor }} />
              </Box>
            ))}
          </Box>
        )}

        {pagination.total_pages > 1 && (
          <>
            <Divider sx={{ my: 2 }} />
            <Box sx={{ display: "flex", justifyContent: "center" }}>
              <Pagination
                count={pagination.total_pages}
                page={pagination.current_page}
                onChange={(_, page) => fetchList(page)}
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

export default PatrolWorkHistory;
