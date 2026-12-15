import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Chip,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { useContext, useEffect, useState } from "react";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { MainContext, HttpContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import dayjs from "dayjs";
import "dayjs/locale/th";

interface Station {
  station: string;
  time: string | null;
  employees: string[];
}

interface TaskDetailData {
  route_name: string;
  route_code: string;
  time: string;
  booking_type: string;
  date: string;
  status: string;
  stations: Station[];
  all_employees: string[];
  total_employees: number;
  driver_started_at?: string | null;
  driver_finished_at?: string | null;
}

const TaskDetail = () => {
  const navigate = useNavigate();
  const { detailId } = useParams<{ detailId: string }>();
  const { auth } = useContext(MainContext);
  const { Get } = useContext(HttpContext);

  const [loading, setLoading] = useState(true);
  const [taskDetail, setTaskDetail] = useState<TaskDetailData | null>(null);
  const [error, setError] = useState<string | null>(null);

  const fetchTaskDetail = async () => {
    if (!detailId) return;
    
    setLoading(true);
    setError(null);
    try {
      const response = await Get(`driver/tasks/${detailId}`);
      if (response?.data?.success && response.data.data) {
        setTaskDetail(response.data.data);
      } else {
        setError("ไม่พบข้อมูลงาน");
      }
    } catch (err: unknown) {
      console.error("Failed to fetch task detail:", err);
      const errorMessage = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      setError(errorMessage || "เกิดข้อผิดพลาดในการโหลดข้อมูล");
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    if (detailId) {
      fetchTaskDetail();
    }
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [detailId]);

  const getTypeColor = (type: string) =>
    type === "รับเข้า" ? "#4caf50" : "#ff9800";
  const getTypeBackgroundColor = (type: string) =>
    type === "รับเข้า" ? "#e8f5e9" : "#fff3e0";

  const getStatusColor = (status: string) => {
    switch (status) {
      case "approved":
        return "#2196f3";
      case "finished":
      case "completed":
        return "#034303ff";
      case "assigned":
        return "#ff9800";
      case "confirmed":
        return "#4caf50";
      case "pending":
      case "recheck":
        return "#ff9800";
      case "cancelled":
        return "#f44336";
      default:
        return "#9e9e9e";
    }
  };

  const getStatusBackgroundColor = (status: string) => {
    switch (status) {
      case "approved":
        return "#e8f5e9";
      case "finished":
      case "completed":
        return "#71c978ff";
      case "assigned":
      case "pending":
      case "recheck":
        return "#fff3e0";
      case "confirmed":
        return "#e8f5e9";
      case "cancelled":
        return "#ffebee";
      default:
        return "#f5f5f5";
    }
  };

  const getStatusLabel = (s: string) => {
    switch (s) {
      case "pending":
        return "รอดำเนินการ";
      case "recheck":
        return "รอตรวจสอบ";
      case "assigned":
        return "รอยืนยันรับงาน";
      case "confirmed":
        return "รับงานแล้ว";
      case "approved":
        return "รับงานแล้ว";
      case "cancelled":
        return "ปฏิเสธ";
      case "completed":
        return "รอเริ่มงาน";
      case "finished":
        return "งานสำเร็จ";
      default:
        return s || "-";
    }
  };

  const getTaskStatusBadge = (task: TaskDetailData) => {
    if (task.status === "finished") {
      return { label: "งานสำเร็จ", color: "success" };
    }
    if (task.driver_finished_at) {
      return { label: "พขร.จบงานแล้ว", color: "success" };
    }
    if (task.driver_started_at) {
      return { label: "เริ่มงานแล้ว", color: "info" };
    }
    return null;
  };

  const handleSettingClick = () => navigate(GUARD_PROFILE_PATH);

  return (
    <Box sx={{ bgcolor: "#f3f3f3", minHeight: "100vh", pb: 10 }}>
      <AppLayout
        showHeader={true}
        showSetting={true}
        showBackButton={true}
        showLogo={false}
        containerSx={{ pt: 0 }}
        onSettingClick={handleSettingClick}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          greeting="รายละเอียดงาน"
          showEdit={false}
          containerSx={{ mt: 2, mb: 1 }}
        />

        {loading ? (
          <Box
            sx={{
              display: "flex",
              justifyContent: "center",
              alignItems: "center",
              minHeight: "50vh",
            }}
          >
            <CircularProgress />
          </Box>
        ) : error ? (
          <Paper 
            sx={{ 
              p: 3, 
              mt: 2,
              borderRadius: "20px",
              border: "1px solid #ccc",
              maxWidth: 500,
              width: "95%",
              mx: "auto",
            }}
          >
            <Typography color="error" align="center">
              {error}
            </Typography>
          </Paper>
        ) : taskDetail ? (
          (() => {
            const statusBadge = getTaskStatusBadge(taskDetail);
            return (
              <>
                {/* ข้อมูลหลัก */}
                <Paper 
                  sx={{ 
                    p: 3, 
                    mb: 2,
                    mt: 2,
                    borderRadius: "20px",
                    border: "1px solid #ccc",
                    maxWidth: 500,
                    width: "95%",
                    mx: "auto",
                  }}
                >
                  <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 2 }}>
                    <Box>
                      <Typography variant="h6" sx={{ fontWeight: "bold", mb: 1 }}>
                        {taskDetail.route_code} - {taskDetail.route_name}
                      </Typography>
                      <Typography variant="body2" color="text.secondary">
                        {dayjs(taskDetail.date).locale("th").format("dddd ที่ D MMMM YYYY")}
                      </Typography>
                    </Box>
                    <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap" }}>
                      <Chip
                        label={taskDetail.booking_type}
                        size="small"
                        sx={{
                          bgcolor: getTypeBackgroundColor(taskDetail.booking_type),
                          color: getTypeColor(taskDetail.booking_type),
                          fontWeight: "bold",
                        }}
                      />
                      {/* Status Label หรือ Status Badge - แสดงในตำแหน่งเดียวกัน */}
                      {statusBadge ? (
                        // ถ้ามี statusBadge (เริ่มงานแล้วหรือจบงานแล้ว) ให้แสดง statusBadge
                        <Chip
                          label={statusBadge.label}
                          size="small"
                          color={statusBadge.color as any}
                          sx={{
                            fontWeight: "bold",
                          }}
                        />
                      ) : (
                        // ถ้าไม่มี statusBadge ให้แสดง getStatusLabel ตามปกติ
                        <Chip
                          label={getStatusLabel(taskDetail.status)}
                          size="small"
                          sx={{
                            bgcolor: getStatusBackgroundColor(taskDetail.status),
                            color: getStatusColor(taskDetail.status),
                            fontWeight: "bold",
                          }}
                        />
                      )}
                    </Box>
                  </Box>

              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 2 }}>
                <Icon.AccessTime sx={{ color: "text.secondary" }} />
                <Typography variant="body1" sx={{ fontWeight: "bold" }}>
                  เวลา: {taskDetail.time}
                </Typography>
              </Box>

              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 1 }}>
                <Icon.People sx={{ color: "text.secondary" }} />
                <Typography variant="body1">
                  จำนวนพนักงานทั้งหมด: {taskDetail.total_employees} คน
                </Typography>
              </Box>
            </Paper>

            {/* สถานีและพนักงาน */}
            {taskDetail.stations.length > 0 ? (
              <Paper
                sx={{
                  borderRadius: "20px",
                  p: 2,
                  border: "1px solid #ccc",
                  bgcolor: "#fff",
                  boxShadow: 2,
                  maxWidth: 500,
                  width: "95%",
                  mx: "auto",
                }}
              >
                <Typography
                  sx={{
                    fontWeight: "bold",
                    fontSize: 20,
                    mb: 2,
                    ml: 1,
                    color: "#2b2d42",
                  }}
                >
                  สถานีและรายชื่อพนักงาน
                </Typography>
                <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                  {taskDetail.stations.map((station, index) => (
                    <Box
                      key={index}
                      sx={{
                        p: 2,
                        borderRadius: 2,
                        bgcolor: "#f9f9f9",
                        border: "1px solid #e0e0e0",
                        transition: "all 0.2s",
                        "&:hover": {
                          bgcolor: "#f5f5f5",
                          borderColor: "#1976d2",
                        },
                      }}
                    >
                      <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 1.5 }}>
                        <Box
                          sx={{
                            bgcolor: "primary.main",
                            color: "white",
                            borderRadius: "50%",
                            width: 40,
                            height: 40,
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "center",
                          }}
                        >
                          <Icon.Place />
                        </Box>
                        <Box sx={{ flex: 1 }}>
                          <Typography variant="h6" sx={{ fontWeight: "bold", color: "primary.main", fontSize: 16 }}>
                            {station.station}
                            {station.time ? (
                              <Typography
                                component="span"
                                sx={{
                                  ml: 1,
                                  fontSize: 14,
                                  color: "#666",
                                  fontWeight: "normal",
                                }}
                              >
                                ({station.time})
                              </Typography>
                            ) : (
                              <Typography
                                component="span"
                                sx={{
                                  ml: 1,
                                  fontSize: 14,
                                  color: "#999",
                                  fontWeight: "normal",
                                  fontStyle: "italic",
                                }}
                              >
                                (ไม่ระบุเวลา)
                              </Typography>
                            )}
                          </Typography>
                        </Box>
                      </Box>
                      {station.employees.length > 0 ? (
                        <Box sx={{ pl: 6 }}>
                          <Typography variant="body2" color="text.secondary" sx={{ mb: 1, fontSize: 13 }}>
                            รายชื่อพนักงาน:
                          </Typography>
                          <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1 }}>
                            {station.employees.map((employee, empIndex) => (
                              <Chip
                                key={empIndex}
                                label={employee}
                                size="small"
                                icon={<Icon.Person sx={{ fontSize: 14 }} />}
                                sx={{
                                  bgcolor: "#fff",
                                  color: "#333",
                                  border: "1px solid #ddd",
                                  fontSize: 12,
                                  height: 26,
                                }}
                              />
                            ))}
                          </Box>
                        </Box>
                      ) : (
                        <Box sx={{ pl: 6 }}>
                          <Typography variant="body2" color="text.secondary" sx={{ fontSize: 13 }}>
                            ไม่มีพนักงานขึ้นรถที่สถานีนี้
                          </Typography>
                        </Box>
                      )}
                    </Box>
                  ))}
                </Box>
              </Paper>
            ) : (
              <Paper
                sx={{
                  borderRadius: "20px",
                  p: 3,
                  border: "1px solid #ccc",
                  bgcolor: "#fff",
                  maxWidth: 500,
                  width: "95%",
                  mx: "auto",
                }}
              >
                <Typography variant="body1" color="text.secondary" align="center">
                  ไม่มีข้อมูลสถานี
                </Typography>
              </Paper>
            )}
              </>
            );
          })()
        ) : null}
      </AppLayout>
    </Box>
  );
};

export default TaskDetail;

