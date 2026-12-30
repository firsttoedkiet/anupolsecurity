import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  Divider,
  Button,
  CircularProgress,
  Chip,
} from "@mui/material";
import { useParams, useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";
import * as Icon from "@mui/icons-material";
import { formatMoney } from "../../../utils/formatMoney";

interface RentalOrderData {
  id: number;
  name: string;
  status: string;
  price: number | null;
  quotation_image: string | null;
  signed_quotation_image: string | null;
  time_slots: Array<{
    name: string;
    start_date: string | null;
    end_date: string | null;
    pickup_time: string | null;
    overnight: boolean;
    overnight_days: number;
  }>;
  pickup_location: {
    name: string | null;
    address: string | null;
    lat: number | null;
    lng: number | null;
  };
  dropoff_location: {
    name: string | null;
    address: string | null;
    lat: number | null;
    lng: number | null;
  };
  stop_points: Array<{
    name: string | null;
    address: string | null;
    lat: number | null;
    lng: number | null;
  }>;
  vehicle_info: Array<{
    type_id: number | null;
    type: string | null;
    name: string | null;
    count: number;
    seats: number | null;
    passengers: number | null;
  }>;
  coordinators: Array<{
    type: string;
    type_label: string;
    name: string;
    phone: string;
  }>;
  special_requests: Array<{
    details: string;
  }>;
  assigned_cars: Array<{
    id: string | number;
    name: string;
    image: string;
    license_plate: string;
    license_province: string;
    seats: number;
    model: string;
    year: string;
    tax_expiry: string;
    insurance_type: string;
    insurance_expiry: string;
    drivers: Array<{
      name: string;
      type: string;
      phone: string;
      avatar: string;
    }>;
  }>;
  can_track: boolean;
  track_token: string | null;
}

const RentalOrderDetail = () => {
  const { orderId } = useParams<{ orderId: string }>();
  const navigate = useNavigate();
  const { Get } = useContext(HttpContext);
  const [order, setOrder] = useState<RentalOrderData | null>(null);
  const [loading, setLoading] = useState(true);

  const { auth } = useContext(MainContext);

  useEffect(() => {
    if (orderId) {
      Get(`rental-orders/${orderId}`)
        .then((res) => {
          if (res.data?.success) {
            setOrder(res.data.data);
          }
        })
        .catch(() => {})
        .finally(() => setLoading(false));
    }
  }, [orderId, Get]);

  const timeSlot = order?.time_slots?.[0];
  const isPending = order?.status === "pending" || order?.status === "draft";

  const handleTrack = () => {
    if (order?.track_token && orderId) {
      navigate(`/track-rental/${orderId}?token=${order.track_token}`);
    } else if (orderId) {
      navigate(`/track-rental/${orderId}`);
    }
  };

  return (
    <Box sx={{ bgcolor: "#fff", minHeight: "150vh", pb: 4 }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{ minHeight: "100vh" }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          greeting="สวัสดี"
          showEdit={true}
          showHistoryButton={true}
          containerSx={{ mb: 7 }}
        />

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : !order ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <Typography color="text.secondary">ไม่พบรายการจอง</Typography>
          </Box>
        ) : (
          <>
            {/* กล่องข้อมูลการจอง */}
            <Box
              sx={{
                width: "100%",
                display: "flex",
                justifyContent: "center",
                mt: 3,
                mb: 2,
                zIndex: 10,
                position: "relative",
              }}
            >
              <Box
                sx={{
                  width: "100%",
                  maxWidth: 400,
                  borderRadius: 3,
                  border: "1px solid #ddd",
                  px: 3,
                  py: 4,
                  bgcolor: "#fff",
                  boxShadow: 2,
                }}
              >
                <Typography
                  variant="h6"
                  align="center"
                  sx={{
                    fontWeight: "bold",
                    color: isPending ? "#f57c00" : "#1976d2",
                  }}
                >
                  {isPending ? "รออนุมัติ" : "จองสำเร็จ"}
                </Typography>

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />

                <Box sx={{ display: "flex", justifyContent: "center" }}>
                  <Box sx={{ px: 2 }}>
                    <Typography sx={{ color: "green", fontWeight: "bold" }}>
                      {order.name || "รถเช่าเหมา"}
                    </Typography>
                    <Chip
                      label="เช่าเหมา"
                      sx={{
                        bgcolor: "#e3f2fd",
                        color: "#1976d2",
                        fontWeight: "bold",
                        mt: 1,
                      }}
                    />
                  </Box>
                </Box>

                {/* ปุ่มติดตามรถ (ถ้าสามารถติดตามได้) */}
                {order.can_track && (
                  <Box sx={{ mt: 3, mx: 4 }}>
                    <Button
                      fullWidth
                      variant="contained"
                      disableElevation
                      startIcon={<Icon.LocationOn />}
                      sx={{
                        bgcolor: "#4caf50",
                        color: "#fff",
                        fontWeight: "bold",
                        fontSize: 16,
                        borderRadius: 3,
                        py: 1.2,
                        "&:hover": {
                          bgcolor: "#45a049",
                        },
                      }}
                      onClick={handleTrack}
                    >
                      ดูตำแหน่งรถ
                    </Button>
                  </Box>
                )}

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />

                {/* ข้อมูลวันที่และเวลา */}
                {timeSlot && (
                  <>
                    {timeSlot.start_date && (
                      <Box
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          py: 2,
                          mx: 4,
                        }}
                      >
                        <Typography
                          sx={{
                            fontWeight: "bold",
                            textDecoration: "underline",
                            color: "#000",
                          }}
                        >
                          วันที่เริ่มต้น
                        </Typography>
                        <Typography sx={{ color: "#000" }}>
                          {timeSlot.start_date}
                        </Typography>
                      </Box>
                    )}

                    {timeSlot.end_date && (
                      <Box
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          py: 2,
                          mx: 4,
                        }}
                      >
                        <Typography
                          sx={{
                            fontWeight: "bold",
                            textDecoration: "underline",
                            color: "#000",
                          }}
                        >
                          วันที่สิ้นสุด
                        </Typography>
                        <Typography sx={{ color: "#000" }}>
                          {timeSlot.end_date}
                        </Typography>
                      </Box>
                    )}

                    {timeSlot.pickup_time && (
                      <Box
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          py: 2,
                          mx: 4,
                        }}
                      >
                        <Typography
                          sx={{
                            fontWeight: "bold",
                            textDecoration: "underline",
                            color: "#000",
                          }}
                        >
                          เวลา pickup
                        </Typography>
                        <Typography sx={{ color: "#000" }}>
                          {timeSlot.pickup_time} น.
                        </Typography>
                      </Box>
                    )}

                    {timeSlot.overnight && (
                      <Box
                        sx={{
                          display: "flex",
                          justifyContent: "space-between",
                          py: 2,
                          mx: 4,
                        }}
                      >
                        <Typography
                          sx={{
                            fontWeight: "bold",
                            textDecoration: "underline",
                            color: "#000",
                          }}
                        >
                          ค้างคืน
                        </Typography>
                        <Typography sx={{ color: "#000" }}>
                          {timeSlot.overnight_days} คืน
                        </Typography>
                      </Box>
                    )}
                  </>
                )}

                {/* สถานที่ pickup */}
                {order.pickup_location?.name && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 1,
                        }}
                      >
                        จุดรับ
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {order.pickup_location.name}
                      </Typography>
                    </Box>
                  </>
                )}

                {/* สถานที่ dropoff */}
                {order.dropoff_location?.name && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 1,
                        }}
                      >
                        จุดส่ง
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {order.dropoff_location.name}
                      </Typography>
                    </Box>
                  </>
                )}

                {/* จุดแวะ */}
                {order.stop_points && order.stop_points.length > 0 && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 1,
                        }}
                      >
                        จุดแวะ
                      </Typography>
                      {order.stop_points.map((point, idx) => (
                        <Typography key={idx} sx={{ color: "#000", mb: 0.5 }}>
                          {idx + 1}. {point.name || "-"}
                        </Typography>
                      ))}
                    </Box>
                  </>
                )}

                {/* ข้อมูลรถ */}
                {order.vehicle_info && order.vehicle_info.length > 0 && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 1,
                        }}
                      >
                        ประเภทรถ
                      </Typography>
                      {order.vehicle_info.map((vehicle, idx) => (
                        <Box key={idx} sx={{ mb: 1 }}>
                          <Typography sx={{ color: "#000" }}>
                            {vehicle.name} ({vehicle.count} คัน)
                          </Typography>
                          {vehicle.seats && (
                            <Typography sx={{ color: "#666", fontSize: 14 }}>
                              จำนวนที่นั่ง: {vehicle.seats} ที่นั่ง
                            </Typography>
                          )}
                        </Box>
                      ))}
                    </Box>
                  </>
                )}

                {/* รถที่จัดสรร */}
                {order.assigned_cars && order.assigned_cars.length > 0 && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 2,
                        }}
                      >
                        รถที่จัดสรร
                      </Typography>
                      {order.assigned_cars.map((car, idx) => (
                        <Box
                          key={idx}
                          sx={{
                            bgcolor: "#f9f9f9",
                            borderRadius: 2,
                            p: 2,
                            mb: 2,
                          }}
                        >
                          <Typography sx={{ fontWeight: "bold", color: "#000" }}>
                            {car.name}
                          </Typography>
                          <Typography sx={{ color: "#666", fontSize: 14 }}>
                            ทะเบียน: {car.license_plate}
                          </Typography>
                          {car.drivers && car.drivers.length > 0 && (
                            <Box sx={{ mt: 1 }}>
                              {car.drivers.map((driver, dIdx) => (
                                <Typography
                                  key={dIdx}
                                  sx={{ color: "#666", fontSize: 14 }}
                                >
                                  {driver.type}: {driver.name} (
                                  {driver.phone})
                                </Typography>
                              ))}
                            </Box>
                          )}
                        </Box>
                      ))}
                    </Box>
                  </>
                )}

                {/* ผู้ประสานงาน */}
                {order.coordinators && order.coordinators.length > 0 && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box sx={{ px: 4, py: 2 }}>
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          color: "#2E3A8C",
                          mb: 1,
                        }}
                      >
                        ผู้ประสานงาน
                      </Typography>
                      {order.coordinators.map((coord, idx) => (
                        <Box key={idx} sx={{ mb: 1 }}>
                          <Typography sx={{ color: "#000" }}>
                            {coord.type_label}: {coord.name}
                          </Typography>
                          <Typography sx={{ color: "#666", fontSize: 14 }}>
                            โทร: {coord.phone}
                          </Typography>
                        </Box>
                      ))}
                    </Box>
                  </>
                )}

                {/* คำขอพิเศษ */}
                {order.special_requests &&
                  order.special_requests.length > 0 && (
                    <>
                      <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                      <Box sx={{ px: 4, py: 2 }}>
                        <Typography
                          sx={{
                            fontWeight: "bold",
                            color: "#2E3A8C",
                            mb: 1,
                          }}
                        >
                          คำขอพิเศษ
                        </Typography>
                        {order.special_requests.map((request, idx) => (
                          <Typography key={idx} sx={{ color: "#000", mb: 0.5 }}>
                            • {request.details}
                          </Typography>
                        ))}
                      </Box>
                    </>
                  )}

                {/* ราคา */}
                {order.price && (
                  <>
                    <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />
                    <Box
                      sx={{
                        display: "flex",
                        justifyContent: "space-between",
                        py: 2,
                        mx: 4,
                      }}
                    >
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          textDecoration: "underline",
                          color: "#000",
                        }}
                      >
                        ราคา
                      </Typography>
                      <Typography sx={{ color: "#000", fontWeight: "bold" }}>
                        {formatMoney(order.price)} บาท
                      </Typography>
                    </Box>
                  </>
                )}

                <Divider sx={{ mt: 2, mb: 2, mx: 4, borderBottomWidth: 2 }} />
              </Box>
            </Box>
          </>
        )}
      </AppLayout>
    </Box>
  );
};

export default RentalOrderDetail;
