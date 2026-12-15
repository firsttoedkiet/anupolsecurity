import {
  Box,
  Typography,
  Tabs,
  Tab,
  Paper,
  CircularProgress,
  Chip,
  useMediaQuery,
  useTheme,
  Button,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Checkbox,
  FormControlLabel,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate, useSearchParams } from "react-router-dom";
import {
  useContext,
  useEffect,
  useState,
  useCallback,
  useRef,
} from "react";

import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import usergroup from "../../../assets/icon/usergroup.png";
import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";

// FullCalendar
import FullCalendar from "@fullcalendar/react";
import dayGridPlugin from "@fullcalendar/daygrid";
import timeGridPlugin from "@fullcalendar/timegrid";
import interactionPlugin from "@fullcalendar/interaction";
import thLocale from "@fullcalendar/core/locales/th";

const TaskToday = () => {
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const theme = useTheme();
  const isMobile = useMediaQuery(theme.breakpoints.down('sm'));
  const { auth, AddAlert }: any = useContext(MainContext);
  const { Get, Post, ErrorResponse } = useContext(HttpContext);
  const { getFormattedDateTime } = useContext(ToolsContext);
  
  const tokenFromUrl = searchParams.get('token');

  const [tab, setTab] = useState(0);
  const [showCalendar, setShowCalendar] = useState(false);
  const [tasks, setTasks] = useState<any[]>([]);
  const [loading, setLoading] = useState(true);
  const [actionLoading, setActionLoading] = useState<number | null>(null);
  const [selectedTasks, setSelectedTasks] = useState<Set<number>>(new Set()); // สำหรับ bulk confirm
  const [bulkLoading, setBulkLoading] = useState(false);
  const [confirmDialog, setConfirmDialog] = useState<{
    open: boolean;
    task: any | null;
    action: string;
  }>({ open: false, task: null, action: "" });

  const [calLoading, setCalLoading] = useState(false);
  const [events, setEvents] = useState<any[]>([]);
  const lastRangeRef = useRef<{ start: string; end: string } | null>(null);
  const [calendarTaskDetail, setCalendarTaskDetail] = useState<{
    open: boolean;
    task: any | null;
    loading: boolean;
  }>({ open: false, task: null, loading: false });

  const getTypeColor = (type: string) =>
    type === "รับเข้า" ? "#4caf50" : "#ff9800";
  const getTypeBackgroundColor = (type: string) =>
    type === "รับเข้า" ? "#e8f5e9" : "#fff3e0";

  const getStatusColor = (status: string) => {
    switch (status) {
      case "finished":
        return "#1b5e20";
      case "approved":
        return "#2196f3";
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
      case "finished":
        return "#d7f0dc";
      case "approved":
        return "#e8f5e9";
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
      case "finished":
        return "งานสำเร็จ";
      case "pending":
        return "รอดำเนินการ";
      case "recheck":
        return "รอตรวจสอบ";
      case "assigned":
        return "รอยืนยันงาน";
      case "confirmed":
        return "รับงานแล้ว";
      case "approved":
        return "รับงานแล้ว";
      case "cancelled":
        return "ปฏิเสธ";
      case "completed":
        return "รอเริ่มงาน";
      default:
        return "-";
    }
  };

  useEffect(() => {
    if (showCalendar) return;
    
    setLoading(true);
    const filter = tab === 0 ? 'today' : 'upcoming';
    Get(`driver/tasks/all?filter=${filter}`)
      .then((response) => {
        const items = response?.data?.data || [];
        const mapped = items.map((item: any) => ({
          routeName: item.route_name,
          time: item.time,
          id: item.detail_id,
          status: item.status,
          start_date: item.start_date,
          booking_type: item.booking_type,
          driver_started_at: item.driver_started_at,
          driver_finished_at: item.driver_finished_at,
          finish_state: item.finish_state,
          driver1_confirmed_at: item.driver1_confirmed_at,
          driver2_confirmed_at: item.driver2_confirmed_at,
          driver_start_notified_at: item.driver_start_notified_at,
          driver_finish_notified_at: item.driver_finish_notified_at,
          is_first_job_of_day: item.is_first_job_of_day || false,
          has_inspection: item.has_inspection || false,
        }));
        setTasks(mapped);
        setSelectedTasks(new Set());
      })
      .finally(() => setLoading(false));
  }, [Get, tab, showCalendar]);

  const handleSettingClick = () => navigate(GUARD_PROFILE_PATH);
  const handleTaskClick = (task: any) => {
    navigate(`/driver/task-detail/${task.id}`);
  };

  // ⚠️ โหมดทดสอบ: ใช้เฉพาะ user id 426
  // const canShowActions = auth?.user?.id === 426;
  
  // ✅ ใช้งานจริง: ถ้าต้องการใช้งานจริง ให้ comment บรรทัดด้านบนและ uncomment บรรทัดนี้
  const canShowActions = true; // ใช้กับทุก user

  const canConfirm = (task: any) => {
    return task.status === "assigned" && 
           !task.driver1_confirmed_at && 
           !task.driver2_confirmed_at;
  };
  
  const canDecline = (task: any) => {
    return task.status === "assigned" && 
           !task.driver1_confirmed_at && 
           !task.driver2_confirmed_at;
  };
  
  const canStart = (task: any) => {
    return (task.driver1_confirmed_at || task.driver2_confirmed_at) && 
           !task.driver_started_at;
  };
  
  const canFinish = (task: any) => {
    return task.driver_started_at && 
           !task.driver_finished_at;
  };

  const canStartNow = (task: any) => {
    return !!task.driver_start_notified_at;
  };

  const canFinishNow = (task: any) => {
    return !!task.driver_finish_notified_at && !!task.driver_started_at;
  };

  const getTaskStatusBadge = (task: any) => {
    // ลูกค้ากดจบงานแล้ว
    if (task.status === "finished") {
      return { label: "งานสำเร็จ", color: "success" };
    }

    // คนขับกดจบงานแล้ว (driver_finished_at มีค่า)
    if (task.driver_finished_at) {
      return { label: "พขร.จบงานแล้ว", color: "success" };
    }

    // คนขับเริ่มงานแล้ว
    if (task.driver_started_at) {
      return { label: "เริ่มงานแล้ว", color: "info" };
    }
    // if (task.driver1_confirmed_at || task.driver2_confirmed_at) {
    //   return { label: "รับงานแล้ว", color: "warning" };
    // }
    // if (task.status === "assigned") {
    //   return { label: "รอรับงาน", color: "error" };
    // }
    return null;
  };

  const handleBulkConfirm = async () => {
    if (selectedTasks.size === 0) {
      AddAlert?.("กรุณาเลือกงานที่ต้องการรับ", "warning");
      return;
    }

    setBulkLoading(true);
    try {
      const detailIds = Array.from(selectedTasks);
      const payload: any = { detail_ids: detailIds };
      if (tokenFromUrl) {
        payload.token = tokenFromUrl;
      }

      const endpointWithToken = tokenFromUrl 
        ? `driver/tasks/bulk/confirm?token=${encodeURIComponent(tokenFromUrl)}`
        : `driver/tasks/bulk/confirm`;

      await Post(endpointWithToken, payload);
      AddAlert?.("ยืนยันรับงานสำเร็จ", "success");
      
      const filter = tab === 0 ? 'today' : 'upcoming';
      const response = await Get(`driver/tasks/all?filter=${filter}`);
      const items = response?.data?.data || [];
      const mapped = items.map((item: any) => ({
        routeName: item.route_name,
        time: item.time,
        id: item.detail_id,
        status: item.status,
        start_date: item.start_date,
        booking_type: item.booking_type,
        driver_started_at: item.driver_started_at,
        driver_finished_at: item.driver_finished_at,
        driver1_confirmed_at: item.driver1_confirmed_at,
        driver2_confirmed_at: item.driver2_confirmed_at,
        is_first_job_of_day: item.is_first_job_of_day || false,
        has_inspection: item.has_inspection || false,
      }));
      setTasks(mapped);
      setSelectedTasks(new Set());
    } catch (error) {
      const message = ErrorResponse?.(error) || "เกิดข้อผิดพลาด";
      AddAlert?.(message, "error");
    } finally {
      setBulkLoading(false);
    }
  };

  const handleToggleSelect = (taskId: number) => {
    const newSelected = new Set(selectedTasks);
    if (newSelected.has(taskId)) {
      newSelected.delete(taskId);
    } else {
      newSelected.add(taskId);
    }
    setSelectedTasks(newSelected);
  };

  const handleSelectAll = () => {
    const canConfirmTasks = tasks.filter(t => canConfirm(t));
    if (canConfirmTasks.length === 0) return;
    
    const allSelected = canConfirmTasks.every(t => selectedTasks.has(t.id));
    if (allSelected) {
      setSelectedTasks(new Set());
    } else {
      setSelectedTasks(new Set(canConfirmTasks.map(t => t.id)));
    }
  };

  const handleActionClick = (task: any, action: string) => {
    if (action === "start" && task.is_first_job_of_day && !task.has_inspection) {
      const readinessUrl = tokenFromUrl 
        ? `/driver/readiness/${task.id}?token=${encodeURIComponent(tokenFromUrl)}`
        : `/driver/readiness/${task.id}`;
      
      navigate(readinessUrl);
      return;
    }
    
    setConfirmDialog({ open: true, task, action });
  };

  const handleConfirmAction = async () => {
    const { task, action } = confirmDialog;
    if (!task) return;

    setActionLoading(task.id);
    try {
      let endpoint = "";
      let successMessage = "";

      switch (action) {
        case "confirm":
          endpoint = `driver/tasks/${task.id}/confirm`;
          successMessage = "ยืนยันรับงานสำเร็จ";
          break;
        case "decline":
          endpoint = `driver/tasks/${task.id}/decline`;
          successMessage = "ปฏิเสธงานสำเร็จ";
          break;
        case "start":
          endpoint = `driver/tasks/${task.id}/start`;
          successMessage = "เริ่มงานสำเร็จ";
          break;
        case "finish":
          endpoint = `driver/tasks/${task.id}/finish`;
          successMessage = "จบงานสำเร็จ";
          break;
        default:
          return;
      }

      const payload: any = {};
      if (tokenFromUrl) {
        payload.token = tokenFromUrl;
      }
      
      const endpointWithToken = tokenFromUrl 
        ? `${endpoint}?token=${encodeURIComponent(tokenFromUrl)}`
        : endpoint;
      
      try {
        await Post(endpointWithToken, payload);
        AddAlert?.(successMessage, "success");
      } catch (error: any) {
        if (error?.response?.data?.requires_inspection) {
          const inspectionUrl = error.response.data.inspection_url || 
            (tokenFromUrl 
              ? `/driver/readiness/${task.id}?token=${encodeURIComponent(tokenFromUrl)}`
              : `/driver/readiness/${task.id}`);
          navigate(inspectionUrl);
          setConfirmDialog({ open: false, task: null, action: "" });
          setActionLoading(null);
          return;
        }
        throw error;
      }
      
      const filter = tab === 0 ? 'today' : 'upcoming';
      const response = await Get(`driver/tasks/all?filter=${filter}`);
      const items = response?.data?.data || [];
      const mapped = items.map((item: any) => ({
        routeName: item.route_name,
        time: item.time,
        id: item.detail_id,
        status: item.status,
        start_date: item.start_date,
        booking_type: item.booking_type,
        driver_started_at: item.driver_started_at,
        driver_finished_at: item.driver_finished_at,
        driver1_confirmed_at: item.driver1_confirmed_at,
        driver2_confirmed_at: item.driver2_confirmed_at,
        driver_start_notified_at: item.driver_start_notified_at,
        driver_finish_notified_at: item.driver_finish_notified_at,
        is_first_job_of_day: item.is_first_job_of_day || false,
        has_inspection: item.has_inspection || false,
      }));
      setTasks(mapped);
      setSelectedTasks(new Set());
      
      setConfirmDialog({ open: false, task: null, action: "" });
      
      // ถ้า calendar task detail dialog เปิดอยู่ ให้ refresh ข้อมูล
      if (calendarTaskDetail.open && calendarTaskDetail.task && calendarTaskDetail.task.id === task.id) {
        try {
          const detailResponse = await Get(`driver/tasks/${task.id}`);
          if (detailResponse?.data?.success && detailResponse.data.data) {
            const taskData = detailResponse.data.data;
            const updatedTask = {
              routeName: taskData.route_name || taskData.route_code || "ไม่ระบุ",
              routeCode: taskData.route_code || "",
              time: taskData.time || "",
              id: taskData.id || task.id,
              status: taskData.status || "",
              start_date: taskData.date || taskData.start_date || "",
              booking_type: taskData.booking_type || "",
              driver_started_at: taskData.driver_started_at || null,
              driver_finished_at: taskData.driver_finished_at || null,
              finish_state: taskData.finish_state || null,
              driver1_confirmed_at: taskData.driver1_confirmed_at || null,
              driver2_confirmed_at: taskData.driver2_confirmed_at || null,
              driver_start_notified_at: taskData.driver_start_notified_at || null,
              driver_finish_notified_at: taskData.driver_finish_notified_at || null,
              is_first_job_of_day: taskData.is_first_job_of_day || false,
              has_inspection: taskData.has_inspection || false,
              stations: taskData.stations || [],
              total_employees: taskData.total_employees || 0,
            };
            setCalendarTaskDetail({ open: true, task: updatedTask, loading: false });
          }
        } catch (err) {
          console.error("Failed to refresh calendar task detail:", err);
        }
      }
      
      // Refresh calendar events ถ้าแสดงปฏิทินอยู่
      if (showCalendar && lastRangeRef.current) {
        fetchCalendar(lastRangeRef.current.start, lastRangeRef.current.end);
      }
    } catch (error) {
      const message = ErrorResponse?.(error) || "เกิดข้อผิดพลาด";
      AddAlert?.(message, "error");
    } finally {
      setActionLoading(null);
    }
  };

  const handleCancelAction = () => {
    setConfirmDialog({ open: false, task: null, action: "" });
  };

  const getActionLabel = (action: string) => {
    switch (action) {
      case "confirm":
        return "ยืนยันรับงาน";
      case "decline":
        return "ปฏิเสธงาน";
      case "start":
        return "เริ่มงาน";
      case "finish":
        return "จบงาน";
      default:
        return "";
    }
  };

  // ---- ปฏิทิน ----
  const fetchCalendar = useCallback(
    async (startStr: string, endStr: string) => {
      setCalLoading(true);
      try {
        const res = await Get(
          `driver/tasks/calendar?start=${startStr}&end=${endStr}`
        );
        const items = Array.isArray(res?.data?.data) ? res.data.data : [];
        const mapped = items.map((it: any) => {
          const extendedProps = it.extendedProps || {};
          const routeName = extendedProps.route_name || it.route_name || (it.title ? it.title.split(' (')[0] : "งาน");
          const bookingType = extendedProps.booking_type || it.booking_type || "";
          const status = extendedProps.status || it.status || "";
          
          return {
            id: String(it.id),
            title: it.title || routeName,
            start: it.start,
            end: it.end || it.start,
            extendedProps: {
              status: status,
              booking_type: bookingType,
              route_name: routeName,
              time: extendedProps.time || it.time || "",
            },
          };
        });
        setEvents(mapped);
      } catch (e) {
        console.error("โหลดปฏิทินล้มเหลว", e);
        setEvents([]);
      } finally {
        setCalLoading(false);
      }
    },
    [Get]
  );

  const handleDatesSet = useCallback(
    (arg: any) => {
      const startStr = arg.startStr.slice(0, 10);
      const endStr = arg.endStr.slice(0, 10);

      if (
        lastRangeRef.current &&
        lastRangeRef.current.start === startStr &&
        lastRangeRef.current.end === endStr
      ) {
        return;
      }
      lastRangeRef.current = { start: startStr, end: endStr };
      fetchCalendar(startStr, endStr);
    },
    [fetchCalendar]
  );

  const handleEventClick = async (clickInfo: any) => {
    const id = clickInfo?.event?.id;
    
    if (id) {
      setCalendarTaskDetail({ open: true, task: null, loading: true });
      try {
        const response = await Get(`driver/tasks/${id}`);
        if (response?.data?.success && response.data.data) {
          const taskData = response.data.data;
          const mapped = {
            routeName: taskData.route_name || taskData.route_code || "ไม่ระบุ",
            routeCode: taskData.route_code || "",
            time: taskData.time || "",
            id: taskData.id || id,
            status: taskData.status || "",
            start_date: taskData.date || taskData.start_date || "",
            booking_type: taskData.booking_type || "",
            driver_started_at: taskData.driver_started_at || null,
            driver_finished_at: taskData.driver_finished_at || null,
            finish_state: taskData.finish_state || null,
            driver1_confirmed_at: taskData.driver1_confirmed_at || null,
            driver2_confirmed_at: taskData.driver2_confirmed_at || null,
            driver_start_notified_at: taskData.driver_start_notified_at || null,
            driver_finish_notified_at: taskData.driver_finish_notified_at || null,
            is_first_job_of_day: taskData.is_first_job_of_day || false,
            has_inspection: taskData.has_inspection || false,
            stations: taskData.stations || [],
            total_employees: taskData.total_employees || 0,
          };
          
          setCalendarTaskDetail({ open: true, task: mapped, loading: false });
        } else {
          AddAlert?.("ไม่พบข้อมูลงาน", "error");
          setCalendarTaskDetail({ open: false, task: null, loading: false });
        }
      } catch (error) {
        console.error("Failed to fetch task detail:", error);
        const message = ErrorResponse?.(error) || "เกิดข้อผิดพลาดในการโหลดข้อมูล";
        AddAlert?.(message, "error");
        setCalendarTaskDetail({ open: false, task: null, loading: false });
      }
    }
  };

  return (
    <Box sx={{ bgcolor: "#f3f3f3", minHeight: "100vh", pb: 10 }}>
      <AppLayout
        showHeader={true}
        showSetting={true}
        showBackButton={true}
        showLogo={false}
        onSettingClick={handleSettingClick}
        containerSx={{ pt: 0 }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          greeting="สวัสดี"
          showEdit={true}
          containerSx={{ mt: 2, mb: 1 }}
        />

        {/* เวลาปัจจุบัน และ ปุ่มแสดงปฏิทิน */}
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "space-between",
            alignItems: "center",
            px: 2,
            mt: 5,
          }}
        >
          {/* ปุ่มแสดงปฏิทิน */}
          <Box sx={{ flex: 1, display: "flex", justifyContent: "left" }}>
            <Button
              variant={showCalendar ? "contained" : "outlined"}
              size="small"
              startIcon={<Icon.CalendarToday />}
              onClick={() => setShowCalendar(!showCalendar)}
              sx={{ fontSize: 12 }}
            >
              {showCalendar ? "ซ่อนปฏิทิน" : "แสดงปฏิทิน"}
            </Button>
          </Box>
          {/* เวลาปัจจุบัน */}
          <Typography sx={{ fontSize: 12, color: "#444" }}>
            {getFormattedDateTime()}
          </Typography>
        </Box>

        {/* แท็บ */}
        <Paper
          sx={{
            mt: 2,
            borderRadius: "20px",
            p: 1,
            border: "1px solid #ccc",
            maxWidth: 500,
            width: "95%",
            mx: "auto",
            minHeight: "50vh",
          }}
        >

          {/* แสดงปฏิทินหรือรายการงาน */}
          {showCalendar ? (
            <Box sx={{ p: 1, pb: 2 }}>
              {calLoading && (
                <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                  <CircularProgress size={20} />
                </Box>
              )}

              <Box
                sx={{
                  "& .fc-header-toolbar": {
                    flexDirection: isMobile ? "column" : "row",
                    gap: isMobile ? 1 : 0,
                    "& .fc-toolbar-chunk": {
                      display: "flex",
                      justifyContent: "center",
                      alignItems: "center",
                      gap: isMobile ? 0.5 : 1,
                      "& button": {
                        fontSize: isMobile ? "0.875rem" : "1rem",
                        padding: isMobile ? "6px 8px" : "8px 12px",
                        minWidth: isMobile ? "36px" : "auto",
                      },
                    },
                    "& .fc-toolbar-chunk:first-of-type": {
                      order: isMobile ? 2 : 1,
                    },
                    "& .fc-toolbar-chunk:nth-of-type(2)": {
                      order: isMobile ? 1 : 2,
                      width: isMobile ? "100%" : "auto",
                      "& .fc-toolbar-title": {
                        fontSize: isMobile ? "0.9rem" : "1.25rem",
                      },
                    },
                    "& .fc-toolbar-chunk:last-of-type": {
                      order: isMobile ? 3 : 3,
                      flexWrap: isMobile ? "wrap" : "nowrap",
                      justifyContent: "center",
                      "& button": {
                        fontSize: isMobile ? "0.75rem" : "0.875rem",
                        padding: isMobile ? "4px 6px" : "6px 10px",
                        minWidth: isMobile ? "60px" : "auto",
                        margin: isMobile ? "2px" : "0 2px",
                      },
                    },
                  },
                }}
              >
                <FullCalendar
                  locales={[thLocale]}
                  locale="th"
                  plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin]}
                  initialView="dayGridMonth"
                  headerToolbar={{
                    left: "prev,next",
                    center: "title",
                    right: isMobile 
                      ? "dayGridMonth,timeGridWeek" 
                      : "dayGridMonth,timeGridWeek,timeGridDay",
                  }}
                eventTimeFormat={{
                  hour: "2-digit",
                  minute: "2-digit",
                  hour12: false,
                }}
                eventContent={(arg) => {
                  const hasTime = !!arg.timeText;
                  const time = hasTime
                    ? arg.timeText.replace(":", ".") + " น."
                    : "";

                  const rawRoute =
                    arg.event.extendedProps?.route_name ||
                    arg.event.title ||
                    "งาน";
                  const route = rawRoute.replace(/\s*\([^)]*\)\s*$/, ""); // ตัด ( ... ) ท้ายทิ้ง

                  const type = arg.event.extendedProps?.booking_type || "";

                  const typeHTML = type
                    ? ` <span class="fc-type">(${type})</span>`
                    : "";

                  return {
                    html: `
                      <div class="fc-item fc-ellipsis">
                        <b>${time}</b> ${route}${typeHTML}
                      </div>
                    `,
                  };
                }}
                eventDidMount={(info) => {
                  const d = info.event.start;
                  const time = d
                    ? `${String(d.getHours()).padStart(2, "0")}.${String(
                        d.getMinutes()
                      ).padStart(2, "0")} น.`
                    : "";

                  const rawRoute =
                    info.event.extendedProps?.route_name ||
                    info.event.title ||
                    "งาน";
                  const route = rawRoute.replace(/\s*\([^)]*\)\s*$/, "");
                  const type = info.event.extendedProps?.booking_type || "";
                  const status = info.event.extendedProps?.status || "";

                  const parts = [];
                  if (time) parts.push(time);
                  parts.push(type ? `${route} (${type})` : route);
                  if (status) parts.push(`[${status}]`);

                  info.el.setAttribute("title", parts.join(" | "));
                }}
                height="auto"
                events={events}
                datesSet={handleDatesSet}
                eventClick={handleEventClick}
                dayMaxEvents={2}
                nowIndicator={true}
              />
              </Box>
            </Box>
          ) : (
            /* รายการงาน */
            <>
              <Tabs
                value={tab}
                onChange={(_, v) => setTab(v)}
                variant="fullWidth"
                textColor="primary"
                indicatorColor="primary"
                sx={{ mb: 1 }}
              >
                <Tab label="งานวันนี้" />
                <Tab label="งานล่วงหน้า" />
              </Tabs>

              {canShowActions && tasks.some(t => canConfirm(t)) && (
                <Box sx={{ px: 2, py: 1, display: 'flex', alignItems: 'center', gap: 1, borderBottom: 1, borderColor: 'divider' }}>
                  <FormControlLabel
                    control={
                      <Checkbox
                        checked={tasks.filter(t => canConfirm(t)).every(t => selectedTasks.has(t.id)) && tasks.filter(t => canConfirm(t)).length > 0}
                        indeterminate={tasks.filter(t => canConfirm(t)).some(t => selectedTasks.has(t.id)) && !tasks.filter(t => canConfirm(t)).every(t => selectedTasks.has(t.id))}
                        onChange={handleSelectAll}
                        size="small"
                      />
                    }
                    label="เลือกทั้งหมด"
                    sx={{ flex: 1 }}
                  />
                  {selectedTasks.size > 0 && (
                    <Button
                      variant="contained"
                      color="primary"
                      size="small"
                      disabled={bulkLoading}
                      onClick={handleBulkConfirm}
                      sx={{ fontSize: 12 }}
                    >
                      {bulkLoading ? (
                        <CircularProgress size={16} />
                      ) : (
                        `รับงานที่เลือก (${selectedTasks.size})`
                      )}
                    </Button>
                  )}
                </Box>
              )}

              {loading ? (
                <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
                  <CircularProgress />
                </Box>
              ) : tasks.length === 0 ? (
                <Typography align="center" sx={{ py: 3, color: "#888" }}>
                  {tab === 0 ? "วันนี้ไม่มีงานที่ต้องรับผิดชอบ" : "ไม่มีงานล่วงหน้า"}
                </Typography>
              ) : (
                tasks.map((booking, i) => {
                  const statusBadge = getTaskStatusBadge(booking);
                  const isSelected = selectedTasks.has(booking.id);
                  
                  return (
                  <Box key={i}>
                    <Box
                      sx={{
                        display: "flex",
                        flexDirection: "column",
                        px: 2,
                        py: 1.5,
                        borderBottom:
                          i !== tasks.length - 1 ? "2px solid #eee" : "none",
                        mb: 1,
                        bgcolor: isSelected ? '#e3f2fd' : 'transparent',
                      }}
                    >
                      {/* ส่วนบน: ข้อมูลงาน */}
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 1,
                          width: "100%",
                        }}
                      >
                        {canShowActions && canConfirm(booking) && (
                          <Checkbox
                            checked={isSelected}
                            onChange={() => {
                              handleToggleSelect(booking.id);
                            }}
                            size="small"
                            sx={{ mr: 1 }}
                          />
                        )}
                        
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "center",
                            gap: 1,
                            flex: 1,
                          }}
                        >
                          <Box
                            component="img"
                            src={usergroup}
                            alt="bus"
                            sx={{ width: 24, height: 24 }}
                          />
                          <Box sx={{ flex: 1 }}>
                            <Box
                              sx={{
                                display: "flex",
                                alignItems: "center",
                                flexWrap: "wrap",
                                gap: 1,
                              }}
                            >
                              <Typography fontSize={15} sx={{ fontWeight: "bold" }}>
                                {booking.routeName}
                              </Typography>
                              {booking.booking_type && (
                                <Chip
                                  label={booking.booking_type}
                                  size="small"
                                  sx={{
                                    bgcolor: getTypeBackgroundColor(
                                      booking.booking_type
                                    ),
                                    color: getTypeColor(booking.booking_type),
                                    fontSize: 12,
                                    height: 22,
                                  }}
                                />
                              )}
                              {/* Status Label หรือ Status Badge - แสดงในตำแหน่งเดียวกัน */}
                              {statusBadge ? (
                                // ถ้ามี statusBadge (เริ่มงานแล้วหรือจบงานแล้ว) ให้แสดง statusBadge
                                <Chip
                                  label={statusBadge.label}
                                  size="small"
                                  color={statusBadge.color as any}
                                  sx={{
                                    fontSize: 12,
                                    height: 22,
                                  }}
                                />
                              ) : (
                                // ถ้าไม่มี statusBadge ให้แสดง getStatusLabel ตามปกติ
                                <Chip
                                  label={getStatusLabel(booking.status)}
                                  size="small"
                                  sx={{
                                    bgcolor: getStatusBackgroundColor(booking.status),
                                    color: getStatusColor(booking.status),
                                    fontSize: 12,
                                    height: 22,
                                  }}
                                />
                              )}
                            </Box>
                          </Box>
                        </Box>
                        <Box
                          sx={{
                            display: "flex",
                            flexDirection: "column",
                            alignItems: "flex-end",
                            flexShrink: 0,
                            gap: 0.5,
                          }}
                        >
                          {/* แสดงวันที่ถ้าไม่ใช่วันนี้ */}
                          {booking.start_date && tab === 1 && (
                            <Chip
                              label={new Date(booking.start_date).toLocaleDateString('th-TH', { 
                                day: 'numeric', 
                                month: 'short',
                                year: 'numeric' 
                              })}
                              size="small"
                              sx={{
                                fontSize: 11,
                                height: 20,
                              }}
                            />
                          )}
                          <Typography
                            sx={{
                              fontSize: "12px",
                              color: "#1976d2",
                              fontWeight: "bold",
                            }}
                          >
                            {booking.time}
                          </Typography>
                        </Box>
                      </Box>

                      {/* ส่วนล่าง: ปุ่ม action และปุ่มดูรายละเอียด */}
                      <Box
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          alignItems: "center",
                          gap: 1,
                          mt: 1.5,
                          flexWrap: "wrap",
                        }}
                      >
                        {/* ปุ่ม action ด้านซ้าย */}
                        {canShowActions && (
                          <Box
                            sx={{
                              display: "flex",
                              gap: 1,
                              flexWrap: "wrap",
                              flex: 1,
                            }}
                          >
                            {canConfirm(booking) && (
                              <Button
                                variant="contained"
                                color="primary"
                                size="small"
                                disabled={actionLoading === booking.id}
                                onClick={() => handleActionClick(booking, "confirm")}
                                sx={{ fontSize: 12, minWidth: 100 }}
                              >
                                {actionLoading === booking.id ? (
                                  <CircularProgress size={16} />
                                ) : (
                                  "ยืนยันรับงาน"
                                )}
                              </Button>
                            )}
                            {canDecline(booking) && (
                              <Button
                                variant="outlined"
                                color="error"
                                size="small"
                                disabled={actionLoading === booking.id}
                                onClick={() => handleActionClick(booking, "decline")}
                                sx={{ fontSize: 12, minWidth: 100 }}
                              >
                                ปฏิเสธงาน
                              </Button>
                            )}
                            {canStart(booking) && (
                              <Button
                                variant="contained"
                                color="success"
                                size="small"
                                disabled={actionLoading === booking.id || !canStartNow(booking)}
                                onClick={() => handleActionClick(booking, "start")}
                                sx={{ fontSize: 12, minWidth: 100 }}
                                title={!canStartNow(booking) ? "ยังไม่ถึงเวลาเริ่มงาน" : ""}
                              >
                                {actionLoading === booking.id ? (
                                  <CircularProgress size={16} />
                                ) : (
                                  "เริ่มงาน"
                                )}
                              </Button>
                            )}
                            {canFinish(booking) && (
                              <Button
                                variant="contained"
                                color="warning"
                                size="small"
                                disabled={actionLoading === booking.id || !canFinishNow(booking)}
                                onClick={() => handleActionClick(booking, "finish")}
                                sx={{ fontSize: 12, minWidth: 100 }}
                                title={!canFinishNow(booking) ? "ยังไม่ถึงเวลาจบงาน" : ""}
                              >
                                {actionLoading === booking.id ? (
                                  <CircularProgress size={16} />
                                ) : (
                                  "จบงาน"
                                )}
                              </Button>
                            )}
                          </Box>
                        )}
                        
                        {/* ปุ่มดูรายละเอียด ด้านขวา */}
                        <Button
                          variant="outlined"
                          size="small"
                          // endIcon={<Icon.KeyboardArrowRight />}
                          onClick={() => handleTaskClick(booking)}
                          sx={{ 
                            fontSize: 12,
                            minWidth: 80,
                            ml: canShowActions ? 'auto' : 0,
                          }}
                        >
                          ดูรายละเอียด
                        </Button>
                      </Box>
                    </Box>
                  </Box>
                  );
                })
              )}
            </>
          )}
        </Paper>

        {/* Confirm Dialog */}
        <Dialog
          open={confirmDialog.open}
          onClose={handleCancelAction}
          maxWidth="sm"
          fullWidth
        >
          <DialogTitle>
            ยืนยัน{getActionLabel(confirmDialog.action)}
          </DialogTitle>
          <DialogContent>
            <Typography>
              คุณต้องการ{getActionLabel(confirmDialog.action)}งานนี้หรือไม่?
              {confirmDialog.task && (
                <>
                  <br />
                  <strong>{confirmDialog.task.routeName}</strong>
                  <br />
                  เวลา: {confirmDialog.task.time}
                  <br />
                  ประเภท: {confirmDialog.task.booking_type}
                </>
              )}
            </Typography>
          </DialogContent>
          <DialogActions>
            <Button onClick={handleCancelAction} color="inherit">
              ยกเลิก
            </Button>
            <Button
              onClick={handleConfirmAction}
              color="primary"
              variant="contained"
              disabled={actionLoading !== null}
            >
              ยืนยัน
            </Button>
          </DialogActions>
        </Dialog>

        {/* Calendar Task Detail Dialog */}
        <Dialog
          open={calendarTaskDetail.open}
          onClose={() => setCalendarTaskDetail({ open: false, task: null, loading: false })}
          maxWidth="sm"
          fullWidth
        >
          <DialogTitle>
            รายละเอียดงาน
          </DialogTitle>
          <DialogContent>
            {calendarTaskDetail.loading ? (
              <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
                <CircularProgress />
              </Box>
            ) : calendarTaskDetail.task ? (
              <Box>
                <Box sx={{ mb: 2 }}>
                  <Typography variant="h6" sx={{ fontWeight: "bold", mb: 1 }}>
                    {calendarTaskDetail.task.routeCode && `${calendarTaskDetail.task.routeCode} - `}
                    {calendarTaskDetail.task.routeName}
                  </Typography>
                  {calendarTaskDetail.task.start_date && (
                    <Typography variant="body2" color="text.secondary" sx={{ mb: 1 }}>
                      {new Date(calendarTaskDetail.task.start_date).toLocaleDateString('th-TH', {
                        weekday: 'long',
                        year: 'numeric',
                        month: 'long',
                        day: 'numeric'
                      })}
                    </Typography>
                  )}
                  <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mb: 2 }}>
                    {calendarTaskDetail.task.booking_type && (
                      <Chip
                        label={calendarTaskDetail.task.booking_type}
                        size="small"
                        sx={{
                          bgcolor: getTypeBackgroundColor(calendarTaskDetail.task.booking_type),
                          color: getTypeColor(calendarTaskDetail.task.booking_type),
                        }}
                      />
                    )}
                    {getTaskStatusBadge(calendarTaskDetail.task) ? (
                      <Chip
                        label={getTaskStatusBadge(calendarTaskDetail.task)?.label}
                        size="small"
                        color={getTaskStatusBadge(calendarTaskDetail.task)?.color as any}
                      />
                    ) : (
                      <Chip
                        label={getStatusLabel(calendarTaskDetail.task.status)}
                        size="small"
                        sx={{
                          bgcolor: getStatusBackgroundColor(calendarTaskDetail.task.status),
                          color: getStatusColor(calendarTaskDetail.task.status),
                        }}
                      />
                    )}
                  </Box>
                  {calendarTaskDetail.task.time && (
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1 }}>
                      <Icon.AccessTime sx={{ color: "text.secondary" }} />
                      <Typography variant="body1">
                        เวลา: {calendarTaskDetail.task.time}
                      </Typography>
                    </Box>
                  )}
                  {calendarTaskDetail.task.total_employees !== undefined && (
                    <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                      <Icon.People sx={{ color: "text.secondary" }} />
                      <Typography variant="body1">
                        จำนวนพนักงานทั้งหมด: {calendarTaskDetail.task.total_employees} คน
                      </Typography>
                    </Box>
                  )}
                </Box>

                {/* ปุ่ม Action */}
                {canShowActions && (
                  <Box sx={{ display: "flex", flexDirection: "column", gap: 1, mt: 2 }}>
                    {canConfirm(calendarTaskDetail.task) && (
                      <Button
                        variant="contained"
                        color="primary"
                        fullWidth
                        disabled={actionLoading === calendarTaskDetail.task.id}
                        onClick={() => handleActionClick(calendarTaskDetail.task, "confirm")}
                      >
                        {actionLoading === calendarTaskDetail.task.id ? (
                          <CircularProgress size={20} />
                        ) : (
                          "ยืนยันรับงาน"
                        )}
                      </Button>
                    )}
                    {canDecline(calendarTaskDetail.task) && (
                      <Button
                        variant="outlined"
                        color="error"
                        fullWidth
                        disabled={actionLoading === calendarTaskDetail.task.id}
                        onClick={() => handleActionClick(calendarTaskDetail.task, "decline")}
                      >
                        ปฏิเสธงาน
                      </Button>
                    )}
                    {canStart(calendarTaskDetail.task) && (
                      <Button
                        variant="contained"
                        color="success"
                        fullWidth
                        disabled={actionLoading === calendarTaskDetail.task.id || !canStartNow(calendarTaskDetail.task)}
                        onClick={() => handleActionClick(calendarTaskDetail.task, "start")}
                        title={!canStartNow(calendarTaskDetail.task) ? "ยังไม่ถึงเวลาเริ่มงาน" : ""}
                      >
                        {actionLoading === calendarTaskDetail.task.id ? (
                          <CircularProgress size={20} />
                        ) : (
                          "เริ่มงาน"
                        )}
                      </Button>
                    )}
                    {canFinish(calendarTaskDetail.task) && (
                      <Button
                        variant="contained"
                        color="warning"
                        fullWidth
                        disabled={actionLoading === calendarTaskDetail.task.id || !canFinishNow(calendarTaskDetail.task)}
                        onClick={() => handleActionClick(calendarTaskDetail.task, "finish")}
                        title={!canFinishNow(calendarTaskDetail.task) ? "ยังไม่ถึงเวลาจบงาน" : ""}
                      >
                        {actionLoading === calendarTaskDetail.task.id ? (
                          <CircularProgress size={20} />
                        ) : (
                          "จบงาน"
                        )}
                      </Button>
                    )}
                  </Box>
                )}
              </Box>
            ) : (
              <Typography color="error" align="center">
                ไม่พบข้อมูลงาน
              </Typography>
            )}
          </DialogContent>
          <DialogActions sx={{ px: 2, pb: 2, gap: 1 }}>
            <Button
              onClick={() => {
                setCalendarTaskDetail({ open: false, task: null, loading: false });
                if (calendarTaskDetail.task) {
                  navigate(`/driver/task-detail/${calendarTaskDetail.task.id}`);
                }
              }}
              variant="outlined"
              color="primary"
              sx={{ 
                minWidth: 150,
                borderWidth: 2,
                '&:hover': {
                  borderWidth: 2,
                }
              }}
            >
              ดูรายละเอียดเพิ่มเติม
            </Button>
            <Button
              onClick={() => setCalendarTaskDetail({ open: false, task: null, loading: false })}
              variant="outlined"
              color="error"
              sx={{ 
                minWidth: 100,
                borderWidth: 2,
                '&:hover': {
                  borderWidth: 2,
                  backgroundColor: 'error.light',
                  color: 'error.dark',
                }
              }}
            >
              ปิด
            </Button>
          </DialogActions>
        </Dialog>
      </AppLayout>
    </Box>
  );
};

export default TaskToday;
