import {
  Box,
  Typography,
  Card,
  Chip,
  CircularProgress,
  Dialog,
  DialogContent,
  IconButton,
  Button,
  Stack,
  Pagination,
  useTheme,
} from "@mui/material";
import {
  Close,
  Refresh,
  Gavel,
  Person,
  AttachFile,
  OpenInNew,
  ChevronRight,
  Schedule,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext } from "@/context/Context";

interface ComplainantAttachment {
  id: number;
  name: string;
  url: string;
}

interface ComplainantItem {
  id: number;
  title: string;
  reported_by_name: string;
  against_name: string;
  priority: string;
  priority_label: string;
  status: string;
  status_label: string;
  attachments: ComplainantAttachment[];
  created_at: string;
}

interface ComplainantDetail extends ComplainantItem {
  description: string;
  reported_by_id: number;
  against_id: number;
  updated_at: string;
}

const PRIORITY_CONFIG: Record<string, { label: string; color: string; bg: string }> = {
  low: { label: "ต่ำ", color: "#2e7d32", bg: "#e8f5e9" },
  medium: { label: "ปานกลาง", color: "#e65100", bg: "#fff3e0" },
  high: { label: "สูง", color: "#c62828", bg: "#ffebee" },
};

const STATUS_CONFIG: Record<string, { label: string; color: string; bg: string }> = {
  pending: { label: "รอดำเนินการ", color: "#5c6bc0", bg: "#e8eaf6" },
  inprogress: { label: "กำลังดำเนินการ", color: "#e65100", bg: "#fff3e0" },
  resolved: { label: "แก้ไขแล้ว", color: "#2e7d32", bg: "#e8f5e9" },
  closed: { label: "ปิด", color: "#616161", bg: "#f5f5f5" },
};

const FILTER_STATUS_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "pending", label: "รอ" },
  { value: "inprogress", label: "กำลังทำ" },
  { value: "resolved", label: "แก้แล้ว" },
  { value: "closed", label: "ปิด" },
];

const LIST_API = "super-admin/complainant/list";
const DETAIL_API = (id: number) => `super-admin/complainant/${id}`;

