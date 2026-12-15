import { useEffect, useState, useContext } from "react";
import {
  Box,
  Typography,
  Button,
  Divider,
  CircularProgress,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
} from "@mui/material";
import { useNavigate, useParams, useSearchParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext, ToolsContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import dayjs, { Dayjs } from "dayjs";

// Interface สำหรับ Weekly Booking
interface WeeklyBookingData {
  date: string;
  dayName: string;
  booking_type: string;
  booking_time: string;
  is_skip: boolean;
}

// Interface สำหรับข้อมูลที่จะได้จาก API (Normal Mode)
interface RouteTimeSlot {
  time: string;
  type: string;
  type_en: string;
  registration_car: string;
  number_car: string;
  total_seat: number;
  booked_seats: number;
  available_seats: number;
  occupancy_rate: number;
  is_full: boolean;
  booking_count: number;
  time_slot_id: string;
  arrival_time?: string | null; //เวลาถึงที่หมายสถานีสุดท้าย
  arrival_station?: string | null; // ชื่อสถานีสุดท้าย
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

interface ApiResponse {
  route_info: RouteInfo;
  vehicle_info: VehicleInfo;
  times: RouteTimeSlot[];
}

const ConfirmBooking = () => {
  const { toDate } = useContext(ToolsContext);
  const navigate = useNavigate();
  const { routeId: routeIdParam, bookingId } = useParams();
  const [searchParams] = useSearchParams();
  const routeIdQuery = searchParams.get("routeId");

  const effectiveRouteId = routeIdQuery ?? routeIdParam ?? "";

  const { Get, Post, Put } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const { auth } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [routeData, setRouteData] = useState<ApiResponse | null>(null);
  const [selectedTimeSlots, setSelectedTimeSlots] = useState<RouteTimeSlot[]>(
    []
  );
  const [submitting, setSubmitting] = useState(false);
  const [showSuccessDialog, setShowSuccessDialog] = useState(false);

  // ตรวจสอบโหมด
  const mode = searchParams.get("mode");
  const isWeeklyMode = mode === "weekly";
  const isEditMode = !!bookingId;

  // สำหรับ Weekly Mode
  const [weeklyBookingsData, setWeeklyBookingsData] = useState<
    WeeklyBookingData[]
  >([]);

  // สำหรับ Normal Mode
  const timeSlotIds =
    searchParams
      .get("timeSlots")
      ?.split(",")
      .filter((id) => id.trim() !== "") || [];
  const selectedDate = searchParams.get("date");

  useEffect(() => {
    if (isWeeklyMode) {
      // Weekly Mode
      const bookingsParam = searchParams.get("bookings");
      if (bookingsParam) {
        try {
          const parsed = JSON.parse(decodeURIComponent(bookingsParam));
          setWeeklyBookingsData(parsed);
          fetchRouteDataForWeekly();
        } catch (err) {
          console.error("Error parsing bookings:", err);
          AddAlert("ข้อมูลการจองไม่ถูกต้อง", "error");
          navigate(-1);
        }
      } else {
        AddAlert("ไม่พบข้อมูลการจอง", "error");
        navigate(-1);
      }
    } else {
      // Normal Mode
      if (!effectiveRouteId) {
        AddAlert("ไม่พบรหัสสายรถ (routeId)", "error");
        navigate(-1);
        return;
      }
      fetchRouteData(effectiveRouteId);
    }
  }, [effectiveRouteId, bookingId, selectedDate, isWeeklyMode]);

  const fetchRouteDataForWeekly = async () => {
    if (!effectiveRouteId) {
      AddAlert("ไม่พบรหัสสายรถ (routeId)", "error");
      navigate(-1);
      return;
    }
    setLoading(true);
    try {
      const today = dayjs().format("YYYY-MM-DD");
      const response = await Get(
        `company-vehicles/routes/${effectiveRouteId}/times?date=${encodeURIComponent(
          today
        )}`
      );

      if (response.data?.success) {
        setRouteData(response.data.data);
      }
    } catch (err) {
      console.error("Error:", err);
      AddAlert("เกิดข้อผิดพลาดในการดึงข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  const fetchRouteData = (targetRouteId: string) => {
    if (!targetRouteId) {
      AddAlert("ไม่พบรหัสสายรถ (routeId)", "error");
      navigate(-1);
      return;
    }
    setLoading(true);

    const editMode = !!bookingId;

    if (!editMode && timeSlotIds.length === 0) {
      AddAlert("ไม่มีรายการที่เลือก", "error");
      navigate(-1);
      return;
    }

    Get(
      `company-vehicles/routes/${targetRouteId}/times?date=${encodeURIComponent(
        selectedDate ?? ""
      )}`
    )
      .then((response) => {
        if (response.data?.success && response.data.data) {
          const data = response.data.data;
          setRouteData(data);

          if (editMode && timeSlotIds.length === 0) {
            setSelectedTimeSlots([]);
            return;
          }

          const foundTimeSlots = data.times.filter((slot: RouteTimeSlot) =>
            timeSlotIds.includes(slot.time_slot_id)
          );

          if (foundTimeSlots.length > 0) {
            setSelectedTimeSlots(foundTimeSlots);
          } else {
            AddAlert("ไม่พบข้อมูลรอบเวลาที่เลือก", "error");
            navigate(-1);
          }
        } else {
          AddAlert("ไม่สามารถโหลดข้อมูลรถได้", "error");
          navigate(-1);
        }
      })
      .catch((err) => {
        console.error("Error:", err);
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
        navigate(-1);
      })
      .finally(() => {
        setLoading(false);
      });
  };

  const handleConfirmBookings = () => {
    if (isWeeklyMode) {
      if (weeklyBookingsData.length === 0) {
        AddAlert("ไม่มีรายการที่ต้องการจอง", "error");
        return;
      }

      setSubmitting(true);

      const weeklyPayload = weeklyBookingsData.map((b) => ({
        date: b.date,
        booking_type: b.booking_type,
        booking_time: b.booking_time,
        is_skip: b.is_skip || false,
      }));

      const body = {
        route_id: parseInt(effectiveRouteId!),
        start_date: weeklyBookingsData[0].date,
        end_date: weeklyBookingsData[weeklyBookingsData.length - 1].date,
        weekly_bookings: weeklyPayload,
        notes: isEditMode ? "แก้ไขการจองรายสัปดาห์" : "",
      };

      const req = isEditMode
        ? Put(`bookingCars/${bookingId}/weekly-update`, body)
        : Post("bookingCars/weekly-batch", body);

      req
        .then((response) => {
          if (response.data?.success) {
            const summary = response.data.data?.summary;
            const successCount =
              summary?.successful_count ??
              weeklyBookingsData.filter((b) => !b.is_skip && b.booking_time)
                .length;
            const failedCount = summary?.failed_count ?? 0;

            if (failedCount > 0) {
              AddAlert(
                `${
                  isEditMode ? "แก้ไขสำเร็จ" : "จองสำเร็จ"
                } ${successCount} รายการ (ไม่สำเร็จ ${failedCount} รายการ)`,
                "warning"
              );
            } else {
              AddAlert(
                `${
                  isEditMode ? "แก้ไขสำเร็จ" : "จองสำเร็จ"
                } ${successCount} รายการ`,
                "success"
              );
            }
            setShowSuccessDialog(true);
          } else {
            AddAlert(
              response.data?.message || "ไม่สามารถดำเนินการได้",
              "error"
            );
          }
        })
        .catch((err) => {
          console.error("Weekly Booking Error:", err);
          AddAlert(
            err.response?.data?.message || "ไม่สามารถดำเนินการได้",
            "error"
          );
        })
        .finally(() => setSubmitting(false));

      return;
    } else {
      // Normal Mode
      if (!isEditMode && selectedTimeSlots.length === 0) {
        AddAlert("ข้อมูลการจองไม่ครบถ้วน", "error");
        return;
      }

      if (isEditMode && selectedTimeSlots.length === 0) {
        setSubmitting(true);

        Put(`bookingCars/${bookingId}/batch-update`, {
          bookings: [],
          notes: `ลบการจองทั้งหมดเมื่อ ${dayjs().format(
            "YYYY-MM-DD HH:mm:ss"
          )}`,
        })
          .then((response) => {
            if (response.data?.success) {
              AddAlert("ลบการจองสำเร็จ", "success");
              setShowSuccessDialog(true);
            } else {
              AddAlert(
                response.data?.message || "เกิดข้อผิดพลาดในการลบการจอง",
                "error"
              );
            }
          })
          .catch((err) => {
            console.error("Delete Booking Error:", err);
            AddAlert(
              err.response?.data?.message || "ไม่สามารถลบการจองได้",
              "error"
            );
          })
          .finally(() => {
            setSubmitting(false);
          });

        return;
      }

      if (selectedTimeSlots.length === 0 || !routeData) {
        AddAlert("ข้อมูลการจองไม่ครบถ้วน", "error");
        return;
      }

      // const fullSlots = selectedTimeSlots.filter((slot) => slot.is_full);
      // if (fullSlots.length > 0) {
      //   AddAlert("มีรายการที่รถเต็มแล้ว ไม่สามารถจองได้", "error");
      //   return;
      // }

      setSubmitting(true);

      const formattedDate = selectedDate
        ? dayjs(selectedDate).format("YYYY-MM-DD")
        : null;
      if (!formattedDate) {
        AddAlert("ไม่พบวันที่ที่เลือก", "error");
        setSubmitting(false);
        return;
      }

      const targetRouteId = effectiveRouteId;

      const bookingRequests = selectedTimeSlots.map((timeSlot) => ({
        route_id: parseInt(targetRouteId!),
        booking_type: timeSlot.type,
        booking_time: timeSlot.time,
        seat: 1,
        is_full_car: false,
        time_slot_id: timeSlot.time_slot_id,
        booking_date: formattedDate,
        from_line: true,
      }));

      if (isEditMode) {
        Put(`bookingCars/${bookingId}/batch-update`, {
          bookings: bookingRequests,
          notes: `แก้ไขการจองเมื่อ ${dayjs().format("YYYY-MM-DD HH:mm:ss")}`,
        })
          .then((response) => {
            if (response.data?.success) {
              const summary = response.data.data?.summary;
              if (summary?.failed_count > 0) {
                AddAlert(
                  `แก้ไขการจองสำเร็จ ${summary.successful_count} รายการ (ไม่สำเร็จ ${summary.failed_count} รายการ)`,
                  "warning"
                );
              } else {
                AddAlert(
                  `แก้ไขการจองสำเร็จ ${selectedTimeSlots.length} รายการ`,
                  "success"
                );
              }
              setShowSuccessDialog(true);
            } else {
              AddAlert(
                response.data?.message || "เกิดข้อผิดพลาดในการแก้ไขการจอง",
                "error"
              );
            }
          })
          .catch((err) => {
            console.error("Booking Update Error:", err);
            AddAlert(
              err.response?.data?.message || "ไม่สามารถแก้ไขการจองได้",
              "error"
            );
          })
          .finally(() => {
            setSubmitting(false);
          });
      } else {
        Post("bookingCars/batch", { bookings: bookingRequests })
          .then((response) => {
            if (response.data?.success) {
              AddAlert(
                `จองที่นั่งเรียบร้อย ${selectedTimeSlots.length} รายการ`,
                "success"
              );
              setShowSuccessDialog(true);
            } else {
              AddAlert(response.data?.message || "ไม่สามารถจองได้", "error");
            }
          })
          .catch((err) => {
            console.error("Booking Error:", err);
            AddAlert(err.response?.data?.message || "ไม่สามารถจองได้", "error");
          })
          .finally(() => {
            setSubmitting(false);
          });
      }
    }
  };

  const handleGoHome = () => {
    setShowSuccessDialog(false);
    navigate(EMPLOYEE_HOME_PATH);
  };

  const handleBookMore = () => {
    setShowSuccessDialog(false);
    navigate(isWeeklyMode ? "/chooseBus?mode=weekly" : "/chooseBus");
  };

  const getTotalSeats = () => {
    return selectedTimeSlots.reduce((total) => total + 1, 0);
  };

  const getTypeColor = (type: string) => {
    return type === "รับเข้า" ? "#4caf50" : "#ff9800";
  };

  const getTypeBackgroundColor = (type: string) => {
    return type === "รับเข้า" ? "#e8f5e9" : "#fff3e0";
  };

  const validWeeklyCount = weeklyBookingsData.filter(
    (b) => !b.is_skip && b.booking_time
  ).length;

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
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
        greeting="สวัสดี"
        showEdit={true}
        showHistoryButton={true}
        containerSx={{ mt: 2 }}
      />

      {loading ? (
        <Box sx={{ display: "flex", justifyContent: "center", mt: 10 }}>
          <CircularProgress />
        </Box>
      ) : isWeeklyMode ? (
        // ============ Weekly Mode Display ============
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 3,
            mb: 5,
            zIndex: 10,
            position: "relative",
          }}
        >
          <Box
            sx={{
              width: "100%",
              maxWidth: 400,
              borderRadius: 3,
              border: "1px solid #ddd",
              px: 3,
              py: 4,
              bgcolor: "#fff",
              boxShadow: 2,
              zIndex: 5,
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{ fontWeight: "bold", color: "#000", mb: 5 }}
            >
              ยืนยันการจองรายสัปดาห์
            </Typography>

            {routeData && (
              <>
                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "center",
                    width: "100%",
                  }}
                >
                  <Box
                    sx={{
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "flex-start",
                      px: 2,
                    }}
                  >
                    <Typography sx={{ color: "#4CAF50", fontWeight: "bold" }}>
                      รหัสสาย : {routeData.route_info.route_code}
                    </Typography>
                    <Typography
                      sx={{ color: "#4CAF50", fontSize: 14, mt: 0.5 }}
                    >
                      ชื่อสาย : {routeData.route_info.route_name}
                    </Typography>
                  </Box>
                </Box>

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 3 }} />
              </>
            )}

            {/* รายการจองแยกตามวัน (ไม่แสดงวันที่ skip) */}
            {weeklyBookingsData
              .filter((booking) => !booking.is_skip && booking.booking_time)
              .map((booking, index, filteredArray) => (
                <Box key={`${booking.date}-${index}`}>
                  <Typography
                    sx={{
                      fontWeight: "bold",
                      color: "#2E3A8C",
                      textAlign: "center",
                      mb: 2,
                      fontSize: 16,
                    }}
                  >
                    {booking.dayName} ({toDate(booking.date, 1, "th")})
                  </Typography>

                  <Box
                    sx={{
                      display: "flex",
                      justifyContent: "space-between",
                      mb: 1,
                      py: 2,
                      mx: 4,
                    }}
                  >
                    <Typography
                      sx={{
                        fontWeight: "bold",
                        color: "#000",
                        textDecoration: "underline",
                      }}
                    >
                      ประเภท
                    </Typography>
                    <Typography sx={{ color: "#000" }}>
                      {booking.booking_type}
                    </Typography>
                  </Box>

                  <Box
                    sx={{
                      display: "flex",
                      justifyContent: "space-between",
                      mb: 1,
                      py: 2,
                      mx: 4,
                    }}
                  >
                    <Typography
                      sx={{
                        fontWeight: "bold",
                        color: "#000",
                        textDecoration: "underline",
                      }}
                    >
                      เวลา
                    </Typography>
                    <Typography sx={{ color: "#000" }}>
                      {booking.booking_time} น.
                    </Typography>
                  </Box>

                  {index < filteredArray.length - 1 && (
                    <Divider
                      sx={{
                        my: 3,
                        mx: 4,
                        borderBottomWidth: 2,
                        borderColor: "#e0e0e0",
                      }}
                    />
                  )}
                </Box>
              ))}

            <Divider sx={{ my: 3, mx: 4, borderBottomWidth: 3 }} />

            <Box sx={{ textAlign: "center", mb: 3 }}>
              <Typography sx={{ color: "#666", fontSize: 14 }}>
                รวม{" "}
                {
                  weeklyBookingsData.filter((b) => !b.is_skip && b.booking_time)
                    .length
                }{" "}
                รายการ
              </Typography>
            </Box>
          </Box>
        </Box>
      ) : !routeData || (!isEditMode && selectedTimeSlots.length === 0) ? (
        <Typography sx={{ textAlign: "center", mt: 5 }}>
          ไม่พบข้อมูลการจอง
        </Typography>
      ) : (
        // ============ Normal Mode Display ============
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 3,
            mb: 5,
            zIndex: 10,
            position: "relative",
          }}
        >
          <Box
            sx={{
              width: "100%",
              maxWidth: 400,
              borderRadius: 3,
              border: "1px solid #ddd",
              px: 3,
              py: 4,
              bgcolor: "#fff",
              boxShadow: 2,
              zIndex: 5,
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{ fontWeight: "bold", color: "#000", mb: 5 }}
            >
              {isEditMode
                ? selectedTimeSlots.length === 0
                  ? "ยกเลิกการจอง"
                  : "แก้ไขการจอง"
                : "ยืนยันการจอง"}
            </Typography>

            {/* Date */}
            <Box
              sx={{ display: "flex", justifyContent: "center", width: "100%" }}
            >
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "flex-start",
                  px: 2,
                }}
              >
                <Typography
                  sx={{
                    color: "#000",
                    fontWeight: "bold",
                    borderBottom: "1px solid #000",
                  }}
                >
                  วันที่ {selectedDate ? toDate(selectedDate, 1, "th") : "-"}
                </Typography>
              </Box>
            </Box>

            <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 3 }} />

            {/* Route Info */}
            <Box
              sx={{ display: "flex", justifyContent: "center", width: "100%" }}
            >
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "flex-start",
                  px: 2,
                }}
              >
                <Typography sx={{ color: "#4CAF50", fontWeight: "bold" }}>
                  รหัสสาย : {routeData.route_info.route_code}
                </Typography>
                <Typography sx={{ color: "#4CAF50", fontSize: 14, mt: 0.5 }}>
                  ชื่อสาย : {routeData.route_info.route_name}
                </Typography>
              </Box>
            </Box>

            <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 3 }} />

            {/* Time Slots List */}
            {selectedTimeSlots.map((timeSlot, index) => (
              <Box key={timeSlot.time_slot_id}>
                <Typography
                  sx={{
                    fontWeight: "bold",
                    color: "#2E3A8C",
                    textAlign: "center",
                    mb: 2,
                    fontSize: 16,
                  }}
                >
                  {selectedTimeSlots.length > 1
                    ? `รายการที่ ${index + 1} (${timeSlot.type})`
                    : `รายการ (${timeSlot.type})`}
                  {/* {timeSlot.is_full && (
                    <span style={{ color: "#e53935", marginLeft: 8 }}>
                      (รถเต็ม)
                    </span>
                  )} */}
                </Typography>

                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "space-between",
                    mb: 1,
                    py: 2,
                    mx: 4,
                  }}
                >
                  <Typography
                    sx={{
                      fontWeight: "bold",
                      color: "#000",
                      textDecoration: "underline",
                    }}
                  >
                    เวลามาถึง
                  </Typography>
                  <Typography sx={{ color: "#000" }}>
                    {timeSlot.time} น.
                  </Typography>
                </Box>

                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "space-between",
                    mb: 1,
                    py: 2,
                    mx: 4,
                  }}
                >
                  <Typography
                    sx={{
                      fontWeight: "bold",
                      color: "#000",
                      textDecoration: "underline",
                    }}
                  >
                    ถึงที่หมาย
                  </Typography>
                  <Typography sx={{ color: "#000", textAlign: "right" }}>
                    {(timeSlot.arrival_time ?? timeSlot.time) + " น."}
                    {timeSlot.arrival_station ? (
                      <span
                        style={{
                          display: "block",
                          fontSize: 12,
                          color: "#666",
                        }}
                      >
                        (สถานี: {timeSlot.arrival_station})
                      </span>
                    ) : null}
                  </Typography>
                </Box>

                {index < selectedTimeSlots.length - 1 && (
                  <Divider
                    sx={{
                      my: 3,
                      mx: 4,
                      borderBottomWidth: 2,
                      borderColor: "#e0e0e0",
                    }}
                  />
                )}
              </Box>
            ))}

            <Divider sx={{ my: 3, mx: 4, borderBottomWidth: 3 }} />

            {/* Summary Info */}
            <Box sx={{ textAlign: "center", mb: 3 }}>
              {/* {selectedTimeSlots.some((slot) => slot.is_full) && (
                <Typography sx={{ color: "#e53935", fontSize: 12, mt: 1 }}>
                  มีรายการที่รถเต็มแล้ว ไม่สามารถจองได้
                </Typography>
              )} */}
            </Box>
          </Box>
        </Box>
      )}

      {/* ปุ่มยืนยัน */}
      {!loading &&
        (selectedTimeSlots.length > 0 || isEditMode || isWeeklyMode) && (
          <Box
            sx={{
              width: "100%",
              maxWidth: 400,
              margin: "0 auto",
              display: "flex",
              gap: 2,
              mt: 3,
              mb: 3,
              px: 3,
            }}
          >
            <Button
              fullWidth
              variant="contained"
              disableElevation
              // disabled={
              //   submitting ||
              //   (!isWeeklyMode &&
              //     selectedTimeSlots.some((slot) => slot.is_full))
              // }
              disabled={submitting}
              sx={{
                // bgcolor:
                //   !isWeeklyMode &&
                //   selectedTimeSlots.some((slot) => slot.is_full)
                //     ? "#ccc"
                //     : "#f28b82",
                bgcolor: "#f28b82",
                color: "#2E3A8C",
                fontWeight: "bold",
                borderRadius: 3,
                py: 1.5,
                "&:hover": {
                  // bgcolor:
                  //   !isWeeklyMode &&
                  //   selectedTimeSlots.some((slot) => slot.is_full)
                  //     ? "#ccc"
                  //     : "#e57373",
                  bgcolor: "#e57373",
                },
              }}
              onClick={handleConfirmBookings}
            >
              {/* {!isWeeklyMode && selectedTimeSlots.some((slot) => slot.is_full)
                ? "ไม่สามารถจองได้"
                : isWeeklyMode */}
              {isWeeklyMode
                ? "ยืนยันการจองรายสัปดาห์"
                : isEditMode
                ? selectedTimeSlots.length === 0
                  ? "ยืนยันการยกเลิก"
                  : "ยืนยันการแก้ไข"
                : "ยืนยันการจอง"}
            </Button>

            <Button
              fullWidth
              variant="contained"
              disableElevation
              disabled={submitting}
              sx={{
                bgcolor: "#cfd8dc",
                color: "#2E3A8C",
                fontWeight: "bold",
                borderRadius: 3,
                py: 1.5,
                "&:hover": { bgcolor: "#b0bec5" },
              }}
              onClick={() => navigate(-1)}
            >
              ยกเลิก
            </Button>
          </Box>
        )}

      {/* Loading Overlay */}
      {submitting && (
        <Box
          sx={{
            position: "fixed",
            top: 0,
            left: 0,
            right: 0,
            bottom: 0,
            bgcolor: "rgba(255, 255, 255, 0.3)",
            display: "flex",
            flexDirection: "column",
            justifyContent: "center",
            alignItems: "center",
            zIndex: 9999,
          }}
        >
          <CircularProgress size={50} sx={{ color: "#2E3A8C" }} />
          <Typography sx={{ mt: 2, color: "#2E3A8C", fontWeight: "bold" }}>
            กำลังดำเนินการ...
          </Typography>
        </Box>
      )}

      {/* Success Dialog */}
      <Dialog
        open={showSuccessDialog}
        onClose={() => {}}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 3,
            p: 1,
          },
        }}
      >
        <DialogTitle
          sx={{
            textAlign: "center",
            fontWeight: "bold",
            color: "#4CAF50",
            pt: 3,
          }}
        >
          {isWeeklyMode
            ? isEditMode
              ? "แก้ไขการจองรายสัปดาห์สำเร็จ!"
              : "จองรายสัปดาห์สำเร็จ!"
            : isEditMode
            ? selectedTimeSlots.length === 0
              ? "ยกเลิกการจองสำเร็จ!"
              : "แก้ไขการจองสำเร็จ!"
            : "จองสำเร็จ!"}
        </DialogTitle>

        <DialogContent sx={{ textAlign: "center", py: 2 }}>
          {isWeeklyMode && weeklyBookingsData.length > 0 ? (
            <>
              <Typography sx={{ mb: 2, fontSize: 16, color: "red" }}>
                รออนุมัติ
              </Typography>
              <Box sx={{ bgcolor: "#f0f8f0", borderRadius: 2, p: 2, mb: 3 }}>
                <Typography
                  sx={{ fontWeight: "bold", color: "#4CAF50", mb: 1 }}
                >
                  {routeData?.route_info.route_code} -{" "}
                  {routeData?.route_info.route_name}
                </Typography>
                <Typography sx={{ fontSize: 14, color: "#666" }}>
                  จอง {validWeeklyCount} รายการ
                </Typography>
              </Box>
            </>
          ) : (
            (!isEditMode || selectedTimeSlots.length > 0) && (
              <>
                <Typography sx={{ mb: 2, fontSize: 16, color: "red" }}>
                  รออนุมัติ
                </Typography>

                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "center",
                    width: "100%",
                  }}
                >
                  <Box
                    sx={{
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "flex-start",
                      px: 2,
                      mb: 1,
                    }}
                  >
                    <Typography
                      sx={{
                        color: "#000",
                        fontWeight: "bold",
                        borderBottom: "1px solid #000",
                      }}
                    >
                      วันที่{" "}
                      {selectedDate ? toDate(selectedDate, 1, "th") : "-"}
                    </Typography>
                  </Box>
                </Box>

                <Box sx={{ bgcolor: "#f0f8f0", borderRadius: 2, p: 2, mb: 3 }}>
                  <Typography
                    sx={{ fontWeight: "bold", color: "#4CAF50", mb: 1 }}
                  >
                    {routeData?.route_info.route_code} -{" "}
                    {routeData?.route_info.route_name}
                  </Typography>
                  {selectedTimeSlots.map((timeSlot, index) => (
                    <Typography
                      key={timeSlot.time_slot_id}
                      sx={{ fontSize: 14, color: "#666" }}
                    >
                      {selectedTimeSlots.length === 1
                        ? `รายการ: ${timeSlot.type} เวลา ${timeSlot.time} น.`
                        : `รายการที่ ${index + 1}: ${timeSlot.type} เวลา ${
                            timeSlot.time
                          } น.`}
                    </Typography>
                  ))}
                </Box>
              </>
            )
          )}

          <Typography sx={{ fontSize: 16, color: "#333", mb: 1 }}>
            คุณต้องการดำเนินการอะไรต่อไป?
          </Typography>
        </DialogContent>

        <DialogActions sx={{ flexDirection: "column", gap: 1.5, px: 3, pb: 3 }}>
          <Button
            fullWidth
            variant="contained"
            onClick={() => {
              setShowSuccessDialog(false);
              navigate(isEditMode ? "/historybooking" : EMPLOYEE_HOME_PATH);
            }}
            sx={{
              bgcolor: "#4CAF50",
              color: "white",
              fontWeight: "bold",
              borderRadius: 2,
              py: 1.5,
              fontSize: 16,
              "&:hover": { bgcolor: "#4CAF50" },
            }}
          >
            {isEditMode ? "ดูรายการจอง" : "กลับหน้าหลัก"}
          </Button>

          {!isEditMode && (
            <Button
              fullWidth
              variant="outlined"
              onClick={handleBookMore}
              sx={{
                borderColor: "#4CAF50",
                color: "#4CAF50",
                fontWeight: "bold",
                borderRadius: 2,
                py: 1.5,
                fontSize: 16,
                "&:hover": {
                  borderColor: "#45a049",
                  bgcolor: "#f0f8f0",
                },
              }}
            >
              จองรถเพิ่ม
            </Button>
          )}
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default ConfirmBooking;
