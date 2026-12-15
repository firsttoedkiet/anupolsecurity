import { useState, useEffect, useContext } from "react";
import { Box, Typography, Button, useTheme } from "@mui/material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileFallback from "../../../assets/icon/profile.png";

import { MainContext, HttpContext, ToolsContext } from "@/context/Context";
import { normalizePortalRole } from "@/Employee/employeePortalRoles";

const employeeData = {
  name: "-",
  date: "-",
  department: "-",
  division: "-",
  phone: "-",
  InternalNumber: "-",
  address: "-",
  email: "-",
};

const Profile = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const { auth, setAuth, AddAlert }: any = useContext(MainContext);
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { toDate } = useContext(ToolsContext);
  

  const [userData, setUserData] = useState(employeeData);
  const [avatar, setAvatar] = useState<string>(profileFallback);

  const mapUserToView = (user: any) => ({
    name: user?.name ?? "-",
    date: user?.birth_date ? toDate(user.birth_date, 1, "th") : "-",
    department: user?.department ?? "-",
    division: user?.division ?? "-",
    phone: user?.phone ?? user?.phone_number ?? user?.tel ?? "-",
    InternalNumber: user?.internal_number ?? user?.extension ?? "-",
    address: user?.address ?? "-",
    email: user?.email ?? "-",
  });

  // โหลดข้อมูลจาก context หรือ API (ถ้ายังไม่มี)
  useEffect(() => {
    const applyUser = (u: any, role?: string) => {
      if (!u) return;
      setUserData(mapUserToView(u));
      setAvatar(u?.profile_image || profileFallback);
      if (role && (!auth?.role || auth?.role !== role)) {
        setAuth?.({ status: true, role, user: u });
      }
    };

    // เคสมีข้อมูลอยู่แล้วใน context
    if (auth?.user) {
      applyUser(auth.user, auth.role);
      return;
    }

    // เคสยังไม่มี -> ดึงจาก API /user
    (async () => {
      try {
        const res = await Get("user");
        const user = res?.data?.user ?? res?.data;
        applyUser(user, user?.role);
      } catch (err) {
        console.error("Profile: fetch user error", err);
        AddAlert?.(ErrorResponse(err), "error");
      }
    })();
  }, [auth?.user]);

  const handleEditProfile = () => {
    navigate("/profile/edit");
  };

  const isOwnerRole =
    normalizePortalRole(auth?.user?.role ?? auth?.user?.type ?? auth?.role) === "owner";

  return (
    <Box sx={{ bgcolor: isDark ? "#10221e" : "#f6f8f8", minHeight: "100vh", overflow: "auto" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={false}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          position: "relative",
          minHeight: "100%",
          backgroundColor: isDark ? "#10221e" : "#f6f8f8",
        }}
      >
        {/* กล่องข้อมูลหลัก */}
        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 5,
            mb: 5,
            px: 3,
            zIndex: 5,
            position: "relative",
          }}
        >
          <Box
            sx={{
              width: "100%",
              maxWidth: 400,
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              px: 3,
              py: 4,
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
              boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
              zIndex: 2,
            }}
          >
            <Typography variant="h6" align="center" sx={{ fontWeight: "bold", color: labelColor, mb: 3, fontSize: "1.1rem" }}>
              ประวัติส่วนตัว
            </Typography>

            <Box sx={{ display: "flex", justifyContent: "center", mb: 3 }}>
              <ProfileComponent
                profileImage={avatar}
                showName={false}
                centerLayout={true}
                showEdit={false}
                statusColor="#2ca58d"
                avatarSize="100px"
                containerSx={{
                  px: 0,
                  mb: 0,
                  justifyContent: "center",
                  width: "auto",
                  "& .MuiAvatar-root": {
                    border: "3px solid",
                    borderColor: "rgba(44,165,141,0.4)",
                    boxShadow: "0 4px 12px rgba(44,165,141,0.2)",
                  },
                }}
              />
            </Box>

            <Box sx={{ px: 1, py: 1 }}>
              <Box sx={{ display: "flex", mb: 2 }}>
                <Typography sx={{ width: 140, fontWeight: "bold", color: labelColor }}>ชื่อ - นามสกุล</Typography>
                <Typography sx={{ fontWeight: "normal", color: secondaryColor, flex: 1 }}>: {userData.name}</Typography>
              </Box>

              {/* วันเกิด */}
              {/* <Box sx={{ display: "flex", mb: 2 }}>
                <Typography
                  sx={{ width: 140, fontWeight: "bold", color: "#333" }}
                >
                  วันเกิด
                </Typography>
                <Typography
                  sx={{ fontWeight: "normal", color: "#666", flex: 1 }}
                >
                  : {userData.date}
                </Typography>
              </Box> */}

              {/* แผนก */}
              {/* <Box sx={{ display: "flex", mb: 2 }}>
                <Typography
                  sx={{ width: 140, fontWeight: "bold", color: "#333" }}
                >
                  แผนก
                </Typography>
                <Typography
                  sx={{ fontWeight: "normal", color: "#666", flex: 1 }}
                >
                  : {userData.department}
                </Typography>
              </Box> */}

              {/* ฝ่าย */}
              {/* <Box sx={{ display: "flex", mb: 2 }}>
                <Typography
                  sx={{ width: 140, fontWeight: "bold", color: "#333" }}
                >
                  ฝ่าย
                </Typography>
                <Typography
                  sx={{ fontWeight: "normal", color: "#666", flex: 1 }}
                >
                  : {userData.division}
                </Typography>
              </Box> */}

              <Box sx={{ display: "flex", mb: 2 }}>
                <Typography sx={{ width: 140, fontWeight: "bold", color: labelColor }}>เบอร์โทรศัพท์</Typography>
                <Typography sx={{ fontWeight: "normal", color: secondaryColor, flex: 1 }}>: {userData.phone}</Typography>
              </Box>

              <Box sx={{ display: "flex", mb: 2 }}>
                <Typography sx={{ width: 140, fontWeight: "bold", color: labelColor }}>อีเมล</Typography>
                <Typography sx={{ fontWeight: "normal", color: secondaryColor, flex: 1 }}>: {userData.email}</Typography>
              </Box>

              {/* เบอร์ภายใน */}
              {/* <Box sx={{ display: "flex", mb: 2 }}>
                <Typography
                  sx={{ width: 140, fontWeight: "bold", color: "#333" }}
                >
                  เบอร์ภายใน
                </Typography>
                <Typography
                  sx={{ fontWeight: "normal", color: "#666", flex: 1 }}
                >
                  : {userData.InternalNumber}
                </Typography>
              </Box> */}

              {/* ที่อยู่ */}
              {/* <Box sx={{ display: "flex", mb: 2, alignItems: "flex-start" }}>
                <Typography
                  sx={{ width: 140, fontWeight: "bold", color: "#333" }}
                >
                  ที่อยู่ :
                </Typography>
              </Box>
              <Typography sx={{ fontWeight: "normal", color: "#666", flex: 1 }}>
                {userData.address}
              </Typography> */}
            </Box>
          </Box>
        </Box>

        <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, mb: 5 }}>
          <Button
            variant="contained"
            disableElevation
            onClick={handleEditProfile}
            sx={{
              bgcolor: "#2ca58d",
              color: "#fff",
              fontWeight: 700,
              borderRadius: "16px",
              px: 6,
              py: 1.5,
              boxShadow: "0 4px 20px rgba(44,165,141,0.35)",
              "&:hover": { bgcolor: "#248f7a", boxShadow: "0 6px 24px rgba(44,165,141,0.4)" },
            }}
          >
            อัพเดทประวัติ
          </Button>
          {isOwnerRole && (
            <Button
              component="a"
              href={`${import.meta.env.VITE_HOST || ""}/storage/upload/manual/คู่มือการใช้งาน.pdf`}
              download="คู่มือการใช้งาน.pdf"
              target="_blank"
              rel="noopener noreferrer"
              variant="outlined"
              sx={{
                borderColor: "#2ca58d",
                color: "#2ca58d",
                fontWeight: 600,
                borderRadius: "16px",
                px: 5,
                py: 1.25,
                "&:hover": {
                  borderColor: "#248f7a",
                  bgcolor: "rgba(44,165,141,0.08)",
                },
              }}
            >
              คู่มือการใช้งาน
            </Button>
          )}
        </Box>
      </AppLayout>
    </Box>
  );
};

export default Profile;
