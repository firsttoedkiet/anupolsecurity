import {
  Box,
  Typography,
  Button,
  Divider,
  List,
  ListItemButton,
  ListItemText,
  ListItemIcon,
  ListItem,
} from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png"; // รูปโปรไฟล์
import * as Icon from "@mui/icons-material";

const reviewItems = [
  "ขับรถเร็ว ปาดไปปาดมาทำให้ตกใจ",
  "พูดจาไม่สุภาพ",
  "มาเหรดกว่าเวลาที่กำหนด",
  "แต่งกายไม่สุภาพ",
  "มีกลิ่นเหล้า",
  "รถสกปรกมาก ไม่สะอาดเลย",
];

const ReviewDriver = () => {
  const navigate = useNavigate();
  const { busId } = useParams();

  const handleItemClick = (item: string) => {
    navigate(
      `/appeal/review/form?title=${encodeURIComponent(
        item
      )}&booking_detail_id=${encodeURIComponent(busId ?? "")}`
    );
  };

  const handleWriteReview = () => {
    navigate(
      `/appeal/review/form?booking_detail_id=${encodeURIComponent(busId ?? "")}`
    );
  };

  return (
    <Box sx={{ bgcolor: "#fff" }}>
      {/* Layout Header */}
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{
          minHeight: "100vh",
          height: "auto",
          overflowY: "auto",
        }}
      >
        <ProfileComponent
          profileImage={profileImage}
          userName="สมชาย ใจดี"
          greeting="สวัสดี"
          containerSx={{ mt: 2 }}
        />

        {/* Main content */}
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 3,
            mb: 5,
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
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{ fontWeight: "bold", mb: 2, color: "#000066" }}
            >
              รายการร้องเรียน
            </Typography>

            <List disablePadding>
              {reviewItems.map((item, index) => (
                <ListItem
                  key={index}
                  disablePadding
                  secondaryAction={
                    <Icon.ChevronRight sx={{ color: "#9E9E9E" }} />
                  }
                  onClick={() => handleItemClick(item)}
                  sx={{ cursor: "pointer" }}
                >
                  <ListItemButton
                    sx={{
                      borderBottom: "2px solid #eee",
                      color: "#000",
                      "&:hover": {
                        bgcolor: "#f5f5f5", // เพิ่มสี hover
                      },
                    }}
                  >
                    <ListItemIcon sx={{ minWidth: 32, mr: 1 }}>
                      <Icon.VerifiedUserOutlined sx={{ color: "#607D8B" }} />
                    </ListItemIcon>
                    <ListItemText
                      primary={item}
                      primaryTypographyProps={{
                        fontSize: 14,
                        color: "#000066",
                      }}
                    />
                  </ListItemButton>
                </ListItem>
              ))}
            </List>

            <Box sx={{ textAlign: "center", mt: 4 }}>
              <Button
                variant="contained"
                disableElevation
                sx={{
                  bgcolor: "#0038FF",
                  color: "#fff",
                  fontWeight: "bold",
                  px: 4,
                  py: 1.5,
                  borderRadius: 2,
                  "&:hover": {
                    bgcolor: "#002CB1", // สีเข้มขึ้นเมื่อ hover
                  },
                }}
                onClick={handleWriteReview}
              >
                เขียนข้อร้องเรียน
              </Button>
            </Box>
          </Box>
        </Box>
      </AppLayout>
    </Box>
  );
};

export default ReviewDriver;
