import {
  Box,
  CircularProgress,
  Stack,
  Typography,
  Divider,
  Card,
  Button,
  useTheme,
  Chip,
  TextField,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  IconButton,
  InputAdornment,
} from "@mui/material";
import * as MuiIcon from "@mui/icons-material";
import { 
  Person, 
  Business, 
  LocationOn, 
  Description,
  HistoryEdu,
  Badge,
  MapsHomeWork,
  OpenInNew
} from "@mui/icons-material";
import { useContext, useEffect, useState, useCallback, type ChangeEvent } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import defaultProfileImg from "@/assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { getLaravelPublicBaseUrl } from "@/utils/laravelPublicBaseUrl";

interface ClientLocationRow {
  id: number;
  site_name?: string;
  location?: string;
  site_instruction?: string;
  latitude?: number | null;
  longitude?: number | null;
}

interface ClientRow {
  client_id?: string;
  address?: string;
  tax_id?: string;
  contract_start_date?: string;
  contract_end_date?: string;
  contract_status?: string;
  contract_notes?: string;
  location?: ClientLocationRow[];
  parameter_zone?: { id: number; name?: string } | null;
}

interface ClientPortalContractItem {
  id: number;
  type?: string;
  contract_no?: string;
  contract_date?: string;
  contract_start_date?: string;
  contract_end_date?: string;
  employer_site_label?: string;
  status?: string;
  has_html: boolean;
  html?: string | null;
  print_url?: string | null;
}

interface ProfilePayload {
  user: {
    id: number;
    name?: string;
    email?: string;
    phone_number?: string;
    profile_image?: string | null;
  };
  client: ClientRow | null;
  contracts?: ClientPortalContractItem[];
  contract: ClientPortalContractItem | null;
}

