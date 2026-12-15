import React, { useState, useRef, ChangeEvent } from "react";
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
import * as Icons from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";

interface ImageFile {
  file: File;
  preview: string;
}

interface RepairFormData {
  title: string;
  location: string;
  description: string;
}

const RepaiePage = () => {
  const navigate = useNavigate();
  const [formData, setFormData] = useState<RepairFormData>({
    title: "",
    location: "",
    description: "",
  });
  const [image, setImage] = useState<ImageFile | null>(null);
  const fileInputRef = useRef<HTMLInputElement>(null);

  // ฟังก์ชันจัดการการเปลี่ยนแปลงข้อมูลในฟอร์ม
  const handleChange = (
    e: ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
  ) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
  };

  // ฟังก์ชันเปิดหน้าต่างเลือกไฟล์
  const handleAddImageClick = () => {
    if (fileInputRef.current) {
      fileInputRef.current.click();
    }
  };

  // ฟังก์ชันจัดการไฟล์ที่อัพโหลด
  const handleFileChange = (event: ChangeEvent<HTMLInputElement>) => {
    if (!event.target.files || event.target.files.length === 0) {
      return;
    }

    const file = event.target.files[0];

    // ตรวจสอบว่าเป็นไฟล์รูปภาพหรือไม่
    if (file.type.startsWith("image/")) {
      // ถ้ามีรูปเดิมอยู่แล้ว ให้ลบ URL ก่อน
      if (image && image.preview) {
        URL.revokeObjectURL(image.preview);
      }

      // สร้าง URL สำหรับแสดงตัวอย่างรูปภาพ
      const newImage = {
        file,
        preview: URL.createObjectURL(file),
      };

      setImage(newImage);
    }

    // รีเซ็ต input เพื่อให้สามารถเลือกไฟล์เดิมซ้ำได้
    event.target.value = "";
  };

  // ฟังก์ชันลบรูปภาพ
  const handleDeleteImage = () => {
    if (image && image.preview) {
      URL.revokeObjectURL(image.preview);
      setImage(null);
    }
  };

  const handleSubmit = () => {
    // สร้าง FormData สำหรับส่งข้อมูลและไฟล์
    const formDataToSend = new FormData();
    Object.entries(formData).forEach(([key, value]) => {
      formDataToSend.append(key, value);
    });

    // เพิ่มไฟล์รูปภาพ
    if (image) {
      formDataToSend.append("image", image.file);
    }

    // ส่งข้อมูลไปยัง API (ตัวอย่าง)
    // axios.post('/api/repair-requests', formDataToSend)
    //   .then(response => {
    //     alert("บันทึกการแจ้งซ่อมเรียบร้อย");
    //     setFormData({ title: "", location: "", description: "" });
    //     setImage(null);
    //   })
    //   .catch(error => {
    //     console.error("Error submitting repair request:", error);
    //     alert("เกิดข้อผิดพลาดในการบันทึกข้อมูล");
    //   });

    console.log("Form data:", formData);
    console.log("Image:", image ? image.file.name : "No image");

    alert("ส่งแจ้งซ่อมเรียบร้อยแล้ว");
    // รีเซ็ตฟอร์ม
    setFormData({ title: "", location: "", description: "" });
    setImage(null);
  };

  const handleBackStep = () => {
    navigate(-1);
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
        profileImage={profileImage}
        userName="สมชาย ใจดี"
        showName={true}
        greeting="สวัสดี"
        containerSx={{ mt: 2, ml: 10, mb: 2 }}
      />

      {/* เนื้อหาหลัก */}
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
          }}
        >
          แจ้งซ่อมในส่วนที่มีปัญหา
        </Typography>

        {/* ฟอร์มแจ้งซ่อม */}
        <Stack spacing={3} sx={{ mb: 4, px: 2 }}>
          <Box>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 0, ml: 2 }}>
              รายละเอียด
            </Typography>
            <TextField
              fullWidth
              name="title"
              placeholder="ระบุปัญหา"
              value={formData.title}
              onChange={handleChange}
              sx={{
                backgroundColor: "#fff",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#aaa",
                  },
                },
              }}
            />
          </Box>

          <Box>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 0, ml: 2 }}>
              สาเหตุ/อาการ
            </Typography>
            <TextField
              fullWidth
              name="location"
              placeholder="ระบุสาเหตุหรืออาการ"
              value={formData.location}
              onChange={handleChange}
              sx={{
                backgroundColor: "#fff",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#aaa",
                  },
                },
              }}
            />
          </Box>

          <Box>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 0, ml: 2 }}>
              รายละเอียดการแก้ไข
            </Typography>
            <TextField
              fullWidth
              name="description"
              multiline
              rows={3}
              placeholder="ต้องเปลี่ยนอะไร ต้องการการซ่อมแซมหรือเปลี่ยน"
              value={formData.description}
              onChange={handleChange}
              sx={{
                backgroundColor: "#fff",
                "& .MuiOutlinedInput-root": {
                  "& fieldset": {
                    borderColor: "#aaa",
                  },
                },
              }}
            />
          </Box>

          <Box>
            <Box sx={{ display: "flex", alignItems: "center", mb: 1 }}>
              <Icons.AttachFile sx={{ color: "#555" }} />
              <Typography variant="subtitle1" fontWeight="bold">
                แนบรูปและข้อมูลการแก้ไข
              </Typography>
            </Box>

            {/* Input file ซ่อนไว้ */}
            <input
              type="file"
              ref={fileInputRef}
              style={{ display: "none" }}
              onChange={handleFileChange}
              accept="image/*"
            />

            {/* แสดงรูปที่อัพโหลดแล้ว หรือกล่องให้เลือกรูป */}
            {image ? (
              <Box sx={{ position: "relative" }}>
                <Box
                  component="img"
                  src={image.preview}
                  alt="รูปซ่อม"
                  sx={{
                    width: "100%",
                    height: 200,
                    objectFit: "cover",
                    borderRadius: 1,
                    border: "1px solid #aaa",
                  }}
                />
                <IconButton
                  size="small"
                  sx={{
                    position: "absolute",
                    top: 8,
                    right: 8,
                    backgroundColor: "rgba(255,255,255,0.8)",
                    "&:hover": {
                      backgroundColor: "rgba(255,255,255,0.9)",
                    },
                  }}
                  onClick={handleDeleteImage}
                >
                  <Icons.Cancel fontSize="small" sx={{ color: "red" }} />
                </IconButton>
              </Box>
            ) : (
              <Box
                sx={{
                  width: "100%",
                  height: 200,
                  display: "flex",
                  flexDirection: "column",
                  justifyContent: "center",
                  alignItems: "center",
                  cursor: "pointer",
                  borderRadius: 1,
                  border: "1px solid #aaa",
                  backgroundColor: "#fff",
                }}
                onClick={handleAddImageClick}
              >
                <Icons.Image sx={{ fontSize: 48, color: "#bdbdbd" }} />
                <Typography
                  variant="body2"
                  color="textSecondary"
                  sx={{ mt: 1 }}
                >
                  คลิกเพื่อเลือกรูปภาพ
                </Typography>
              </Box>
            )}
          </Box>
        </Stack>

        {/* ปุ่มส่งแจ้งซ่อม */}
        <Box sx={{ display: "flex", justifyContent: "center", mt: 4 }}>
          <Button
            variant="contained"
            sx={{
              bgcolor: "#2196F3",
              color: "white",
              py: 1.5,
              px: 10,
              borderRadius: 2,
              display: "flex",
              alignItems: "center",
              gap: 3,
              "&:hover": {
                bgcolor: "#1976D2",
              },
            }}
            onClick={handleSubmit}
          >
            ส่งแจ้งซ่อม
          </Button>
        </Box>
      </Paper>
    </AppLayout>
  );
};

export default RepaiePage;
