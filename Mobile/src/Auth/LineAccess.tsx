import { useParams, Navigate, useSearchParams } from "react-router-dom";
import { useContext, useEffect, useState } from "react";
import { MainContext, HttpContext } from "@/context/Context";
import {
  isEmployeePortalAllowedRole,
  isSecurityGuardPortalRole,
  normalizePortalRole,
} from "@/Employee/employeePortalRoles";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import { GUARD_HOME_PATH } from "@/constants/guardPaths";

function LineAccess() {
  const { token } = useParams();
  const [searchParams] = useSearchParams();
  const { setAuth, AddAlert, setAuthLoading, auth } = useContext(MainContext);
  const { Get, ErrorResponse } = useContext(HttpContext);

  const [ready, setReady] = useState(false);
  const [redirectTo, setRedirectTo] = useState<string | null>(null);

  // ตรวจสอบว่าเป็นการผูก LINE หรือไม่
  const isLinked = searchParams.get('linked') === '1';
  const roleFromUrl = searchParams.get('role');
  // เพิ่มการรองรับ redirect parameter
  const redirectPath = searchParams.get('redirect');

  // ฟังก์ชันกำหนด redirect path ตาม role
  const getRedirectPath = (role: string, isError: boolean = false) => {
    // ถ้ามี redirect parameter ให้ใช้ค่านั้นแทน (เฉพาะกรณีไม่ error)
    if (!isError && redirectPath) {
      return redirectPath;
    }
    
    const r = normalizePortalRole(role);
    if (isError) {
      if (r === "driver") return "/driver/login";
      if (r === "patrol") return "/mobile/guard/login";
      return "/mobile/login";
    }
    return r === "driver" || r === "patrol" ? GUARD_HOME_PATH : EMPLOYEE_HOME_PATH;
  };

  useEffect(() => {
    const processLineLogin = async () => {
      if (!token) {
        AddAlert("ไม่พบ token", "error");
        
        const storedRole = localStorage.getItem("userRole");
        const errorRedirect = getRedirectPath(storedRole || "customer", true);
        
        setRedirectTo(errorRedirect);
        setReady(true);
        return;
      }

      // บันทึก token ใน localStorage
      localStorage.setItem("accessToken", token);
      
      try {
        const response = await Get("user");

        // ตรวจสอบว่า response เป็น HTML หรือไม่
        if (typeof response.data === 'string' && response.data.includes('<!doctype html>')) {
          throw new Error("API ส่งกลับ HTML แทน JSON - Token อาจหมดอายุ");
        }
        
        const user = response?.data;
        if (!user || typeof user !== 'object' || !user.id) {
          throw new Error("ไม่พบข้อมูล user ใน response หรือข้อมูลไม่ถูกต้อง");
        }
        
        const role = user.role || roleFromUrl || "customer";

        if (normalizePortalRole(role) === "driver") {
          localStorage.setItem("userRole", role);
          setAuth({
            status: true,
            role,
            user,
          });
          const targetPath = getRedirectPath(role, false);
          setRedirectTo(targetPath);
          if (isLinked) {
            AddAlert("ผูกบัญชี LINE เรียบร้อยแล้ว", "success");
          }
          return;
        }

        if (isSecurityGuardPortalRole(role)) {
          localStorage.removeItem("accessToken");
          localStorage.removeItem("userRole");
          setAuth({
            status: false,
            role: undefined,
            user: undefined,
          });
          AddAlert(
            "บัญชีรปภ. กรุณาเข้าสู่ระบบที่หน้าเข้าสู่ระบบสำหรับเจ้าหน้าที่รักษาความปลอดภัย",
            "error"
          );
          setRedirectTo("/mobile/guard/login");
          return;
        }

        if (!isEmployeePortalAllowedRole(role)) {
          localStorage.removeItem("accessToken");
          localStorage.removeItem("userRole");
          setAuth({
            status: false,
            role: undefined,
            user: undefined,
          });
          AddAlert("บัญชีนี้ไม่สามารถใช้งานส่วนนี้ได้ กรุณาติดต่อผู้ดูแลระบบ", "error");
          setRedirectTo("/mobile/login");
          return;
        }

        // บันทึก role ใน localStorage
        localStorage.setItem("userRole", role);

        // อัพเดท auth state
        setAuth({
          status: true,
          role,
          user,
        });

        // สายตรวจ → แอปรปภ. (/mobile/guard/home) แม้ role string ไม่ใช่ patrol
        const targetPath =
          user.is_patrol_role === true || normalizePortalRole(role) === "patrol"
            ? GUARD_HOME_PATH
            : getRedirectPath(role, false);

        setRedirectTo(targetPath);
        
        // แสดงข้อความตามสถานการณ์
        if (isLinked) {
          AddAlert("ผูกบัญชี LINE เรียบร้อยแล้ว", "success");
        } 
        // else if (redirectPath) {
        //   AddAlert("เข้าสู่ระบบสำเร็จ", "success");
        // } else {
        //   AddAlert("เข้าสู่ระบบสำเร็จ", "success");
        // }
      } catch (err) {
        console.error('LINE Access Error:', err);
        
        // ลบ token ที่ไม่ถูกต้อง
        localStorage.removeItem("accessToken");
        localStorage.removeItem("userRole");
        
        // รีเซ็ต auth state
        setAuth({
          status: false,
          role: undefined,
          user: undefined,
        });
        
        // หา role สำหรับ redirect
        let userRole = roleFromUrl || "customer";
        
        const storedRole = localStorage.getItem("userRole");
        if (storedRole) {
          userRole = storedRole;
        } else if (window.location.pathname.includes('/driver')) {
          userRole = "driver";
        }
        
        const errorRedirect = getRedirectPath(userRole, true);
        
        AddAlert("เข้าสู่ระบบผ่าน LINE ล้มเหลว", "error");
        setRedirectTo(errorRedirect);
      } finally {
        console.log("LineAccess process completed");
        setAuthLoading(false);
        setReady(true);
      }
    };

    processLineLogin();
  }, [token, isLinked, roleFromUrl, redirectPath, setAuth, AddAlert, setAuthLoading, Get]);

  // แสดง loading state
  if (!ready) {
    const loadingText = redirectPath 
      ? 'กำลังโหลดหน้าที่ร้องขอ...' 
      : isLinked 
        ? 'กำลังผูกบัญชี LINE...' 
        : 'กำลังโหลดข้อมูลจาก LINE...';
    
    return (
      <div style={{ 
        display: 'flex', 
        justifyContent: 'center', 
        alignItems: 'center', 
        height: '100vh',
        fontSize: '18px',
        flexDirection: 'column'
      }}>
        <div>{loadingText}</div>
      </div>
    );
  }

  // ถ้าพร้อม redirect
  if (ready && redirectTo) {
    console.log('Redirecting to:', redirectTo);
    return <Navigate to={redirectTo} replace />;
  }

  // fallback
  return (
    <div style={{ 
      display: 'flex', 
      justifyContent: 'center', 
      alignItems: 'center', 
      height: '100vh',
      flexDirection: 'column'
    }}>
      <div>เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง</div>
    </div>
  );
}

export default LineAccess;