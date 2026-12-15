import { Box, Typography, Paper, Stack, Button } from "@mui/material";
import * as Icon from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";

const emergencyNumbers = [
  {
    name: "สถาบันการแพทย์ฉุกเฉินแห่งชาติ",
    number: "1669",
    description: "เรียกรถพยาบาล, เจ็บป่วยฉุกเฉิน",
    icon: <Icon.LocalHospital sx={{ color: "#d32f2f" }} />,
  },
  {
    name: "แจ้งเหตุด่วน-เหตร้าย",
    number: "191",
    description: "เหตุด่วน, อาชญากรรม",
    icon: <Icon.LocalPolice sx={{ color: "#1976d2" }} />,
  },
  {
    name: "แจ้งเหตุเพลิงไหม้",
    number: "199",
    description: "ดับเพลิง, สัตว์เข้าบ้าน",
    icon: <Icon.FireTruck sx={{ color: "#f57c00" }} />,
  },
  {
    name: "ตำรวจท่องเที่ยว",
    number: "1155",
    description: "เหตุด่วนสำหรับนักท่องเที่ยว",
    icon: <Icon.Luggage sx={{ color: "#388e3c" }} />,
  },
];

const EmergencyNumbersPage = () => {
  const handleCall = (number: string) => {
    window.location.href = `tel:${number}`;
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={false}
      showBackButton={true}
      containerSx={{
        backgroundColor: "#f9f9f9",
      }}
      contentSx={{
        pt: 4,
        justifyContent: "flex-start",
        alignItems: "center",
        overflowY: "auto",
      }}
    >
      <Typography
        variant="h6"
        align="center"
        sx={{ fontWeight: "bold", color: "#d32f2f", mb: 3 }}
      >
        เบอร์โทรฉุกเฉิน
      </Typography>

      <Stack spacing={2} sx={{ width: "100%", maxWidth: 500, px: 2 }}>
        {emergencyNumbers.map((item, index) => (
          <Paper
            key={index}
            elevation={2}
            sx={{
              p: 2,
              borderRadius: 3,
              display: "flex",
              alignItems: "center",
              gap: 2,
            }}
          >
            <Box sx={{ flexShrink: 0 }}>{item.icon}</Box>
            <Box sx={{ flex: 1 }}>
              <Typography sx={{ fontWeight: "bold" }}>{item.name}</Typography>
              <Typography variant="body2" sx={{ color: "#666" }}>
                {item.description}
              </Typography>
            </Box>
            <Button
              variant="contained"
              onClick={() => handleCall(item.number)}
              startIcon={<Icon.Call />}
              sx={{
                bgcolor: "#4caf50",
                "&:hover": { bgcolor: "#388e3c" },
                borderRadius: 2,
                whiteSpace: 'nowrap'
              }}
            >
              {item.number}
            </Button>
          </Paper>
        ))}
      </Stack>
    </AppLayout>
  );
};

export default EmergencyNumbersPage;

