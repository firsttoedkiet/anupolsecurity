import {
  Box,
  Typography,
  Button,
  Card,
  CircularProgress,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  IconButton,
  Chip,
  useTheme,
} from "@mui/material";
import {
  Close,
  EventAvailable,
  MyLocation,
  PhotoCamera,
  Login,
  Logout,
  PlayCircleOutline,
} from "@mui/icons-material";
import { useCallback, useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { MainContext, HttpContext } from "@/context/Context";

interface TodayItem {
  kind: "timesheet" | "assignment";
  user_time_attendance_id: number | null;
  client_user_assignment_id: number | null;
  client_name: string;
  location_label: string;
  time_start: string | null;
  time_end: string | null;
  checked_in: boolean;
  checked_out: boolean;
  can_start: boolean;
  check_in_photo_url?: string | null;
  check_out_photo_url?: string | null;
}

interface TodayPayload {
  date: string;
  items: TodayItem[];
}

const AssignmentAttendance = () => {
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const navigate = useNavigate();
  const { auth, AddAlert } = useContext(MainContext);
  const { Get, Post, PostForm, ErrorResponse } = useContext(HttpContext);

  const [loading, setLoading] = useState(true);
  const [payload, setPayload] = useState<TodayPayload | null>(null);
  const [actionLoading, setActionLoading] = useState(false);

  const [dialogOpen, setDialogOpen] = useState(false);
  const [dialogMode, setDialogMode] = useState<"check_in" | "check_out">("check_in");
  const [activeRecordId, setActiveRecordId] = useState<number | null>(null);
  const [activeTitle, setActiveTitle] = useState("");
  const [photoFile, setPhotoFile] = useState<File | null>(null);

  const fetchToday = useCallback(async () => {
    if (!auth?.status) return;
    setLoading(true);
    try {
      const res = await Get("assignment-attendance/today");
      if (res?.data?.status === "success" && res?.data?.data) {
        setPayload(res.data.data as TodayPayload);
      } else {
        setPayload({ date: "", items: [] });
      }
    } catch (e) {
      setPayload({ date: "", items: [] });
      AddAlert(ErrorResponse(e), "error");
    } finally {
      setLoading(false);
    }
  }, [auth?.status, Get, AddAlert, ErrorResponse]);

  useEffect(() => {
    fetchToday();
  }, [fetchToday]);

  const getCurrentPosition = (): Promise<GeolocationPosition> =>
    new Promise((resolve, reject) => {
      if (!navigator.geolocation) {
        reject(new Error("เบราว์เซอร์ไม่รองรับการระบุตำแหน่ง"));
        return;
      }
      navigator.geolocation.getCurrentPosition(resolve, reject, {
        enableHighAccuracy: true,
        timeout: 20000,
        maximumAge: 0,
      });
    });

  const openActionDialog = (mode: "check_in" | "check_out", recordId: number, title: string) => {
    setDialogMode(mode);
    setActiveRecordId(recordId);
    setActiveTitle(title);
    setPhotoFile(null);
    setDialogOpen(true);
  };

  const handleStartAssignment = async (assignmentId: number) => {
    setActionLoading(true);
    try {
      const res = await Post("assignment-attendance/start-from-assignment", {
        assignment_id: assignmentId,
      });
      if (res?.data?.status === "success") {
        AddAlert(res?.data?.message || "เริ่มลงเวลาแล้ว", "success");
        await fetchToday();
      } else {
        AddAlert(res?.data?.message || "ไม่สำเร็จ", "error");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
    } finally {
      setActionLoading(false);
    }
  };

  const submitCheckInOut = async () => {
    if (!activeRecordId) return;
    setActionLoading(true);
    try {
      const pos = await getCurrentPosition();
      const fd = new FormData();
      fd.append("user_time_attendance_id", String(activeRecordId));
      fd.append("latitude", String(pos.coords.latitude));
      fd.append("longitude", String(pos.coords.longitude));
      if (photoFile) {
        fd.append("photo", photoFile);
      }
      const path =
        dialogMode === "check_in"
          ? "assignment-attendance/check-in"
          : "assignment-attendance/check-out";
      const res = await PostForm(path, fd);
      if (res?.data?.status === "success") {
        AddAlert(res?.data?.message || "สำเร็จ", "success");
        setDialogOpen(false);
        setActiveRecordId(null);
        await fetchToday();
      } else {
        AddAlert(res?.data?.message || "ไม่สำเร็จ", "error");
      }
    } catch (e: any) {
      AddAlert(ErrorResponse(e), "error");
    } finally {
      setActionLoading(false);
    }
  };

  const labelColor = isDark ? "#e8f5f4" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.75)";

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={false}
        showLogoutButton={false}
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        onBackClick={() => navigate(-1)}
        showHomeButton={false}
        showBottomNav={true}
        containerSx={{
          backgroundColor: isDark ? "#10221e" : "#f6f8f8",
          minHeight: "100vh",
        }}
        contentSx={{
          pt: 1,
          pb: 10,
          px: 1.5,
          overflowY: "auto",
        }}
      >
        <Box sx={{ maxWidth: 480, mx: "auto", width: "100%" }}>
          <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
            <EventAvailable sx={{ color: "#2ca58d", fontSize: 32 }} />
            <Box>
              <Typography variant="h6" fontWeight={700} sx={{ color: labelColor }}>
                ลงเวลาตามมอบหมาย
              </Typography>
              <Typography variant="caption" sx={{ color: secondaryColor }}>
                จากมอบหมายลูกค้า / การลงเวลาผู้ใช้ (วันนี้)
              </Typography>
            </Box>
          </Box>

          {loading ? (
            <Box sx={{ display: "flex", justifyContent: "center", py: 8 }}>
              <CircularProgress size={40} sx={{ color: "#2ca58d" }} />
            </Box>
          ) : !payload?.items?.length ? (
            <Card
              elevation={0}
              sx={{
                p: 3,
                textAlign: "center",
                borderRadius: "16px",
                border: "1px dashed rgba(44,165,141,0.35)",
                bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
              }}
            >
              <Typography variant="body2" sx={{ color: secondaryColor }}>
                ไม่มีรายการมอบหมายหรือลงเวลาสำหรับวันนี้
              </Typography>
            </Card>
          ) : (
            <Box sx={{ display: "flex", flexDirection: "column", gap: 1.5 }}>
              {payload.items.map((item, idx) => {
                const key =
                  item.kind === "timesheet"
                    ? `t-${item.user_time_attendance_id}`
                    : `a-${item.client_user_assignment_id}-${idx}`;
                const rid = item.user_time_attendance_id;

                return (
                  <Card
                    key={key}
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: "16px",
                      border: "1px solid rgba(44,165,141,0.2)",
                      bgcolor: isDark ? "rgba(10,35,66,0.35)" : "#fff",
                    }}
                  >
                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1 }}>
                      <Chip
                        size="small"
                        label={item.kind === "assignment" ? "มอบหมายลูกค้า" : "ลงเวลา"}
                        sx={{
                          fontSize: "10px",
                          fontWeight: 700,
                          bgcolor: "rgba(44,165,141,0.15)",
                          color: "#2ca58d",
                        }}
                      />
                    </Box>
                    <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }}>
                      {item.client_name}
                    </Typography>
                    <Typography variant="body2" sx={{ color: secondaryColor, mb: 1 }}>
                      {item.location_label}
                    </Typography>
                    {item.time_start && (
                      <Typography variant="caption" display="block" sx={{ color: secondaryColor }}>
                        เวลา (แผน) {item.time_start}
                        {item.time_end ? ` – ${item.time_end}` : ""}
                      </Typography>
                    )}
                    <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mt: 1.5 }}>
                      {item.kind === "assignment" && item.can_start && item.client_user_assignment_id != null && (
                        <Button
                          size="small"
                          variant="contained"
                          disabled={actionLoading}
                          startIcon={<PlayCircleOutline />}
                          onClick={() => handleStartAssignment(item.client_user_assignment_id!)}
                          sx={{
                            bgcolor: "#2ca58d",
                            "&:hover": { bgcolor: "#248f75" },
                            textTransform: "none",
                          }}
                        >
                          เริ่มลงเวลาวันนี้
                        </Button>
                      )}
                      {item.kind === "timesheet" && rid != null && !item.checked_in && (
                        <Button
                          size="small"
                          variant="contained"
                          color="primary"
                          disabled={actionLoading}
                          startIcon={<Login />}
                          onClick={() =>
                            openActionDialog("check_in", rid, `${item.client_name} — ${item.location_label}`)
                          }
                          sx={{ textTransform: "none", bgcolor: "#0d9488", "&:hover": { bgcolor: "#0f766e" } }}
                        >
                          Check In
                        </Button>
                      )}
                      {item.kind === "timesheet" && rid != null && item.checked_in && !item.checked_out && (
                        <Button
                          size="small"
                          variant="outlined"
                          disabled={actionLoading}
                          startIcon={<Logout />}
                          onClick={() =>
                            openActionDialog("check_out", rid, `${item.client_name} — ${item.location_label}`)
                          }
                          sx={{ textTransform: "none", borderColor: "#2ca58d", color: "#2ca58d" }}
                        >
                          Check Out
                        </Button>
                      )}
                      {item.checked_in && (
                        <Chip size="small" label="เช็คอินแล้ว" color="success" variant="outlined" sx={{ fontSize: "10px" }} />
                      )}
                      {item.checked_out && (
                        <Chip size="small" label="เช็คเอาท์แล้ว" color="default" variant="outlined" sx={{ fontSize: "10px" }} />
                      )}
                    </Box>
                  </Card>
                );
              })}
            </Box>
          )}

          <Button fullWidth sx={{ mt: 2 }} onClick={() => fetchToday()} disabled={loading}>
            รีเฟรชรายการ
          </Button>
        </Box>
      </AppLayout>

      <Dialog open={dialogOpen} onClose={() => !actionLoading && setDialogOpen(false)} fullWidth maxWidth="sm">
        <DialogTitle sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", pr: 1 }}>
          {dialogMode === "check_in" ? "Check In" : "Check Out"}
          <IconButton size="small" onClick={() => !actionLoading && setDialogOpen(false)} aria-label="ปิด">
            <Close />
          </IconButton>
        </DialogTitle>
        <DialogContent>
          <Typography variant="body2" color="text.secondary" sx={{ mb: 2 }}>
            {activeTitle}
          </Typography>
          <Typography variant="caption" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5, mb: 1 }}>
            <MyLocation fontSize="inherit" /> ระบบจะใช้ GPS ตอนกดยืนยัน (จำเป็น)
          </Typography>
          <Button
            component="label"
            variant="outlined"
            size="small"
            startIcon={<PhotoCamera />}
            sx={{ mb: 2, textTransform: "none" }}
          >
            แนบรูป (ถ้ามี)
            <input
              type="file"
              accept="image/*"
              capture="environment"
              hidden
              onChange={(e) => setPhotoFile(e.target.files?.[0] ?? null)}
            />
          </Button>
          {photoFile && (
            <Typography variant="caption" display="block" sx={{ mb: 1 }}>
              {photoFile.name}
            </Typography>
          )}
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2 }}>
          <Button onClick={() => setDialogOpen(false)} disabled={actionLoading}>
            ยกเลิก
          </Button>
          <Button variant="contained" onClick={submitCheckInOut} disabled={actionLoading} sx={{ bgcolor: "#2ca58d" }}>
            {actionLoading ? <CircularProgress size={22} color="inherit" /> : "ยืนยัน"}
          </Button>
        </DialogActions>
      </Dialog>
    </>
  );
};

export default AssignmentAttendance;
