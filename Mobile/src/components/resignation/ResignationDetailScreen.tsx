import { useState, useEffect, useContext, useMemo } from "react";
import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Divider,
  useTheme,
  Chip,
} from "@mui/material";
import {
  Person,
  Badge,
  Work,
  Business,
  Phone,
  CalendarMonth,
  Article,
  Assignment,
  Draw,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { getLaravelPublicBaseUrl } from "@/utils/laravelPublicBaseUrl";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface ResignationDetail {
  id: number;
  form_no: string;
  display_name?: string;
  full_name?: string;
  title_prefix_label?: string;
  employee_code?: string;
  position?: string;
  department?: string;
  phone?: string;
  form_date_display?: string;
  resign_effective_date_display?: string;
  resignation_reason?: string;
  applicant_signature_path?: string | null;
  applicant_signature_url?: string | null;
  created_at?: string;
}

function buildApplicantSignatureSrc(detail: ResignationDetail): string {
  const path = detail.applicant_signature_path?.trim();
  if (path) {
    const base = getLaravelPublicBaseUrl();
    if (base) {
      return `${base.replace(/\/$/, "")}/storage/${path.replace(/^\//, "")}`;
    }
  }
  return resolveMediaUrl(detail.applicant_signature_url);
}

type ResignationDetailScreenProps = {
  historyPath: string;
};

const DetailRow = ({
  label,
  value,
  icon,
  labelColor,
  valueColor,
}: {
  label: string;
  value: string;
  icon?: React.ReactNode;
  labelColor: string;
  valueColor: string;
}) => (
  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5, py: 0.5 }}>
    {icon && (
      <Box sx={{ mt: 0.25, color: "#2ca58d", display: "flex", justifyContent: "center", alignItems: "center" }}>
        {icon}
      </Box>
    )}
    <Box sx={{ flex: 1, minWidth: 0 }}>
      <Typography sx={{ fontSize: "11px", color: labelColor, fontWeight: 600, letterSpacing: "0.3px", textTransform: "uppercase" }}>
        {label}
      </Typography>
      <Typography sx={{ fontSize: "14px", color: valueColor, fontWeight: 500, whiteSpace: "pre-wrap", wordBreak: "break-word", mt: 0.25 }}>
        {value || "-"}
      </Typography>
    </Box>
  </Box>
);

