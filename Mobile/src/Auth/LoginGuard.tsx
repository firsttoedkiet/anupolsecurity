import {
  Box,
  Button,
  Dialog,
  DialogActions,
  DialogContent,
  DialogTitle,
  IconButton,
  InputAdornment,
  Link,
  Stack,
  TextField,
  Typography,
} from "@mui/material";
import PersonOutlineIcon from "@mui/icons-material/PersonOutline";
import LockOutlinedIcon from "@mui/icons-material/LockOutlined";
import SecurityIcon from "@mui/icons-material/Security";
import VisibilityIcon from "@mui/icons-material/Visibility";
import VisibilityOffIcon from "@mui/icons-material/VisibilityOff";
import LoginIcon from "@mui/icons-material/Login";
import WorkOutlineIcon from "@mui/icons-material/WorkOutline";
import HelpOutlineIcon from "@mui/icons-material/HelpOutline";
import VerifiedUserIcon from "@mui/icons-material/VerifiedUser";
import PhoneIcon from "@mui/icons-material/Phone";
import EmailIcon from "@mui/icons-material/Email";
import { useContext, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import { CLIENT_HOME_PATH } from "@/constants/clientPaths";
import {
  isClientPortalRole,
  isEmployeePortalAllowedRole,
  isSecurityGuardPortalRole,
  normalizePortalRole,
} from "@/Employee/employeePortalRoles";
import { GUARD_HOME_PATH } from "@/constants/guardPaths";

const COLORS = {
  primary: "#13ecc1",
  navyDeep: "#0a2342",
  tealBrand: "#2ca58d",
  backgroundLight: "#f6f8f8",
} as const;

const SUPPORT_EMAIL = "anupol2550@hotmail.com";

const MUSION_WEBSITE_URL = "https://musion.co.th/";

const SUPPORT_OFFICES: { label: string; phone: string }[] = [
  { label: "สำนักงานใหญ่", phone: "043-042-608" },
  { label: "สำนักงานกรุงเทพฯ", phone: "02-157-0208" },
  { label: "สำนักงานสาขาระยอง", phone: "033-062-199" },
  { label: "สำนักงานปราจีนบุรี", phone: "037-621-626" },
  { label: "สำนักงานนครราชสีมา", phone: "044-012899" },
];

const LoginGuard = () => {
  const { AddAlert, setAuth, setAuthLoading }: any = useContext(MainContext);
  const { Post, ErrorResponse, MessageResponse } = useContext(HttpContext);
  const navigate = useNavigate();
  const location = useLocation();

  const [input, setInput] = useState({
    identifier: "",
    password: "",
  });
  const [showPassword, setShowPassword] = useState(false);
  const [loginLoading, setLoginLoading] = useState(false);
  const [supportOpen, setSupportOpen] = useState(false);
  const [forgotOpen, setForgotOpen] = useState(false);
  const [forgotEmail, setForgotEmail] = useState("");
  const [forgotLoading, setForgotLoading] = useState(false);

  const isEmail = (val: string) => /\S+@\S+\.\S+/.test(val);
  const looksLikePhone = (val: string) => /^\d[\d\s-]*$/.test(val);
  const cleanPhone = (raw: string) => raw.replace(/[^\d]/g, "");

  const handleForgotPassword = async () => {
    const email = forgotEmail.trim();
    if (!email || !isEmail(email)) {
      AddAlert("กรุณาระบุอีเมลให้ถูกต้อง", "error");
      return;
    }
    if (forgotLoading) return;
    setForgotLoading(true);
    try {
      const res = await Post("forgot-password", { email });
      const data = res?.data;
      if (data?.status === "success") {
        AddAlert(data?.message || "ส่งลิงก์รีเซ็ตรหัสผ่านสำเร็จ กรุณาตรวจสอบอีเมล", "success");
        setForgotOpen(false);
        setForgotEmail("");
      } else {
        AddAlert(data?.message || "เกิดข้อผิดพลาด กรุณาลองใหม่", "error");
      }
    } catch (err) {
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setForgotLoading(false);
    }
  };

  const handleLogin = async () => {
    if (loginLoading) return;
    setLoginLoading(true);

    try {
      const raw = (input.identifier || "").trim();
      const payload = {
        login: looksLikePhone(raw) && !isEmail(raw) ? cleanPhone(raw) : raw,
        password: input.password,
      };

      const response = await Post("login", payload);
      const resData = response?.data;

      if (!resData?.token) {
        throw new Error("ไม่สามารถเข้าสู่ระบบได้: ไม่มี token ที่ตอบกลับ");
      }

      const portalRole = resData.user?.role;
      if (
        !isSecurityGuardPortalRole(portalRole) &&
        !isClientPortalRole(portalRole) &&
        !isEmployeePortalAllowedRole(portalRole) &&
        resData.user?.is_patrol_role !== true
      ) {
        // เดิมเก็บ token แล้วเด้งกลับมาหน้านี้เงียบ ๆ เพราะบทบาทนี้ไม่มีหน้าในแอป
        AddAlert("บทบาทของบัญชีนี้ยังไม่มีหน้าใช้งานในแอปมือถือ กรุณาใช้งานผ่านเว็บไซต์", "error");
        return;
      }

      AddAlert(MessageResponse(response));

      localStorage.setItem("accessToken", resData.token);
      localStorage.setItem("userRole", resData.user?.role);

      const baseUrl = import.meta.env.VITE_HOST || "";
      const user = {
        ...resData.user,
        profile_image: resData.user?.profile
          ? `${baseUrl.replace(/\/$/, "")}/storage/upload/profile/${resData.user.profile}`
          : resData.user?.profile_image ?? null,
      };

      setAuth({ status: true, role: user.role, user });
      setAuthLoading(false);

      const urlParams = new URLSearchParams(location.search);
      const next = urlParams.get("next");
      if (next) {
        navigate(next, { replace: true });
        return;
      }

      const role = resData.user?.role;
      const isSecurityGuard =
        role === "security guard" || role === "security_guard";
      if (isSecurityGuard) {
        navigate(GUARD_HOME_PATH, { replace: true });
        return;
      }

      if (user.is_patrol_role === true || normalizePortalRole(role) === "patrol") {
        navigate(GUARD_HOME_PATH, { replace: true });
        return;
      }

      if (isClientPortalRole(role)) {
        navigate(CLIENT_HOME_PATH, { replace: true });
        return;
      }

      if (role === "super admin") {
        navigate("/admin/home", { replace: true });
        return;
      }

      navigate(EMPLOYEE_HOME_PATH, { replace: true });
    } catch (err) {
      console.error("Guard Login Error:", err);
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setLoginLoading(false);
    }
  };

  return (
    <Box
      sx={{
        minHeight: "100dvh",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        p: 2,
        backgroundColor: COLORS.backgroundLight,
        backgroundImage: `
          radial-gradient(at 0% 0%, rgba(19, 236, 193, 0.15) 0px, transparent 50%),
          radial-gradient(at 100% 100%, rgba(10, 35, 66, 0.1) 0px, transparent 50%),
          radial-gradient(at 100% 0%, rgba(44, 165, 141, 0.1) 0px, transparent 50%),
          url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%232ca58d' fill-opacity='0.03'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E")
        `,
        backgroundRepeat: "no-repeat, no-repeat, no-repeat, repeat",
        backgroundAttachment: "fixed",
      }}
    >
      <Box sx={{ position: "relative", width: "100%", maxWidth: 480 }}>
        {/* Decorative blur circles */}
        <Box
          sx={{
            position: "absolute",
            top: -48,
            left: -48,
            width: 128,
            height: 128,
            borderRadius: "50%",
            bgcolor: `${COLORS.primary}33`,
            filter: "blur(48px)",
          }}
        />
        <Box
          sx={{
            position: "absolute",
            bottom: -48,
            right: -48,
            width: 160,
            height: 160,
            borderRadius: "50%",
            bgcolor: `${COLORS.navyDeep}1A`,
            filter: "blur(48px)",
          }}
        />

        {/* Glass panel */}
        <Box
          sx={{
            position: "relative",
            overflow: "hidden",
            borderRadius: 3,
            p: { xs: 3, md: 4 },
            background: "rgba(255, 255, 255, 0.7)",
            backdropFilter: "blur(20px)",
            border: "1px solid rgba(255, 255, 255, 0.3)",
            boxShadow: "0 25px 50px -12px rgba(10, 35, 66, 0.15)",
          }}
        >
          {/* Logo section */}
          <Box
            sx={{
              display: "flex",
              flexDirection: "column",
              alignItems: "center",
              mb: 5,
            }}
          >
            <Box
              sx={{
                width: 80,
                height: 80,
                borderRadius: 2,
                bgcolor: COLORS.navyDeep,
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                mb: 3,
                boxShadow: `0 25px 50px -12px ${COLORS.navyDeep}33`,
                position: "relative",
                overflow: "hidden",
                "&::before": {
                  content: '""',
                  position: "absolute",
                  inset: 0,
                  background: `linear-gradient(to top right, ${COLORS.tealBrand}4D, transparent)`,
                  borderRadius: 2,
                },
              }}
            >
              <SecurityIcon sx={{ fontSize: 48, color: COLORS.primary, position: "relative", zIndex: 1 }} />
            </Box>
            <Typography variant="h4" sx={{ fontWeight: 700, color: COLORS.navyDeep, mb: 1 }}>
              เข้าสู่ระบบ
            </Typography>
            <Typography
              sx={{
                fontSize: 14,
                fontWeight: 500,
                color: "#64748b",
                letterSpacing: "0.05em",
                textTransform: "uppercase",
              }}
            >
              Anupol Security
            </Typography>
          </Box>

          {/* Form */}
          <Box component="form" sx={{ display: "flex", flexDirection: "column", gap: 3 }}>
            <Box>
              <Typography
                component="label"
                htmlFor="login-identifier"
                sx={{
                  display: "block",
                  fontSize: 14,
                  fontWeight: 600,
                  color: COLORS.navyDeep,
                  mb: 1,
                  ml: 0.5,
                }}
              >
                เบอร์โทรศัพท์ หรือ อีเมล
              </Typography>
              <TextField
                id="login-identifier"
                fullWidth
                placeholder="กรอกเบอร์โทรศัพท์ หรือ อีเมล"
                value={input.identifier}
                onChange={(e) => setInput({ ...input, identifier: e.target.value })}
                disabled={loginLoading}
                InputProps={{
                  startAdornment: (
                    <InputAdornment position="start" sx={{ ml: 0.5 }}>
                      <PersonOutlineIcon sx={{ color: "#94a3b8", fontSize: 22 }} />
                    </InputAdornment>
                  ),
                  sx: {
                    bgcolor: "rgba(255, 255, 255, 0.5)",
                    borderRadius: 2,
                    "& fieldset": { borderColor: "#e2e8f0" },
                    "&:hover fieldset": { borderColor: COLORS.tealBrand },
                    "&.Mui-focused fieldset": {
                      borderColor: COLORS.tealBrand,
                      borderWidth: 2,
                      boxShadow: `0 0 0 2px ${COLORS.tealBrand}33`,
                    },
                  },
                }}
              />
            </Box>

            <Box>
              <Typography
                component="label"
                htmlFor="login-password"
                sx={{
                  display: "block",
                  fontSize: 14,
                  fontWeight: 600,
                  color: COLORS.navyDeep,
                  mb: 1,
                  ml: 0.5,
                }}
              >
                รหัสผ่าน
              </Typography>
              <TextField
                id="login-password"
                fullWidth
                placeholder="••••••••"
                type={showPassword ? "text" : "password"}
                value={input.password}
                onChange={(e) => setInput({ ...input, password: e.target.value })}
                disabled={loginLoading}
                InputProps={{
                  startAdornment: (
                    <InputAdornment position="start" sx={{ ml: 0.5 }}>
                      <LockOutlinedIcon sx={{ color: "#94a3b8", fontSize: 22 }} />
                    </InputAdornment>
                  ),
                  endAdornment: (
                    <InputAdornment position="end">
                      <IconButton
                        size="small"
                        onClick={() => setShowPassword((p) => !p)}
                        sx={{ color: "#94a3b8" }}
                        tabIndex={-1}
                      >
                        {showPassword ? <VisibilityOffIcon fontSize="small" /> : <VisibilityIcon fontSize="small" />}
                      </IconButton>
                    </InputAdornment>
                  ),
                  sx: {
                    bgcolor: "rgba(255, 255, 255, 0.5)",
                    borderRadius: 2,
                    "& fieldset": { borderColor: "#e2e8f0" },
                    "&:hover fieldset": { borderColor: COLORS.tealBrand },
                    "&.Mui-focused fieldset": {
                      borderColor: COLORS.tealBrand,
                      borderWidth: 2,
                      boxShadow: `0 0 0 2px ${COLORS.tealBrand}33`,
                    },
                  },
                }}
              />
            </Box>

            <Box sx={{ display: "flex", justifyContent: "flex-end" }}>
              <Link
                component="button"
                type="button"
                underline="hover"
                onClick={() => {
                  setForgotEmail(isEmail(input.identifier) ? input.identifier : "");
                  setForgotOpen(true);
                }}
                sx={{
                  color: COLORS.tealBrand,
                  fontWeight: 500,
                  fontSize: 14,
                  "&:hover": { color: COLORS.navyDeep },
                }}
              >
                ลืมรหัสผ่าน?
              </Link>
            </Box>

            <Button
              fullWidth
              variant="contained"
              onClick={handleLogin}
              disabled={loginLoading || !input.identifier || !input.password}
              startIcon={
                loginLoading ? null : <LoginIcon sx={{ color: COLORS.primary }} />
              }
              sx={{
                py: 2,
                bgcolor: COLORS.navyDeep,
                color: "#fff",
                fontWeight: 700,
                fontSize: 18,
                borderRadius: 2,
                textTransform: "none",
                boxShadow: "0 0 20px rgba(10, 35, 66, 0.2)",
                "&:hover": {
                  bgcolor: "#071a2e",
                  color: "#fff",
                  boxShadow: "0 0 20px rgba(10, 35, 66, 0.4)",
                },
              }}
            >
              {loginLoading ? "กำลังเข้าสู่ระบบ..." : "เข้าสู่ระบบ"}
            </Button>
          </Box>

          {/* Divider */}
          <Box sx={{ position: "relative", my: 5 }}>
            <Box
              sx={{
                position: "absolute",
                inset: 0,
                display: "flex",
                alignItems: "center",
              }}
            >
              <Box sx={{ width: "100%", borderTop: "1px solid", borderColor: "#e2e8f0" }} />
            </Box>
            <Box sx={{ position: "relative", display: "flex", justifyContent: "center" }}>
              <Typography
                component="span"
                sx={{
                  px: 2,
                  bgcolor: "rgba(255, 255, 255, 0.2)",
                  backdropFilter: "blur(4px)",
                  color: "#94a3b8",
                  fontSize: 14,
                  fontWeight: 500,
                }}
              >
                หรือร่วมงานกับเรา
              </Typography>
            </Box>
          </Box>

          {/* Secondary action */}
          <Button
            fullWidth
            variant="outlined"
            startIcon={<WorkOutlineIcon />}
            sx={{
              py: 2,
              borderWidth: 2,
              borderColor: COLORS.tealBrand,
              color: COLORS.tealBrand,
              fontWeight: 700,
              fontSize: 18,
              borderRadius: 2,
              textTransform: "none",
              bgcolor: "transparent",
              "&:hover": {
                borderWidth: 2,
                borderColor: COLORS.navyDeep,
                bgcolor: COLORS.navyDeep,
                color: COLORS.primary,
              },
            }}
            onClick={() => navigate("/mobile/guard/register")}
          >
            สมัครงาน (Job Application)
          </Button>

          {/* Footer */}
          <Box
            sx={{
              mt: 5,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              gap: 3,
            }}
          >
            <Box
              component="button"
              type="button"
              onClick={() => setSupportOpen(true)}
              sx={{
                display: "flex",
                alignItems: "center",
                gap: 1,
                cursor: "pointer",
                color: "#94a3b8",
                border: "none",
                background: "none",
                padding: 0,
                font: "inherit",
                "&:hover": { color: COLORS.navyDeep },
              }}
            >
              <HelpOutlineIcon sx={{ fontSize: 20 }} />
              <Typography sx={{ fontSize: 12, fontWeight: 600 }}>สนับสนุนลูกค้า</Typography>
            </Box>
          </Box>
        </Box>

        {/* Security badge */}
        <Box
          sx={{
            mt: 3,
            display: "flex",
            justifyContent: "center",
            alignItems: "center",
            gap: 1,
            color: "rgba(100, 116, 139, 0.6)",
          }}
        >
          <VerifiedUserIcon sx={{ fontSize: 16 }} />
          <Typography sx={{ fontSize: 10, fontWeight: 700, letterSpacing: "0.2em", textTransform: "uppercase" }}>
            Encrypted End-to-End Security
          </Typography>
        </Box>

        <Box sx={{ mt: 2, display: "flex", justifyContent: "center", textAlign: "center" }}>
          <Typography sx={{ fontSize: 12, color: "rgba(100, 116, 139, 0.85)" }}>
            Powered by{" "}
            <Link
              href={MUSION_WEBSITE_URL}
              target="_blank"
              rel="noopener noreferrer"
              sx={{
                color: COLORS.tealBrand,
                fontWeight: 600,
                textDecoration: "none",
                "&:hover": { textDecoration: "underline" },
              }}
            >
              Musion
            </Link>
          </Typography>
        </Box>
      </Box>

      {/* Forgot Password Dialog */}
      <Dialog
        open={forgotOpen}
        onClose={() => !forgotLoading && setForgotOpen(false)}
        PaperProps={{
          sx: {
            borderRadius: 2,
            minWidth: 280,
            maxWidth: 360,
          },
        }}
      >
        <DialogTitle sx={{ fontWeight: 700, color: COLORS.navyDeep }}>
          ลืมรหัสผ่าน
        </DialogTitle>
        <DialogContent>
          <Typography sx={{ color: "#64748b", fontSize: 14, mb: 2 }}>
            กรอกรายละเอียดอีเมลที่ใช้สมัครสมาชิก ระบบจะส่งลิงก์รีเซ็ตรหัสผ่านให้คุณ
          </Typography>
          <TextField
            fullWidth
            label="อีเมล"
            type="email"
            placeholder="example@email.com"
            value={forgotEmail}
            onChange={(e) => setForgotEmail(e.target.value)}
            disabled={forgotLoading}
            sx={{
              "& .MuiOutlinedInput-root": {
                borderRadius: 2,
                "&.Mui-focused fieldset": {
                  borderColor: COLORS.tealBrand,
                },
              },
            }}
          />
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2, flexDirection: "column", gap: 1 }}>
          <Button
            fullWidth
            variant="contained"
            onClick={handleForgotPassword}
            disabled={forgotLoading || !forgotEmail.trim()}
            sx={{
              bgcolor: COLORS.navyDeep,
              color: "#fff",
              fontWeight: 600,
              borderRadius: 2,
              textTransform: "none",
              py: 1.5,
              "&:hover": { bgcolor: "#071a2e", color: "#fff" },
            }}
          >
            {forgotLoading ? "กำลังส่ง..." : "ส่งลิงก์รีเซ็ตรหัสผ่าน"}
          </Button>
          <Button
            onClick={() => setForgotOpen(false)}
            disabled={forgotLoading}
            sx={{
              color: "#64748b",
              fontWeight: 500,
              textTransform: "none",
            }}
          >
            ปิด
          </Button>
        </DialogActions>
      </Dialog>

      {/* Support Dialog */}
      <Dialog
        open={supportOpen}
        onClose={() => setSupportOpen(false)}
        PaperProps={{
          sx: {
            borderRadius: 2,
            minWidth: 280,
            maxWidth: 360,
          },
        }}
      >
        <DialogTitle sx={{ fontWeight: 700, color: COLORS.navyDeep }}>
          สนับสนุนลูกค้า
        </DialogTitle>
        <DialogContent>
          <Stack spacing={2} sx={{ pt: 1 }}>
            {SUPPORT_OFFICES.map((office) => (
              <Link
                key={office.label}
                href={`tel:${office.phone.replace(/[^\d]/g, "")}`}
                sx={{
                  display: "flex",
                  alignItems: "center",
                  gap: 1.5,
                  color: COLORS.tealBrand,
                  textDecoration: "none",
                  fontWeight: 500,
                  "&:hover": { color: COLORS.navyDeep },
                }}
              >
                <PhoneIcon sx={{ fontSize: 20 }} />
                <Box>
                  <Typography sx={{ fontSize: 13, fontWeight: 600, color: COLORS.navyDeep }}>
                    {office.label}
                  </Typography>
                  <Typography sx={{ fontSize: 14 }}>โทร. {office.phone}</Typography>
                </Box>
              </Link>
            ))}
            <Link
              href={`mailto:${SUPPORT_EMAIL}`}
              sx={{
                display: "flex",
                alignItems: "center",
                gap: 1.5,
                color: COLORS.tealBrand,
                textDecoration: "none",
                fontWeight: 500,
                "&:hover": { color: COLORS.navyDeep },
              }}
            >
              <EmailIcon sx={{ fontSize: 20 }} />
              <Box>
                <Typography sx={{ fontSize: 13, fontWeight: 600, color: COLORS.navyDeep }}>
                  อีเมล
                </Typography>
                <Typography sx={{ fontSize: 14 }}>{SUPPORT_EMAIL}</Typography>
              </Box>
            </Link>
          </Stack>
        </DialogContent>
        <DialogActions sx={{ px: 3, pb: 2 }}>
          <Button
            onClick={() => setSupportOpen(false)}
            sx={{
              color: COLORS.navyDeep,
              fontWeight: 600,
              textTransform: "none",
            }}
          >
            ปิด
          </Button>
        </DialogActions>
      </Dialog>
    </Box>
  );
};

export default LoginGuard;
