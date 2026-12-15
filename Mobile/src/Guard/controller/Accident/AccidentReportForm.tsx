import React, { useState, useEffect, useContext, useRef } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  Button,
  Stack,
  Grid,
  InputAdornment,
  IconButton,
} from "@mui/material";
import { DatePicker, TimePicker, PickersActionBar } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { useNavigate, useLocation } from "react-router-dom";
import { MainContext, HttpContext } from "@/context/Context";
import { GUARD_HOME_PATH, GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import LocationPicker from "@/Employee/controller/Booking/Event/LocationPicker";
import * as Icons from "@mui/icons-material";

interface LocationData {
  name: string;
  lat: number;
  lng: number;
}

interface AccidentFormData {
  accident_date: Dayjs | null;
  accident_time: Dayjs | null;
  vehicle_plate: string;
  vehicle_number: string;
  vehicle_type: string;
  route: string;
  factory: string;
  accident_type: string;
  accident_location: {
    address: string;
    lat: number;
    lng: number;
  };
  driver_name: string;
  driver_phone: string;
  driver_age: string;
  work_years: string;
  staff: string;
  zone_manager: string;
  details: string;
  remarks: string;
}

interface ImageFile {
  file: File;
  preview: string;
}

const AccidentReportForm = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { auth, AddAlert } = useContext(MainContext);
  const { Get, PostForm, ErrorResponse, MessageResponse } = useContext(HttpContext);

  // รับ accidentType จาก location state เพื่อใช้กำหนด severity_level
  const accidentType = location.state?.accidentType as { id: number; label: string } | undefined;

  const [formData, setFormData] = useState<AccidentFormData>({
    accident_date: dayjs(),
    accident_time: dayjs(),
    vehicle_plate: "",
    vehicle_number: "",
    vehicle_type: "",
    route: "",
    factory: "",
    accident_type: "",
    accident_location: {
      address: "",
      lat: 0,
      lng: 0,
    },
    driver_name: "",
    driver_phone: "",
    driver_age: "",
    work_years: "",
    staff: "",
    zone_manager: "",
    details: "",
    remarks: "",
  });

  const [openLocationPicker, setOpenLocationPicker] = useState(false);
  const [openDatePicker, setOpenDatePicker] = useState(false);
  const [openTimePicker, setOpenTimePicker] = useState(false);
  const [tempDate, setTempDate] = useState<Dayjs | null>(null);
  const [tempTime, setTempTime] = useState<Dayjs | null>(null);
  const [images, setImages] = useState<ImageFile[]>([]);
  const [loading, setLoading] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);


  useEffect(() => {
    if (auth?.user) {
      fetchDriverInfo();
    }
  }, [auth?.user]);

  const fetchDriverInfo = async () => {
    try {
      const response = await Get("accident-staff/driver-info");
      
      if (response?.data?.success && response.data.data) {
        const data = response.data.data;
        
        // คำนวณอายุจาก birthdate
        let calculatedAge = "";
        if (data.driver?.birthdate) {
          const birthDate = dayjs(data.driver.birthdate);
          const age = dayjs().diff(birthDate, "year");
          calculatedAge = `${age} ปี`;
        }
        
        // คำนวณอายุงานจาก start_date
        let calculatedWorkYears = "";
        if (data.driver?.start_date) {
          const startDate = dayjs(data.driver.start_date);
          const now = dayjs();
          const years = now.diff(startDate, "year");
          const months = now.diff(startDate, "month") % 12;
          calculatedWorkYears = `${years} ปี ${months} เดือน`;
        }
        
        setFormData((prev) => ({
          ...prev,
          vehicle_plate: data.vehicle_plate || "",
          vehicle_number: data.vehicle_number || "",
          vehicle_type: data.vehicle_type || "",
          route: data.route || "",
          factory: data.factory || "",
          driver_name: data.driver?.name || "",
          driver_phone: data.driver?.phone || "",
          driver_age: calculatedAge,
          work_years: calculatedWorkYears,
          staff: data.staff
            ? `${data.staff.name} (${data.staff.phone || ""})`
            : "",
          zone_manager: data.zone_manager
            ? `${data.zone_manager.name} (${data.zone_manager.phone || ""})`
            : "",
        }));
      }
    } catch (error) {
      console.error("Error fetching driver info:", error);
      // Fallback: ใช้ข้อมูลจาก auth.user
      if (auth?.user) {
        const user = auth.user;
        setFormData((prev) => ({
          ...prev,
          vehicle_plate: user.vehicle_plate || user.registration_car || "",
          vehicle_number: user.vehicle_number || "",
          route: user.route_name || user.route || "",
          factory: user.company?.name_business || "",
          driver_name: user.name || "",
          driver_phone: user.phone || user.phone_number || "",
        }));
      }
    }
  };

  const handleDateAccept = () => {
    if (tempDate) {
      setFormData((prev) => ({
        ...prev,
        accident_date: tempDate,
      }));
    }
    setTempDate(null);
    setOpenDatePicker(false);
  };

  const handleTimeAccept = () => {
    if (tempTime) {
      setFormData((prev) => ({
        ...prev,
        accident_time: tempTime,
      }));
    }
    setTempTime(null);
    setOpenTimePicker(false);
  };

  const handleInputChange = (
    e: React.ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
  };

  const handleLocationSelect = (location: LocationData) => {
    setFormData((prev) => ({
      ...prev,
      accident_location: {
        address: location.name,
        lat: location.lat,
        lng: location.lng,
      },
    }));
  };

  const handleImageChange = (event: React.ChangeEvent<HTMLInputElement>) => {
    if (!event.target.files || event.target.files.length === 0) return;

    const files = Array.from(event.target.files);
    const newImages: ImageFile[] = files.map((file) => ({
      file,
      preview: URL.createObjectURL(file),
    }));

    setImages((prev) => [...prev, ...newImages]);
    event.target.value = "";
  };

  const handleRemoveImage = (index: number) => {
    setImages((prev) => {
      const removed = prev[index];
      if (removed.preview) {
        URL.revokeObjectURL(removed.preview);
      }
      return prev.filter((_, i) => i !== index);
    });
  };

  const handleClear = () => {
    setFormData({
      accident_date: dayjs(),
      accident_time: dayjs(),
      vehicle_plate: formData.vehicle_plate,
      vehicle_number: formData.vehicle_number,
      vehicle_type: formData.vehicle_type,
      route: formData.route,
      factory: formData.factory,
      accident_type: "",
      accident_location: {
        address: "",
        lat: 0,
        lng: 0,
      },
      driver_name: formData.driver_name,
      driver_phone: formData.driver_phone,
      driver_age: formData.driver_age,
      work_years: formData.work_years,
      staff: formData.staff,
      zone_manager: formData.zone_manager,
      details: "",
      remarks: "",
    });
    setImages([]);
  };

  const handleSubmit = async () => {
    if (!formData.accident_date) {
      AddAlert("กรุณาเลือกวันที่เกิดเหตุ", "error");
      return;
    }

    if (!formData.accident_time) {
      AddAlert("กรุณาเลือกเวลาเกิดเหตุ", "error");
      return;
    }

    if (!formData.accident_type.trim()) {
      AddAlert("กรุณากรอกลักษณะเกิดเหตุ", "error");
      return;
    }

    if (!formData.accident_location.address.trim()) {
      AddAlert("กรุณาเลือกสถานที่เกิดเหตุ", "error");
      return;
    }

    try {
      setLoading(true);

      const formDataToSend = new FormData();

      // ข้อมูลฟอร์ม
      formDataToSend.append("accident_date", formData.accident_date.format("YYYY-MM-DD"));
      formDataToSend.append("accident_time", formData.accident_time.format("HH:mm"));
      formDataToSend.append("accident_location", JSON.stringify(formData.accident_location));
      formDataToSend.append("accident_description", formData.accident_type);
      
      // รายละเอียด
      if (formData.details) {
        formDataToSend.append("accident_detail_text", formData.details);
      }
      
      // หมายเหตุ
      if (formData.remarks) {
        formDataToSend.append("witness_statement", formData.remarks);
      }
      
      // ข้อมูลรถ
      if (formData.vehicle_plate) {
        formDataToSend.append("vehicle_plate", formData.vehicle_plate);
      }
      if (formData.vehicle_number) {
        formDataToSend.append("vehicle_number", formData.vehicle_number);
      }
      if (formData.vehicle_type) {
        formDataToSend.append("vehicle_type", formData.vehicle_type);
      }
      
      // work_category ชื่อโรงงาน
      if (formData.factory) {
        formDataToSend.append("work_category", formData.factory);
      }

      // ข้อมูลพนักงานขับรถ
      if (auth?.user?.id) {
        formDataToSend.append("driver_id", String(auth.user.id));
      }
      if (formData.driver_name) {
        formDataToSend.append("phone", formData.driver_phone);
        // victim_name (ชื่อคนขับ)
        formDataToSend.append("victim_name", formData.driver_name);
      }

      // ข้อมูล severity_level ตาม accidentType ที่ส่งมาจากหน้า Home
      if (accidentType) {
        if (accidentType.id === 1) {
          // อุบัติเหตุเล็กน้อย
          formDataToSend.append("severity_level", "minor");
        } else if (accidentType.id === 2) {
          // อุบัติเหตุปานกลาง
          formDataToSend.append("severity_level", "moderate");
        } else {
          formDataToSend.append("severity_level", "minor");
        }
      } else {
        // ถ้าไม่มี accidentType ให้ default เป็น minor
        formDataToSend.append("severity_level", "minor");
      }

      // หมายเหตุ
      if (formData.remarks) {
        formDataToSend.append("witness_statement", formData.remarks);
      }

      // รูปภาพ
      images.forEach((image) => {
        formDataToSend.append("images[]", image.file);
      });

      // ส่งข้อมูลไป API
      const response = await PostForm("accident-staff", formDataToSend);

      if (response?.data?.success) {
        AddAlert(
          MessageResponse(response) || "บันทึกข้อมูลอุบัติเหตุสำเร็จ",
          "success"
        );
        navigate(GUARD_HOME_PATH);
      } else {
        AddAlert("เกิดข้อผิดพลาดในการบันทึกข้อมูล", "error");
      }
    } catch (error) {
      console.error("Error submitting accident report:", error);
      AddAlert(ErrorResponse(error) || "เกิดข้อผิดพลาดในการบันทึกข้อมูล", "error");
    } finally {
      setLoading(false);
    }
  };

  const handleBack = () => {
    navigate(GUARD_HOME_PATH);
  };

  const handleSettingClick = () => {
    navigate(GUARD_PROFILE_PATH);
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBackButton={true}
      onBackClick={handleBack}
      showSubmitButton={false}
      showBackgroundCircles={true}
      onSettingClick={handleSettingClick}
      containerSx={{
        backgroundColor: "#f9f9f9",
      }}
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
        userName={auth?.user?.name}
        showName={true}
        greeting="สวัสดี"
        containerSx={{ mt: 10, ml: 10 }}
      />

      {/* ฟอร์มแจ้งอุบัติเหตุ */}
      <Paper
        elevation={2}
        sx={{
          width: "100%",
          borderRadius: 3,
          p: 3,
          mx: 4,
          my: 2,
          boxShadow: "0 2px 8px rgba(0,0,0,0.1)",
        }}
      >
        <Typography
          variant="h6"
          sx={{
            fontWeight: "bold",
            mb: 3,
            textAlign: "center",
            color: "#1976d2",
          }}
        >
          แบบฟอร์มแจ้งอุบัติเหตุ
        </Typography>

        <Stack spacing={2.5}>
          {/* วันที่เกิดเหตุ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              วันที่เกิดเหตุ <span style={{ color: "red" }}>*</span>
            </Typography>
            <DatePicker
              open={openDatePicker}
              value={tempDate !== null ? tempDate : formData.accident_date}
              onChange={(newDate) => {
                if (newDate === null) {
                  setTempDate(null);
                  return;
                }
                setTempDate(newDate);
              }}
              onOpen={() => {
                setTempDate(formData.accident_date);
                setOpenDatePicker(true);
              }}
              onClose={() => {
                setTempDate(null);
                setOpenDatePicker(false);
              }}
              onAccept={handleDateAccept}
              closeOnSelect={false}
              format="DD/MM/BBBB"
              views={["year", "month", "day"]}
              slots={{
                textField: (params) => (
                  <TextField
                    {...params}
                    fullWidth
                    size="small"
                    value={formData.accident_date ? formData.accident_date.format("DD/MM/BBBB") : ""}
                    onClick={() => setOpenDatePicker(true)}
                    InputProps={{
                      ...params.InputProps,
                      readOnly: true,
                      endAdornment: (
                        <InputAdornment position="end">
                          <IconButton
                            onClick={(e) => {
                              e.stopPropagation();
                              setOpenDatePicker(true);
                            }}
                            edge="end"
                          >
                            <Icons.CalendarToday fontSize="small" />
                          </IconButton>
                        </InputAdornment>
                      ),
                    }}
                  />
                ),
                actionBar: (props) => (
                  <PickersActionBar
                    {...props}
                    onClear={() => {
                      setTempDate(null);
                      setFormData((prev) => ({
                        ...prev,
                        accident_date: dayjs(),
                      }));
                    }}
                  />
                ),
              }}
              slotProps={{
                calendarHeader: { format: "MMMM BBBB" },
                actionBar: { actions: ["clear", "cancel", "accept"] },
              }}
            />
          </Box>

          {/* เวลาเกิดเหตุ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              เวลาเกิดเหตุ <span style={{ color: "red" }}>*</span>
            </Typography>
            <TimePicker
              open={openTimePicker}
              value={tempTime !== null ? tempTime : formData.accident_time}
              onChange={(newTime) => {
                if (newTime === null) {
                  setTempTime(null);
                  return;
                }
                setTempTime(newTime);
              }}
              onOpen={() => {
                setTempTime(formData.accident_time);
                setOpenTimePicker(true);
              }}
              onClose={() => {
                setTempTime(null);
                setOpenTimePicker(false);
              }}
              onAccept={handleTimeAccept}
              closeOnSelect={false}
              format="HH:mm"
              slots={{
                textField: (params) => (
                  <TextField
                    {...params}
                    fullWidth
                    size="small"
                    value={formData.accident_time ? formData.accident_time.format("HH:mm") : ""}
                    onClick={() => setOpenTimePicker(true)}
                    InputProps={{
                      ...params.InputProps,
                      readOnly: true,
                      endAdornment: (
                        <InputAdornment position="end">
                          <IconButton
                            onClick={(e) => {
                              e.stopPropagation();
                              setOpenTimePicker(true);
                            }}
                            edge="end"
                          >
                            <Icons.AccessTime fontSize="small" />
                          </IconButton>
                        </InputAdornment>
                      ),
                    }}
                  />
                ),
                actionBar: (props) => (
                  <PickersActionBar
                    {...props}
                    onClear={() => {
                      setTempTime(null);
                      setFormData((prev) => ({
                        ...prev,
                        accident_time: dayjs(),
                      }));
                    }}
                  />
                ),
              }}
              slotProps={{
                actionBar: { actions: ["clear", "cancel", "accept"] },
              }}
            />
          </Box>

          {/* รถทะเบียน */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              รถทะเบียน
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.vehicle_plate}
              placeholder="1 กก 1111 (ดึงข้อมูล)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* เบอร์รถ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              เบอร์รถ
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.vehicle_number}
              placeholder="V01 (ดึงข้อมูล)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* สาย */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              สาย
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.route}
              placeholder="หนองมะนาว 1 (ดึงข้อมูล)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* โรงงาน */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              โรงงาน
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.factory}
              placeholder="โรงงานแบรนด์ (ดึงข้อมูลว่าโรงงานไหน)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* ลักษณะเกิดเหตุ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              ลักษณะเกิดเหตุ <span style={{ color: "red" }}>*</span>
            </Typography>
            <TextField
              fullWidth
              size="small"
              name="accident_type"
              value={formData.accident_type}
              onChange={handleInputChange}
              placeholder="ระบุลักษณะการเกิดเหตุ"
            />
          </Box>

          {/* สถานที่เกิดเหตุ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              สถานที่เกิดเหตุ <span style={{ color: "red" }}>*</span>
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.accident_location.address}
              onClick={() => setOpenLocationPicker(true)}
              placeholder="เลือกสถานที่เกิดเหตุ"
              InputProps={{
                readOnly: true,
                startAdornment: (
                  <InputAdornment position="start">
                    <Icons.LocationOn sx={{ color: "#2e7d32" }} />
                  </InputAdornment>
                ),
              }}
            />
          </Box>

          {/* ชื่อพนักงานขับรถ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              ชื่อพนักงานขับรถ
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.driver_name}
              placeholder="นายชัยยุทธ สาวาปี (ดึงข้อมูลผู้ขับ)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* เบอร์โทร */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              เบอร์โทร
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.driver_phone}
              placeholder="0811111111 (ดึงข้อมูลเบอร์ผู้ขับ)"
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* อายุ และ อายุงาน */}
          <Grid container spacing={0}>
            <Grid item xs={6} sx={{ pr: 1 }}>
              <Box>
                <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
                  อายุ
                </Typography>
                <TextField
                  fullWidth
                  size="small"
                  value={formData.driver_age}
                  InputProps={{
                    readOnly: true,
                  }}
                  sx={{
                    backgroundColor: "#f5f5f5",
                    "& .MuiOutlinedInput-root": {
                      "& fieldset": {
                        borderColor: "#e0e0e0",
                      },
                    },
                  }}
                />
              </Box>
            </Grid>
            <Grid item xs={6} sx={{ pl: 1 }}>
              <Box>
                <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
                  อายุงาน
                </Typography>
                <TextField
                  fullWidth
                  size="small"
                  value={formData.work_years}
                  InputProps={{
                    readOnly: true,
                  }}
                  sx={{
                    backgroundColor: "#f5f5f5",
                    "& .MuiOutlinedInput-root": {
                      "& fieldset": {
                        borderColor: "#e0e0e0",
                      },
                    },
                  }}
                />
              </Box>
            </Grid>
          </Grid>

          {/* สต๊าฟ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              สต๊าฟ
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.staff}
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* หัวหน้าโซน */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#999" }}>
              หัวหน้าโซน
            </Typography>
            <TextField
              fullWidth
              size="small"
              value={formData.zone_manager}
              InputProps={{
                readOnly: true,
              }}
              sx={{
                backgroundColor: "#f5f5f5",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#e0e0e0",
                  },
                },
              }}
            />
          </Box>

          {/* รายละเอียด */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              รายละเอียด
            </Typography>
            <TextField
              fullWidth
              multiline
              rows={4}
              size="small"
              name="details"
              value={formData.details}
              onChange={handleInputChange}
              placeholder="กรอกรายละเอียดเพิ่มเติม"
            />
          </Box>

          {/* หมายเหตุ */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              หมายเหตุ
            </Typography>
            <TextField
              fullWidth
              multiline
              rows={4}
              size="small"
              name="remarks"
              value={formData.remarks}
              onChange={handleInputChange}
              placeholder="กรอกหมายเหตุเพิ่มเติม"
            />
          </Box>

          {/* แนบรูป */}
          <Box>
            <Typography variant="body2" sx={{ mb: 1, color: "#666" }}>
              แนบรูป
            </Typography>
            <input
              type="file"
              ref={fileInputRef}
              style={{ display: "none" }}
              onChange={handleImageChange}
              accept="image/*"
              multiple
            />
            <Box
              onClick={() => fileInputRef.current?.click()}
              sx={{
                border: "2px dashed #ccc",
                borderRadius: 2,
                p: 3,
                textAlign: "center",
                cursor: "pointer",
                backgroundColor: "#fafafa",
                "&:hover": {
                  backgroundColor: "#f0f0f0",
                  borderColor: "#999",
                },
              }}
            >
              <Icons.CloudUpload sx={{ fontSize: 48, color: "#999", mb: 1 }} />
              <Typography variant="body1" fontWeight="bold" sx={{ mb: 0.5 }}>
                Browse Files
              </Typography>
              <Typography variant="body2" color="textSecondary">
                Drag and drop files here
              </Typography>
            </Box>

            {/* แสดงรูปที่อัปโหลด */}
            {images.length > 0 && (
              <Box sx={{ mt: 2, display: "flex", flexWrap: "wrap", gap: 2 }}>
                {images.map((image, index) => (
                  <Box
                    key={index}
                    sx={{
                      position: "relative",
                      width: 100,
                      height: 100,
                    }}
                  >
                    <Box
                      component="img"
                      src={image.preview}
                      alt={`Upload ${index + 1}`}
                      sx={{
                        width: "100%",
                        height: "100%",
                        objectFit: "cover",
                        borderRadius: 1,
                        border: "1px solid #ddd",
                      }}
                    />
                    <IconButton
                      size="small"
                      onClick={() => handleRemoveImage(index)}
                      sx={{
                        position: "absolute",
                        top: -8,
                        right: -8,
                        backgroundColor: "white",
                        boxShadow: 1,
                        "&:hover": {
                          backgroundColor: "#f5f5f5",
                        },
                      }}
                    >
                      <Icons.Close fontSize="small" />
                    </IconButton>
                  </Box>
                ))}
              </Box>
            )}
          </Box>

          {/* ปุ่มเคลียร์ และ ส่งข้อมูล */}
          <Box sx={{ display: "flex", gap: 2, mt: 3 }}>
            <Button
              variant="outlined"
              fullWidth
              onClick={handleClear}
              sx={{
                color: "#666",
                borderColor: "#ccc",
                py: 1.5,
              }}
            >
              เคลียร์
            </Button>
            <Button
              variant="contained"
              fullWidth
              onClick={handleSubmit}
              disabled={loading}
              sx={{
                backgroundColor: "#1976d2",
                py: 1.5,
                "&:hover": {
                  backgroundColor: "#1565c0",
                },
              }}
            >
              {loading ? "กำลังส่ง..." : "ส่งข้อมูล"}
            </Button>
          </Box>
        </Stack>
      </Paper>

      {/* Location Picker Dialog */}
      <LocationPicker
        open={openLocationPicker}
        onClose={() => setOpenLocationPicker(false)}
        onSelect={handleLocationSelect}
        value={formData.accident_location.address}
        label="เลือกสถานที่เกิดเหตุ"
      />
    </AppLayout>
  );
};

export default AccidentReportForm;