const ComplainantManagement = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get } = useContext(HttpContext);

  const [list, setList] = useState<ComplainantItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterStatus, setFilterStatus] = useState("");
  const [selectedDetail, setSelectedDetail] = useState<ComplainantDetail | null>(null);
  const [detailLoading, setDetailLoading] = useState(false);

  const fetchList = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "7");
      if (filterStatus) params.set("status", filterStatus);
      const res = await Get(`${LIST_API}?${params.toString()}`);
      if (res?.data?.data) {
        setList(res.data.data as ComplainantItem[]);
      }
      setPagination(res?.data?.pagination ?? null);
    } catch (err) {
      console.error("Fetch complainant list error:", err);
      setList([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterStatus]);

  useEffect(() => {
    fetchList();
  }, [fetchList]);

  const handleOpenDetail = async (id: number) => {
    setDetailLoading(true);
    setSelectedDetail(null);
    try {
      const res = await Get(DETAIL_API(id));
      if (res?.data?.data) {
        setSelectedDetail(res.data.data);
      }
    } catch (err) {
      console.error("Fetch complainant detail error:", err);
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

  const getStatusColor = (status: string) =>
    STATUS_CONFIG[status] || { color: "#757575", bg: "#f5f5f5" };

  const getPriorityColor = (priority: string) =>
    PRIORITY_CONFIG[priority] || { color: "#757575", bg: "#f5f5f5" };

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="ผู้ร้องเรียน"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate("/admin/home")}
        containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
        contentSx={{ pt: 0, pb: 10, px: 0 }}
      >
        <Box sx={{ maxWidth: 560, mx: "auto" }}>
          <Box
            sx={{
              px: 2,
              pt: 2,
              pb: 2,
              background: isDark
                ? "linear-gradient(180deg, rgba(44,165,141,0.15) 0%, transparent 100%)"
                : "linear-gradient(180deg, rgba(44,165,141,0.08) 0%, transparent 100%)",
              borderRadius: "0 0 20px 20px",
              mb: 2,
            }}
          >
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 2 }}>
              <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                <Box
                  sx={{
                    width: 40,
                    height: 40,
                    borderRadius: 2,
                    bgcolor: primaryColor,
                    color: "#fff",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                  }}
                >
                  <Gavel sx={{ fontSize: 22 }} />
                </Box>
                <Box>
                  <Typography variant="subtitle1" fontWeight="bold" sx={{ color: labelColor }}>
                    รายการผู้ร้องเรียน
                  </Typography>
                  <Typography variant="caption" sx={{ color: secondaryColor }}>
                    {pagination?.total ?? list.length} รายการ
                  </Typography>
                </Box>
              </Box>
              <IconButton
                onClick={() => fetchList(pagination?.current_page ?? 1)}
                size="medium"
                aria-label="รีเฟรช"
                sx={{
                  color: primaryColor,
                  bgcolor: isDark ? "rgba(44,165,141,0.12)" : "rgba(44,165,141,0.08)",
                  "&:hover": { bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)" },
                }}
              >
                <Refresh />
              </IconButton>
            </Box>

            <Stack direction="row" spacing={0.75} flexWrap="wrap" useFlexGap>
              {FILTER_STATUS_OPTIONS.map((opt) => (
                <Chip
                  key={opt.value}
                  label={opt.label}
                  onClick={() => setFilterStatus(opt.value)}
                  size="small"
                  sx={{
                    fontWeight: 600,
                    fontSize: "0.75rem",
                    ...(filterStatus === opt.value
                      ? {
                          bgcolor: primaryColor,
                          color: "#fff",
                          "&:hover": { bgcolor: "#1e8470" },
                        }
                      : {
                          bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(255,255,255,0.9)",
                          color: secondaryColor,
                          border: "1px solid",
                          borderColor: "rgba(44,165,141,0.2)",
                        }),
                  }}
                />
              ))}
            </Stack>
          </Box>

          <Box sx={{ px: 2 }}>
            {loading ? (
              <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", py: 10, gap: 2 }}>
                <CircularProgress size={44} thickness={4} sx={{ color: primaryColor }} />
                <Typography variant="body2" sx={{ color: secondaryColor }}>
                  กำลังโหลดข้อมูล...
                </Typography>
              </Box>
            ) : list.length === 0 ? (
              <Card
                elevation={0}
                sx={{
                  py: 6,
                  px: 3,
                  textAlign: "center",
                  borderRadius: "16px",
                  border: "2px dashed",
                  borderColor: "rgba(44,165,141,0.2)",
                  bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                }}
              >
                <Gavel sx={{ fontSize: 48, color: primaryColor, mb: 1, opacity: 0.5 }} />
                <Typography variant="body1" fontWeight="bold" sx={{ color: secondaryColor }} gutterBottom>
                  ไม่มีรายการผู้ร้องเรียน
                </Typography>
                <Typography variant="caption" sx={{ color: secondaryColor }}>
                  ลองเปลี่ยนตัวกรองสถานะหรือรอรายการใหม่
                </Typography>
              </Card>
            ) : (
              <>
                <Stack spacing={1.5}>
                  {list.map((item) => {
                  const statusStyle = getStatusColor(item.status);
                  return (
                    <Card
                      key={item.id}
                      elevation={0}
                      onClick={() => handleOpenDetail(item.id)}
                      sx={{
                        overflow: "hidden",
                        borderRadius: "16px",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        cursor: "pointer",
                        transition: "all 0.2s ease",
                        "&:active": { transform: "scale(0.99)" },
                        "&:hover": {
                          borderColor: "rgba(44,165,141,0.4)",
                          boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(44,165,141,0.12)",
                        },
                      }}
                    >
                      <Box sx={{ display: "flex", alignItems: "stretch", minHeight: 72 }}>
                        <Box
                          sx={{
                            width: 4,
                            flexShrink: 0,
                            bgcolor: statusStyle.color,
                            borderRadius: "4px 0 0 4px",
                          }}
                        />
                        <Box sx={{ flex: 1, minWidth: 0, p: 2, display: "flex", flexDirection: "column", justifyContent: "center" }}>
                          <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                            <Typography
                              variant="subtitle2"
                              fontWeight="bold"
                              sx={{
                                flex: 1,
                                minWidth: 0,
                                display: "-webkit-box",
                                WebkitLineClamp: 2,
                                WebkitBoxOrient: "vertical",
                                overflow: "hidden",
                                lineHeight: 1.3,
                                color: labelColor,
                              }}
                            >
                              {item.title}
                            </Typography>
                            <ChevronRight sx={{ color: secondaryColor, flexShrink: 0, mt: 0.25 }} />
                          </Box>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.75, flexWrap: "wrap" }}>
                            <Chip
                              label={STATUS_CONFIG[item.status]?.label ?? item.status}
                              size="small"
                              sx={{ height: 20, fontSize: "0.7rem", fontWeight: 600, bgcolor: statusStyle.bg, color: statusStyle.color }}
                            />
                            <Chip
                              label={PRIORITY_CONFIG[item.priority]?.label ?? item.priority}
                              size="small"
                              sx={{
                                height: 20,
                                fontSize: "0.7rem",
                                fontWeight: 600,
                                bgcolor: getPriorityColor(item.priority).bg,
                                color: getPriorityColor(item.priority).color,
                              }}
                            />
                            {item.attachments && item.attachments.length > 0 && (
                              <Box sx={{ display: "inline-flex", alignItems: "center", gap: 0.25, color: primaryColor, fontSize: "0.7rem" }}>
                                <AttachFile sx={{ fontSize: 14 }} />
                                <Typography component="span" variant="caption" fontWeight={600}>
                                  {item.attachments.length}
                                </Typography>
                              </Box>
                            )}
                          </Box>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.75 }}>
                            <Schedule sx={{ fontSize: 14, color: secondaryColor }} />
                            <Typography variant="caption" sx={{ color: secondaryColor }}>
                              {item.reported_by_name} → {item.against_name} · {formatDateTime(item.created_at)}
                            </Typography>
                          </Box>
                        </Box>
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
                      onChange={(_, p) => fetchList(p)}
                      color="primary"
                    />
                  </Box>
                )}
              </>
            )}
          </Box>
        </Box>
      </AppLayout>

      <Dialog
        open={selectedDetail !== null || detailLoading}
        onClose={() => setSelectedDetail(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 3,
            mx: 1,
            maxHeight: "92vh",
            overflow: "hidden",
            bgcolor: isDark ? "rgba(16,34,30,0.98)" : undefined,
            boxShadow: isDark ? "0 8px 32px rgba(0,0,0,0.4)" : "0 8px 32px rgba(0,0,0,0.12)",
          },
        }}
      >
        {detailLoading ? (
          <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", py: 10 }}>
            <CircularProgress size={40} thickness={4} sx={{ color: primaryColor }} />
          </Box>
        ) : selectedDetail ? (
          <>
            <Box
              sx={{
                background: "linear-gradient(135deg, rgba(44,165,141,0.12) 0%, rgba(44,165,141,0.04) 100%)",
                px: 2,
                pt: 2,
                pb: 1,
              }}
            >
              <Box sx={{ display: "flex", alignItems: "flex-start", justifyContent: "space-between", gap: 1 }}>
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Box sx={{ display: "flex", gap: 0.75, mb: 1, flexWrap: "wrap" }}>
                    <Chip
                      label={STATUS_CONFIG[selectedDetail.status]?.label ?? selectedDetail.status}
                      size="small"
                      sx={{ height: 24, fontWeight: 600, bgcolor: getStatusColor(selectedDetail.status).bg, color: getStatusColor(selectedDetail.status).color }}
                    />
                    <Chip
                      label={PRIORITY_CONFIG[selectedDetail.priority]?.label ?? selectedDetail.priority}
                      size="small"
                      sx={{ height: 24, fontWeight: 600, bgcolor: getPriorityColor(selectedDetail.priority).bg, color: getPriorityColor(selectedDetail.priority).color }}
                    />
                  </Box>
                  <Typography variant="h6" fontWeight="bold" sx={{ lineHeight: 1.35, color: labelColor }}>
                    {selectedDetail.title}
                  </Typography>
                </Box>
                <IconButton
                  aria-label="ปิด"
                  onClick={() => setSelectedDetail(null)}
                  size="small"
                  sx={{ color: secondaryColor, bgcolor: "rgba(0,0,0,0.06)", "&:hover": { bgcolor: "rgba(0,0,0,0.1)" } }}
                >
                  <Close />
                </IconButton>
              </Box>
            </Box>

            <DialogContent sx={{ pt: 2, pb: 3, px: 2 }}>
              <Stack spacing={2}>
                <Card
                  elevation={0}
                  sx={{
                    p: 2,
                    borderRadius: 2,
                    bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
                    <Person sx={{ fontSize: 18, color: primaryColor }} />
                    <Typography variant="subtitle2" fontWeight="bold" sx={{ color: labelColor }}>
                      ข้อมูลผู้เกี่ยวข้อง
                    </Typography>
                  </Box>
                  <Box sx={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 1 }}>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>ร้องโดย</Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor }}>{selectedDetail.reported_by_name || "-"}</Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>ร้องต่อ</Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor }}>{selectedDetail.against_name || "-"}</Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>สร้างเมื่อ</Typography>
                      <Typography variant="body2" sx={{ color: labelColor }}>{formatDateTime(selectedDetail.created_at)}</Typography>
                    </Box>
                    <Box>
                      <Typography variant="caption" sx={{ color: secondaryColor }}>อัปเดตเมื่อ</Typography>
                      <Typography variant="body2" sx={{ color: labelColor }}>{formatDateTime(selectedDetail.updated_at)}</Typography>
                    </Box>
                  </Box>
                </Card>

                <Card
                  elevation={0}
                  sx={{
                    p: 2,
                    borderRadius: 2,
                    bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                  }}
                >
                  <Typography variant="subtitle2" fontWeight="bold" sx={{ color: labelColor }} gutterBottom>
                    รายละเอียด
                  </Typography>
                  <Typography variant="body2" sx={{ whiteSpace: "pre-wrap", lineHeight: 1.7, color: labelColor }}>
                    {selectedDetail.description || "-"}
                  </Typography>
                </Card>

                {selectedDetail.attachments && selectedDetail.attachments.length > 0 && (
                  <Card
                    elevation={0}
                    sx={{
                      p: 2,
                      borderRadius: 2,
                      bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(44,165,141,0.04)",
                      border: "1px solid",
                      borderColor: "rgba(44,165,141,0.2)",
                    }}
                  >
                    <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mb: 1.5 }}>
                      <AttachFile sx={{ fontSize: 18, color: primaryColor }} />
                      <Typography variant="subtitle2" fontWeight="bold" sx={{ color: labelColor }}>
                        ไฟล์แนบ ({selectedDetail.attachments.length})
                      </Typography>
                    </Box>
                    <Stack spacing={0.75}>
                      {selectedDetail.attachments.map((att) => (
                        <Button
                          key={att.id}
                          fullWidth
                          size="small"
                          href={att.url}
                          target="_blank"
                          rel="noopener noreferrer"
                          startIcon={<AttachFile sx={{ fontSize: 18 }} />}
                          endIcon={<OpenInNew sx={{ fontSize: 16 }} />}
                          sx={{
                            justifyContent: "space-between",
                            textTransform: "none",
                            py: 1.25,
                            px: 1.5,
                            borderRadius: 1.5,
                            bgcolor: isDark ? "rgba(44,165,141,0.08)" : "rgba(44,165,141,0.06)",
                            color: labelColor,
                            fontWeight: 500,
                            "&:hover": {
                              bgcolor: isDark ? "rgba(44,165,141,0.12)" : "rgba(44,165,141,0.1)",
                            },
                          }}
                        >
                          <Typography variant="body2" noWrap sx={{ flex: 1, textAlign: "left", overflow: "hidden", textOverflow: "ellipsis", mr: 1, color: labelColor }}>
                            {att.name}
                          </Typography>
                        </Button>
                      ))}
                    </Stack>
                  </Card>
                )}
              </Stack>
            </DialogContent>
          </>
        ) : null}
      </Dialog>
    </>
  );
};

export default ComplainantManagement;
