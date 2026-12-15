import {
  TextField,
  InputAdornment,
  IconButton,
  Box,
  Button,
} from "@mui/material";
import { useContext, useState, useEffect } from "react";
import * as Icon from "@mui/icons-material";
import { useNavigate, useLocation } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  isClientPortalRole,
  isEmployeePortalAllowedRole,
  isSecurityGuardPortalRole,
  normalizePortalRole,
} from "@/Employee/employeePortalRoles";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import { GUARD_HOME_PATH } from "@/constants/guardPaths";

const Login = () => {
  const { AddAlert, setAuth, setAuthLoading, auth }: any = useContext(MainContext);
  const { Post, ErrorResponse, MessageResponse } = useContext(HttpContext);
  const navigate = useNavigate();
  const location = useLocation();

  const [input, setInput] = useState({
    identifier: "",
    password: "",
  });
  const [showPassword, setShowPassword] = useState(false);
  const [pendingRedirect, setPendingRedirect] = useState(false);
  const [redirectRole, setRedirectRole] = useState("");
  const [loginLoading, setLoginLoading] = useState(false);

  // ตรวจสอบว่ามาจากการผูก LINE หรือไม่
  useEffect(() => {
    const urlParams = new URLSearchParams(location.search);
    const fromLinked = urlParams.get('from_linked');
    if (fromLinked === '1') {
      AddAlert("ผูกบัญชี LINE เรียบร้อยแล้ว กรุณาเข้าสู่ระบบอีกครั้ง", "info");
    }
  }, [location.search, AddAlert]);

  // ตรวจสอบการ redirect หลัง login สำเร็จ
  useEffect(() => {
    if (auth.status && pendingRedirect && redirectRole) {
      setAuthLoading(false);
      const toGuardMobile =
        normalizePortalRole(redirectRole) === "driver" ||
        normalizePortalRole(redirectRole) === "patrol" ||
        auth.user?.is_patrol_role === true;
      const targetPath = toGuardMobile ? GUARD_HOME_PATH : EMPLOYEE_HOME_PATH;
      navigate(targetPath, { replace: true });
    }
  }, [auth.status, auth.user, pendingRedirect, redirectRole, navigate, setAuthLoading]);

  // helper
  const isEmail = (val: string) => /\S+@\S+\.\S+/.test(val);
  const looksLikePhone = (val: string) => /^\d[\d\s-]*$/.test(val); // ตัวเลข, ช่องว่าง, ขีด
  const cleanPhone = (raw: string) => raw.replace(/[^\d]/g, "");     // ลบทุกอย่างให้เหลือเลข

  const handleLogin = async () => {
    if (loginLoading) return;
    setLoginLoading(true);

    try {
      const raw = (input.identifier || "").trim();
      const payload = {
        // ถ้าดูเป็นเบอร์และไม่ใช่อีเมล -> ล้างให้เหลือเลข (081-111-1111 -> 0811111111)
        identifier: looksLikePhone(raw) && !isEmail(raw) ? cleanPhone(raw) : raw,
        password: input.password,
      };

      const response = await Post("login-mobile", payload);
      const resData = response?.data;

      if (!resData?.token) {
        throw new Error("ไม่สามารถเข้าสู่ระบบได้: ไม่มี token ที่ตอบกลับ");
      }

      AddAlert(MessageResponse(response));

      const portalRole = resData.user?.role ?? resData.user?.type ?? "";
      if (isSecurityGuardPortalRole(portalRole)) {
        AddAlert(
          "บัญชีรปภ. กรุณาเข้าสู่ระบบที่หน้า «เข้าสู่ระบบสำหรับเจ้าหน้าที่รักษาความปลอดภัย»",
          "error"
        );
        return;
      }
      if (isClientPortalRole(portalRole)) {
        AddAlert(
          "บัญชีลูกค้า กรุณาเข้าสู่ระบบที่หน้า «เข้าสู่ระบบสำหรับเจ้าหน้าที่รักษาความปลอดภัย» (เมนูเดียวกับรปภ.)",
          "error"
        );
        return;
      }
      if (!isEmployeePortalAllowedRole(portalRole)) {
        AddAlert(
          "บัญชีนี้ไม่สามารถใช้หน้าเข้าสู่ระบบนี้ได้ กรุณาติดต่อผู้ดูแลระบบ",
          "error"
        );
        return;
      }

      if (resData.user.line_user_id) {
        // มี LINE ผูกแล้ว - เข้าสู่ระบบปกติ
        localStorage.setItem("accessToken", resData.token);
        localStorage.setItem("userRole", portalRole);
        setAuth({ status: true, role: portalRole, user: resData.user });
        setRedirectRole(portalRole);
        setPendingRedirect(true);
      } else {
        // ยังไม่ผูก LINE - redirect ไป LINE login
        const lineLoginUrl = `${import.meta.env.VITE_HOST}/line/login?user_id=${resData.user.id}&source=customer`;
        window.location.href = lineLoginUrl;
      }
    } catch (err) {
      console.error("Login Error:", err);
      AddAlert(ErrorResponse(err), "error");
    } finally {
      setLoginLoading(false);
    }
  };

  return (
    <AppLayout
      title="เข้าสู่ระบบสมาชิก"
      buttonText="เข้าสู่ระบบ"
      showLogo={true}
      showHeader={false}
      showBackgroundCircles={false}
      logoSx={{ mt: 5 }}
    >
      <Box
        sx={{
          display: "flex",
          flexDirection: "column",
          minHeight: "70vh",
          width: "100%",
          maxWidth: 320,
        }}
      >
        {/* Identifier */}
        <TextField
          label="อีเมลหรือเบอร์โทร"
          fullWidth
          variant="standard"
          value={input.identifier}
          onChange={(e) => setInput({ ...input, identifier: e.target.value })}
          sx={{ mb: 3 }}
          disabled={loginLoading}
          inputProps={{
            autoComplete: 'username'
          }}
        />

        {/* Password */}
        <TextField
          label="รหัสผ่าน"
          fullWidth
          variant="standard"
          type={showPassword ? "text" : "password"}
          value={input.password}
          onChange={(e) => setInput({ ...input, password: e.target.value })}
          sx={{ mb: 10 }}
          disabled={loginLoading}
          InputProps={{
            endAdornment: (
              <InputAdornment position="end">
                <IconButton
                  onClick={() => setShowPassword((prev) => !prev)}
                  edge="end"
                  disabled={loginLoading}
                  sx={{
                    outline: "none",
                    boxShadow: "none",
                    "&:focus": { outline: "none", boxShadow: "none" },
                  }}
                >
                  {showPassword ? <Icon.VisibilityOff /> : <Icon.Visibility />}
                </IconButton>
              </InputAdornment>
            ),
          }}
        />

        <Box sx={{ flex: 1 }} />

        {/* ปุ่มเข้าสู่ระบบ */}
        <Button
          variant="contained"
          fullWidth
          onClick={handleLogin}
          disabled={loginLoading || !input.identifier || !input.password}
          sx={{
            bgcolor: "#00c853",
            color: "#000",
            fontWeight: "bold",
            py: 1.5,
            borderRadius: 3,
            "&:hover": { bgcolor: "#00a844" },
            "&:disabled": { bgcolor: "#ccc" },
            mb: 15,
          }}
        >
          {loginLoading ? "กำลังเข้าสู่ระบบ..." : "เข้าสู่ระบบ"}
        </Button>
      </Box>
    </AppLayout>
  );
};

export default Login;
