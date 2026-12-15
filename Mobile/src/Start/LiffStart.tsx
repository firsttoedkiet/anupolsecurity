import { useEffect } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import liff from "@line/liff";

const LiffStart = () => {
  const navigate = useNavigate();
  const [params] = useSearchParams();

  useEffect(() => {
    const role = params.get("role") || "customer";

    liff.init({ liffId: import.meta.env.VITE_LIFFID as string }).then(() => {
      if (liff.isInClient()) {
        // เปิดจาก LINE
        navigateByRole(role);
      } else {
        // เปิดจาก Browser ต้อง login ถ้ายังไม่ได้ login
        if (!liff.isLoggedIn()) {
          liff.login(); // ตรงนี้จะพาไป Endpoint URL
        } else {
          navigateByRole(role);
        }
      }
    }).catch(err => {
      console.error("LIFF init failed", err);
      alert("เกิดข้อผิดพลาดในการเริ่มต้น LIFF");
    });
  }, []);

  const navigateByRole = (role: string) => {
    if (role === "driver") {
      navigate("/driver");
    } else {
      navigate("/start");
    }
  };

  return <div>กำลังโหลดจาก LINE...</div>;
};

export default LiffStart;
