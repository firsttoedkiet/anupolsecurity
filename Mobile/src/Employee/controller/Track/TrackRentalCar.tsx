import { useContext, useEffect, useState, useCallback } from "react";
import { useParams, useNavigate, useSearchParams } from "react-router-dom";
import {
  Box,
  Typography,
  CircularProgress,
  Button,
  Card,
  CardContent,
} from "@mui/material";
import {
  MapContainer,
  TileLayer,
  Marker,
  Popup,
  Polyline,
  useMap,
  Tooltip,
} from "react-leaflet";
import L from "leaflet";
import "leaflet/dist/leaflet.css";
import { MainContext, HttpContext } from "@/context/Context";
import { EMPLOYEE_HOME_PATH } from "@/constants/employeePaths";
import AppLayout from "@/_layout/Applayout";
import * as Icon from "@mui/icons-material";
import * as IconInMap from "@/utils/leafletConfig";
import profileImage from "@/assets/icon/profile.png";

// โฟกัสกึ่งกลาง ระหว่าง สถานี และ ตำแหน่งรถ
function MapBoundsFitter({
  stations,
  currentLocation,
}: {
  stations: Station[];
  currentLocation: { lat: number; lng: number } | null;
}) {
  const map = useMap();

  useEffect(() => {
    const bounds: L.LatLngBoundsExpression = [];

    // เพิ่มสถานีทั้งหมด
    stations.forEach((s) => {
      bounds.push([s.lat, s.lng]);
    });

    // เพิ่มตำแหน่งรถ
    if (currentLocation) {
      bounds.push([currentLocation.lat, currentLocation.lng]);
    }

    if (bounds.length > 0) {
      map.fitBounds(bounds, { padding: [50, 50] });
    }
  }, [map, stations, currentLocation]);

  return null;
}

interface Station {
  index: number;
  name: string;
  description: string;
  time: string | null;
  lat: number;
  lng: number;
}

interface TrackData {
  vehicle: {
    id: number;
    number_car: string;
    registration_car: string;
    vehicle_type: {
      name: string;
    };
  };
  driver: {
    name: string;
    phone: string;
    profile_image: string;
  };
  route: {
    name: string;
    id: number;
  };
  booking: {
    type: string;
    time: string;
    date: string;
  };
  current_location: {
    lat: number;
    lng: number;
    speed: number;
    gps_time_bkk: string;
  } | null;
  stations: Station[];
  route_path?: [number, number][];
  updated_at: string;
}

