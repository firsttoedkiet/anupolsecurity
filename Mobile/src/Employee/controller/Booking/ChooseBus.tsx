import {
  Box,
  Typography,
  Paper,
  Stack,
  CircularProgress,
  Button,
  Chip,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  List,
  ListItem,
  ListItemButton,
  ListItemText,
  Radio,
  RadioGroup,
  FormControlLabel,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import { useContext, useEffect, useState } from "react";
import dayjs, { Dayjs } from "dayjs";
import {
  DatePicker,
  PickersDay,
  pickersDayClasses,
  PickersActionBar,
} from "@mui/x-date-pickers";

interface Vehicle {
  company_vehicle_id: number;
  route_id: number;
  route_code: string;
  route_name: string;
  round_in: string;
  round_out: string;
  vehicle_id: number;
  group_car: string;
  registration_car: string;
  total_seat: number;
  number_car: string;
  status: string;
  image?: string;
  driver1_name?: string;
  driver2_name?: string;
}

interface Station {
  index: number;
  name: string;
  description: string;
  coordinates: string;
}

const ChooseBus = () => {
  const navigate = useNavigate();
  const { AddAlert, auth } = useContext(MainContext);
  const { Get, Post, ErrorResponse } = useContext(HttpContext);
  const { toDate } = useContext(ToolsContext);

  const u = auth?.user ?? auth;

  // ดึง booking_type จาก company
  const bookingTypeCompany = u?.company?.booking_type_company || "daily"; // daily, weekly, both
  const requiresModeSelection = bookingTypeCompany === "both";

  const [vehicles, setVehicles] = useState<Vehicle[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [selectedDate, setSelectedDate] = useState<Dayjs | null>(null);

  const [selectedDateRange, setSelectedDateRange] = useState<
    [Dayjs | null, Dayjs | null]
  >([null, null]);

  const [openPicker, setOpenPicker] = useState(false);

  // State สำหรับเลือก mode (ใช้เมื่อ booking_type_company = 'both')
  const [selectedMode, setSelectedMode] = useState<"daily" | "weekly" | null>(
    null
  );
  const [showModeDialog, setShowModeDialog] = useState(false);

  const [tempDate, setTempDate] = useState<Dayjs | null>(null);
  const [tempRange, setTempRange] = useState<[Dayjs | null, Dayjs | null]>([
    null,
    null,
  ]);

  // State สำหรับ dialog เลือกสถานี
  const [showStationDialog, setShowStationDialog] = useState(false);
  const [selectedRouteForStation, setSelectedRouteForStation] = useState<Vehicle | null>(null);
  const [stationsIn, setStationsIn] = useState<Station[]>([]);
  const [stationsOut, setStationsOut] = useState<Station[]>([]);
  const [selectedStationIn, setSelectedStationIn] = useState<string>("");
  const [selectedStationOut, setSelectedStationOut] = useState<string>("");
  const [loadingStations, setLoadingStations] = useState(false);
  const [savingStation, setSavingStation] = useState(false);

  // ดึง route_stations จาก user
  const routeStations = u?.route_stations || {};

  useEffect(() => {
    Get("company-vehicles")
      .then((response) => {
        if (response.data && response.data.success && response.data.data) {
          setVehicles(response.data.data);
        }
        setLoading(false);
      })
      .catch((err) => {
        console.error("error", err);
        setLoading(false);
      });
  }, []);

  // เมื่อเข้าหน้านี้ ถ้า booking_type_company = 'both' ให้แสดง dialog เลือก mode
  useEffect(() => {
    if (requiresModeSelection && selectedMode === null) {
      setShowModeDialog(true);
    }
  }, [requiresModeSelection, selectedMode]);

  // ฟังก์ชันเลือก mode
  const handleModeSelection = (mode: "daily" | "weekly") => {
    setSelectedMode(mode);
    setShowModeDialog(false);
  };

  // ตรวจสอบว่ามีสถานีที่เลือกแล้วสำหรับ route นี้หรือไม่ (ต้องมีทั้งขาเข้าและขาออก)
  const hasSelectedStation = (routeId: number): boolean => {
    const saved = routeStations[routeId];
    if (!saved) return false;
    // ถ้าเป็น object ที่มี in และ out แสดงว่าเลือกครบแล้ว
    if (typeof saved === 'object' && saved.in && saved.out) {
      return true;
    }
    // ถ้าเป็น string (รูปแบบเก่า) ให้ถือว่ายังไม่ครบ
    return false;
  };

  // ดึงสถานีของ route
  const fetchStations = async (routeId: number) => {
    setLoadingStations(true);
    try {
      const response = await Get(`company-vehicles/routes/${routeId}/stations`);
      if (response.data && response.data.success && response.data.data) {
        setStationsIn(response.data.data.stations_in || []);
        setStationsOut(response.data.data.stations_out || []);
        
        // ถ้ามีสถานีที่เลือกไว้แล้ว ให้เลือกเป็นค่าเริ่มต้น
        const saved = routeStations[routeId];
        if (saved && typeof saved === 'object') {
          setSelectedStationIn(saved.in || "");
          setSelectedStationOut(saved.out || "");
        } else {
          // ถ้ายังไม่เคยเลือก ให้เลือกสถานีแรกของแต่ละขา
          if (response.data.data.stations_in && response.data.data.stations_in.length > 0) {
            setSelectedStationIn(response.data.data.stations_in[0].name);
          }
          if (response.data.data.stations_out && response.data.data.stations_out.length > 0) {
            setSelectedStationOut(response.data.data.stations_out[0].name);
          }
        }
      }
    } catch (err) {
      console.error("Error fetching stations:", err);
      AddAlert(ErrorResponse(err) || "ไม่สามารถดึงข้อมูลสถานีได้", "error");
    } finally {
      setLoadingStations(false);
    }
  };

  // บันทึกสถานีที่เลือก
  const handleSaveStation = async () => {
    if (!selectedRouteForStation || !selectedStationIn || !selectedStationOut) {
      AddAlert("กรุณาเลือกสถานีทั้งขาเข้าและขาออก", "warning");
      return;
    }

    setSavingStation(true);
    try {
      const response = await Post("user/route-stations", {
        route_id: selectedRouteForStation.route_id,
        station_in: selectedStationIn,
        station_out: selectedStationOut,
      });

      if (response.data && response.data.success) {
        AddAlert("บันทึกสถานีเรียบร้อยแล้ว", "success");
        setShowStationDialog(false);
        
        // อัพเดท route_stations ใน auth context
        if (auth?.user) {
          auth.user.route_stations = response.data.data.route_stations;
        }

        // ไปหน้าจองต่อ
        proceedToReservation(selectedRouteForStation);
      }
    } catch (err) {
      console.error("Error saving station:", err);
      AddAlert(ErrorResponse(err) || "ไม่สามารถบันทึกสถานีได้", "error");
    } finally {
      setSavingStation(false);
    }
  };

  // ไปหน้าจอง
  const proceedToReservation = (vehicle: Vehicle) => {
    // กำหนด mode สำหรับการจอง
    let bookingMode: "daily" | "weekly";

    if (bookingTypeCompany === "both") {
      bookingMode = selectedMode!;
    } else {
      bookingMode = bookingTypeCompany === "weekly" ? "weekly" : "daily";
    }

    if (bookingMode === "weekly") {
      // โหมดรายสัปดาห์
      if (!selectedDateRange[0] || !selectedDateRange[1]) {
        AddAlert("กรุณาเลือกช่วงวันที่", "warning");
        return;
      }
      const startDate = selectedDateRange[0].format("YYYY-MM-DD");
      const endDate = selectedDateRange[1].format("YYYY-MM-DD");
      navigate(
        `/reservation/weekly/${vehicle.route_id}?startDate=${startDate}&endDate=${endDate}`
      );
    } else {
      // โหมดรายวัน
      if (!selectedDate) {
        AddAlert("กรุณาเลือกวันที่ก่อน", "warning");
        return;
      }
      const dateString = selectedDate.format("YYYY-MM-DD");
      navigate(`/reservation/${vehicle.route_id}?date=${dateString}`);
    }
  };

  const handleChooseRoute = (vehicle: Vehicle) => {
    // ตรวจสอบว่ามีสถานีที่เลือกแล้วหรือไม่
    if (!hasSelectedStation(vehicle.route_id)) {
      // ยังไม่เคยเลือกสถานี ให้แสดง dialog เลือกสถานี
      setSelectedRouteForStation(vehicle);
      setShowStationDialog(true);
      fetchStations(vehicle.route_id);
    } else {
      // มีสถานีที่เลือกแล้ว ไปหน้าจองเลย
      proceedToReservation(vehicle);
    }
  };

  const handleClearDateRange = () => {
    setSelectedDateRange([null, null]);
  };

  const isWeeklyMode =
    bookingTypeCompany === "weekly" ||
    (bookingTypeCompany === "both" && selectedMode === "weekly");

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

      {loading ? (
        <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
          <CircularProgress />
        </Box>
      ) : (
        <Stack spacing={3} sx={{ width: "100%", px: 8 }}>
          {/* แสดงปุ่มสลับ mode (ถ้า booking_type_company = 'both') */}
          {requiresModeSelection && selectedMode && (
            <Box
              sx={{ display: "flex", gap: 2, justifyContent: "center", mb: 2 }}
            >
              <Chip
                label="จองรายวัน"
                onClick={() => handleModeSelection("daily")}
                color={selectedMode === "daily" ? "primary" : "default"}
                variant={selectedMode === "daily" ? "filled" : "outlined"}
                sx={{ fontSize: 16, py: 2, px: 1 }}
              />
              <Chip
                label="จองรายสัปดาห์"
                onClick={() => handleModeSelection("weekly")}
                color={selectedMode === "weekly" ? "success" : "default"}
                variant={selectedMode === "weekly" ? "filled" : "outlined"}
                sx={{ fontSize: 16, py: 2, px: 1 }}
              />
            </Box>
          )}

          {/* คำแนะนำ */}
          {isWeeklyMode && (
            <Box sx={{ px: 8, mb: 2, textAlign: "center" }}>
              <Typography
                sx={{ color: "#2E3A8C", fontWeight: "bold", fontSize: "16px" }}
              >
                จองรายสัปดาห์
              </Typography>
            </Box>
          )}

          {/* ส่วนเลือกวันที่ */}
          <Box
            sx={{
              px: 8,
              mb: 2,
              width: "100%",
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              gap: 2,
            }}
          >
            {isWeeklyMode ? (
              // Weekly Mode - เลือกช่วงวันที่
              <>
                <Box
                  sx={{
                    display: "flex",
                    gap: 2,
                    alignItems: "center",
                    flexWrap: "wrap",
                    justifyContent: "center",
                  }}
                >
                  <Chip
                    label={
                      selectedDateRange[0]
                        ? `วันแรก: ${toDate(selectedDateRange[0], 1, "th")}`
                        : "วันแรก: -"
                    }
                    color={selectedDateRange[0] ? "primary" : "default"}
                    variant={selectedDateRange[0] ? "filled" : "outlined"}
                  />
                  <Icon.ArrowForward sx={{ color: "#666" }} />
                  <Chip
                    label={
                      selectedDateRange[1]
                        ? `วันสุดท้าย: ${toDate(selectedDateRange[1], 1, "th")}`
                        : "วันสุดท้าย: -"
                    }
                    color={selectedDateRange[1] ? "success" : "default"}
                    variant={selectedDateRange[1] ? "filled" : "outlined"}
                  />
                </Box>

                <Box sx={{ display: "flex", gap: 2 }}>
                  <Button
                    variant="outlined"
                    startIcon={<Icon.DateRange />}
                    onClick={() => {
                      setTempRange(selectedDateRange);
                      setOpenPicker(true);
                    }}
                    sx={{
                      borderColor: "#2E3A8C",
                      color: "#2E3A8C",
                      "&:hover": {
                        borderColor: "#1e2a5e",
                        backgroundColor: "#f5f5f5",
                      },
                    }}
                  >
                    {selectedDateRange[0] && selectedDateRange[1]
                      ? "เปลี่ยนวันที่"
                      : !selectedDateRange[0]
                      ? "เลือกวันเริ่มต้น"
                      : "เลือกวันสิ้นสุด"}
                  </Button>

                  {(selectedDateRange[0] || selectedDateRange[1]) && (
                    <Button
                      variant="outlined"
                      color="error"
                      startIcon={<Icon.Clear />}
                      onClick={handleClearDateRange}
                    >
                      ล้าง
                    </Button>
                  )}
                </Box>

                <DatePicker
                  open={openPicker}
                  value={tempRange[1] || tempRange[0]}
                  onChange={(newDate) => {
                    if (newDate === null) {
                      setTempRange([null, null]);
                      return;
                    }
                    if (!tempRange[0]) {
                      setTempRange([newDate, null]);
                    } else if (!tempRange[1]) {
                      if (newDate.isBefore(tempRange[0]))
                        setTempRange([newDate, tempRange[0]]);
                      else setTempRange([tempRange[0], newDate]);
                    } else {
                      setTempRange([newDate, null]);
                    }
                  }}
                  closeOnSelect={false}
                  onAccept={() => {
                    if (tempRange[0] && tempRange[1])
                      setSelectedDateRange(tempRange);
                    setOpenPicker(false);
                  }}
                  onClose={() => {
                    setTempRange(selectedDateRange);
                    setOpenPicker(false);
                  }}
                  slotProps={{
                    textField: { sx: { display: "none" } },
                    calendarHeader: { format: "MMMM BBBB" },
                    actionBar: { actions: ["clear", "cancel", "accept"] },
                    day: {
                      sx: {
                        [`&.${pickersDayClasses.selected}`]: { boxShadow: 0 },
                        "&:hover": { backgroundColor: "rgba(46,58,140,0.20)" },
                      },
                    },
                  }}
                  format="DD/MM/BBBB"
                  maxDate={dayjs().add(13, "day")}
                  minDate={tempRange[0] || dayjs()}
                  shouldDisableDate={(day) => {
                    const [s, e] = tempRange;
                    return !!s && !e && day.isBefore(s, "day");
                  }}
                  views={["year", "month", "day"]}
                  openTo="day"
                  slots={{
                    actionBar: (props) => (
                      <PickersActionBar
                        {...props}
                        onClear={() => {
                          setTempRange([null, null]);
                        }}
                      />
                    ),
                    day: (dayProps) => {
                      const day = dayProps.day;
                      const [start, end] = tempRange;

                      const isStart = !!start && day.isSame(start, "day");
                      const isEnd = !!end && day.isSame(end, "day");
                      const inRange =
                        !!start &&
                        !!end &&
                        day.isAfter(start, "day") &&
                        day.isBefore(end, "day");

                      return (
                        <Box
                          sx={{
                            mx: 0.5,
                            ...(inRange && {
                              bgcolor: "rgba(46,58,140,0.12)",
                              borderRadius: 0,
                            }),
                            ...(isStart && {
                              bgcolor: "rgba(46,58,140,0.12)",
                              borderTopLeftRadius: 999,
                              borderBottomLeftRadius: 999,
                            }),
                            ...(isEnd && {
                              bgcolor: "rgba(46,58,140,0.12)",
                              borderTopRightRadius: 999,
                              borderBottomRightRadius: 999,
                            }),
                          }}
                        >
                          <PickersDay
                            {...dayProps}
                            disableMargin
                            sx={{
                              ...(isStart && {
                                backgroundColor:
                                  "rgba(46,58,140,0.40) !important",
                                color: "#fff",
                              }),
                              ...(isEnd && {
                                backgroundColor:
                                  "rgba(76,175,80,0.40) !important",
                                color: "#fff",
                              }),
                            }}
                          />
                        </Box>
                      );
                    },
                  }}
                />
              </>
            ) : (
              // Daily Mode - เลือกวันที่เดียว
              <>
                <Button
                  variant="outlined"
                  startIcon={<Icon.Event />}
                  onClick={() => {
                    setTempDate(selectedDate);
                    setOpenPicker(true);
                  }}
                  sx={{
                    borderColor: "#2E3A8C",
                    color: "#2E3A8C",
                    "&:hover": {
                      borderColor: "#1e2a5e",
                      backgroundColor: "#f5f5f5",
                    },
                  }}
                >
                  {selectedDate
                    ? `วันที่: ${toDate(selectedDate, 1, "th")}`
                    : "โปรดระบุวัน"}
                </Button>
                <DatePicker
                  open={openPicker}
                  value={tempDate}
                  onChange={(newDate) => {
                    if (newDate === null) {
                      setTempDate(null);
                      return;
                    }
                    setTempDate(newDate);
                  }}
                  closeOnSelect={false}
                  onAccept={() => {
                    if (tempDate) setSelectedDate(tempDate);
                    setOpenPicker(false);
                  }}
                  onClose={() => {
                    setTempDate(selectedDate);
                    setOpenPicker(false);
                  }}
                  slots={{
                    actionBar: (props) => (
                      <PickersActionBar
                        {...props}
                        onClear={() => {
                          setTempDate(null);
                        }}
                      />
                    ),
                  }}
                  slotProps={{
                    textField: { sx: { display: "none" } },
                    calendarHeader: { format: "MMMM BBBB" },
                    actionBar: { actions: ["clear", "cancel", "accept"] },
                  }}
                  format="DD/MM/BBBB"
                  maxDate={dayjs().add(6, "day")}
                  minDate={dayjs()}
                />
              </>
            )}
          </Box>

          {/* รายการรถ */}
          {vehicles.map((vehicle, index) => (
            <Paper
              key={`${vehicle.route_id}-${index}`}
              elevation={1}
              onClick={() => {
                if (isWeeklyMode) {
                  if (selectedDateRange[0] && selectedDateRange[1]) {
                    handleChooseRoute(vehicle);
                  }
                } else {
                  if (selectedDate) {
                    handleChooseRoute(vehicle);
                  }
                }
              }}
              sx={{
                borderRadius: 4,
                cursor: (
                  isWeeklyMode
                    ? selectedDateRange[0] && selectedDateRange[1]
                    : selectedDate
                )
                  ? "pointer"
                  : "not-allowed",
                display: "flex",
                flexDirection: "column",
                alignItems: "center",
                bgcolor: "#fff",
                overflow: "hidden",
                border: "1px solid #e0e0e0",
                opacity: (
                  isWeeklyMode
                    ? selectedDateRange[0] && selectedDateRange[1]
                    : selectedDate
                )
                  ? 1
                  : 0.5,
                pointerEvents: (
                  isWeeklyMode
                    ? selectedDateRange[0] && selectedDateRange[1]
                    : selectedDate
                )
                  ? "auto"
                  : "none",
                transition: "0.2s",
                "&:hover": {
                  boxShadow: (
                    isWeeklyMode
                      ? selectedDateRange[0] && selectedDateRange[1]
                      : selectedDate
                  )
                    ? "0 4px 12px rgba(0,0,0,0.1)"
                    : "none",
                },
              }}
            >
              <Box
                sx={{
                  width: "100%",
                  background: "linear-gradient(to right, #00a83c, #ffc107)",
                  p: 2,
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                }}
              >
                <Typography
                  variant="h5"
                  sx={{
                    fontWeight: "bold",
                    color: "#fff",
                    textAlign: "center",
                  }}
                >
                  รหัสสาย : {vehicle.route_code}
                </Typography>

                <Typography
                  variant="body2"
                  sx={{
                    color: "#fff",
                    opacity: 0.9,
                    textAlign: "center",
                    mt: 0.5,
                  }}
                >
                  ชื่อสาย : {vehicle.route_name}
                </Typography>

                <Typography
                  variant="body2"
                  sx={{
                    color: "#fff",
                    opacity: 0.9,
                    textAlign: "center",
                    mt: 0.5,
                  }}
                >
                  เบอร์รถ : {vehicle.number_car}
                </Typography>
              </Box>

              <Box
                sx={{
                  width: "100%",
                  p: 3,
                  display: "flex",
                  justifyContent: "center",
                  bgcolor: "#fff",
                }}
              >
                {vehicle.image && vehicle.image !== "" ? (
                  <Box
                    component="img"
                    src={
                      import.meta.env.MODE === "development"
                        ? `${import.meta.env.VITE_HOST}/${vehicle.image}`
                        : `/${vehicle.image}`
                    }
                    alt={`Vehicle ${vehicle.registration_car}`}
                    sx={{
                      width: "80%",
                      height: "auto",
                      maxHeight: 120,
                      objectFit: "contain",
                    }}
                  />
                ) : (
                  <Icon.DirectionsBus
                    sx={{
                      fontSize: 120,
                      color: "#9e9e9e",
                    }}
                  />
                )}
              </Box>
            </Paper>
          ))}
        </Stack>
      )}

      {/* Dialog สำหรับเลือก mode (booking_type_company = 'both') */}
      <Dialog
        open={showModeDialog}
        onClose={() => {}}
        maxWidth="sm"
        fullWidth
        disableEscapeKeyDown
        PaperProps={{
          sx: {
            borderRadius: 3,
            p: 2,
          },
        }}
      >
        <DialogTitle
          sx={{
            textAlign: "center",
            fontWeight: "bold",
            color: "#2E3A8C",
            fontSize: 20,
          }}
        >
          เลือกรูปแบบการจอง
        </DialogTitle>
        <DialogContent sx={{ textAlign: "center", py: 3 }}>
          <Typography sx={{ mb: 3, color: "#666", fontSize: 16 }}>
            บริษัทของคุณรองรับการจองทั้ง 2 รูปแบบ
            <br />
            กรุณาเลือกรูปแบบที่ต้องการ
          </Typography>
        </DialogContent>
        <DialogActions sx={{ flexDirection: "column", gap: 2, px: 3, pb: 3 }}>
          <Button
            fullWidth
            variant="contained"
            onClick={() => handleModeSelection("daily")}
            sx={{
              bgcolor: "#2E3A8C",
              color: "white",
              fontWeight: "bold",
              borderRadius: 2,
              py: 2,
              fontSize: 16,
              "&:hover": { bgcolor: "#1e2a5e" },
            }}
          >
            📅 จองรายวัน
          </Button>
          <Button
            fullWidth
            variant="contained"
            onClick={() => handleModeSelection("weekly")}
            sx={{
              bgcolor: "#4CAF50",
              color: "white",
              fontWeight: "bold",
              borderRadius: 2,
              py: 2,
              fontSize: 16,
              "&:hover": { bgcolor: "#45a049" },
            }}
          >
            📆 จองรายสัปดาห์
          </Button>
        </DialogActions>
      </Dialog>

      {/* Dialog สำหรับเลือกสถานี */}
      <Dialog
        open={showStationDialog}
        onClose={() => {
          if (!savingStation) {
            setShowStationDialog(false);
          }
        }}
        maxWidth="sm"
        fullWidth
        disableEscapeKeyDown={savingStation}
        PaperProps={{
          sx: {
            borderRadius: 3,
            p: 2,
          },
        }}
      >
        <DialogTitle
          sx={{
            textAlign: "center",
            fontWeight: "bold",
            color: "#2E3A8C",
            fontSize: 20,
          }}
        >
          เลือกสถานีที่จะขึ้นรถ
        </DialogTitle>
        <DialogContent sx={{ py: 3, maxHeight: "70vh", overflowY: "auto" }}>
          {selectedRouteForStation && (
            <Typography
              sx={{
                mb: 3,
                color: "#666",
                fontSize: 16,
                textAlign: "center",
              }}
            >
              สายรถ: {selectedRouteForStation.route_code} - {selectedRouteForStation.route_name}
            </Typography>
          )}

          {loadingStations ? (
            <Box sx={{ display: "flex", justifyContent: "center", py: 4 }}>
              <CircularProgress />
            </Box>
          ) : (stationsIn.length === 0 && stationsOut.length === 0) ? (
            <Typography sx={{ textAlign: "center", color: "#999", py: 4 }}>
              ไม่พบสถานีสำหรับสายรถนี้
            </Typography>
          ) : (
            <Stack spacing={3}>
              {/* สถานีขาเข้า */}
              <Box>
                <Typography
                  sx={{
                    fontWeight: "bold",
                    color: "#2E3A8C",
                    fontSize: 18,
                    mb: 2,
                  }}
                >
                  สถานีขาเข้า (รับเข้า)
                </Typography>
                {stationsIn.length === 0 ? (
                  <Typography sx={{ color: "#999", textAlign: "center", py: 2 }}>
                    ไม่มีสถานีขาเข้า
                  </Typography>
                ) : (
                  <RadioGroup
                    value={selectedStationIn}
                    onChange={(e) => setSelectedStationIn(e.target.value)}
                  >
                    <List>
                      {stationsIn.map((station, index) => (
                        <ListItem key={index} disablePadding>
                          <ListItemButton
                            onClick={() => setSelectedStationIn(station.name)}
                            sx={{
                              borderRadius: 2,
                              mb: 1,
                              border: "1px solid #e0e0e0",
                              "&:hover": {
                                bgcolor: "#f5f5f5",
                              },
                            }}
                          >
                            <FormControlLabel
                              value={station.name}
                              control={<Radio />}
                              label={
                                <Box>
                                  <Typography
                                    sx={{
                                      fontWeight: "bold",
                                      color: "#333",
                                    }}
                                  >
                                    {station.name}
                                  </Typography>
                                  {station.description && (
                                    <Typography
                                      sx={{
                                        fontSize: 14,
                                        color: "#666",
                                        mt: 0.5,
                                      }}
                                    >
                                      {station.description}
                                    </Typography>
                                  )}
                                </Box>
                              }
                              sx={{ width: "100%", m: 0 }}
                            />
                          </ListItemButton>
                        </ListItem>
                      ))}
                    </List>
                  </RadioGroup>
                )}
              </Box>

              {/* สถานีขาออก */}
              <Box>
                <Typography
                  sx={{
                    fontWeight: "bold",
                    color: "#2E3A8C",
                    fontSize: 18,
                    mb: 2,
                  }}
                >
                  สถานีขาออก (รับออก)
                </Typography>
                {stationsOut.length === 0 ? (
                  <Typography sx={{ color: "#999", textAlign: "center", py: 2 }}>
                    ไม่มีสถานีขาออก
                  </Typography>
                ) : (
                  <RadioGroup
                    value={selectedStationOut}
                    onChange={(e) => setSelectedStationOut(e.target.value)}
                  >
                    <List>
                      {stationsOut.map((station, index) => (
                        <ListItem key={index} disablePadding>
                          <ListItemButton
                            onClick={() => setSelectedStationOut(station.name)}
                            sx={{
                              borderRadius: 2,
                              mb: 1,
                              border: "1px solid #e0e0e0",
                              "&:hover": {
                                bgcolor: "#f5f5f5",
                              },
                            }}
                          >
                            <FormControlLabel
                              value={station.name}
                              control={<Radio />}
                              label={
                                <Box>
                                  <Typography
                                    sx={{
                                      fontWeight: "bold",
                                      color: "#333",
                                    }}
                                  >
                                    {station.name}
                                  </Typography>
                                  {station.description && (
                                    <Typography
                                      sx={{
                                        fontSize: 14,
                                        color: "#666",
                                        mt: 0.5,
                                      }}
                                    >
                                      {station.description}
                                    </Typography>
                                  )}
                                </Box>
                              }
                              sx={{ width: "100%", m: 0 }}
                            />
                          </ListItemButton>
                        </ListItem>
                      ))}
                    </List>
                  </RadioGroup>
                )}
              </Box>
            </Stack>
          )}
        </DialogContent>
        <DialogActions sx={{ flexDirection: "column", gap: 2, px: 3, pb: 3 }}>
          <Button
            fullWidth
            variant="contained"
            onClick={handleSaveStation}
            disabled={!selectedStationIn || !selectedStationOut || savingStation || loadingStations}
            sx={{
              bgcolor: "#2E3A8C",
              color: "white",
              fontWeight: "bold",
              borderRadius: 2,
              py: 2,
              fontSize: 16,
              "&:hover": { bgcolor: "#1e2a5e" },
              "&:disabled": {
                bgcolor: "#ccc",
                color: "#999",
              },
            }}
          >
            {savingStation ? "กำลังบันทึก..." : "ยืนยัน"}
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default ChooseBus;
