import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Button,
  Divider,
  CircularProgress,
} from "@mui/material";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";

interface AppealDetailInfo {
  id: number;
  booking_type: string | null;
  booking_time: string | null;
  route_name: string | null;
}

interface AppealVehicleInfo {
  id: number;
  plate: string | null;
  type_name: string | null;
}

interface AppealDriverInfo {
  id: number;
  name: string | null;
  profile_image: string | null;
  phone: string | null;
}

interface AppealData {
  detail: AppealDetailInfo | null;
  vehicle: AppealVehicleInfo | null;
  driver: AppealDriverInfo | null;
}

const Appeal = () => {
  const navigate = useNavigate();
  const { busId } = useParams(); // busId = detailId
  const { Get } = useContext(HttpContext);
  const { auth, AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState<boolean>(true);
  const [data, setData] = useState<AppealData | null>(null);

  useEffect(() => {
    if (!busId) return;

    setLoading(true);
    Get(`appeals/detail/${busId}`)
      .then((res) => {
        if (res?.data?.success && res.data?.data) {
          setData(res.data.data as AppealData);
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถโหลดข้อมูลได้", "error");
        }
      })
      .catch((err) => {
        console.error("Appeal detail error:", err);
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      })
      .finally(() => setLoading(false));
  }, [busId, Get, AddAlert]);

  const driverName = data?.driver?.name ?? "-";
  const driverPhone = data?.driver?.phone ?? "-";
  const driverProfile = data?.driver?.profile_image || profileImage;
  const vehiclePlate = data?.vehicle?.plate ?? "-";
  const vehicleType = data?.vehicle?.type_name ?? "-";

  return (
    <Box sx={{ bgcolor: "#fff" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{ minHeight: "100vh", height: "auto" }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          userName={auth?.user?.name || "ผู้ใช้"}
          greeting="สวัสดี"
          showEdit={true}
          showHistoryButton={true}
          containerSx={{ mb: 7 }}
        />

        <Box
          sx={{
            width: "100%",
            display: "flex",
            justifyContent: "center",
            mt: 3,
            mb: 5,
            zIndex: 5,
            position: "relative",
          }}
        >
          <Box
            sx={{
              width: "100%",
              maxWidth: 400,
              borderRadius: 3,
              border: "1px solid #ddd",
              px: { xs: 3, sm: 5 },
              py: 4,
              bgcolor: "#fff",
              boxShadow: 2,
              zIndex: 2,
            }}
          >
            <Typography
              variant="h6"
              align="center"
              sx={{ fontWeight: "bold", color: "#000" }}
            >
              ข้อมูลคนขับ
            </Typography>

            {/* Loading */}
            {loading && (
              <Box sx={{ display: "flex", justifyContent: "center", py: 3 }}>
                <CircularProgress />
              </Box>
            )}

            {/* Content */}
            {!loading && (
              <>
                <Box
                  sx={{
                    display: "flex",
                    justifyContent: "center",
                    mb: 3,
                    mt: 2,
                  }}
                >
                  <ProfileComponent
                    profileImage={driverProfile}
                    showName={false}
                    centerLayout={true}
                    showEdit={false}
                    statusColor="#44b700"
                    avatarSize="100px"
                    containerSx={{
                      px: 0,
                      mb: 0,
                      justifyContent: "center",
                      width: "auto",
                    }}
                  />
                </Box>

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 3 }} />

                <Typography
                  align="left"
                  sx={{ color: "#4CAF50", fontWeight: "bold", mb: 3, ml: 10 }}
                >
                  {driverName}
                </Typography>
                <Typography
                  align="left"
                  sx={{ color: "#4CAF50", fontSize: 14, mb: 2, ml: 10 }}
                >
                  เบอร์โทร : {driverPhone}
                </Typography>
                <Typography
                  align="left"
                  sx={{ color: "#4CAF50", fontSize: 14, mb: 2, ml: 10 }}
                >
                  ทะเบียน : {vehiclePlate}
                </Typography>
                <Typography
                  align="left"
                  sx={{ color: "#4CAF50", fontSize: 14, mb: 5, ml: 10 }}
                >
                  ประเภทรถ : {vehicleType}
                </Typography>

                <Divider sx={{ my: 2, mx: 4, mb: 4, borderBottomWidth: 3 }} />

                <Box sx={{ display: "flex", gap: 2, mt: 3, mb: 5, mx: 5 }}>
                  <Button
                    fullWidth
                    variant="contained"
                    disableElevation
                    sx={{
                      bgcolor: "#FF9900",
                      color: "#fff",
                      fontWeight: "bold",
                      borderRadius: 4,
                      py: 1.5,
                      "&:hover": { bgcolor: "#F57C00" },
                    }}
                    onClick={() => navigate(`/appeal/review/history/${busId}`)}
                  >
                    ร้องเรียน
                  </Button>
                  <Button
                    fullWidth
                    variant="contained"
                    disableElevation
                    sx={{
                      bgcolor: "#4CAF50",
                      color: "#fff",
                      fontWeight: "bold",
                      borderRadius: 4,
                      py: 1.5,
                      "&:hover": { bgcolor: "#388E3C" },
                    }}
                    onClick={() => navigate(`/appeal/rate/${busId}`)}
                  >
                    ให้คะแนน
                  </Button>
                </Box>
              </>
            )}
          </Box>
        </Box>
      </AppLayout>
    </Box>
  );
};

export default Appeal;
