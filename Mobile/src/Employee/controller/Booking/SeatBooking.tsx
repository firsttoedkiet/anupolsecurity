import { useState, useEffect, useMemo } from "react";
import { Box, Typography, Paper, Chip } from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import Menu from "../../../_layout/Menu";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";

// Mock data สำหรับข้อมูลรถและที่นั่ง
const busData = {
  "1": {
    id: 1,
    name: "EX 1-2",
    route: "Kaduwela - Matara",
    employeeName: "สมชาย ใจดี",
    busNumber: "8กก 8888",
    employeeCode: "SGPG-0001",
    totalSeats: 28, // จำนวนที่นั่งทั้งหมด
    occupiedSeats: [1, 14, 16, 20], // ที่นั่งที่มีคนจองแล้ว (ไม่แยกฝั่ง)
  },
  "2": {
    id: 2,
    name: "SL 3-4",
    route: "Panadura - Matara",
    employeeName: "สมชาย ใจดี",
    busNumber: "9กก 9999",
    employeeCode: "SGPG-0001",
    totalSeats: 28, // จำนวนที่นั่งทั้งหมด
    occupiedSeats: [2, 5, 8, 11, 17, 22], // ที่นั่งที่มีคนจองแล้ว (ไม่แยกฝั่ง)
  },
};

