import {
  Box,
  Typography,
  TextField,
  Button,
  Divider,
  IconButton,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  CircularProgress,
} from "@mui/material";
import { useState, useEffect, useRef, useContext } from "react";
import { useSearchParams, useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../../assets/icon/profile.png";
import * as Icon from "@mui/icons-material";
import { HttpContext, MainContext } from "@/context/Context";

interface ImageFile extends File {
  preview?: string;
}

const CATEGORY_OPTIONS = [
  { value: "มารยาท/พฤติกรรม", label: "มารยาท/พฤติกรรม" },
  { value: "ความปลอดภัย", label: "ความปลอดภัย" },
  { value: "ความสะอาด", label: "ความสะอาด" },
  { value: "การให้บริการ", label: "การให้บริการ" },
  { value: "อื่น ๆ", label: "อื่น ๆ" },
];

interface Route {
  id: number;
  name: string;
}

interface BookingTime {
  time: string;
  display: string;
}

interface DriverInfo {
  driver: {
    id: number;
    name: string;
    profile_image: string | null;
    phone: string | null;
  } | null;
  vehicle: {
    id: number;
    plate: string;
    type_name: string | null;
  } | null;
  booking_detail_id: number;
}

const AppealForm = () => {
  const [searchParams] = useSearchParams();
  const defaultTitle = searchParams.get("title") || "";
  const bookingDetailId = searchParams.get("booking_detail_id") || "";
  const fromRichMenu = searchParams.get("from_richmenu") === "1";
  const navigate = useNavigate();
  const fileInputRef = useRef<HTMLInputElement | null>(null);

  const { PostForm, Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [formData, setFormData] = useState({
    title: defaultTitle,
    category: "",
    description: "",
    // สำหรับ Rich Menu
    start_date: "",
    route_id: "",
    booking_time: "",
  });

  const [selectedFiles, setSelectedFiles] = useState<ImageFile[]>([]);
  const [isDragging, setIsDragging] = useState(false);
  const [submitting, setSubmitting] = useState(false);
  
  // สำหรับ Rich Menu
  const [routes, setRoutes] = useState<Route[]>([]);
  const [bookingTimes, setBookingTimes] = useState<BookingTime[]>([]);
  const [driverInfo, setDriverInfo] = useState<DriverInfo | null>(null);
  const [loadingRoutes, setLoadingRoutes] = useState(false);
  const [loadingTimes, setLoadingTimes] = useState(false);
  const [loadingDriver, setLoadingDriver] = useState(false);

  useEffect(() => {
    setFormData((prev) => ({ ...prev, title: defaultTitle }));
  }, [defaultTitle]);

  // โหลด routes เมื่อเปิดหน้า Rich Menu
  useEffect(() => {
    if (fromRichMenu && !bookingDetailId) {
      loadRoutes();
    }
  }, [fromRichMenu, bookingDetailId]);

  // โหลด booking times เมื่อเลือก route และ date
  useEffect(() => {
    if (fromRichMenu && !bookingDetailId && formData.route_id && formData.start_date) {
      loadBookingTimes();
    } else {
      setBookingTimes([]);
      setFormData((prev) => ({ ...prev, booking_time: "" }));
      setDriverInfo(null);
    }
  }, [formData.route_id, formData.start_date, fromRichMenu, bookingDetailId]);

  // โหลด driver info เมื่อเลือก booking_time
  useEffect(() => {
    if (fromRichMenu && !bookingDetailId && formData.route_id && formData.start_date && formData.booking_time) {
      loadDriverInfo();
    } else if (!formData.booking_time) {
      setDriverInfo(null);
    }
  }, [formData.booking_time, formData.route_id, formData.start_date, fromRichMenu, bookingDetailId]);

  const loadRoutes = async () => {
    setLoadingRoutes(true);
    try {
      const res = await Get("appeals/routes");
      if (res?.data?.success) {
        setRoutes(res.data.data || []);
      } else {
        AddAlert("ไม่สามารถโหลดข้อมูลสายได้", "error");
      }
    } catch (err) {
      console.error("Load routes error:", err);
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูลสาย", "error");
    } finally {
      setLoadingRoutes(false);
    }
  };

  const loadBookingTimes = async () => {
    setLoadingTimes(true);
    try {
      const res = await Get(`appeals/booking-times?route_id=${formData.route_id}&start_date=${formData.start_date}`);
      if (res?.data?.success) {
        setBookingTimes(res.data.data || []);
      } else {
        AddAlert("ไม่สามารถโหลดข้อมูลรอบเวลาได้", "error");
      }
    } catch (err) {
      console.error("Load booking times error:", err);
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูลรอบเวลา", "error");
    } finally {
      setLoadingTimes(false);
    }
  };

  const loadDriverInfo = async () => {
    setLoadingDriver(true);
    try {
      const res = await Get(
        `appeals/driver-info?route_id=${formData.route_id}&start_date=${formData.start_date}&booking_time=${encodeURIComponent(formData.booking_time)}`
      );
      if (res?.data?.success) {
        setDriverInfo(res.data.data);
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถโหลดข้อมูลคนขับได้", "error");
      }
    } catch (err: any) {
      console.error("Load driver info error:", err);
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการโหลดข้อมูลคนขับ", "error");
    } finally {
      setLoadingDriver(false);
    }
  };

  const handleChange = (e: any) => {
    const { name, value } = e.target;
    setFormData((prev) => ({ ...prev, [name]: value }));
  };

  const handleSubmit = async () => {
    if (!formData.title.trim()) {
      AddAlert("กรุณากรอกเรื่องร้องเรียน", "error");
      return;
    }

    // สำหรับ Rich Menu - ต้องกรอกข้อมูลครบ
    if (fromRichMenu && !bookingDetailId) {
      if (!formData.start_date) {
        AddAlert("กรุณาเลือกวันที่", "error");
        return;
      }
      if (!formData.route_id) {
        AddAlert("กรุณาเลือกสาย", "error");
        return;
      }
      if (!formData.booking_time) {
        AddAlert("กรุณาเลือกรอบเวลา", "error");
        return;
      }
      if (!driverInfo?.booking_detail_id) {
        AddAlert("ไม่พบข้อมูลการจอง กรุณาเลือกรอบเวลาอีกครั้ง", "error");
        return;
      }
    }

    setSubmitting(true);
    try {
      const fd = new FormData();
      fd.append("title", formData.title);
      if (formData.category) fd.append("category", formData.category);
      if (formData.description) fd.append("description", formData.description);
      
      // ใช้ booking_detail_id จาก Rich Menu หรือจาก URL
      const finalBookingDetailId = fromRichMenu && !bookingDetailId 
        ? driverInfo?.booking_detail_id?.toString() 
        : bookingDetailId;
      
      if (finalBookingDetailId) {
        fd.append("booking_detail_id", finalBookingDetailId);
      }
      
      // เพิ่ม driver_id และ vehicle_id สำหรับ Rich Menu
      if (fromRichMenu && driverInfo) {
        if (driverInfo.driver?.id) {
          fd.append("driver_id", driverInfo.driver.id.toString());
        }
        if (driverInfo.vehicle?.id) {
          fd.append("vehicle_id", driverInfo.vehicle.id.toString());
        }
      }
      
      selectedFiles.forEach((f) => fd.append("images[]", f, f.name));

      const res = await PostForm("appeals", fd);
      if (res?.data?.success) {
        const id = res?.data?.complaint_id ?? res?.data?.data?.id;
        AddAlert("ส่งข้อร้องเรียนเรียบร้อย", "success");
        navigate(`/appeal/review/show/${id}`);
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถส่งข้อร้องเรียนได้", "error");
      }
    } catch (err: any) {
      const msg =
        err?.response?.data?.message ||
        err?.response?.data?.errors?.title?.[0] ||
        "เกิดข้อผิดพลาดในการส่งข้อมูล";
      AddAlert(msg, "error");
    } finally {
      setSubmitting(false);
    }
  };

  const handleClear = () => {
    setFormData({
      title: "",
      category: "",
      description: "",
      start_date: "",
      route_id: "",
      booking_time: "",
    });
    setSelectedFiles([]);
    setBookingTimes([]);
    setDriverInfo(null);
  };

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    if (!e.target.files) return;
    const files = Array.from(e.target.files);
    const imageFiles = files.filter((f) =>
      f.type.startsWith("image/")
    ) as ImageFile[];
    if (imageFiles.length > 0)
      setSelectedFiles((prev) => [...prev, ...imageFiles]);
    else AddAlert("กรุณาเลือกไฟล์รูปภาพเท่านั้น", "error");
  };

  const handleRemoveFile = (index: number) =>
    setSelectedFiles((prev) => prev.filter((_, i) => i !== index));

  const handleDragEnter = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragging(true);
  };
  const handleDragLeave = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragging(false);
  };
  const handleDragOver = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
  };
  const handleDrop = (e: React.DragEvent<HTMLDivElement>) => {
    e.preventDefault();
    e.stopPropagation();
    setIsDragging(false);
    const files = Array.from(e.dataTransfer.files || []);
    const imageFiles = files.filter((f) =>
      f.type.startsWith("image/")
    ) as ImageFile[];
    if (imageFiles.length > 0)
      setSelectedFiles((prev) => [...prev, ...imageFiles]);
    else AddAlert("กรุณาลากไฟล์รูปภาพเท่านั้น", "error");
  };

  const openFileDialog = () => fileInputRef.current?.click();

  return (
    <Box sx={{ bgcolor: "#fff", height: "100vh", overflow: "auto" }}>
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
          userName={auth?.user?.name || "ผู้ใช้"}
          greeting="สวัสดี"
          containerSx={{ mt: 2 }}
        />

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
              แบบฟอร์มร้องเรียน
            </Typography>

            {/* สำหรับ Rich Menu - วันที่ */}
            {fromRichMenu && !bookingDetailId && (
              <>
                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  วันที่
                </Typography>
                <TextField
                  fullWidth
                  type="date"
                  variant="outlined"
                  name="start_date"
                  value={formData.start_date}
                  onChange={handleChange}
                  sx={{ mb: 2 }}
                  InputProps={{ sx: { borderRadius: 7 } }}
                  InputLabelProps={{ shrink: true }}
                />
              </>
            )}

            {/* สำหรับ Rich Menu - สาย */}
            {fromRichMenu && !bookingDetailId && (
              <>
                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  สาย
                </Typography>
                {loadingRoutes ? (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <CircularProgress size={24} />
                  </Box>
                ) : (
                  <Select
                    fullWidth
                    name="route_id"
                    value={formData.route_id}
                    onChange={handleChange}
                    displayEmpty
                    sx={{ mb: 2, borderRadius: 7 }}
                  >
                    <MenuItem value="">
                      <em style={{ color: "#888" }}>กรุณาเลือกสาย</em>
                    </MenuItem>
                    {routes.map((route) => (
                      <MenuItem key={route.id} value={route.id.toString()}>
                        {route.name}
                      </MenuItem>
                    ))}
                  </Select>
                )}
              </>
            )}

            {/* สำหรับ Rich Menu - รอบเวลา */}
            {fromRichMenu && !bookingDetailId && formData.route_id && formData.start_date && (
              <>
                <Typography align="left" sx={{ color: "#000", mb: 1 }}>
                  รอบเวลา
                </Typography>
                {loadingTimes ? (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <CircularProgress size={24} />
                  </Box>
                ) : (
                  <Select
                    fullWidth
                    name="booking_time"
                    value={formData.booking_time}
                    onChange={handleChange}
                    displayEmpty
                    sx={{ mb: 2, borderRadius: 7 }}
                  >
                    <MenuItem value="">
                      <em style={{ color: "#888" }}>กรุณาเลือกรอบเวลา</em>
                    </MenuItem>
                    {bookingTimes.map((bt, idx) => (
                      <MenuItem key={idx} value={bt.time}>
                        {bt.display}
                      </MenuItem>
                    ))}
                  </Select>
                )}
              </>
            )}

            {/* สำหรับ Rich Menu - ข้อมูลคนขับ */}
            {fromRichMenu && !bookingDetailId && driverInfo && (
              <>
                <Divider sx={{ my: 2 }} />
                <Typography align="left" sx={{ color: "#000", mb: 1, fontWeight: "bold" }}>
                  ข้อมูลคนขับ
                </Typography>
                {loadingDriver ? (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <CircularProgress size={24} />
                  </Box>
                ) : (
                  <>
                    {driverInfo.driver && (
                      <Typography align="left" sx={{ color: "#4CAF50", mb: 1 }}>
                        ชื่อ: {driverInfo.driver.name}
                      </Typography>
                    )}
                    {driverInfo.vehicle && (
                      <Typography align="left" sx={{ color: "#4CAF50", mb: 2 }}>
                        ทะเบียน: {driverInfo.vehicle.plate}
                      </Typography>
                    )}
                  </>
                )}
                <Divider sx={{ my: 2 }} />
              </>
            )}

            {/* เรื่อง */}
            <Typography align="left" sx={{ color: "#000", mb: 1 }}>
              เรื่อง
            </Typography>
            <TextField
              fullWidth
              variant="outlined"
              name="title"
              value={formData.title}
              onChange={handleChange}
              sx={{ mb: 2 }}
              InputProps={{ sx: { borderRadius: 7 } }}
              placeholder="หัวข้อร้องเรียน"
            />

            {/* ประเภทเรื่องร้องเรียน */}
            <Typography align="left" sx={{ color: "#000", mb: 1 }}>
              ประเภทเรื่องร้องเรียน
            </Typography>
            <Select
              fullWidth
              name="category"
              value={formData.category}
              onChange={handleChange}
              displayEmpty
              sx={{ mb: 3, borderRadius: 7 }}
            >
              <MenuItem value="">
                <em style={{ color: "#888" }}>กรุณาเลือกประเภท</em>
              </MenuItem>
              {CATEGORY_OPTIONS.map((opt) => (
                <MenuItem key={opt.value} value={opt.value}>
                  {opt.label}
                </MenuItem>
              ))}
            </Select>

            {/* รายละเอียด */}
            <Typography align="left" sx={{ color: "#000", mb: 1 }}>
              รายละเอียด
            </Typography>
            <TextField
              fullWidth
              multiline
              rows={4}
              variant="outlined"
              name="description"
              value={formData.description}
              onChange={handleChange}
              sx={{ mb: 3 }}
              InputProps={{ sx: { borderRadius: 3 } }}
              placeholder="อธิบายเหตุการณ์เพิ่มเติม (ถ้ามี)"
            />

            {/* แนบรูป */}
            <Typography sx={{ mb: 1, color: "#000" }}>แนบรูป</Typography>
            <Box
              sx={{
                border: `1px solid ${isDragging ? "#0038FF" : "#ccc"}`,
                height: 80,
                mb: 5,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                color: isDragging ? "#0038FF" : "#888",
                fontSize: 14,
                cursor: "pointer",
                textAlign: "center",
                transition: "all 0.2s ease",
                bgcolor: isDragging ? "rgba(0, 56, 255, 0.05)" : "#F0F8FF",
              }}
              onClick={openFileDialog}
              onDragEnter={handleDragEnter}
              onDragLeave={handleDragLeave}
              onDragOver={handleDragOver}
              onDrop={handleDrop}
            >
              <input
                type="file"
                ref={fileInputRef}
                style={{ display: "none" }}
                accept="image/*"
                multiple
                onChange={handleFileSelect}
              />
              <Box>
                <Icon.CloudUpload sx={{ fontSize: 20 }} />
                <Typography sx={{ fontSize: 12, fontWeight: "bold" }}>
                  Browse Files
                </Typography>
                <Typography sx={{ fontSize: 12 }}>
                  Drag and drop files here
                </Typography>
              </Box>
            </Box>

            {selectedFiles.length > 0 && (
              <Box
                sx={{
                  mb: 4,
                  p: 2,
                  border: "1px solid #eee",
                  borderRadius: 2,
                  bgcolor: "#f9f9f9",
                  color: "#000",
                  maxHeight: selectedFiles.length > 3 ? "150px" : "auto",
                  overflowY: selectedFiles.length > 3 ? "auto" : "visible",
                }}
              >
                <Typography variant="subtitle2" sx={{ mb: 1 }}>
                  ไฟล์ที่เลือก ({selectedFiles.length})
                </Typography>
                {selectedFiles.map((file, index) => (
                  <Box
                    key={`${file.name}-${index}`}
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "space-between",
                      mb: 1,
                      p: 1,
                      borderRadius: 1,
                      bgcolor: "#fff",
                      border: "1px solid #eee",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center" }}>
                      <Icon.Image
                        sx={{ mr: 1, color: "#607D8B", fontSize: 20 }}
                      />
                      <Typography variant="body2" noWrap sx={{ maxWidth: 200 }}>
                        {file.name}
                      </Typography>
                    </Box>
                    <IconButton
                      size="small"
                      onClick={() => handleRemoveFile(index)}
                      sx={{ color: "#F44336" }}
                    >
                      <Icon.Close fontSize="small" />
                    </IconButton>
                  </Box>
                ))}
              </Box>
            )}

            {/* ปุ่ม */}
            <Box sx={{ display: "flex", gap: 2, mb: 2, mx: 10 }}>
              <Button
                fullWidth
                variant="contained"
                disableElevation
                onClick={handleSubmit}
                disabled={submitting || (fromRichMenu && !bookingDetailId && (!formData.start_date || !formData.route_id || !formData.booking_time || !driverInfo))}
                sx={{
                  bgcolor: "#0038FF",
                  color: "#fff",
                  fontWeight: "bold",
                  borderRadius: 2,
                  py: 1.5,
                  "&:hover": { bgcolor: "#002CB1" },
                  "&:disabled": { bgcolor: "#ccc" },
                  zIndex: 10,
                }}
              >
                {submitting ? "กำลังส่ง..." : "ส่งข้อมูล"}
              </Button>
              <Button
                fullWidth
                variant="contained"
                disableElevation
                onClick={handleClear}
                disabled={submitting}
                sx={{
                  bgcolor: "#B0BEC5",
                  color: "#fff",
                  fontWeight: "bold",
                  borderRadius: 2,
                  py: 1.5,
                  "&:hover": { bgcolor: "#90A4AE" },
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

export default AppealForm;
