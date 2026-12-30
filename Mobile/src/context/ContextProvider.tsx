// ContextProvider.tsx - เพิ่ม debug
import { Alert, Fade, Stack } from "@mui/material";
import React, { useCallback, useContext, useEffect, useState } from "react";
import { v4 as uuidv4 } from "uuid";
import { useLocation, useNavigate } from "react-router-dom";
import {
  AuthType,
  ContextValueType,
  HttpContext,
  MainContext,
  RouteType,
  ToolsContext,
} from "./Context";
import { getLaravelPublicBaseUrl } from "@/utils/laravelPublicBaseUrl";

function ContextProvider({ children }: { children: React.ReactNode }) {
  const __location = useLocation();
  const { Get, ErrorResponse } = useContext(HttpContext);
  const navigate = useNavigate();
  const [alert, setAlert] = useState<any[]>([]);
  const [redirect, setRedirect] = useState(false);
  const [authLoading, setAuthLoading] = useState(true);
  const [authChecked, setAuthChecked] = useState(false);
  const [ThemePrimary, setThemePrimary] = useState("#071251");
  const [darkMode, setDarkModeState] = useState(() => {
    try {
      return localStorage.getItem("darkMode") === "true";
    } catch {
      return false;
    }
  });
  const setDarkMode = (value: boolean) => {
    setDarkModeState(value);
    localStorage.setItem("darkMode", String(value));
  };
  const [config, setConfig] = useState({
    tel: "",
    tax_id: "",
    address: "",
  });
  const [logo, setLogo] = useState({
    preview: "",
    data: null,
    name: "",
  });
  const [component, setComponent] = useState<any[]>([]);
  const [dataRoute, setRoute] = useState<RouteType[]>([]);
  const [auth, setAuth] = useState<AuthType>({
    status: false,
    role: undefined,
    user: undefined,
  });
  const updateAuthUser = (updatedFields: Partial<AuthType["user"]>) => {
    setAuth((prev) => ({
      ...prev,
      user: {
        ...prev.user,
        ...updatedFields,
      },
    }));
  };
  const [lang, setLang] = useState("th");
  const [pinActive, setPinActive] = useState(false);

  const alertDurationMs = (variant: string, durationMs?: number) => {
    if (durationMs != null) return durationMs;
    if (variant === "warning") return 8000;
    if (variant === "error") return 6000;
    if (variant === "info") return 5000;
    return 3000;
  };

  const AlertPopup = ({
    msg,
    variant,
    index,
    durationMs,
  }: {
    msg: string;
    variant: string;
    index: string;
    durationMs?: number;
  }) => {
    setTimeout(() => {
      setAlert((prev) => prev.filter((x) => x.index !== index));
    }, alertDurationMs(variant, durationMs));
    const isWarning = variant === "warning";
    return (
      <Fade key={index} in={true} timeout={750}>
        <Alert
          variant="filled"
          severity={variant as "success" | "info" | "warning" | "error"}
          sx={{
            minWidth: isWarning ? 280 : undefined,
            maxWidth: "min(100vw - 24px, 420px)",
            boxShadow: isWarning ? "0 8px 24px rgba(0,0,0,0.25)" : undefined,
            "& .MuiAlert-message": {
              whiteSpace: "pre-line",
              fontSize: isWarning ? "0.95rem" : undefined,
              fontWeight: isWarning ? 500 : undefined,
              lineHeight: 1.5,
            },
          }}
        >
          {msg}
        </Alert>
      </Fade>
    );
  };

  const [privacy, setPrivacy] = useState({ version: "0.0", message: "" });

  // ต้องคงตัวเดิมทุกครั้งที่ render เพราะหลายหน้าใส่ไว้ใน dependency ของฟังก์ชันโหลดข้อมูล
  // ถ้าสร้างใหม่ การแจ้ง error หนึ่งครั้งจะทำให้หน้านั้นโหลดซ้ำไม่จบ
  const AddAlert = useCallback(
    (msg: string, variant: string = "success", durationMs?: number) => {
      const index = uuidv4();
      setAlert((prev) => [
        ...prev,
        { index, func: AlertPopup({ msg, variant, index, durationMs }) },
      ]);
    },
    [],
  );
  const useLang = useCallback(
    (a: string, b?: string) => (lang == "th" || !b ? a : b),
    [lang],
  );

  const contextValue: ContextValueType = {
    ThemePrimary,
    setThemePrimary,
    darkMode,
    setDarkMode,
    auth,
    setAuth,
    updateAuthUser,
    config,
    setConfig,
    logo,
    setLogo,
    component,
    setComponent,
    dataRoute,
    setRoute,
    AddAlert,
    lang,
    setLanguage: (text: string) => {
      setLang(text);
      localStorage.setItem("lang", text);
    },
    useLang,
    privacy,
    setPrivacy,
    authLoading,
    setAuthLoading,
  };

  // เน็ตสะดุด เซิร์ฟเวอร์ล่ม หรือถูกจำกัดจำนวนคำขอ ไม่ได้แปลว่าหมดสิทธิ์ จึงลองใหม่ก่อน
  const isSessionRejected = (err: any) => [401, 403].includes(err?.response?.status);
  const loadCurrentUser = async () => {
    for (const waitMs of [1500, 4000]) {
      try {
        return await Get("me");
      } catch (err) {
        if (isSessionRejected(err)) throw err;
        await new Promise((resolve) => setTimeout(resolve, waitMs));
      }
    }
    return Get("me");
  };

  const getCurrentUser = async () => {
    const token = localStorage.getItem("accessToken");
    const storedRole = localStorage.getItem("userRole");

    if (!token) {
      setAuth({
        status: false,
        role: undefined,
        user: undefined,
      });
      setAuthLoading(false);
      setAuthChecked(true);
      return;
    }

    try {
      const response = await loadCurrentUser();
      const data = response?.data;
      const rawUser = data?.user ?? data;

      if (!rawUser) {
        setAuth({ status: false, role: undefined, user: undefined });
        setAuthLoading(false);
        setAuthChecked(true);
        return;
      }

      const role = rawUser.type ?? rawUser.role ?? storedRole ?? "customer";
      const baseUrl = getLaravelPublicBaseUrl();
      const profileImage = rawUser.profile
        ? `${baseUrl}/storage/upload/profile/${rawUser.profile}`
        : rawUser.profile_image ?? null;

      const user = {
        ...rawUser,
        role,
        profile_image: profileImage,
        name: rawUser.name ?? rawUser.email,
      };

      localStorage.setItem("userRole", role);
      setAuth({
        status: true,
        role,
        user,
      });
    } catch (err) {
      console.error("API me error:", {
        error: ErrorResponse(err),
        fullError: err,
      });
      // เก็บ token ไว้เมื่อไม่ได้ถูกปฏิเสธสิทธิ์ เปิดแอปใหม่ตอนเน็ตกลับมาจะใช้งานต่อได้
      if (isSessionRejected(err)) {
        localStorage.removeItem("accessToken");
        localStorage.removeItem("userRole");
      }
      setAuth({
        status: false,
        role: undefined,
        user: undefined,
      });
    } finally {
      setAuthLoading(false);
      setAuthChecked(true);
    }
  };

  useEffect(() => {
    // ป้องกันการเรียก getCurrentUser หลายครั้ง
    if (authChecked) {
      return;
    }

    const isLinePath = __location.pathname.startsWith("/line/");
    
    
    // ถ้าเป็น line path ให้รอ LineAccess component จัดการ
    if (isLinePath) {
      setAuthLoading(false);
      setAuthChecked(true);
      return;
    }
    
    // สำหรับ path อื่นๆ ให้เช็ค auth
    getCurrentUser();
  }, [__location.pathname, authChecked]);

  // เพิ่ม dependency ที่จำเป็น
  useEffect(() => {
    // เมื่อมีการเปลี่ยน auth state จาก LineAccess
    if (auth.status && !authChecked) {
      setAuthChecked(true);
    }
  }, [auth.status]);

  return (
    <MainContext.Provider value={contextValue}>
      <React.Fragment>
        <Stack
          sx={{
            position: "fixed",
            top: 10,
            right: 10,
            width: "auto",
            maxWidth: "80%",
            zIndex: 9999999999,
          }}
          spacing={1}
        >
          {alert.map((d) => d.func)}
        </Stack>
        {children}
      </React.Fragment>
    </MainContext.Provider>
  );
}

export default ContextProvider;