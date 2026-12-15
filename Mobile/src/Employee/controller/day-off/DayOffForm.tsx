import React, { useState, useContext, useEffect } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  Paper,
  useTheme,
  Fade,
} from "@mui/material";
import { MobileDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import { EventBusy, Today, DateRange, SaveOutlined } from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import {
  EMPLOYEE_DAY_OFF_HISTORY_PATH,
} from "@/constants/employeePaths";

type EntryType = "single" | "range";

/** แจ้งวันหยุด — พนักงาน (ใช้ API เดียวกับรปภ.) */
const EmployeeDayOffForm = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { id } = useParams<{ id: string }>();
  const isEdit = Boolean(id);
  const { Post, Put, Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [loadDetail, setLoadDetail] = useState(isEdit);
  const [entryType, setEntryType] = useState<EntryType>("single");
  const [offDate, setOffDate] = useState<Dayjs | null>(null);
  const [rangeStart, setRangeStart] = useState<Dayjs | null>(null);
  const [rangeEnd, setRangeEnd] = useState<Dayjs | null>(null);
  const [note, setNote] = useState("");

  useEffect(() => {
    if (!isEdit || !id) return;
    let cancelled = false;
    (async () => {
      try {
        const res = await Get(`guard/day-off/${id}`);
        if (cancelled) return;
        const d = res?.data?.data;
        if (res?.data?.success && d) {
          setEntryType(d.entry_type === "range" ? "range" : "single");
          if (d.off_date) setOffDate(dayjs(d.off_date));
          if (d.range_start) setRangeStart(dayjs(d.range_start));
          if (d.range_end) setRangeEnd(dayjs(d.range_end));
          setNote(d.note ?? "");
        } else {
          AddAlert(res?.data?.message || "ไม่พบข้อมูลวันหยุด", "error");
          navigate(EMPLOYEE_DAY_OFF_HISTORY_PATH);
        }
      } catch {
        if (!cancelled) {
          AddAlert("โหลดข้อมูลไม่สำเร็จ", "error");
          navigate(EMPLOYEE_DAY_OFF_HISTORY_PATH);
        }
      } finally {
        if (!cancelled) setLoadDetail(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [id, isEdit, Get, navigate, AddAlert]);

  const isDarkMode = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const secondaryColor = isDarkMode ? "rgba(44,165,141,0.15)" : "rgba(44,165,141,0.08)";
  
  const dateFieldSx = {
    "& .MuiOutlinedInput-root": {
      borderRadius: "16px",
      bgcolor: isDarkMode ? "rgba(22,33,46,0.6)" : "#f8fafc",
      fontSize: 15,
      transition: "all 0.2s ease-in-out",
      "& fieldset": { borderColor: isDarkMode ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.06)", borderWidth: "1.5px" },
      "&:hover fieldset": { borderColor: primaryColor },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: primaryColor },
      "&.Mui-focused": {
        bgcolor: isDarkMode ? "rgba(44,165,141,0.05)" : "#ffffff",
        boxShadow: `0 4px 12px ${secondaryColor}`
      }
    },
  };

  const handleSubmit = async () => {
    if (entryType === "single") {
      if (!offDate) {
        AddAlert("กรุณาเลือกวันหยุด", "error");
        return;
      }
    } else {
      if (!rangeStart || !rangeEnd) {
        AddAlert("กรุณาเลือกวันเริ่มและวันสิ้นสุด", "error");
        return;
      }
      if (rangeEnd.isBefore(rangeStart, "day")) {
        AddAlert("วันสิ้นสุดต้องไม่ก่อนวันเริ่ม", "error");
        return;
      }
    }

    const payload: Record<string, unknown> = {
      entry_type: entryType,
      note: note.trim() || null,
    };
    if (entryType === "single") {
      payload.off_date = offDate!.format("YYYY-MM-DD");
      payload.range_start = null;
      payload.range_end = null;
    } else {
      payload.range_start = rangeStart!.format("YYYY-MM-DD");
      payload.range_end = rangeEnd!.format("YYYY-MM-DD");
      payload.off_date = null;
    }

    try {
      setLoading(true);
      const response = isEdit
        ? await Put(`guard/day-off/${id}`, payload)
        : await Post("guard/day-off", payload);

      if (response.data?.success) {
        AddAlert(isEdit ? "บันทึกการแก้ไขวันหยุดแล้ว" : "บันทึกวันหยุดแล้ว", "success");
        navigate(EMPLOYEE_DAY_OFF_HISTORY_PATH);
      } else {
        AddAlert(response.data?.message || "ไม่สามารถบันทึกได้", "error");
      }
    } catch (error: any) {
      const msg =
        error?.response?.data?.message ||
        error?.response?.data?.errors?.entry_type?.[0] ||
        "เกิดข้อผิดพลาด";
      AddAlert(msg, "error");
    } finally {
      setLoading(false);
    }
  };

  const labelColor = isDarkMode ? "rgba(255,255,255,0.95)" : "#1e293b";

  if (loadDetail) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showBottomNav={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title="วันหยุด"
        homePath="/mobile/home"
        containerSx={{ backgroundColor: isDarkMode ? "#0a1929" : "#f1f5f9" }}
      >
        <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", height: "60vh" }}>
          <CircularProgress sx={{ color: primaryColor }} />
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title={isEdit ? "แก้ไขวันหยุด" : "แจ้งวันหยุด"}
      homePath="/mobile/home"
      containerSx={{
        backgroundColor: isDarkMode ? "#0a1929" : "#f1f5f9",
      }}
      contentSx={{
        pt: 2,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        pb: 10,
      }}
    >
      <Fade in={true} timeout={500}>
        <Box>
          <Box sx={{ textAlign: "center", px: 3, mb: 3 }}>
            <Box sx={{ 
              display: 'inline-flex', 
              p: 1.5, 
              borderRadius: '20px', 
              bgcolor: secondaryColor,
              color: primaryColor,
              mb: 2 
            }}>
              <EventBusy sx={{ fontSize: 32 }} />
            </Box>
            <Typography sx={{ fontWeight: 800, fontSize: 24, color: labelColor, letterSpacing: -0.5 }}>
              {isEdit ? "แก้ไขวันหยุด" : "แจ้งลาหยุด (เจ้าหน้าที่)"}
            </Typography>
            <Typography variant="body2" sx={{ mt: 1, color: isDarkMode ? "rgba(255,255,255,0.6)" : "#64748b", px: 2, lineHeight: 1.6 }}>
              ระบบจะปรับช่วงตารางงานที่ทับให้อัตโนมัติ เพื่อให้การจัดตารางงานเป็นไปอย่างราบรื่น
            </Typography>
          </Box>

          <Paper
            elevation={0}
            sx={{
              mx: 2,
              borderRadius: "24px",
              p: 3,
              bgcolor: isDarkMode ? "#132f4c" : "#ffffff",
              border: "1px solid",
              borderColor: isDarkMode ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.04)",
              boxShadow: isDarkMode ? "none" : "0 10px 40px rgba(0,0,0,0.03)",
            }}
          >
            <Typography sx={{ fontWeight: 700, color: labelColor, fontSize: 16, mb: 2 }}>
              รูปแบบการลา
            </Typography>
            
            <Box sx={{ 
              display: "flex", 
              p: 0.5, 
              bgcolor: isDarkMode ? "rgba(0,0,0,0.2)" : "#f8fafc", 
              borderRadius: "16px",
              mb: 4,
              border: "1px solid",
              borderColor: isDarkMode ? "transparent" : "rgba(0,0,0,0.04)",
            }}>
              <Button
                fullWidth
                disableElevation
                variant={entryType === "single" ? "contained" : "text"}
                onClick={() => setEntryType("single")}
                startIcon={<Today sx={{ fontSize: 20 }} />}
                sx={{
                  borderRadius: "14px",
                  textTransform: "none",
                  py: 1.2,
                  fontWeight: entryType === "single" ? 700 : 500,
                  fontSize: 15,
                  bgcolor: entryType === "single" ? primaryColor : "transparent",
                  color: entryType === "single" ? "#fff" : (isDarkMode ? "#94a3b8" : "#64748b"),
                  "&:hover": { 
                    bgcolor: entryType === "single" ? "#248a75" : (isDarkMode ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.02)") 
                  },
                }}
              >
                รายวัน
              </Button>
              <Button
                fullWidth
                disableElevation
                variant={entryType === "range" ? "contained" : "text"}
                onClick={() => setEntryType("range")}
                startIcon={<DateRange sx={{ fontSize: 20 }} />}
                sx={{
                  borderRadius: "14px",
                  textTransform: "none",
                  py: 1.2,
                  fontWeight: entryType === "range" ? 700 : 500,
                  fontSize: 15,
                  bgcolor: entryType === "range" ? primaryColor : "transparent",
                  color: entryType === "range" ? "#fff" : (isDarkMode ? "#94a3b8" : "#64748b"),
                  "&:hover": { 
                    bgcolor: entryType === "range" ? "#248a75" : (isDarkMode ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.02)") 
                  },
                }}
              >
                ช่วงวัน
              </Button>
            </Box>

            <Box sx={{ minHeight: entryType === 'single' ? 90 : 180, transition: 'all 0.3s ease' }}>
              {entryType === "single" ? (
                <Fade in={true} timeout={400} key="single">
                  <Box sx={{ mb: 3 }}>
                    <Typography sx={{ fontWeight: 600, color: labelColor, fontSize: 14, mb: 1.2 }}>
                      วันที่ต้องการลาหยุด <Typography component="span" color="error">*</Typography>
                    </Typography>
                    <MobileDatePicker
                      value={offDate}
                      onChange={(v) => setOffDate(v)}
                      format="DD/MM/YYYY"
                      slotProps={{
                        textField: {
                          fullWidth: true,
                          placeholder: "เลือกวันที่",
                          sx: dateFieldSx,
                        },
                      }}
                    />
                  </Box>
                </Fade>
              ) : (
                <Fade in={true} timeout={400} key="range">
                  <Box sx={{ display: "flex", flexDirection: "column", gap: 2.5, mb: 3 }}>
                    <Box>
                      <Typography sx={{ fontWeight: 600, color: labelColor, fontSize: 14, mb: 1.2 }}>
                        วันเริ่ม <Typography component="span" color="error">*</Typography>
                      </Typography>
                      <MobileDatePicker
                        value={rangeStart}
                        onChange={(v) => setRangeStart(v)}
                        format="DD/MM/YYYY"
                        slotProps={{
                          textField: { fullWidth: true, placeholder: "เลือกวันเริ่มต้น", sx: dateFieldSx },
                        }}
                      />
                    </Box>
                    <Box>
                      <Typography sx={{ fontWeight: 600, color: labelColor, fontSize: 14, mb: 1.2 }}>
                        วันสิ้นสุด <Typography component="span" color="error">*</Typography>
                      </Typography>
                      <MobileDatePicker
                        value={rangeEnd}
                        onChange={(v) => setRangeEnd(v)}
                        format="DD/MM/YYYY"
                        minDate={rangeStart || undefined}
                        slotProps={{
                          textField: { fullWidth: true, placeholder: "เลือกวันสิ้นสุด", sx: dateFieldSx },
                        }}
                      />
                    </Box>
                  </Box>
                </Fade>
              )}
            </Box>

            <Typography sx={{ fontWeight: 600, color: labelColor, fontSize: 14, mb: 1.2 }}>
              หมายเหตุ (ถ้ามี)
            </Typography>
            <TextField
              fullWidth
              multiline
              rows={3}
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="ระบุเหตุผลการลา เช่น ธุระส่วนตัว, ป่วย ฯลฯ"
              sx={{ mb: 4, ...dateFieldSx }}
            />

            <Button
              fullWidth
              variant="contained"
              size="large"
              disabled={loading}
              onClick={handleSubmit}
              startIcon={loading ? <CircularProgress size={20} color="inherit" /> : <SaveOutlined />}
              sx={{
                borderRadius: "16px",
                textTransform: "none",
                py: 1.6,
                fontSize: 16,
                fontWeight: 700,
                bgcolor: primaryColor,
                boxShadow: `0 8px 24px ${secondaryColor}`,
                "&:hover": { 
                  bgcolor: "#248a75",
                  boxShadow: `0 12px 28px ${secondaryColor}`,
                  transform: "translateY(-1px)",
                },
                "&:active": {
                  transform: "translateY(1px)",
                },
                transition: "all 0.2s"
              }}
            >
              {loading ? "กำลังบันทึกข้อมูล..." : "บันทึกข้อมูล"}
            </Button>
          </Paper>
        </Box>
      </Fade>
    </AppLayout>
  );
};

export default EmployeeDayOffForm;
