import { useState, useEffect, useContext } from "react";
import { useNavigate, useParams } from "react-router-dom";
import { Box, Typography, Chip, CircularProgress } from "@mui/material";
import * as Icon from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import taskClose from "../../../assets/icon/taskClose.png";
import taskPending from "../../../assets/icon/taskPending.png";
import { HttpContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import {
  MapContainer,
  TileLayer,
  Marker,
  Polyline,
  useMap,
  Popup,
} from "react-leaflet";
import "leaflet/dist/leaflet.css";
import * as IconInMap from "@/utils/leafletConfig";
type Station = {
  index: number;
  name: string;
  description: string;
  time: string | null;
  lat: number | null;
  lng: number | null;
};

function MapBoundsFitter({ stations }: { stations: Station[] }) {
  const map = useMap();

  useEffect(() => {
    const bounds: [number, number][] = [];

    stations.forEach((s) => {
      if (s.lat !== null && s.lng !== null) {
        bounds.push([s.lat, s.lng]);
      }
    });

    if (bounds.length > 0) {
      map.fitBounds(bounds, { padding: [40, 40] });
    }
  }, [map, stations]);

  return null;
}

const HistoryRouteDriver = () => {
  const navigate = useNavigate();
  const { routeId } = useParams();
  const { Get } = useContext(HttpContext);

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState<string | null>(null);
  const [tripDetail, setTripDetail] = useState<{
    title?: string;
    date?: string;
    subRouteDetail?: string;
    fromLocation?: { address?: string; detail?: string };
    toLocation?: { address?: string };
    booking_type?: string;
  }>({});
  const [taskData] = useState<{
    status?: string;
    statusColor?: string;
  } | null>(null);
  const [stations, setStations] = useState<Station[]>([]);
  const [routePath, setRoutePath] = useState<[number, number][]>([]);

  useEffect(() => {
    const detailId = routeId;
    if (!detailId) {
      setError("ไม่พบข้อมูลเส้นทาง");
      setLoading(false);
      return;
    }

    const fetchDetail = async () => {
      setLoading(true);
      try {
        const res = await Get(`driver/tasks/${detailId}/route-stations`);
        if (res?.data?.success && res.data.data) {
          const d = res.data.data;
          const stationsData = Array.isArray(d.stations) ? d.stations : [];

          const mappedStations: Station[] = stationsData.map((s: { index?: number; name?: string; description?: string; time?: string | null; lat?: number | null; lng?: number | null; }, idx: number) => ({
            index: typeof s.index === "number" ? s.index : idx,
            name: s.name ?? "",
            description: s.description ?? "",
            time: s.time ?? null,
            lat: typeof s.lat === "number" ? s.lat : null,
            lng: typeof s.lng === "number" ? s.lng : null,
          }));

          const fromStation = mappedStations[0]?.name;
          const toStation = mappedStations[mappedStations.length - 1]?.name;

          setStations(mappedStations);

          // คำนวณเส้นทางตามถนนด้วย OSRM ถ้ามีพิกัดอย่างน้อย 2 จุด
          const stationsWithCoords = mappedStations.filter(
            (s) => s.lat !== null && s.lng !== null
          );

          if (stationsWithCoords.length >= 2) {
            try {
              const coordinates = stationsWithCoords
                .map((s) => `${s.lng},${s.lat}`)
                .join(";");
              const osrmUrl = `https://router.project-osrm.org/route/v1/driving/${coordinates}?overview=full&geometries=geojson`;
              const resp = await fetch(osrmUrl);
              const data = await resp.json();

              if (data.code === "Ok" && data.routes && data.routes.length > 0) {
                const coords = data.routes[0].geometry?.coordinates;
                const geoCoords: [number, number][] = Array.isArray(coords)
                  ? coords
                      .filter((c): c is [number, number] => c != null && Array.isArray(c) && c.length >= 2)
                      .map((c) => [c[1], c[0]])
                  : [];
                setRoutePath(geoCoords);
              } else {
                // fallback ใช้เส้นตรงเชื่อมสถานี
                setRoutePath(
                  stationsWithCoords.map(
                    (s) => [s.lat as number, s.lng as number]
                  )
                );
              }
            } catch {
              setRoutePath(
                stationsWithCoords.map(
                  (s) => [s.lat as number, s.lng as number]
                )
              );
            }
          } else {
            setRoutePath([]);
          }
          setTripDetail({
            title: d.route_name || d.route_code || "เส้นทาง",
            date: d.date || "",
            subRouteDetail: d.booking_type ? `(${d.booking_type})` : "",
            fromLocation: { address: fromStation, detail: "" },
            toLocation: { address: toStation },
            booking_type: d.booking_type,
          });
        } else {
          setError("ไม่พบข้อมูลเส้นทาง");
        }
      } catch (e) {
        console.error(e);
        setError("โหลดข้อมูลไม่สำเร็จ");
      } finally {
        setLoading(false);
      }
    };

    fetchDetail();
  }, [Get, routeId]);

  if (loading) {
    return (
      <Box sx={{ p: 3, display: "flex", justifyContent: "center" }}>
        <CircularProgress />
      </Box>
    );
  }

  if (error) {
    return (
      <Box sx={{ p: 3 }}>
        <Typography color="error" align="center">
          {error}
        </Typography>
      </Box>
    );
  }

  const handleSettingClick = () => {
    navigate(GUARD_PROFILE_PATH);
  };

  return (
    <Box sx={{ bgcolor: "#f5f5f5", height: "100vh", overflowY: "auto" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        onSettingClick={handleSettingClick}
        containerSx={{
          height: "auto",
          overflowY: "auto",
          position: "relative",
          minHeight: "100%",
        }}
      >
        {/* Header */}
        <Box sx={{ px: { xs: 2, sm: 3 } }}>
          <ProfileComponent
            profileImage={profileImage}
            showName={true}
            greeting="สวัสดี"
            showEdit={true}
            containerSx={{ mt: 3, mr: { xs: 30, sm: 20 } }}
          />
          {/* ส่วนแสดงเส้นทางและสถานะงาน */}
          <Box
            sx={{
              display: "flex",
              justifyContent: "space-between",
              alignItems: "center",
              mt: 10,
            }}
          >
            <Typography sx={{ color: "#607D8B", fontSize: 14 }}>
              <b>สายรถ &gt; </b> เส้นทางเดินรถของคุณ
            </Typography>

            {/* แสดง Chip สถานะเฉพาะเมื่อมีข้อมูล taskData */}
            {taskData && (
              <Chip
                avatar={
                  <Box
                    component="img"
                    src={
                      (taskData.status || "").includes("ปิด")
                        ? taskClose
                        : taskPending
                    }
                    alt={taskData.status}
                    sx={{
                      width: 20,
                      height: 20,
                      borderRadius: "50%",
                      ml: 0.5,
                    }}
                  />
                }
                label={taskData.status}
                sx={{
                  backgroundColor: taskData.statusColor,
                  color: "white",
                  fontSize: 12,
                  "& .MuiChip-avatar": {
                    width: 20,
                    height: 20,
                  },
                }}
              />
            )}
          </Box>
        </Box>

        {/* Trip Detail */}
        <Box
          sx={{
            mt: 3,
            mx: "auto",
            width: {
              xs: "90%",
              sm: "80%",
              md: "70%",
              lg: "60%",
            },
            maxWidth: {
              xs: "100%",
              sm: 600,
              md: 800,
              lg: 1000,
            },
            px: {
              xs: 5,
              sm: 5,
              md: 7,
              lg: 10,
            },
            py: {
              xs: 5,
              sm: 5,
              md: 6,
              lg: 7,
            },
            bgcolor: "#fff",
            borderRadius: 3,
            boxShadow: 2,
          }}
        >
          {/* Trip Header */}
          <Box
            sx={{
              p: 3,
              pb: 2,
              display: "flex",
              justifyContent: "space-between",
              alignItems: "center",
            }}
          >
            <Box>
              <Typography
                sx={{ fontWeight: "bold", fontSize: 18, color: "#333" }}
              >
                {tripDetail.title || "เส้นทาง"}
              </Typography>
              {tripDetail.subRouteDetail && (
                <Typography sx={{ fontSize: 14, color: "#666", mt: 0.5 }}>
                  {tripDetail.subRouteDetail}
                </Typography>
              )}
              <Typography sx={{ fontSize: 14, color: "#666", mt: 1 }}>
                {tripDetail.date || ""}
              </Typography>
            </Box>
            <Box
              sx={{
                width: 36,
                height: 36,
                backgroundColor: "#f5f5f5",
                borderRadius: "50%",
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
              }}
            >
              <Icon.Person sx={{ color: "#aaa", fontSize: 20 }} />
            </Box>
          </Box>

          {/* Map (Leaflet แสดงเฉพาะสถานีจาก Routes) */}
          <Box sx={{ width: "100%", height: 220, borderRadius: 3, overflow: "hidden", mb: 2 }}>
            {stations.length > 0 ? (
              <MapContainer
                style={{ width: "100%", height: "100%" }}
                center={[stations[0].lat || 13.7563, stations[0].lng || 100.5018]}
                zoom={12}
                scrollWheelZoom={false}
              >
                <TileLayer
                  url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                  attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                />
                <MapBoundsFitter stations={stations} />
                {stations.map((s) =>
                  s.lat !== null && s.lng !== null ? (
                    <Marker
                      key={s.index}
                      position={[s.lat, s.lng]}
                      icon={
                        s.index === 0
                          ? IconInMap.startIcon
                          : s.index === stations.length - 1
                          ? IconInMap.endIcon
                          : IconInMap.stationIcon
                      }
                    >
                      <Popup>
                        <Typography sx={{ fontWeight: 600, fontSize: 14 }}>
                          {s.name || "ไม่พบชื่อสถานี"}
                        </Typography>
                        {s.time && (
                          <Typography sx={{ fontSize: 12, color: "#555" }}>
                            เวลา: {s.time}
                          </Typography>
                        )}
                        {/* {s.description && (
                          <Typography sx={{ fontSize: 12, color: "#777" }}>
                            {s.description}
                          </Typography>
                        )} */}
                      </Popup>
                    </Marker>
                  ) : null
                )}
                <Polyline
                  positions={
                    routePath.length > 1
                      ? routePath
                      : stations
                          .filter((s) => s.lat !== null && s.lng !== null)
                          .map((s) => [s.lat as number, s.lng as number])
                  }
                  pathOptions={{ color: "#1976d2", weight: 4 }}
                />
              </MapContainer>
            ) : (
              <Box
                sx={{
                  width: "100%",
                  height: "100%",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "center",
                  bgcolor: "#e0f2f1",
                }}
              >
                <Typography sx={{ fontSize: 12, color: "#666" }}>
                  ไม่มีข้อมูลสถานีสำหรับแสดงแผนที่
                </Typography>
              </Box>
            )}
          </Box>

          {/* Route Information */}
          {/* <Box sx={{ px: 2, py: 1, display: 'flex', alignItems: 'center' }}>
            <Icon.DirectionsCar sx={{ color: "#777", mr: 1.5, fontSize: 20 }} />
            <Box>
              <Typography sx={{ fontSize: 14, color: "#444", fontWeight: 'medium' }}>
                {tripDetail.routeDetail}
              </Typography>
              <Typography sx={{ fontSize: 13, color: "#666" }}>
                {tripDetail.subRouteDetail}
              </Typography>
            </Box>
          </Box> */}

          {/* แสดงทุกสถานีตามลำดับ (ต้นทาง → สถานีกลางทาง → ปลายทาง) */}
          <Box sx={{ p: 4, pt: 0, position: "relative", my: 10 }}>
            {stations.length > 0 && (
              <Box
                sx={{
                  position: "absolute",
                  left: 26,
                  top: 28,
                  width: 2,
                  height: "calc(100% - 56px)",
                  bgcolor: "#e0e0e0",
                  zIndex: 1,
                }}
              />
            )}

            {stations.map((s, idx) => {
              const isFirst = idx === 0;
              const isLast = idx === stations.length - 1;

              return (
                <Box
                  key={s.index}
                  sx={{
                    display: "flex",
                    mb: idx === stations.length - 1 ? 0 : 3,
                    alignItems: "flex-start",
                    position: "relative",
                    zIndex: 2,
                  }}
                >
                  <Box
                    sx={{
                      width: 24,
                      height: 24,
                      borderRadius: "50%",
                      bgcolor: isFirst ? "#4CAF50" : isLast ? "#3F51B5" : "#90A4AE",
                      display: "flex",
                      alignItems: "center",
                      justifyContent: "center",
                      flexShrink: 0,
                      mr: 2,
                    }}
                  >
                    {isFirst ? (
                      <Icon.FiberManualRecord sx={{ color: "white", fontSize: 12 }} />
                    ) : isLast ? (
                      <Icon.LocationOn sx={{ color: "white", fontSize: 14 }} />
                    ) : (
                      <Icon.FiberManualRecord sx={{ color: "white", fontSize: 8 }} />
                    )}
                  </Box>

                  <Box sx={{ flex: 1 }}>
                    <Typography
                      sx={{
                        fontSize: 14,
                        fontWeight: isFirst || isLast ? "600" : "500",
                        color: "#333",
                      }}
                    >
                      {s.name || (isFirst ? "ไม่พบข้อมูลต้นทาง" : isLast ? "ไม่พบข้อมูลปลายทาง" : "ไม่พบชื่อสถานี")}
                    </Typography>
                    {s.time && (
                      <Typography
                        sx={{
                          fontSize: 13,
                          color: "#666",
                          mt: 0.3,
                          lineHeight: 1.4,
                        }}
                      >
                        เวลา: {s.time}
                      </Typography>
                    )}
                    {/* {s.description && (
                      <Typography
                        sx={{
                          fontSize: 12,
                          color: "#888",
                          mt: 0.3,
                          lineHeight: 1.4,
                        }}
                      >
                        {s.description}
                      </Typography>
                    )} */}
                  </Box>
                </Box>
              );
            })}
          </Box>
        </Box>
      </AppLayout>
    </Box>
  );
};

export default HistoryRouteDriver;
