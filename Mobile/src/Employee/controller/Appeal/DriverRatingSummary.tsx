// src/pages/appeal/DriverRatingSummary.tsx
import {
  Box,
  Typography,
  Rating,
  LinearProgress,
  Divider,
  Button,
  CircularProgress,
  Alert,
} from "@mui/material";
import { useEffect, useState, useContext, useRef } from "react";
import { useParams, useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";

interface SummaryData {
  average: number;
  total: number;
  distribution: { [score: number]: number };
}

interface DriverInfo {
  id: number;
  name: string | null;
  profile_image: string | null;
  plate: string | null;
  type_name: string | null;
}

const DriverRatingSummary = () => {
  const { id } = useParams(); // driverId
  const navigate = useNavigate();
  const { Get } = useContext(HttpContext);
  const { auth } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [summary, setSummary] = useState<SummaryData | null>(null);
  const [driver, setDriver] = useState<DriverInfo | null>(null);
  const [error, setError] = useState<string | null>(null);

  // ป้องกัน setState หลัง unmount
  const mountedRef = useRef(true);
  useEffect(() => {
    mountedRef.current = true;
    return () => {
      mountedRef.current = false;
    };
  }, []);

  useEffect(() => {
    if (!id) return;

    const fetchData = async () => {
      setLoading(true);
      setError(null);
      try {
        const [sumRes, driverRes] = await Promise.all([
          Get(`ratings/driver/${id}/summary`),
          Get(`driver/${id}/info`), // เอกพจน์ ให้ตรงกับ backend
        ]);

        if (mountedRef.current) {
          if (sumRes?.data?.success) {
            setSummary(sumRes.data.data as SummaryData);
          } else {
            setSummary({ average: 0, total: 0, distribution: { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 } });
            setError("โหลดสรุปคะแนนไม่สำเร็จ");
          }

          if (driverRes?.data?.success) {
            setDriver(driverRes.data.data as DriverInfo);
          } else {
            setDriver(null);
            setError((prev) => prev ?? "โหลดข้อมูลคนขับไม่สำเร็จ");
          }
        }
      } catch (e) {
        if (mountedRef.current) {
          setError("เกิดข้อผิดพลาดในการโหลดข้อมูล");
        }
      } finally {
        if (mountedRef.current) setLoading(false);
      }
    };

    fetchData();
    // ⚠️ ใส่ deps แค่ id เพื่อกันลูปเรียกซ้ำจากฟังก์ชัน context
  }, [id]);

  const dist = summary?.distribution || { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
  const avg = typeof summary?.average === "number" ? summary.average : 0;
  const total = typeof summary?.total === "number" ? summary.total : 0;

  return (
    <Box sx={{ bgcolor: "#fff", minHeight: "100vh" }}>
      <AppLayout showLogo={false} showHeader={true} containerSx={{ minHeight: "100vh" }}>
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          userName={auth?.user?.name || "ผู้ใช้"}
          greeting="สวัสดี"
          showEdit={false}
          showHistoryButton={true}
          containerSx={{ mb: 2 }}
        />

        <Box
          sx={{
            width: "100%",
            maxWidth: 500,
            mx: "auto",
            bgcolor: "#fff",
            borderRadius: 3,
            boxShadow: 1,
            px: 5,
            py: 3,
            mb: 4,
            mt: 4,
            border: "1px solid #e0e0e0",
          }}
        >
          <Typography
            variant="h6"
            sx={{ fontWeight: "bold", color: "#1A237E", mb: 2, textAlign: "center" }}
          >
            ให้คะแนนคนขับ
          </Typography>

          {loading ? (
            <Box sx={{ textAlign: "center", py: 4 }}>
              <CircularProgress />
            </Box>
          ) : !driver ? (
            <Box sx={{ textAlign: "center", py: 4 }}>
              {error && <Alert severity="error" sx={{ mb: 2 }}>{error}</Alert>}
              <Typography color="error">ไม่พบข้อมูล</Typography>
              <Box sx={{ mt: 2 }}>
                <Button variant="outlined" onClick={() => navigate(-1)}>กลับ</Button>
              </Box>
            </Box>
          ) : (
            <>
              {error && <Alert severity="error" sx={{ mb: 2 }}>{error}</Alert>}

              {/* Avatar */}
              <Box sx={{ display: "flex", justifyContent: "center", mb: 2 }}>
                <ProfileComponent
                  profileImage={driver.profile_image || profileImage}
                  showName={false}
                  centerLayout={true}
                  showEdit={false}
                  statusColor="#f44336"
                  avatarSize="90px"
                  containerSx={{ px: 0, mb: 0, justifyContent: "center", width: "auto" }}
                />
              </Box>

              <Divider sx={{ my: 2 }} />

              {/* Driver info */}
              <Box sx={{ textAlign: "center", mb: 2 }}>
                <Typography sx={{ fontWeight: "bold", fontSize: 16, color: "#1A237E" }}>
                  {driver.name}
                </Typography>
                <Typography sx={{ fontSize: 14, color: "#1A237E" }}>
                  ทะเบียน: {driver.plate ?? "-"}
                </Typography>
                <Typography sx={{ fontSize: 14, color: "#1A237E" }}>
                  ประเภทรถ: {driver.type_name ?? "-"}
                </Typography>
              </Box>

              <Divider sx={{ my: 2 }} />

              {/* Score average */}
              <Box sx={{ display: "flex", alignItems: "center", justifyContent: "center", mb: 2 }}>
                <Rating name="avg" value={avg} precision={0.5} readOnly sx={{ color: "#FFC107", fontSize: 28 }} />
                <Typography sx={{ ml: 1, fontWeight: "bold", fontSize: 18, color: "#000" }}>
                  {avg.toFixed(1)}
                </Typography>
                <Typography sx={{ ml: 0.5, fontSize: 14, color: "#777" }}>
                  ({total.toLocaleString()} ratings)
                </Typography>
              </Box>

              {/* Distribution */}
              <Box sx={{ mt: 2, mb: 3 }}>
                {[5, 4, 3, 2, 1].map((s) => (
                  <Box key={s} sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 1.2, px: 2 }}>
                    <Typography sx={{ width: 10, fontSize: 14, color: "#555" }}>{s}</Typography>
                    <LinearProgress
                      variant="determinate"
                      value={dist[s] || 0}
                      sx={{
                        flex: 1,
                        height: 10,
                        borderRadius: 5,
                        bgcolor: "#e0e0e0",
                        ".MuiLinearProgress-bar": { bgcolor: "#4CAF50", borderRadius: 5 },
                      }}
                    />
                    <Typography sx={{ width: 40, textAlign: "right", fontSize: 14, color: "#555" }}>
                      {dist[s] || 0}%
                    </Typography>
                  </Box>
                ))}
              </Box>

              {/* Back */}
              <Box sx={{ mt: 3, textAlign: "center" }}>
                <Button
                  variant="contained"
                  onClick={() => navigate(-1)}
                  sx={{
                    bgcolor: "#4CAF50",
                    color: "#fff",
                    fontWeight: "bold",
                    borderRadius: 30,
                    px: 6,
                    py: 1.5,
                    "&:hover": { bgcolor: "#388E3C" },
                  }}
                >
                  กลับ
                </Button>
              </Box>
            </>
          )}
        </Box>
      </AppLayout>
    </Box>
  );
};

export default DriverRatingSummary;