const SeatBooking = () => {
  const navigate = useNavigate();
  const { busId } = useParams();
  const [selectedBus, setSelectedBus] = useState<any>(null);
  const [selectedSeats, setSelectedSeats] = useState<number[]>([]);
  const [isCheckIn, setIsCheckIn] = useState(true);

  // เริ่มต้นโหลดข้อมูลรถเมล์
  useEffect(() => {
    if (busId && busData[busId as keyof typeof busData]) {
      setSelectedBus(busData[busId as keyof typeof busData]);
    } else {
      // ถ้าไม่มี id ที่ระบุให้ใช้ id แรกเป็นค่าเริ่มต้น
      setSelectedBus(busData["1"]);
    }
  }, [busId]);

  // คำนวณค่าต่างๆ ที่เกี่ยวข้องกับการแสดงผลที่นั่ง
  const seatConfig = useMemo(() => {
    if (!selectedBus) return { seatsPerSide: 0, totalRows: 0 };

    // กำหนดให้จำนวนที่นั่งต่อฝั่งเป็นครึ่งหนึ่งของจำนวนที่นั่งทั้งหมด
    const seatsPerSide = Math.ceil(selectedBus.totalSeats / 2);

    // คำนวณจำนวนแถวทั้งหมดที่ต้องแสดงในแต่ละฝั่ง (แบ่งเป็น 2 คอลัมน์)
    const totalRows = Math.ceil(seatsPerSide / 2);

    return { seatsPerSide, totalRows };
  }, [selectedBus]);

  // ฟังก์ชันตรวจสอบว่าที่นั่งถูกจองแล้วหรือไม่
  const isOccupiedSeat = (seatNumber: number) => {
    return selectedBus?.occupiedSeats?.includes(seatNumber) || false;
  };

  // ฟังก์ชันตรวจสอบว่าที่นั่งถูกเลือกแล้วหรือไม่
  const isSelectedSeat = (seatNumber: number) => {
    return selectedSeats.includes(seatNumber);
  };

  // ฟังก์ชันจัดการการเลือกที่นั่ง
  const handleSeatSelection = (seatNumber: number) => {
    if (isOccupiedSeat(seatNumber)) {
      // ไม่อนุญาตให้เลือกที่นั่งที่ถูกจองแล้ว
      return;
    }

    setSelectedSeats((prevSelectedSeats) => {
      if (prevSelectedSeats.includes(seatNumber)) {
        // ถ้าเลือกอยู่แล้ว ให้ยกเลิกการเลือก
        return prevSelectedSeats.filter((seat) => seat !== seatNumber);
      } else {
        // ถ้ายังไม่ได้เลือก ให้เพิ่มเข้าไปในรายการที่เลือก
        return [...prevSelectedSeats, seatNumber];
      }
    });
  };

  // ฟังก์ชัน handle Check-in
  const handleCheckIn = () => {
    console.log("ที่นั่งที่เลือก:", selectedSeats);

    if (selectedSeats.length > 0) {
      // แยกที่นั่งตามฝั่งเพื่อแสดงผล
      const leftSideSeats = selectedSeats.filter(
        (seat) => seat <= seatConfig.seatsPerSide
      );
      const rightSideSeats = selectedSeats.filter(
        (seat) => seat > seatConfig.seatsPerSide
      );

      // นำทางไปยังหน้า ConfirmBooking พร้อมส่งข้อมูลที่นั่งที่เลือก
      navigate(`/confirmbooking/${busId || "1"}`, {
        state: {
          selectedSeats,
          leftSideSeats,
          rightSideSeats,
          employeeName: selectedBus.employee,
          employeeCode: selectedBus.employeeCode,
          departureTime: selectedBus.departure?.time || "-",
          arrivalTime: selectedBus.arrival?.time || "-",
          seatLabel: `เลขที่นั่ง - A${selectedSeats.join(", A")}`,
        },
      });
    } else {
      alert("กรุณาเลือกที่นั่งอย่างน้อย 1 ที่นั่ง");
    }
  };

  const getSeatStyles = (seatNumber: number) => {
    const occupied = isOccupiedSeat(seatNumber);
    const selected = isSelectedSeat(seatNumber);

    return {
      height: 42,
      width: 50,
      display: "flex",
      justifyContent: "center",
      alignItems: "center",
      borderRadius: 3,
      cursor: occupied ? "not-allowed" : "pointer",
      bgcolor: occupied ? "#bbdefb" : selected ? "#00c853" : "#fff",
      border: "1px solid",
      borderColor: occupied ? "#2196f3" : selected ? "#00c853" : "#e0e0e0",
      color: occupied ? "#1976d2" : selected ? "#000" : "#000",
      fontWeight: "medium",
      fontSize: "1rem",
      mb: 1.5,
      transition: "all 0.2s ease-in-out",
      "&:hover": {
        bgcolor: occupied ? "#90caf9" : selected ? "#00c853" : "#f5f5f5",
      },
    };
  };

  // สร้างแถวที่นั่งสำหรับฝั่งซ้าย (เลขคี่และเลขคู่)
  const renderLeftSideSeats = () => {
    const { seatsPerSide, totalRows } = seatConfig;

    // สร้างช่องที่นั่งเลขคี่ (1,3,5,...)
    const renderOddColumnSeats = () => {
      const seats = [];
      for (let row = 0; row < totalRows; row++) {
        const seatNumber = row * 2 + 1;
        if (seatNumber <= seatsPerSide) {
          seats.push(
            <Paper
              key={`left-odd-${seatNumber}`}
              elevation={0}
              onClick={() => handleSeatSelection(seatNumber)}
              sx={getSeatStyles(seatNumber)}
            >
              {seatNumber}
            </Paper>
          );
        }
      }
      return seats;
    };

    // สร้างช่องที่นั่งเลขคู่ (2,4,6,...)
    const renderEvenColumnSeats = () => {
      const seats = [];
      for (let row = 0; row < totalRows; row++) {
        const seatNumber = (row + 1) * 2;
        if (seatNumber <= seatsPerSide) {
          seats.push(
            <Paper
              key={`left-even-${seatNumber}`}
              elevation={0}
              onClick={() => handleSeatSelection(seatNumber)}
              sx={getSeatStyles(seatNumber)}
            >
              {seatNumber}
            </Paper>
          );
        }
      }
      return seats;
    };

    return (
      <Box sx={{ display: "flex" }}>
        {/* แถวที่มีเลขคี่ */}
        <Box>{renderOddColumnSeats()}</Box>

        {/* แถวที่มีเลขคู่ */}
        <Box sx={{ ml: 3 }}>{renderEvenColumnSeats()}</Box>
      </Box>
    );
  };

  // สร้างแถวที่นั่งสำหรับฝั่งขวา (เลขคี่และเลขคู่)
  const renderRightSideSeats = () => {
    const { seatsPerSide, totalRows } = seatConfig;

    // สร้างช่องที่นั่งเลขคี่ (1,3,5,...) - สำหรับฝั่งขวา
    const renderOddColumnSeats = () => {
      const seats = [];
      for (let row = 0; row < totalRows; row++) {
        const displaySeatNumber = row * 2 + 1; // ตัวเลขที่แสดง (1,3,5,...)
        const actualSeatNumber = displaySeatNumber + seatsPerSide; // ตัวเลขจริงในระบบ (15,17,19,...)

        if (displaySeatNumber <= seatsPerSide) {
          seats.push(
            <Paper
              key={`right-odd-${actualSeatNumber}`}
              elevation={0}
              onClick={() => handleSeatSelection(actualSeatNumber)}
              sx={getSeatStyles(actualSeatNumber)}
            >
              {displaySeatNumber}
            </Paper>
          );
        }
      }
      return seats;
    };

    // สร้างช่องที่นั่งเลขคู่ (2,4,6,...) - สำหรับฝั่งขวา
    const renderEvenColumnSeats = () => {
      const seats = [];
      for (let row = 0; row < totalRows; row++) {
        const displaySeatNumber = (row + 1) * 2; // ตัวเลขที่แสดง (2,4,6,...)
        const actualSeatNumber = displaySeatNumber + seatsPerSide; // ตัวเลขจริงในระบบ (16,18,20,...)

        if (displaySeatNumber <= seatsPerSide) {
          seats.push(
            <Paper
              key={`right-even-${actualSeatNumber}`}
              elevation={0}
              onClick={() => handleSeatSelection(actualSeatNumber)}
              sx={getSeatStyles(actualSeatNumber)}
            >
              {displaySeatNumber}
            </Paper>
          );
        }
      }
      return seats;
    };

    return (
      <Box sx={{ display: "flex" }}>
        {/* แถวที่มีเลขคี่ */}
        <Box>{renderOddColumnSeats()}</Box>

        {/* แถวที่มีเลขคู่ */}
        <Box sx={{ ml: 3 }}>{renderEvenColumnSeats()}</Box>
      </Box>
    );
  };

  if (!selectedBus) {
    return <Box>Loading...</Box>;
  }

  return (
    <Box sx={{ position: "relative", height: "100vh" }}>
      <AppLayout
        showLogo={false}
        showSetting={true}
        containerSx={{
          bgcolor: "#f5f7fa",
        }}
      >
        <Box
          sx={{
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            mb: 2,
            width: "100%",
          }}
        >
          {/* โปรไฟล์ */}
          <ProfileComponent
            profileImage={profileImage}
            userName="สมชาย ใจดี"
            showName={true}
            greeting="สวัสดี"
            showHistoryButton={true}
            containerSx={{ mt: 2 }}
            buttonSx={{ mr: -4}}
          />
        </Box>

        <Box
          sx={{
            display: "flex",
            justifyContent: "right",
            mb: 2,
            mt: 0,
            width: "100%",
          }}
        >
          <Chip
            label="Check-in"
            color="primary"
            sx={{
              bgcolor: isCheckIn ? "#1a73e8" : "#fff",
              color: isCheckIn ? "#fff" : "#1a73e8",
              fontWeight: "medium",
              borderRadius: "16px",
              cursor: "pointer",
            }}
            onClick={handleCheckIn}
          />
        </Box>

        <Box
          sx={{ display: "flex", alignItems: "center", mb: 2, width: "100%" }}
        >
          <Box sx={{ flex: 10, pr: 1, mr: 10 }}>
            <Paper
              elevation={0}
              sx={{
                p: 2,
                borderRadius: 2,
                border: "1px solid #e0e0e0",
                bgcolor: "#CCCCFF",
                width: "100%",
              }}
            >
              <Typography
                variant="subtitle1"
                sx={{ fontWeight: "bold", color: "#000066" }}
              >
                {selectedBus.busNumber}
              </Typography>
              <Typography variant="body2" sx={{ color: "#000066" }}>
                {selectedBus.employee}
              </Typography>
            </Paper>
          </Box>

          <Box sx={{ flex: 2, pl: 1 }}>
            <Box
              sx={{
                display: "flex",
                flexDirection: "column",
                gap: 1,
                width: "100%",
              }}
            >
              <Box
                sx={{ display: "flex", alignItems: "center", width: "100%" }}
              >
                <Box sx={{ width: 60 }}>
                  <Typography variant="body2" sx={{ color: "#000" }}>
                    ไม่ว่าง
                  </Typography>
                </Box>
                <Box
                  sx={{
                    width: 18,
                    height: 18,
                    bgcolor: "#bbdefb",
                    border: "1px solid #2196f3",
                    borderRadius: 1,
                    ml: "auto",
                  }}
                />
              </Box>

              <Box
                sx={{ display: "flex", alignItems: "center", width: "100%" }}
              >
                <Box sx={{ width: 60 }}>
                  <Typography variant="body2" sx={{ color: "#000" }}>
                    ว่าง
                  </Typography>
                </Box>
                <Box
                  sx={{
                    width: 18,
                    height: 18,
                    bgcolor: "#fff",
                    border: "1px solid #e0e0e0",
                    borderRadius: 1,
                    ml: "auto",
                  }}
                />
              </Box>
            </Box>
          </Box>
        </Box>

        <Box sx={{ flex: 1, overflowY: "auto", p: 1, width: "100%" }}>
          <Box
            sx={{
              display: "flex",
              justifyContent: "space-between",
              maxWidth: "500px",
              mx: "auto",
            }}
          >
            {/* ฝั่งซ้าย - 2 แถวชิดกัน */}
            {renderLeftSideSeats()}

            {/* ฝั่งขวา - 2 แถวชิดกัน */}
            {renderRightSideSeats()}
          </Box>
        </Box>
      </AppLayout>

      {/* ใช้ Menu Component ด้านล่าง */}
      {/* <Menu activeTab="bus" /> */}
    </Box>
  );
};

export default SeatBooking;
