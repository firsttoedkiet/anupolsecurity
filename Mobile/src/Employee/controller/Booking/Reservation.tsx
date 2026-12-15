import {
  Box,
  List,
  ListItem,
  Typography,
  Chip,
  CircularProgress,
  Divider,
  Button,
  Checkbox,
  Badge,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import mapBackground from "../../../assets/bg/map-bg.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import logoBus from "../../../assets/icon/bus.png";
import iconSwap from "../../../assets/icon/swap.png";
import { HttpContext, MainContext, ToolsContext } from "@/context/Context";
import { useContext, useEffect, useState, useMemo } from "react";
import { useSearchParams } from "react-router-dom";
import dayjs from "dayjs";
import "dayjs/locale/th";

interface RouteTimeSlot {
  time: string;
  type: string;
  registration_car: string;
  number_car: string;
  total_seat: number;
  booked_seats: number;
  available_seats: number;
  occupancy_rate: number;
  is_full: boolean;
  booking_count: number;
  time_slot_id: string;
  is_already_booked_by_user: boolean;
  user_booking_count: number;
  max_bookings_per_type: number;
  can_book_more: boolean;
}

interface RouteInfo {
  route_id: number;
  route_code: string;
  route_name: string;
  round_in: string;
  round_out: string;
}

interface VehicleInfo {
  vehicle_id: number;
  registration_car: string;
  number_car: string;
  total_seat: number;
  group_car: string;
  status: string;
  image: string;
}

interface DriverInfo {
  driver1: { id: number; name: string } | null;
  driver2: { id: number; name: string } | null;
}

interface ApiResponse {
  route_info: RouteInfo;
  vehicle_info: VehicleInfo;
  driver_info: DriverInfo;
  times: RouteTimeSlot[];
  summary: {
    total_times: number;
    round_in_count: number;
    round_out_count: number;
    total_bookings: number;
  };
}

const Reservation = () => {
  const navigate = useNavigate();
  const { routeId, bookingId } = useParams();
  const { AddAlert } = useContext(MainContext);
  const { Get, Put } = useContext(HttpContext);
  const { toDate } = useContext(ToolsContext);

  const { auth } = useContext(MainContext);

  const [routeData, setRouteData] = useState<ApiResponse | null>(null);
  const [loading, setLoading] = useState<boolean>(true);

  const [selectedTimeSlots, setSelectedTimeSlots] = useState<string[]>([]);

  const [isEditMode, setIsEditMode] = useState<boolean>(false);
  const [originalBookingData, setOriginalBookingData] = useState<any>(null);

  const [searchParams] = useSearchParams();
  const selectedDate = searchParams.get("date");

  const [tabType, setTabType] = useState<"in" | "out">("in");

  useEffect(() => {
    if (bookingId) {
      // Edit mode - ดึงข้อมูลการจองเดิม
      setIsEditMode(true);
      fetchBookingForEdit();
    } else if (routeId && selectedDate) {
      // Normal mode - ดึงข้อมูลตามปกติ
      fetchRouteTimes();
    }
  }, [routeId, bookingId, selectedDate]);

  const fetchBookingForEdit = async () => {
    setLoading(true);
    try {
      const bookingResponse = await Get(`bookingCars/${bookingId}`);
      if (bookingResponse.data?.success) {
        const bookingData = bookingResponse.data.data;
        setOriginalBookingData(bookingData);

        const firstDetail = bookingData.booking_details[0];
        const editRouteId = firstDetail.route_id;
        const editDate = bookingData.start_date;

        // ส่ง booking_id เพื่อยกเว้นจากการนับ (ใน edit mode)
        const routeResponse = await Get(
          `company-vehicles/routes/${editRouteId}/times?date=${encodeURIComponent(
            editDate
          )}&exclude_booking_id=${bookingId}`
        );

        if (routeResponse.data?.success) {
          setRouteData(routeResponse.data.data);

          const selectedSlots = bookingData.booking_details
            .map((detail) => {
              if (detail.time_slot_id) {
                return detail.time_slot_id;
              }

              const matchedTimeSlot = routeResponse.data.data.times.find(
                (slot) =>
                  slot.type === detail.booking_type &&
                  slot.time === detail.booking_time
              );
              return matchedTimeSlot?.time_slot_id || null;
            })
            .filter((id) => id !== null);

          // ใน edit mode: ใช้ selectedSlots จาก booking_details ที่ดึงมา
          // จะยกเว้นเฉพาะ booking_details ที่อยู่ใน booking ที่กำลังแก้ไข
          const alreadyBookedByOtherBookings = routeResponse.data.data.times
            .filter((slot: any) => slot.is_already_booked_by_user && slot.time_slot_id)
            .map((slot: any) => slot.time_slot_id);
          
          const allSelectedSlots = [...new Set([...selectedSlots, ...alreadyBookedByOtherBookings])];
          
          setSelectedTimeSlots(allSelectedSlots);

          setTabType(firstDetail.booking_type === "รับเข้า" ? "in" : "out");
        }
      }
    } catch (err) {
      console.error("Error fetching booking for edit:", err);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูลการจอง", "error");
    } finally {
      setLoading(false);
    }
  };

  // ฟังก์ชันเดิมสำหรับ normal mode
  const fetchRouteTimes = async () => {
    setLoading(true);
    try {
      const routeResponse = await Get(
        `company-vehicles/routes/${routeId}/times?date=${encodeURIComponent(
          selectedDate
        )}`
      );

      if (routeResponse.data?.success && routeResponse.data.data) {
        const routeData = routeResponse.data.data;
        const bookingsResponse = await Get("bookingCars/today");

        if (bookingsResponse.data?.success) {
          const allBookings = bookingsResponse.data.data || [];

          // หา booking ในวัน+สายนี้ โดย normalize date
          const bookingsOnThisDateAndRoute = allBookings.filter((b: any) => {
            const bookingDate = dayjs(b.date).format("YYYY-MM-DD");

            return (
              bookingDate === selectedDate &&
              b.route_id === routeData.route_info.route_id &&
              !b.is_skipped &&
              b.status !== "cancelled"
            );
          });

          // สร้าง map สำหรับเก็บ cancelled_by_change_request flag ตาม time slot
          const cancelledByChangeRequestMap = new Map<string, boolean>();
          bookingsOnThisDateAndRoute.forEach((b: any) => {
            if (b.cancelled_by_change_request && b.booking_type && b.time) {
              const key = `${b.booking_type}_${b.time}`;
              cancelledByChangeRequestMap.set(key, true);
            }
          });

          if (!isEditMode) {
            const bookedTimeSlotIds: string[] = [];
            routeData.times = routeData.times.map((slot: any) => {
              const hasBooked = bookingsOnThisDateAndRoute.some(
                (b: any) => b.booking_type === slot.type && b.time === slot.time && !b.cancelled_by_change_request
              );

              if (hasBooked && slot.time_slot_id) {
                bookedTimeSlotIds.push(slot.time_slot_id);
              }

              // เก็บ cancelled_by_change_request flag ใน slot
              const cancelledKey = `${slot.type}_${slot.time}`;
              const cancelledByChangeRequest = cancelledByChangeRequestMap.get(cancelledKey) || false;

              return {
                ...slot,
                is_already_booked_by_user:
                  hasBooked || slot.is_already_booked_by_user,
                cancelled_by_change_request: cancelledByChangeRequest,
              };
            });

            // เพิ่มรอบเวลาที่จองไปแล้วเข้า selectedTimeSlots (เพื่อให้ checkbox ถูก check และ disabled)
            if (bookedTimeSlotIds.length > 0) {
              setSelectedTimeSlots((prev) => {
                const newSet = new Set([...prev, ...bookedTimeSlotIds]);
                return Array.from(newSet);
              });
            }
          }
        }

        setRouteData(routeData);
      } else {
        AddAlert("ไม่สามารถดึงข้อมูลสายรถนี้ได้", "error");
      }
    } catch (err) {
      console.error("Error:", err);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  // ฟังก์ชันสำหรับจัดการการเลือก/ยกเลิกการเลือก
  const handleTimeSlotSelect = (timeSlotId: string) => {
    const selectedSlot = routeData?.times.find(
      (slot) => slot.time_slot_id === timeSlotId
    );
    if (!selectedSlot) return;

    // ถ้ารอบเวลานี้จองไปแล้ว (is_already_booked_by_user) ไม่ให้เลือก/ยกเลิก
    if (selectedSlot.is_already_booked_by_user) {
      return;
    }

    const selectedType = selectedSlot.type;

    setSelectedTimeSlots((prev) => {
      if (prev.includes(timeSlotId)) {
        return prev.filter((id) => id !== timeSlotId);
      }

      const sameTypeSlot = routeData?.times.find(
        (slot) => slot.type === selectedType
      );
      
      let userBookingCount = sameTypeSlot?.user_booking_count || 0;
      
      const alreadyBookedSlotsOfThisType = routeData?.times.filter(
        (slot) => slot.type === selectedType && slot.is_already_booked_by_user
      ).length || 0;
      
      userBookingCount = Math.max(userBookingCount, alreadyBookedSlotsOfThisType);
      
      const maxBookings = selectedSlot.max_bookings_per_type || 1;

      // นับจำนวนรอบเวลาที่เลือกใน state (เฉพาะประเภทเดียวกัน และไม่ใช่รอบที่จองไปแล้ว)
      const currentSelectedSlots = prev.filter((id) => {
        const slot = routeData?.times.find((s) => s.time_slot_id === id);
        return slot?.type === selectedType && !slot?.is_already_booked_by_user;
      });

      const currentTypeCount = currentSelectedSlots.length;

      
      // ถ้าจองไปแล้วครบจำนวนที่อนุญาตแล้ว (userBookingCount >= maxBookings)
      // (ไม่รวม booking ที่กำลังแก้ไข)
      if (userBookingCount >= maxBookings) {
        return prev; // ไม่ให้เลือกเพิ่ม
      }

      const totalCount = userBookingCount + currentTypeCount;
      const remainingSlots = maxBookings - userBookingCount;

      if (totalCount >= maxBookings) {
        // ถ้าเลือกครบจำนวนที่เหลือแล้ว ให้สลับโดยอัตโนมัติ
        // โดยลบรอบแรกที่เลือกไว้ แล้วใส่รอบใหม่แทน
        if (currentTypeCount >= remainingSlots) {
          const oldestSlotId = currentSelectedSlots[0];
          const newList = prev.filter((id) => id !== oldestSlotId);
          return [...newList, timeSlotId];
        }

        return prev;
      }

      return [...prev, timeSlotId];
    });
  };

  const handleConfirmBooking = () => {
    const newBookingTimeSlots = selectedTimeSlots.filter((timeSlotId) => {
      const slot = routeData?.times.find((s) => s.time_slot_id === timeSlotId);
      return slot && !slot.is_already_booked_by_user;
    });

    if (!isEditMode && newBookingTimeSlots.length === 0) {
      AddAlert("กรุณาเลือกรายการที่ต้องการจองอย่างน้อย 1 รายการ", "warning");
      return;
    }

    const selectedSlotData =
      routeData?.times.filter((slot) =>
        newBookingTimeSlots.includes(slot.time_slot_id)
      ) || [];

    const selectedIds = selectedSlotData
      .map((slot) => slot.time_slot_id)
      .join(",");

    if (isEditMode) {
      // Edit mode - ส่ง empty string ถ้าไม่มีการเลือก
      const editDate = originalBookingData?.start_date;
      const editRouteId = originalBookingData?.booking_details[0]?.route_id;
      navigate(
        `/confirmbooking/edit/${bookingId}?timeSlots=${selectedIds}&date=${editDate}&routeId=${editRouteId}`
      );
    } else {
      // Normal mode ต้องมีการเลือก
      if (selectedTimeSlots.length === 0) {
        AddAlert("กรุณาเลือกรายการที่ต้องการจองอย่างน้อย 1 รายการ", "warning");
        return;
      }
      navigate(
        `/confirmbooking/${routeId}?timeSlots=${selectedIds}&date=${selectedDate}`
      );
    }
  };

  // ฟังก์ชันสำหรับล้างการเลือกทั้งหมด (แต่ไม่ลบรอบเวลาที่จองไปแล้ว)
  const handleClearSelection = () => {
    const bookedTimeSlots = selectedTimeSlots.filter((timeSlotId) => {
      const slot = routeData?.times.find((s) => s.time_slot_id === timeSlotId);
      return slot && slot.is_already_booked_by_user;
    });
    setSelectedTimeSlots(bookedTimeSlots);
  };

  const renderPassengerIcons = (passengers: number, total: number) => {
    const rate = passengers / total;
    return (
      <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
        {[0, 1, 2].map((i) => (
          <Icon.Person
            key={i}
            sx={{
              color: i < rate * 3 ? "#555" : "#CCC",
              opacity: i < rate * 3 ? 1 : 0.5,
              fontSize: 18,
            }}
          />
        ))}
      </Box>
    );
  };

  const getTypeColor = (type: string) => {
    return type === "รับเข้า" ? "#4caf50" : "#ff9800";
  };

  const getTypeBackgroundColor = (type: string) => {
    return type === "รับเข้า" ? "#e8f5e9" : "#fff3e0";
  };

  const getBusIconFilter = (type: string) => {
    // ถ้าเป็นรอบรับเข้า ใช้สีเขียว
    if (type === "รับเข้า") {
      return "brightness(0) saturate(100%) invert(48%) sepia(79%) saturate(2476%) hue-rotate(86deg) brightness(118%) contrast(119%)";
    }
    // ถ้าเป็นรอบส่งกลับ ใช้สีส้ม
    return "brightness(0) saturate(100%) invert(56%) sepia(75%) saturate(1000%) hue-rotate(360deg) brightness(100%) contrast(106%)";
  };

  const getDisplayDate = () => {
    if (isEditMode && originalBookingData) {
      return originalBookingData.start_date;
    }
    return selectedDate;
  };

  // Helper function สำหรับคำนวณ disableTimeSlot
  const calculateDisableTimeSlot = (
    slotTime: string,
    bookingDate: string,
    cancelledByChangeRequest: boolean = false
  ): boolean => {
    // ถ้าถูกยกเลิกเพราะรับแจ้งเปลี่ยนแปลง → อนุญาตให้จองใหม่ได้แม้เลย 14:00
    if (cancelledByChangeRequest) {
      return false;
    }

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

  const isAllTimeSlotsDisabled = useMemo(() => {
    if (!routeData) return false;

    const slots = routeData.times.filter((slot) =>
      tabType === "in" ? slot.type === "รับเข้า" : slot.type === "รับออก"
    );

    return slots.every((slot) => {
      const cancelledByChangeRequest = (slot as any).cancelled_by_change_request || false;
      const disableTimeSlot = calculateDisableTimeSlot(
        slot.time,
        selectedDate || "",
        cancelledByChangeRequest
      );

      // เช็คว่าจองประเภทนี้ครบจำนวนที่อนุญาตแล้วหรือไม่
      const hasBookedThisTypeMax = routeData.times.some(
        (s) =>
          s.type === slot.type &&
          s.user_booking_count >= s.max_bookings_per_type
      );

      // สรุปเงื่อนไข disable ทั้งหมด
      return (
        // slot.is_full ||
        !slot.can_book_more ||
        hasBookedThisTypeMax ||
        disableTimeSlot
      );
    });
  }, [routeData, tabType, selectedDate, isEditMode]);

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
      <ProfileComponent
        profileImage={auth?.user?.profile_image || profileImage}
        showName={true}
        greeting="สวัสดี"
        showHistoryButton={true}
        containerSx={{ mt: 2 }}
      />

      <Box
        sx={{
          mb: 2,
          display: "flex",
          justifyContent: "space-between",
          alignItems: "center",
          flexWrap: "wrap",
        }}
      >
      <Box sx={{ flex: 1 }}>
        <Typography
          sx={{ fontWeight: "bold", fontSize: "22px", color: "#2E3A8C" }}
        >
          {isEditMode ? "แก้ไขการจอง" : "รายการรถที่จอง"}
        </Typography>
        <Typography sx={{ fontSize: "16px", color: "#666", mt: 1 }}>
          วันที่: {toDate(getDisplayDate(), 1, "th")}
        </Typography>
      </Box>

      {/* แสดงจำนวนที่เลือก (เฉพาะรอบเวลาที่ยังไม่จอง) */}
      {(() => {
        const newBookingCount = selectedTimeSlots.filter((timeSlotId) => {
          const slot = routeData?.times.find((s) => s.time_slot_id === timeSlotId);
          return slot && !slot.is_already_booked_by_user;
        }).length;
        return newBookingCount > 0 ? (
          <Badge badgeContent={newBookingCount} color="success">
            <Icon.BookmarkAdded sx={{ color: "#2E3A8C" }} />
          </Badge>
        ) : null;
      })()}
      </Box>

      <Box sx={{ display: "flex", width: "100%", mb: 2, zIndex: 2 }}>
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

      <Box
        sx={{
          position: "absolute",
          top: "210px",
          left: 0,
          right: 0,
          bottom: 0,
          backgroundImage: `url(${mapBackground})`,
          backgroundSize: "cover",
          backgroundPosition: "center",
          width: "100vw",
          height: "calc(100vh - 140px)",
          zIndex: 0,
          marginLeft: "calc(-50vw + 50%)",
          pointerEvents: "none",
        }}
      />

      <Box
        sx={{
          position: "relative",
          zIndex: 1,
          width: "100%",
          flex: 1,
          display: "flex",
          flexDirection: "column",
          pb: selectedTimeSlots.length > 0 ? 10 : 2,
        }}
      >
        {loading ? (
          <Box
            sx={{
              bgcolor: "#fff",
              borderRadius: "16px",
              boxShadow: 2,
              p: 4,
              display: "flex",
              justifyContent: "center",
            }}
          >
            <CircularProgress />
          </Box>
        ) : !routeData ? (
          <Box
            sx={{
              bgcolor: "#fff",
              borderRadius: "16px",
              boxShadow: 2,
              p: 4,
              textAlign: "center",
            }}
          >
            <Icon.DirectionsBus
              sx={{ fontSize: 64, color: "#e0e0e0", mb: 2 }}
            />
            <Typography variant="h6" color="textSecondary">
              ไม่มีข้อมูลสายรถนี้
            </Typography>
          </Box>
        ) : (
          <Box sx={{ bgcolor: "#fff", borderRadius: 3, boxShadow: 2, p: 2 }}>
            <List sx={{ p: 0 }}>
              {routeData.times
                .filter((timeSlot) => {
                  if (tabType === "in") return timeSlot.type === "รับเข้า";
                  if (tabType === "out") return timeSlot.type === "รับออก";
                  return false;
                })
                .map((timeSlot, index) => {
                  const sameTypeSlot = routeData.times.find(
                    (slot) => slot.type === timeSlot.type
                  );
                  
                  let userBookingCount = sameTypeSlot?.user_booking_count || 0;
                  
                  const alreadyBookedSlotsOfThisType = routeData.times.filter(
                    (slot) => slot.type === timeSlot.type && slot.is_already_booked_by_user
                  ).length;
                  
                  userBookingCount = Math.max(userBookingCount, alreadyBookedSlotsOfThisType);
                  
                  const maxBookings = sameTypeSlot?.max_bookings_per_type || 1;
                  const hasBookedThisTypeMax = userBookingCount >= maxBookings;

                  const isAlreadyBooked = timeSlot.is_already_booked_by_user;
                  const cancelledByChangeRequest = (timeSlot as any).cancelled_by_change_request || false;

                  // ถ้ารอบเวลานี้จองไปแล้ว ให้ check ไว้เสมอ
                  const isSelected = isAlreadyBooked || selectedTimeSlots.includes(
                    timeSlot.time_slot_id
                  );


                  const disableTimeSlot = calculateDisableTimeSlot(
                    timeSlot.time,
                    selectedDate || "",
                    cancelledByChangeRequest
                  );
                  
                  const now = dayjs();
                  const today = now.format("YYYY-MM-DD");
                  const selDay = dayjs(selectedDate || "").format("YYYY-MM-DD");
                  const diffDays = dayjs(selDay).diff(dayjs(today), "day");
                  
                  const isEditingThisSlot = isEditMode && originalBookingData?.booking_details?.some(
                    (detail: any) => 
                      detail.booking_type === timeSlot.type && 
                      detail.booking_time === timeSlot.time
                  );

                  const isDisabled = isEditMode
                    // ? timeSlot.is_full ||
                    ? isAlreadyBooked ||
                      diffDays < 0 ||
                      disableTimeSlot
                    // : timeSlot.is_full ||
                    : isAlreadyBooked ||
                      !timeSlot.can_book_more ||
                      hasBookedThisTypeMax ||
                      disableTimeSlot;

                  return (
                    <Box key={`${timeSlot.time_slot_id}-${index}`}>
                      <ListItem
                        onClick={() =>
                          !isDisabled &&
                          handleTimeSlotSelect(timeSlot.time_slot_id)
                        }
                        sx={{
                          py: 2,
                          px: 3,
                          display: "flex",
                          flexWrap: "wrap",
                          alignItems: "center",
                          gap: 2,
                          color: "#000",
                          cursor: isDisabled ? "not-allowed" : "pointer",
                          "&:hover": {
                            bgcolor: isDisabled ? "transparent" : "#f5f5f5",
                          },
                          opacity: isDisabled ? 0.6 : 1,
                          borderRadius: 2,
                          mb: 1,
                          bgcolor: isSelected ? "#e3f2fd" : "transparent",
                          border: isSelected
                            ? "2px solid #2196f3"
                            : "2px solid transparent",
                        }}
                      >
                        <Checkbox
                          checked={isSelected}
                          disabled={isDisabled}
                          sx={{ p: 0, mr: 1 }}
                          color="primary"
                        />

                        <Box
                          component="img"
                          src={logoBus}
                          sx={{
                            width: 36,
                            height: 36,
                            filter: getBusIconFilter(timeSlot.type),
                          }}
                        />

                        <Chip
                          label={`${timeSlot.number_car} / ${timeSlot.time}`}
                          sx={{
                            bgcolor: "#f5f5f5",
                            borderRadius: "16px",
                            fontSize: "14px",
                            fontWeight: "bold",
                            height: "auto",
                          }}
                        />

                        <Chip
                          label={timeSlot.type}
                          sx={{
                            bgcolor: getTypeBackgroundColor(timeSlot.type),
                            color: getTypeColor(timeSlot.type),
                            borderRadius: "16px",
                            fontSize: "14px",
                            fontWeight: "bold",
                            height: "auto",
                          }}
                        />

                        <Box sx={{ flexGrow: 1 }} />
                        {/* {timeSlot.is_full && (
                          <Chip
                            label="เต็ม"
                            size="small"
                            sx={{
                              bgcolor: "#ffebee",
                              color: "#c62828",
                              fontSize: "12px",
                            }}
                          />
                        )} */}

                        {/* แสดง Chip "รอบที่จองไว้ก่อนหน้า" สำหรับรอบที่กำลังแก้ไข */}
                        {isEditingThisSlot && (
                          <Chip
                            label="รอบที่จองไว้ก่อนหน้า"
                            size="small"
                            sx={{
                              bgcolor: "#fff3e0",
                              color: "#e65100",
                              fontSize: "12px",
                              fontWeight: "bold",
                            }}
                          />
                        )}
                        
                        {/* แสดง Chip "จองแล้ว" สำหรับรอบที่จองโดย booking อื่น */}
                        {timeSlot.is_already_booked_by_user && !isEditingThisSlot && (
                          <Chip
                            label={
                              timeSlot.max_bookings_per_type > 1
                                ? `คุณจองรอบนี้แล้ว`
                                : "คุณจองรอบนี้แล้ว"
                            }
                            size="small"
                            sx={{
                              bgcolor: timeSlot.can_book_more
                                ? "#e8f5e9"
                                : "#fff3e0",
                              color: timeSlot.can_book_more
                                ? "#2e7d32"
                                : "#ef6c00",
                              fontSize: "12px",
                            }}
                          />
                        )}

                        {renderPassengerIcons(
                          timeSlot.booked_seats,
                          timeSlot.total_seat
                        )}

                        <Box
                          sx={{
                            display: "flex",
                            flexDirection: "column",
                            alignItems: "center",
                          }}
                        >
                          <Typography
                            sx={{ fontSize: "12px", color: "#666", mb: -1 }}
                          >
                            คนจอง
                          </Typography>
                          <Typography
                            sx={{
                              fontWeight: "bold",
                              fontSize: "18px",
                              textAlign: "center",
                              color:
                                timeSlot.occupancy_rate >= 0.8
                                  ? "#e53935"
                                  : "#000",
                            }}
                          >
                            {timeSlot.booked_seats}/{timeSlot.total_seat}
                          </Typography>
                        </Box>
                      </ListItem>

                      {index < routeData.times.length - 1 && (
                        <Divider
                          sx={{
                            my: 1,
                            borderColor: "#e0e0e0",
                            opacity: 0.8,
                          }}
                        />
                      )}
                    </Box>
                  );
                })}
            </List>
          </Box>
        )}

        {/* ปุ่มด้านล่างสำหรับจองและล้างการเลือก */}
        {(() => {
          const newBookingCount = selectedTimeSlots.filter((timeSlotId) => {
            const slot = routeData?.times.find((s) => s.time_slot_id === timeSlotId);
            return slot && !slot.is_already_booked_by_user;
          }).length;
          return (newBookingCount > 0 || isEditMode) && !isAllTimeSlotsDisabled;
        })() && (
            <Box
              sx={{
                position: "fixed",
                bottom: 0,
                left: 0,
                right: 0,
                bgcolor: "#fff",
                borderTop: "1px solid #e0e0e0",
                p: 2,
                display: "flex",
                gap: 2,
                zIndex: 1000,
                boxShadow: "0 -2px 10px rgba(0,0,0,0.1)",
              }}
            >
              <Button
                variant="outlined"
                onClick={handleClearSelection}
                sx={{
                  flex: 1,
                  py: 1.5,
                  borderColor: "#666",
                  color: "#666",
                  "&:hover": {
                    borderColor: "#333",
                    bgcolor: "#f5f5f5",
                  },
                }}
              >
                ล้างทั้งหมด
              </Button>
              <Button
                variant="contained"
                onClick={handleConfirmBooking}
                sx={{
                  flex: 2,
                  py: 1.5,
                  bgcolor: "#2E3A8C",
                  "&:hover": {
                    bgcolor: "#1e2a5e",
                  },
                }}
              >
                {(() => {
                  const newBookingCount = selectedTimeSlots.filter((timeSlotId) => {
                    const slot = routeData?.times.find((s) => s.time_slot_id === timeSlotId);
                    return slot && !slot.is_already_booked_by_user;
                  }).length;
                  return isEditMode
                    ? newBookingCount === 0
                      ? "บันทึก"
                      : `อัพเดตการจอง ${newBookingCount} รายการ`
                    : `จอง ${newBookingCount} รายการ`;
                })()}
              </Button>
            </Box>
          )}
      </Box>

      {isAllTimeSlotsDisabled && (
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
          <Box sx={{ textAlign: "right" }}>
            <Typography fontSize={13} color="error" sx={{ lineHeight: 1 }}>
              ติดต่อเบอร์โทร ฝั่งแอดมิน ลูกค้า
            </Typography>
          </Box>
        </Box>
      )}
    </AppLayout>
  );
};

export default Reservation;