const ResignationDetailScreen = ({ historyPath }: ResignationDetailScreenProps) => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<ResignationDetail | null>(null);

  const signatureSrc = useMemo(
    () => (detail ? buildApplicantSignatureSrc(detail) : ""),
    [detail]
  );

  useEffect(() => {
    if (!id) return;

    const loadDetail = async () => {
      try {
        setLoading(true);
        const res = await Get(`resignation-form/${id}`);
        if (res?.data?.success && res?.data?.data) {
          setDetail(res.data.data);
        } else {
          AddAlert("ไม่พบข้อมูล", "error");
          navigate(historyPath);
        }
      } catch {
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
        navigate(historyPath);
      } finally {
        setLoading(false);
      }
    };

    loadDetail();
  }, [id, Get, AddAlert, navigate, historyPath]);

  const labelColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.65)" : "#64748b";
  const valueColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342";

  if (loading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title="รายละเอียดใบลาออก"
      >
        <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
          <CircularProgress sx={{ color: "#2ca58d" }} />
        </Box>
      </AppLayout>
    );
  }

  if (!detail) return null;

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title="รายละเอียดใบลาออก"
      containerSx={{
        backgroundColor: theme.palette.mode === "dark" ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        pb: 3,
      }}
    >
      <Box sx={{ px: 2 }}>
        <Paper
          elevation={0}
          sx={{
            borderRadius: "20px",
            bgcolor: theme.palette.mode === "dark" ? "rgba(16,34,30,0.6)" : "white",
            border: "1px solid",
            borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.05)" : "rgba(44,165,141,0.15)",
            boxShadow: theme.palette.mode === "dark" ? "0 8px 32px rgba(0,0,0,0.2)" : "0 8px 24px rgba(10,35,66,0.05)",
            overflow: "hidden",
          }}
        >
          {/* Header Banner */}
          <Box
            sx={{
              background: "linear-gradient(135deg, #2ca58d 0%, #1a7f6c 100%)",
              p: 3,
              color: "white",
              display: "flex",
              flexDirection: "column",
              gap: 0.5,
            }}
          >
            <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
              <Typography sx={{ fontWeight: 800, fontSize: "20px", letterSpacing: "0.5px" }}>
                {detail.form_no}
              </Typography>
              <Chip
                label="ส่งคำขอแล้ว"
                size="small"
                sx={{
                  fontWeight: 700,
                  fontSize: "11px",
                  color: "white",
                  bgcolor: "rgba(255, 255, 255, 0.2)",
                  border: "1px solid rgba(255, 255, 255, 0.3)",
                  height: 22,
                  borderRadius: "6px",
                }}
              />
            </Box>
            {detail.created_at && (
              <Typography sx={{ fontSize: "12px", color: "rgba(255,255,255,0.8)", mt: 0.5 }}>
                ยื่นคำขอเมื่อ {detail.created_at}
              </Typography>
            )}
          </Box>

          <Box sx={{ p: 3, display: "flex", flexDirection: "column", gap: 3 }}>
            
            {/* Section 1: ข้อมูลผู้ขอลาออก */}
            <Box>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
                <Assignment sx={{ color: "#2ca58d", fontSize: 20 }} />
                <Typography sx={{ fontWeight: 800, fontSize: "16px", color: valueColor }}>
                  ข้อมูลผู้ขอลาออก
                </Typography>
              </Box>
              
              <Box
                sx={{
                  display: "grid",
                  gridTemplateColumns: { xs: "1fr", sm: "1fr 1fr" },
                  gap: 2,
                  p: 2,
                  borderRadius: "14px",
                  bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.02)" : "rgba(44,165,141,0.03)",
                  border: "1px solid",
                  borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.04)" : "rgba(44,165,141,0.08)",
                }}
              >
                <DetailRow
                  label="ชื่อ-นามสกุล"
                  value={detail.display_name || detail.full_name || ""}
                  icon={<Person sx={{ fontSize: 18 }} />}
                  labelColor={labelColor}
                  valueColor={valueColor}
                />
                <DetailRow
                  label="รหัสพนักงาน"
                  value={detail.employee_code || ""}
                  icon={<Badge sx={{ fontSize: 18 }} />}
                  labelColor={labelColor}
                  valueColor={valueColor}
                />
                <DetailRow
                  label="ตำแหน่ง"
                  value={detail.position || ""}
                  icon={<Work sx={{ fontSize: 18 }} />}
                  labelColor={labelColor}
                  valueColor={valueColor}
                />
                <DetailRow
                  label="หน่วยงาน"
                  value={detail.department || ""}
                  icon={<Business sx={{ fontSize: 18 }} />}
                  labelColor={labelColor}
                  valueColor={valueColor}
                />
                <DetailRow
                  label="เบอร์โทร"
                  value={detail.phone || ""}
                  icon={<Phone sx={{ fontSize: 18 }} />}
                  labelColor={labelColor}
                  valueColor={valueColor}
                />
              </Box>
            </Box>

            <Divider sx={{ borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(44,165,141,0.12)" }} />

            {/* Section 2: รายละเอียดการลาออก */}
            <Box>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
                <Article sx={{ color: "#2ca58d", fontSize: 20 }} />
                <Typography sx={{ fontWeight: 800, fontSize: "16px", color: valueColor }}>
                  รายละเอียดการลาออก
                </Typography>
              </Box>

              <Box sx={{ display: "flex", flexDirection: "column", gap: 2 }}>
                <Box
                  sx={{
                    display: "grid",
                    gridTemplateColumns: { xs: "1fr", sm: "1fr 1fr" },
                    gap: 2,
                  }}
                >
                  <Box
                    sx={{
                      p: 2,
                      borderRadius: "14px",
                      bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.02)" : "rgba(44,165,141,0.03)",
                      border: "1px solid",
                      borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.04)" : "rgba(44,165,141,0.08)",
                      display: "flex",
                      alignItems: "center",
                      gap: 2,
                    }}
                  >
                    <CalendarMonth sx={{ color: "#2ca58d", fontSize: 24 }} />
                    <Box>
                      <Typography sx={{ fontSize: "11px", color: labelColor, fontWeight: 600 }}>
                        วันที่เขียนใบ
                      </Typography>
                      <Typography sx={{ fontSize: "14px", color: valueColor, fontWeight: 700, mt: 0.25 }}>
                        {detail.form_date_display || "-"}
                      </Typography>
                    </Box>
                  </Box>

                  <Box
                    sx={{
                      p: 2,
                      borderRadius: "14px",
                      bgcolor: theme.palette.mode === "dark" ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.06)",
                      border: "1px solid rgba(44,165,141,0.2)",
                      display: "flex",
                      alignItems: "center",
                      gap: 2,
                    }}
                  >
                    <CalendarMonth sx={{ color: "#2ca58d", fontSize: 24 }} />
                    <Box>
                      <Typography sx={{ fontSize: "11px", color: "#2ca58d", fontWeight: 700 }}>
                        มีผลลาออกตั้งแต่วันที่
                      </Typography>
                      <Typography sx={{ fontSize: "15px", color: "#2ca58d", fontWeight: 800, mt: 0.25 }}>
                        {detail.resign_effective_date_display || "-"}
                      </Typography>
                    </Box>
                  </Box>
                </Box>

                <Box
                  sx={{
                    p: 2,
                    borderRadius: "14px",
                    bgcolor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.02)" : "rgba(44,165,141,0.03)",
                    border: "1px solid",
                    borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.04)" : "rgba(44,165,141,0.08)",
                  }}
                >
                  <Typography sx={{ fontSize: "11px", color: labelColor, fontWeight: 600, mb: 1 }}>
                    เหตุผลการลาออก
                  </Typography>
                  <Typography
                    sx={{
                      fontSize: "14px",
                      color: valueColor,
                      lineHeight: 1.6,
                      whiteSpace: "pre-wrap",
                      wordBreak: "break-word",
                      p: 1.5,
                      borderRadius: "10px",
                      bgcolor: theme.palette.mode === "dark" ? "rgba(0,0,0,0.2)" : "white",
                      border: "1px dashed",
                      borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.08)" : "rgba(44,165,141,0.15)",
                    }}
                  >
                    {detail.resignation_reason || "ไม่ได้ระบุ"}
                  </Typography>
                </Box>
              </Box>
            </Box>

            {signatureSrc && (
              <>
                <Divider sx={{ borderColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.06)" : "rgba(44,165,141,0.12)" }} />

                {/* Section 3: ลายเซ็นผู้ขอลาออก */}
                <Box>
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2 }}>
                    <Draw sx={{ color: "#2ca58d", fontSize: 20 }} />
                    <Typography sx={{ fontWeight: 800, fontSize: "16px", color: valueColor }}>
                      ลายเซ็นผู้ขอลาออก
                    </Typography>
                  </Box>
                  
                  <Box
                    sx={{
                      p: 2.5,
                      borderRadius: "14px",
                      bgcolor: theme.palette.mode === "dark" ? "rgba(0,0,0,0.15)" : "rgba(44,165,141,0.02)",
                      border: "1px dashed rgba(44,165,141,0.3)",
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "center",
                      justifyContent: "center",
                      gap: 1.5,
                    }}
                  >
                    <Box
                      sx={{
                        p: 1.5,
                        borderRadius: "12px",
                        bgcolor: "white",
                        boxShadow: "0 2px 12px rgba(0,0,0,0.04)",
                        display: "flex",
                        justifyContent: "center",
                        width: "100%",
                        maxWidth: 320,
                      }}
                    >
                      <Box
                        component="img"
                        src={signatureSrc}
                        alt="ลายเซ็นผู้ขอลาออก"
                        sx={{ maxWidth: "100%", maxHeight: 100, objectFit: "contain" }}
                        onError={(e) => {
                          (e.target as HTMLImageElement).style.display = "none";
                        }}
                      />
                    </Box>
                    <Typography sx={{ fontSize: "12px", color: labelColor, fontWeight: 600 }}>
                      ผู้ยื่นคำขอลาออก
                    </Typography>
                  </Box>
                </Box>
              </>
            )}
          </Box>
        </Paper>
      </Box>
    </AppLayout>
  );
};

export default ResignationDetailScreen;
