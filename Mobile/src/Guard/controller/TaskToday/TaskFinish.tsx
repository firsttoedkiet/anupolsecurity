import {
  Box,
  Typography,
  Paper,
  Chip,
  CircularProgress,
  Tabs,
  Tab,
  Button,
  useMediaQuery,
  useTheme,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { useState, useEffect, useContext, useCallback, useRef } from "react";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import usergroup from "../../../assets/icon/usergroup.png";
import taskClose from "../../../assets/icon/taskClose.png";
import taskPending from "../../../assets/icon/taskPending.png";
import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import FullCalendar from "@fullcalendar/react";
import dayGridPlugin from "@fullcalendar/daygrid";
import timeGridPlugin from "@fullcalendar/timegrid";
import interactionPlugin from "@fullcalendar/interaction";
import thLocale from "@fullcalendar/core/locales/th";

type FinishedTask = {
  id: number;
  route: string;
  route_id?: number | string;
  time: string;
  status: string;
  start_date?: string | null;
  driver_finished_at?: string | null;
  booking_type?: string | null;
};

const TaskFinish = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isMobile = useMediaQuery(theme.breakpoints.down("sm"));
  const { auth, AddAlert } = useContext(MainContext) as {
    auth?: { user?: { profile_image?: string; name?: string } };
    AddAlert?: (message: string, severity?: "success" | "error" | "warning" | "info") => void;
  };
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { getFormattedDateTime } = useContext(ToolsContext);

  const [loading, setLoading] = useState(true);
  const [tab, setTab] = useState(0); // 0 = today, 1 = past
  const [showCalendar, setShowCalendar] = useState(false);
  const [completedTasks, setCompletedTasks] = useState<FinishedTask[]>([]);
  const [calLoading, setCalLoading] = useState(false);
  const [events, setEvents] = useState<
    Array<{
      id: string;
      title: string;
      start: string | null;
      end: string | null;
      extendedProps: {
        booking_type?: string;
        status?: string;
        route_name?: string;
        time?: string;
      };
    }>
  >([]);
  const lastRangeRef = useRef<{ start: string; end: string } | null>(null);
  const [calendarTaskDetail, setCalendarTaskDetail] = useState<{
    open: boolean;
    task: {
      routeName: string;
      routeCode: string;
      time: string;
      id: string | number;
      status: string;
      start_date: string;
      booking_type: string;
      driver_started_at?: string | null;
      driver_finished_at?: string | null;
      driver1_confirmed_at?: string | null;
      driver2_confirmed_at?: string | null;
      driver_start_notified_at?: string | null;
      driver_finish_notified_at?: string | null;
      stations?: Array<{
        station?: string;
        time?: string | null;
        employees?: string[];
      }>;
      total_employees?: number;
    } | null;
    loading: boolean;
  }>({ open: false, task: null, loading: false });

  const fetchFinishedTasks = useCallback(async () => {
    setLoading(true);
    try {
      const filter = tab === 0 ? "today" : "past";
      const res = await Get(`driver/tasks/finished?filter=${filter}`);
      const items = (res?.data?.data || []) as Array<{
        detail_id?: number;
        route_name?: string;
        route_code?: string;
        route_id?: number | string;
        time?: string;
        status?: string;
        start_date?: string;
        booking_type?: string;
        driver_finished_at?: string | null;
      }>;
      const mapped: FinishedTask[] = items.map((item) => ({
        id: item.detail_id,
        route: item.route_name || item.route_code || "-",
        route_id: item.route_id,
        time: item.time ? `${item.time} น.` : "-",
        status: item.status || "-",
        start_date: item.start_date,
        driver_finished_at: item.driver_finished_at,
        booking_type: item.booking_type,
      }));
      setCompletedTasks(mapped);
    } catch (error) {
      const message = ErrorResponse?.(error) || "โหลดข้อมูลงานที่ปิดแล้วไม่สำเร็จ";
      AddAlert?.(message, "error");
      setCompletedTasks([]);
    } finally {
      setLoading(false);
    }
  }, [AddAlert, ErrorResponse, Get, tab]);

  useEffect(() => {
    fetchFinishedTasks();
  }, [fetchFinishedTasks]);

  const fetchCalendar = useCallback(
    async (startStr: string, endStr: string) => {
      setCalLoading(true);
      try {
        const res = await Get(
          `driver/tasks/finished/calendar?start=${startStr}&end=${endStr}`
        );
        const items = Array.isArray(res?.data?.data) ? res.data.data : [];
        const mapped = items.map((it: {
          id?: string | number;
          detail_id?: string | number;
          route_name?: string;
          route_code?: string;
          title?: string;
          start?: string;
          end?: string;
          booking_type?: string;
          status?: string;
          time?: string;
          route_id?: string | number;
          extendedProps?: {
            booking_type?: string;
            status?: string;
            route_name?: string;
            route_id?: string | number;
            time?: string;
          };
        }) => {
          const extendedProps = it.extendedProps || {};
          const routeName =
            extendedProps.route_name ||
            it.route_name ||
            (it.title ? it.title.split(" (")[0] : "งาน");
          const bookingType =
            extendedProps.booking_type || it.booking_type || "";
          const status = extendedProps.status || it.status || "";

          // ใช้ start/end จาก API โดยตรง ถ้าไม่มี ค่อย fallback
          const startValue = it.start || null;
          const endValue = it.end || it.start || null;
          const timeVal = extendedProps.time || it.time || "";

          return {
            id: String(it.id ?? it.detail_id),
            title: it.title || routeName,
            start: startValue,
            end: endValue,
            extendedProps: {
              status: status,
              booking_type: bookingType,
              route_name: routeName,
              route_id: extendedProps.route_id ?? it.route_id,
              time: timeVal,
            },
          };
        });
        setEvents(mapped.filter((e) => e.start));
      } catch (e) {
        console.error("โหลดปฏิทินล้มเหลว", e);
        setEvents([]);
      } finally {
        setCalLoading(false);
      }
    },
    [Get]
  );

  const fetchCalendarTaskDetail = useCallback(
    async (id: string) => {
      setCalendarTaskDetail({ open: true, task: null, loading: true });
      try {
        const response = await Get(`driver/tasks/${id}`);
        if (response?.data?.success && response.data.data) {
          const t = response.data.data;
          const mapped = {
            routeName: t.route_name || t.route_code || "ไม่ระบุ",
            routeCode: t.route_code || "",
            time: t.time || "",
            id: t.id || id,
            status: t.status || "",
            start_date: t.date || t.start_date || "",
            booking_type: t.booking_type || "",
            driver_started_at: t.driver_started_at || null,
            driver_finished_at: t.driver_finished_at || null,
            driver1_confirmed_at: t.driver1_confirmed_at || null,
            driver2_confirmed_at: t.driver2_confirmed_at || null,
            driver_start_notified_at: t.driver_start_notified_at || null,
            driver_finish_notified_at: t.driver_finish_notified_at || null,
            stations: t.stations || [],
            total_employees: t.total_employees || 0,
          };
          setCalendarTaskDetail({ open: true, task: mapped, loading: false });
        } else {
          AddAlert?.("ไม่พบข้อมูลงาน", "error");
          setCalendarTaskDetail({ open: false, task: null, loading: false });
        }
      } catch (error) {
        const message = ErrorResponse?.(error) || "เกิดข้อผิดพลาดในการโหลดข้อมูล";
        AddAlert?.(message, "error");
        setCalendarTaskDetail({ open: false, task: null, loading: false });
      }
    },
    [AddAlert, ErrorResponse, Get]
  );

  const handleDatesSet = useCallback(
    (arg: { startStr: string; endStr: string }) => {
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

  const handleSettingClick = () => {
    navigate(GUARD_PROFILE_PATH);
  };

  const handleTaskClick = (task: FinishedTask) => {
    const detailId = task.id;
    navigate(`/driver/task/history/${detailId}`);
  };

  const getStatusMeta = (task: FinishedTask) => {
    const isClosed = task.status === "finished" || !!task.driver_finished_at;
    return {
      label: isClosed ? "ปิดแล้ว" : "ยังไม่ปิด",
      color: isClosed ? "#FF3B30" : "#34C759",
      icon: isClosed ? taskClose : taskPending,
    };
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
        {/* โปรไฟล์ */}
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          userName={auth?.user?.name || "สมชาย ใจดี"}
          greeting="สวัสดี"
          showEdit={true}
          containerSx={{ mt: 2, mb: 1 }}
        />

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
          <Typography sx={{ fontSize: 12, color: "#444" }}>
            {getFormattedDateTime()}
          </Typography>
        </Box>

        {/* กล่องแสดงรายการ (งานที่ปิดแล้ว) และปฏิทินตามแบบ TaskToday */}
        <Paper
          sx={{
            mt: 2,
            borderRadius: "20px",
            p: 1,
            border: "1px solid #ccc",
            maxWidth: 500,
            width: "95%",
            mx: "auto",
          }}
        >
          {/* แสดงปฏิทินหรือรายการงาน แบบเดียวกับ TaskToday */}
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
                    left: "prev,next today",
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
                    const route = rawRoute.replace(/\s*\([^)]*\)\s*$/, "");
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
                  eventClick={(clickInfo) => {
                    const id = clickInfo?.event?.id;
                    if (id) fetchCalendarTaskDetail(id);
                  }}
                  height="auto"
                  events={events}
                  datesSet={handleDatesSet}
                  dayMaxEvents={2}
                  nowIndicator={true}
                  eventDisplay="block"
                  displayEventEnd={false}
                />
              </Box>
            </Box>
          ) : (
            <>
              <Box
                sx={{
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "space-between",
                  px: 2,
                  mt: 1,
                  gap: 1,
                }}
              >
                <Tabs
                  value={tab}
                  onChange={(_, v) => setTab(v)}
                  variant="fullWidth"
                  textColor="primary"
                  indicatorColor="primary"
                  sx={{ flex: 1, ml: 2 }}
                >
                  <Tab label="วันนี้" />
                  <Tab label="วันที่ผ่านมาแล้ว" />
                </Tabs>
              </Box>

              {loading ? (
                <Box sx={{ display: "flex", justifyContent: "center", py: 3 }}>
                  <CircularProgress />
                </Box>
              ) : completedTasks.length === 0 ? (
                <Typography align="center" sx={{ py: 3, color: "#888" }}>
                  ยังไม่มีงานที่ปิดแล้ว
                </Typography>
              ) : (
                completedTasks.map((task, i) => {
                  const meta = getStatusMeta(task);
                  return (
                    <Box
                      key={task.id}
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        px: 2,
                        py: 1.5,
                        borderBottom:
                          i !== completedTasks.length - 1 ? "1px solid #eee" : "none",
                        cursor: "pointer",
                        gap: 1.5,
                      }}
                      onClick={() => handleTaskClick(task)}
                    >
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 1,
                          flex: 1,
                          minWidth: 0,
                        }}
                      >
                        <Box
                          component="img"
                          src={usergroup}
                          alt="bus"
                          sx={{ width: 24, height: 24 }}
                        />
                        <Box sx={{ flex: 1, minWidth: 0 }}>
                          <Typography fontSize={15} noWrap>
                            {task.route}
                          </Typography>
                          <Box
                            sx={{
                              display: "flex",
                              gap: 1,
                              flexWrap: "wrap",
                              alignItems: "center",
                            }}
                          >
                            {task.booking_type && (
                              <Typography fontSize={12} color="text.secondary">
                                {task.booking_type}
                              </Typography>
                            )}
                            {tab === 1 && task.start_date && (
                              <Chip
                                label={new Date(task.start_date).toLocaleDateString(
                                  "th-TH",
                                  {
                                    day: "numeric",
                                    month: "short",
                                    year: "numeric",
                                  }
                                )}
                                size="small"
                                sx={{ height: 22, fontSize: 11 }}
                              />
                            )}
                          </Box>
                        </Box>
                      </Box>
                      <Chip
                        avatar={
                          <Box component="img" src={meta.icon} alt={meta.label} />
                        }
                        label={meta.label}
                        sx={{
                          backgroundColor: meta.color,
                          color: "white",
                          fontWeight: "bold",
                          fontSize: 12,
                          height: 28,
                          "& .MuiChip-avatar": {
                            width: 20,
                            height: 20,
                          },
                        }}
                      />
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          ml: 0.5,
                          flexShrink: 0,
                        }}
                      >
                        <Typography sx={{ fontSize: "12px", color: meta.color, mr: 1 }}>
                          {task.time}
                        </Typography>
                        <Icon.KeyboardArrowRight sx={{ color: "#ccc" }} />
                      </Box>
                    </Box>
                  );
                })
              )}
            </>
          )}
        </Paper>

        {/* Calendar Task Detail Dialog */}
        <Dialog
          open={calendarTaskDetail.open}
          onClose={() =>
            setCalendarTaskDetail({ open: false, task: null, loading: false })
          }
          maxWidth="sm"
          fullWidth
        >
          <DialogTitle>รายละเอียดงาน</DialogTitle>
          <DialogContent>
            {calendarTaskDetail.loading ? (
              <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
                <CircularProgress />
              </Box>
            ) : calendarTaskDetail.task ? (
              <Box>
                <Box sx={{ mb: 2 }}>
                  <Typography variant="h6" sx={{ fontWeight: "bold", mb: 1 }}>
                    {calendarTaskDetail.task.routeCode &&
                      `${calendarTaskDetail.task.routeCode} - `}
                    {calendarTaskDetail.task.routeName}
                  </Typography>
                  {calendarTaskDetail.task.start_date && (
                    <Typography
                      variant="body2"
                      color="text.secondary"
                      sx={{ mb: 1 }}
                    >
                      {new Date(calendarTaskDetail.task.start_date).toLocaleDateString(
                        "th-TH",
                        {
                          weekday: "long",
                          year: "numeric",
                          month: "long",
                          day: "numeric",
                        }
                      )}
                    </Typography>
                  )}
                  <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap", mb: 2 }}>
                    {calendarTaskDetail.task.booking_type && (
                      <Chip
                        label={calendarTaskDetail.task.booking_type}
                        size="small"
                        sx={{
                          bgcolor:
                            calendarTaskDetail.task.booking_type === "รับเข้า"
                              ? "#e8f5e9"
                              : "#fff3e0",
                          color:
                            calendarTaskDetail.task.booking_type === "รับเข้า"
                              ? "#4caf50"
                              : "#ff9800",
                        }}
                      />
                    )}
                    <Chip
                      label={calendarTaskDetail.task.driver_finished_at ? "ปิดแล้ว" : "ยังไม่ปิด"}
                      size="small"
                      sx={{
                        bgcolor: calendarTaskDetail.task.driver_finished_at
                          ? "#FF3B30"
                          : "#34C759",
                        color: "white",
                      }}
                    />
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
                "&:hover": {
                  borderWidth: 2,
                },
              }}
            >
              ดูรายละเอียดเพิ่มเติม
            </Button>
            <Button
              onClick={() =>
                setCalendarTaskDetail({ open: false, task: null, loading: false })
              }
              variant="outlined"
              color="error"
              sx={{
                minWidth: 100,
                borderWidth: 2,
                "&:hover": {
                  borderWidth: 2,
                  backgroundColor: "error.light",
                  color: "error.dark",
                },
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

export default TaskFinish;
