import { useState, useEffect, useContext } from "react";
import { useParams, useSearchParams, useNavigate } from "react-router-dom";
import {
  Box,
  Typography,
  Select,
  MenuItem,
  FormControl,
  InputLabel,
  Checkbox,
  FormControlLabel,
  Button,
  Paper,
  CircularProgress,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext, ToolsContext } from "@/context/Context";
import dayjs from "dayjs";
import "dayjs/locale/th";

interface DayBooking {
  date: string;
  dayName: string;
  booking_time_in: string;
  booking_time_out: string;
  is_skip_in: boolean;
  is_skip_out: boolean;
  booking_id_in?: number | null;
  booking_id_out?: number | null;
  status_in?: string | null;
  status_out?: string | null;
  has_normal_booking_in?: boolean;
  has_normal_booking_out?: boolean;
  normal_booking_time_in?: string | null;
  normal_booking_time_out?: string | null;
}

const WeeklyReservation = () => {
  const { routeId } = useParams();
  const [searchParams] = useSearchParams();
  const navigate = useNavigate();
  const { Get, Post, Put } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const { toDate } = useContext(ToolsContext);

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
        return "รอใช้บริการ";
      case "finished":
      case "closed":
        return "จบงานแล้ว";
      case "cancelled":
        return "ถูกปฏิเสธ";
      case "skipped":
        return "ไม่ได้จอง";
      default:
        return status || "-";
    }
  };

  const startDate = searchParams.get("startDate");
  const endDate = searchParams.get("endDate");
  const mode = searchParams.get("mode");
  const bookingId = searchParams.get("bookingId");

  const isEditMode = mode === "edit";

  const [tabType, setTabType] = useState<"in" | "out">("in");
  const [routeData, setRouteData] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [weeklyBookings, setWeeklyBookings] = useState<DayBooking[]>([]);
  const [existingBookings, setExistingBookings] = useState<{
    [key: string]: {
      in: { booked: boolean; time?: string; cancelled_by_change_request?: boolean; status?: string };
      out: { booked: boolean; time?: string; cancelled_by_change_request?: boolean; status?: string };
    };
  }>({});

  const checkExistingBookings = async () => {
    try {
      const response = await Get("bookingCars/today");

      if (response.data?.success) {
        const bookings = response.data.data || [];
        const existingMap: {
          [key: string]: {
            in: { booked: boolean; time?: string; cancelled_by_change_request?: boolean; status?: string };
            out: { booked: boolean; time?: string; cancelled_by_change_request?: boolean; status?: string };
          };
        } = {};

        const allDatesInRange: string[] = [];
        let currentDate = dayjs(startDate);
        const end = dayjs(endDate);

        while (currentDate.isBefore(end) || currentDate.isSame(end, "day")) {
          allDatesInRange.push(currentDate.format("YYYY-MM-DD"));
          currentDate = currentDate.add(1, "day");
        }

        // ถ้าเป็น edit mode ให้เก็บข้อมูลการจองเดิมที่กำลังแก้ไข
        // สำหรับ weekly booking: เช็คจาก weekly_metadata
        const editingBookingIds = new Set<number>();
        const editingWeeklyMetadata = isEditMode && bookingId ? {
          route_id: parseInt(routeId!),
          start_date: startDate!,
          end_date: endDate!,
        } : null;

        if (isEditMode && weeklyBookings.length > 0) {
          weeklyBookings.forEach((day: DayBooking) => {
            if (day.booking_id_in) editingBookingIds.add(day.booking_id_in);
            if (day.booking_id_out) editingBookingIds.add(day.booking_id_out);
          });
        }

        allDatesInRange.forEach((date) => {
          // ถ้าเป็น edit mode ให้ยกเว้นการจองเดิมที่กำลังแก้ไข
          const dayBookings = bookings.filter((b: any) => {
            const bookingDate = dayjs(b.date).format("YYYY-MM-DD");

            // ถ้าเป็น edit mode ให้เช็คว่าเป็นการจองเดิมที่กำลังแก้ไขหรือไม่
            if (isEditMode) {
              // สำหรับ weekly booking: เช็คจาก weekly_metadata
              if (b.is_weekly_booking && b.weekly_metadata && editingWeeklyMetadata) {
                const metadata = b.weekly_metadata;
                if (
                  metadata.route_id === editingWeeklyMetadata.route_id &&
                  metadata.start_date === editingWeeklyMetadata.start_date &&
                  metadata.end_date === editingWeeklyMetadata.end_date
                ) {
                  // เป็นการจองเดิมที่กำลังแก้ไข ให้ข้าม
                  return false;
                }
              }
              
              if (!b.is_weekly_booking && editingBookingIds.has(b.id)) {
                return false;
              }
            }

            return (
              bookingDate === date &&
              b.route_id === parseInt(routeId!) &&
              !b.is_skipped &&
              b.status !== "cancelled"
            );
          });

          const inBooking = dayBookings.find(
            (b: any) => b.booking_type === "รับเข้า"
          );
          const outBooking = dayBookings.find(
            (b: any) => b.booking_type === "รับออก"
          );

          // ถ้าเป็น edit mode และวันนี้มีการจองเดิมที่กำลังแก้ไข ให้ไม่นับว่าเป็น existing booking
          const isEditingThisDateIn = isEditMode && weeklyBookings.some(
            (day: DayBooking) => day.date === date && day.booking_id_in
          );
          const isEditingThisDateOut = isEditMode && weeklyBookings.some(
            (day: DayBooking) => day.date === date && day.booking_id_out
          );

          existingMap[date] = {
            in: {
              booked: !!inBooking && !isEditingThisDateIn && !inBooking?.cancelled_by_change_request,
              time: inBooking?.time,
              cancelled_by_change_request: inBooking?.cancelled_by_change_request || false,
              status: inBooking?.status || inBooking?.final_status,
            },
            out: {
              booked: !!outBooking && !isEditingThisDateOut && !outBooking?.cancelled_by_change_request,
              time: outBooking?.time,
              cancelled_by_change_request: outBooking?.cancelled_by_change_request || false,
              status: outBooking?.status || outBooking?.final_status,
            },
          };
        });

        setExistingBookings(existingMap);
      }
    } catch (err) {
      console.error("Error checking existing bookings:", err);
    }
  };

  useEffect(() => {
    if (!startDate || !endDate || !routeId) {
      AddAlert("ข้อมูลไม่ครบถ้วน", "error");
      navigate(-1);
      return;
    }

    if (isEditMode && bookingId) {
      fetchExistingWeeklyBooking();
    } else {
      createEmptyWeeklyBookings();
    }

    fetchRouteData();
  }, [startDate, endDate, routeId, isEditMode, bookingId]);

  useEffect(() => {
    if (weeklyBookings.length > 0 && routeData) {
      checkExistingBookings();
    }
  }, [weeklyBookings, routeData, isEditMode, bookingId]);

  const fetchExistingWeeklyBooking = async () => {
    setLoading(true);
    try {
      const response = await Get(`bookingCars/${bookingId}/weekly`);

      if (response.data?.success) {
        const weeklyData = response.data.data.weekly_data;
        setWeeklyBookings(weeklyData);
      }
    } catch (err) {
      console.error("Error:", err);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  const createEmptyWeeklyBookings = () => {
    const days: DayBooking[] = [];
    let currentDate = dayjs(startDate);
    const end = dayjs(endDate);

    while (currentDate.isBefore(end) || currentDate.isSame(end, "day")) {
      days.push({
        date: currentDate.format("YYYY-MM-DD"),
        dayName: currentDate.locale("th").format("dddd"),
        booking_time_in: "",
        booking_time_out: "",
        is_skip_in: false,
        is_skip_out: false,
      });
      currentDate = currentDate.add(1, "day");
    }

    setWeeklyBookings(days);
  };

  const fetchRouteData = async () => {
    setLoading(true);
    try {
      const today = dayjs().format("YYYY-MM-DD");

      const response = await Get(
        `company-vehicles/routes/${routeId}/times?date=${encodeURIComponent(
          today
        )}`
      );

      if (response.data?.success) {
        setRouteData(response.data.data);
      } else {
        AddAlert("ไม่พบข้อมูลสายรถนี้", "error");
      }
    } catch (err) {
      console.error("Error:", err);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  const handleBookingChange = (
    index: number,
    field: keyof DayBooking,
    value: any
  ) => {
    setWeeklyBookings((prev) => {
      const updated = [...prev];
      updated[index] = { ...updated[index], [field]: value };

      if (field === "is_skip_in" && value === true) {
        updated[index].booking_time_in = "";
      }

      if (field === "is_skip_out" && value === true) {
        updated[index].booking_time_out = "";
      }

      return updated;
    });
  };

  const handleConfirm = async () => {
    const bookingsData = [];

    for (const booking of weeklyBookings) {
      // รับเข้า
      bookingsData.push({
        date: booking.date,
        dayName: booking.dayName,
        booking_type: "รับเข้า",
        booking_time: booking.booking_time_in || "",
        is_skip: booking.is_skip_in || !booking.booking_time_in,
      });

      // รับออก
      bookingsData.push({
        date: booking.date,
        dayName: booking.dayName,
        booking_type: "รับออก",
        booking_time: booking.booking_time_out || "",
        is_skip: booking.is_skip_out || !booking.booking_time_out,
      });
    }

    // ตรวจสอบว่ามีการจองจริงอย่างน้อย 1 รายการ
    const hasValidBooking = bookingsData.some(
      (b) => !b.is_skip && b.booking_time
    );

    if (!hasValidBooking) {
      AddAlert(
        "กรุณาเลือกวันและเวลาที่ต้องการจองอย่างน้อย 1 รายการ",
        "warning"
      );
      return;
    }

    // เช็คว่าวันที่เลือกเลยกำหนดหรือไม่ก่อนส่ง
    const invalidBookings = bookingsData.filter((b) => {
      if (b.is_skip || !b.booking_time) return false;
      return isTimeSlotDisabled(b.booking_time, b.booking_type as any, b.date);
    });

    if (invalidBookings.length > 0) {
      const firstInvalid = invalidBookings[0];
      AddAlert(
        `วันที่ ${toDate(firstInvalid.date, 1, "th")} ${
          firstInvalid.booking_type
        } เวลา ${firstInvalid.booking_time} เลยกำหนดจองแล้ว`,
        "error"
      );
      return;
    }

    const queryString = encodeURIComponent(JSON.stringify(bookingsData));

    if (isEditMode) {
      navigate(
        `/confirmbooking/edit/${bookingId}?mode=weekly&bookings=${queryString}&routeId=${routeId}`
      );
    } else {
      // จองใหม่ตามปกติ
      navigate(
        `/confirmbooking/${routeId}?mode=weekly&bookings=${queryString}`
      );
    }
  };

  const getAvailableTimes = () => {
    if (!routeData) return [];

    return routeData.times
      .filter((slot: any) =>
        tabType === "in" ? slot.type === "รับเข้า" : slot.type === "รับออก"
      )
      .map((slot: any) => slot.time);
  };

  // เช็คว่าวัน + ประเภทนี้เลยกำหนดหรือไม่
  const isDateDisabled = (
    bookingDate: string,
    bookingType: "รับเข้า" | "รับออก",
    cancelledByChangeRequest: boolean = false
  ) => {
    const now = dayjs();
    const today = now.format("YYYY-MM-DD");
    const bookingDay = dayjs(bookingDate).format("YYYY-MM-DD");
    
    // คำนวณ diffDays โดยใช้การเปรียบเทียบวันที่โดยตรง
    const diffDays = dayjs(bookingDay).diff(dayjs(today), "day");

    // วันที่ผ่านไปแล้ว disable ทั้งหมด (แม้ใน edit mode)
    if (diffDays < 0) {
      return true;
    }

    // ถ้าถูกยกเลิกเพราะรับแจ้งเปลี่ยนแปลง → อนุญาตให้จองใหม่ได้แม้เลย 14:00
    if (cancelledByChangeRequest) {
      return false;
    }

    // เงื่อนไขการจอง
    // แอดมินจะอนุมัติ: เมื่อถึงเวลา 14:00 ของวันนี้ → อนุมัติทุกรอบของวันนี้ + รอบ <= 16:00 ของพรุ่งนี้
    // ส่วนรอบ > 16:00 ของพรุ่งนี้ → ยังไม่ถูกอนุมัติ (ยังเปิดโอกาสให้จองได้)
    
    const currentHour = now.hour();
    
    // วันนี้: ถ้าเลย 14:00 แล้ว → ห้ามจองทั้งหมด (เพราะแอดมินจะอนุมัติไปแล้ว)
    if (diffDays === 0 && currentHour >= 14) {
      return true;
    }

    // สำหรับพรุ่งนี้: ถ้าเลย 14:00 แล้ว แต่ยังมีรอบ > 16:00 ที่จองได้
    // ดังนั้น isDateDisabled จะ return false สำหรับพรุ่งนี้ (ให้เช็คที่ isTimeSlotDisabled แทน)
    // แต่ถ้าเป็น edit mode และเป็นวันนี้ที่เลย 14:00 แล้ว → disable
    if (isEditMode) {
      return diffDays === 0 && currentHour >= 14;
    }

    return false;
  };

  // Helper function สำหรับคำนวณ disableTimeSlot
  const calculateDisableTimeSlot = (
    slotTime: string,
    bookingDate: string
  ): boolean => {
    const now = dayjs();
    const today = now.format("YYYY-MM-DD");
    const selDay = dayjs(bookingDate || "").format("YYYY-MM-DD");
    const diffDays = dayjs(selDay).diff(dayjs(today), "day");

    const [slotHour, slotMinute] = slotTime.split(":").map(Number);
    const slotTimeMinutes = slotHour * 60 + slotMinute;
    const currentHour = now.hour();

    let disableTimeSlot = false;

    // จองของวันนี้
    if (diffDays === 0) {
      // ถ้ายังไม่ถึง 14:00 → จองได้เฉพาะ >= 16:30
      if (currentHour < 14) {
        disableTimeSlot = slotTimeMinutes < (16 * 60 + 30);
      }
      // ถ้าเลย 14:00 แล้ว → ห้ามจองวันนี้ทั้งหมด (เพราะแอดมินจะอนุมัติไปแล้ว)
      else if (currentHour >= 14) {
        disableTimeSlot = true;
      }
    }

    // จองของพรุ่งนี้
    else if (diffDays === 1) {
      // ถ้าเลย 14:00 แล้ว → จองได้เฉพาะ > 16:00 (เพราะแอดมินจะอนุมัติ <= 16:00 ไปแล้ว)
      if (currentHour >= 14) {
        disableTimeSlot = slotTimeMinutes <= (16 * 60);
        // ถ้า > 16:00 → ไม่ disable (ให้จองได้)
      }
    }

    return disableTimeSlot;
  };

  const isTimeSlotDisabled = (
    time: string,
    bookingType: "รับเข้า" | "รับออก",
    bookingDate: string,
    cancelledByChangeRequest: boolean = false
  ) => {
    if (!time) return false;

    const now = dayjs();
    const today = now.format("YYYY-MM-DD");
    const bookingDay = dayjs(bookingDate).format("YYYY-MM-DD");
    
    const diffDays = dayjs(bookingDay).diff(dayjs(today), "day");

    // วันที่ผ่านไปแล้ว disable ทั้งหมด (แม้ใน edit mode)
    if (diffDays < 0) {
      return true;
    }

    // ถ้าถูกยกเลิกเพราะรับแจ้งเปลี่ยนแปลง → อนุญาตให้จองใหม่ได้แม้เลย 14:00
    if (cancelledByChangeRequest) {
      return false;
    }

    // ใช้ helper function เพื่อคำนวณ disableTimeSlot
    const disableTimeSlot = calculateDisableTimeSlot(time, bookingDate);

    if (isEditMode) {
      return disableTimeSlot;
    }

    // Normal mode: เช็คเงื่อนไขทั้งหมด
    return disableTimeSlot;
  };

  if (loading) {
    return (
      <AppLayout
        showLogo={false}
        showSetting={true}
        contentSx={{
          pt: 4,
          justifyContent: "center",
          alignItems: "center",
        }}
      >
        <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
          <CircularProgress />
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showSetting={true}
      contentSx={{
        pt: 4,
        justifyContent: "flex-start",
        alignItems: "flex-start",
        overflowY: "auto",
      }}
    >
      {/* โปรไฟล์ */}
      <ProfileComponent
        profileImage={auth?.user?.profile_image || profileImage}
        showName={true}
        greeting="สวัสดี"
        showHistoryButton={true}
        containerSx={{ mt: 2 }}
      />

      <Box sx={{ mb: 2, width: "100%", px: 4 }}>
        <Typography
          variant="h6"
          sx={{ fontWeight: "bold", color: "#2E3A8C", mb: 1 }}
        >
          {isEditMode ? "แก้ไขการจองรายสัปดาห์" : "จองรถรายสัปดาห์"}
        </Typography>

        <Typography sx={{ fontSize: "16px", color: "#666" }}>
          {toDate(startDate, 1, "th")} - {toDate(endDate, 1, "th")}
        </Typography>

        {routeData && (
          <Typography sx={{ fontSize: "14px", color: "#666", mt: 1 }}>
            สาย: {routeData.route_info.route_code} -{" "}
            {routeData.route_info.route_name}
          </Typography>
        )}
      </Box>

      {/* Tab รับเข้า/รับออก */}
      <Box sx={{ display: "flex", width: "100%", mb: 3 }}>
        {[
          { key: "in", label: "รับเข้า" },
          { key: "out", label: "รับออก" },
        ].map((tab) => (
          <Box
            key={tab.key}
            onClick={() => setTabType(tab.key as "in" | "out")}
            sx={{
              flex: 1,
              textAlign: "center",
              py: 1.5,
              cursor: "pointer",
              fontWeight: "bold",
              color: tabType === tab.key ? "#2E3A8C" : "#888",
              borderBottom: `3px solid ${
                tabType === tab.key ? "#2E3A8C" : "#ddd"
              }`,
              transition: "border-color 0.3s, color 0.3s",
            }}
          >
            {tab.label}
          </Box>
        ))}
      </Box>

      {/* รายการวัน */}
      <Box sx={{ width: "100%", px: 4, pb: 10 }}>
        {weeklyBookings.map((booking, index) => {
          const currentIsSkip =
            tabType === "in" ? booking.is_skip_in : booking.is_skip_out;
          const currentTime =
            tabType === "in"
              ? booking.booking_time_in
              : booking.booking_time_out;
          const skipField = tabType === "in" ? "is_skip_in" : "is_skip_out";
          const timeField =
            tabType === "in" ? "booking_time_in" : "booking_time_out";
          const currentBookingType = tabType === "in" ? "รับเข้า" : "รับออก";

          // เช็คว่าวันนี้จองไปแล้วหรือไม่
          const existingBookingInfo =
            existingBookings[booking.date]?.[tabType === "in" ? "in" : "out"];
          const hasExistingBooking = existingBookingInfo?.booked || false;
          const existingBookingTime = existingBookingInfo?.time;
          const cancelledByChangeRequest = existingBookingInfo?.cancelled_by_change_request || false;
          const existingBookingStatus = existingBookingInfo?.status;
          const isExistingBookingNotPending = existingBookingStatus && existingBookingStatus !== "pending";

          // ใช้ isDateDisabled เพื่อเช็คว่าวันนี้เลยกำหนดหรือไม่
          const isDateLocked = isDateDisabled(booking.date, currentBookingType, cancelledByChangeRequest);

          // ใช้ isTimeSlotDisabled เพื่อเช็คว่าเวลาที่เลือกไว้เลยกำหนดหรือไม่
          const shouldDisableTime = currentTime
            ? isTimeSlotDisabled(currentTime, currentBookingType, booking.date, cancelledByChangeRequest)
            : false;

          // ถ้าจองไปแล้ว แต่ edit mode และเป็นการจอง weekly เดิม ให้จองได้
          const isEditingThisBooking =
            isEditMode &&
            booking[tabType === "in" ? "booking_id_in" : "booking_id_out"];

          const hasNormalBooking =
            tabType === "in"
              ? booking.has_normal_booking_in
              : booking.has_normal_booking_out;

          const normalBookingTime =
            tabType === "in"
              ? booking.normal_booking_time_in
              : booking.normal_booking_time_out;

          // เช็ค status ของวันนี้ (สำหรับ edit mode - weekly booking)
          const currentStatus = tabType === "in" 
            ? booking.status_in 
            : booking.status_out;
          const isStatusNotPending = currentStatus && currentStatus !== "pending";
          
          // เช็ค status ของ existing booking (booking อื่นๆ ที่ไม่ใช่ weekly booking)
          // ถ้ามี existing booking และ status != "pending" ให้ disable
          const shouldDisableByExistingStatus = hasExistingBooking && isExistingBookingNotPending;
          
          // ถ้า status != "pending" ให้ disabled เสมอ (แม้เป็นการจองเดิมที่กำลังแก้ไข)
          // ถ้าเป็นกรณีอื่นๆ ให้ disabled เมื่อไม่ใช่การจองเดิมที่กำลังแก้ไข
          const isFinallyDisabled = isStatusNotPending || shouldDisableByExistingStatus
            ? true // disabled เสมอถ้า status != "pending"
            : (isDateLocked || hasExistingBooking || hasNormalBooking) && !isEditingThisBooking;

          return (
            <Paper
              key={booking.date}
              elevation={2}
              sx={{
                p: 3,
                mb: 2,
                borderRadius: 3,
                opacity: isFinallyDisabled ? 0.6 : 1,
                border: isFinallyDisabled
                  ? "1px solid #ffcdd2"
                  : "1px solid #ddd",
                bgcolor:
                  currentIsSkip && !isFinallyDisabled ? "#fafafa" : "white",
              }}
            >
              <Typography sx={{ fontWeight: "bold", mb: 2 }}>
                {booking.dayName} ({toDate(booking.date, 1, "th")})
              </Typography>

              {/* Warning: status != pending (แก้ไขไม่ได้ - weekly booking) */}
              {isStatusNotPending && isEditMode && (
                <Box
                  sx={{
                    bgcolor: "#ffebee",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #ef5350",
                  }}
                >
                  <Typography
                    sx={{
                      color: "#c62828",
                      fontSize: 14,
                      fontWeight: "bold",
                    }}
                  >
                    ไม่สามารถแก้ไขได้: สถานะการจองเป็น "{getStatusLabel(currentStatus)}"
                  </Typography>
                  <Typography
                    sx={{ color: "#c62828", fontSize: 12, mt: 0.5 }}
                  >
                    สามารถแก้ไขได้เฉพาะรายการที่สถานะเป็น "รอดำเนินการ" เท่านั้น
                  </Typography>
                </Box>
              )}

              {/* Warning: existing booking status != pending (แก้ไขไม่ได้ - booking อื่นๆ) */}
              {shouldDisableByExistingStatus && isEditMode && (
                <Box
                  sx={{
                    bgcolor: "#ffebee",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #ef5350",
                  }}
                >
                  <Typography
                    sx={{
                      color: "#c62828",
                      fontSize: 14,
                      fontWeight: "bold",
                    }}
                  >
                    ไม่สามารถแก้ไขได้: มีการจอง{currentBookingType}อื่นในวันนี้ที่สถานะเป็น "{getStatusLabel(existingBookingStatus)}"
                  </Typography>
                  {existingBookingTime && (
                    <Typography
                      sx={{ color: "#c62828", fontSize: 12, mt: 0.5 }}
                    >
                      เวลา: {existingBookingTime} น.
                    </Typography>
                  )}
                  <Typography
                    sx={{ color: "#c62828", fontSize: 12, mt: 0.5 }}
                  >
                    สามารถแก้ไขได้เฉพาะรายการที่สถานะเป็น "รอดำเนินการ" เท่านั้น
                  </Typography>
                </Box>
              )}

              {/* Warning: จองไปแล้ว */}
              {hasExistingBooking && !isEditingThisBooking && !isStatusNotPending && !shouldDisableByExistingStatus && (
                <Box
                  sx={{
                    bgcolor: "#fff3e0",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #ffa726",
                  }}
                >
                  <Typography
                    sx={{
                      color: "#e65100",
                      fontSize: 14,
                      fontWeight: "bold",
                    }}
                  >
                    คุณได้จอง{currentBookingType}ในวันนี้ไปแล้ว
                  </Typography>
                  {existingBookingTime && (
                    <Typography
                      sx={{ color: "#e65100", fontSize: 12, mt: 0.5 }}
                    >
                      เวลา: {existingBookingTime} น.
                    </Typography>
                  )}
                  <Typography sx={{ color: "#e65100", fontSize: 12 }}>
                    ไม่สามารถจองซ้ำได้
                  </Typography>
                </Box>
              )}

              {/* Warning: แก้ไขการจองเดิม */}
              {hasExistingBooking && isEditingThisBooking && (
                <Box
                  sx={{
                    bgcolor: "#e3f2fd",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #2196f3",
                  }}
                >
                  <Typography
                    sx={{
                      color: "#1565c0",
                      fontSize: 14,
                      fontWeight: "bold",
                    }}
                  >
                    กำลังแก้ไขการจองเดิม
                  </Typography>
                  {existingBookingTime && (
                    <Typography
                      sx={{ color: "#1565c0", fontSize: 12, mt: 0.5 }}
                    >
                      เวลาเดิม: {existingBookingTime} น.
                    </Typography>
                  )}
                </Box>
              )}

              {/* Warning: จองปกติไปแล้ว */}
              {hasNormalBooking && !isEditingThisBooking && (
                <Box
                  sx={{
                    bgcolor: "#fff3e0",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #ffa726",
                  }}
                >
                  <Typography
                    sx={{
                      color: "#e65100",
                      fontSize: 14,
                      fontWeight: "bold",
                    }}
                  >
                    คุณได้จองแบบรายวัน {currentBookingType} ในวันนี้ไปแล้ว
                  </Typography>
                  {normalBookingTime && (
                    <Typography
                      sx={{ color: "#e65100", fontSize: 12, mt: 0.5 }}
                    >
                      เวลา: {normalBookingTime} น.
                    </Typography>
                  )}
                  <Typography sx={{ color: "#e65100", fontSize: 12 }}>
                    ไม่สามารถจองซ้ำได้
                  </Typography>
                </Box>
              )}

              {/* Warning วัน/รอบนี้เลยกำหนดจองแล้ว และ เคยจองไปแล้ว */}
              {isDateLocked && !hasExistingBooking && (
                <Box
                  sx={{
                    bgcolor: "#ffebee",
                    p: 1.5,
                    borderRadius: 1,
                    mb: 2,
                    border: "1px solid #ef5350",
                  }}
                >
                  <Typography
                    sx={{ color: "#c62828", fontSize: 14, fontWeight: "bold" }}
                  >
                    ไม่สามารถจอง{currentBookingType}ในวันนี้ได้
                    (เลยกำหนดเวลาจอง)
                  </Typography>
                  <Typography sx={{ color: "#c62828", fontSize: 12, mt: 0.5 }}>
                    {currentBookingType === "รับเข้า"
                      ? "จองรับเข้าต้องจองก่อน 1 วันล่วงหน้า (หรือก่อน 14:00 น. ของวันก่อนหน้า)"
                      : "จองรับออกต้องจองก่อน 14:00 น. ของวันเดียวกัน"}
                  </Typography>
                </Box>
              )}

              {/* Warning: เวลาเลยกำหนด */}
              {!isFinallyDisabled &&
                shouldDisableTime &&
                currentTime &&
                !currentIsSkip && (
                  <Box
                    sx={{
                      bgcolor: "#fff3e0",
                      p: 1.5,
                      borderRadius: 1,
                      mb: 2,
                      border: "1px solid #ffa726",
                    }}
                  >
                    <Typography
                      sx={{
                        color: "#e65100",
                        fontSize: 14,
                        fontWeight: "bold",
                      }}
                    >
                      เวลา {currentTime} น. เลยกำหนดจองแล้ว
                    </Typography>
                    <Typography
                      sx={{ color: "#e65100", fontSize: 12, mt: 0.5 }}
                    >
                      กรุณาเลือกเวลาอื่น หรือเลือก "ไม่ขึ้นรถวันนี้"
                    </Typography>
                  </Box>
                )}

              <FormControlLabel
                control={
                  <Checkbox
                    checked={currentIsSkip}
                    onChange={(e) => {
                      // ถ้า status != "pending" ห้ามแก้ไข
                      if (isStatusNotPending || shouldDisableByExistingStatus) {
                        AddAlert(
                          `ไม่สามารถแก้ไขได้: สถานะการจองเป็น "${getStatusLabel(isStatusNotPending ? currentStatus : existingBookingStatus)}"`,
                          "warning"
                        );
                        return;
                      }

                      const newSkipValue = e.target.checked;

                      if (!newSkipValue && isFinallyDisabled) {
                        if (hasExistingBooking) {
                          AddAlert(
                            `วันที่ ${toDate(
                              booking.date,
                              1,
                              "th"
                            )} ${currentBookingType} คุณจองไปแล้ว${
                              existingBookingTime
                                ? ` เวลา ${existingBookingTime} น.`
                                : ""
                            }`,
                            "warning"
                          );
                        } else {
                          AddAlert(
                            `วันที่ ${toDate(
                              booking.date,
                              1,
                              "th"
                            )} ${currentBookingType} เลยกำหนดจองแล้ว`,
                            "warning"
                          );
                        }
                        return;
                      }

                      handleBookingChange(index, skipField, newSkipValue);
                    }}
                    disabled={isFinallyDisabled && !currentIsSkip}
                  />
                }
                label={
                  <Box>
                    <Typography>ไม่ขึ้นรถวันนี้</Typography>
                    {hasExistingBooking && !isEditingThisBooking && (
                      <Typography sx={{ fontSize: 12, color: "#e65100" }}>
                        (คุณจองไปแล้ว
                        {existingBookingTime
                          ? ` ${existingBookingTime} น.`
                          : ""}
                        )
                      </Typography>
                    )}
                    {isDateLocked && !hasExistingBooking && (
                      <Typography sx={{ fontSize: 12, color: "#c62828" }}>
                        (วันนี้เลยกำหนดจองแล้ว)
                      </Typography>
                    )}
                  </Box>
                }
                sx={{ mb: 2 }}
              />

              {!currentIsSkip && (
                <FormControl fullWidth disabled={isFinallyDisabled}>
                  <InputLabel>เลือกเวลา</InputLabel>
                  <Select
                    value={currentTime}
                    onChange={(e) => {
                      // ถ้า status != "pending" ห้ามแก้ไข
                      if (isStatusNotPending || shouldDisableByExistingStatus) {
                        AddAlert(
                          `ไม่สามารถแก้ไขได้: สถานะการจองเป็น "${getStatusLabel(isStatusNotPending ? currentStatus : existingBookingStatus)}"`,
                          "warning"
                        );
                        return;
                      }

                      const newTime = e.target.value;
                      const isDisabled = isTimeSlotDisabled(
                        newTime,
                        currentBookingType,
                        booking.date
                      );

                      if (isDisabled) {
                        AddAlert(
                          "เวลานี้เลยกำหนดจองแล้ว กรุณาเลือกเวลาอื่น",
                          "warning"
                        );
                        return;
                      }

                      handleBookingChange(index, timeField, newTime);
                    }}
                    label="เลือกเวลา"
                  >
                    <MenuItem value="">-- เลือกเวลา --</MenuItem>
                    {getAvailableTimes().map((time: string) => {
                      const isDisabled = isTimeSlotDisabled(
                        time,
                        currentBookingType,
                        booking.date
                      );

                      return (
                        <MenuItem
                          key={time}
                          value={time}
                          disabled={isDisabled}
                          sx={{
                            opacity: isDisabled ? 0.5 : 1,
                            color: isDisabled ? "#999" : "inherit",
                          }}
                        >
                          {time} น. {isDisabled && "(เลยกำหนด)"}
                        </MenuItem>
                      );
                    })}
                  </Select>
                </FormControl>
              )}
            </Paper>
          );
        })}
      </Box>

      {/* ปุ่มยืนยัน */}
      <Box
        sx={{
          position: "fixed",
          bottom: 0,
          left: 0,
          right: 0,
          bgcolor: "#fff",
          borderTop: "1px solid #e0e0e0",
          p: 2,
          zIndex: 1000,
          boxShadow: "0 -2px 10px rgba(0,0,0,0.1)",
        }}
      >
        <Button
          fullWidth
          variant="contained"
          onClick={handleConfirm}
          disabled={loading}
          sx={{
            bgcolor: "#2E3A8C",
            py: 1.5,
            "&:hover": { bgcolor: "#1e2a5e" },
          }}
        >
          {loading
            ? "กำลังดำเนินการ..."
            : isEditMode
            ? "บันทึกการแก้ไข"
            : "ยืนยันการจอง"}
        </Button>
      </Box>
    </AppLayout>
  );
};

export default WeeklyReservation;
