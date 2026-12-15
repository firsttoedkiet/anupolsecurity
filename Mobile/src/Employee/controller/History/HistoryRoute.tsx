import { Box, Typography, Button, Paper, IconButton, useTheme, useMediaQuery } from "@mui/material";
import * as Icon from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import mapPlaceholder from "../../../assets/bg/map-bg.png";

// ข้อมูลจำลอง
const tripDetail = {
  title: "โดยสารกับ ผู้ขับ",
  date: "วันพฤหัสที่ 3 เม.ย. 2025",
  routeDetail: "32 km, 51 นาที",
  subRouteDetail: "เทศบาลนครบางเขต-",
  fromLocation: {
    address: "333/555 หมู่ที่ 3 ถนนนารถมนเฑียร 1",
    detail: "ตำบลเสม็ด อำเภอเมืองชลบุรี จังหวัดชลบุรี 20000"
  },
  toLocation: {
    address: "20/38 ม.4 ต.บ้านเก่า อ.เมือง จ.ชลบุรี"
  }
};

const HistoryRoute = () => {
  const theme = useTheme();
  const isSmallScreen = useMediaQuery(theme.breakpoints.down('sm'));

  const handleBack = () => {
    // เพิ่มโค้ดการย้อนกลับที่นี่
    console.log("Back button clicked");
  };

  const handleHelp = () => {
    // เพิ่มโค้ดขอความช่วยเหลือที่นี่
    console.log("Help button clicked");
  };

  return (
    <Box sx={{ bgcolor: "#f5f5f5", height: "100vh", overflowY: "auto" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          position: "relative",
          minHeight: "100%",
        }}
      >
        {/* Header */}
        <Box sx={{ px: { xs: 2, sm: 3 } }}>
          <ProfileComponent
            profileImage={profileImage}
            userName="สมชาย ใจดี"
            greeting="สวัสดี"
            showEdit={true}
            containerSx={{ mt: 3, mr: { xs: 30, sm: 20 } }}
          />
          <Typography sx={{ color: "#607D8B", fontSize: 14, mt: 10, ml: 2 }}>
            <b>สายรถ &gt; </b> เส้นทางเดินรถของคุณ
          </Typography>
        </Box>

        {/* Trip Detail */}
        <Box
          sx={{
            mt: 3,
            mx: "auto",
            width: {
              xs: '90%',
              sm: '80%',
              md: '70%',
              lg: '60%',
            },
            maxWidth: {
              xs: '100%',
              sm: 600,
              md: 800,
              lg: 1000,
            },
            px: {
              xs: 5,
              sm: 5,
              md: 7,
              lg: 10,
            },
            py: {
              xs: 5,
              sm: 5,
              md: 6,
              lg: 7,
            },
            bgcolor: "#fff",
            borderRadius: 3,
            boxShadow: 2,
          }}
        >
          {/* Trip Header */}
          <Box sx={{ p: 3, pb: 2, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
            <Box>
              <Typography sx={{ fontWeight: "bold", fontSize: 18, color: "#333" }}>
                {tripDetail.title}
              </Typography>
              <Typography sx={{ fontSize: 14, color: "#666", mt: 1 }}>
                {tripDetail.date}
              </Typography>
            </Box>
            <Box 
              sx={{
                width: 36,
                height: 36,
                backgroundColor: "#f5f5f5",
                borderRadius: "50%",
                display: "flex",
                alignItems: "center",
                justifyContent: "center"
              }}
            >
              <Icon.Person sx={{ color: "#aaa", fontSize: 20 }} />
            </Box>
          </Box>

          {/* Map */}
          <Box 
            sx={{
              position: "relative",
              width: "100%",
              height: 190,
              backgroundColor: "#e0f2f1",
              backgroundImage: `url(${mapPlaceholder})`,
              backgroundSize: "cover",
              backgroundPosition: "center"
            }}
          >
            {/* Google Maps attribution */}
            <Box 
              sx={{
                position: "absolute",
                bottom: 6,
                left: 6,
                padding: "1px 3px",
                backgroundColor: "rgba(255,255,255,0.8)",
                borderRadius: 0.5,
                display: "flex",
                alignItems: "center"
              }}
            >
              <Typography variant="caption" sx={{ fontSize: 10, color: "#555" }}>
                Google
              </Typography>
            </Box>
          </Box>

          {/* Route Information */}
          {/* <Box sx={{ px: 2, py: 1, display: 'flex', alignItems: 'center' }}>
            <Icon.DirectionsCar sx={{ color: "#777", mr: 1.5, fontSize: 20 }} />
            <Box>
              <Typography sx={{ fontSize: 14, color: "#444", fontWeight: 'medium' }}>
                {tripDetail.routeDetail}
              </Typography>
              <Typography sx={{ fontSize: 13, color: "#666" }}>
                {tripDetail.subRouteDetail}
              </Typography>
            </Box>
          </Box> */}

          {/* From & To Locations Line */}
          <Box sx={{ p: 4, pt: 0, position: "relative", my: 10 }}>
            <Box sx={{ 
              position: "absolute", 
              left: 26, 
              top: 28, 
              width: 2, 
              height: "calc(75% - 48px)", 
              bgcolor: "#e0e0e0",
              zIndex: 1
            }} />
            
            {/* From Location */}
            <Box sx={{ display: "flex", mb: 3, alignItems: "flex-start", position: "relative", zIndex: 2 }}>
              <Box
                sx={{
                  width: 24,
                  height: 24,
                  borderRadius: "50%",
                  bgcolor: "#4CAF50",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  flexShrink: 0,
                  mr: 2
                }}
              >
                <Icon.FiberManualRecord sx={{ color: "white", fontSize: 12 }} />
              </Box>

              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 14, fontWeight: "500", color: "#333" }}>
                  {tripDetail.fromLocation.address}
                </Typography>
                <Typography sx={{ fontSize: 13, color: "#666", mt: 0.5, lineHeight: 1.4 }}>
                  {tripDetail.fromLocation.detail}
                </Typography>
              </Box>
            </Box>

            {/* To Location */}
            <Box sx={{ display: "flex", alignItems: "flex-start", position: "relative", zIndex: 2 }}>
              <Box
                sx={{
                  width: 24,
                  height: 24,
                  borderRadius: "50%",
                  bgcolor: "#3F51B5",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  flexShrink: 0,
                  mr: 2
                }}
              >
                <Icon.LocationOn sx={{ color: "white", fontSize: 14 }} />
              </Box>

              <Box sx={{ flex: 1 }}>
                <Typography sx={{ fontSize: 14, fontWeight: "500", color: "#333" }}>
                  {tripDetail.toLocation.address}
                </Typography>
              </Box>
            </Box>
          </Box>

          {/* Help Button */}
          <Box sx={{ p: 4, pt: 3, pb: 2 }}>
            <Button
              variant="text"
              fullWidth
              sx={{
                color: "#3F51B5",
                backgroundColor: "#F5F5F5",
                "&:hover": {
                  backgroundColor: "#E8EAF6",
                },
                textTransform: "none",
                py: 1.5,
                borderRadius: 3,
                fontSize: 14,
                boxShadow: "none"
              }}
              onClick={handleHelp}
            >
              ขอความช่วยเหลือเกี่ยวกับการโดยสาร
            </Button>
          </Box>

          {/* New Booking Button */}
          <Box sx={{ px: 4, pb: 2 }}>
            <Button
              variant="text"
              fullWidth
              sx={{
                color: "#333",
                backgroundColor: "#F5F5F5",
                "&:hover": {
                  backgroundColor: "#EEEEEE",
                },
                textTransform: "none",
                py: 1.5,
                borderRadius: 3,
                fontSize: 14,
                boxShadow: "none"
              }}
            >
              จองใหม่
            </Button>
          </Box>
        </Box>
      </AppLayout>
    </Box>
  );
};

export default HistoryRoute;