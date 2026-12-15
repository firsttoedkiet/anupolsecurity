import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  useTheme,
  Button,
  Fade,
} from "@mui/material";
import {
  Person,
  AccessTime,
  Place,
  DateRange,
  Notes,
  Image,
  LocationOn,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";

const AttendanceDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<any>(null);

  useEffect(() => {
    const load = async () => {
      if (!id) return;
      try {
        setLoading(true);
        const res = await Get(`attendance/manager/${id}`);
        if (res.data.success) {
          setDetail(res.data.data);
        } else {
          AddAlert("ไม่พบข้อมูล", "error");
          navigate("/attendance-management");
        }
      } catch (error) {
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
        navigate("/attendance-management");
      } finally {
        setLoading(false);
      }
    };
    load();
  }, [id]);

  const isDarkLoading = theme.palette.mode === "dark";
  const secondaryColorLoading = isDarkLoading ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  if (loading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader
        showBackButton
        onBackClick={() => navigate(-1)}
        title="รายละเอียดลงเวลา"
        containerSx={{ backgroundColor: isDarkLoading ? "#10221e" : "#f6f8f8" }}
      >
        <Box sx={{ display: "flex", flexDirection: "column", justifyContent: "center", alignItems: "center", minHeight: 320, gap: 2 }}>
          <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
          <Typography sx={{ fontSize: 14, color: secondaryColorLoading, fontWeight: 500 }}>กำลังโหลดข้อมูล...</Typography>
        </Box>
      </AppLayout>
    );
  }

  if (!detail) return null;

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const statusCfg =
    detail.status === "checked_out"
      ? { label: "เช็คเอาท์แล้ว", bg: isDark ? "rgba(34,197,94,0.15)" : "#dcfce7", color: "#16a34a" }
      : { label: "กำลังทำงาน", bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)", color: "#2ca58d" };

  const openMap = (lat: number, lng: number) => {
    window.open(`https://www.google.com/maps?q=${lat},${lng}`, "_blank");
  };

  const SectionCard = ({ children, sx = {} }: { children: React.ReactNode; sx?: any }) => (
    <Box
      sx={{
        p: 2.5,
        borderRadius: "16px",
        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
        border: "1px solid",
        borderColor: "rgba(44,165,141,0.2)",
        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
        ...sx,
      }}
    >
      {children}
    </Box>
  );

  const Row = ({ label, value, icon }: { label: string; value: string | null | undefined; icon?: React.ReactNode }) => (
    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)", "&:last-child": { borderBottom: "none", pb: 0 } }}>
      <Box sx={{ display: "flex", alignItems: "center", gap: 1.2 }}>
        {icon && <Box sx={{ display: "flex", color: secondaryColor }}>{icon}</Box>}
        <Typography sx={{ fontSize: 13.5, color: secondaryColor, fontWeight: 500 }}>{label}</Typography>
      </Box>
      <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor }}>{value || "-"}</Typography>
    </Box>
  );

  return (
    <AppLayout
      showLogo={false}
      showHeader
      showBottomNav
      showBackButton
      onBackClick={() => navigate(-1)}
      title="รายละเอียดลงเวลา"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 14,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Fade in={true} timeout={600}>
        <Box sx={{ px: 2, pt: 2 }}>
          <Box
            sx={{
              p: 3,
              borderRadius: "16px",
              background: isDark ? "linear-gradient(135deg, rgba(44,165,141,0.3) 0%, rgba(10,35,66,0.6) 100%)" : "linear-gradient(135deg, #2ca58d 0%, #248f7a 100%)",
              border: "1px solid rgba(44,165,141,0.2)",
              mb: 2,
              textAlign: "center",
            }}
          >
            <AccessTime sx={{ fontSize: 48, color: "#fff", opacity: 0.9, mb: 1 }} />
            <Typography sx={{ fontSize: 20, fontWeight: 800, color: "#fff" }}>
              {detail.guard_name}
            </Typography>
            <Box
              sx={{
                display: "inline-flex",
                alignItems: "center",
                gap: 1,
                mt: 1.5,
                px: 2,
                py: 0.75,
                borderRadius: 3,
                bgcolor: "rgba(255,255,255,0.2)",
              }}
            >
              <Box sx={{ width: 8, height: 8, borderRadius: "50%", bgcolor: statusCfg.color }} />
              <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#fff" }}>
                {statusCfg.label}
              </Typography>
            </Box>
          </Box>

          <SectionCard sx={{ mb: 2 }}>
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
              <Box sx={{ width: 36, height: 36, borderRadius: "10px", bgcolor: "rgba(44,165,141,0.2)", display: "flex", alignItems: "center", justifyContent: "center", color: "#2ca58d" }}>
                <DateRange />
              </Box>
              <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>ข้อมูลการลงเวลา</Typography>
            </Box>
            <Row label="วันที่" value={detail.date} icon={<DateRange sx={{ fontSize: 18 }} />} />
            <Row label="เวลาเข้างาน" value={detail.start_time} icon={<AccessTime sx={{ fontSize: 18 }} />} />
            <Row label="เวลาออกงาน" value={detail.end_time || "-"} icon={<AccessTime sx={{ fontSize: 18 }} />} />
            <Row label="ระยะเวลาทำงาน" value={detail.working_duration} icon={<AccessTime sx={{ fontSize: 18 }} />} />
          </SectionCard>

          <SectionCard sx={{ mb: 2 }}>
            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
              <Box sx={{ width: 36, height: 36, borderRadius: "10px", bgcolor: isDark ? "rgba(34,197,94,0.25)" : "rgba(34,197,94,0.15)", display: "flex", alignItems: "center", justifyContent: "center", color: "#16a34a" }}>
                <Person />
              </Box>
              <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>ข้อมูลงาน</Typography>
            </Box>
            <Row label="รปภ." value={detail.guard_name} icon={<Person sx={{ fontSize: 18 }} />} />
            <Row label="ลูกค้า" value={detail.client_name} icon={<Person sx={{ fontSize: 18 }} />} />
            <Row label="สถานที่" value={detail.location} icon={<Place sx={{ fontSize: 18 }} />} />
            {detail.late_fine > 0 && (
              <Row label="ค่าปรับมาสาย" value={`฿${Number(detail.late_fine).toLocaleString("th-TH", { minimumFractionDigits: 2 })}`} />
            )}
            {detail.notes && detail.notes !== "-" && (
              <Box sx={{ pt: 1.5 }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 1.2, mb: 1 }}>
                  <Notes sx={{ fontSize: 18, color: secondaryColor }} />
                  <Typography sx={{ fontSize: 13.5, color: secondaryColor, fontWeight: 500 }}>หมายเหตุ</Typography>
                </Box>
                <Typography sx={{ fontSize: 14, color: labelColor }}>{detail.notes}</Typography>
              </Box>
            )}
          </SectionCard>

          {(detail.check_in_photo_url || detail.check_out_photo_url) && (
            <SectionCard sx={{ mb: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
                <Image sx={{ color: "#2ca58d" }} />
                <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>รูปถ่าย</Typography>
              </Box>
              <Box sx={{ display: "flex", gap: 2, flexWrap: "wrap" }}>
                {detail.check_in_photo_url && (
                  <Box sx={{ flex: 1, minWidth: 120 }}>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5 }}>เช็คอิน</Typography>
                    <Box
                      component="img"
                      src={detail.check_in_photo_url}
                      alt="Check-in"
                      sx={{
                        width: "100%",
                        maxHeight: 200,
                        objectFit: "cover",
                        borderRadius: 2,
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                      }}
                      onClick={() => window.open(detail.check_in_photo_url, "_blank")}
                    />
                  </Box>
                )}
                {detail.check_out_photo_url && (
                  <Box sx={{ flex: 1, minWidth: 120 }}>
                    <Typography sx={{ fontSize: 12, color: secondaryColor, mb: 0.5 }}>เช็คเอาท์</Typography>
                    <Box
                      component="img"
                      src={detail.check_out_photo_url}
                      alt="Check-out"
                      sx={{
                        width: "100%",
                        maxHeight: 200,
                        objectFit: "cover",
                        borderRadius: 2,
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                      }}
                      onClick={() => window.open(detail.check_out_photo_url, "_blank")}
                    />
                  </Box>
                )}
              </Box>
            </SectionCard>
          )}

          {(detail.check_in_latitude != null || detail.check_out_latitude != null) && (
            <SectionCard>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
                <LocationOn sx={{ color: "#2ca58d" }} />
                <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>ตำแหน่ง GPS</Typography>
              </Box>
              {detail.check_in_latitude != null && detail.check_in_longitude != null && (
                <Box
                  sx={{
                    py: 1.5,
                    display: "flex",
                    justifyContent: "space-between",
                    alignItems: "center",
                    borderBottom: "1px dashed",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <Typography sx={{ fontSize: 13.5, color: secondaryColor }}>จุดเช็คอิน</Typography>
                  <Button
                    size="small"
                    variant="outlined"
                    onClick={() => openMap(detail.check_in_latitude, detail.check_in_longitude)}
                    sx={{
                      fontSize: 13,
                      fontWeight: 600,
                      color: "#2ca58d",
                      borderColor: "#2ca58d",
                      "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" },
                    }}
                  >
                    เปิดแผนที่
                  </Button>
                </Box>
              )}
              {detail.check_out_latitude != null && detail.check_out_longitude != null && (
                <Box sx={{ py: 1.5, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                  <Typography sx={{ fontSize: 13.5, color: secondaryColor }}>จุดเช็คเอาท์</Typography>
                  <Button
                    size="small"
                    variant="outlined"
                    onClick={() => openMap(detail.check_out_latitude, detail.check_out_longitude)}
                    sx={{
                      fontSize: 13,
                      fontWeight: 600,
                      color: "#2ca58d",
                      borderColor: "#2ca58d",
                      "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" },
                    }}
                  >
                    เปิดแผนที่
                  </Button>
                </Box>
              )}
            </SectionCard>
          )}
        </Box>
      </Fade>
    </AppLayout>
  );
};

export default AttendanceDetail;
