import {
    Box,
    Typography,
    Paper,
    Stack,
    CircularProgress,
  } from "@mui/material";
  import AppLayout from "@/_layout/Applayout";
  import ProfileComponent from "@/_layout/ProfileComponent";
  import profileImage from "../../../../assets/icon/profile.png";
  
  // mock data สมมุติ (ในโปรเจ็คจริงควรดึงจาก API)
  const bookingData = {
    status: "pending", // "pending" | "approved"
    startDate: "23 เม.ย. 2568",
    endDate: "25 เม.ย. 68",
    totalDays: "2 วัน",
    startTime: "06.00น.",
    startPoint: "ไอบิส พัทยา – คาเฟ่ อบมชอนนิคมฯ เหมราช สระบุรี",
    carType: "รถตู้",
    carCount: "1 คัน",
    passengerCount: "9 ท่าน",
    endPoint:
      "บริษัท ไทยเบเวอร์เรจแคน จำกัด รอรับกลับมาส่งที่คาเฟ่ อบมชอนนิคมฯ สระบุรี – โรงแรมไอบิส พัทยา จอมเทียน",
    overnight: "-",
    coordinatorName: "-",
    coordinatorPhone: "-",
    note: "-",
  };
  
  const BookingStatus = () => {
    const {
      status,
      startDate,
      endDate,
      totalDays,
      startTime,
      startPoint,
      carType,
      carCount,
      passengerCount,
      endPoint,
      overnight,
      coordinatorName,
      coordinatorPhone,
      note,
    } = bookingData;
  
    const statusColor = status === "approved" ? "#4caf50" : "#f44336";
    const statusText = status === "approved" ? "การจองสำเร็จ" : "รออนุมัติ";
  
    return (
      <Box sx={{ bgcolor: "#fff", minHeight: "100vh" }}>
        <AppLayout
          showLogo={false}
          showHeader={true}
          showSetting={true}
          showBackButton={false}
          containerSx={{ py: 1.2, overflowY: "auto" }}
        >
          <ProfileComponent
            profileImage={profileImage}
            userName="สมชาย ใจดี"
            greeting="สวัสดี"
            showEdit={true}
            containerSx={{ mb: 4 }}
          />
  
          <Box
            sx={{
              width: "100%",
              display: "flex",
              justifyContent: "center",
              px: 2,
            }}
          >
            <Paper
              elevation={3}
              sx={{
                width: "100%",
                maxWidth: 450,
                p: 3,
                borderRadius: 3,
                border: "1px solid #ddd",
              }}
            >
              <Typography
                variant="h6"
                align="center"
                sx={{
                  fontWeight: "bold",
                  mb: 2,
                  color: statusColor,
                }}
              >
                {statusText}
              </Typography>
  
              <Stack spacing={1} sx={{ fontSize: 15, color: "#111" }}>
                <Typography>
                  <b>1. ขอรถรับลูกค้า :</b>
                </Typography>
                <Typography>
                  <b>2. วันที่ใช้บริการ :</b> {startDate}
                </Typography>
                <Typography>
                  <b>3. ถึงวันที่ :</b> {endDate}
                </Typography>
                <Typography>
                  <b>4. รวมวันที่ใช้บริการ :</b> {totalDays}
                </Typography>
                <Typography>
                  <b>5. เวลาเริ่ม :</b> {startTime}
                </Typography>
                <Typography>
                  <b>6. สถานที่รับ :</b> {startPoint}
                </Typography>
                <Typography>
                  <b>7. ประเภทรถ :</b> {carType}
                </Typography>
                <Typography>
                  <b>8. จำนวนรถ :</b> {carCount}
                </Typography>
                <Typography>
                  <b>9. จำนวนผู้โดยสาร :</b> {passengerCount}
                </Typography>
                <Typography>
                  <b>10. สถานที่ส่ง :</b> {endPoint}
                </Typography>
                <Typography>
                  <b>11. ค้างคืน :</b> {overnight}
                </Typography>
                <Typography>
                  <b>12. ชื่อผู้ประสานงาน :</b> {coordinatorName}
                </Typography>
                <Typography>
                  <b>13. เบอร์โทรผู้ประสานงาน :</b> {coordinatorPhone}
                </Typography>
                <Typography>
                  <b>14. สิ่งที่ลูกค้าต้องร้องขอพิเศษ :</b> {note}
                </Typography>
              </Stack>
            </Paper>
          </Box>
        </AppLayout>
      </Box>
    );
  };
  
  export default BookingStatus;
  