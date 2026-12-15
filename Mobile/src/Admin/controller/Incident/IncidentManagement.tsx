import {
  Box,
  Typography,
  Card,
  Chip,
  CircularProgress,
  Divider,
  Dialog,
  DialogTitle,
  DialogContent,
  IconButton,
  Button,
  Stack,
  Pagination,
  useTheme,
  TextField,
  MenuItem,
  Avatar,
} from "@mui/material";
import {
  Close,
  FilterList,
  Refresh,
  ReportProblem,
  CalendarMonth,
  Person,
  LocationOn,
  Image,
  OpenInNew,
  Map,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext } from "@/context/Context";

interface IncidentItem {
  id: number;
  name: string;
  client_name: string;
  guard_name: string;
  incident_location: string;
  date_time: string;
  severity: string;
  severity_label: string;
  incident_no: string;
  created_at: string;
}

interface IncidentDetail extends IncidentItem {
  reporter_institution_name: string;
  reporter_address: string;
  reporter_phone_number: string;
  gender: string;
  age: number;
  phone_number: string;
  occupation: string;
  incident_occurred_reason: string;
  incident_occurred_place: string;
  injury_or_damage_note: string;
  conversion_with_person: string;
  photo_urls: string[];
}

const SEVERITY_CONFIG: Record<
  string,
  { label: string; color: string; bg: string }
> = {
  general: { label: "ทั่วไป", color: "#2e7d32", bg: "#e8f5e9" },
  urgent: { label: "เร่งด่วน", color: "#e65100", bg: "#fff3e0" },
  emergency: { label: "ฉุกเฉิน", color: "#c62828", bg: "#ffebee" },
};

const FILTER_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "general", label: "ทั่วไป" },
  { value: "urgent", label: "เร่งด่วน" },
  { value: "emergency", label: "ฉุกเฉิน" },
];

interface LocationData {
  address: string;
  lat: number;
  lng: number;
}

const parseLocation = (
  location: string | null | undefined
): LocationData | null => {
  if (!location) return null;
  try {
    const parsed =
      typeof location === "string" ? JSON.parse(location) : location;
    if (parsed && parsed.lat && parsed.lng) {
      return {
        address: parsed.address || "",
        lat: Number(parsed.lat),
        lng: Number(parsed.lng),
      };
    }
  } catch {
    // ถ้า parse ไม่ได้ return null
  }
  return null;
};

