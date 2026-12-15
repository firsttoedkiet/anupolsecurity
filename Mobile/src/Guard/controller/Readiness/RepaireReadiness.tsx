import React, { useState, useRef, ChangeEvent, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  Button,
  IconButton,
  Stack,
  Grid,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import CloseIcon from "@mui/icons-material/Close";
import { useNavigate, useLocation } from "react-router-dom";
import imgRepair from "@/assets/icon/repair.png";
import { HttpContext, MainContext } from "@/context/Context";
import { GUARD_HOME_PATH, GUARD_PROFILE_PATH } from "@/constants/guardPaths";

interface ImageFile {
  file: File;
  preview: string;
}

interface RepairFormData {
  title: string;
  description: string;
}

const RepairReadiness = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { PostForm, ErrorResponse } = useContext(HttpContext);
  const { auth } = useContext(MainContext);

  const [formData, setFormData] = useState<RepairFormData>({
    title: "",
    description: "",
  });
  const [images, setImages] = useState<ImageFile[]>([]);
  const [submitting, setSubmitting] = useState(false);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const failedItem = location.state?.failedItem;
  const checkStatus = location.state?.checkStatus || {};
  const step = location.state?.step || 2;
  const detailId = location.state?.detailId;
  const inspectionToken = location.state?.token;

  // Car info (รับมาจาก Readiness ผ่าน state)
  const carInfo = location.state?.carInfo || {
    vehicleId: null,
    licenseNo: "",
    department: "",
  };

  useEffect(() => {
    if (!detailId || !failedItem) {
      console.warn("Missing detailId or failedItem, redirecting back");
      if (detailId) {
        navigate(`/driver/readiness/${detailId}`, {
          state: {
            checkStatus: checkStatus,
            step: step,
            token: inspectionToken,
          },
          replace: true,
        });
      } else {
        navigate(GUARD_HOME_PATH, { replace: true });
      }
    }
  }, [detailId, failedItem]);

  useEffect(() => {
    if (failedItem) {
      setFormData({
        title: failedItem.name || "",
        description: failedItem.description || "",
      });
    }
  }, [failedItem]);

  const handleChange = (
    e: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
  };

  const handleAddImageClick = () => {
    fileInputRef.current?.click();
  };

  const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
    const files = Array.from(event.target.files || []);

    const imageFiles = files.filter(
      (file) => file.type === "image/jpeg" || file.type === "image/png"
    );

    if (imageFiles.length > 0) {
      const newImages = imageFiles.map((file) => ({
        file,
        preview: URL.createObjectURL(file),
      }));

      setImages((prevImages) => [...prevImages, ...newImages]);
    }

    event.target.value = "";
  };

  const handleDeleteImage = (index: number) => {
    setImages((prevImages) => {
      const newImages = [...prevImages];
      URL.revokeObjectURL(newImages[index].preview);
      newImages.splice(index, 1);
      return newImages;
    });
  };

  const handleSubmit = async () => {
    if (!formData.title.trim()) {
      alert("กรุณากรอกหัวข้อการแจ้งซ่อม");
      return;
    }

    // Validate required fields
    if (!carInfo.vehicleId) {
      alert("ไม่พบข้อมูลรถ กรุณาลองใหม่อีกครั้ง");
      return;
    }

    if (!detailId) {
      alert("ไม่พบข้อมูลงาน กรุณาลองใหม่อีกครั้ง");
      return;
    }

    const token = inspectionToken || location.state?.token;
    
    // ถ้าไม่มี token แต่มี user จาก auth ก็ให้ทำงานได้
    if (!token && !auth?.user) {
      alert("ไม่พบ token สำหรับการตรวจสภาพ โปรดเข้าผ่านลิงก์ที่ระบบส่งให้");
      return;
    }

    try {
      setSubmitting(true);

      const formDataToSend = new FormData();
      formDataToSend.append("vehicle_id", String(carInfo.vehicleId));
      formDataToSend.append("detail_id", String(detailId));
      
      // ส่ง token เฉพาะถ้ามี (ถ้ามี user จาก auth ไม่ต้องส่ง token)
      if (token) {
        formDataToSend.append("token", token);
      }
      formDataToSend.append("title", formData.title);
      formDataToSend.append("description", formData.description);

      if (failedItem) {
        if (failedItem.id) {
          formDataToSend.append("item_id", String(failedItem.id));
        }
        if (failedItem.code) {
          formDataToSend.append("item_code", failedItem.code);
        }
        formDataToSend.append("item_name", failedItem.name);
      }

      images.forEach((image) => {
        formDataToSend.append(`images[]`, image.file);
      });

      const response = await PostForm("driver/repair-request", formDataToSend);

      if (response.data.success) {
        alert("บันทึกการแจ้งซ่อมเรียบร้อย");

        if (detailId) {
          navigate(`/driver/readiness/${detailId}`, {
            state: {
              checkStatus: checkStatus,
              step: step,
              token: inspectionToken,
            },
            replace: true,
          });
        } else {
          navigate(GUARD_HOME_PATH, { replace: true });
        }
      }
    } catch (error) {
      console.error("Error submitting repair request:", error);
      alert("เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง");
    } finally {
      setSubmitting(false);
    }
  };

  const handleBackStep = () => {
    if (detailId) {
      navigate(`/driver/readiness/${detailId}`, {
        state: {
          checkStatus: checkStatus,
          step: step,
          token: inspectionToken,
        },
        replace: true,
      });
    } else {
      navigate(GUARD_HOME_PATH, { replace: true });
    }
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
      onBackClick={handleBackStep}
      showSubmitButton={false}
      showBackgroundCircles={true}
      showEndOfContentSpinner={false}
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
      {/* Profile */}
      <ProfileComponent
        profileImage={profileImage}
        userName="สมชาย ใจดี"
        showName={true}
        greeting="สวัสดี"
        containerSx={{ mt: 2, ml: 10, mb: 2 }}
      />

      {/* Main Content */}
      <Paper
        elevation={1}
        sx={{
          width: "100%",
          borderRadius: 3,
          p: 3,
          my: 3,
        }}
      >
        <Typography
          sx={{
            fontWeight: "bold",
            mb: 3,
            textAlign: "center",
            color: "#555",
            fontSize: "1.2rem",
          }}
        >
          แจ้งซ่อม
        </Typography>

        {/* Car Info */}
        <Box sx={{ mb: 3, bgcolor: "#f5f5f5", p: 2, borderRadius: 2 }}>
          <Typography variant="h6" sx={{ fontWeight: "bold" }}>
            {carInfo.licenseNo}
          </Typography>
          <Typography color="text.secondary">
            {carInfo.department}
          </Typography>
        </Box>

        {/* Failed Item Info */}
        {failedItem && (
          <Paper
            elevation={0}
            sx={{
              mb: 3,
              p: 2,
              bgcolor: "#fff3e0",
              border: "1px solid #ff9800",
            }}
          >
            <Typography variant="subtitle2" color="warning.main" fontWeight="bold">
              รายการที่ไม่ผ่านการตรวจสอบ:
            </Typography>
            <Typography variant="body1" fontWeight="bold" sx={{ mt: 1 }}>
              {failedItem.name}
            </Typography>
            {failedItem.description && (
              <Typography variant="body2" color="text.secondary">
                {failedItem.description}
              </Typography>
            )}
          </Paper>
        )}

        {/* Repair Form */}
        <Stack spacing={3}>
          <TextField
            fullWidth
            label="หัวข้อการแจ้งซ่อม"
            name="title"
            value={formData.title}
            onChange={handleChange}
            required
            variant="outlined"
          />

          <TextField
            fullWidth
            label="รายละเอียด"
            name="description"
            value={formData.description}
            onChange={handleChange}
            multiline
            rows={4}
            variant="outlined"
          />

          {/* Image Upload Section */}
          <Box>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 2 }}>
              แนบรูปภาพ (ถ้ามี)
            </Typography>

            <input
              ref={fileInputRef}
              type="file"
              accept="image/jpeg,image/png"
              multiple
              style={{ display: "none" }}
              onChange={handleFileChange}
            />

            <Button
              variant="outlined"
              onClick={handleAddImageClick}
              sx={{
                width: "100%",
                py: 2,
                borderStyle: "dashed",
                borderColor: "#ccc",
                color: "#666",
              }}
            >
              + เพิ่มรูปภาพ
            </Button>

            {/* Image Preview Grid */}
            {images.length > 0 && (
              <Grid container spacing={2} sx={{ mt: 2 }}>
                {images.map((image, index) => (
                  <Grid item xs={4} key={index}>
                    <Box
                      sx={{
                        position: "relative",
                        paddingTop: "100%",
                        borderRadius: 2,
                        overflow: "hidden",
                        border: "1px solid #e0e0e0",
                      }}
                    >
                      <Box
                        component="img"
                        src={image.preview}
                        alt={`Preview ${index + 1}`}
                        sx={{
                          position: "absolute",
                          top: 0,
                          left: 0,
                          width: "100%",
                          height: "100%",
                          objectFit: "cover",
                        }}
                      />
                      <IconButton
                        onClick={() => handleDeleteImage(index)}
                        sx={{
                          position: "absolute",
                          top: 4,
                          right: 4,
                          bgcolor: "rgba(0,0,0,0.5)",
                          color: "white",
                          "&:hover": {
                            bgcolor: "rgba(0,0,0,0.7)",
                          },
                          padding: "4px",
                        }}
                        size="small"
                      >
                        <CloseIcon fontSize="small" />
                      </IconButton>
                    </Box>
                  </Grid>
                ))}
              </Grid>
            )}
          </Box>

          {/* Submit Button */}
          <Button
            variant="contained"
            disabled={submitting}
            sx={{
              bgcolor: "#FF5252",
              color: "white",
              fontWeight: "bold",
              py: 1.5,
              borderRadius: 2,
              "&:hover": {
                bgcolor: "#E53935",
              },
              "&:disabled": {
                bgcolor: "#ccc",
              },
            }}
            onClick={handleSubmit}
          >
            {submitting ? "กำลังส่ง..." : "ส่งการแจ้งซ่อม"}
          </Button>
        </Stack>
      </Paper>
    </AppLayout>
  );
};

export default RepairReadiness;
