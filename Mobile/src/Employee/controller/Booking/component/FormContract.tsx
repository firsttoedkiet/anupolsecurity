import {
  Box,
  Typography,
  TextField,
  Button,
  MenuItem,
  Select,
  CircularProgress,
} from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useState, useContext, useEffect } from "react";
import { useSearchParams, useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../../assets/icon/profile.png";
import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import dayjs, { Dayjs } from "dayjs";
import {
  DatePicker,
  PickersActionBar,
} from "@mui/x-date-pickers";

interface Route {
  route_id: number;
  route_code: string;
  route_name: string;
  round_in: string;
  round_out: string;
}

const FormContract = () => {
  const [searchParams] = useSearchParams();
  const { Post, Get } = useContext(HttpContext);
  const { toDate } = useContext(ToolsContext);
  const navigate = useNavigate();
  const bookingId = searchParams.get("booking_id");
  const detailId  = searchParams.get("detail_id");

  const { auth, AddAlert } = useContext(MainContext);

  const [formData, setFormData] = useState({
    issue: "",
    details: "",
    // สำหรับกรณี overdue
    overdue_route_id: "",
    overdue_booking_type: "",
    overdue_booking_time: "",
    overdue_start_date: "",
  });

  useEffect(() => {
    if (formData.overdue_start_date) {
      setTempDate(dayjs(formData.overdue_start_date));
    } else {
      setTempDate(null);
    }
  }, [formData.overdue_start_date]);

  const [submitting, setSubmitting] = useState(false);
  const [routes, setRoutes] = useState<Route[]>([]);
  const [loadingRoutes, setLoadingRoutes] = useState(false);
  const [availableTimes, setAvailableTimes] = useState<string[]>([]);
  const [openDatePicker, setOpenDatePicker] = useState(false);
  const [tempDate, setTempDate] = useState<Dayjs | null>(null);


  useEffect(() => {
    if (formData.issue === "overdue") {
      setLoadingRoutes(true);
      Get("company-vehicles")
        .then((res) => {
          if (res?.data?.success && res.data.data) {
            const routesData = res.data.data.map((cv: { route_id: number; route_code: string; route_name: string; round_in: string; round_out: string }) => ({
              route_id: cv.route_id,
              route_code: cv.route_code,
              route_name: cv.route_name,
              round_in: cv.round_in || "",
              round_out: cv.round_out || "",
            }));
            const uniqueRoutes = routesData.filter(
              (route: Route, index: number, self: Route[]) =>
                index === self.findIndex((r) => r.route_id === route.route_id)
            );
            setRoutes(uniqueRoutes);
          } else {
            console.log("No routes data in response:", res?.data);
          }
        })
        .catch((err) => {
          console.error("Error fetching routes:", err);
          AddAlert("ไม่สามารถดึงข้อมูลสายรถได้", "error");
        })
        .finally(() => setLoadingRoutes(false));
    }
  }, [formData.issue, Get, AddAlert]);

  const timeToMinutes = (timeStr: string): number => {
    const parts = timeStr.split(":");
    if (parts.length >= 2) {
      const hours = parseInt(parts[0], 10) || 0;
      const minutes = parseInt(parts[1], 10) || 0;
      return hours * 60 + minutes;
    }
    return 0;
  };

  const isTimePassed = (timeStr: string, selectedDate: string | null): boolean => {
    if (!selectedDate) return false;
    
    const selected = dayjs(selectedDate);
    const today = dayjs().startOf("day");
    const now = dayjs();
    
    // ถ้าเลือกวันนี้ ให้เช็คว่าเวลาผ่านมาแล้วหรือไม่
    if (selected.isSame(today, "day")) {
      const timeInMinutes = timeToMinutes(timeStr);
      const currentTime = now.hour() * 60 + now.minute();
      return timeInMinutes < currentTime;
    }
    
    return false;
  };

  useEffect(() => {
    if (
      formData.issue === "overdue" &&
      formData.overdue_route_id &&
      formData.overdue_booking_type
    ) {
      const selectedRoute = routes.find(
        (r) => r.route_id.toString() === formData.overdue_route_id.toString()
      );
      
      if (selectedRoute) {
        const timeString =
          formData.overdue_booking_type === "รับเข้า"
            ? selectedRoute.round_in || ""
            : selectedRoute.round_out || "";
        
        if (timeString && timeString.trim().length > 0) {
          const times = timeString
            .split(",")
            .map((t) => t.trim())
            .filter((t) => t.length > 0);
          
          setAvailableTimes(times);
        } else {
          setAvailableTimes([]);
        }
      } else {
        setAvailableTimes([]);
      }
    } else {
      setAvailableTimes([]);
    }
  }, [
    formData.overdue_route_id,
    formData.overdue_booking_type,
    formData.issue,
    routes,
  ]);

  const handleChange = (e) => {
    const { name, value } = e.target;
    setFormData((prev) => {
      const newData = {
        ...prev,
        [name]: value,
      };
      // ถ้าเปลี่ยน issue ให้ reset ข้อมูล overdue
      if (name === "issue" && value !== "overdue") {
        newData.overdue_route_id = "";
        newData.overdue_booking_type = "";
        newData.overdue_booking_time = "";
        newData.overdue_start_date = "";
      }
      // ถ้าเปลี่ยน route หรือ booking_type ให้ reset booking_time
      if (
        name === "overdue_route_id" ||
        name === "overdue_booking_type"
      ) {
        newData.overdue_booking_time = "";
      }
      return newData;
    });
  };

  // ฟังก์ชันจัดการการส่งฟอร์ม
  const handleSubmit = () => {
    if (!formData.issue) {
      AddAlert("กรุณาเลือกเรื่อง", "error");
      return;
    }

    if (formData.issue === "overdue") {
      if (!formData.overdue_route_id) {
        AddAlert("กรุณาเลือกสายรถ", "error");
        return;
      }
      if (!formData.overdue_booking_type) {
        AddAlert("กรุณาเลือกประเภทการจอง", "error");
        return;
      }
      if (!formData.overdue_booking_time) {
        AddAlert("กรุณาเลือกเวลา", "error");
        return;
      }
      if (!formData.overdue_start_date) {
        AddAlert("กรุณาเลือกวันที่", "error");
        return;
      }
    }

    setSubmitting(true);

    const payload: {
      issue: string;
      details: string;
      booking_id?: string | null;
      detail_id?: string | null;
      overdue_route_id?: number;
      overdue_booking_type?: string;
      overdue_booking_time?: string;
      overdue_start_date?: string;
    } = {
      issue: formData.issue,
      details: formData.details || "",
    };

    // สำหรับกรณี change หรือ cancelled
    if (formData.issue === "change" || formData.issue === "cancelled") {
      payload.booking_id = bookingId || null;
      payload.detail_id = detailId || null;
    }

    // สำหรับกรณี overdue
    if (formData.issue === "overdue") {
      payload.overdue_route_id = parseInt(formData.overdue_route_id);
      payload.overdue_booking_type = formData.overdue_booking_type;
      payload.overdue_booking_time = formData.overdue_booking_time;
      payload.overdue_start_date = formData.overdue_start_date;
    }

    Post("change-requests", payload)
      .then((response) => {
        if (response?.data?.success) {
          AddAlert("ส่งข้อมูลเรียบร้อยแล้ว!", "success");
          navigate(-1);
        } else {
          AddAlert(response?.data?.message || "ส่งข้อมูลไม่สำเร็จ", "error");
        }
      })
      .catch((err) => {
        console.error("Create Change Request Error:", err);
        const msg = err?.response?.data?.message || "ส่งข้อมูลไม่สำเร็จ";
        AddAlert(msg, "error");
      })
      .finally(() => setSubmitting(false));
  };

  // ฟังก์ชันล้างข้อมูลในฟอร์ม
  const handleClear = () => {
    setFormData({
      issue: "",
      details: "",
      overdue_route_id: "",
      overdue_booking_type: "",
      overdue_booking_time: "",
      overdue_start_date: "",
    });
    setAvailableTimes([]);
  };

  return (
    <Box sx={{ bgcolor: "#fff", height: "100vh", overflow: "auto" }}>
      {/* Layout Header */}
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          overflowX: "hidden",
          position: "relative",
          minHeight: "100%",
        }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          greeting="สวัสดี"
          containerSx={{ mt: 2 }}
        />

        {/* Form Content */}
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 3,
            mb: 10,
            zIndex: 5,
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
              zIndex: 2,
              position: "relative",
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{ fontWeight: "bold", color: "#000066", mb: 3 }}
            >
              ติดต่อผู้ประสานงาน
            </Typography>

            <Typography align="left" sx={{ color: "#000", mb: 1 }}>
              เรื่อง
            </Typography>
            <Select
              fullWidth
              name="issue"
              value={formData.issue}
              onChange={handleChange}
              variant="outlined"
              displayEmpty
              sx={{ mb: 3, borderRadius: 7, textAlign: "center" }}
              inputProps={{ sx: { borderRadius: 7 } }}
            >
              <MenuItem value="">-- กรุณาเลือกเรื่อง --</MenuItem>
              <MenuItem value="cancelled">ยกเลิกการจอง</MenuItem>
              <MenuItem value="change">เปลี่ยนรอบการจอง</MenuItem>
              <MenuItem value="overdue">การจองเกินกำหนด</MenuItem>
            </Select>

            {/* Form สำหรับกรณี overdue */}
            {formData.issue === "overdue" && (
              <>
                <Typography align="left" sx={{ color: "#000", mb: 1, mt: 2 }}>
                  วันที่ต้องการใช้บริการ
                </Typography>
                <Box sx={{ position: "relative", mb: 3 }}>
                  <Button
                    fullWidth
                    variant="outlined"
                    onClick={() => setOpenDatePicker(true)}
                    startIcon={<Icon.CalendarToday />}
                    sx={{
                      justifyContent: "flex-start",
                      textTransform: "none",
                      borderRadius: 3,
                      py: 1.5,
                      borderColor: "#ccc",
                      color: formData.overdue_start_date ? "#000" : "#999",
                      "&:hover": {
                        borderColor: "#1976d2",
                        backgroundColor: "#f5f5f5",
                      },
                    }}
                  >
                    {formData.overdue_start_date
                      ? `วันที่: ${toDate(dayjs(formData.overdue_start_date), 1, "th")}`
                      : "โปรดระบุวัน"}
                  </Button>
                  <DatePicker
                    open={openDatePicker}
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
                      if (tempDate) {
                        setFormData((prev) => ({
                          ...prev,
                          overdue_start_date: tempDate.format("YYYY-MM-DD"),
                        }));
                      }
                      setOpenDatePicker(false);
                    }}
                    onClose={() => {
                      setTempDate(formData.overdue_start_date ? dayjs(formData.overdue_start_date) : null);
                      setOpenDatePicker(false);
                    }}
                    slots={{
                      actionBar: (props) => (
                        <PickersActionBar
                          {...props}
                          onClear={() => {
                            setTempDate(null);
                            setFormData((prev) => ({
                              ...prev,
                              overdue_start_date: "",
                            }));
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
                    maxDate={dayjs().add(30, "day")}
                    minDate={dayjs()}
                  />
                </Box>

                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  สายรถ
                </Typography>
                {loadingRoutes ? (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <CircularProgress size={24} />
                  </Box>
                ) : (
                  <Select
                    fullWidth
                    name="overdue_route_id"
                    value={formData.overdue_route_id}
                    onChange={handleChange}
                    variant="outlined"
                    displayEmpty
                    sx={{ mb: 3, borderRadius: 7 }}
                  >
                    <MenuItem value="">-- กรุณาเลือกสายรถ --</MenuItem>
                    {routes.map((route) => (
                      <MenuItem key={route.route_id} value={route.route_id}>
                        {route.route_code} - {route.route_name}
                      </MenuItem>
                    ))}
                  </Select>
                )}

                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  ประเภทการจอง
                </Typography>
                <Select
                  fullWidth
                  name="overdue_booking_type"
                  value={formData.overdue_booking_type}
                  onChange={handleChange}
                  variant="outlined"
                  displayEmpty
                  disabled={!formData.overdue_route_id}
                  sx={{ mb: 3, borderRadius: 7 }}
                >
                  <MenuItem value="">-- กรุณาเลือกประเภท --</MenuItem>
                  <MenuItem value="รับเข้า">รับเข้า</MenuItem>
                  <MenuItem value="รับออก">รับออก</MenuItem>
                </Select>

                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  เวลา
                </Typography>
                <Select
                  fullWidth
                  name="overdue_booking_time"
                  value={formData.overdue_booking_time}
                  onChange={handleChange}
                  variant="outlined"
                  displayEmpty
                  disabled={!formData.overdue_booking_type || availableTimes.length === 0}
                  sx={{ mb: 3, borderRadius: 7 }}
                >
                  <MenuItem value="">
                    {availableTimes.length === 0 
                      ? "-- ไม่มีรอบเวลาสำหรับประเภทนี้ --" 
                      : "-- กรุณาเลือกเวลา --"}
                  </MenuItem>
                  {availableTimes.map((time) => {
                    const isDisabled = isTimePassed(time, formData.overdue_start_date);
                    return (
                      <MenuItem 
                        key={time} 
                        value={time}
                        disabled={isDisabled}
                        sx={isDisabled ? { 
                          color: "#999",
                          opacity: 0.5,
                          "&.Mui-disabled": {
                            opacity: 0.5
                          }
                        } : {}}
                      >
                        {time}
                      </MenuItem>
                    );
                  })}
                </Select>
                {availableTimes.length === 0 && formData.overdue_booking_type && (
                  <Typography 
                    variant="caption" 
                    sx={{ color: "error.main", fontSize: "0.75rem", mt: -2, mb: 2 }}
                  >
                    ไม่พบรอบเวลาสำหรับประเภท "{formData.overdue_booking_type}" ในสายนี้
                  </Typography>
                )}
              </>
            )}

            <Typography align="left" sx={{ color: "#000", mb: 1 }}>
              รายละเอียด
            </Typography>
            <TextField
              fullWidth
              multiline
              rows={4}
              variant="outlined"
              name="details"
              value={formData.details}
              onChange={handleChange}
              sx={{ mb: 3 }}
              InputProps={{ sx: { borderRadius: 3 } }}
              placeholder={
                formData.issue === "overdue"
                  ? "กรุณาระบุรายละเอียดเพิ่มเติม (ถ้ามี)..."
                  : ""
              }
            />

            <Box sx={{ display: "flex", gap: 2, mb: 2, mx: 10 }}>
              <Button
                fullWidth
                variant="contained"
                disableElevation
                onClick={handleSubmit}
                disabled={submitting}
                sx={{
                  bgcolor: "#0038FF",
                  color: "#fff",
                  fontWeight: "bold",
                  borderRadius: 2,
                  py: 1.5,
                  "&:hover": {
                    bgcolor: "#002CB1",
                  },
                  zIndex: 10,
                }}
              >
                ส่งข้อมูล
              </Button>
              <Button
                fullWidth
                variant="contained"
                disableElevation
                onClick={handleClear}
                sx={{
                  bgcolor: "#B0BEC5",
                  color: "#fff",
                  fontWeight: "bold",
                  borderRadius: 2,
                  py: 1.5,
                  "&:hover": {
                    bgcolor: "#90A4AE",
                  },
                  zIndex: 10,
                }}
              >
                เคลียร์
              </Button>
            </Box>
          </Box>
        </Box>
      </AppLayout>
    </Box>
  );
};

export default FormContract;