const ClientProfile = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, Post, PostForm, Put, ErrorResponse } = useContext(HttpContext);
  const { AddAlert, updateAuthUser } = useContext(MainContext) as {
    AddAlert: (msg: string, variant?: string) => void;
    updateAuthUser?: (f: Record<string, unknown>) => void;
  };
  const {
    labelColor,
    secondaryColor,
    pageBg,
    accentTeal,
  } = useEmployeePortalTheme();
  
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<ProfilePayload | null>(null);

  const [userData, setUserData] = useState({ name: "", email: "", phone: "" });
  const [passwordData, setPasswordData] = useState({
    current_password: "",
    new_password: "",
    confirm_password: "",
  });
  const [profileImageFile, setProfileImageFile] = useState<File | null>(null);
  const [profileImagePreview, setProfileImagePreview] = useState<string>(defaultProfileImg);
  const [openPasswordDialog, setOpenPasswordDialog] = useState(false);
  const [showPasswords, setShowPasswords] = useState({
    current: false,
    new: false,
    confirm: false,
  });
  const [saving, setSaving] = useState(false);

  const refreshProfile = useCallback(async () => {
    try {
      const res = await Get("client-portal/profile");
      const payload = res?.data?.data as ProfilePayload | undefined;
      if (res?.data?.status === "success" && payload) {
        setData(payload);
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
    }
  }, [Get, AddAlert, ErrorResponse]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        const res = await Get("client-portal/profile");
        const payload = res?.data?.data as ProfilePayload | undefined;
        if (!cancelled) {
          if (res?.data?.status === "success" && payload) {
            setData(payload);
          } else {
            AddAlert(res?.data?.message || "โหลดข้อมูลไม่สำเร็จ", "error");
          }
        }
      } catch (e) {
        if (!cancelled) AddAlert(ErrorResponse(e), "error");
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [Get, ErrorResponse, AddAlert]);

  useEffect(() => {
    if (!data?.user) return;
    setUserData({
      name: data.user.name || "",
      email: data.user.email || "",
      phone: data.user.phone_number || "",
    });
    if (data.user.profile_image) {
      setProfileImagePreview(data.user.profile_image);
    } else {
      setProfileImagePreview(defaultProfileImg);
    }
    setProfileImageFile(null);
  }, [data]);

  const handleUserFieldChange = (e: ChangeEvent<HTMLInputElement>) => {
    const { name, value } = e.target;
    setUserData((prev) => ({ ...prev, [name]: value }));
  };

  const handlePasswordFieldChange = (e: ChangeEvent<HTMLInputElement>) => {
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
    setShowPasswords((prev) => ({ ...prev, [field]: !prev[field] }));
  };

  const resetPasswordDialog = () => {
    setPasswordData({
      current_password: "",
      new_password: "",
      confirm_password: "",
    });
    setShowPasswords({ current: false, new: false, confirm: false });
  };

  const validatePasswords = () => {
    if (
      !passwordData.current_password &&
      !passwordData.new_password &&
      !passwordData.confirm_password
    ) {
      return true;
    }
    if (!passwordData.current_password) {
      AddAlert("กรุณากรอกรหัสผ่านเดิม", "warning");
      return false;
    }
    if (!passwordData.new_password) {
      AddAlert("กรุณากรอกรหัสผ่านใหม่", "warning");
      return false;
    }
    if (passwordData.new_password.length < 8) {
      AddAlert("รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร", "warning");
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
      const errorMsg =
        errorData?.message ||
        errorData?.errors?.current_password?.[0] ||
        errorData?.errors?.password?.[0] ||
        "เปลี่ยนรหัสผ่านไม่สำเร็จ";
      AddAlert(errorMsg, "error");
    } finally {
      setSaving(false);
    }
  };

  const handleSaveProfile = async () => {
    if (!validatePasswords()) return;
    setSaving(true);
    try {
      let profileRes: { data?: { user?: any; message?: string } } | undefined;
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
          setPasswordData({
            current_password: "",
            new_password: "",
            confirm_password: "",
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
      if (updatedUser && updateAuthUser) {
        const baseUrl = getLaravelPublicBaseUrl();
        const profileImageUrl = updatedUser.profile
          ? `${baseUrl}/storage/upload/profile/${updatedUser.profile}`
          : updatedUser.profile_image ?? null;
        updateAuthUser({
          ...updatedUser,
          profile_image: profileImageUrl,
          name: updatedUser.name ?? updatedUser.email,
          phone_number: updatedUser.phone_number ?? updatedUser.phone,
        });
        setProfileImageFile(null);
        setProfileImagePreview(profileImageUrl || defaultProfileImg);
        if (!passwordChanged) {
          AddAlert(profileRes?.data?.message || "บันทึกข้อมูลเรียบร้อยแล้ว", "success");
        }
      } else {
        if (!passwordChanged) {
          AddAlert(profileRes?.data?.message || "บันทึกข้อมูลเรียบร้อยแล้ว", "success");
        }
      }
      await refreshProfile();
    } catch (error: any) {
      const err = error?.response?.data || error?.responseData;
      AddAlert(err?.message || err?.errors?.name?.[0] || ErrorResponse(error), "error");
    } finally {
      setSaving(false);
    }
  };

  const inputSx = {
    ".MuiOutlinedInput-root": {
      borderRadius: "12px",
      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
      "& fieldset": { borderColor: "rgba(14, 165, 233, 0.25)" },
      "&:hover fieldset": { borderColor: "rgba(14, 165, 233, 0.5)" },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#0ea5e9" },
    },
    ".MuiInputLabel-root.Mui-focused": { color: "#0ea5e9" },
  };

  const client = data?.client;
  const locations = client?.location ?? [];

  const profileContracts: ClientPortalContractItem[] =
    data?.contracts && data.contracts.length > 0
      ? data.contracts
      : data?.contract
        ? [data.contract]
        : [];

  const premiumCardSx = {
    borderRadius: "16px",
    border: "1px solid",
    borderColor: "rgba(44,165,141,0.2)",
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.04)",
    overflow: "hidden"
  };

  const sectionHeaderSx = {
    p: 2.5,
    borderBottom: "1px solid",
    borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)",
    bgcolor: isDark ? "rgba(255,255,255,0.02)" : "rgba(0,0,0,0.01)",
    display: "flex",
    alignItems: "center",
    gap: 1.5
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_HOME_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        
        {/* Header Section */}
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(14, 165, 233, 0.15)", // Sky blue theme for profile
              color: "#0ea5e9",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(14, 165, 233, 0.15)",
            }}
          >
            <Person sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              โปรไฟล์และสัญญา
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              ข้อมูลส่วนตัว ข้อมูลธุรกิจ และเอกสารสัญญา
            </Typography>
          </Box>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : !data ? (
          <Box sx={{ textAlign: "center", py: 6 }}>
            <Typography sx={{ color: secondaryColor }}>ไม่พบข้อมูลโปรไฟล์</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            
            {/* User Profile Card — แก้ไขรูป ชื่อ เบอร์ รหัสผ่าน */}
            <Card elevation={0} sx={premiumCardSx}>
              <Box sx={sectionHeaderSx}>
                <Person sx={{ color: "#0ea5e9", fontSize: 24 }} />
                <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                  บัญชีผู้ใช้
                </Typography>
              </Box>
              <Box sx={{ px: 2.5, pb: 1.5, display: "flex", justifyContent: "center" }}>
                <ProfileComponent
                  profileImage={profileImagePreview}
                  showName={false}
                  centerLayout
                  onImageChange={handleImageChange}
                  showEdit
                  avatarSize="100px"
                  statusColor="#0ea5e9"
                  containerSx={{
                    "& .MuiAvatar-root": {
                      border: "3px solid",
                      borderColor: "rgba(14, 165, 233, 0.4)",
                      boxShadow: "0 4px 12px rgba(14, 165, 233, 0.2)",
                    },
                  }}
                />
              </Box>
              <Box sx={{ p: 2.5, pt: 0 }}>
                <Stack spacing={1.5}>
                  <Box sx={{ display: "flex", alignItems: "center", flexWrap: "wrap", gap: 1 }}>
                    <Chip
                      label="ผู้ติดต่อหลัก"
                      size="small"
                      sx={{
                        height: 20,
                        fontSize: "0.65rem",
                        fontWeight: 700,
                        bgcolor: "rgba(14, 165, 233, 0.1)",
                        color: isDark ? "#7dd3fc" : "#0284c7",
                      }}
                    />
                  </Box>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                    <Typography sx={{ width: 100, flexShrink: 0, fontWeight: 700, fontSize: "0.875rem", color: labelColor }}>
                      ชื่อ
                    </Typography>
                    <TextField
                      fullWidth
                      size="small"
                      name="name"
                      value={userData.name}
                      onChange={handleUserFieldChange}
                      sx={inputSx}
                    />
                  </Box>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                    <Typography sx={{ width: 100, flexShrink: 0, fontWeight: 700, fontSize: "0.875rem", color: labelColor }}>
                      เบอร์โทร
                    </Typography>
                    <TextField
                      fullWidth
                      size="small"
                      name="phone"
                      value={userData.phone}
                      onChange={handleUserFieldChange}
                      sx={inputSx}
                    />
                  </Box>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                    <Typography sx={{ width: 100, flexShrink: 0, fontWeight: 700, fontSize: "0.875rem", color: labelColor }}>
                      อีเมล
                    </Typography>
                    <TextField
                      fullWidth
                      size="small"
                      name="email"
                      type="email"
                      disabled
                      value={userData.email}
                      sx={inputSx}
                    />
                  </Box>
                </Stack>
                <Box sx={{ display: "flex", justifyContent: "center", mt: 2, mb: 1.5, flexDirection: "column", gap: 1.5, alignItems: "center" }}>
                  <Button
                    variant="outlined"
                    onClick={() => {
                      resetPasswordDialog();
                      setOpenPasswordDialog(true);
                    }}
                    startIcon={<MuiIcon.Lock />}
                    sx={{
                      textTransform: "none",
                      borderRadius: "16px",
                      borderColor: "rgba(14, 165, 233, 0.5)",
                      color: "#0ea5e9",
                      fontWeight: 600,
                      "&:hover": {
                        borderColor: "#0ea5e9",
                        bgcolor: "rgba(14, 165, 233, 0.08)",
                      },
                    }}
                  >
                    เปลี่ยนรหัสผ่าน
                  </Button>
                  <Button
                    variant="contained"
                    disableElevation
                    disabled={saving}
                    onClick={handleSaveProfile}
                    startIcon={saving ? <CircularProgress size={20} color="inherit" /> : null}
                    sx={{
                      fontWeight: 700,
                      borderRadius: "16px",
                      px: 4,
                      py: 1.25,
                      bgcolor: "#0ea5e9",
                      color: "white",
                      boxShadow: "0 4px 20px rgba(14, 165, 233, 0.35)",
                      "&:hover": { bgcolor: "#0284c7" },
                      "&:disabled": { bgcolor: "grey.400", color: "white" },
                    }}
                  >
                    {saving ? "กำลังบันทึก..." : "บันทึกข้อมูล"}
                  </Button>
                </Box>
              </Box>
            </Card>

            {/* Business Info Card */}
            {client && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={sectionHeaderSx}>
                  <Business sx={{ color: accentTeal, fontSize: 24 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    ข้อมูลธุรกิจ
                  </Typography>
                </Box>
                <Box sx={{ p: 2.5 }}>
                  <Stack spacing={2}>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, display: "flex", alignItems: "center", gap: 0.5 }}>
                        <Badge sx={{ fontSize: 14 }} /> รหัสลูกค้า
                      </Typography>
                      <Typography variant="body2" fontWeight={700} sx={{ color: labelColor, mt: 0.25, fontFamily: "monospace", fontSize: "1rem" }}>
                        {client.client_id ?? "-"}
                      </Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600, display: "flex", alignItems: "center", gap: 0.5 }}>
                        <LocationOn sx={{ fontSize: 14 }} /> ที่อยู่
                      </Typography>
                      <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, lineHeight: 1.5 }}>
                        {client.address ?? "-"}
                      </Typography>
                    </Box>
                    {client.tax_id && (
                      <Box>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          เลขประจำตัวผู้เสียภาษี
                        </Typography>
                        <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, fontFamily: "monospace" }}>
                          {client.tax_id}
                        </Typography>
                      </Box>
                    )}
                    
                    <Divider sx={{ borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />
                    
                    <Box sx={{ display: "flex", gap: 2 }}>
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          ระยะเวลาสัญญา
                        </Typography>
                        <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, fontSize: "0.8rem" }}>
                          {client.contract_start_date ?? "-"} 
                          <br />ถึง {client.contract_end_date ?? "-"}
                        </Typography>
                      </Box>
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          สถานะสัญญา
                        </Typography>
                        <Box mt={0.5}>
                          <Chip 
                            label={client.contract_status ?? "-"} 
                            size="small" 
                            sx={{ height: 24, fontSize: "0.7rem", fontWeight: 700, bgcolor: "rgba(16,185,129,0.1)", color: isDark ? "#6ee7b7" : "#059669" }} 
                          />
                        </Box>
                      </Box>
                    </Box>

                    {client.contract_notes && (
                      <Box sx={{ bgcolor: isDark ? "rgba(255,255,255,0.02)" : "rgba(0,0,0,0.02)", p: 1.5, borderRadius: "8px" }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          หมายเหตุสัญญา
                        </Typography>
                        <Typography variant="body2" sx={{ color: labelColor, mt: 0.25 }}>
                          {client.contract_notes}
                        </Typography>
                      </Box>
                    )}
                    {client.parameter_zone?.name && (
                      <Box>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          โซนพื้นที่
                        </Typography>
                        <Typography variant="body2" sx={{ color: labelColor, mt: 0.25 }}>
                          {client.parameter_zone.name}
                        </Typography>
                      </Box>
                    )}
                  </Stack>
                </Box>
              </Card>
            )}

            {/* Locations Card */}
            {locations.length > 0 && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={sectionHeaderSx}>
                  <MapsHomeWork sx={{ color: accentTeal, fontSize: 24 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    สาขา / ไซต์งาน ({locations.length})
                  </Typography>
                </Box>
                <Box sx={{ p: 2.5 }}>
                  <Stack spacing={2.5}>
                    {locations.map((loc, idx) => (
                      <Box key={loc.id}>
                        {idx > 0 && <Divider sx={{ mb: 2, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />}
                        <Box sx={{ display: "flex", gap: 1.5, alignItems: "flex-start" }}>
                          <LocationOn sx={{ color: "text.secondary", fontSize: 20, mt: 0.25 }} />
                          <Box sx={{ flex: 1 }}>
                            <Typography fontWeight={700} sx={{ color: labelColor }}>
                              {loc.site_name || "ไซต์"}
                            </Typography>
                            <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5, lineHeight: 1.5 }}>
                              {loc.location}
                            </Typography>
                            {loc.site_instruction && (
                              <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mt: 1, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.03)", p: 1, borderRadius: 1 }}>
                                พิกัดอ้างอิง: {loc.site_instruction}
                              </Typography>
                            )}
                          </Box>
                        </Box>
                      </Box>
                    ))}
                  </Stack>
                </Box>
              </Card>
            )}

            {/* Contracts Card */}
            {profileContracts.length > 0 && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={sectionHeaderSx}>
                  <Description sx={{ color: accentTeal, fontSize: 24 }} />
                  <Box>
                    <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor, lineHeight: 1.2 }}>
                      เอกสารสัญญา
                    </Typography>
                    {profileContracts.length > 1 && (
                      <Typography variant="caption" sx={{ color: secondaryColor }}>
                        ทั้งหมด {profileContracts.length} ฉบับ
                      </Typography>
                    )}
                  </Box>
                </Box>
                <Box sx={{ p: 2.5 }}>
                  <Stack spacing={3}>
                    {profileContracts.map((c, idx) => (
                      <Box key={c.id}>
                        {idx > 0 && <Divider sx={{ mb: 2.5, borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)" }} />}
                        
                        <Box sx={{ display: "flex", gap: 1.5, alignItems: "flex-start" }}>
                          <HistoryEdu sx={{ color: accentTeal, fontSize: 20, mt: 0.25 }} />
                          <Box sx={{ flex: 1 }}>
                            {c.type === "security_employment" && (
                              <Chip 
                                label={`สัญญาว่าจ้างรักษาความปลอดภัย ${profileContracts.length > 1 ? `(#${idx + 1})` : ""}`} 
                                size="small" 
                                sx={{ mb: 1, height: 20, fontSize: "0.65rem", fontWeight: 700, bgcolor: "rgba(44,165,141,0.1)", color: isDark ? "#5eead4" : "#0d9488" }} 
                              />
                            )}
                            
                            {c.contract_no && (
                              <Typography variant="subtitle2" sx={{ color: labelColor, fontWeight: 800, fontFamily: "monospace", fontSize: "1rem" }}>
                                {c.contract_no}
                              </Typography>
                            )}
                            
                            <Stack spacing={0.5} sx={{ mt: 1 }}>
                              {c.contract_date && (
                                <Typography variant="body2" sx={{ color: secondaryColor }}>
                                  <b style={{fontWeight:600}}>ลงวันที่:</b> {c.contract_date}
                                </Typography>
                              )}
                              {(c.contract_start_date || c.contract_end_date) && (
                                <Typography variant="body2" sx={{ color: secondaryColor }}>
                                  <b style={{fontWeight:600}}>ระยะสัญญา:</b> {c.contract_start_date ?? "-"} ถึง {c.contract_end_date ?? "-"}
                                </Typography>
                              )}
                              {c.employer_site_label && (
                                <Typography variant="body2" sx={{ color: secondaryColor }}>
                                  <b style={{fontWeight:600}}>ไซต์งาน:</b> {c.employer_site_label}
                                </Typography>
                              )}
                            </Stack>

                            {/* Actions / Viewer */}
                            {c.print_url ? (
                              <Button
                                variant="outlined"
                                href={c.print_url}
                                target="_blank"
                                rel="noopener noreferrer"
                                startIcon={<OpenInNew />}
                                sx={{ 
                                  mt: 2, 
                                  borderRadius: "10px", 
                                  borderColor: "rgba(44,165,141,0.5)",
                                  color: accentTeal,
                                  fontWeight: 700,
                                  "&:hover": {
                                    bgcolor: "rgba(44,165,141,0.05)",
                                    borderColor: accentTeal,
                                  }
                                }}
                              >
                                เปิดหน้าสัญญา (PDF)
                              </Button>
                            ) : null}

                            {c.has_html && c.html ? (
                              <Box
                                sx={{
                                  mt: 2,
                                  maxHeight: 320,
                                  overflow: "auto",
                                  border: "1px solid",
                                  borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)",
                                  borderRadius: "12px",
                                  p: 2,
                                  bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.5)",
                                  "&::-webkit-scrollbar": { width: "6px" },
                                  "&::-webkit-scrollbar-thumb": { backgroundColor: "rgba(128,128,128,0.3)", borderRadius: "10px" }
                                }}
                              >
                                <div dangerouslySetInnerHTML={{ __html: c.html }} />
                              </Box>
                            ) : (
                              !c.print_url && c.type === "security_employment" && (
                                <Typography variant="caption" sx={{ color: "error.main", mt: 1, display: "block" }}>
                                  ยังไม่มีลิงก์หรือเนื้อหาสัญญาแบบอิเล็กทรอนิกส์
                                </Typography>
                              )
                            )}
                          </Box>
                        </Box>
                      </Box>
                    ))}
                  </Stack>
                </Box>
              </Card>
            )}
            
          </Stack>
        )}
      </Box>

      <Dialog
        open={openPasswordDialog}
        onClose={() => {
          setOpenPasswordDialog(false);
          setPasswordData({ current_password: "", new_password: "", confirm_password: "" });
        }}
        maxWidth="sm"
        fullWidth
        disableRestoreFocus
        PaperProps={{
          sx: {
            borderRadius: "16px",
            border: "1px solid",
            borderColor: "rgba(14, 165, 233, 0.2)",
            overflow: "hidden",
            bgcolor: isDark ? "rgba(10,35,66,0.95)" : "#ffffff",
          },
        }}
      >
        <DialogTitle
          sx={{
            textAlign: "center",
            fontWeight: 700,
            color: isDark ? "white" : "#0a2342",
            pt: 2.5,
          }}
        >
          เปลี่ยนรหัสผ่าน
        </DialogTitle>
        <DialogContent sx={{ py: 2, bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f8fafc" }}>
          <TextField
            fullWidth
            margin="normal"
            label="รหัสผ่านเดิม"
            type={showPasswords.current ? "text" : "password"}
            name="current_password"
            value={passwordData.current_password}
            onChange={handlePasswordFieldChange}
            sx={{ mb: 2, ...inputSx }}
            InputProps={{
              endAdornment: (
                <InputAdornment position="end">
                  <IconButton
                    onClick={() => togglePasswordVisibility("current")}
                    edge="end"
                    sx={{ "&:focus": { outline: "none" } }}
                  >
                    {showPasswords.current ? <MuiIcon.VisibilityOff /> : <MuiIcon.Visibility />}
                  </IconButton>
                </InputAdornment>
              ),
            }}
          />
          <TextField
            fullWidth
            label="รหัสผ่านใหม่"
            type={showPasswords.new ? "text" : "password"}
            name="new_password"
            value={passwordData.new_password}
            onChange={handlePasswordFieldChange}
            sx={{ mb: 2, ...inputSx }}
            InputProps={{
              endAdornment: (
                <InputAdornment position="end">
                  <IconButton
                    onClick={() => togglePasswordVisibility("new")}
                    edge="end"
                    sx={{ "&:focus": { outline: "none" } }}
                  >
                    {showPasswords.new ? <MuiIcon.VisibilityOff /> : <MuiIcon.Visibility />}
                  </IconButton>
                </InputAdornment>
              ),
            }}
          />
          <TextField
            fullWidth
            label="ยืนยันรหัสผ่านใหม่"
            type={showPasswords.confirm ? "text" : "password"}
            name="confirm_password"
            value={passwordData.confirm_password}
            onChange={handlePasswordFieldChange}
            sx={inputSx}
            InputProps={{
              endAdornment: (
                <InputAdornment position="end">
                  <IconButton
                    onClick={() => togglePasswordVisibility("confirm")}
                    edge="end"
                    sx={{ "&:focus": { outline: "none" } }}
                  >
                    {showPasswords.confirm ? <MuiIcon.VisibilityOff /> : <MuiIcon.Visibility />}
                  </IconButton>
                </InputAdornment>
              ),
            }}
          />
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 3, gap: 1, bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f8fafc" }}>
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
              color: isDark ? "rgba(255,255,255,0.8)" : "#0a2342",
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
              bgcolor: "#0ea5e9",
              fontWeight: 600,
              "&:hover": { bgcolor: "#0284c7" },
              "&:disabled": { bgcolor: "grey.400", color: "white" },
            }}
          >
            {saving ? "กำลังบันทึก..." : "ตกลง"}
          </Button>
        </DialogActions>
      </Dialog>
    </AppLayout>
  );
};

export default ClientProfile;