const IncidentManagement = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get } = useContext(HttpContext);

  const [incidents, setIncidents] = useState<IncidentItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterSeverity, setFilterSeverity] = useState("");
  const [showFilter, setShowFilter] = useState(false);

  const [selectedIncident, setSelectedIncident] =
    useState<IncidentDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);

  const [previewPhoto, setPreviewPhoto] = useState<string | null>(null);

  const fetchIncidents = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "8");
      if (filterSeverity) params.set("severity", filterSeverity);
      const res = await Get(`super-admin/incident/list?${params.toString()}`);
      if (res?.data?.data) {
        setIncidents(res.data.data);
      }
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch incidents error:", err);
      setIncidents([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterSeverity]);

  useEffect(() => {
    fetchIncidents();
  }, [fetchIncidents]);

  const handleOpenDetail = async (id: number) => {
    setDetailLoading(true);
    setSelectedIncident(null);
    try {
      const res = await Get(`super-admin/incident/${id}`);
      if (res?.data?.data) {
        setSelectedIncident(res.data.data);
      }
    } catch (err) {
      console.error("Fetch detail error:", err);
    } finally {
      setDetailLoading(false);
    }
  };

  const formatDateTime = (iso?: string | null) => {
    if (!iso) return "-";
    try {
      return new Date(iso).toLocaleDateString("th-TH", {
        day: "numeric",
        month: "short",
        year: "numeric",
        hour: "2-digit",
        minute: "2-digit",
      });
    } catch {
      return iso;
    }
  };

  const getSeverityChip = (severity: string) => {
    const config = SEVERITY_CONFIG[severity] || {
      label: severity,
      color: "#757575",
      bg: "#f5f5f5",
    };
    return (
      <Chip
        label={config.label}
        size="small"
        sx={{
          fontSize: "0.65rem",
          height: 22,
          bgcolor: config.bg,
          color: config.color,
          fontWeight: 700,
        }}
      />
    );
  };

  const getSeverityAvatarColor = (severity: string) => {
    if (severity === "emergency")
      return { bgcolor: "#ffebee", color: "#c62828" };
    if (severity === "urgent")
      return { bgcolor: "#fff3e0", color: "#e65100" };
    return { bgcolor: "#e8f5e9", color: "#2e7d32" };
  };

  const renderDetailRow = (label: string, value: React.ReactNode) => {
    if (!value || value === "-" || value === "") return null;
    return (
      <Box sx={{ display: "flex", gap: 1, py: 0.5 }}>
        <Typography
          variant="caption"
          sx={{ minWidth: 110, flexShrink: 0, color: secondaryColor }}
        >
          {label}
        </Typography>
        <Typography variant="body2" fontWeight={500} sx={{ flex: 1, color: labelColor }}>
          {value}
        </Typography>
      </Box>
    );
  };

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="เหตุการณ์"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate("/admin/home")}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{
          pt: 2,
          pb: 10,
          justifyContent: "flex-start",
          alignItems: "stretch",
          overflowY: "auto",
          px: 0,
        }}
      >
        <Box
          sx={{
            pb: 10,
            bgcolor: isDark ? "#10221e" : "#f6f8f8",
            display: "flex",
            flexDirection: "column",
            maxWidth: { xs: "100%", sm: "600px" },
            mx: "auto",
            width: "100%",
          }}
        >
          <Box
            sx={{ p: 2, display: "flex", flexDirection: "column", gap: 2 }}
          >
            {/* Header */}
            <Box
              sx={{
                display: "flex",
                alignItems: "center",
                justifyContent: "space-between",
              }}
            >
              <Typography
                variant="h6"
                fontWeight="bold"
                sx={{ color: labelColor }}
              >
                รายการเหตุการณ์ (ทั้งระบบ)
              </Typography>
              <Box sx={{ display: "flex", gap: 1 }}>
                <IconButton
                  size="small"
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{ color: primaryColor }}
                >
                  <FilterList />
                </IconButton>
                <IconButton size="small" onClick={() => fetchIncidents(pagination?.current_page ?? 1)} sx={{ color: primaryColor }}>
                  <Refresh />
                </IconButton>
              </Box>
            </Box>

            {/* Filter */}
            {showFilter && (
              <TextField
                select
                label="กรองความรุนแรง"
                value={filterSeverity}
                onChange={(e) => setFilterSeverity(e.target.value)}
                fullWidth
                size="small"
                InputLabelProps={{ sx: { color: secondaryColor } }}
                SelectProps={{
                  sx: {
                    color: labelColor,
                    "& .MuiOutlinedInput-notchedOutline": {
                      borderColor: "rgba(44,165,141,0.3)",
                    },
                  },
                }}
              >
                {FILTER_OPTIONS.map((opt) => (
                  <MenuItem key={opt.value} value={opt.value}>
                    {opt.label}
                  </MenuItem>
                ))}
              </TextField>
            )}

            {/* List */}
            {loading ? (
              <Box
                sx={{
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "center",
                  py: 8,
                  gap: 2,
                }}
              >
                <CircularProgress size={40} sx={{ color: primaryColor }} />
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  กำลังโหลดข้อมูล...
                </Typography>
              </Box>
            ) : incidents.length === 0 ? (
              <Box
                sx={{
                  py: 6,
                  textAlign: "center",
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                }}
              >
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  ไม่มีเหตุการณ์
                </Typography>
              </Box>
            ) : (
              <>
                <Stack spacing={1.5}>
                  {incidents.map((inc) => {
                  const avatarColor = getSeverityAvatarColor(inc.severity);
                  return (
                    <Card
                      key={inc.id}
                      elevation={0}
                      onClick={() => handleOpenDetail(inc.id)}
                      sx={{
                        p: 2,
                        display: "flex",
                        gap: 2,
                        borderRadius: "16px",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        cursor: "pointer",
                        "&:hover": {
                          borderColor: "rgba(44,165,141,0.4)",
                          boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(10,35,66,0.08)",
                        },
                      }}
                    >
                      <Avatar
                        sx={{
                          width: 44,
                          height: 44,
                          flexShrink: 0,
                          ...avatarColor,
                        }}
                      >
                        <ReportProblem />
                      </Avatar>
                      <Box sx={{ flex: 1, minWidth: 0 }}>
                        <Box
                          sx={{
                            display: "flex",
                            alignItems: "center",
                            gap: 1,
                            mb: 0.5,
                          }}
                        >
                          <Typography
                            variant="subtitle2"
                            fontWeight="bold"
                            noWrap
                            sx={{ flex: 1, color: labelColor }}
                          >
                            {inc.name}
                          </Typography>
                          {getSeverityChip(inc.severity)}
                        </Box>
                        <Typography variant="caption" sx={{ color: secondaryColor, display: "block" }}>
                          {inc.incident_no} &middot; {inc.client_name}
                        </Typography>
                        <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                          {inc.guard_name} &middot;{" "}
                          {formatDateTime(inc.date_time)}
                        </Typography>
                      </Box>
                    </Card>
                  );
                })}
                </Stack>
                {pagination && pagination.total_pages > 1 && (
                  <Box sx={{ display: "flex", justifyContent: "center", py: 2 }}>
                    <Pagination
                      count={pagination.total_pages}
                      page={pagination.current_page}
                      onChange={(_, p) => fetchIncidents(p)}
                      color="primary"
                    />
                  </Box>
                )}
              </>
            )}
          </Box>
        </Box>
      </AppLayout>

      {/* Detail Dialog */}
      <Dialog
        open={selectedIncident !== null || detailLoading}
        onClose={() => setSelectedIncident(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{ sx: { borderRadius: 2, mx: 1, maxHeight: "90vh" } }}
      >
        {detailLoading ? (
          <Box
            sx={{
              display: "flex",
              justifyContent: "center",
              alignItems: "center",
              py: 8,
            }}
          >
            <CircularProgress size={36} sx={{ color: primaryColor }} />
          </Box>
        ) : selectedIncident ? (
          <>
            <DialogTitle
              sx={{
                display: "flex",
                alignItems: "flex-start",
                justifyContent: "space-between",
                gap: 1,
                pt: 2,
                pb: 1,
              }}
            >
              <Box sx={{ flex: 1, minWidth: 0 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 1,
                    mb: 1,
                  }}
                >
                  {getSeverityChip(selectedIncident.severity)}
                  <Typography variant="caption" sx={{ color: secondaryColor }}>
                    {selectedIncident.incident_no}
                  </Typography>
                </Box>
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  sx={{ lineHeight: 1.3, color: labelColor }}
                >
                  {selectedIncident.name}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedIncident(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
              >
                <Close />
              </IconButton>
            </DialogTitle>

            <DialogContent sx={{ pt: 1, pb: 2 }}>
              {/* ข้อมูลเหตุการณ์ */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <ReportProblem sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ข้อมูลเหตุการณ์
                  </Typography>
                </Box>
                {renderDetailRow("ลูกค้า", selectedIncident.client_name)}
                {renderDetailRow("พนักงาน", selectedIncident.guard_name)}
                {renderDetailRow(
                  "วันที่/เวลา",
                  formatDateTime(selectedIncident.date_time)
                )}
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* สถานที่ */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <LocationOn sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    สถานที่
                  </Typography>
                </Box>
                {(() => {
                  const loc = parseLocation(
                    selectedIncident.incident_location
                  );
                  if (loc) {
                    return (
                      <Box
                        sx={{
                          display: "flex",
                          flexDirection: "column",
                          gap: 1,
                        }}
                      >
                        {loc.address && (
                          <Box sx={{ display: "flex", gap: 1, py: 0.5 }}>
                            <Typography
                              variant="caption"
                              sx={{ minWidth: 110, flexShrink: 0, color: secondaryColor }}
                            >
                              ที่อยู่
                            </Typography>
                            <Typography variant="body2" fontWeight={500} sx={{ flex: 1, color: labelColor }}>
                              {loc.address}
                            </Typography>
                          </Box>
                        )}
                        <Box
                          sx={{
                            borderRadius: 2,
                            overflow: "hidden",
                            border: "1px solid",
                            borderColor: "rgba(44,165,141,0.3)",
                          }}
                        >
                          <Box
                            component="iframe"
                            src={`https://www.openstreetmap.org/export/embed.html?bbox=${loc.lng - 0.005},${loc.lat - 0.005},${loc.lng + 0.005},${loc.lat + 0.005}&layer=mapnik&marker=${loc.lat},${loc.lng}`}
                            sx={{
                              width: "100%",
                              height: 200,
                              border: "none",
                            }}
                            loading="lazy"
                          />
                        </Box>
                        <Button
                          variant="outlined"
                          size="small"
                          startIcon={<Map sx={{ fontSize: 16 }} />}
                          endIcon={<OpenInNew sx={{ fontSize: 14 }} />}
                          onClick={() =>
                            window.open(
                              `https://www.google.com/maps?q=${loc.lat},${loc.lng}`,
                              "_blank"
                            )
                          }
                          sx={{
                            textTransform: "none",
                            fontSize: "0.75rem",
                            borderColor: "rgba(44,165,141,0.3)",
                            color: secondaryColor,
                            "&:hover": {
                              borderColor: primaryColor,
                              color: primaryColor,
                            },
                          }}
                        >
                          เปิดใน Google Maps
                        </Button>
                      </Box>
                    );
                  }
                  return renderDetailRow(
                    "สถานที่เกิดเหตุ",
                    selectedIncident.incident_location
                  );
                })()}
                {renderDetailRow(
                  "สถานที่เกิดเหตุ (รายละเอียด)",
                  selectedIncident.incident_occurred_place
                )}
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* รายละเอียดเหตุการณ์ */}
              <Box sx={{ mb: 2 }}>
                <Typography
                  variant="subtitle2"
                  fontWeight="bold"
                  sx={{ color: labelColor }}
                  gutterBottom
                >
                  สาเหตุการเกิดเหตุ
                </Typography>
                <Typography variant="body2" sx={{ lineHeight: 1.6, mb: 1.5, color: labelColor }}>
                  {selectedIncident.incident_occurred_reason || "-"}
                </Typography>

                <Typography
                  variant="subtitle2"
                  fontWeight="bold"
                  sx={{ color: labelColor }}
                  gutterBottom
                >
                  ความเสียหาย/การบาดเจ็บ
                </Typography>
                <Typography variant="body2" sx={{ lineHeight: 1.6, mb: 1.5, color: labelColor }}>
                  {selectedIncident.injury_or_damage_note || "-"}
                </Typography>

                <Typography
                  variant="subtitle2"
                  fontWeight="bold"
                  sx={{ color: labelColor }}
                  gutterBottom
                >
                  การสนทนากับบุคคลที่เกี่ยวข้อง
                </Typography>
                <Typography variant="body2" sx={{ lineHeight: 1.6, color: labelColor }}>
                  {selectedIncident.conversion_with_person || "-"}
                </Typography>
              </Box>

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              {/* ข้อมูลผู้แจ้ง */}
              <Box sx={{ mb: 2 }}>
                <Box
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 0.5,
                    mb: 1,
                  }}
                >
                  <Person sx={{ fontSize: 16, color: primaryColor }} />
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                    ข้อมูลผู้แจ้ง
                  </Typography>
                </Box>
                {renderDetailRow(
                  "สถาบัน/หน่วยงาน",
                  selectedIncident.reporter_institution_name
                )}
                {renderDetailRow("ที่อยู่", selectedIncident.reporter_address)}
                {renderDetailRow(
                  "เบอร์โทร",
                  selectedIncident.reporter_phone_number
                )}
                {renderDetailRow(
                  "เพศ",
                  selectedIncident.gender === "Male" ? "ชาย" : "หญิง"
                )}
                {renderDetailRow(
                  "อายุ",
                  selectedIncident.age
                    ? `${selectedIncident.age} ปี`
                    : null
                )}
                {renderDetailRow("อาชีพ", selectedIncident.occupation)}
              </Box>

              {/* รูปภาพ */}
              {selectedIncident.photo_urls &&
                selectedIncident.photo_urls.length > 0 && (
                    <>
                    <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />
                    <Box sx={{ mb: 2 }}>
                      <Box
                        sx={{
                          display: "flex",
                          alignItems: "center",
                          gap: 0.5,
                          mb: 1,
                        }}
                      >
                        <Image sx={{ fontSize: 16, color: primaryColor }} />
                        <Typography variant="subtitle2" fontWeight="bold" sx={{ color: primaryColor }}>
                          รูปภาพ ({selectedIncident.photo_urls.length})
                        </Typography>
                      </Box>
                      <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap" }}>
                        {selectedIncident.photo_urls.map((url, i) => (
                          <Box
                            key={i}
                            component="img"
                            src={url}
                            alt={`incident-photo-${i}`}
                            onClick={() => setPreviewPhoto(url)}
                            sx={{
                              width: 80,
                              height: 80,
                              objectFit: "cover",
                              borderRadius: 1,
                              cursor: "pointer",
                              border: "1px solid",
                              borderColor: "grey.300",
                              "&:hover": { opacity: 0.8 },
                            }}
                          />
                        ))}
                      </Box>
                    </Box>
                  </>
                )}

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                <CalendarMonth
                  sx={{ fontSize: 12, mr: 0.5, verticalAlign: "middle", color: secondaryColor }}
                />
                รายงานเมื่อ {formatDateTime(selectedIncident.created_at)}
              </Typography>

              <Button
                variant="text"
                fullWidth
                onClick={() => setSelectedIncident(null)}
                sx={{ mt: 2, color: secondaryColor }}
              >
                ปิด
              </Button>
            </DialogContent>
          </>
        ) : null}
      </Dialog>

      {/* Photo Preview Dialog */}
      <Dialog
        open={previewPhoto !== null}
        onClose={() => setPreviewPhoto(null)}
        maxWidth="md"
        PaperProps={{
          sx: { borderRadius: 2, bgcolor: "transparent", boxShadow: "none" },
        }}
      >
        {previewPhoto && (
          <Box sx={{ position: "relative" }}>
            <IconButton
              onClick={() => setPreviewPhoto(null)}
              sx={{
                position: "absolute",
                top: 8,
                right: 8,
                bgcolor: "rgba(0,0,0,0.5)",
                color: "#fff",
                "&:hover": { bgcolor: "rgba(0,0,0,0.7)" },
              }}
            >
              <Close />
            </IconButton>
            <Box
              component="img"
              src={previewPhoto}
              alt="preview"
              sx={{ maxWidth: "100%", maxHeight: "80vh", borderRadius: 2 }}
            />
          </Box>
        )}
      </Dialog>
    </>
  );
};

export default IncidentManagement;