function TrackRentalCar() {
  const { orderId } = useParams<{ orderId: string }>();
  const navigate = useNavigate();
  const [searchParams] = useSearchParams();
  const { AddAlert } = useContext(MainContext);
  const { Get, ErrorResponse } = useContext(HttpContext);

  const token = searchParams.get("token");

  const [loading, setLoading] = useState(true);
  const [trackData, setTrackData] = useState<TrackData | null>(null);
  const [lastUpdate, setLastUpdate] = useState<Date>(new Date());
  const [routePath, setRoutePath] = useState<[number, number][] | null>(null);
  const [errorShown, setErrorShown] = useState(false);

  // ฟังก์ชันสำหรับดึงเส้นทางตามถนนจาก OSRM
  const fetchRouteFromOSRM = useCallback(async (stations: Station[]) => {
    if (stations.length < 2) return null;

    try {
      // สร้าง coordinates string สำหรับ OSRM API
      const coordinates = stations.map((s) => `${s.lng},${s.lat}`).join(";");

      const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson`;

      const response = await fetch(osrmUrl);
      const data = await response.json();

      if (data.code === "Ok" && data.routes && data.routes.length > 0) {
        // แปลง GeoJSON coordinates [lng, lat] เป็น [lat, lng] สำหรับ Leaflet
        const routeCoordinates = data.routes[0].geometry.coordinates.map(
          (coord: [number, number]) => [coord[1], coord[0]] as [number, number]
        );
        return routeCoordinates;
      }
    } catch (err) {
      console.error("OSRM routing error:", err);
    }
    return null;
  }, []);

  const fetchTrackData = useCallback(async () => {
    if (!orderId) return;

    try {
      const url = token
        ? `rental-orders/${orderId}/track-with-stations?token=${token}`
        : `rental-orders/${orderId}/track-with-stations`;

      const response = await Get(url);
      const data = response.data;

      if (data) {
        setTrackData(data);
        setLastUpdate(new Date());

        // ถ้ามี route_path จาก API ให้ใช้เลย
        if (data.route_path && Array.isArray(data.route_path)) {
          setRoutePath(data.route_path);
        } else if (data.stations && data.stations.length >= 2) {
          // ถ้าไม่มี ให้ดึงเส้นทางจาก OSRM
          const osrmRoute = await fetchRouteFromOSRM(data.stations);
          if (osrmRoute) {
            setRoutePath(osrmRoute);
          } else {
            // ถ้า OSRM ล้มเหลว ให้ใช้เส้นตรงเป็น fallback
            setRoutePath(
              data.stations.map(
                (s: Station) => [s.lat, s.lng] as [number, number]
              )
            );
          }
        }
      } else {
        AddAlert("ไม่พบข้อมูลการติดตาม", "warning");
      }
    } catch (err: unknown) {
      console.error("Fetch track data error:", err);
      const error = err as {
        response?: { status?: number; data?: { message?: string } };
        message?: string;
      };
      const errorMessage =
        error?.response?.data?.message || error?.message || "";
      
      if (!errorShown) {
        AddAlert(errorMessage || "ไม่สามารถดูตำแหน่งรถได้", "error");
        setErrorShown(true);
      }
    } finally {
      setLoading(false);
    }
  }, [
    orderId,
    token,
    Get,
    AddAlert,
    ErrorResponse,
    fetchRouteFromOSRM,
    errorShown,
  ]);

  useEffect(() => {
    fetchTrackData();
  }, [fetchTrackData]);

  useEffect(() => {
    const interval = setInterval(() => {
      fetchTrackData();
    }, 10000);
    return () => clearInterval(interval);
  }, [fetchTrackData]);

  if (loading) {
    return (
      <AppLayout title="ติดตามรถเช่าเหมา" showBackButton>
        <Box
          sx={{
            display: "flex",
            justifyContent: "center",
            alignItems: "center",
            minHeight: "80vh",
            flexDirection: "column",
            gap: 2,
          }}
        >
          <CircularProgress />
          <Typography>กำลังโหลดข้อมูล...</Typography>
        </Box>
      </AppLayout>
    );
  }

  if (!trackData) {
    return (
      <AppLayout title="ติดตามรถเช่าเหมา" showBackButton>
        <Box
          sx={{
            display: "flex",
            justifyContent: "center",
            alignItems: "center",
            minHeight: "80vh",
            flexDirection: "column",
            gap: 2,
          }}
        >
          <Icon.ErrorOutline sx={{ fontSize: 60, color: "#f44336" }} />
          <Typography variant="h6">ไม่พบข้อมูลการติดตาม</Typography>
          <Button
            variant="contained"
            onClick={() => navigate(EMPLOYEE_HOME_PATH)}
            sx={{ mt: 2 }}
          >
            กลับหน้าหลัก
          </Button>
        </Box>
      </AppLayout>
    );
  }

  const hasStations = trackData.stations && trackData.stations.length > 0;
  const hasCurrentLocation = trackData.current_location !== null;

  // กรณีไม่มีสถานี: แสดงแค่ตำแหน่งรถปัจจุบัน
  if (!hasStations && hasCurrentLocation) {
    const center: [number, number] = [
      trackData.current_location!.lat,
      trackData.current_location!.lng,
    ];

    return (
      <AppLayout title="ติดตามรถเช่าเหมา" showBackButton>
        <Box sx={{ width: "100%", maxWidth: 600, mx: "auto", p: 2 }}>
          {/* ข้อมูลรถ */}
          <Card sx={{ mb: 2 }}>
            <CardContent>
              <Typography variant="h6" gutterBottom>
                {trackData.route.name}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                ประเภท: {trackData.booking.type}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                วันที่: {new Date(trackData.booking.date).toLocaleDateString("th-TH")}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                เวลา: {trackData.booking.time} น.
              </Typography>
              <Typography variant="body2" color="text.secondary">
                ทะเบียน: {trackData.vehicle.registration_car}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                เบอร์รถ: {trackData.vehicle.number_car}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                คนขับ: {trackData.driver.name}
              </Typography>
              <Typography variant="body2" color="text.secondary">
                เบอร์โทร: {trackData.driver.phone}
              </Typography>
              <Typography variant="body2" color="success.main" sx={{ mt: 1 }}>
                ความเร็ว: {trackData.current_location!.speed} km/h
              </Typography>
              <Typography variant="caption" color="text.disabled">
                อัพเดทล่าสุด: {new Date(lastUpdate).toLocaleTimeString("th-TH")}
              </Typography>
            </CardContent>
          </Card>

          {/* แผนที่แสดงแค่ตำแหน่งรถ */}
          <Box
            sx={{
              height: "500px",
              borderRadius: 2,
              overflow: "hidden",
              border: "1px solid #ddd",
            }}
          >
            <MapContainer
              center={center}
              zoom={15}
              style={{ height: "100%", width: "100%" }}
              scrollWheelZoom={true}
            >
              <TileLayer
                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
              />
              <Marker position={center} icon={IconInMap.busIcon}>
                <Tooltip direction="top" permanent>
                  {trackData.route.name} ({trackData.vehicle.number_car})
                </Tooltip>
                <Popup>
                  <Box sx={{ minWidth: 200 }}>
                    <Typography variant="subtitle2" fontWeight="bold">
                      {trackData.vehicle.number_car}
                    </Typography>
                    <Typography variant="body2">
                      {trackData.route.name}
                    </Typography>
                    <Typography variant="body2" color="success.main">
                      ความเร็ว: {trackData.current_location!.speed} km/h
                    </Typography>
                  </Box>
                </Popup>
              </Marker>
            </MapContainer>
          </Box>

          <Button
            variant="outlined"
            fullWidth
            startIcon={<Icon.Refresh />}
            onClick={fetchTrackData}
            sx={{ mt: 2 }}
          >
            รีเฟรชตำแหน่ง
          </Button>
        </Box>
      </AppLayout>
    );
  }

  // กรณีไม่มีตำแหน่งรถปัจจุบัน
  if (!hasCurrentLocation) {
    return (
      <AppLayout title="ติดตามรถเช่าเหมา" showBackButton>
        <Box
          sx={{
            display: "flex",
            justifyContent: "center",
            alignItems: "center",
            minHeight: "80vh",
            flexDirection: "column",
            gap: 2,
          }}
        >
          <Icon.ErrorOutline sx={{ fontSize: 60, color: "#f44336" }} />
          <Typography variant="h6">ไม่พบข้อมูลตำแหน่งรถ</Typography>
          <Typography variant="body2" color="text.secondary">
            รถคันนี้ยังไม่มีระบบ GPS หรือไม่สามารถติดต่อได้
          </Typography>
          <Button
            variant="contained"
            onClick={() => navigate(EMPLOYEE_HOME_PATH)}
            sx={{ mt: 2 }}
          >
            กลับหน้าหลัก
          </Button>
        </Box>
      </AppLayout>
    );
  }

  // กรณีมีสถานี: แสดงเส้นทาง + สถานี + ตำแหน่งรถ
  const allLats = trackData.stations.map((s) => s.lat);
  const allLngs = trackData.stations.map((s) => s.lng);

  // เพิ่มตำแหน่งรถปัจจุบันในการคำนวณ center
  if (trackData.current_location) {
    allLats.push(trackData.current_location.lat);
    allLngs.push(trackData.current_location.lng);
  }

  // โฟกัสตำแหน่งรถ
  const center: [number, number] = trackData.current_location
    ? [trackData.current_location.lat, trackData.current_location.lng]
    : [trackData.stations[0].lat, trackData.stations[0].lng];

  // ใช้ route_path ถ้ามี (เส้นทางตามถนน) ถ้าไม่มีให้ใช้เส้นตรงระหว่างสถานี
  const polylinePositions: [number, number][] = routePath
    ? routePath
    : trackData.stations.map((s) => [s.lat, s.lng] as [number, number]);

  return (
    <AppLayout title="ติดตามรถเช่าเหมา" showBackButton>
      <Box sx={{ width: "100%", maxWidth: 800, mx: "auto", p: 2 }}>
        {/* ข้อมูลรถ */}
        <Card sx={{ mb: 2 }}>
          <CardContent>
            <Typography variant="h6" gutterBottom>
              {trackData.route.name}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              ประเภท: {trackData.booking.type}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              วันที่: {new Date(trackData.booking.date).toLocaleDateString("th-TH")}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              เวลา: {trackData.booking.time} น.
            </Typography>
            <Typography variant="body2" color="text.secondary">
              ทะเบียน: {trackData.vehicle.registration_car}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              เบอร์รถ: {trackData.vehicle.number_car}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              คนขับ: {trackData.driver.name}
            </Typography>
            <Typography variant="body2" color="text.secondary">
              เบอร์โทร: {trackData.driver.phone}
            </Typography>
            {trackData.current_location && (
              <Typography variant="body2" color="success.main" sx={{ mt: 1 }}>
                ความเร็ว: {trackData.current_location.speed} km/h
              </Typography>
            )}
            <Typography variant="caption" color="text.disabled">
              อัพเดทล่าสุด: {new Date(lastUpdate).toLocaleTimeString("th-TH")}
            </Typography>
          </CardContent>
        </Card>

        <Box
          sx={{
            height: "70vh",
            borderRadius: 2,
            overflow: "hidden",
            border: "1px solid #ddd",
            mb: 2,
          }}
        >
          <MapContainer
            center={center}
            zoom={13}
            style={{ height: "100%", width: "100%" }}
            scrollWheelZoom={true}
          >
            <TileLayer
              attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
              url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
            />

            {/* เส้นทาง */}
            <Polyline
              positions={polylinePositions}
              color="#1565c0"
              weight={4}
              opacity={0.7}
            />

            {/* สถานีเริ่มต้น */}
            {trackData.stations.length > 0 && (
              <Marker
                position={[trackData.stations[0].lat, trackData.stations[0].lng]}
                icon={IconInMap.startIcon}
              >
                <Tooltip direction="top" permanent>
                  {trackData.stations[0].name}
                </Tooltip>
                <Popup>
                  <strong>จุดรับ</strong>
                  <br />
                  {trackData.stations[0].name}
                  <br />
                  {trackData.stations[0].time &&
                    `เวลา: ${trackData.stations[0].time} น.`}
                </Popup>
              </Marker>
            )}

            {/* สถานีปลายทาง */}
            {trackData.stations.length > 1 && (
              <Marker
                position={[
                  trackData.stations[trackData.stations.length - 1].lat,
                  trackData.stations[trackData.stations.length - 1].lng,
                ]}
                icon={IconInMap.endIcon}
              >
                <Tooltip direction="top" permanent>
                  {trackData.stations[trackData.stations.length - 1].name}
                </Tooltip>
                <Popup>
                  <strong>จุดส่ง</strong>
                  <br />
                  {trackData.stations[trackData.stations.length - 1].name}
                </Popup>
              </Marker>
            )}

            {/* สถานีกลางทาง (จุดแวะ) */}
            {trackData.stations.slice(1, -1).map((station, idx) => (
              <Marker
                key={idx}
                position={[station.lat, station.lng]}
                icon={IconInMap.stationIcon}
              >
                <Tooltip direction="top" permanent>
                  {station.name}
                </Tooltip>
                <Popup>
                  <strong>{station.name}</strong>
                  <br />
                  {station.time && `เวลา: ${station.time} น.`}
                  <br />
                  {station.description && `${station.description}`}
                </Popup>
              </Marker>
            ))}

            {/* ตำแหน่งรถปัจจุบัน */}
            {trackData.current_location && (
              <Marker
                position={[
                  trackData.current_location.lat,
                  trackData.current_location.lng,
                ]}
                icon={IconInMap.busIcon}
              >
                <Popup>
                  <Box
                    sx={{
                      minWidth: 200,
                      "& .MuiTypography-root": {
                        margin: 0,
                      },
                    }}
                  >
                    {/* ส่วนโปรไฟล์ */}
                    <Box
                      sx={{
                        display: "flex",
                        flexDirection: "column",
                        alignItems: "center",
                        gap: 1,
                        pb: 1,
                        mb: 1,
                        borderBottom: "1px solid #e0e0e0",
                      }}
                    >
                      <Box
                        component="img"
                        src={trackData.driver.profile_image || profileImage}
                        alt={trackData.driver.name || "driver"}
                        sx={{
                          width: 72,
                          height: 72,
                          borderRadius: "50%",
                          objectFit: "cover",
                        }}
                      />
                      <Typography
                        variant="subtitle1"
                        fontWeight={700}
                        textAlign="center"
                      >
                        {trackData.driver.name || "-"}
                      </Typography>
                    </Box>

                    {/* ส่วนรายละเอียด */}
                    <Box
                      sx={{
                        display: "grid",
                        gridTemplateColumns: "80px 1fr",
                        rowGap: 0.5,
                        columnGap: 1,
                      }}
                    >
                      <Typography variant="body2" color="text.secondary">
                        เบอร์รถ:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.vehicle.number_car}
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        ประเภท:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.booking.type}
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        เวลา:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.booking.time} น.
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        ประเภทรถ:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.vehicle.vehicle_type.name}
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        ทะเบียน:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.vehicle.registration_car}
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        เบอร์โทร:
                      </Typography>
                      <Typography variant="body2">
                        {trackData.driver.phone}
                      </Typography>

                      <Typography variant="body2" color="text.secondary">
                        ความเร็ว:
                      </Typography>
                      <Typography variant="body2" color="success.main">
                        {trackData.current_location.speed} km/h
                      </Typography>
                    </Box>
                  </Box>
                </Popup>
              </Marker>
            )}

            {/* โฟกัสกึ่งกลาง ระหว่าง สถานี และ ตำแหน่งรถ */}
            <MapBoundsFitter
              stations={trackData.stations}
              currentLocation={trackData.current_location}
            />
          </MapContainer>
        </Box>

        <Typography
          variant="caption"
          color="text.disabled"
          display="block"
          textAlign="center"
        >
          อัพเดทล่าสุด: {new Date(lastUpdate).toLocaleTimeString("th-TH")}
        </Typography>

        <Button
          variant="outlined"
          fullWidth
          startIcon={<Icon.Refresh />}
          onClick={fetchTrackData}
          sx={{ mt: 2 }}
        >
          รีเฟรชข้อมูล
        </Button>
      </Box>
    </AppLayout>
  );
}

export default TrackRentalCar;
