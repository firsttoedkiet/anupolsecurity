import { useState, useContext, useEffect } from "react";
import {
  Box,
  Paper,
  Typography,
  Stack,
  TextField,
  Button,
  FormControlLabel,
  Radio,
  RadioGroup,
  IconButton,
  InputAdornment,
  Badge,
  MenuItem,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { TimePicker, DesktopDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../../assets/icon/profile.png";
import calendarDate from "../../../../assets/icon/calendarDate.png";
import LocationPicker from "./LocationPicker";
import { MainContext, HttpContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import { useNavigate } from "react-router-dom";

interface LocationData {
  name: string;
  lat: number;
  lng: number;
}

interface CoordinatorFormData {
  name: string;
  type: "main" | "secondary" | "emergency";
  phone: string;
}

interface FormState {
  bookingName: string;
  startDate: Dayjs | null;
  endDate: Dayjs | null;
  startTime: Dayjs | null;
  startPoint: string;
  startPointLocation: LocationData | null;
  stopPoints: string[];
  stopPointsLocations: Array<LocationData | null>;
  endPoint: string;
  endPointLocation: LocationData | null;
  overnight: "no" | "yes";
  nights: number | string;
  selectedVehicleTypes: number[];
  vehicleCounts: Record<number, number | string>;
  passengerCounts: Record<number, number | string>;
  coordinators: CoordinatorFormData[];
  specialRequests: string[];
}

const createInitialFormState = (): FormState => ({
  bookingName: "",
  startDate: null,
  endDate: null,
  startTime: null,
  startPoint: "",
  startPointLocation: null,
  stopPoints: [],
  stopPointsLocations: [],
  endPoint: "",
  endPointLocation: null,
  overnight: "no",
  nights: 1,
  selectedVehicleTypes: [],
  vehicleCounts: {},
  passengerCounts: {},
  coordinators: [{ name: "", type: "main", phone: "" }],
  specialRequests: [],
});

interface VehicleType {
  id: number;
  type: string;
  name: string;
  total_seat: number;
  is_rental: boolean;
}

const BookingEvent = () => {
  const [step, setStep] = useState(1);
  const { auth, AddAlert } = useContext(MainContext);
  const { Post, Get, ErrorResponse } = useContext(HttpContext);
  const [isSubmitting, setIsSubmitting] = useState(false);
  const [vehicleTypes, setVehicleTypes] = useState<VehicleType[]>([]);
  const [loadingVehicleTypes, setLoadingVehicleTypes] = useState(true);

  const coordinatorTypeOptions = [
    { value: "main", label: "หลัก" },
    { value: "secondary", label: "รอง" },
    { value: "emergency", label: "ฉุกเฉิน" },
  ];

  const [formData, setFormData] = useState<FormState>(createInitialFormState());

  // ดึงข้อมูล vehicle types จาก API
  useEffect(() => {
    const fetchVehicleTypes = async () => {
      try {
        setLoadingVehicleTypes(true);
        const response = await Get("vehicle-types/rental");
        
        if (response?.data?.success && Array.isArray(response.data.data)) {
          setVehicleTypes(response.data.data);
        }
      } catch (error) {
        console.error("Error fetching vehicle types:", error);
        AddAlert?.("ไม่สามารถโหลดข้อมูลประเภทรถได้", "error");
      } finally {
        setLoadingVehicleTypes(false);
      }
    };

    fetchVehicleTypes();
  }, [Get, AddAlert]);

  const [openStartPicker, setOpenStartPicker] = useState(false);
  const [openEndPicker, setOpenEndPicker] = useState(false);
  const [openTimePicker, setOpenTimePicker] = useState(false);
  const [tempStartDate, setTempStartDate] = useState(null);
  const [tempEndDate, setTempEndDate] = useState(null);
  const [openStartLocationPicker, setOpenStartLocationPicker] = useState(false);
  const [openStopLocationPickers, setOpenStopLocationPickers] = useState<boolean[]>([]);
  const [openEndLocationPicker, setOpenEndLocationPicker] = useState(false);
  const navigate = useNavigate();

  const handleNext = () => setStep((prev) => prev + 1);
  const handleBack = () => setStep((prev) => prev - 1);

  const updateField = <K extends keyof FormState>(key: K, value: FormState[K]) => {
    setFormData((prev) => ({ ...prev, [key]: value }));
  };

  const handleStartLocationSelect = (location: LocationData) => {
    setFormData({
      ...formData,
      startPoint: location.name,
      startPointLocation: location,
    });
  };

  const handleStopLocationSelect = (index: number, location: LocationData) => {
    const newStops = [...formData.stopPoints];
    const newLocations = [...formData.stopPointsLocations];
    newStops[index] = location.name;
    newLocations[index] = location;
    setFormData({
      ...formData,
      stopPoints: newStops,
      stopPointsLocations: newLocations,
    });
  };

  const addStop = () => {
    setFormData({
      ...formData,
      stopPoints: [...formData.stopPoints, ""],
      stopPointsLocations: [...formData.stopPointsLocations, null as LocationData | null],
    });
    setOpenStopLocationPickers([...openStopLocationPickers, false]);
  };

  const removeStop = (index: number) => {
    const newStops = formData.stopPoints.filter((_, i) => i !== index);
    const newLocations = formData.stopPointsLocations.filter((_, i) => i !== index);
    const newPickers = openStopLocationPickers.filter((_, i) => i !== index);
    setFormData({
      ...formData,
      stopPoints: newStops,
      stopPointsLocations: newLocations,
    });
    setOpenStopLocationPickers(newPickers);
  };

  const handleEndLocationSelect = (location: LocationData) => {
    setFormData({
      ...formData,
      endPoint: location.name,
      endPointLocation: location,
    });
  };

  const openStopLocationPicker = (index: number) => {
    const newPickers = [...openStopLocationPickers];
    newPickers[index] = true;
    setOpenStopLocationPickers(newPickers);
  };

  const closeStopLocationPicker = (index: number) => {
    const newPickers = [...openStopLocationPickers];
    newPickers[index] = false;
    setOpenStopLocationPickers(newPickers);
  };

  // Vehicle type management
  const toggleVehicleType = (vehicleId: number) => {
    const isSelected = formData.selectedVehicleTypes.includes(vehicleId);
    if (isSelected) {
      // Remove vehicle type
      setFormData({
        ...formData,
        selectedVehicleTypes: formData.selectedVehicleTypes.filter((id) => id !== vehicleId),
        vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: undefined },
        passengerCounts: { ...formData.passengerCounts, [vehicleId]: undefined },
      });
    } else {
      // Add vehicle type
      setFormData({
        ...formData,
        selectedVehicleTypes: [...formData.selectedVehicleTypes, vehicleId],
        vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: 1 },
        passengerCounts: { ...formData.passengerCounts, [vehicleId]: 1 },
      });
    }
  };

  const updateVehicleCount = (vehicleId: number, delta: number) => {
    const current = formData.vehicleCounts[vehicleId] || 0;
    const currentNum = typeof current === "number" ? current : parseInt(String(current)) || 0;
    const newCount = Math.max(1, currentNum + delta);
    setFormData({
      ...formData,
      vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: newCount },
    });
  };

  const updatePassengerCount = (vehicleId: number, delta: number) => {
    const current = formData.passengerCounts[vehicleId] || 0;
    const currentNum = typeof current === "number" ? current : parseInt(String(current)) || 0;
    const newCount = Math.max(1, currentNum + delta);
    setFormData({
      ...formData,
      passengerCounts: { ...formData.passengerCounts, [vehicleId]: newCount },
    });
  };

  const addSpecialRequest = () => {
    setFormData({
      ...formData,
      specialRequests: [...formData.specialRequests, ""],
    });
  };

  const updateSpecialRequest = (index: number, value: string) => {
    const newRequests = [...formData.specialRequests];
    newRequests[index] = value;
    setFormData({
      ...formData,
      specialRequests: newRequests,
    });
  };

  const removeSpecialRequest = (index: number) => {
    const newRequests = formData.specialRequests.filter((_, i) => i !== index);
    setFormData({
      ...formData,
      specialRequests: newRequests,
    });
  };

  const addCoordinator = () => {
    setFormData({
      ...formData,
      coordinators: [
        ...formData.coordinators,
        { name: "", type: "main" as const, phone: "" },
      ],
    });
  };

  const updateCoordinator = (index: number, field: "name" | "type" | "phone", value: string) => {
    const newCoordinators = [...formData.coordinators];
    newCoordinators[index] = {
      ...newCoordinators[index],
      [field]: value,
    } as CoordinatorFormData;
    setFormData({
      ...formData,
      coordinators: newCoordinators,
    });
  };

  const removeCoordinator = (index: number) => {
    const newCoordinators = formData.coordinators.filter((_, i) => i !== index);
    setFormData({
      ...formData,
      coordinators: newCoordinators,
    });
  };

  const resetForm = () => {
    setFormData(createInitialFormState());
    setOpenStopLocationPickers([]);
    setStep(1);
  };

  const handleConfirm = async () => {
    if (isSubmitting) {
      return;
    }

    if (!formData.bookingName.trim()) {
      AddAlert?.("กรุณาระบุชื่อรายการจอง");
      setStep(1);
      return;
    }

    if (!formData.startDate || !formData.endDate) {
      AddAlert?.("กรุณาเลือกวันที่ใช้บริการและวันที่สิ้นสุด");
      setStep(1);
      return;
    }

    if (!formData.startTime) {
      AddAlert?.("กรุณาเลือกเวลาเริ่มเดินทาง");
      setStep(1);
      return;
    }

    if (!formData.startPointLocation || !formData.endPointLocation) {
      AddAlert?.("กรุณาเลือกจุดรับและจุดส่ง");
      setStep(1);
      return;
    }

    if (formData.selectedVehicleTypes.length === 0) {
      AddAlert?.("กรุณาเลือกประเภทรถ");
      setStep(2);
      return;
    }

    if (!formData.coordinators || formData.coordinators.length === 0) {
      AddAlert?.("กรุณาระบุผู้ประสานงานอย่างน้อย 1 คน");
      setStep(2);
      return;
    }

    const invalidCoordinator = (formData.coordinators || []).find(
      (c) => !c.name.trim() || !c.phone.trim() || !c.type
    );
    if (invalidCoordinator) {
      AddAlert?.("กรุณากรอกข้อมูลผู้ประสานงานให้ครบถ้วน (ชื่อ, ประเภท, เบอร์โทร)");
      setStep(2);
      return;
    }

    const companyId = auth?.user?.company_id;
    if (!companyId) {
      AddAlert?.("ไม่พบข้อมูลบริษัทผู้จอง");
      return;
    }

    const startStation = {
      name: formData.startPoint,
      lat: formData.startPointLocation.lat,
      lng: formData.startPointLocation.lng,
    };

    const endStation = {
      name: formData.endPoint,
      lat: formData.endPointLocation.lat,
      lng: formData.endPointLocation.lng,
    };

    const stopPointsPayload = formData.stopPointsLocations
      .map((loc, index) => {
        if (!loc) {
          return null;
        }
        return {
          order: index + 1,
          name: formData.stopPoints[index] || `จุดที่ ${index + 1}`,
          lat: loc.lat,
          lng: loc.lng,
        };
      })
      .filter((item): item is { order: number; name: string; lat: number; lng: number } => Boolean(item));

    const vehicleTypesPayload = formData.selectedVehicleTypes.map((vehicleId) => {
      const meta = vehicleTypes.find((v) => v.id === vehicleId);
      const total = parseInt(String(formData.vehicleCounts[vehicleId] ?? 1), 10) || 1;
      const passengers = parseInt(String(formData.passengerCounts[vehicleId] ?? 0), 10) || 0;
      
      return {
        type_id: meta?.id || null,
        type: meta?.type || '',
        type_name: meta?.name || '',
        total,
        seats: meta?.total_seat || 0,
        passengers: passengers,
      };
    });

    const descriptionEntries: string[] = [];

    formData.specialRequests.forEach((request) => {
      const trimmed = request.trim();
      if (trimmed) {
        descriptionEntries.push(`${trimmed}`);
      }
    });

    const payload = {
      company_id: companyId,
      user_id: auth?.user?.id,
      name: formData.bookingName.trim(),
      start_date: formData.startDate.format("YYYY-MM-DD"),
      end_date: formData.endDate.format("YYYY-MM-DD"),
      period_in: formData.startTime.format("HH:mm"),
      overnight: formData.overnight === "yes",
      overnight_days: formData.overnight === "yes" ? Math.max(1, parseInt(String(formData.nights || 1), 10) || 1) : null,
      start_station: startStation,
      stop_points: stopPointsPayload,
      end_station: endStation,
      vehicle_types: vehicleTypesPayload,
      coordinators: (formData.coordinators || []).map((c) => ({
        name: c.name.trim(),
        type: c.type,
        phone: c.phone.trim(),
      })),
      description: descriptionEntries,
    };

    try {
      setIsSubmitting(true);
      await Post("rental-orders", payload);
      AddAlert?.("บันทึกการจองสำเร็จ", "success");
      resetForm();
    } catch (error) {
      const message = ErrorResponse?.(error) || "เกิดข้อผิดพลาดในการบันทึกการจอง";
      AddAlert?.(message, "error");
    } finally {
      navigate(EMPLOYEE_HOME_PATH);
      setIsSubmitting(false);
    }
  };


  // คำนวณจำนวนวันที่ใช้บริการ
  const calculateDays = () => {
    if (formData.startDate && formData.endDate) {
      const start = formData.startDate;
      const end = formData.endDate;
      const diffInDays = end.diff(start, "day");
      return diffInDays + 1; // รวมวันเริ่มต้นด้วย
    }
    return "-";
  };

  return (
    <Box sx={{ bgcolor: "#fff" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        showBackButton={step === 1}
        contentSx={{ py: 1.2 }}
      >
        <ProfileComponent
          profileImage={profileImage}
          userName="สมชาย ใจดี"
          greeting="สวัสดี"
          showEdit={true}
          containerSx={{ mb: 4 }}
        />

        {step === 1 && (
          <>
            <Box sx={{ display: "flex", justifyContent: "center", px: 2 }}>
              <Paper
                elevation={3}
                sx={{ width: "100%", maxWidth: 450, p: 3, borderRadius: 3 }}
              >
                <Typography variant="h6" fontWeight="bold" sx={{ mb: 2 }}>
                  1. ระบุช่วงเวลาที่ใช้บริการ
                </Typography>

                <TextField
                  fullWidth
                  label="ชื่อรายการจองรถ"
                  value={formData.bookingName}
                  onChange={(e) => updateField("bookingName", e.target.value)}
                  placeholder="เช่ารถไปสัมนา ที่ ชลบุรี"
                  sx={{ mb: 2 }}
                />

                <DesktopDatePicker
                  value={tempStartDate !== null ? tempStartDate : formData.startDate}
                  onChange={(newDate) => setTempStartDate(newDate)}
                  open={openStartPicker}
                  onOpen={() => {
                    setTempStartDate(formData.startDate);
                    setOpenStartPicker(true);
                  }}
                  onClose={() => {
                    setTempStartDate(null);
                    setOpenStartPicker(false);
                  }}
                  onAccept={() => {
                    if (tempStartDate) {
                      updateField("startDate", tempStartDate);
                    }
                    setTempStartDate(null);
                    setOpenStartPicker(false);
                  }}
                  closeOnSelect={false}
                  readOnly={false}
                  views={["year", "month", "day"]}
                  minDate={dayjs()}
                  slots={{
                    textField: (params) => (
                      <TextField
                        {...params}
                        label="วันที่ใช้บริการ"
                        fullWidth
                        sx={{ my: 2 }}
                        onClick={(e) => {
                          e.stopPropagation();
                          setOpenStartPicker(true);
                        }}
                        value={formData.startDate ? dayjs(formData.startDate).format("DD/MM/BBBB") : ""}
                        InputProps={{
                          readOnly: true,
                          endAdornment: (
                            <InputAdornment position="end">
                              <IconButton
                                onClick={(e) => {
                                  e.stopPropagation();
                                  setOpenStartPicker(true);
                                }}
                              >
                                <Box
                                  component="img"
                                  src={calendarDate}
                                  alt="calendar"
                                  sx={{ width: 24, height: 24 }}
                                />
                              </IconButton>
                            </InputAdornment>
                          ),
                        }}
                      />
                    ),
                  }}
                  slotProps={{
                    calendarHeader: { format: "MMMM BBBB" },
                    actionBar: { actions: ["clear", "cancel", "accept"] },
                  }}
                  format="DD/MM/BBBB"
                />

                <DesktopDatePicker
                  value={tempEndDate !== null ? tempEndDate : formData.endDate}
                  onChange={(newDate) => setTempEndDate(newDate)}
                  open={openEndPicker}
                  onOpen={() => {
                    setTempEndDate(formData.endDate);
                    setOpenEndPicker(true);
                  }}
                  onClose={() => {
                    setTempEndDate(null);
                    setOpenEndPicker(false);
                  }}
                  onAccept={() => {
                    if (tempEndDate) {
                      updateField("endDate", tempEndDate);
                    }
                    setTempEndDate(null);
                    setOpenEndPicker(false);
                  }}
                  closeOnSelect={false}
                  readOnly={false}
                  views={["year", "month", "day"]}
                  minDate={formData.startDate || dayjs()}
                  slots={{
                    textField: (params) => (
                      <TextField
                        {...params}
                        label="ถึงวันที่"
                        fullWidth
                        sx={{ mb: 2 }}
                        onClick={(e) => {
                          e.stopPropagation();
                          setOpenEndPicker(true);
                        }}
                        value={formData.endDate ? dayjs(formData.endDate).format("DD/MM/BBBB") : ""}
                        InputProps={{
                          readOnly: true,
                          endAdornment: (
                            <InputAdornment position="end">
                              <IconButton
                                onClick={(e) => {
                                  e.stopPropagation();
                                  setOpenEndPicker(true);
                                }}
                              >
                                <Box
                                  component="img"
                                  src={calendarDate}
                                  alt="calendar"
                                  sx={{ width: 24, height: 24 }}
                                />
                              </IconButton>
                            </InputAdornment>
                          ),
                        }}
                      />
                    ),
                  }}
                  slotProps={{
                    calendarHeader: { format: "MMMM BBBB" },
                    actionBar: { actions: ["clear", "cancel", "accept"] },
                  }}
                  format="DD/MM/BBBB"
                />

                <TimePicker
                  format="HH:mm"
                  value={formData.startTime}
                  onChange={(newTime) => updateField("startTime", newTime)}
                  open={openTimePicker}
                  onOpen={() => setOpenTimePicker(true)}
                  onClose={() => setOpenTimePicker(false)}
                  readOnly={false}
                  ampm={false}
                  slotProps={{
                    textField: {
                      label: "เวลาเริ่มเดินทาง",
                      fullWidth: true,
                      sx: { mb: 2 },
                      onClick: (e) => {
                        e.stopPropagation();
                      },
                      InputProps: {
                        endAdornment: (
                          <InputAdornment position="end">
                            <IconButton
                              onClick={(e) => {
                                e.stopPropagation();
                                setOpenTimePicker(true);
                              }}
                            >
                              <Icon.AccessTime />
                            </IconButton>
                          </InputAdornment>
                        ),
                      },
                    },
                  }}
                />

                <Box sx={{ mb: 3 }}>
                  <RadioGroup
                    row
                  value={formData.overnight}
                  onChange={(e) => updateField("overnight", e.target.value as "no" | "yes")}
                  >
                    <FormControlLabel
                      value="no"
                      control={
                        <Radio
                          sx={{
                            color: "#2e7d32",
                            "&.Mui-checked": {
                              color: "#2e7d32",
                            },
                          }}
                        />
                      }
                      label="ไม่ค้างคืน"
                    />
                    <FormControlLabel
                      value="yes"
                      control={
                        <Radio
                          sx={{
                            color: "#2e7d32",
                            "&.Mui-checked": {
                              color: "#2e7d32",
                            },
                          }}
                        />
                      }
                      label="ค้างคืน"
                    />
                    {formData.overnight === "yes" && (
                      <TextField
                        type="number"
                        value={formData.nights || ""}
                        onChange={(e) => {
                          const val = e.target.value;
                          if (val === "" || val === null || val === undefined) {
                            updateField("nights", "");
                          } else {
                            const num = parseInt(val);
                            if (!isNaN(num) && num >= 1) {
                              updateField("nights", num);
                            }
                          }
                        }}
                        onBlur={(e) => {
                          const val = e.target.value;
                          if (!val || parseInt(val) < 1) {
                            updateField("nights", 1);
                          }
                        }}
                        inputProps={{ min: 1 }}
                        sx={{
                          ml: 2,
                          width: 100,
                          "& .MuiOutlinedInput-root": {
                            height: 40,
                          },
                        }}
                        InputProps={{
                          endAdornment: (
                            <InputAdornment position="end">
                              <Typography variant="body2">คืน</Typography>
                            </InputAdornment>
                          ),
                        }}
                      />
                    )}
                  </RadioGroup>
                </Box>

                <Typography variant="h6" fontWeight="bold" sx={{ mb: 2, mt: 3 }}>
                  2. สถานที่รับส่ง
                </Typography>

                <TextField
                  fullWidth
                  label="จุดต้นทาง"
                  value={formData.startPoint}
                  onClick={() => setOpenStartLocationPicker(true)}
                  InputProps={{
                    readOnly: true,
                    startAdornment: (
                      <InputAdornment position="start">
                        <Icon.LocationOn sx={{ color: "#2e7d32" }} />
                      </InputAdornment>
                    ),
                  }}
                  sx={{ mb: 2 }}
                  placeholder="เลือกจุดต้นทาง"
                />

                {formData.stopPoints.map((stop, index) => (
                  <Box
                    key={index}
                    sx={{ display: "flex", alignItems: "center", mb: 2, gap: 1 }}
                  >
                    <Badge
                      badgeContent={index + 1}
                      color="primary"
                      sx={{
                        "& .MuiBadge-badge": {
                          borderRadius: "50%",
                          minWidth: 24,
                          height: 24,
                        },
                      }}
                    >
                      <Box sx={{ width: 24, height: 24 }} />
                    </Badge>
                    <TextField
                      fullWidth
                      label="จุดแวะ"
                      value={stop}
                      onClick={() => openStopLocationPicker(index)}
                      InputProps={{
                        readOnly: true,
                      }}
                      placeholder="เลือกจุดแวะ"
                    />
                    <IconButton
                      onClick={() => removeStop(index)}
                      color="error"
                      size="small"
                    >
                      <Icon.Cancel />
                    </IconButton>
                    <LocationPicker
                      open={openStopLocationPickers[index] || false}
                      onClose={() => closeStopLocationPicker(index)}
                      onSelect={(location) =>
                        handleStopLocationSelect(index, location)
                      }
                      value={stop}
                      location={formData.stopPointsLocations[index]}
                      label={`จุดแวะ #${index + 1}`}
                    />
                  </Box>
                ))}

                <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
                  <Button
                    onClick={addStop}
                    sx={{
                      color: "#1b5e20",
                      textTransform: "none",
                      "&:hover": {
                        bgcolor: "rgba(27, 94, 32, 0.08)",
                      },
                    }}
                    startIcon={
                      <Box
                        sx={{
                          width: 24,
                          height: 24,
                          borderRadius: "50%",
                          bgcolor: "#1b5e20",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <Icon.Add sx={{ color: "#fff", fontSize: 18 }} />
                      </Box>
                    }
                  >
                    เพิ่มจุดแวะ
                  </Button>
                </Box>

                <TextField
                  fullWidth
                  label="สถานที่ส่ง"
                  value={formData.endPoint}
                  onClick={() => setOpenEndLocationPicker(true)}
                  InputProps={{
                    readOnly: true,
                    startAdornment: (
                      <InputAdornment position="start">
                        <Icon.LocationOn sx={{ color: "#2e7d32" }} />
                      </InputAdornment>
                    ),
                  }}
                  sx={{ mb: 3 }}
                  placeholder="เลือกสถานที่ส่ง"
                />

                <LocationPicker
                  open={openStartLocationPicker}
                  onClose={() => setOpenStartLocationPicker(false)}
                  onSelect={handleStartLocationSelect}
                  value={formData.startPoint}
                  location={formData.startPointLocation}
                  label="จุดต้นทาง"
                />

                <LocationPicker
                  open={openEndLocationPicker}
                  onClose={() => setOpenEndLocationPicker(false)}
                  onSelect={handleEndLocationSelect}
                  value={formData.endPoint}
                  location={formData.endPointLocation}
                  label="สถานที่ส่ง"
                />
              </Paper>
            </Box>

            <Box
              sx={{
                width: "100%",
                maxWidth: 450,
                mx: "auto",
                px: 2,
                mt: 4,
                mb: 6,
                display: "flex",
                justifyContent: "center",
              }}
            >
              <Button
                fullWidth
                variant="contained"
                onClick={() => {
                  handleNext();
                }}
                sx={{
                  bgcolor: "#2e7d32",
                  "&:hover": { bgcolor: "#2e7d32" },
                  width: 150,
                  height: 48,
                  fontWeight: "bold",
                  borderRadius: 3,
                }}
              >
                ถัดไป <Icon.ArrowForwardIos fontSize="small" sx={{ ml: 1 }} />
              </Button>
            </Box>
          </>
        )}

        {step === 3 && (
          <Box>
            <Box sx={{ display: "flex", justifyContent: "center", px: 2 }}>
              <Paper
                elevation={3}
                sx={{
                  width: "100%",
                  maxWidth: 450,
                  p: 3,
                  borderRadius: 3,
                  border: "1px solid #ddd",
                }}
              >
                <Typography
                  variant="h6"
                  align="center"
                  sx={{ fontWeight: "bold", mb: 3, color: "#2e7d32" }}
                >
                  รายละเอียดการจอง
                </Typography>
                <Stack spacing={1.5} sx={{ fontSize: 15, color: "#111" }}>
                  <Typography>
                    <strong>1. ชื่อรายการจองรถ:</strong> {formData.bookingName || "-"}
                  </Typography>
                  <Typography>
                    <strong>2. วันที่ใช้บริการ:</strong>{" "}
                    {formData.startDate ? dayjs(formData.startDate).format("DD MMMM BBBB") : "-"}
                  </Typography>
                  <Typography>
                    <strong>3. ถึงวันที่:</strong>{" "}
                    {formData.endDate ? dayjs(formData.endDate).format("DD MMMM BBBB") : "-"}
                  </Typography>
                  <Typography>
                    <strong>4. รวมวันที่ใช้บริการ:</strong> {calculateDays()}{" "}
                    วัน
                  </Typography>
                  <Typography>
                    <strong>5. เวลารับ:</strong>{" "}
                    {formData.startTime ? dayjs(formData.startTime).format("HH.mm") + "น." : "-"}
                  </Typography>
                  <Typography>
                    <strong>6. สถานที่รับ:</strong> {formData.startPoint || "-"}
                  </Typography>
                  {formData.stopPoints.length > 0 && (
                    <Typography>
                      <strong>7. จุดแวะ:</strong> {formData.stopPoints.join(", ")}
                    </Typography>
                  )}
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "8" : "7"}. ประเภทรถ:</strong>
                    {formData.selectedVehicleTypes.length > 0 ? (
                      <Box component="span" sx={{ ml: 1 }}>
                        {formData.selectedVehicleTypes.map((vehicleId) => {
                          const vehicle = vehicleTypes.find((v) => v.id === vehicleId);
                          if (!vehicle) return null;
                          const count = typeof formData.vehicleCounts[vehicleId] === "number" 
                            ? formData.vehicleCounts[vehicleId] 
                            : parseInt(String(formData.vehicleCounts[vehicleId] || 1));
                          return (
                            <Box key={vehicleId} component="span" sx={{ display: "block" }}>
                              - {vehicle.name} {count} คัน
                            </Box>
                          );
                        })}
                      </Box>
                    ) : (
                      " -"
                    )}
                  </Typography>
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "9" : "8"}. จำนวนผู้โดยสาร:</strong>{" "}
                    {formData.selectedVehicleTypes.length > 0
                      ? Object.values(formData.passengerCounts).reduce((sum: number, count: number | string) => {
                          const num = typeof count === "number" ? count : parseInt(String(count || 0));
                          return sum + (isNaN(num) ? 0 : num);
                        }, 0) + " ท่าน"
                      : "-"}
                  </Typography>
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "10" : "9"}. สถานที่ส่ง:</strong> {formData.endPoint || "-"}
                  </Typography>
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "11" : "10"}. ค้างคืน:</strong> {formData.overnight === "yes" ? `${formData.nights || 1} คืน` : "-"}
                  </Typography>
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "12" : "11"}. ผู้ประสานงาน:</strong>
                    {(formData.coordinators || []).length > 0 ? (
                      <Box component="span" sx={{ ml: 1 }}>
                        {(formData.coordinators || []).map((coord, idx) => {
                          const typeLabel = coordinatorTypeOptions.find((opt) => opt.value === coord.type)?.label || coord.type;
                          return (
                            <Box key={idx} component="span" sx={{ display: "block" }}>
                              - {coord.name} ({typeLabel}) - {coord.phone}
                            </Box>
                          );
                        })}
                      </Box>
                    ) : (
                      " -"
                    )}
                  </Typography>
                  <Typography>
                    <strong>{formData.stopPoints.length > 0 ? "13" : "12"}. สิ่งที่ลูกค้าขอร้องขอพิเศษ:</strong>
                    {formData.specialRequests.length > 0 ? (
                      <Box component="span" sx={{ ml: 1 }}>
                        {formData.specialRequests.map((request, idx) => (
                          <Box key={idx} component="span" sx={{ display: "block" }}>
                            {request}
                          </Box>
                        ))}
                      </Box>
                    ) : (
                      " -"
                    )}
                  </Typography>
                </Stack>
              </Paper>
            </Box>
            <Box
              sx={{
                width: "100%",
                maxWidth: 450,
                mx: "auto",
                px: 2,
                mt: 4,
                mb: 6,
                display: "flex",
                gap: 2,
              }}
            >
              <Button
                fullWidth
                variant="contained"
                onClick={handleConfirm}
                disabled={isSubmitting}
                sx={{
                  bgcolor: "#2e7d32",
                  "&:hover": { bgcolor: "#1b5e20" },
                  height: 48,
                  fontWeight: "bold",
                  borderRadius: 2,
                }}
              >
                {isSubmitting ? "กำลังบันทึก..." : "ยืนยันการจอง"}
              </Button>
              <Button
                fullWidth
                variant="outlined"
                onClick={handleBack}
                sx={{
                  borderColor: "#2e7d32",
                  color: "#2e7d32",
                  "&:hover": {
                    borderColor: "#1b5e20",
                    bgcolor: "rgba(46, 125, 50, 0.08)",
                  },
                  height: 48,
                  fontWeight: "bold",
                  borderRadius: 2,
                }}
              >
                แก้ไข
              </Button>
            </Box>
          </Box>
        )}

        {step === 2 && (
          <>
            <Box sx={{ display: "flex", justifyContent: "center", px: 2 }}>
              <Paper
                elevation={3}
                sx={{ width: "100%", maxWidth: 450, p: 3, borderRadius: 3 }}
              >
                <Typography variant="h6" fontWeight="bold" sx={{ mb: 3 }}>
                  3. ข้อมูลรถและจำนวนผู้โดยสาร
                </Typography>

                {/* เลือกประเภทรถ */}
                <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2 }}>
                  เลือกประเภทรถ
                </Typography>
                <Box
                  sx={{
                    display: "grid",
                    gridTemplateColumns: "repeat(2, 1fr)",
                    gap: 2,
                    mb: 3,
                  }}
                >
                  {loadingVehicleTypes ? (
                    <Typography>กำลังโหลดข้อมูลประเภทรถ...</Typography>
                  ) : vehicleTypes.length === 0 ? (
                    <Typography color="error">ไม่พบข้อมูลประเภทรถ</Typography>
                  ) : (
                    vehicleTypes.map((vehicle) => {
                      const isSelected = formData.selectedVehicleTypes.includes(vehicle.id);
                      return (
                        <Button
                          key={vehicle.id}
                          variant={isSelected ? "contained" : "outlined"}
                          onClick={() => toggleVehicleType(vehicle.id)}
                        sx={{
                          p: 2,
                          borderRadius: 2,
                          textTransform: "none",
                          borderColor: isSelected ? "#2e7d32" : "#ddd",
                          bgcolor: isSelected ? "#2e7d32" : "transparent",
                          color: isSelected ? "#fff" : "#000",
                          "&:hover": {
                            bgcolor: isSelected ? "#1b5e20" : "rgba(46, 125, 50, 0.08)",
                            borderColor: "#2e7d32",
                          },
                        }}
                      >
                        <Typography variant="body2" textAlign="center">
                          {vehicle.name}
                        </Typography>
                      </Button>
                    );
                    })
                  )}
                </Box>

                {/* ระบุจำนวนรถ */}
                {formData.selectedVehicleTypes.length > 0 && (
                  <>
                    <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2, mt: 3 }}>
                      ระบุจำนวนรถ
                    </Typography>
                    <Stack spacing={2} sx={{ mb: 3 }}>
                      {formData.selectedVehicleTypes.map((vehicleId) => {
                        const vehicle = vehicleTypes.find((v) => v.id === vehicleId);
                        if (!vehicle) return null;
                        return (
                          <Box
                            key={vehicleId}
                            sx={{
                              display: "flex",
                              alignItems: "center",
                              justifyContent: "space-between",
                              p: 2,
                              border: "1px solid #e0e0e0",
                              borderRadius: 2,
                            }}
                          >
                            <Typography variant="body1">{vehicle.name}</Typography>
                            <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                              <IconButton
                                onClick={() => updateVehicleCount(vehicleId, -1)}
                                sx={{
                                  bgcolor: "#2e7d32",
                                  color: "#fff",
                                  "&:hover": { bgcolor: "#1b5e20" },
                                }}
                                size="small"
                              >
                                <Icon.Remove />
                              </IconButton>
                              <TextField
                                type="number"
                                value={formData.vehicleCounts[vehicleId] || ""}
                                onChange={(e) => {
                                  const val = e.target.value;
                                  if (val === "" || val === null || val === undefined) {
                                    setFormData({
                                      ...formData,
                                      vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: "" },
                                    });
                                  } else {
                                    const num = parseInt(val);
                                    if (!isNaN(num) && num >= 1) {
                                      setFormData({
                                        ...formData,
                                        vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: num },
                                      });
                                    }
                                  }
                                }}
                                onBlur={(e) => {
                                  const val = e.target.value;
                                  if (!val || parseInt(val) < 1) {
                                    setFormData({
                                      ...formData,
                                      vehicleCounts: { ...formData.vehicleCounts, [vehicleId]: 1 },
                                    });
                                  }
                                }}
                                inputProps={{ min: 1 }}
                                sx={{
                                  width: 80,
                                  "& .MuiOutlinedInput-root": {
                                    height: 40,
                                  },
                                }}
                              />
                              <IconButton
                                onClick={() => updateVehicleCount(vehicleId, 1)}
                                sx={{
                                  bgcolor: "#2e7d32",
                                  color: "#fff",
                                  "&:hover": { bgcolor: "#1b5e20" },
                                }}
                                size="small"
                              >
                                <Icon.Add />
                              </IconButton>
                              <Typography sx={{ ml: 1 }}>คัน</Typography>
                            </Box>
                          </Box>
                        );
                      })}
                    </Stack>
                  </>
                )}

                {/* ระบุจำนวนผู้โดยสาร */}
                {formData.selectedVehicleTypes.length > 0 && (
                  <>
                    <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2, mt: 3 }}>
                      ระบุจำนวนผู้โดยสาร
                    </Typography>
                    <Stack spacing={2} sx={{ mb: 3 }}>
                      {formData.selectedVehicleTypes.map((vehicleId) => {
                        const vehicle = vehicleTypes.find((v) => v.id === vehicleId);
                        if (!vehicle) return null;
                        return (
                          <Box
                            key={vehicleId}
                            sx={{
                              display: "flex",
                              alignItems: "center",
                              justifyContent: "space-between",
                              p: 2,
                              border: "1px solid #e0e0e0",
                              borderRadius: 2,
                            }}
                          >
                            <Typography variant="body1">{vehicle.name}</Typography>
                            <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                              <IconButton
                                onClick={() => updatePassengerCount(vehicleId, -1)}
                                sx={{
                                  bgcolor: "#2e7d32",
                                  color: "#fff",
                                  "&:hover": { bgcolor: "#1b5e20" },
                                }}
                                size="small"
                              >
                                <Icon.Remove />
                              </IconButton>
                              <TextField
                                type="number"
                                value={formData.passengerCounts[vehicleId] || ""}
                                onChange={(e) => {
                                  const val = e.target.value;
                                  if (val === "" || val === null || val === undefined) {
                                    setFormData({
                                      ...formData,
                                      passengerCounts: { ...formData.passengerCounts, [vehicleId]: "" },
                                    });
                                  } else {
                                    const num = parseInt(val);
                                    if (!isNaN(num) && num >= 1) {
                                      setFormData({
                                        ...formData,
                                        passengerCounts: { ...formData.passengerCounts, [vehicleId]: num },
                                      });
                                    }
                                  }
                                }}
                                onBlur={(e) => {
                                  const val = e.target.value;
                                  if (!val || parseInt(val) < 1) {
                                    setFormData({
                                      ...formData,
                                      passengerCounts: { ...formData.passengerCounts, [vehicleId]: 1 },
                                    });
                                  }
                                }}
                                inputProps={{ min: 1 }}
                                sx={{
                                  width: 80,
                                  "& .MuiOutlinedInput-root": {
                                    height: 40,
                                  },
                                }}
                              />
                              <IconButton
                                onClick={() => updatePassengerCount(vehicleId, 1)}
                                sx={{
                                  bgcolor: "#2e7d32",
                                  color: "#fff",
                                  "&:hover": { bgcolor: "#1b5e20" },
                                }}
                                size="small"
                              >
                                <Icon.Add />
                              </IconButton>
                              <Typography sx={{ ml: 1 }}>ท่าน</Typography>
                            </Box>
                          </Box>
                        );
                      })}
                    </Stack>
                  </>
                )}

                {/* ระบุผู้ประสานงาน */}
                <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2, mt: 3 }}>
                  ระบุผู้ประสานงาน*
                </Typography>
                {(formData.coordinators || []).map((coordinator, index) => (
                  <Box key={index} sx={{ mb: 2 }}>
                    <TextField
                      select
                      fullWidth
                      label="ประเภท*"
                      value={coordinator.type}
                      onChange={(e) => updateCoordinator(index, "type", e.target.value)}
                      sx={{ mb: 2 }}
                    >
                      {coordinatorTypeOptions.map((option) => (
                        <MenuItem key={option.value} value={option.value}>
                          {option.label}
                        </MenuItem>
                      ))}
                    </TextField>
                    <TextField
                      fullWidth
                      label="ชื่อผู้ประสานงาน*"
                      value={coordinator.name}
                      onChange={(e) => updateCoordinator(index, "name", e.target.value)}
                      placeholder="ระบุชื่อผู้ประสานงาน"
                      sx={{ mb: 2 }}
                    />
                    <TextField
                      fullWidth
                      label="เบอร์โทร*"
                      value={coordinator.phone}
                      onChange={(e) => updateCoordinator(index, "phone", e.target.value)}
                      placeholder="ระบุเบอร์โทร"
                      inputProps={{ inputMode: "numeric", pattern: "[0-9]*" }}
                      sx={{ mb: 2 }}
                      InputProps={{
                        endAdornment: (formData.coordinators || []).length > 1 ? (
                          <InputAdornment position="end">
                            <IconButton
                              onClick={() => removeCoordinator(index)}
                              color="error"
                              size="small"
                              edge="end"
                            >
                              <Icon.Cancel />
                            </IconButton>
                          </InputAdornment>
                        ) : undefined,
                      }}
                    />
                  </Box>
                ))}
                <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
                  <Button
                    onClick={addCoordinator}
                    sx={{
                      color: "#1b5e20",
                      textTransform: "none",
                      "&:hover": {
                        bgcolor: "rgba(27, 94, 32, 0.08)",
                      },
                    }}
                    startIcon={
                      <Box
                        sx={{
                          width: 24,
                          height: 24,
                          borderRadius: "50%",
                          bgcolor: "#1b5e20",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <Icon.Add sx={{ color: "#fff", fontSize: 18 }} />
                      </Box>
                    }
                  >
                    เพิ่มผู้ประสานงาน
                  </Button>
                </Box>

                {/* คำร้องขอพิเศษ */}
                <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2, mt: 3 }}>
                  คำร้องขอพิเศษ
                </Typography>
                {formData.specialRequests.map((request, index) => (
                  <Box
                    key={index}
                    sx={{ display: "flex", alignItems: "flex-start", gap: 1, mb: 2 }}
                  >
                    <Badge
                      badgeContent={index + 1}
                      color="primary"
                      sx={{
                        "& .MuiBadge-badge": {
                          borderRadius: "50%",
                          minWidth: 24,
                          height: 24,
                        },
                      }}
                    >
                      <Box sx={{ width: 24, height: 24 }} />
                    </Badge>
                    <TextField
                      fullWidth
                      multiline
                      rows={3}
                      value={request}
                      onChange={(e) => updateSpecialRequest(index, e.target.value)}
                      placeholder="ระบุคำร้องขอพิเศษ"
                    />
                    <IconButton
                      onClick={() => removeSpecialRequest(index)}
                      color="error"
                      size="small"
                    >
                      <Icon.Cancel />
                    </IconButton>
                  </Box>
                ))}
                <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 2 }}>
                  <Button
                    onClick={addSpecialRequest}
                    sx={{
                      color: "#1b5e20",
                      textTransform: "none",
                      "&:hover": {
                        bgcolor: "rgba(27, 94, 32, 0.08)",
                      },
                    }}
                    startIcon={
                      <Box
                        sx={{
                          width: 24,
                          height: 24,
                          borderRadius: "50%",
                          bgcolor: "#1b5e20",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <Icon.Add sx={{ color: "#fff", fontSize: 18 }} />
                      </Box>
                    }
                  >
                    เพิ่มคำร้องขอพิเศษ
                  </Button>
                </Box>
              </Paper>
            </Box>

            <Box
              sx={{
                width: "100%",
                maxWidth: 450,
                mx: "auto",
                px: 2,
                mt: 4,
                mb: 6,
                display: "flex",
                justifyContent: "center",
                gap: 2,
              }}
            >
              <Button
                variant="outlined"
                onClick={handleBack}
                sx={{
                  borderColor: "#2e7d32",
                  color: "#2e7d32",
                  "&:hover": {
                    borderColor: "#1b5e20",
                    bgcolor: "rgba(46, 125, 50, 0.08)",
                  },
                  width: 150,
                  height: 48,
                  fontWeight: "bold",
                  borderRadius: 3,
                }}
              >
                <Icon.ArrowBackIos fontSize="small" sx={{ mr: 1 }} />
                ย้อนกลับ
              </Button>
              <Button
                fullWidth
                variant="contained"
                onClick={handleNext}
                sx={{
                  bgcolor: "#2e7d32",
                  "&:hover": { bgcolor: "#1b5e20" },
                  width: 150,
                  height: 48,
                  fontWeight: "bold",
                  borderRadius: 3,
                }}
              >
                ถัดไป <Icon.ArrowForwardIos fontSize="small" sx={{ ml: 1 }} />
              </Button>
            </Box>
          </>
        )}

        {step === 4 && (
          <Box
            sx={{
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              mt: 4,
            }}
          >
            <Typography
              sx={{
                fontSize: "1.2rem",
                fontWeight: "bold",
                color: "#0038FF",
                mb: 4,
                textAlign: "center",
              }}
            >
              คุณต้องการยืนยันการจองใช่ไหม ?
            </Typography>
            <Stack direction="row" spacing={3}>
              <Button
                variant="contained"
                sx={{
                  bgcolor: "#0038FF",
                  color: "#fff",
                  width: 120,
                  height: 50,
                  fontWeight: "bold",
                  "&:hover": { bgcolor: "#002CB1" },
                }}
                onClick={handleConfirm}
              >
                ยืนยัน
              </Button>
              <Button
                variant="contained"
                sx={{
                  bgcolor: "#FFC107",
                  color: "#000",
                  width: 120,
                  height: 50,
                  fontWeight: "bold",
                  "&:hover": { bgcolor: "#FFA000" },
                }}
                onClick={handleBack}
              >
                ยกเลิก
              </Button>
            </Stack>
          </Box>
        )}
      </AppLayout>
    </Box>
  );
};

export default BookingEvent;
