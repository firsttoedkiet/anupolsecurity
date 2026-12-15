// src/component/LoadingUserPage.tsx
import { CircularProgress, Typography, Box } from "@mui/material";

const LoadingPage = () => {
  return (
    <Box
      sx={{
        height: "100vh",
        width: "100vw",
        display: "flex",
        flexDirection: "column",
        alignItems: "center",
        justifyContent: "center",
        bgcolor: "#f9f9f9",
      }}
    >
      <CircularProgress color="primary" size={60} thickness={5} />
      <Typography variant="h6" sx={{ mt: 3, color: "#444" }}>
        กำลังโหลดข้อมูลผู้ใช้...
      </Typography>
    </Box>
  );
};

export default LoadingPage;
