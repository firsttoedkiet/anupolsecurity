import { Box, Typography } from "@mui/material";
import { useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";

const VerifyOTP = () => {
  const navigate = useNavigate();
  const [otp, setOtp] = useState(["", "", "", ""]); // เก็บค่า OTP 4 หลัก

  // ฟังก์ชันจัดการการกรอก OTP
  const handleChange = (index: number, value: string) => {
    if (value.length <= 1 && /^[0-9]*$/.test(value)) {
      const newOtp = [...otp];
      newOtp[index] = value;
      setOtp(newOtp);

      // ถ้ากรอกตัวเลขแล้ว ให้ focus ไปช่องถัดไป (ยกเว้นช่องสุดท้าย)
      if (value !== "" && index < 3) {
        const nextInput = document.getElementById(`otp-${index + 1}`);
        if (nextInput) nextInput.focus();
      }
    }
  };

  // ฟังก์ชันจัดการ backspace
  const handleKeyDown = (
    index: number,
    e: React.KeyboardEvent<HTMLInputElement>
  ) => {
    // ถ้ากด backspace และช่องปัจจุบันว่าง ให้ย้อนกลับไปช่องก่อนหน้า
    if (e.key === "Backspace" && otp[index] === "" && index > 0) {
      const prevInput = document.getElementById(`otp-${index - 1}`);
      if (prevInput) prevInput.focus();
    }
  };

  const handleVerifyOTP = () => {
    alert("ยืนยัน OTP: " + otp.join(""));
  };

  return (
    <AppLayout
      buttonText="ยืนยัน OTP"
      onButtonClick={handleVerifyOTP}
      showHeader={true}
      showLogo={true}
      showSubmitButton={true}
      buttonSx={{
        maxWidth: 240,
      }}
      buttonContainerSx={{
        mb: 40,
      }}
    >
      {/* Title */}
      <Typography
        variant="h5"
        sx={{
          fontWeight: "bold",
          mb: 5,
          color: "#000",
        }}
      >
        ยืนยันอีเมล
      </Typography>

      {/* Instruction */}
      <Typography
        variant="body2"
        sx={{ mb: 3, color: "#555", textAlign: "left" }}
      >
        Please enter the 4-digit code sent to your email:
        <br />
        <strong style={{ display: "block" }}>musion@gpg.co.th</strong>
      </Typography>

      {/* OTP Input Boxes */}
      <Box sx={{ display: "flex", gap: 2, mb: 5, justifyContent: "center" }}>
        {otp.map((digit, index) => (
          <Box
            key={index}
            component="input"
            id={`otp-${index}`}
            type="text"
            value={digit}
            onChange={(e) => handleChange(index, e.target.value)}
            onKeyDown={(e) =>
              handleKeyDown(index, e as React.KeyboardEvent<HTMLInputElement>)
            }
            autoFocus={index === 0}
            sx={{
              width: 60,
              height: 60,
              bgcolor: "#f5f5f5",
              border: "1px solid #ccc",
              borderRadius: 2,
              fontSize: 24,
              textAlign: "center",
              caretColor: "transparent",
              color: "#000",
              "&:focus": {
                outline: "none",
                boxShadow: "0 0 0 2px #00a844",
              },
            }}
          />
        ))}
      </Box>
    </AppLayout>
  );
};

export default VerifyOTP;
