import {
  Box,
  Button,
  IconButton,
  Typography,
  CircularProgress,
  Fade,
  Paper,
  BottomNavigation,
  BottomNavigationAction,
  Avatar,
  Badge,
  useTheme,
  Portal,
} from "@mui/material";
import * as Icons from "@mui/icons-material";
import { useNavigate, useLocation } from "react-router-dom";
import logo from "../assets/logo/logo2.jpg";
import profileImage from "../assets/icon/profile.png";

// รูปวงกลมพื้นหลัง 3 วง
import circlegreen from "../assets/bg/circlegreen.png";
import circleblue from "../assets/bg/circleblue.png";
import circleyellow from "../assets/bg/circleyellow.png";
import logoSetting from "../assets/icon/setting.png";

import { ReactNode, useContext, useState, useEffect, useRef } from "react";
import { MainContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import {
  GUARD_HOME_PATH,
  GUARD_PROFILE_PATH,
  GUARD_ATTENDANCE_HISTORY_PATH,
  GUARD_PATROL_HISTORY_PATH,
  GUARD_ANNOUNCEMENTS_PATH,
} from "@/constants/guardPaths";
import {
  CLIENT_HOME_PATH,
  CLIENT_NOTES_PATH,
  CLIENT_PROFILE_PATH,
  CLIENT_SCHEDULES_PATH,
} from "@/constants/clientPaths";
import {
  isClientPortalRole,
  isOfficeMainStaffPortalRole,
  normalizePortalRole,
} from "@/Employee/employeePortalRoles";

/** พื้นที่สูงสุดที่แถบล่างกิน (BottomNavigation สูง 64px + ขอบ Paper โค้งด้านบน + ความผันรุ่นอุปกรณ์) */
const BOTTOM_NAV_HEIGHT_PX = 96;
/** ระยะห่างเพิ่มระหว่างเนื้อหาเลื่อนได้กับแถบนำทาง (ปุ่มท้ายหน้าไม่ถูกบัง) */
const CONTENT_GAP_ABOVE_BOTTOM_NAV_PX = 48;

/** ให้หน้าอื่นใช้ padding ล่างเดียวกับเลย์เอาต์เมื่อมีปุ่ม fixed / ฟอร์มยาว (เช่น CSS padding-bottom เดียวกับโซนสครอลของ AppLayout) */
export const BOTTOM_NAV_CONTENT_SCROLL_PADDING_CSS = `calc(${BOTTOM_NAV_HEIGHT_PX}px + env(safe-area-inset-bottom, 0px) + ${CONTENT_GAP_ABOVE_BOTTOM_NAV_PX}px)`;

interface AppLayoutProps {
  title?: string;
  children?: ReactNode;
  buttonText?: string;
  onButtonClick?: () => void;
  buttonSx?: object;
  buttonContainerSx?: object;
  showLogo?: boolean;
  showHeader?: boolean;
  showSubmitButton?: boolean;
  showBackgroundCircles?: boolean;
  showBackButton?: boolean;
  showSetting?: boolean;
  showLogoutButton?: boolean;
  logoSx?: object;
  containerSx?: object;
  contentSx?: object;
  backgroundImage?: string;
  onSettingClick?: () => void;
  onBackClick?: () => void;

  showHomeButton?: boolean;
  homePath?: string;

  // สำหรับควบคุมเอฟเฟค end-of-content
  showEndOfContentSpinner?: boolean;
  spinnerDuration?: number;
  scrollUpAmount?: number;      // ระยะทางที่เด้งขึ้นมา (pixel)
  cooldownDuration?: number;    // เวลา cooldown ก่อนแสดง spinner ใหม่ (ms)

  showBottomNav?: boolean;
}

const AppLayout = ({
  title,
  children,
  buttonText,
  onButtonClick,
  buttonSx = {},
  buttonContainerSx = {},
  showLogo = false,
  showHeader = true,
  showSubmitButton = false,
  showBackgroundCircles = true,
  showBackButton = true,
  showSetting = true,
  showLogoutButton = false,
  logoSx = {},
  containerSx = {},
  contentSx = {},
  backgroundImage = "",
  onSettingClick,
  onBackClick,
  showHomeButton = true,
  homePath,
  showEndOfContentSpinner = false,
  spinnerDuration = 5000, // กำหนดเวลาเป็น 5 วินาที
  scrollUpAmount = 50,   // เด้งขึ้นมา 50px
  cooldownDuration = 2000, // cooldown 2 วินาที
  showBottomNav = false,
}: AppLayoutProps) => {
  const { auth, setAuth, darkMode, setDarkMode }: any = useContext(MainContext);
  const theme = useTheme();
  const navigate = useNavigate();
  const location = useLocation();

  const isSecurityGuard = auth?.role === "security guard" || auth?.role === "security_guard";
  /** สายตรวจ — ใช้แอปรปภ. เหมือนกัน ต้องได้ header / home / โปรไฟล์ชุดเดียวกับรปภ. */
  const isPatrolPortalUser =
    auth?.user?.is_patrol_role === true ||
    normalizePortalRole(auth?.role) === "patrol" ||
    normalizePortalRole(auth?.user?.type) === "patrol";
  const usesGuardPortalChrome = isSecurityGuard || isPatrolPortalUser;
  const isSuperAdmin = auth?.role === "super admin";
  const isOwnerOrEmployee = isOfficeMainStaffPortalRole(auth?.role);
  const isClient = isClientPortalRole(auth?.role);

  /** พอร์ทัลลูกค้า: หน้าหลัก, ตารางเวร, ประกาศ (NoticeBoard ตาม tenant), ข้อมูล/สัญญา */
  const clientNavPaths = [CLIENT_HOME_PATH, CLIENT_SCHEDULES_PATH, CLIENT_NOTES_PATH, CLIENT_PROFILE_PATH];

  const driverNavPaths = [GUARD_HOME_PATH, "/driver/task", "/driver/contact-staff", GUARD_PROFILE_PATH];
  const guardHistoryPath = isPatrolPortalUser ? GUARD_PATROL_HISTORY_PATH : GUARD_ATTENDANCE_HISTORY_PATH;
  const guardNavPaths = [
    GUARD_HOME_PATH,
    guardHistoryPath,
    GUARD_ANNOUNCEMENTS_PATH,
    GUARD_PROFILE_PATH,
  ];
  const adminNavPaths = ["/admin/home", "#", "#", "/profile"];
  const ownerNavPaths = [EMPLOYEE_HOME_PATH, "#", "#", "/profile"];
  const bottomNavPaths = isClient
    ? clientNavPaths
    : usesGuardPortalChrome
      ? guardNavPaths
      : isSuperAdmin
        ? adminNavPaths
        : isOwnerOrEmployee
          ? ownerNavPaths
          : driverNavPaths;
  const bottomNavValue = bottomNavPaths.findIndex((p) => {
    if (p === "#") return false;
    if (p === CLIENT_NOTES_PATH) {
      return location.pathname === CLIENT_NOTES_PATH || location.pathname.startsWith(`${CLIENT_NOTES_PATH}/`);
    }
    if (p === GUARD_ATTENDANCE_HISTORY_PATH) {
      return (
        location.pathname === GUARD_ATTENDANCE_HISTORY_PATH ||
        location.pathname.startsWith(`${GUARD_ATTENDANCE_HISTORY_PATH}/`)
      );
    }
    if (p === GUARD_PATROL_HISTORY_PATH) {
      return (
        location.pathname === GUARD_PATROL_HISTORY_PATH ||
        location.pathname.startsWith(`${GUARD_PATROL_HISTORY_PATH}/`)
      );
    }
    if (p === GUARD_ANNOUNCEMENTS_PATH) {
      return (
        location.pathname === GUARD_ANNOUNCEMENTS_PATH ||
        location.pathname.startsWith("/mobile/guard/announcement/")
      );
    }
    return location.pathname === p;
  });
  const navValue = bottomNavValue >= 0 ? bottomNavValue : false;

  const defaultHomePath = isClient
    ? CLIENT_HOME_PATH
    : usesGuardPortalChrome
      ? GUARD_HOME_PATH
      : isSuperAdmin
        ? "/admin/home"
        : isOwnerOrEmployee
          ? EMPLOYEE_HOME_PATH
          : GUARD_HOME_PATH;

  const handleBottomNavChange = (_event: React.SyntheticEvent, newValue: number) => {
    const path = bottomNavPaths[newValue];
    if (!path || path === "#") {
      return;
    }
    navigate(path);
  };
  
  // State สำหรับ end-of-content spinner
  const [showSpinner, setShowSpinner] = useState(false);
  const [cooldownActive, setCooldownActive] = useState(false);
  const scrollRef = useRef<HTMLDivElement>(null);

  // จัดการปุ่ม icon setting
  const handleSettingClick = () => {
    if (onSettingClick) {
      onSettingClick();
    } else if (isClient) {
      navigate(CLIENT_PROFILE_PATH);
    } else {
      navigate(usesGuardPortalChrome ? GUARD_PROFILE_PATH : "/profile");
    }
  };

  // จัดการปุ่ม Back
  const handleBackClick = () => {
    if (onBackClick) {
      onBackClick();
    } else {
      navigate(-1);
    }
  };

  const resolvedHomePath =
    homePath ??
    (isClientPortalRole(auth?.role)
      ? CLIENT_HOME_PATH
      : auth?.role === "driver" || usesGuardPortalChrome
        ? GUARD_HOME_PATH
        : EMPLOYEE_HOME_PATH);

  const handleHomeClick = () => {
    navigate(resolvedHomePath);
  };

  const handleLogout = () => {
    const currentRole = auth?.role;

    localStorage.removeItem("accessToken");
    localStorage.removeItem("userRole");
    setAuth({ status: false, role: undefined, user: undefined });
    if (currentRole === "driver") {
      navigate("/driver/login");
      return;
    }
    if (isClientPortalRole(currentRole)) {
      navigate("/mobile/guard/login");
      return;
    }
    navigate("/mobile/login");
  };

  // ฟังก์ชันตรวจสอบว่าเลื่อนถึงด้านล่างสุดหรือยัง
  const handleScroll = () => {
    if (!showEndOfContentSpinner || showSpinner || cooldownActive) return;
    
    const element = scrollRef.current;
    if (!element) return;

    const { scrollTop, scrollHeight, clientHeight } = element;
    
    // ตรวจสอบว่าเลื่อนถึงด้านล่างสุดหรือยัง
    const isAtBottom = Math.abs(scrollHeight - scrollTop - clientHeight) < 30;
    
    if (isAtBottom) {
      setShowSpinner(true);
      setCooldownActive(true);

      // ตั้งเวลาให้ซ่อน spinner และเด้งขึ้นมา
      setTimeout(() => {
        setShowSpinner(false);
        
        // เด้งขึ้นมานิดหน่อย
        const newScrollTop = Math.max(0, scrollHeight - clientHeight - scrollUpAmount);
        
        element.scrollTo({
          top: newScrollTop,
          behavior: 'smooth'
        });
        
        // เปิดให้แสดง spinner ได้อีกครั้งหลังจาก cooldown
        setTimeout(() => {
          setCooldownActive(false);
        }, cooldownDuration);
        
      }, spinnerDuration);
    }
  };

  // scroll event listener
  useEffect(() => {
    const element = scrollRef.current;
    if (!element || !showEndOfContentSpinner) return;

    let timeoutId: NodeJS.Timeout;
    
    const throttledHandleScroll = () => {
      clearTimeout(timeoutId);
      timeoutId = setTimeout(handleScroll, 100);
    };

    element.addEventListener('scroll', throttledHandleScroll, { passive: true });

    return () => {
      element.removeEventListener('scroll', throttledHandleScroll);
      clearTimeout(timeoutId);
    };
  }, [showEndOfContentSpinner, spinnerDuration, showSpinner, cooldownActive]);

  // Reset state เมื่อเปลี่ยนหน้า
  useEffect(() => {
    setShowSpinner(false);
    setCooldownActive(false);
  }, [children]);

  const topCircleSrc = auth.role !== "customer" ? circleblue : circlegreen;
  const middleCircleSrc = auth.role !== "customer" ? circlegreen : circleblue;
  const bottomCircleSrc = auth.role !== "customer" ? circleyellow : circlegreen;

  return (
    <Box
      sx={{
        minHeight: "100vh",
        height: "100dvh",
        width: "100%",
        position: "relative",
        /* เลื่อนเฉพาะโซน content ด้านล่าง เท่านั้น — ถ้า overflow ที่รากเลื่อนทั้งหมด ปุ่มท้ายหน้าจะเข้าใต้ BottomNavigation fixed แม้มี paddingBottom */
        overflow: "hidden",
        background: backgroundImage
          ? `url(${backgroundImage})`
          : theme.palette.mode === "dark"
            ? "linear-gradient(180deg, #0f1419 0%, #1a1f26 50%, #0f1419 100%)"
            : "linear-gradient(180deg, #f8fafc 0%, #eef2f7 40%, #f1f5f9 100%)",
        backgroundSize: backgroundImage ? "cover" : "auto",
        backgroundPosition: "center",
        display: "flex",
        flexDirection: "column",
        ...containerSx,
      }}
    >
      {/* วงกลมพื้นหลัง - Subtle modern style */}
      {showBackgroundCircles && (
        <>
          <Box
            component="img"
            src={topCircleSrc}
            alt="circle-top"
            sx={{
              position: "absolute",
              top: "-40px",
              right: "-80px",
              width: 200,
              opacity: theme.palette.mode === "dark" ? 0.25 : 0.4,
              zIndex: 0,
              filter: "blur(1px)",
            }}
          />
          <Box
            component="img"
            src={middleCircleSrc}
            alt="circle-middle"
            sx={{
              position: "absolute",
              top: "50%",
              left: "-140px",
              width: 220,
              opacity: theme.palette.mode === "dark" ? 0.2 : 0.35,
              zIndex: 0,
              transform: "translateY(-50%)",
              filter: "blur(1px)",
            }}
          />
          <Box
            component="img"
            src={bottomCircleSrc}
            alt="circle-bottom"
            sx={{
              position: "absolute",
              bottom: "-80px",
              right: "-140px",
              width: 200,
              opacity: theme.palette.mode === "dark" ? 0.2 : 0.35,
              zIndex: 0,
              filter: "blur(1px)",
            }}
          />
        </>
      )}

      {/* Header - Glassmorphism modern style */}
      {showHeader && (
        <Box
          sx={{
            height: 56,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            px: 2,
            pt: 1,
            pb: 0.5,
            zIndex: 1,
            background:
              theme.palette.mode === "dark"
                ? "rgba(15,20,30,0.75)"
                : "rgba(255,255,255,0.7)",
            backdropFilter: "blur(12px)",
            WebkitBackdropFilter: "blur(12px)",
            borderBottom: "1px solid",
            borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
            color: theme.palette.text.primary,
          }}
        >
          {/* ซ้าย: เมื่อ showBottomNav = Avatar + ชื่อ, ไม่ใช่ = Back */}
          {showBottomNav ? (
            <Box
              sx={{
                display: "flex",
                alignItems: "center",
                gap: 1.5,
                flex: 1,
                minWidth: 0,
                overflow: "hidden",
                mr: 0.5,
              }}
            >
              <Box sx={{ position: "relative", flexShrink: 0 }}>
                <Avatar
                  src={auth?.user?.profile_image || profileImage}
                  alt={auth?.user?.name}
                  sx={{
                    width: 40,
                    height: 40,
                    border: "2px solid",
                    borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.15)" : "rgba(44,165,141,0.4)",
                    boxShadow: theme.palette.mode === "dark" ? "0 2px 8px rgba(0,0,0,0.3)" : "0 2px 8px rgba(0,0,0,0.06)",
                  }}
                />
                <Box
                  sx={{
                    position: "absolute",
                    bottom: 0,
                    right: 0,
                    width: 10,
                    height: 10,
                    bgcolor: "#22c55e",
                    border: "2px solid",
                    borderColor: theme.palette.background.paper,
                    borderRadius: "50%",
                  }}
                />
              </Box>
              <Box sx={{ minWidth: 0, flex: 1 }}>
                <Typography
                  variant="subtitle1"
                  title={auth?.user?.name ?? undefined}
                  sx={{
                    color: theme.palette.text.primary,
                    fontWeight: 700,
                    fontSize: "0.875rem",
                    lineHeight: 1.2,
                    overflow: "hidden",
                    textOverflow: "ellipsis",
                    whiteSpace: "nowrap",
                  }}
                >
                  {auth?.user?.name ?? "ผู้ใช้"}
                </Typography>
                <Typography
                  variant="caption"
                  title={
                    isClient
                      ? "ลูกค้า"
                      : (auth?.user?.duty_name ??
                        auth?.user?.position ??
                        (isSecurityGuard
                          ? "พนักงานรักษาความปลอดภัย"
                          : isPatrolPortalUser
                            ? "เจ้าหน้าที่สายตรวจ"
                            : "")) || undefined
                  }
                  sx={{
                    color: theme.palette.primary.main,
                    fontWeight: 500,
                    fontSize: "10px",
                    display: "block",
                    lineHeight: 1.25,
                    overflow: "hidden",
                    textOverflow: "ellipsis",
                    whiteSpace: "nowrap",
                    maxWidth: "100%",
                  }}
                >
                  {isClient
                    ? "ลูกค้า"
                    : auth?.user?.duty_name ??
                      auth?.user?.position ??
                      (isSecurityGuard ? "รปภ." : isPatrolPortalUser ? "สายตรวจ" : "")}
                </Typography>
              </Box>
            </Box>
          ) : showBackButton ? (
            <IconButton
              size="small"
              onClick={handleBackClick}
              sx={{
                width: 40,
                height: 40,
                borderRadius: 2,
                bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
                "&:hover": {
                  bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.06)",
                },
              }}
            >
              <Icons.ArrowBackIosNew fontSize="small" sx={{ color: theme.palette.text.primary }} />
            </IconButton>
          ) : (
            <Box sx={{ width: 40 }} />
          )}

          {/* ขวา: Notification + Home + Setting + Logout */}
          {showSetting && (
            <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
              <IconButton
                onClick={() => setDarkMode(!darkMode)}
                sx={{
                  width: 40,
                  height: 40,
                  borderRadius: 2,
                  color: theme.palette.text.primary,
                  "&:hover": {
                    bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
                  },
                }}
                aria-label={darkMode ? "โหมดสว่าง" : "โหมดมืด"}
                title={darkMode ? "โหมดสว่าง" : "โหมดมืด"}
              >
                {darkMode ? <Icons.LightMode fontSize="small" /> : <Icons.DarkMode fontSize="small" />}
              </IconButton>
              {showBottomNav && (
                <IconButton
                  aria-label="การแจ้งเตือน"
                  sx={{
                    width: 40,
                    height: 40,
                    borderRadius: 2,
                    color: theme.palette.text.primary,
                    "&:hover": {
                      bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
                    },
                  }}
                >
                  <Badge badgeContent={0} color="error">
                    <Icons.Notifications fontSize="small" />
                  </Badge>
                </IconButton>
              )}
              {showHomeButton && !showBottomNav && (
                <IconButton
                  onClick={handleHomeClick}
                  sx={{
                    width: 40,
                    height: 40,
                    borderRadius: 2,
                    color: theme.palette.text.primary,
                    "&:hover": {
                      bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
                    },
                  }}
                  aria-label="go-home"
                  title="Home"
                >
                  <Icons.Home fontSize="small" />
                </IconButton>
              )}
              <IconButton
                onClick={handleSettingClick}
                sx={{
                  width: 40,
                  height: 40,
                  borderRadius: 2,
                  "&:hover": {
                    bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.04)",
                  },
                }}
              >
                <Box
                  component="img"
                  src={logoSetting}
                  alt="setting"
                  sx={{
                    width: 22,
                    height: 22,
                    filter: theme.palette.mode === "dark" ? "invert(1)" : "none",
                  }}
                />
              </IconButton>
              {showLogoutButton && (
                <IconButton
                  onClick={handleLogout}
                  sx={{
                    width: 40,
                    height: 40,
                    borderRadius: 2,
                    color: theme.palette.error.main,
                    bgcolor: theme.palette.mode === "dark" ? "rgba(239,68,68,0.1)" : "rgba(239,68,68,0.08)",
                    "&:hover": {
                      bgcolor: theme.palette.mode === "dark" ? "rgba(239,68,68,0.18)" : "rgba(239,68,68,0.12)",
                    },
                  }}
                >
                  <Icons.Logout sx={{ fontSize: 20 }} />
                </IconButton>
              )}
            </Box>
          )}
        </Box>
      )}

      {/* Content */}
      <Box
        ref={scrollRef}
        sx={{
          position: "relative",
          zIndex: 1,
          flex: 1,
          minHeight: 0,
          px: 4,
          pt: 3,
          display: "flex",
          flexDirection: "column",
          alignItems: "center",
          justifyContent: "flex-start",
          overflowX: "hidden",
          WebkitOverflowScrolling: "touch", // สำหรับ iOS smooth scrolling
          overflowY: "auto",
          ...contentSx,
          ...(showBottomNav
            ? {
                paddingBottom: BOTTOM_NAV_CONTENT_SCROLL_PADDING_CSS,
              }
            : { pb: 3 }),
        }}
      >
        {/* Logo + Title */}
        {showLogo && (
          <Box
            sx={{
              width: "100%",
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
            }}
          >
            <Box
              component="img"
              src={logo}
              alt="logo"
              sx={{ height: 80, mb: 4, ...logoSx }}
            />
            {title && title.trim() !== "" && (
              <Typography
                variant="h5"
                sx={{ fontWeight: "bold", mb: 4, color: theme.palette.text.primary }}
              >
                {title}
              </Typography>
            )}
          </Box>
        )}

        {/* Children — อย่า flex: 1 ที่นี่: ความสูงตามเนื้อหาเพื่อให้ scrollHeight ของโซนสครอลรวม paddingBottom และไม่เกิดเนื้อหาภายใต้แถบ fixed */}
        <Box
          sx={{
            width: "100%",
            display: "flex",
            flexDirection: "column",
            alignItems: "center",
            py: showLogo ? 3 : 0,
          }}
        >
          {children}
        </Box>

        {/* End of Content Spinner */}
        {showEndOfContentSpinner && (
          <Fade in={showSpinner} timeout={300}>
            <Box
              sx={{
                display: showSpinner ? "flex" : "none",
                flexDirection: "column",
                alignItems: "center",
                justifyContent: "center",
                py: 3,
                width: "100%",
              }}
            >
              <CircularProgress
                size={24}
                sx={{
                  color: theme.palette.primary.main,
                  mb: 1,
                }}
              />
            </Box>
          </Fade>
        )}
      </Box>

      {/* ปุ่ม Submit */}
      {showSubmitButton && (
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 2,
            mb: showBottomNav ? 20 : 10,
            px: 2,
            ...buttonContainerSx,
          }}
        >
          <Button
            variant="contained"
            fullWidth
            onClick={onButtonClick}
            sx={{
              py: 1.5,
              borderRadius: 3,
              fontSize: "1rem",
              fontWeight: 700,
              background: "linear-gradient(180deg, #22c55e 0%, #16a34a 100%)",
              color: "white",
              boxShadow: "0 4px 16px rgba(34,197,94,0.3)",
              "&:hover": {
                background: "linear-gradient(180deg, #16a34a 0%, #15803d 100%)",
                boxShadow: "0 6px 20px rgba(34,197,94,0.35)",
              },
              maxWidth: 320,
              ...buttonSx,
            }}
          >
            {buttonText}
          </Button>
        </Box>
      )}

      {/* Bottom Navigation — ห้ามห่อด้วย Fragment: MUI นับเป็นลูกเดียว ทำให้กดไม่ได้ / onChange เพี้ยน */}
      {showBottomNav && (
        <Portal>
          <Paper
            sx={{
              position: "fixed",
              bottom: 0,
              left: 0,
              right: 0,
              zIndex: theme.zIndex.appBar,
              pointerEvents: "auto",
              background:
                theme.palette.mode === "dark"
                  ? "rgba(15,20,30,0.9)"
                  : "rgba(255,255,255,0.85)",
              backdropFilter: "blur(20px)",
              WebkitBackdropFilter: "blur(20px)",
              borderTop: "1px solid",
              borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(0,0,0,0.06)",
              borderRadius: "24px 24px 0 0",
              boxShadow:
                theme.palette.mode === "dark"
                  ? "0 -4px 24px rgba(0,0,0,0.3)"
                  : "0 -4px 24px rgba(0,0,0,0.08)",
            }}
            elevation={0}
          >
            <BottomNavigation
              showLabels
              value={navValue}
              onChange={handleBottomNavChange}
              sx={{
                height: 64,
                paddingBottom: "env(safe-area-inset-bottom, 0)",
                backgroundColor: "transparent",
                "& .MuiBottomNavigationAction-root": {
                  color: theme.palette.text.secondary,
                  minWidth: 64,
                },
                "& .MuiBottomNavigationAction-root.Mui-selected": {
                  color: theme.palette.primary.main,
                  fontWeight: 600,
                },
                "& .MuiBottomNavigationAction-label": {
                  fontSize: "0.7rem",
                },
              }}
            >
              {isClient
                ? [
                    <BottomNavigationAction key="client-home" label="หน้าหลัก" icon={<Icons.Home />} />,
                    <BottomNavigationAction
                      key="client-schedule"
                      label="ตารางเวร"
                      icon={<Icons.CalendarMonth />}
                    />,
                    <BottomNavigationAction
                      key="client-notes"
                      label="ประกาศ"
                      icon={<Icons.Campaign />}
                    />,
                    <BottomNavigationAction
                      key="client-info"
                      label="ข้อมูล"
                      icon={<Icons.Description />}
                    />,
                  ]
                : [
                    <BottomNavigationAction key="emp-home" label="หน้าหลัก" icon={<Icons.Home />} />,
                    <BottomNavigationAction key="emp-history" label="ประวัติ" icon={<Icons.History />} />,
                    <BottomNavigationAction key="emp-chat" label="ข้อความ" icon={<Icons.ChatBubble />} />,
                    <BottomNavigationAction key="emp-profile" label="โปรไฟล์" icon={<Icons.Person />} />,
                  ]}
            </BottomNavigation>
          </Paper>
        </Portal>
      )}
    </Box>
  );
};

export default AppLayout;