import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Button,
  CircularProgress,
  useTheme,
} from "@mui/material";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileFallback from "../../../assets/icon/profile.png";

import { MainContext, HttpContext, ToolsContext } from "@/context/Context";

const EMPTY = "-";

const guardDataInit = {
  name: EMPTY,
  phone: EMPTY,
  email: EMPTY,
  employeeId: EMPTY,
  startjob: EMPTY,
  assignedCompanyName: EMPTY,
  type: EMPTY,
};

const toDisplay = (v: unknown): string => {
  if (v == null || v === "") return EMPTY;
  return String(v).trim() || EMPTY;
};

const ProfileGuard = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { AddAlert, auth }: any = useContext(MainContext);
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { toDate } = useContext(ToolsContext);

  const [userData, setUserData] = useState(guardDataInit);
  const [avatar, setAvatar] = useState<string>(profileFallback);
  const [loading, setLoading] = useState<boolean>(true);

  const mapUserToView = (user: any) => {
    const startDate = user?.join_date;
    const startjobStr =
      startDate && toDate
        ? (toDate(startDate, 1, "th") ?? EMPTY)
        : EMPTY;
    return {
      name: toDisplay(
        user?.name ??
          [user?.first_name, user?.last_name].filter(Boolean).join(" ")
      ),
      phone: toDisplay(
        user?.phone_number ?? user?.phone ?? user?.tel
      ),
      email: toDisplay(user?.email),
      employeeId: toDisplay(
        user?.employee_code ?? user?.employee_id ?? user?.id
      ),
      startjob: startjobStr,
      assignedCompanyName: toDisplay(
        user?.schedulings?.[0]?.company ??
          user?.assigned_factory?.company_name ??
          user?.company?.name_business ??
          user?.company?.name
      ),
      type: toDisplay(user?.type ?? user?.role),
    };
  };

  useEffect(() => {
    const applyUser = (u: any) => {
      if (!u) return;
      setUserData(mapUserToView(u));
      setAvatar(u?.profile_image || profileFallback);
      setLoading(false);
    };
  
    if (auth?.user) {
      applyUser(auth.user);
      setLoading(false);
      return;
    }

    let isMounted = true;
    (async () => {
      try {
        setLoading(true);
        const res = await Get("me");
        const raw = res?.data?.user ?? res?.data;
        if (!isMounted) return;
        if (raw) applyUser(raw);
      } catch (err) {
        console.error("ProfileGuard: fetch user error", err);
        AddAlert?.(ErrorResponse(err), "error");
        if (isMounted) setLoading(false);
      }
    })();
  
    return () => {
      isMounted = false;
    };
  }, [auth?.user, auth?.user?.profile_image, auth?.user?.name, auth?.user?.phone_number]);

  const handleEditProfile = () => {
    navigate("/mobile/guard/profile/edit");
  };

  return (
    <Box
      sx={{
        bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        minHeight: "100vh",
        overflow: "auto",
      }}
    >
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={false}
        showBottomNav={true}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          position: "relative",
          minHeight: "100%",
          backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        }}
      >
        <Box
          sx={{
            width: "100%",
            maxWidth: 420,
            mx: "auto",
            mt: 3,
            mb: 4,
            px: 2,
            zIndex: 5,
            position: "relative",
          }}
        >
          {loading && (
            <Box
              sx={{
                position: "absolute",
                inset: 0,
                bgcolor: theme.palette.mode === "dark" ? "rgba(0,0,0,0.4)" : "rgba(255,255,255,0.8)",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                zIndex: 10,
                borderRadius: "16px",
              }}
            >
              <CircularProgress sx={{ color: "#2ca58d" }} />
            </Box>
          )}

          <Box
            sx={{
              width: "100%",
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              px: 2.5,
              py: 3,
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              backdropFilter: "blur(8px)",
              boxShadow: theme.palette.mode === "dark" ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
              zIndex: 2,
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{
                fontWeight: 700,
                color: theme.palette.mode === "dark" ? "white" : "#0a2342",
                mb: 3,
                fontSize: "1.1rem",
              }}
            >
              ประวัติส่วนตัว พขร.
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

            <Box sx={{ px: 0.5, py: 0.5 }}>
              {[
                { label: "ชื่อ - นามสกุล", value: userData.name },
                { label: "รหัสพนักงาน", value: userData.employeeId },
                { label: "อีเมล", value: userData.email },
                { label: "วันเริ่มงาน", value: userData.startjob },
                { label: "เบอร์โทรศัพท์", value: userData.phone },
                { label: "ประจำหน่วยงาน", value: userData.assignedCompanyName },
                ...(userData.type !== EMPTY
                  ? [{ label: "ประเภท", value: userData.type }]
                  : []),
              ].map(({ label, value }) => (
                <Box
                  key={label}
                  sx={{
                    display: "flex",
                    alignItems: "flex-start",
                    mb: 2,
                    gap: 0.5,
                    pb: 1.5,
                    borderBottom: "1px solid",
                    borderColor: "rgba(44,165,141,0.08)",
                    "&:last-of-type": { borderBottom: "none", pb: 0 },
                  }}
                >
                  <Typography
                    sx={{
                      width: 140,
                      flexShrink: 0,
                      fontWeight: 700,
                      fontSize: "0.8rem",
                      color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342",
                    }}
                  >
                    {label}
                  </Typography>
                  <Typography
                    component="span"
                    sx={{
                      flex: 1,
                      minWidth: 0,
                      fontWeight: 500,
                      fontSize: "0.85rem",
                      color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342",
                      whiteSpace: "nowrap",
                      overflowX: "auto",
                      display: "block",
                      WebkitOverflowScrolling: "touch",
                    }}
                  >
                    : {value}
                  </Typography>
                </Box>
              ))}
            </Box>
          </Box>
        </Box>

        <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", gap: 2, px: 2, pb: 3 }}>
          <Button
            variant="contained"
            disableElevation
            disabled={loading}
            onClick={handleEditProfile}
            sx={{
              fontWeight: 700,
              borderRadius: "16px",
              px: 5,
              py: 1.5,
              bgcolor: "#2ca58d",
              color: "white",
              boxShadow: "0 4px 20px rgba(44,165,141,0.35)",
              "&:hover": {
                bgcolor: "#248f7a",
                boxShadow: "0 6px 24px rgba(44,165,141,0.4)",
              },
              "&:disabled": {
                bgcolor: "grey.400",
                color: "white",
              },
            }}
          >
            อัพเดทประวัติ
          </Button>
{/*          <Button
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
          </Button>*/}
        </Box>
      </AppLayout>
    </Box>
  );
};

export default ProfileGuard;
