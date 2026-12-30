import { Box, Button, Typography } from "@mui/material";
import { useNavigate } from "react-router-dom";
import DirectionsBusIcon from "@mui/icons-material/DirectionsBus";

import AppLayout from "@/_layout/Applayout";
import backgroundImage from "../assets/bg/map-bg.png";
import logoBus from "../assets/icon/bus.png";
import { MainContext } from "@/context/Context";
import { useContext } from "react";

const StartDriver = () => {
  // const { auth }: any = useContext(MainContext);
//   const auth = { role: "driver" }
  const navigate = useNavigate();

  return (
    <AppLayout
      backgroundImage={backgroundImage}
      showLogo={false}
      showHeader={false}
      showSubmitButton={false}
      showBackgroundCircles={false}
    >
      {/* Welcome ด้านบน */}
      {/* <Box sx={{ pt: 4, textAlign: "center" }}>
        <Typography
          variant="h6"
          sx={{ mt: 10, color: "#000", fontSize: "2rem" }}
        >
          Welcome!
        </Typography>
      </Box> */}

      {/* ตรงกลางจอ: icon + group name */}
      <Box
        sx={{
          flexGrow: 1,
          display: "flex",
          flexDirection: "column",
          justifyContent: "center",
          alignItems: "center",
        }}
      >
        <Box
          sx={{
            bgcolor: "#2196F3",
            width: 130,
            height: 130,
            borderRadius: 2,
            display: "flex",
            justifyContent: "center",
            alignItems: "center",
            mb: 2,
            mt: 12,
          }}
        >
          <Box
            component="img"
            src={logoBus}
            alt="logo"
            sx={{ width: 100, height: 100, filter: "brightness(0) invert(1)" }}
          />
        </Box>

        <Typography
          variant="subtitle1"
          sx={{ fontWeight: "bold", fontSize: "1.2rem", color: "#000", mb: 2 }}
        >
          Green Point Group
        </Typography>
      </Box>

      {/* ปุ่มลิงก์ไปสมัคร */}
      {/* <Button
        variant="text"
        onClick={() => navigate("/register")}
        sx={{
          color: "#000",
          mb: 1,
          textTransform: "none",
          fontSize: "1.0rem",
          textDecoration: "underline",
          textUnderlineOffset: "4px",
          "&:hover": {
            textDecoration: "underline",
          },
        }}
      >
        Create account
      </Button> */}

      {/* ปุ่มล่างสุด */}
      {/* <Button
        variant="contained"
        fullWidth
        onClick={() => navigate("/mobile/guard/login")}
        sx={{
          bgcolor: "#00a844",
          color: "#fff",
          textTransform: "none",
          fontWeight: 600,
          fontSize: "1.2rem",
          py: 3,
          borderRadius: 0,
          boxShadow: "none",
          "&:hover": {
            bgcolor: "#00a844",
          },
        }}
      >
        เข้าใช้งาน
      </Button> */}

      {/* ปุ่มล่างสุด: ปุ่มข้อความ ไม่มีพื้นหลัง */}
      <Button
        variant="text"
        fullWidth
        onClick={() => navigate("/driver/login")}
        sx={{
          color: "#000",
          textTransform: "none",
          fontWeight: 600,
          fontSize: "1.2rem",
          py: 2,
          mb: 6,
        }}
      >
        เริ่มใช้งาน
      </Button>
    </AppLayout>
  );
};

export default StartDriver;
