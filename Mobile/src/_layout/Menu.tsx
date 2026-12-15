import { Box, Button } from "@mui/material";
import * as Icon from "@mui/icons-material";
import { useNavigate, useLocation } from "react-router-dom";

// กำหนดเส้นทางที่ตรงกับแต่ละ tab
const routes = {
  bus: "/reservation",  // หรือเส้นทางอื่นๆ ที่เกี่ยวกับรถ
  map: "/map",      // เส้นทางสำหรับหน้าแผนที่
  info: "/info"     // เส้นทางสำหรับหน้าข้อมูล
};

interface MenuProps {
  activeTab?: "bus" | "map" | "info";  // กำหนดแท็บที่เปิดอยู่
}

const Menu = ({ activeTab = "bus" }: MenuProps) => {
  const navigate = useNavigate();
  const location = useLocation();

  // ฟังก์ชันสำหรับการนำทางไปยังแท็บต่างๆ
  const handleNavigation = (route: string) => {
    navigate(route);
  };

  // ฟังก์ชันตรวจสอบว่า path ปัจจุบันตรงกับ route หรือไม่
  const isActiveRoute = (tabName: string): boolean => {
    if (activeTab) {
      return activeTab === tabName;
    }
    
    const currentPath = location.pathname;
    
    if (tabName === "bus") {
      return currentPath === routes.bus || currentPath.includes("/choosebus") || currentPath.includes("/seatbooking");
    } else if (tabName === "map") {
      return currentPath === routes.map;
    } else if (tabName === "info") {
      return currentPath === routes.info;
    }
    
    return false;
  };

  return (
    <Box 
      sx={{ 
        height: 56, 
        display: 'flex', 
        borderTop: '1px solid #e0e0e0',
        bgcolor: '#fff',
        position: 'fixed',
        bottom: 0,
        left: 0,
        right: 0,
        zIndex: 10,
      }}
    >
      <Button
        onClick={() => handleNavigation(routes.bus)}
        sx={{ 
          flex: 1, 
          color: isActiveRoute("bus") ? '#1976d2' : '#9e9e9e',
          borderRadius: 0,
          flexDirection: 'column',
          py: 1
        }}
        startIcon={null}
      >
        <Icon.DirectionsBus sx={{ mb: 0.5 }} />
        <Box sx={{ fontSize: '0.7rem' }}>รถเมล์</Box>
      </Button>
      
      <Button
        onClick={() => handleNavigation(routes.map)}
        sx={{ 
          flex: 1, 
          color: isActiveRoute("map") ? '#1976d2' : '#9e9e9e',
          borderRadius: 0,
          flexDirection: 'column',
          py: 1
        }}
        startIcon={null}
      >
        <Icon.MapOutlined sx={{ mb: 0.5 }} />
        <Box sx={{ fontSize: '0.7rem' }}>แผนที่</Box>
      </Button>
      
      <Button
        onClick={() => handleNavigation(routes.info)}
        sx={{ 
          flex: 1, 
          color: isActiveRoute("info") ? '#1976d2' : '#9e9e9e',
          borderRadius: 0,
          flexDirection: 'column',
          py: 1
        }}
        startIcon={null}
      >
        <Icon.InfoOutlined sx={{ mb: 0.5 }} />
        <Box sx={{ fontSize: '0.7rem' }}>ข้อมูล</Box>
      </Button>
    </Box>
  );
};

export default Menu;