import {
  Box,
  Typography,
  Divider,
  Button,
  CircularProgress,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileFallback from "../../../assets/icon/profile.png";
import * as Icon from "@mui/icons-material";
import { useState, useEffect, useContext } from "react";
import { useParams, useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";

type DriverInfo = {
  name: string;
  profile_image?: string | null;
};

type VehicleInfo = {
  id: number;
  plate: string;
};

type DetailInfo = {
  id: number;
  booking_time?: string;
  booking_type?: string;
  route?: string;
};

type APIData = {
  id: number;
  title: string;
  description: string | null;
  images: string[];
  created_at: string;
  status: string;
  driver?: DriverInfo | null;
  vehicle?: VehicleInfo | null;
  detail?: DetailInfo | null;
};

const ShowReviewDriver = () => {
  const { id } = useParams();
  const navigate = useNavigate();

  const { Get } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [data, setData] = useState<APIData | null>(null);
  const [loading, setLoading] = useState<boolean>(true);

  // โหลดข้อมูลรายละเอียดร้องเรียน
  useEffect(() => {
    if (!id) return;
    setLoading(true);
    Get(`appeals/${id}`)
      .then((res) => {
        if (res?.data?.success) {
          setData(res.data.data as APIData);
        } else {
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
        }
      })
      .catch(() => {
        AddAlert("โหลดข้อมูลไม่สำเร็จ", "error");
      })
      .finally(() => setLoading(false));
  }, [id]);

  // ใช้ชื่อ/รูปโปรไฟล์
  const displayName = data?.driver?.name || auth?.user?.name || "ผู้ใช้";
  const profileImage =
    data?.driver?.profile_image || auth?.user?.profile_image || profileFallback;

  const handleBack = () => {
    const detailId = data?.detail?.id;
    if (detailId) {
      navigate(`/appeal/${detailId}`);
    } else {
      navigate(-1);
    }
  };

  return (
    <Box sx={{ bgcolor: "#fff", minHeight: "100vh", overflowY: "auto" }}>
      <AppLayout
        showLogo={false}
        showHeader
        showSetting
        contentSx={{
        overflowY: "auto",
      }}
      >
        {/* โปรไฟล์ส่วนบน */}
        <ProfileComponent
          profileImage={profileImage}
          userName={displayName}
          greeting="สวัสดี"
          containerSx={{ mb: 2, mt: 2 }}
        />

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : !data ? (
          <Box sx={{ px: 4, py: 6, textAlign: "center" }}>
            <Typography color="error">ไม่พบข้อมูลร้องเรียน</Typography>
            <Button
              variant="outlined"
              sx={{ mt: 2, borderRadius: 3 }}
              onClick={() => navigate(-1)}
            >
              กลับ
            </Button>
          </Box>
        ) : (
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
              mb: 8,
              mt: 4,
              border: "1px solid #e0e0e0",
            }}
          >
            {/* Header */}
            <Box
              sx={{
                display: "flex",
                justifyContent: "space-between",
                alignItems: "center",
                mb: 2,
              }}
            >
              <Typography sx={{ fontWeight: "bold", color: "#1A237E" }}>
                รายละเอียดร้องเรียน
              </Typography>
              <Typography sx={{ fontSize: 12, color: "#888" }}>
                {data.created_at
                  ? new Date(data.created_at).toLocaleString("th-TH")
                  : "-"}
              </Typography>
            </Box>

            {/* Topic */}
            <Typography
              sx={{
                fontSize: 14,
                display: "flex",
                alignItems: "center",
                gap: 1,
                color: "#1A237E",
                mb: 1,
              }}
            >
              <Icon.VerifiedUserOutlined
                sx={{ color: "#888" }}
                fontSize="small"
              />
              {data.title}
            </Typography>

            <Divider sx={{ my: 2, borderBottomWidth: 3 }} />

            {/* Detail */}
            <Typography sx={{ fontSize: 14, color: "#1A237E", mb: 3, px: 1 }}>
              {data.description || "-"}
            </Typography>

            <Divider sx={{ my: 2, borderBottomWidth: 3 }} />

            {/* Images */}
            {!!data.images?.length && (
              <>
                <Typography
                  sx={{
                    textAlign: "center",
                    fontSize: 14,
                    mb: 2,
                    color: "#1A237E",
                  }}
                >
                  แนบรูปประกอบ
                </Typography>
                {data.images.map((url, idx) => (
                  <Box
                    key={`evidence-${idx}`}
                    component="img"
                    src={url}
                    alt={`evidence-${idx}`}
                    sx={{
                      width: 400, // กำหนดความกว้าง 300px
                      height: 400, // กำหนดความสูง 300px
                      objectFit: "cover", // ครอบรูปให้พอดีกรอบ
                      mb: 2,
                      borderRadius: 2,
                      display: "block",
                      mx: "auto", // จัดกึ่งกลาง
                      border: "1px solid #e0e0e0",
                    }}
                  />
                ))}
                <Divider sx={{ my: 2, borderBottomWidth: 3 }} />
              </>
            )}

            {/* ปุ่มย้อนกลับ → ใช้ detail.id */}
            <Box sx={{ textAlign: "center", mt: 3 }}>
              <Button
                variant="contained"
                color="primary"
                onClick={handleBack}
                sx={{ borderRadius: 3, px: 4 }}
                startIcon={<Icon.ArrowBack />}
                disabled={!data?.detail?.id}
              >
                ย้อนกลับ
              </Button>
            </Box>
          </Box>
        )}
      </AppLayout>
    </Box>
  );
};

export default ShowReviewDriver;
