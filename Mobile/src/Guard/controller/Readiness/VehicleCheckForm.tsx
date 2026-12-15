import React, { useState, useRef, ChangeEvent, useEffect } from "react";
import {
  Box,
  Typography,
  Paper,
  TextField,
  Button,
  Select,
  MenuItem,
  FormControl,
  FormControlLabel,
  Radio,
  RadioGroup,
  IconButton,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import { useNavigate } from "react-router-dom";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import * as Icons from "@mui/icons-material";

// กำหนด interface สำหรับ form data
interface VehicleCheckFormData {
  licenseNo: string;
  checkType: string;
  jobType: string;
}

// กำหนด interface สำหรับข้อมูลรูปภาพ
interface ImageFile {
  file: File;
  preview: string;
}

const VehicleCheckForm = () => {
  const navigate = useNavigate();
  const fileInputRef = useRef<HTMLInputElement>(null);

  // ข้อมูลฟอร์มแบบรวม
  const [formData, setFormData] = useState<VehicleCheckFormData>({
    licenseNo: "1EM 70-6658", // ค่าเริ่มต้นจากในภาพ
    checkType: "before", // before = ก่อนใช้รถ, after = หลังใช้รถ
    jobType: "งานรถเข้า", // ประเภทงาน
  });

  // รูปภาพเลขไมล์
  const [mileageImage, setMileageImage] = useState<ImageFile | null>(null);

  // จัดการการเปลี่ยนแปลงข้อมูลในฟอร์ม
  const handleChange = (
    e:
      | ChangeEvent<HTMLInputElement | HTMLTextAreaElement>
      | { target: { name: string; value: string } }
  ) => {
    const { name, value } = e.target;
    setFormData((prev) => ({
      ...prev,
      [name]: value,
    }));
  };

  // จัดการการเลือกรูปภาพเลขไมล์
  const handleImageSelect = (e: ChangeEvent<HTMLInputElement>) => {
    if (!e.target.files || e.target.files.length === 0) {
      return;
    }

    const file = e.target.files[0];
    if (file.type.startsWith("image/")) {
      const imageUrl = URL.createObjectURL(file);
      setMileageImage({
        file,
        preview: imageUrl,
      });
    }

    // รีเซ็ต input เพื่อให้สามารถเลือกไฟล์เดิมซ้ำได้
    e.target.value = "";
  };

  // เปิดกล้องหรือเลือกรูปภาพ
  const handleOpenCamera = () => {
    if (fileInputRef.current) {
      fileInputRef.current.click();
    }
  };

  // ลบรูปภาพ
  const handleDeleteImage = () => {
    if (mileageImage) {
      URL.revokeObjectURL(mileageImage.preview);
      setMileageImage(null);
    }
  };

  // ป้องกัน memory leak เมื่อ component unmount
  useEffect(() => {
    return () => {
      if (mileageImage) {
        URL.revokeObjectURL(mileageImage.preview);
      }
    };
  }, [mileageImage]);

  // ส่งฟอร์ม
  const handleSubmit = () => {
    // สร้าง FormData สำหรับส่งข้อมูลและไฟล์
    const formDataToSend = new FormData();

    // เพิ่มข้อมูลจาก state รวม
    Object.entries(formData).forEach(([key, value]) => {
      formDataToSend.append(key, value);
    });

    // เพิ่มรูปภาพเลขไมล์
    if (mileageImage) {
      formDataToSend.append("mileageImage", mileageImage.file);
    }

    console.log("Form Data:", formData);
    console.log("Mileage Image:", mileageImage?.file.name);

    alert("บันทึกแบบฟอร์มตรวจสอบเรียบร้อยแล้ว");

    // รีเซ็ตฟอร์ม
    setFormData({
      licenseNo: "1EM 70-6658",
      checkType: "before",
      jobType: "งานรถเบิกส่ง",
    });
    if (mileageImage) {
      URL.revokeObjectURL(mileageImage.preview);
    }
    setMileageImage(null);
  };

  // กลับไปหน้าก่อนหน้า
  const handleBackStep = () => {
    navigate(-1);
  };

  // ไปที่หน้าโปรไฟล์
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
          ความพร้อมก่อนเริ่มงาน
        </Typography>

        {/* ส่วนหัวข้อและข้อมูลรถ */}
        <Box
          sx={{
            p: 4,
          }}
        >
          <Typography fontWeight="bold">
            สร้างแบบฟอร์มการตรวจสอบยานพาหนะ
          </Typography>
        </Box>

        {/* ฟอร์มตรวจสอบยานพาหนะ */}
        <Box sx={{ px: 4 }}>
          {/* ประเภทการตรวจสอบ (ก่อนใช้รถ/หลังใช้รถ) */}
          <Box sx={{ mb: 3 }}>
            <FormControl fullWidth>
              <Select
                value={formData.licenseNo}
                name="licenseNo"
                onChange={(e) => handleChange(e)}
                displayEmpty
                sx={{
                  borderRadius: 1,
                  ".MuiOutlinedInput-notchedOutline": {
                    borderColor: "#e0e0e0",
                  },
                  backgroundColor: "#fff",
                }}
                IconComponent={Icons.KeyboardArrowDown}
              >
                <MenuItem value={formData.licenseNo}>
                  {formData.licenseNo}
                </MenuItem>
              </Select>
            </FormControl>
            <FormControl component="fieldset" fullWidth>
              <RadioGroup
                name="checkType"
                value={formData.checkType}
                onChange={handleChange}
                sx={{ mt: 1 }}
              >
                <FormControlLabel
                  value="before"
                  control={
                    <Radio
                      sx={{
                        color: "#00c853",
                        "&.Mui-checked": {
                          color: "#00c853",
                        },
                      }}
                    />
                  }
                  label={
                    <Typography sx={{ fontSize: "0.9rem" }}>
                      ก่อนใช้รถ
                    </Typography>
                  }
                />
                <FormControlLabel
                  value="after"
                  control={
                    <Radio
                      sx={{
                        color: "#00c853",
                        "&.Mui-checked": {
                          color: "#00c853",
                        },
                      }}
                    />
                  }
                  label={
                    <Typography sx={{ fontSize: "0.9rem" }}>
                      หลังใช้รถ
                    </Typography>
                  }
                />
              </RadioGroup>
            </FormControl>
          </Box>

          {/* ประเภทงาน */}
          <Box sx={{ mb: 3 }}>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 1 }}>
              ประเภทงาน
            </Typography>
            <FormControl fullWidth>
              <Select
                value={formData.jobType}
                name="jobType"
                onChange={(e) => handleChange(e)}
                displayEmpty
                sx={{
                  borderRadius: 3,
                  ".MuiOutlinedInput-notchedOutline": {
                    borderColor: "#e0e0e0",
                  },
                  backgroundColor: "#fff",
                }}
                IconComponent={Icons.KeyboardArrowDown}
              >
                <MenuItem value="งานรถเข้า">งานรถเข้า</MenuItem>
                <MenuItem value="งานรถเบิกส่ง">งานรถเบิกส่ง</MenuItem>
                <MenuItem value="งานขนส่ง">งานขนส่ง</MenuItem>
                <MenuItem value="งานส่งเอกสาร">งานส่งเอกสาร</MenuItem>
              </Select>
            </FormControl>
          </Box>

          {/* ถ่ายรูปแลนไมล์ */}
          <Box sx={{ mb: 3 }}>
            <Typography variant="subtitle1" fontWeight="bold" sx={{ mb: 1 }}>
              ถ่ายรูปแลนไมล์
            </Typography>

            {/* Input file ซ่อนไว้ */}
            <input
              type="file"
              ref={fileInputRef}
              style={{ display: "none" }}
              onChange={handleImageSelect}
              accept="image/*"
            />

            {/* UI สำหรับแสดงรูปภาพ */}
            {mileageImage ? (
              <Box sx={{ position: "relative", display: "inline-block" }}>
                <Box
                  component="img"
                  src={mileageImage.preview}
                  alt="แลนไมล์"
                  sx={{
                    width: 150,
                    height: 120,
                    objectFit: "cover",
                    borderRadius: 1,
                    border: "1px solid #e0e0e0",
                  }}
                />
                <IconButton
                  size="small"
                  sx={{
                    position: "absolute",
                    top: 0,
                    right: 0,
                    color: "red",
                    bgcolor: "rgba(255,255,255,0.7)",
                    p: 0.5,
                  }}
                  onClick={handleDeleteImage}
                >
                  <Icons.Cancel fontSize="small" />
                </IconButton>
              </Box>
            ) : (
              <Box
                sx={{
                  width: 150,
                  height: 120,
                  border: "1px solid #bdbdbd",
                  borderRadius: 1,
                  display: "flex",
                  justifyContent: "center",
                  alignItems: "center",
                  backgroundColor: "#fff",
                  cursor: "pointer",
                }}
                onClick={handleOpenCamera}
              >
                <Box sx={{ textAlign: "center" }}>
                  <Icons.PhotoCamera sx={{ fontSize: 36, color: "#bdbdbd" }} />
                  <Typography
                    variant="caption"
                    display="block"
                    sx={{ color: "#757575" }}
                  >
                    แตะเพื่อถ่ายรูป
                  </Typography>
                </Box>
              </Box>
            )}
          </Box>
        </Box>

        {/* ปุ่มส่งฟอร์ม */}
        <Box sx={{ display: "flex", justifyContent: "center", my: 4, px: 4 }}>
          <Button
            variant="contained"
            fullWidth
            sx={{
              bgcolor: "#00c853",
              color: "white",
              py: 1.5,
              px: 10,
              borderRadius: 1,
              display: "flex",
              alignItems: "center",
              gap: 3,
            }}
            onClick={handleSubmit}
          >
            สร้างแบบฟอร์ม
          </Button>
        </Box>
      </Paper>
    </AppLayout>
  );
};

export default VehicleCheckForm;
