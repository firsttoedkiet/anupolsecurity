import {
  Box,
  Typography,
  Tabs,
  Tab,
  Paper,
  CircularProgress,
  Chip,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Button,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { useContext, useEffect, useState, useCallback, useRef } from "react";
import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import usergroup from "../../../assets/icon/usergroup.png";
import iconSwap from "../../../assets/icon/swap.png";
import dayjs from "dayjs";

// FullCalendar
import FullCalendar from "@fullcalendar/react";
import dayGridPlugin from "@fullcalendar/daygrid";
import timeGridPlugin from "@fullcalendar/timegrid";
import interactionPlugin from "@fullcalendar/interaction";
import thLocale from "@fullcalendar/core/locales/th";

interface BookingToday {
  id: number;
  booking_detail_id: number | null;
  route: string;
  time: string;
  status: string;
  final_status?: string;
  finish_state?: string | null;
  booking_type: "รับเข้า" | "รับออก";
  date: string;
  is_weekly_booking?: boolean;
  is_skipped?: boolean;
  weekly_metadata?: any;
  type?: "booking" | "rental"; // เพิ่ม type เพื่อแยกระหว่าง booking และ rental
  name?: string; // สำหรับ rental
  start_station?: string; // สำหรับ rental
  end_station?: string; // สำหรับ rental
  can_track?: boolean; // สำหรับ rental
  order_id?: number; // สำหรับ rental
  track_token?: string; // token สำหรับ tracking เช่าเหมา
}

const HistoryBooking = () => {
  const [tabIndex, setTabIndex] = useState(0);
  const navigate = useNavigate();
  const [bookingsToday, setBookingsToday] = useState<BookingToday[]>([]);
  const [bookingsAdvance, setBookingsAdvance] = useState<BookingToday[]>([]);
  const [loading, setLoading] = useState(true);
  const [typeFilter, setTypeFilter] = useState<"รับเข้า" | "รับออก" | null>(null);
  const [openTermsDialog, setOpenTermsDialog] = useState(false);

  // ปฏิทินประวัติการจอง
  const [showCalendar, setShowCalendar] = useState(false);
  const [calLoading, setCalLoading] = useState(false);
  const [events, setEvents] = useState<any[]>([]);
  const lastRangeRef = useRef<{ start: string; end: string } | null>(null);

  // dialog ดูรายละเอียดเมื่อกด event ในปฏิทิน
  const [calendarBookingDetail, setCalendarBookingDetail] = useState<{
    open: boolean;
    event: any | null;
  }>({ open: false, event: null });

  const { Get } = useContext(HttpContext);
  const { toDate, getFormattedDateTime } = useContext(ToolsContext);
  const { auth } = useContext(MainContext);

  const getTypeColor = (type: string) => {
    return type === "รับเข้า" ? "#4caf50" : "#ff9800";
  };

  const getTypeBackgroundColor = (type: string) => {
    return type === "รับเข้า" ? "#e8f5e9" : "#fff3e0";
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case "approved":
      case "pending":
      case "recheck":
      case "review":
      case "assigned":
      case "confirmed":
        return "#ff9800";
      case "completed":
        return "#034303ff";
      case "finished":
      case "closed":
        return "#1b5e20";
      case "cancelled":
        return "#f44336";
      case "skipped":
        return "#9e9e9e";
      default:
        return "#9e9e9e";
    }
  };

  const getStatusBackgroundColor = (status: string) => {
    switch (status) {
      case "approved":
      case "pending":
      case "recheck":
      case "review":
      case "assigned":
      case "confirmed":
        return "#fff3e0";
      case "finished":
      case "completed":
        return "#71c978ff";
      case "closed":
        return "#d7f0dc";
      case "cancelled":
        return "#ffc4c0ff";
      case "skipped":
        return "#f5f5f5";
      default:
        return "#e0e0e0";
    }
  };

  const getStatusLabel = (status: string) => {
    switch (status) {
      case "pending":
        return "รอดำเนินการ";
      case "recheck":
      case "review":
      case "approved":
      case "assigned":
      case "confirmed":
        return "รอตรวจสอบ";
      case "completed":
        return "จองสำเร็จ รอใช้บริการ";
      case "finished":
      case "closed":
        return "จบงานแล้ว";
      case "cancelled":
        return "จองไม่สำเร็จ";
      case "skipped":
        return "ไม่ได้จอง";
      default:
        return "-";
    }
  };

  // ---- ปฏิทิน: โหลด event ----
  const fetchCalendar = useCallback(
    async (startStr: string, endStr: string) => {
      setCalLoading(true);
      try {
        const res = await Get(
          `bookingCars/calendar?start=${startStr}&end=${endStr}`
        );
        const items = Array.isArray(res?.data?.data) ? res.data.data : [];
        const mapped = items.map((it: any) => {
          const extendedProps = it.extendedProps || {};
          const routeName =
            extendedProps.route_name || it.route_name || (it.title ? it.title.split(" (")[0] : "จองรถ");
          const bookingType = extendedProps.booking_type || it.booking_type || "";
          const status = extendedProps.status || it.status || "";

          return {
            id: String(it.id),
            title: it.title || routeName,
            start: it.start,
            end: it.end || it.start,
            extendedProps: {
              ...extendedProps, // รวม extendedProps ทั้งหมดจาก API
              status: status || extendedProps.status,
              booking_type: bookingType || extendedProps.booking_type,
              route_name: routeName,
              time: extendedProps.time || it.time || "",
              route_id: extendedProps.route_id || it.route_id,
            },
          };
        });
        setEvents(mapped);
      } catch (e) {
        console.error("โหลดปฏิทินประวัติการจองล้มเหลว", e);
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

  useEffect(() => {
    if (showCalendar) return;

    // ดึงข้อมูลทั้ง booking cars และ rental orders
    Promise.all([
      Get("bookingCars/today"),
      Get("rental-orders/customer").catch(() => ({ data: { success: false, data: [] } }))
    ])
      .then(([bookingRes, rentalRes]) => {
        const bookingData: BookingToday[] = bookingRes?.data?.success ? bookingRes.data.data || [] : [];
        const rentalData: BookingToday[] = rentalRes?.data?.success ? rentalRes.data.data || [] : [];

        // แปลง rental data ให้มีโครงสร้างเหมือน booking
        const formattedRentals: BookingToday[] = rentalData.map((rental: any) => ({
          id: rental.id,
          booking_detail_id: null,
          route: rental.name || "รถเช่าเหมา",
          time: rental.pickup_time || "-",
          status: rental.status,
          booking_type: "เช่าเหมา" as any,
          date: rental.start_date || rental.end_date || dayjs().format("YYYY-MM-DD"),
          type: "rental",
          name: rental.name,
          start_station: rental.start_station,
          end_station: rental.end_station,
          can_track: rental.can_track,
          order_id: rental.id,
          track_token: rental.track_token, // เพิ่ม token สำหรับ tracking
        }));

        // รวมข้อมูลทั้งหมด
        const all: BookingToday[] = [...bookingData, ...formattedRentals];

        const todayList = all.filter((b) =>
          dayjs(b.date).isSame(dayjs(), "day")
        );
        const advanceList = all.filter((b) =>
          dayjs(b.date).isAfter(dayjs(), "day")
        );
        
        const sortByDateThenTime = (arr: BookingToday[]) => {
          return [...arr].sort((a, b) => {
            // 1. เรียงตามวันที่ก่อน (วันที่เดียวกันอยู่ด้วยกัน)
            const aDate = dayjs(a.date).format("YYYY-MM-DD");
            const bDate = dayjs(b.date).format("YYYY-MM-DD");
            const dateCompare = aDate.localeCompare(bDate);
            if (dateCompare !== 0) return dateCompare;

            // 2. ภายในวันเดียวกัน เรียงตามเวลา
            const timeCompare = (a.time || "").localeCompare(b.time || "");
            if (timeCompare !== 0) return timeCompare;

            // 3. ภายในเวลาเดียวกัน เรียงตาม booking_type (รับเข้า ก่อน รับออก)
            const typeOrder = { "รับเข้า": 0, "รับออก": 1 };
            const aTypeOrder = typeOrder[a.booking_type] ?? 2;
            const bTypeOrder = typeOrder[b.booking_type] ?? 2;
            return aTypeOrder - bTypeOrder;
          });
        };

        // กรองตาม typeFilter ถ้ามี
        const filteredTodayList = typeFilter
          ? todayList.filter((b) => b.booking_type === typeFilter)
          : todayList;
        const filteredAdvanceList = typeFilter
          ? advanceList.filter((b) => b.booking_type === typeFilter)
          : advanceList;

        setBookingsToday(sortByDateThenTime(filteredTodayList));
        setBookingsAdvance(sortByDateThenTime(filteredAdvanceList));
      })
      .catch((err) => {
        console.error("โหลดข้อมูลจองวันนี้ล้มเหลว", err);
      })
      .finally(() => {
        setLoading(false);
      });
  }, [typeFilter, showCalendar, Get]);

  // ไปหน้า BookingDetail หรือ RentalOrderDetail
  const handleTaskClick = (task: BookingToday) => {
    // ถ้าเป็นเช่าเหมา ไปหน้า detail
    if (task.type === "rental" && task.order_id) {
      navigate(`/rental-order/detail/${task.order_id}`);
      return;
    }

    if (task.is_skipped) {
      // ถ้าเป็นรายการที่ข้าม ไปหน้าแก้ไข Weekly
      if (task.weekly_metadata) {
        const metadata = task.weekly_metadata;
        navigate(
          `/reservation/weekly/${metadata.route_id}?startDate=${metadata.start_date}&endDate=${metadata.end_date}&mode=edit&bookingId=${task.id}`
        );
      }
    } else {
      // รายการปกติ
      navigate(
        `/booking/detail/${task.id}?detail_id=${task.booking_detail_id}`
      );
    }
  };

  return (
    <Box sx={{ bgcolor: "#f3f3f3", minHeight: "100vh", pb: 10 }}>
      <AppLayout
        showHeader={true}
        showSetting={true}
        showBackButton={true}
        showLogo={false}
        containerSx={{ pt: 0 }}
        contentSx={{
          justifyContent: "flex-start",
          alignItems: "flex-start",
          overflowY: "auto",
        }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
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
              sx={{ fontSize: 12, textTransform: "none" }}
            >
              {showCalendar ? "ซ่อนปฏิทิน" : "ดูประวัติการจอง"}
            </Button>
          </Box>

          <Typography
            sx={{
              fontSize: 12,
              color: "#444",
              visibility: tabIndex === 0 ? "visible" : "hidden",
            }}
          >
            {getFormattedDateTime()}
          </Typography>
        </Box>

        {!showCalendar && (
          <Box sx={{ mt: 1 }}>
            <Tabs
            value={tabIndex}
            onChange={(e, val) => setTabIndex(val)}
            centered
            sx={{
              "& .MuiTab-root": {
                fontWeight: "bold",
                fontSize: 15,
                "&:focus": { outline: "none" },
              },
              "& .Mui-selected": { color: "#1976d2" },
              "& .MuiTabs-indicator": { backgroundColor: "#1976d2" },
            }}
          >
            <Tab label="รอบการจองรถวันนี้" />
            <Tab label="รอบการจองรถล่วงหน้า" />
            </Tabs>
          </Box>
        )}

        {/* Filter buttons */}
        {!showCalendar && (
        <Box
          sx={{
            display: "flex",
            justifyContent: "center",
            gap: 1,
            mt: 2,
            mb: 1,
            px: 2,
          }}
        >
          <Chip
            label="รับเข้า"
            onClick={() => {
              setTypeFilter(typeFilter === "รับเข้า" ? null : "รับเข้า");
            }}
            sx={{
              bgcolor: typeFilter === "รับเข้า" ? "#4caf50" : "#e8f5e9",
              color: typeFilter === "รับเข้า" ? "#fff" : "#4caf50",
              fontWeight: "bold",
              cursor: "pointer",
              "&:hover": {
                bgcolor: typeFilter === "รับเข้า" ? "#45a049" : "#c8e6c9",
              },
              border: typeFilter === "รับเข้า" ? "2px solid #4caf50" : "2px solid transparent",
            }}
          />
          <Chip
            label="รับออก"
            onClick={() => {
              setTypeFilter(typeFilter === "รับออก" ? null : "รับออก");
            }}
            sx={{
              bgcolor: typeFilter === "รับออก" ? "#ff9800" : "#fff3e0",
              color: typeFilter === "รับออก" ? "#fff" : "#ff9800",
              fontWeight: "bold",
              cursor: "pointer",
              "&:hover": {
                bgcolor: typeFilter === "รับออก" ? "#f57c00" : "#ffe0b2",
              },
              border: typeFilter === "รับออก" ? "2px solid #ff9800" : "2px solid transparent",
            }}
          />
        </Box>
        )}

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
          {showCalendar ? (
            <Box
              sx={{
                p: 1,
                pb: 2,
                "& .fc-header-toolbar": {
                  flexDirection: "column",
                  gap: 1,
                  "& .fc-toolbar-chunk": {
                    display: "flex",
                    justifyContent: "center",
                    alignItems: "center",
                    gap: 1,
                    "& button": {
                      fontSize: "0.875rem",
                      padding: "6px 8px",
                      minWidth: "36px",
                    },
                  },
                  "& .fc-toolbar-chunk:nth-of-type(2)": {
                    width: "100%",
                    "& .fc-toolbar-title": {
                      fontSize: "0.95rem",
                    },
                  },
                  "& .fc-toolbar-chunk:last-of-type": {
                    flexWrap: "wrap",
                    justifyContent: "center",
                    "& button": {
                      fontSize: "0.75rem",
                      padding: "4px 6px",
                      minWidth: "60px",
                      margin: "2px",
                    },
                  },
                },
              }}
            >
              {calLoading && (
                <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                  <CircularProgress size={20} />
                </Box>
              )}

              <FullCalendar
                locales={[thLocale]}
                locale="th"
                plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin]}
                initialView="dayGridMonth"
                headerToolbar={{
                  left: "prev,next",
                  center: "title",
                  right: "dayGridMonth,timeGridWeek,timeGridDay",
                }}
                eventTimeFormat={{
                  hour: "2-digit",
                  minute: "2-digit",
                  hour12: false,
                }}
                eventContent={(arg) => {
                  const hasTime = !!arg.timeText;
                  const time = hasTime ? arg.timeText.replace(":", ".") + " น." : "";

                  const rawRoute =
                    arg.event.extendedProps?.route_name ||
                    arg.event.title ||
                    "จองรถ";
                  const route = rawRoute.replace(/\s*\([^)]*\)\s*$/, "");

                  const type = arg.event.extendedProps?.booking_type || "";
                  const typeHTML = type ? ` <span class="fc-type">(${type})</span>` : "";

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
                    "จองรถ";
                  const route = rawRoute.replace(/\s*\([^)]*\)\s*$/, "");
                  const type = info.event.extendedProps?.booking_type || "";
                  const status = info.event.extendedProps?.status || "";

                  const parts = [] as string[];
                  if (time) parts.push(time);
                  parts.push(type ? `${route} (${type})` : route);
                  if (status) parts.push(`[${status}]`);

                  info.el.setAttribute("title", parts.join(" | "));
                }}
                height="auto"
                events={events}
                datesSet={handleDatesSet}
                dayMaxEvents={2}
                nowIndicator={true}
                eventClick={(info) => {
                  setCalendarBookingDetail({ open: true, event: info.event });
                }}
              />
            </Box>
          ) : tabIndex === 0 ? (
            loading ? (
              <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
                <CircularProgress />
              </Box>
            ) : bookingsToday.length > 0 ? (
              bookingsToday.map((booking, i) => {
                const effectiveStatus =
                  booking.final_status ??
                  (booking.status === "completed" &&
                  booking.finish_state === "closed"
                    ? "closed"
                    : booking.status);

                return (
                  <Box
                    key={`${booking.id}-${booking.booking_detail_id}-${i}`}
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      px: 2,
                      py: 1.5,
                      borderBottom:
                        i !== bookingsToday.length - 1
                          ? "1px solid #eee"
                          : "none",
                      cursor: "pointer",
                      opacity: booking.is_skipped ? 0.6 : 1,
                      bgcolor: booking.is_skipped ? "#fafafa" : "transparent",
                    }}
                    onClick={() => handleTaskClick(booking)}
                  >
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
                        sx={{
                          width: 24,
                          height: 24,
                          filter: booking.is_skipped ? "grayscale(1)" : "none",
                        }}
                      />
                      <Box>
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "center",
                            flexWrap: "wrap",
                            gap: 1,
                          }}
                        >
                          <Typography
                            fontSize={15}
                            sx={{
                              fontWeight: "bold",
                              textDecoration: booking.is_skipped
                                ? "line-through"
                                : "none",
                            }}
                          >
                            {booking.route}
                          </Typography>
                          <Chip
                            label={booking.booking_type}
                            size="small"
                            sx={{
                              bgcolor: booking.type === "rental" 
                                ? "#e8f5e9" 
                                : getTypeBackgroundColor(booking.booking_type),
                              color: booking.type === "rental"
                                ? "#4caf50"
                                : getTypeColor(booking.booking_type),
                              fontSize: 12,
                              height: 22,
                            }}
                          />
                          {/* {booking.type === "rental" && booking.can_track && (
                            <Chip
                              label="ติดตามรถ"
                              size="small"
                              icon={<Icon.LocationOn sx={{ fontSize: 14 }} />}
                              sx={{
                                bgcolor: "#e3f2fd",
                                color: "#1976d2",
                                fontSize: 12,
                                height: 22,
                                cursor: "pointer",
                              }}
                              onClick={(e) => {
                                e.stopPropagation();
                                handleTaskClick(booking);
                              }}
                            />
                          )} */}
                          {/* แสดงป้าย Weekly ถ้าเป็นการจองแบบรายสัปดาห์ */}
                          {booking.is_weekly_booking && (
                            <Chip
                              label="รายสัปดาห์"
                              size="small"
                              sx={{
                                bgcolor: "#e3f2fd",
                                color: "#1976d2",
                                fontSize: 12,
                                height: 22,
                              }}
                            />
                          )}
                          {/* แสดงป้าย "ข้าม" */}
                          {booking.is_skipped && (
                            <Chip
                              label="ข้าม"
                              size="small"
                              icon={<Icon.DoNotDisturb sx={{ fontSize: 14 }} />}
                              sx={{
                                bgcolor: "#f5f5f5",
                                color: "#9e9e9e",
                                fontSize: 12,
                                height: 22,
                              }}
                            />
                          )}
                        </Box>

                        <Box sx={{ display: "flex", gap: 1, mt: 0.5 }}>
                          <Chip
                            label={getStatusLabel(effectiveStatus)}
                            size="small"
                            sx={{
                              bgcolor:
                                getStatusBackgroundColor(effectiveStatus),
                              color: getStatusColor(effectiveStatus),
                              fontSize: 12,
                              height: 22,
                            }}
                          />
                        </Box>
                      </Box>
                    </Box>

                    <Box sx={{ display: "flex", alignItems: "center", ml: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: booking.is_skipped ? "#9e9e9e" : "#1976d2",
                          mr: 1,
                        }}
                      >
                        {booking.time}
                      </Typography>
                      <Icon.KeyboardArrowRight sx={{ color: "#ccc" }} />
                    </Box>
                  </Box>
                );
              })
            ) : (
              <Typography align="center" sx={{ p: 2 }}>
                ไม่มีรายการจองวันนี้
              </Typography>
            )
          ) : loading ? (
            <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
              <CircularProgress />
            </Box>
          ) : bookingsAdvance.length > 0 ? (
            bookingsAdvance.map((booking, i) => {
              const effectiveStatus =
                booking.final_status ??
                (booking.status === "completed" &&
                booking.finish_state === "closed"
                  ? "closed"
                  : booking.status);

              return (
                <Box
                  key={`${booking.id}-${booking.booking_detail_id}-${i}`}
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    px: 2,
                    py: 1.5,
                    borderBottom:
                      i !== bookingsAdvance.length - 1
                        ? "1px solid #eee"
                        : "none",
                    cursor: "pointer",
                  }}
                  onClick={() => handleTaskClick(booking)}
                >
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
                      sx={{ width: 24, height: 24, flexShrink: 0 }}
                    />

                    <Box sx={{ minWidth: 0, flex: 1 }}>
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 1,
                          flexWrap: "wrap",
                        }}
                      >
                        <Typography
                          fontSize={15}
                          sx={{ fontWeight: "bold" }}
                          noWrap
                        >
                          {booking.route}
                        </Typography>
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
                        {/* แสดงป้าย Weekly */}
                        {booking.is_weekly_booking && (
                          <Chip
                            label="รายสัปดาห์"
                            size="small"
                            sx={{
                              bgcolor: "#e3f2fd",
                              color: "#1976d2",
                              fontSize: 12,
                              height: 22,
                            }}
                          />
                        )}
                        {/* แสดงป้าย "ข้าม" */}
                        {booking.is_skipped && (
                          <Chip
                            label="ข้าม"
                            size="small"
                            icon={<Icon.DoNotDisturb sx={{ fontSize: 14 }} />}
                            sx={{
                              bgcolor: "#f5f5f5",
                              color: "#9e9e9e",
                              fontSize: 12,
                              height: 22,
                            }}
                          />
                        )}
                      </Box>
                      <Typography fontSize={12} color="gray" noWrap>
                        {toDate(booking.date, 1, "th")}
                      </Typography>

                      <Box sx={{ display: "flex", gap: 1, mt: 0.5 }}>
                        <Chip
                          label={getStatusLabel(effectiveStatus)}
                          size="small"
                          sx={{
                            bgcolor: getStatusBackgroundColor(effectiveStatus),
                            color: getStatusColor(effectiveStatus),
                            fontSize: 12,
                            height: 22,
                          }}
                        />
                      </Box>
                    </Box>
                  </Box>

                  <Box
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      ml: 2,
                      flexShrink: 0,
                    }}
                  >
                    <Typography
                      sx={{ color: "#1976d2", fontWeight: "bold", mr: 1 }}
                    >
                      {booking.time}
                    </Typography>
                    <Icon.KeyboardArrowRight sx={{ color: "#ccc" }} />
                  </Box>
                </Box>
              );
            })
          ) : (
            <Typography align="center" sx={{ p: 2 }}>
              ไม่มีรายการจองล่วงหน้า
            </Typography>
          )}
        </Paper>

        <Box
          sx={{
            width: "100%",
            display: "flex",
            flexDirection: "column",
            alignItems: "flex-end",
            px: 2,
            mt: 2,
            gap: 1,
          }}
        >
          <Typography sx={{ fontSize: 12, color: "red" }}>
            หมายเหตุ: จองรถภายใน{" "}
            <span style={{ fontWeight: "bold" }}>14.00 น.</span>
          </Typography>
          <Button
            variant="text"
            size="small"
            onClick={() => setOpenTermsDialog(true)}
            sx={{
              fontSize: 11,
              color: "#1976d2",
              textTransform: "none",
              textDecoration: "underline",
              minWidth: "auto",
              p: 0,
              "&:hover": {
                textDecoration: "underline",
                bgcolor: "transparent",
              },
            }}
          >
            อ่านรายละเอียดเพิ่มเติม
          </Button>
        </Box>

        <Box
          sx={{
            position: "fixed",
            bottom: 20,
            left: 20,
            right: 20,
            bgcolor: "#fff",
            borderRadius: 3,
            boxShadow: 3,
            py: 2,
            px: 3,
            zIndex: 10,
            cursor: "pointer",
          }}
          onClick={() => navigate("/contract/form")}
        >
          <Box sx={{ position: "relative", mb: 0.5, height: 30 }}>
            <Box
              component="img"
              src={iconSwap}
              sx={{
                position: "absolute",
                left: 0,
                top: "80%",
                transform: "translateY(-50%)",
                width: 24,
                height: 30,
              }}
            />
            <Typography
              align="center"
              fontWeight="bold"
              sx={{ fontSize: 17, lineHeight: 1, color: "#000", pt: 3 }}
            >
              ติดต่อผู้ประสานงาน
            </Typography>
          </Box>

          <Box sx={{ textAlign: "center", mt: 1 }}>
            <Typography fontSize={13} color="error" sx={{ lineHeight: 1 }}>
              แก้ไข/เพิ่มเติม การจองเกินกำหนด
            </Typography>
          </Box>
        </Box>

        {/* Dialog รายละเอียดการจองจากปฏิทิน */}
        <Dialog
          open={calendarBookingDetail.open}
          onClose={() => setCalendarBookingDetail({ open: false, event: null })}
          maxWidth="sm"
          fullWidth
          PaperProps={{
            sx: {
              borderRadius: 3,
              mx: 2,
            },
          }}
        >
          <DialogTitle sx={{ fontWeight: "bold", textAlign: "center" }}>
            รายละเอียดการจอง
          </DialogTitle>
          <DialogContent>
            {(() => {
              const ev = calendarBookingDetail.event;
              if (!ev) return null;

              const routeName = ev.extendedProps?.route_name || ev.title || "-";
              const bookingType = ev.extendedProps?.booking_type || "-";
              const time = ev.extendedProps?.time || (ev.start ? dayjs(ev.start).format("HH:mm") : "-");
              const status = ev.extendedProps?.status || "-";
              const isRental = ev.extendedProps?.type === 'rental';
              
              // สำหรับเช่าเหมา: แสดงวันที่เริ่ม - วันที่สิ้นสุด
              // สำหรับ booking ปกติ: แสดงวันที่เดียว
              let dateDisplay = "-";
              if (isRental) {
                const startDate = ev.extendedProps?.start_date || (ev.start ? dayjs(ev.start).format("YYYY-MM-DD") : null);
                const endDate = ev.extendedProps?.end_date || (ev.end ? dayjs(ev.end).format("YYYY-MM-DD") : null);
                if (startDate && endDate) {
                  const startDateTh = dayjs(startDate).locale("th").format("D MMMM BBBB");
                  const endDateTh = dayjs(endDate).locale("th").format("D MMMM BBBB");
                  dateDisplay = `${startDateTh} - ${endDateTh}`;
                } else if (startDate) {
                  dateDisplay = dayjs(startDate).locale("th").format("D MMMM BBBB");
                }
              } else {
                dateDisplay = ev.start ? dayjs(ev.start).locale("th").format("D MMMM BBBB") : "-";
              }

              return (
                <Box sx={{ py: 1 }}>
                  <Typography sx={{ fontSize: 16, fontWeight: "bold", mb: 1 }}>
                    {routeName}
                  </Typography>

                  <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mb: 2 }}>
                    <Chip
                      label={bookingType}
                      size="small"
                      sx={{
                        bgcolor: getTypeBackgroundColor(bookingType),
                        color: getTypeColor(bookingType),
                        fontSize: 12,
                        height: 22,
                      }}
                    />
                    <Chip
                      label={getStatusLabel(status)}
                      size="small"
                      sx={{
                        bgcolor: getStatusBackgroundColor(status),
                        color: getStatusColor(status),
                        fontSize: 12,
                        height: 22,
                      }}
                    />
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1 }}>
                    <Icon.CalendarMonth sx={{ color: "text.secondary" }} />
                    <Typography sx={{ fontSize: 14 }}>วันที่: {dateDisplay}</Typography>
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                    <Icon.AccessTime sx={{ color: "text.secondary" }} />
                    <Typography sx={{ fontSize: 14 }}>เวลา: {time} น.</Typography>
                  </Box>
                </Box>
              );
            })()}
          </DialogContent>
          <DialogActions sx={{ px: 3, pb: 2, flexDirection: "column", gap: 1 }}>
            {(() => {
              const ev = calendarBookingDetail.event;
              if (!ev) return null;
              
              // ตรวจสอบว่าเป็นเช่าเหมาหรือไม่ (จาก type หรือ eventId ที่ขึ้นต้นด้วย rental_)
              const isRental = ev.extendedProps?.type === 'rental' || (ev.id && ev.id.toString().startsWith('rental_'));
              const orderId = ev.extendedProps?.order_id || (isRental && ev.id ? ev.id.toString().replace('rental_', '') : null);
              const bookingCarId = ev.extendedProps?.booking_car_id;
              // สำหรับ booking ปกติ: detail_id อาจอยู่ใน extendedProps หรือใน id (แต่ต้องไม่ใช่ rental_)
              const detailId = isRental 
                ? null 
                : (ev.extendedProps?.detail_id || (ev.id && !ev.id.toString().startsWith('rental_') ? ev.id.toString() : null));
              
              return (
                <>
                  <Button
                    onClick={() => {
                      if (isRental && orderId) {
                        navigate(`/rental-order/detail/${orderId}`);
                        setCalendarBookingDetail({ open: false, event: null });
                      } else if (bookingCarId && detailId) {
                        navigate(`/booking/detail/${bookingCarId}?detail_id=${detailId}`);
                        setCalendarBookingDetail({ open: false, event: null });
                      } else {
                        setCalendarBookingDetail({ open: false, event: null });
                      }
                    }}
                    variant="contained"
                    fullWidth
                    sx={{
                      bgcolor: "#1976d2",
                      color: "#fff",
                      fontWeight: "bold",
                      borderRadius: 2,
                      py: 1,
                      "&:hover": { bgcolor: "#1565c0" },
                    }}
                  >
                    ดูรายละเอียด
                  </Button>
                  <Button
                    onClick={() => setCalendarBookingDetail({ open: false, event: null })}
                    variant="outlined"
                    fullWidth
                    sx={{
                      borderColor: "#1976d2",
                      color: "#1976d2",
                      fontWeight: "bold",
                      borderRadius: 2,
                      py: 1,
                      "&:hover": { borderColor: "#1565c0", bgcolor: "transparent" },
                    }}
                  >
                    ปิด
                  </Button>
                </>
              );
            })()}
          </DialogActions>
        </Dialog>

        {/* Dialog แสดงเงื่อนไขการจอง */}
        <Dialog
          open={openTermsDialog}
          onClose={() => setOpenTermsDialog(false)}
          maxWidth="sm"
          fullWidth
          PaperProps={{
            sx: {
              borderRadius: 3,
              mx: 2,
            },
          }}
        >
          <DialogTitle
            sx={{
              fontWeight: "bold",
              fontSize: 18,
              textAlign: "center",
              pb: 1,
            }}
          >
            เงื่อนไขในการจองรถ
          </DialogTitle>
              <DialogContent>
                <Box sx={{ py: 1 }}>
                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 2,
                      fontWeight: "bold",
                      color: "#1976d2",
                    }}
                  >
                    ระยะเวลาการจองล่วงหน้า:
                  </Typography>
                  <Typography sx={{ fontSize: 13, mb: 1, pl: 2 }}>
                    • จองรายวัน: สูงสุด <strong>6 วัน</strong> ล่วงหน้า
                  </Typography>
                  <Typography sx={{ fontSize: 13, mb: 3, pl: 2 }}>
                    • จองรายสัปดาห์: สูงสุด <strong>13 วัน</strong> ล่วงหน้า
                  </Typography>

                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 2,
                      fontWeight: "bold",
                      color: "#1976d2",
                    }}
                  >
                    เงื่อนไขการจองตามเวลา:
                  </Typography>
                  
                  <Box
                    sx={{
                      bgcolor: "#fff3e0",
                      borderRadius: 2,
                      p: 2,
                      mb: 2,
                      border: "1px solid #ff9800",
                    }}
                  >
                    <Typography sx={{ fontSize: 13, mb: 1, fontWeight: "bold" }}>
                      📅 จองของวันนี้:
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2, mb: 1 }}>
                      • ก่อน 14:00 น. → จองได้เฉพาะรอบ <strong>16:30 น. เป็นต้นไป</strong>
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2 }}>
                      • หลัง 14:00 น. → <strong>ห้ามจองวันนี้ทั้งหมด</strong>
                    </Typography>
                  </Box>

                  <Box
                    sx={{
                      bgcolor: "#e3f2fd",
                      borderRadius: 2,
                      p: 2,
                      mb: 2,
                      border: "1px solid #1976d2",
                    }}
                  >
                    <Typography sx={{ fontSize: 13, mb: 1, fontWeight: "bold" }}>
                      📅 จองของพรุ่งนี้:
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2 }}>
                      • หลัง 14:00 น. ของวันนี้ → จองได้เฉพาะรอบ <strong>หลัง 16:00 น.</strong>
                      <br />
                      <span style={{ fontSize: 11, color: "#666" }}>
                        (เพราะแอดมินจะอนุมัติรอบ ≤ 16:00 น. ไปแล้ว)
                      </span>
                    </Typography>
                  </Box>

                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 1,
                      fontWeight: "bold",
                      color: "#d32f2f",
                    }}
                  >
                    ⚠️ หมายเหตุสำคัญ:
                  </Typography>
                  <Typography sx={{ fontSize: 12, pl: 2, color: "#d32f2f", mb: 1 }}>
                    • ต้องจอง <strong>ก่อน 14:00 น.</strong> ของวันที่จะใช้บริการ
                  </Typography>
                  <Typography sx={{ fontSize: 12, pl: 2, color: "#d32f2f" }}>
                    • หากเลยเวลา 14:00 น. แล้ว จะไม่สามารถจองรถสำหรับวันนั้นได้อีก
                    ต้องจองสำหรับวันถัดไปแทน
                  </Typography>
                </Box>
              </DialogContent>
          <DialogActions sx={{ px: 3, pb: 2 }}>
            <Button
              onClick={() => setOpenTermsDialog(false)}
              variant="contained"
              fullWidth
              sx={{
                bgcolor: "#1976d2",
                color: "#fff",
                fontWeight: "bold",
                borderRadius: 2,
                py: 1,
                "&:hover": {
                  bgcolor: "#1565c0",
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

export default HistoryBooking;
