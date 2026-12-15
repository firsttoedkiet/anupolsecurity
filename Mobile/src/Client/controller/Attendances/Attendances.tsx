import {
  Box,
  Button,
  Card,
  CardActionArea,
  CircularProgress,
  Stack,
  TextField,
  Typography,
  useTheme
} from "@mui/material";
import { 
  ChevronRight, 
  AccessTime, 
  LocationOn, 
  EventNote, 
  PersonOutline, 
  FilterAlt 
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_ATTENDANCES_PATH, CLIENT_HOME_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

function defaultFrom(): string {
  const d = new Date();
  d.setDate(d.getDate() - 30);
  return d.toISOString().slice(0, 10);
}

function todayYmd(): string {
  return new Date().toISOString().slice(0, 10);
}

interface AttendanceRow {
  id: number;
  date?: string | null;
  start_time?: string | null;
  end_time?: string | null;
  guard_name?: string | null;
  site_name?: string | null;
}

const ClientAttendances = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal, inputBg } =
    useEmployeePortalTheme();
  const [from, setFrom] = useState(defaultFrom());
  const [to, setTo] = useState(todayYmd());
  const [loading, setLoading] = useState(false);
  const [rows, setRows] = useState<AttendanceRow[]>([]);

  const load = async () => {
    const f = from.trim();
    const t = to.trim();
    if (f > t) {
      AddAlert("วันที่เริ่มต้องไม่เกินวันที่สิ้นสุด", "error");
      return;
    }
    setLoading(true);
    try {
      const qs = new URLSearchParams();
      if (f) qs.set("date_from", f);
      if (t) qs.set("date_to", t);
      const res = await Get(`client-portal/attendances?${qs.toString()}`);
      const list = res?.data?.data as AttendanceRow[] | undefined;
      if (res?.data?.status === "success" && Array.isArray(list)) {
        setRows(list);
      } else {
        setRows([]);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setRows([]);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_HOME_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        
        {/* Modern Header Section */}
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(14, 165, 233, 0.15)",
              color: "#0ea5e9",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(14, 165, 233, 0.15)",
            }}
          >
            <EventNote sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              ประวัติการเข้างาน
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              ตรวจสอบเวลาการปฏิบัติงานของ รปภ.
            </Typography>
          </Box>
        </Box>

        {/* Filter Section */}
        <Box
          sx={{
            p: 2,
            mb: 3,
            borderRadius: "16px",
            bgcolor: isDark ? "rgba(10,35,66,0.3)" : "rgba(255,255,255,0.7)",
            border: "1px solid",
            borderColor: "rgba(44,165,141,0.15)",
            backdropFilter: "blur(8px)",
          }}
        >
          <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1.5 }}>
            <FilterAlt sx={{ fontSize: 18, color: accentTeal }} />
            <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }}>
              กรองตามวันที่
            </Typography>
          </Box>
          <Stack direction="row" spacing={1.5}>
            <TextField
              size="small"
              type="date"
              label="เริ่มวันที่"
              value={from}
              onChange={(e) => setFrom(e.target.value)}
              InputLabelProps={{ shrink: true }}
              sx={{ flex: 1, "& .MuiOutlinedInput-root": { bgcolor: inputBg, borderRadius: "10px" } }}
            />
            <TextField
              size="small"
              type="date"
              label="ถึงวันที่"
              value={to}
              onChange={(e) => setTo(e.target.value)}
              InputLabelProps={{ shrink: true }}
              sx={{ flex: 1, "& .MuiOutlinedInput-root": { bgcolor: inputBg, borderRadius: "10px" } }}
            />
          </Stack>
          <Button
            variant="contained"
            fullWidth
            onClick={load}
            sx={{ 
              mt: 1.5, 
              bgcolor: accentTeal, 
              color: "white",
              borderRadius: "10px",
              py: 1,
              fontWeight: 600,
              boxShadow: "0 4px 12px rgba(44,165,141,0.3)",
              "&:hover": { bgcolor: "#248f7a" }
            }}
          >
            ค้นหา
          </Button>
        </Box>

        {/* List Section */}
        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : rows.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              borderRadius: "16px",
              border: "2px dashed rgba(44,165,141,0.2)",
              bgcolor: isDark ? "rgba(44,165,141,0.05)" : "rgba(44,165,141,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีรายการเข้างานในช่วงนี้</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {rows.map((r) => (
              <Card 
                key={r.id} 
                elevation={0} 
                sx={{
                  borderRadius: "16px",
                  border: "1px solid",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                  boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                  transition: "all 0.2s ease",
                  "&:hover": {
                    borderColor: "rgba(44,165,141,0.4)",
                    boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
                  }
                }}
              >
                <CardActionArea
                  onClick={() => navigate(`${CLIENT_ATTENDANCES_PATH}/${r.id}`)}
                  sx={{ p: 2 }}
                >
                  <Stack direction="row" spacing={2} alignItems="center">
                    <Box
                      sx={{
                        width: 48,
                        height: 48,
                        borderRadius: "12px",
                        bgcolor: "rgba(14, 165, 233, 0.1)",
                        color: "#0ea5e9",
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "center",
                        flexShrink: 0,
                      }}
                    >
                      <AccessTime sx={{ fontSize: 24 }} />
                    </Box>
                    <Box sx={{ flex: 1, minWidth: 0 }}>
                      <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.5 }}>
                        <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }}>
                          {r.date ?? "-"}
                        </Typography>
                        <Typography
                          variant="caption"
                          sx={{
                            px: 1,
                            py: 0.25,
                            borderRadius: "8px",
                            bgcolor: "rgba(14, 165, 233, 0.1)",
                            color: "#0ea5e9",
                            fontWeight: 700,
                            fontSize: "0.7rem",
                          }}
                        >
                          {r.start_time ?? ""} – {r.end_time ?? ""}
                        </Typography>
                      </Box>
                      
                      <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 0.25 }}>
                        <PersonOutline sx={{ fontSize: 16, color: secondaryColor }} />
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500 }} noWrap>
                          {r.guard_name ?? "-"}
                        </Typography>
                      </Box>
                      {r.site_name && (
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.75 }}>
                          <LocationOn sx={{ fontSize: 16, color: secondaryColor }} />
                          <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 500 }} noWrap>
                            {r.site_name}
                          </Typography>
                        </Box>
                      )}
                    </Box>
                    <ChevronRight sx={{ color: accentTeal, flexShrink: 0, opacity: 0.4 }} />
                  </Stack>
                </CardActionArea>
              </Card>
            ))}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientAttendances;
