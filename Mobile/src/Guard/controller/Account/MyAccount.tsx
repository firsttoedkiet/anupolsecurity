import React from "react";
import {
  Box,
  Typography,
  Paper,
  List,
  ListItem,
  ListItemIcon,
  ListItemText,
  Divider,
  ListItemButton,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import * as Icons from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import CheckBoxIcon from "../../../assets/icon/checkbox.png";

const MyAccount = () => {
  const navigate = useNavigate();

  const handleBackStep = () => {
    navigate(-1);
  };

  const handleSettingClick = () => {
    navigate(GUARD_PROFILE_PATH);
  };

  // ข้อมูลเมนูในบัญชีของฉัน
  const accountMenuItems = [
    {
      id: "profile",
      title: "ประวัติส่วนตัว",
      path: GUARD_PROFILE_PATH,
      icon: CheckBoxIcon,
    },
    {
      id: "schedule",
      title: "แจ้งลา / ใบลา",
      path: "/driver/leave/history",
      icon: CheckBoxIcon,
    },
    {
      id: "resignation",
      title: "ใบลาออก",
      path: "/driver/resignation/history",
      icon: CheckBoxIcon,
    },
    {
      id: "driving-history",
      title: "ข้อมูลส่วนตัว ประวัติอบรม",
      path: "/driver/training",
      icon: CheckBoxIcon,
    },
    {
      id: "completed-jobs",
      title: "งานที่ปิดแล้ว",
      path: "/driver/task/finished",
      icon: CheckBoxIcon,
    },
    {
      id: "ratings",
      title: "ผลการประเมินของคุณ",
      path: "/driver/ratings",
      icon: CheckBoxIcon,
    },
    {
      id: "complaints",
      title: "รายการร้องเรียน",
      path: "/driver/complaints",
      icon: CheckBoxIcon,
    },
  ];

  // ฟังก์ชันสำหรับจัดการคลิกเมนู
  const handleMenuClick = (path) => {
    if (path) {
      navigate(path);
    }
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
          p: 0,
          my: 3,
          overflow: "hidden",
        }}
      >
        <Typography
          sx={{
            fontWeight: "bold",
            p: 3,
            mb: 0,
            textAlign: "center",
            color: "#444",
            fontSize: 18,
          }}
        >
          บัญชีของฉัน
        </Typography>

        {/* รายการเมนู */}
        <List sx={{ width: "100%", p: 0 }}>
          {accountMenuItems.map((item, index) => (
            <React.Fragment key={item.id}>
              {item.icon ? (
                <>
                  <ListItemButton
                    onClick={() => handleMenuClick(item.path)}
                    sx={{
                      py: 1.5,
                      px: 3,
                    }}
                  >
                    <ListItemIcon sx={{ minWidth: 40 }}>
                      <Box
                        component="img"
                        src={item.icon}
                        alt="checkbox"
                        sx={{ width: 24, height: 24 }}
                      />
                    </ListItemIcon>
                    <ListItemText
                      primary={item.title}
                      primaryTypographyProps={{
                        fontWeight: 400,
                        fontSize: 16,
                        color: "#333",
                      }}
                    />
                    <Icons.KeyboardArrowRight sx={{ color: "#bdbdbd" }} />
                  </ListItemButton>
                  <Divider sx={{ my: 0 }} />
                </>
              ) : (
                <ListItem sx={{ py: 2 }}>
                  <ListItemText primary="" />
                </ListItem>
              )}
            </React.Fragment>
          ))}
        </List>
      </Paper>
    </AppLayout>
  );
};

export default MyAccount;
