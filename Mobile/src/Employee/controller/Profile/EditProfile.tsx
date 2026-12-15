import { useState, useContext, useEffect } from "react";
import {
  Box,
  Typography,
  Button,
  TextField,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  IconButton,
  InputAdornment,
  CircularProgress,
  useTheme,
} from "@mui/material";
import { useNavigate } from "react-router-dom";
import * as Icon from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";

const EditProfilePage = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { PostForm, Post, Put, Get, Delete: HttpDelete, ErrorResponse } = useContext(HttpContext);
  const { AddAlert, auth, setAuth, updateAuthUser } = useContext(MainContext);

  const isGuard =
    auth?.role === "security guard" ||
    auth?.role === "security_guard";

  // ข้อมูลส่วนตัว
  const [userData, setUserData] = useState({
    name: auth?.user?.name || "",
    email: auth?.user?.email || "",
    phone:
      auth?.user?.phone_number ?? auth?.user?.phone ?? auth?.user?.tel ?? "",
    company: auth?.user?.company?.name_business || "",
  });

  // ข้อมูลรหัสผ่าน
  const [passwordData, setPasswordData] = useState({
    current_password: "",
    new_password: "",
    confirm_password: "",
  });

  // รูป profile
  const [profileImageFile, setProfileImageFile] = useState<File | null>(null);
  const [profileImagePreview, setProfileImagePreview] = useState<string>(
    auth?.user?.profile_image || profileImage
  );

  // Dialog states
  const [openPasswordDialog, setOpenPasswordDialog] = useState(false);
  const [showPasswords, setShowPasswords] = useState({
    current: false,
    new: false,
    confirm: false,
  });

  // Loading state
  const [saving, setSaving] = useState(false);

  // Line connection state
  const [lineConnecting, setLineConnecting] = useState(false);
  const [lineDisconnecting, setLineDisconnecting] = useState(false);
  const lineUserId = auth?.user?.line_user_id;
  const lineDisplayName = auth?.user?.line_display_name;

  // sync ฟอร์มกับ auth.user เมื่อโหลดหรือเปลี่ยน (แก้กรณีเปิดหน้าแล้ว auth ยังไม่โหลด)
  useEffect(() => {
    if (!auth?.user) return;
    setUserData((prev) => ({
      ...prev,
      name: auth.user.name ?? prev.name,
      email: auth.user.email ?? prev.email,
      phone:
        auth.user.phone_number ?? auth.user.phone ?? auth.user.tel ?? prev.phone,
      company:
        auth.user.company?.name_business ??
        auth.user.company?.name ??
        prev.company,
    }));
    if (auth.user.profile_image) {
      setProfileImagePreview(auth.user.profile_image);
    }
  }, [auth?.user]);

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setUserData((prev) => ({ ...prev, [name]: value }));
  };

  const handlePasswordChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setPasswordData((prev) => ({ ...prev, [name]: value }));
  };

  const handleImageChange = (file: File) => {
    setProfileImageFile(file);
    const reader = new FileReader();
    reader.onload = (e) => {
      setProfileImagePreview(e.target?.result as string);
    };
    reader.readAsDataURL(file);
  };

  const togglePasswordVisibility = (field: "current" | "new" | "confirm") => {
    setShowPasswords((prev) => ({
      ...prev,
      [field]: !prev[field],
    }));
  };

  const validatePasswords = () => {
    if (
      !passwordData.current_password &&
      !passwordData.new_password &&
      !passwordData.confirm_password
    ) {
      return true; // ไม่มีการเปลี่ยนรหัสผ่าน
    }

    if (!passwordData.current_password) {
      AddAlert("กรุณากรอกรหัสผ่านเดิม", "warning");
      return false;
    }

    if (!passwordData.new_password) {
      AddAlert("กรุณากรอกรหัสผ่านใหม่", "warning");
      return false;
    }

    if (passwordData.new_password.length < 6) {
      AddAlert("รหัสผ่านใหม่ต้องมีอย่างน้อย 6 ตัวอักษร", "warning");
      return false;
    }

    if (passwordData.new_password !== passwordData.confirm_password) {
      AddAlert("รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน", "warning");
      return false;
    }

    return true;
  };

  const handleChangePassword = async () => {
    if (!passwordData.current_password || !passwordData.new_password) {
      AddAlert("กรุณากรอกรหัสผ่านให้ครบถ้วน", "warning");
      return;
    }

    if (passwordData.new_password.length < 8) {
      AddAlert("รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร", "warning");
      return;
    }

    if (passwordData.new_password !== passwordData.confirm_password) {
      AddAlert("รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน", "warning");
      return;
    }

    setSaving(true);
    try {
      const passwordRes = await Put("password", {
        current_password: passwordData.current_password,
        password: passwordData.new_password,
        password_confirmation: passwordData.confirm_password,
      });
      setPasswordData({
        current_password: "",
        new_password: "",
        confirm_password: "",
      });
      setOpenPasswordDialog(false);
      AddAlert(passwordRes?.data?.message || "เปลี่ยนรหัสผ่านสำเร็จ", "success");
    } catch (passwordError: any) {
      const errorData = passwordError?.response?.data || passwordError?.responseData;
      const errorMsg = errorData?.message || errorData?.errors?.current_password?.[0] || errorData?.errors?.password?.[0] || "เปลี่ยนรหัสผ่านไม่สำเร็จ";
      AddAlert(errorMsg, "error");
    } finally {
      setSaving(false);
    }
  };

  const handleSaveProfile = async () => {
    if (!validatePasswords()) return;

    setSaving(true);
    try {
      if (isGuard) {
        // Guard: POST /api/profile + PUT /api/password (แยกต่างหาก)
        
        // 1. อัปเดตโปรไฟล์ (ชื่อ, เบอร์, รูป)
        let profileRes: any;
        if (profileImageFile) {
          const formData = new FormData();
          if (userData.name) formData.append("name", userData.name);
          if (userData.phone) formData.append("phone_number", userData.phone);
          formData.append("profile", profileImageFile);
          profileRes = await PostForm("profile", formData);
        } else {
          const body: Record<string, string> = {};
          if (userData.name != null && userData.name !== "") body.name = userData.name;
          if (userData.phone != null && userData.phone !== "") body.phone_number = userData.phone;
          profileRes = await Post("profile", body);
        }

        // 2. เปลี่ยนรหัสผ่าน (ถ้ามี)
        let passwordChanged = false;
        if (passwordData.current_password && passwordData.new_password) {
          try {
            const passwordRes = await Put("password", {
              current_password: passwordData.current_password,
              password: passwordData.new_password,
              password_confirmation: passwordData.confirm_password,
            });
            setPasswordData({
              current_password: "",
              new_password: "",
              confirm_password: "",
            });
            passwordChanged = true;
            AddAlert(passwordRes?.data?.message || "เปลี่ยนรหัสผ่านสำเร็จ", "success");
          } catch (passwordError: any) {
            const errorData = passwordError?.response?.data || passwordError?.responseData;
            const errorMsg = errorData?.message || errorData?.errors?.current_password?.[0] || errorData?.errors?.password?.[0] || "เปลี่ยนรหัสผ่านไม่สำเร็จ";
            AddAlert(errorMsg, "error");
            // ไม่ throw error ต่อ เพื่อให้อัปเดตโปรไฟล์ต่อได้
          }
        }

        const updatedUser = profileRes?.data?.user;
        if (updatedUser && updateAuthUser) {
          const baseUrl = import.meta.env.VITE_HOST || "";
          const profileImageUrl = updatedUser.profile
            ? `${baseUrl.replace(/\/$/, "")}/storage/upload/profile/${updatedUser.profile}`
            : updatedUser.profile_image ?? null;
          updateAuthUser({
            ...updatedUser,
            profile_image: profileImageUrl,
            name: updatedUser.name ?? updatedUser.email,
            phone_number: updatedUser.phone_number ?? updatedUser.phone,
          });
          // รีเซ็ตไฟล์รูปหลังอัปโหลดสำเร็จ
          setProfileImageFile(null);
          setProfileImagePreview(profileImageUrl);
          if (!passwordChanged) {
            AddAlert(profileRes?.data?.message || "บันทึกข้อมูลเรียบร้อยแล้ว", "success");
          }
          // เลื่อน navigate ออกไปรอบถัดไป เพื่อให้ state อัปเดตก่อนหน้า Profile โหลด
          setTimeout(() => navigate("/mobile/guard/profile"), 100);
        } else {
          if (!passwordChanged) {
            AddAlert(profileRes?.data?.message || "บันทึกข้อมูลเรียบร้อยแล้ว", "success");
          }
          setTimeout(() => navigate("/mobile/guard/profile"), 0);
        }
      } else {
        // Employee: POST /api/profile + PUT /api/password (เช่นเดียวกับ Guard)
        let profileRes: any;
        if (profileImageFile) {
          const formData = new FormData();
          if (userData.name) formData.append("name", userData.name);
          if (userData.phone) formData.append("phone_number", userData.phone);
          formData.append("profile", profileImageFile);
          profileRes = await PostForm("profile", formData);
        } else {
          const body: Record<string, string> = {};
          if (userData.name != null && userData.name !== "") body.name = userData.name;
          if (userData.phone != null && userData.phone !== "") body.phone_number = userData.phone;
          profileRes = await Post("profile", body);
        }

        let passwordChanged = false;
        if (passwordData.current_password && passwordData.new_password) {
          try {
            const passwordRes = await Put("password", {
              current_password: passwordData.current_password,
              password: passwordData.new_password,
              password_confirmation: passwordData.confirm_password,
            });
            passwordChanged = true;
            AddAlert(passwordRes?.data?.message || "เปลี่ยนรหัสผ่านสำเร็จ", "success");
          } catch (passwordError: any) {
            const errorData = passwordError?.response?.data || passwordError?.responseData;
            const errorMsg =
              errorData?.message ||
              errorData?.errors?.current_password?.[0] ||
              errorData?.errors?.password?.[0] ||
              "เปลี่ยนรหัสผ่านไม่สำเร็จ";
            AddAlert(errorMsg, "error");
          }
        }

        const updatedUser = profileRes?.data?.user;
        if (updatedUser) {
          const baseUrl = import.meta.env.VITE_HOST || "";
          const profileImageUrl = updatedUser.profile
            ? `${baseUrl.replace(/\/$/, "")}/storage/upload/profile/${updatedUser.profile}`
            : updatedUser.profile_image ?? null;
          const mergedUser = {
            ...(auth?.user || {}),
            ...updatedUser,
            profile_image: profileImageUrl,
            phone_number: updatedUser.phone_number ?? updatedUser.phone ?? userData.phone,
          };
          if (updateAuthUser) {
            updateAuthUser(mergedUser);
          } else if (setAuth) {
            setAuth({
              ...(auth || {}),
              status: true,
              role: auth?.role,
              user: mergedUser,
            });
          }
          if (profileImageFile) {
            setProfileImageFile(null);
            setProfileImagePreview(profileImageUrl || profileImagePreview);
          }
        }

        if (!passwordChanged) {
          AddAlert(profileRes?.data?.message || "บันทึกข้อมูลเรียบร้อยแล้ว", "success");
        }
        setPasswordData({
          current_password: "",
          new_password: "",
          confirm_password: "",
        });
        setOpenPasswordDialog(false);
        navigate("/profile");
      }
    } catch (error: any) {
      const data = error?.response?.data || error?.responseData;
      const emailError = data?.errors?.email?.[0];
      const backendMessage = data?.message;

      AddAlert(emailError || backendMessage || error?.message || ErrorResponse(error), "error");
    } finally {
      setSaving(false);
    }
  };

  const handleLineConnect = async () => {
    setLineConnecting(true);
    try {
      const res = await Post("line/connect-token", {});
      if (res?.data?.url) {
        window.open(res.data.url, "_blank");
        AddAlert("กรุณาเชื่อมต่อ LINE ในหน้าต่างที่เปิดขึ้น แล้วกลับมากดรีเฟรชข้อมูล", "info");
      }
    } catch (err: any) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setLineConnecting(false);
    }
  };

  const handleLineDisconnect = async () => {
    if (!window.confirm("คุณต้องการยกเลิกการเชื่อมต่อ LINE หรือไม่?")) return;
    setLineDisconnecting(true);
    try {
      await HttpDelete("line/disconnect", {});
      // อัปเดต auth user
      if (updateAuthUser) {
        updateAuthUser({ ...auth?.user, line_user_id: null, line_display_name: null });
      } else if (setAuth) {
        setAuth({
          ...(auth || {}),
          status: true,
          role: auth?.role,
          user: { ...(auth?.user || {}), line_user_id: null, line_display_name: null },
        });
      }
      AddAlert("ยกเลิกการเชื่อมต่อ LINE สำเร็จ", "success");
    } catch (err: any) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setLineDisconnecting(false);
    }
  };

  const handleRefreshUser = async () => {
    try {
      const res = await Get("me");
      if (res?.data?.user) {
        const u = res.data.user;
        if (updateAuthUser) {
          updateAuthUser(u);
        } else if (setAuth) {
          setAuth({ ...(auth || {}), status: true, role: auth?.role, user: u });
        }
        AddAlert("รีเฟรชข้อมูลสำเร็จ", "success");
      }
    } catch (err: any) {
      AddAlert(ErrorResponse(err), "error");
    }
  };

  const resetPasswordDialog = () => {
    setPasswordData({
      current_password: "",
      new_password: "",
      confirm_password: "",
    });
    setShowPasswords({
      current: false,
      new: false,
      confirm: false,
    });
  };

  const inputSx = {
    ".MuiOutlinedInput-root": {
      borderRadius: "12px",
      bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
      "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
    },
    ".MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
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
        showSetting={true}
        showBottomNav={true}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          position: "relative",
          minHeight: "100%",
          backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
        }}
      >
        <Box sx={{ width: "100%", maxWidth: 420, mx: "auto", px: 2, pt: 2, pb: 4 }}>
          {/* Title */}
          <Typography
            variant="h6"
            align="center"
            sx={{
              fontWeight: 700,
              color: theme.palette.mode === "dark" ? "white" : "#0a2342",
              mb: 2,
              fontSize: "1.1rem",
            }}
          >
            แก้ไขประวัติส่วนตัว
          </Typography>

          {/* Avatar */}
          <Box sx={{ display: "flex", justifyContent: "center", mb: 3 }}>
            <ProfileComponent
              profileImage={profileImagePreview}
              showName={false}
              centerLayout={true}
              onImageChange={handleImageChange}
              showEdit={true}
              avatarSize="100px"
              statusColor="#2ca58d"
              containerSx={{
                "& .MuiAvatar-root": {
                  border: "3px solid",
                  borderColor: "rgba(44,165,141,0.4)",
                  boxShadow: "0 4px 12px rgba(44,165,141,0.2)",
                },
              }}
            />
          </Box>

          {/* Form */}
          <Box
            component="form"
            sx={{
              width: "100%",
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              px: 2,
              py: 2.5,
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.4)" : "white",
              boxShadow: theme.palette.mode === "dark" ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
            }}
          >
            {/* ชื่อ - นามสกุล */}
            <Box sx={{ mb: 2, display: "flex", alignItems: "center", gap: 1 }}>
              <Typography
                sx={{
                  width: 130,
                  flexShrink: 0,
                  fontWeight: 700,
                  fontSize: "0.875rem",
                  color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342",
                }}
              >
                ชื่อ - นามสกุล
              </Typography>
              <TextField
                fullWidth
                size="small"
                name="name"
                value={userData.name}
                onChange={handleChange}
                sx={inputSx}
              />
            </Box>

            {/* เบอร์โทรศัพท์ */}
            <Box sx={{ mb: 2, display: "flex", alignItems: "center", gap: 1 }}>
              <Typography
                sx={{
                  width: 130,
                  flexShrink: 0,
                  fontWeight: 700,
                  fontSize: "0.875rem",
                  color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342",
                }}
              >
                เบอร์โทรศัพท์
              </Typography>
              <TextField
                fullWidth
                size="small"
                name="phone"
                value={userData.phone}
                onChange={handleChange}
                sx={inputSx}
              />
            </Box>

            {/* อีเมล */}
            <Box sx={{ mb: 2, display: "flex", alignItems: "center", gap: 1 }}>
              <Typography
                sx={{
                  width: 130,
                  flexShrink: 0,
                  fontWeight: 700,
                  fontSize: "0.875rem",
                  color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342",
                }}
              >
                อีเมล
              </Typography>
              <TextField
                fullWidth
                size="small"
                name="email"
                type="email"
                disabled
                value={userData.email}
                onChange={handleChange}
                sx={inputSx}
              />
            </Box>

          
          {/* ชื่อโรงงาน */}
          {/* <Box sx={{ mb: 2, display: "flex", alignItems: "center" }}>
            <Typography
              sx={{ width: 120, fontWeight: "bold", color: "text.primary", pr: 1 }}
            >
              ชื่อโรงงาน
            </Typography>
            <TextField
              fullWidth
              size="small"
              name="company"
              value={userData.company}
              onChange={handleChange}
              disabled
              sx={{
                ".MuiOutlinedInput-root": {
                  borderRadius: 3,
                  bgcolor: theme.palette.background.paper,
                  "& fieldset": { borderColor: "divider" },
                },
              }}
            />
          </Box> */}

            {/* LINE Connection */}
            <Box
              sx={{
                mb: 3,
                p: 2,
                borderRadius: "16px",
                border: "1px solid",
                borderColor: lineUserId ? "rgba(44,165,141,0.4)" : "rgba(44,165,141,0.2)",
                bgcolor: lineUserId ? "rgba(44,165,141,0.08)" : theme.palette.mode === "dark" ? "rgba(10,35,66,0.3)" : "rgba(44,165,141,0.04)",
              }}
            >
              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 1.5 }}>
                <Box
                  sx={{
                    width: 28,
                    height: 28,
                    borderRadius: "50%",
                    bgcolor: "#00B900",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    flexShrink: 0,
                  }}
                >
                  <Typography sx={{ color: "#fff", fontWeight: "bold", fontSize: 14 }}>L</Typography>
                </Box>
                <Typography sx={{ fontWeight: 700, fontSize: 14, color: theme.palette.mode === "dark" ? "white" : "#0a2342" }}>
                  บัญชี LINE
                </Typography>
              </Box>

              {lineUserId ? (
                <Box>
                  <Box
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      gap: 1,
                      mb: 1.5,
                      p: 1.25,
                      bgcolor: "rgba(44,165,141,0.12)",
                      borderRadius: "12px",
                    }}
                  >
                    <Icon.CheckCircle sx={{ color: "#2ca58d", fontSize: 20 }} />
                    <Box>
                      <Typography sx={{ fontSize: 13, fontWeight: 600, color: theme.palette.mode === "dark" ? "#2ca58d" : "#0d9488" }}>
                        เชื่อมต่อแล้ว
                      </Typography>
                      {lineDisplayName && (
                        <Typography sx={{ fontSize: 12, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342" }}>
                          {lineDisplayName}
                        </Typography>
                      )}
                    </Box>
                  </Box>
                  <Button
                    variant="outlined"
                    size="small"
                    fullWidth
                    disabled={lineDisconnecting}
                    onClick={handleLineDisconnect}
                    startIcon={
                      lineDisconnecting ? (
                        <CircularProgress size={16} color="inherit" />
                      ) : (
                        <Icon.LinkOff />
                      )
                    }
                    sx={{
                      textTransform: "none",
                      borderRadius: "12px",
                      borderColor: "error.main",
                      color: "error.main",
                      "&:hover": { borderColor: "error.dark", bgcolor: "rgba(239,68,68,0.06)" },
                    }}
                  >
                    {lineDisconnecting ? "กำลังยกเลิก..." : "ยกเลิกการเชื่อมต่อ"}
                  </Button>
                </Box>
              ) : (
                <Box>
                  <Typography sx={{ fontSize: 12, mb: 1.5, color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.7)" : "#0a2342" }}>
                    เชื่อมต่อบัญชี LINE เพื่อรับการแจ้งเตือนผ่าน LINE
                  </Typography>
                  <Box sx={{ display: "flex", gap: 1 }}>
                    <Button
                      variant="contained"
                      size="small"
                      fullWidth
                      disabled={lineConnecting}
                      onClick={handleLineConnect}
                      startIcon={
                        lineConnecting ? (
                          <CircularProgress size={16} color="inherit" />
                        ) : null
                      }
                      sx={{
                        textTransform: "none",
                        borderRadius: "12px",
                        bgcolor: "#00B900",
                        "&:hover": { bgcolor: "#009900" },
                      }}
                    >
                      {lineConnecting ? "กำลังเชื่อมต่อ..." : "เชื่อมต่อ LINE"}
                    </Button>
                    <Button
                      variant="outlined"
                      size="small"
                      onClick={handleRefreshUser}
                      sx={{
                        textTransform: "none",
                        borderRadius: "12px",
                        minWidth: "auto",
                        px: 2,
                        borderColor: "rgba(44,165,141,0.5)",
                        color: "#2ca58d",
                        "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
                      }}
                    >
                      <Icon.Refresh sx={{ fontSize: 20 }} />
                    </Button>
                  </Box>
                </Box>
              )}
            </Box>

            {/* ปุ่มเปลี่ยนรหัสผ่าน */}
            <Box sx={{ display: "flex", justifyContent: "center", mb: 3 }}>
              <Button
                variant="outlined"
                onClick={() => {
                  resetPasswordDialog();
                  setOpenPasswordDialog(true);
                }}
                startIcon={<Icon.Lock />}
                sx={{
                  textTransform: "none",
                  borderRadius: "16px",
                  borderColor: "rgba(44,165,141,0.5)",
                  color: "#2ca58d",
                  fontWeight: 600,
                  "&:hover": {
                    borderColor: "#2ca58d",
                    bgcolor: "rgba(44,165,141,0.08)",
                  },
                }}
              >
                เปลี่ยนรหัสผ่าน
              </Button>
            </Box>

            {/* Save Button */}
            <Box sx={{ display: "flex", justifyContent: "center", mt: 3 }}>
              <Button
                variant="contained"
                disableElevation
                disabled={saving}
                onClick={handleSaveProfile}
                startIcon={saving ? <CircularProgress size={20} color="inherit" /> : null}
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
                {saving ? "กำลังบันทึก..." : "บันทึกข้อมูล"}
              </Button>
            </Box>
          </Box>
        </Box>

        {/* Password Change Dialog */}
        <Dialog
          open={openPasswordDialog}
          onClose={() => setOpenPasswordDialog(false)}
          maxWidth="sm"
          fullWidth
          disableRestoreFocus
          PaperProps={{
            sx: {
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              overflow: "hidden",
              bgcolor: theme.palette.mode === "dark" ? "rgba(10,35,66,0.95)" : "#ffffff",
            },
          }}
        >
          <DialogTitle
            sx={{
              textAlign: "center",
              fontWeight: 700,
              color: theme.palette.mode === "dark" ? "white" : "#0a2342",
              pt: 2.5,
            }}
          >
            เปลี่ยนรหัสผ่าน
          </DialogTitle>

          <DialogContent sx={{ py: 2, bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8" }}>
            {/* รหัสผ่านเดิม */}
            <TextField
              fullWidth
              margin="normal"
              label="รหัสผ่านเดิม"
              type={showPasswords.current ? "text" : "password"}
              name="current_password"
              value={passwordData.current_password}
              onChange={handlePasswordChange}
              sx={{ mb: 2, ...inputSx }}
              InputProps={{
                endAdornment: (
                  <InputAdornment position="end">
                    <IconButton
                      onClick={() => togglePasswordVisibility("current")}
                      edge="end"
                      sx={{
                        "&:focus": { outline: "none" },
                        "&:hover": { backgroundColor: "transparent" },
                        "&.Mui-focusVisible": {
                          backgroundColor: "transparent",
                        },
                      }}
                    >
                      {showPasswords.current ? (
                        <Icon.VisibilityOff />
                      ) : (
                        <Icon.Visibility />
                      )}
                    </IconButton>
                  </InputAdornment>
                ),
              }}
            />

            {/* รหัสผ่านใหม่ */}
            <TextField
              fullWidth
              label="รหัสผ่านใหม่"
              type={showPasswords.new ? "text" : "password"}
              name="new_password"
              value={passwordData.new_password}
              onChange={handlePasswordChange}
              sx={{ mb: 2, ...inputSx }}
              InputProps={{
                endAdornment: (
                  <InputAdornment position="end">
                    <IconButton
                      onClick={() => togglePasswordVisibility("new")}
                      edge="end"
                      sx={{
                        "&:focus": { outline: "none" },
                        "&:hover": { backgroundColor: "transparent" },
                        "&.Mui-focusVisible": {
                          backgroundColor: "transparent",
                        },
                      }}
                    >
                      {showPasswords.new ? (
                        <Icon.VisibilityOff />
                      ) : (
                        <Icon.Visibility />
                      )}
                    </IconButton>
                  </InputAdornment>
                ),
              }}
            />

            {/* ยืนยันรหัสผ่านใหม่ */}
            <TextField
              fullWidth
              label="ยืนยันรหัสผ่านใหม่"
              type={showPasswords.confirm ? "text" : "password"}
              name="confirm_password"
              value={passwordData.confirm_password}
              onChange={handlePasswordChange}
              sx={inputSx}
              InputProps={{
                endAdornment: (
                  <InputAdornment position="end">
                    <IconButton
                      onClick={() => togglePasswordVisibility("confirm")}
                      edge="end"
                      sx={{
                        "&:focus": { outline: "none" },
                        "&:hover": { backgroundColor: "transparent" },
                        "&.Mui-focusVisible": {
                          backgroundColor: "transparent",
                        },
                      }}
                    >
                      {showPasswords.confirm ? (
                        <Icon.VisibilityOff />
                      ) : (
                        <Icon.Visibility />
                      )}
                    </IconButton>
                  </InputAdornment>
                ),
              }}
            />
          </DialogContent>

          <DialogActions sx={{ px: 3, pb: 3, gap: 1, bgcolor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8" }}>
            <Button
              onClick={() => {
                setOpenPasswordDialog(false);
                setPasswordData({
                  current_password: "",
                  new_password: "",
                  confirm_password: "",
                });
              }}
              sx={{
                color: theme.palette.mode === "dark" ? "rgba(255,255,255,0.8)" : "#0a2342",
                fontWeight: 600,
                borderRadius: "12px",
              }}
              disabled={saving}
            >
              ยกเลิก
            </Button>
            <Button
              onClick={handleChangePassword}
              variant="contained"
              disabled={saving}
              sx={{
                borderRadius: "12px",
                bgcolor: "#2ca58d",
                fontWeight: 600,
                "&:hover": { bgcolor: "#248f7a" },
                "&:disabled": { bgcolor: "grey.400", color: "white" },
              }}
            >
              {saving ? "กำลังบันทึก..." : "ตกลง"}
            </Button>
          </DialogActions>
        </Dialog>
      </AppLayout>
    </Box>
  );
};

export default EditProfilePage;
