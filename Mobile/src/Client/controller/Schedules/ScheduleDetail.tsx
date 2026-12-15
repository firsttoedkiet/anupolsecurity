import {
  Avatar,
  Box,
  Card,
  Chip,
  CircularProgress,
  Link,
  Stack,
  Typography,
  Button,
  useTheme
} from "@mui/material";
import { 
  Phone, 
  Place, 
  CalendarMonth,
  AccessTime,
  Person,
  Map as MapIcon,
  SwapHoriz,
  GpsFixed,
  Directions
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_SCHEDULES_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

function getSubSiteInstruction(sub: Record<string, unknown>): string {
  const raw =
    (typeof sub.site_instruction === "string" && sub.site_instruction) ||
    (typeof sub.notes === "string" && sub.notes) ||
    "";
  return raw;
}

function getSubSiteMapUrl(sub: Record<string, unknown>): string | null {
  const latRaw = sub.latitude ?? sub.sub_latitude;
  const lngRaw = sub.longitude ?? sub.sub_longitude;
  const lat = typeof latRaw === "number" ? latRaw : parseFloat(String(latRaw ?? ""));
  const lng = typeof lngRaw === "number" ? lngRaw : parseFloat(String(lngRaw ?? ""));
  if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
    return null;
  }
  return `https://www.google.com/maps?q=${encodeURIComponent(String(lat))},${encodeURIComponent(String(lng))}`;
}

interface ScheduleDetailData {
  id: number;
  start_date?: string;
  end_date?: string;
  notes?: string | null;
  is_replacement?: boolean;
  replacement_assigned_at?: string | null;
  guard?: {
    id: number;
    name?: string;
    phone_number?: string | null;
    profile_image_url?: string | null;
  } | null;
  location?: {
    id: number;
    site_name?: string | null;
    location?: string | null;
    site_instruction?: string | null;
    latitude?: number | null;
    longitude?: number | null;
    radius?: number | null;
    sub_sites?: unknown[];
  } | null;
  duty_time?: { id: number; title?: string } | null;
  map_embed_url?: string | null;
  open_in_maps_url?: string | null;
}

const ClientScheduleDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<ScheduleDetailData | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(-1);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`client-portal/schedules/${id}`);
        const payload = res?.data?.data as ScheduleDetailData | undefined;
        if (!cancelled) {
          if (res?.data?.status === "success" && payload) {
            setData(payload);
          } else {
            AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
            navigate(-1);
          }
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          navigate(-1);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get, id, navigate]);

  const premiumCardSx = {
    borderRadius: "16px",
    border: "1px solid",
    borderColor: "rgba(59, 130, 246, 0.2)",
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
    boxShadow: isDark ? "none" : "0 8px 32px rgba(10,35,66,0.06)",
    overflow: "hidden"
  };

  const sectionHeaderSx = {
    p: 2,
    borderBottom: "1px solid",
    borderColor: isDark ? "rgba(255,255,255,0.05)" : "rgba(0,0,0,0.05)",
    bgcolor: isDark ? "rgba(255,255,255,0.02)" : "rgba(0,0,0,0.01)",
    display: "flex",
    alignItems: "center",
    gap: 1.5
  };

  const loc = data?.location;
  const subSites = Array.isArray(loc?.sub_sites) ? (loc?.sub_sites as Record<string, unknown>[]) : [];
  const hasDiffDates = data?.start_date !== data?.end_date;

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_SCHEDULES_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        <Box sx={{ py: 3 }}>
          <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
            รายละเอียดตารางเวร
          </Typography>
        </Box>
        
        {loading || !data ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            
            {/* Main Schedule Info (Hero) */}
            <Card elevation={0} sx={premiumCardSx}>
              <Box
                sx={{
                  background: isDark 
                    ? `linear-gradient(135deg, rgba(59, 130, 246, 0.2) 0%, rgba(10,35,66,0.8) 100%)`
                    : `linear-gradient(135deg, rgba(59, 130, 246, 0.15) 0%, rgba(255,255,255,1) 100%)`,
                  px: 2.5,
                  py: 3,
                  position: "relative"
                }}
              >
                {data.is_replacement && (
                  <Chip 
                    label="เข้าเวรแทน (กะแทน)" 
                    size="small" 
                    icon={<SwapHoriz sx={{ fontSize: "14px !important" }} />}
                    sx={{ 
                      position: "absolute", 
                      top: 16, 
                      right: 16, 
                      height: 24, 
                      fontSize: "0.7rem", 
                      fontWeight: 700, 
                      bgcolor: "#ef4444", 
                      color: "#fff",
                      border: "none",
                      "& .MuiChip-icon": { color: "#fff" }
                    }} 
                  />
                )}
                
                <Box sx={{ display: "flex", gap: 2, alignItems: "center", mb: 2 }}>
                  <Avatar
                    sx={{
                      width: 56,
                      height: 56,
                      bgcolor: "rgba(59, 130, 246, 0.15)",
                      color: "#3b82f6",
                      boxShadow: isDark ? "none" : "0 4px 10px rgba(59,130,246,0.1)"
                    }}
                  >
                    <CalendarMonth sx={{ fontSize: 32 }} />
                  </Avatar>
                  <Box>
                    <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                      วันที่ปฏิบัติงาน
                    </Typography>
                    <Typography variant="h6" fontWeight={800} sx={{ color: labelColor, lineHeight: 1.2 }}>
                      {hasDiffDates ? `${data.start_date} - ${data.end_date}` : data.start_date}
                    </Typography>
                  </Box>
                </Box>
                
                {data.duty_time?.title && (
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 1, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(255,255,255,0.6)", p: 1.5, borderRadius: "10px" }}>
                    <AccessTime sx={{ color: "#3b82f6", fontSize: 20 }} />
                    <Typography variant="body2" fontWeight={700} sx={{ color: labelColor }}>
                      เวลา: {data.duty_time.title}
                    </Typography>
                  </Box>
                )}
                
                {data.notes && (
                  <Box sx={{ mt: 2, p: 1.5, borderRadius: "10px", border: "1px dashed rgba(59, 130, 246, 0.3)", bgcolor: isDark ? "rgba(59, 130, 246, 0.05)" : "rgba(59, 130, 246, 0.03)" }}>
                    <Typography variant="caption" sx={{ color: "#3b82f6", fontWeight: 700, display: "block", mb: 0.5 }}>
                      หมายเหตุ:
                    </Typography>
                    <Typography variant="body2" sx={{ color: labelColor, whiteSpace: "pre-wrap" }}>
                      {data.notes}
                    </Typography>
                  </Box>
                )}
              </Box>
            </Card>

            {/* Guard Info */}
            {data.guard && (
              <Card elevation={0} sx={{
                ...premiumCardSx,
                borderColor: "rgba(44,165,141,0.2)"
              }}>
                <Box sx={sectionHeaderSx}>
                  <Person sx={{ color: accentTeal, fontSize: 24 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    เจ้าหน้าที่ผู้ปฏิบัติงาน
                  </Typography>
                </Box>
                <Box sx={{ p: 2.5 }}>
                  <Stack direction="row" spacing={2.5} alignItems="center">
                    <Avatar
                      src={resolveMediaUrl(data.guard.profile_image_url) || undefined}
                      alt={data.guard.name || "Guard"}
                      sx={{ 
                        width: 72, 
                        height: 72, 
                        border: "3px solid", 
                        borderColor: isDark ? "rgba(255,255,255,0.1)" : "#f8fafc",
                        boxShadow: "0 4px 12px rgba(0,0,0,0.08)"
                      }}
                    />
                    <Box sx={{ flex: 1, minWidth: 0 }}>
                      <Typography variant="h6" fontWeight={800} sx={{ color: labelColor, mb: 0.5 }}>
                        {data.guard.name ?? "ไม่ระบุชื่อ"}
                      </Typography>
                      {data.guard.phone_number && (
                        <Button 
                          variant="outlined" 
                          size="small"
                          href={`tel:${data.guard.phone_number}`}
                          startIcon={<Phone />}
                          sx={{ 
                            borderRadius: "20px",
                            textTransform: "none",
                            fontWeight: 700,
                            color: accentTeal,
                            borderColor: "rgba(44,165,141,0.5)",
                            "&:hover": {
                              bgcolor: "rgba(44,165,141,0.05)",
                              borderColor: accentTeal,
                            }
                          }}
                        >
                          {data.guard.phone_number}
                        </Button>
                      )}
                    </Box>
                  </Stack>
                </Box>
              </Card>
            )}

            {/* Location Info */}
            {loc && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={sectionHeaderSx}>
                  <Place sx={{ color: "#3b82f6", fontSize: 24 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    ไซต์ปฏิบัติงาน
                  </Typography>
                </Box>
                <Box sx={{ p: 2.5 }}>
                  <Typography variant="subtitle2" fontWeight={800} sx={{ color: labelColor, fontSize: "1.1rem" }}>
                    {loc.site_name ?? "ไม่ระบุชื่อไซต์"}
                  </Typography>
                  
                  {loc.location && (
                    <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5, lineHeight: 1.5 }}>
                      {loc.location}
                    </Typography>
                  )}
                  
                  {loc.site_instruction && (
                    <Box sx={{ mt: 2, p: 1.5, borderRadius: "10px", bgcolor: isDark ? "rgba(255,255,255,0.03)" : "#f8fafc" }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 700, display: "block", mb: 0.5 }}>
                        คำแนะนำ/จุดสังเกต:
                      </Typography>
                      <Typography variant="body2" sx={{ color: labelColor, whiteSpace: "pre-wrap" }}>
                        {loc.site_instruction}
                      </Typography>
                    </Box>
                  )}
                  
                  {(loc.latitude != null && loc.longitude != null) && (
                    <Box sx={{ display: "flex", gap: 2, mt: 2 }}>
                      <Chip 
                        icon={<GpsFixed sx={{ fontSize: "14px !important" }} />}
                        label={`${loc.latitude}, ${loc.longitude}`}
                        size="small"
                        sx={{ bgcolor: isDark ? "rgba(0,0,0,0.3)" : "rgba(0,0,0,0.04)" }}
                      />
                      {loc.radius != null && (
                        <Chip 
                          label={`รัศมี ${loc.radius} ม.`}
                          size="small"
                          sx={{ bgcolor: isDark ? "rgba(0,0,0,0.3)" : "rgba(0,0,0,0.04)" }}
                        />
                      )}
                    </Box>
                  )}
                </Box>
              </Card>
            )}

            {/* Map Presentation */}
            {(data.map_embed_url || data.open_in_maps_url) && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={sectionHeaderSx}>
                  <MapIcon sx={{ color: "#3b82f6", fontSize: 24 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    แผนที่
                  </Typography>
                </Box>
                <Box sx={{ p: data.map_embed_url ? 0 : 2 }}>
                  {data.map_embed_url && (
                    <Box
                      component="iframe"
                      title="แผนที่"
                      src={data.map_embed_url}
                      loading="lazy"
                      referrerPolicy="no-referrer-when-downgrade"
                      sx={{
                        width: "100%",
                        height: 280,
                        border: "none",
                        display: "block",
                        filter: isDark ? "invert(90%) hue-rotate(180deg)" : "none", // Simple dark mode for map if completely embedded
                      }}
                    />
                  )}
                  {data.open_in_maps_url && (
                    <Box sx={{ p: data.map_embed_url ? 2 : 0 }}>
                      <Button
                        variant="contained"
                        fullWidth
                        href={data.open_in_maps_url}
                        target="_blank"
                        rel="noopener noreferrer"
                        startIcon={<Directions />}
                        sx={{
                          bgcolor: "#3b82f6",
                          color: "#fff",
                          borderRadius: "10px",
                          fontWeight: 700,
                          py: 1,
                          boxShadow: "0 4px 12px rgba(59, 130, 246, 0.3)",
                          "&:hover": { bgcolor: "#2563eb" },
                        }}
                      >
                        นำทางผ่าน Google Maps
                      </Button>
                    </Box>
                  )}
                </Box>
              </Card>
            )}

            {/* Sub-sites list */}
            {subSites.length > 0 && (
              <Card elevation={0} sx={premiumCardSx}>
                <Box sx={{ ...sectionHeaderSx, borderBottom: "none" }}>
                  <Place sx={{ color: accentTeal, fontSize: 20 }} />
                  <Typography variant="subtitle1" fontWeight={800} sx={{ color: labelColor }}>
                    จุดย่อย / โซนลาดตระเวน ({subSites.length})
                  </Typography>
                </Box>
                <Box sx={{ p: 2, pt: 0 }}>
                  <Stack spacing={1.5}>
                    {subSites.map((sub, idx) => {
                      const row = sub as Record<string, unknown>;
                      const name =
                        typeof row.sub_site_name === "string" && row.sub_site_name
                          ? row.sub_site_name
                          : typeof row.name === "string" && row.name
                            ? row.name
                            : `จุด ${idx + 1}`;
                      const instruction = getSubSiteInstruction(row);
                      const radiusVal = row.radius;
                      const radiusStr =
                        radiusVal !== undefined && radiusVal !== null && String(radiusVal).trim() !== ""
                          ? String(radiusVal)
                          : null;
                      const latStr =
                        row.latitude !== undefined && row.latitude !== null && String(row.latitude).trim() !== ""
                          ? String(row.latitude)
                          : null;
                      const lngStr =
                        row.longitude !== undefined && row.longitude !== null && String(row.longitude).trim() !== ""
                          ? String(row.longitude)
                          : null;
                      const subMapUrl = getSubSiteMapUrl(row);

                      return (
                        <Box
                          key={idx}
                          sx={{
                            p: 2,
                            borderRadius: "12px",
                            border: "1px solid",
                            borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.06)",
                            bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(248,250,252,0.5)",
                          }}
                        >
                          <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }}>
                            {idx + 1}. {name}
                          </Typography>
                          
                          {instruction && (
                            <Typography variant="body2" sx={{ color: labelColor, mt: 1, whiteSpace: "pre-wrap" }}>
                              {instruction}
                            </Typography>
                          )}
                          
                          {(latStr || lngStr || radiusStr) && (
                            <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mt: 1 }}>
                              {latStr && lngStr
                                ? `พิกัด: ${latStr}, ${lngStr}`
                                : [latStr && `ละติจูด ${latStr}`, lngStr && `ลองจิจูด ${lngStr}`]
                                    .filter(Boolean)
                                    .join(" · ")}
                              {radiusStr ? ` · รัศมี ${radiusStr} ม.` : ""}
                            </Typography>
                          )}
                          
                          {subMapUrl && (
                            <Link
                              href={subMapUrl}
                              target="_blank"
                              rel="noopener noreferrer"
                              sx={{ 
                                mt: 1, 
                                display: "inline-flex", 
                                alignItems: "center",
                                gap: 0.5,
                                color: "#3b82f6", 
                                fontWeight: 700, 
                                fontSize: "0.8rem",
                                textDecoration: "none"
                              }}
                            >
                              <MapIcon sx={{ fontSize: 14 }} /> เปิดแผนที่จุดย่อย
                            </Link>
                          )}
                        </Box>
                      );
                    })}
                  </Stack>
                </Box>
              </Card>
            )}
            
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientScheduleDetail;
