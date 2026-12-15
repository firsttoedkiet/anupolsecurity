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
  Snackbar,
  Alert,
  Fab,
} from "@mui/material";
import {
  Close,
  FilterList,
  Refresh,
  Campaign,
  CalendarMonth,
  Add,
  Edit,
  Delete as DeleteIcon,
  AttachFile,
  Download,
  NotificationsActive,
  Image as ImageIcon,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { useContext, useState, useEffect, useCallback } from "react";
import { HttpContext } from "@/context/Context";

interface NoteItem {
  id: number;
  title: string;
  type: string;
  description: string;
  attachment: string;
  attachment_url: string | null;
  image_url?: string | null;
  created_at: string;
  updated_at: string;
}

const TYPE_CONFIG: Record<
  string,
  { label: string; color: string; bg: string; icon: React.ReactNode }
> = {
  urgent: {
    label: "แจ้งเตือนด่วน",
    color: "#c62828",
    bg: "#ffebee",
    icon: <NotificationsActive sx={{ fontSize: 20 }} />,
  },
  announcement: {
    label: "ประกาศ",
    color: "#1565c0",
    bg: "#e3f2fd",
    icon: <Campaign sx={{ fontSize: 20 }} />,
  },
};

const FILTER_OPTIONS = [
  { value: "", label: "ทั้งหมด" },
  { value: "urgent", label: "แจ้งเตือนด่วน" },
  { value: "announcement", label: "ประกาศ" },
];

const AnnouncementManagement = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const primaryColor = "#2ca58d";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const { Get, PostForm, Delete: HttpDelete } = useContext(HttpContext);

  const [notes, setNotes] = useState<NoteItem[]>([]);
  const [pagination, setPagination] = useState<{
    current_page: number;
    total_pages: number;
    total: number;
    per_page: number;
  } | null>(null);
  const [loading, setLoading] = useState(true);
  const [filterType, setFilterType] = useState("");
  const [showFilter, setShowFilter] = useState(false);

  const [selectedNote, setSelectedNote] = useState<NoteItem | null>(null);

  const [formOpen, setFormOpen] = useState(false);
  const [formMode, setFormMode] = useState<"create" | "edit">("create");
  const [formData, setFormData] = useState({
    title: "",
    type: "announcement",
    description: "",
  });
  const [formFile, setFormFile] = useState<File | null>(null);
  const [formThumbnail, setFormThumbnail] = useState<File | null>(null);
  const [formLoading, setFormLoading] = useState(false);
  const [editId, setEditId] = useState<number | null>(null);

  const [deleteId, setDeleteId] = useState<number | null>(null);
  const [deleteLoading, setDeleteLoading] = useState(false);

  const [snackbar, setSnackbar] = useState<{
    open: boolean;
    message: string;
    severity: "success" | "error";
  }>({
    open: false,
    message: "",
    severity: "success",
  });

  const fetchNotes = useCallback(async (page = 1) => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      params.set("page", String(page));
      params.set("per_page", "4");
      if (filterType) params.set("type", filterType);
      const res = await Get(`super-admin/notes?${params.toString()}`);
      if (res?.data?.data?.notes) {
        setNotes(res.data.data.notes);
      }
      const pag = res?.data?.pagination ?? null;
      setPagination(pag);
    } catch (err) {
      console.error("Fetch notes error:", err);
      setNotes([]);
      setPagination(null);
    } finally {
      setLoading(false);
    }
  }, [Get, filterType]);

  useEffect(() => {
    fetchNotes();
  }, [fetchNotes]);

  const filteredNotes = notes;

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

  const getTypeChip = (type: string) => {
    const config = TYPE_CONFIG[type] || {
      label: type,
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

  const openCreateForm = () => {
    setFormMode("create");
    setFormData({ title: "", type: "announcement", description: "" });
    setFormFile(null);
    setFormThumbnail(null);
    setEditId(null);
    setFormOpen(true);
  };

  const openEditForm = (note: NoteItem) => {
    setFormMode("edit");
    setFormData({
      title: note.title,
      type: note.type,
      description: note.description,
    });
    setFormFile(null);
    setFormThumbnail(null);
    setEditId(note.id);
    setSelectedNote(null);
    setFormOpen(true);
  };

  const handleFormSubmit = async () => {
    if (!formData.title.trim() || !formData.description.trim()) {
      setSnackbar({
        open: true,
        message: "กรุณากรอกข้อมูลให้ครบ",
        severity: "error",
      });
      return;
    }

    setFormLoading(true);
    try {
      const fd = new FormData();
      fd.append("title", formData.title);
      fd.append("type", formData.type);
      fd.append("description", formData.description);
      if (formFile) {
        fd.append("attachment", formFile);
      }
      if (formThumbnail) {
        fd.append("thumbnail", formThumbnail);
      }

      if (formMode === "create") {
        await PostForm("super-admin/notes", fd);
        setSnackbar({
          open: true,
          message: "สร้างประกาศเรียบร้อย",
          severity: "success",
        });
      } else if (editId) {
        fd.append("_method", "PUT");
        await PostForm(`super-admin/notes/${editId}`, fd);
        setSnackbar({
          open: true,
          message: "แก้ไขประกาศเรียบร้อย",
          severity: "success",
        });
      }

      setFormOpen(false);
      fetchNotes(pagination?.current_page ?? 1);
    } catch (err) {
      console.error("Form submit error:", err);
      setSnackbar({
        open: true,
        message: "เกิดข้อผิดพลาด",
        severity: "error",
      });
    } finally {
      setFormLoading(false);
    }
  };

  const handleDelete = async () => {
    if (!deleteId) return;
    setDeleteLoading(true);
    try {
      await HttpDelete(`super-admin/notes/${deleteId}`, {});
      setSnackbar({
        open: true,
        message: "ลบประกาศเรียบร้อย",
        severity: "success",
      });
      setDeleteId(null);
      setSelectedNote(null);
      fetchNotes(pagination?.current_page ?? 1);
    } catch (err) {
      console.error("Delete error:", err);
      setSnackbar({
        open: true,
        message: "เกิดข้อผิดพลาดในการลบ",
        severity: "error",
      });
    } finally {
      setDeleteLoading(false);
    }
  };

  return (
    <>
      <AppLayout
        showLogo={false}
        showHeader={true}
        title="ประกาศ"
        showBackButton={true}
        showSubmitButton={false}
        showBackgroundCircles={false}
        showBottomNav={true}
        onBackClick={() => navigate("/admin/home")}
        containerSx={{
          backgroundColor: isDark ? "#10221e" : "#f6f8f8",
          minHeight: "100vh",
        }}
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
            pb: 12,
            display: "flex",
            flexDirection: "column",
            maxWidth: { xs: "100%", sm: "480px" },
            mx: "auto",
            width: "100%",
            px: 1.5,
          }}
        >
          <Box sx={{ pt: 2, px: 0.5, display: "flex", flexDirection: "column", gap: 2 }}>
            {/* Header */}
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between" }}>
              <Typography variant="h6" fontWeight={700} sx={{ color: labelColor }}>
                รายการประกาศ (ทั้งระบบ)
              </Typography>
              <Box sx={{ display: "flex", gap: 0.5 }}>
                <IconButton
                  size="small"
                  onClick={() => setShowFilter(!showFilter)}
                  sx={{
                    width: 36,
                    height: 36,
                    color: primaryColor,
                    bgcolor: isDark ? "rgba(44,165,141,0.12)" : "rgba(44,165,141,0.08)",
                    "&:hover": { bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)" },
                  }}
                >
                  <FilterList />
                </IconButton>
                <IconButton
                  size="small"
                  onClick={() => fetchNotes(pagination?.current_page ?? 1)}
                  sx={{
                    width: 36,
                    height: 36,
                    color: primaryColor,
                    bgcolor: isDark ? "rgba(44,165,141,0.12)" : "rgba(44,165,141,0.08)",
                    "&:hover": { bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.12)" },
                  }}
                >
                  <Refresh />
                </IconButton>
              </Box>
            </Box>

            {/* Filter */}
            {showFilter && (
              <TextField
                select
                label="กรองประเภท"
                value={filterType}
                onChange={(e) => setFilterType(e.target.value)}
                fullWidth
                size="small"
                InputLabelProps={{ sx: { color: secondaryColor } }}
                SelectProps={{
                  sx: {
                    color: labelColor,
                    borderRadius: 2,
                    bgcolor: isDark ? "rgba(44,165,141,0.06)" : "rgba(255,255,255,0.9)",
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
                <CircularProgress size={40} />
                <Typography variant="body2" color="text.secondary">
                  กำลังโหลดข้อมูล...
                </Typography>
              </Box>
            ) : filteredNotes.length === 0 ? (
              <Box
                sx={{
                  py: 5,
                  textAlign: "center",
                  borderRadius: 3,
                  border: "2px dashed",
                  borderColor: "divider",
                  bgcolor: "action.hover",
                }}
              >
                <Campaign sx={{ fontSize: 48, color: "text.disabled", mb: 1.5, opacity: 0.5 }} />
                <Typography variant="body2" color="text.secondary">
                  ไม่มีประกาศขณะนี้
                </Typography>
              </Box>
            ) : (
              <>
                <Stack spacing={1.5}>
                  {filteredNotes.map((note) => {
                  const typeConfig = TYPE_CONFIG[note.type];
                  return (
                    <Card
                      key={note.id}
                      elevation={0}
                      onClick={() => setSelectedNote(note)}
                      sx={{
                        display: "flex",
                        flexDirection: "column",
                        borderRadius: "16px",
                        overflow: "hidden",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.2)",
                        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                        cursor: "pointer",
                        transition: "all 0.2s ease",
                        "&:hover": {
                          borderColor: "rgba(44,165,141,0.4)",
                          boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.2)" : "0 6px 24px rgba(10,35,66,0.08)",
                        },
                      }}
                    >
                      <Box
                        sx={{
                          position: "relative",
                          width: "100%",
                          height: 100,
                          background:
                            note.image_url
                              ? `url("${note.image_url}") center/cover`
                              : note.type === "urgent"
                                ? "linear-gradient(135deg, #f87171 0%, #dc2626 100%)"
                                : "linear-gradient(135deg, #2ca58d 0%, #0d9488 100%)",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        {!note.image_url && (
                          <Campaign sx={{ fontSize: 36, color: "white" }} />
                        )}
                        <Chip
                          label={typeConfig?.label || note.type}
                          size="small"
                          sx={{
                            position: "absolute",
                            top: 8,
                            left: 8,
                            fontSize: "0.65rem",
                            height: 22,
                            fontWeight: 600,
                            bgcolor: note.type === "urgent" ? "#dc2626" : "rgba(44,165,141,0.25)",
                            color: note.type === "urgent" ? "#fff" : "#2ca58d",
                          }}
                        />
                      </Box>
                      <Box sx={{ p: 1.5, flex: 1, minWidth: 0 }}>
                        <Typography
                          variant="subtitle2"
                          fontWeight="bold"
                          sx={{
                            lineHeight: 1.3,
                            display: "-webkit-box",
                            WebkitLineClamp: 2,
                            WebkitBoxOrient: "vertical",
                            overflow: "hidden",
                            color: labelColor,
                          }}
                        >
                          {note.title}
                        </Typography>
                        <Typography
                          variant="caption"
                          display="block"
                          sx={{
                            color: secondaryColor,
                            overflow: "hidden",
                            textOverflow: "ellipsis",
                            whiteSpace: "nowrap",
                          }}
                        >
                          {note.description}
                        </Typography>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.5 }}>
                          {note.attachment && (
                            <AttachFile sx={{ fontSize: 12, color: secondaryColor }} />
                          )}
                          <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                            {formatDateTime(note.created_at)}
                          </Typography>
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
                      onChange={(_, p) => fetchNotes(p)}
                      color="primary"
                    />
                  </Box>
                )}
              </>
            )}
          </Box>
        </Box>

        {/* FAB สร้างประกาศ */}
        <Fab
          onClick={openCreateForm}
          sx={{
            position: "fixed",
            bottom: 80,
            right: 20,
            zIndex: 1000,
            bgcolor: primaryColor,
            color: "#fff",
            "&:hover": { bgcolor: "#1e8470" },
            boxShadow: isDark ? "0 4px 20px rgba(0,0,0,0.3)" : "0 4px 20px rgba(44,165,141,0.35)",
          }}
        >
          <Add />
        </Fab>
      </AppLayout>

      {/* Detail Dialog */}
      <Dialog
        open={selectedNote !== null}
        onClose={() => setSelectedNote(null)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 3,
            mx: 1,
            maxHeight: "90vh",
            bgcolor: isDark ? "rgba(16,34,30,0.98)" : undefined,
            boxShadow: isDark ? "0 24px 64px rgba(0,0,0,0.5)" : "0 24px 64px rgba(0,0,0,0.15)",
          },
        }}
      >
        {selectedNote && (
          <>
            {selectedNote.image_url && (
              <Box
                sx={{
                  width: "100%",
                  height: 140,
                  background: `url("${selectedNote.image_url}") center/cover`,
                }}
              />
            )}
            <DialogTitle
              component="div"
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
                  {getTypeChip(selectedNote.type)}
                </Box>
                <Typography
                  variant="h6"
                  fontWeight="bold"
                  sx={{ lineHeight: 1.3, color: labelColor }}
                >
                  {selectedNote.title}
                </Typography>
              </Box>
              <IconButton
                aria-label="ปิด"
                onClick={() => setSelectedNote(null)}
                size="small"
                sx={{ mt: -0.5, mr: -0.5 }}
              >
                <Close />
              </IconButton>
            </DialogTitle>

            <DialogContent sx={{ pt: 1, pb: 2 }}>
              <Typography
                variant="body2"
                sx={{ lineHeight: 1.8, whiteSpace: "pre-wrap", mb: 2, color: labelColor }}
              >
                {selectedNote.description}
              </Typography>

              {selectedNote.attachment_url && (
                <>
                  <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />
                  <Box sx={{ mb: 2 }}>
                    <Typography variant="subtitle2" fontWeight="bold" sx={{ color: secondaryColor }} gutterBottom>
                      ไฟล์แนบ
                    </Typography>
                    <Button
                      variant="outlined"
                      size="small"
                      startIcon={<Download sx={{ fontSize: 16 }} />}
                      onClick={() =>
                        window.open(selectedNote.attachment_url!, "_blank")
                      }
                      sx={{
                        textTransform: "none",
                        fontSize: "0.75rem",
                        borderColor: "rgba(44,165,141,0.3)",
                        color: primaryColor,
                      }}
                    >
                      {selectedNote.attachment}
                    </Button>
                  </Box>
                </>
              )}

              <Divider sx={{ my: 1.5, borderColor: "rgba(44,165,141,0.2)" }} />

              <Typography variant="caption" sx={{ fontSize: "0.7rem", color: secondaryColor }}>
                <CalendarMonth
                  sx={{ fontSize: 12, mr: 0.5, verticalAlign: "middle", color: secondaryColor }}
                />
                สร้างเมื่อ {formatDateTime(selectedNote.created_at)}
                {selectedNote.updated_at !== selectedNote.created_at && (
                  <>
                    {" "}
                    &middot; แก้ไขเมื่อ{" "}
                    {formatDateTime(selectedNote.updated_at)}
                  </>
                )}
              </Typography>

              <Box sx={{ display: "flex", gap: 1, mt: 2 }}>
                <Button
                  variant="outlined"
                  size="small"
                  startIcon={<Edit sx={{ fontSize: 16 }} />}
                  onClick={() => openEditForm(selectedNote)}
                  sx={{ flex: 1, textTransform: "none", borderColor: "rgba(44,165,141,0.3)", color: primaryColor }}
                >
                  แก้ไข
                </Button>
                <Button
                  variant="outlined"
                  size="small"
                  color="error"
                  startIcon={<DeleteIcon sx={{ fontSize: 16 }} />}
                  onClick={() => setDeleteId(selectedNote.id)}
                  sx={{ flex: 1, textTransform: "none" }}
                >
                  ลบ
                </Button>
              </Box>

              <Button
                variant="text"
                fullWidth
                onClick={() => setSelectedNote(null)}
                sx={{ mt: 1, color: secondaryColor }}
              >
                ปิด
              </Button>
            </DialogContent>
          </>
        )}
      </Dialog>

      {/* Create/Edit Form Dialog */}
      <Dialog
        open={formOpen}
        onClose={() => !formLoading && setFormOpen(false)}
        maxWidth="sm"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 3,
            mx: 1,
            boxShadow:
              theme.palette.mode === "dark"
                ? "0 24px 64px rgba(0,0,0,0.5)"
                : "0 24px 64px rgba(0,0,0,0.15)",
          },
        }}
      >
        <DialogTitle
          component="div"
          sx={{
            display: "flex",
            justifyContent: "space-between",
            alignItems: "center",
          }}
        >
          <Typography variant="h6" fontWeight="bold" sx={{ color: labelColor }}>
            {formMode === "create" ? "สร้างประกาศใหม่" : "แก้ไขประกาศ"}
          </Typography>
          <IconButton
            onClick={() => !formLoading && setFormOpen(false)}
            size="small"
          >
            <Close />
          </IconButton>
        </DialogTitle>
        <DialogContent sx={{ pt: 2, pb: 2 }}>
          <Stack spacing={2} sx={{ mt: 1 }}>
            <TextField
              label="หัวข้อ"
              value={formData.title}
              onChange={(e) =>
                setFormData({ ...formData, title: e.target.value })
              }
              fullWidth
              size="small"
              required
              disabled={formLoading}
              InputLabelProps={{ sx: { color: secondaryColor } }}
              sx={{
                "& .MuiOutlinedInput-input": { color: labelColor },
                "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
              }}
            />

            <TextField
              select
              label="ประเภท"
              value={formData.type}
              onChange={(e) =>
                setFormData({ ...formData, type: e.target.value })
              }
              fullWidth
              size="small"
              disabled={formLoading}
              InputLabelProps={{ sx: { color: secondaryColor } }}
              SelectProps={{
                sx: {
                  color: labelColor,
                  "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
                },
              }}
            >
              <MenuItem value="announcement">ประกาศ</MenuItem>
              <MenuItem value="urgent">แจ้งเตือนด่วน</MenuItem>
            </TextField>

            <TextField
              label="รายละเอียด"
              value={formData.description}
              onChange={(e) =>
                setFormData({ ...formData, description: e.target.value })
              }
              fullWidth
              size="small"
              multiline
              rows={5}
              required
              disabled={formLoading}
              InputLabelProps={{ sx: { color: secondaryColor } }}
              sx={{
                "& .MuiOutlinedInput-input": { color: labelColor },
                "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
              }}
            />

            <Box>
              <Typography variant="caption" sx={{ color: secondaryColor }} gutterBottom display="block">
                รูป Thumbnail (ไม่บังคับ)
              </Typography>
              <Button
                variant="outlined"
                component="label"
                size="small"
                startIcon={<ImageIcon sx={{ fontSize: 16 }} />}
                disabled={formLoading}
                sx={{ textTransform: "none", borderColor: "rgba(44,165,141,0.3)", color: primaryColor, mr: 1 }}
              >
                {formThumbnail ? formThumbnail.name : "เลือกรูป"}
                <input
                  type="file"
                  accept="image/*"
                  hidden
                  onChange={(e) => {
                    if (e.target.files?.[0]) setFormThumbnail(e.target.files[0]);
                  }}
                />
              </Button>
              {formThumbnail && (
                <IconButton size="small" onClick={() => setFormThumbnail(null)}>
                  <Close sx={{ fontSize: 14 }} />
                </IconButton>
              )}
            </Box>

            <Box>
              <Typography variant="caption" sx={{ color: secondaryColor }} gutterBottom display="block">
                ไฟล์แนบ (ไม่บังคับ)
              </Typography>
              <Button
                variant="outlined"
                component="label"
                size="small"
                startIcon={<AttachFile sx={{ fontSize: 16 }} />}
                disabled={formLoading}
                sx={{
                  textTransform: "none",
                  borderColor: "rgba(44,165,141,0.3)",
                  color: primaryColor,
                }}
              >
                {formFile ? formFile.name : "เลือกไฟล์"}
                <input
                  type="file"
                  hidden
                  onChange={(e) => {
                    if (e.target.files && e.target.files[0]) {
                      setFormFile(e.target.files[0]);
                    }
                  }}
                />
              </Button>
              {formFile && (
                <IconButton
                  size="small"
                  onClick={() => setFormFile(null)}
                  sx={{ ml: 1 }}
                >
                  <Close sx={{ fontSize: 14 }} />
                </IconButton>
              )}
            </Box>

            <Button
              variant="contained"
              fullWidth
              onClick={handleFormSubmit}
              disabled={formLoading}
              sx={{
                textTransform: "none",
                py: 1.2,
                bgcolor: primaryColor,
                "&:hover": { bgcolor: "#1e8470" },
              }}
            >
              {formLoading ? (
                <CircularProgress size={22} color="inherit" />
              ) : formMode === "create" ? (
                "สร้างประกาศ"
              ) : (
                "บันทึกการแก้ไข"
              )}
            </Button>
          </Stack>
        </DialogContent>
      </Dialog>

      {/* Delete Confirmation Dialog */}
      <Dialog
        open={deleteId !== null}
        onClose={() => !deleteLoading && setDeleteId(null)}
        maxWidth="xs"
        fullWidth
        PaperProps={{
          sx: {
            borderRadius: 3,
            mx: 1,
            bgcolor: isDark ? "rgba(16,34,30,0.98)" : undefined,
            boxShadow: isDark ? "0 24px 64px rgba(0,0,0,0.5)" : "0 24px 64px rgba(0,0,0,0.15)",
          },
        }}
      >
        <DialogTitle component="div">
          <Typography variant="h6" fontWeight="bold" sx={{ color: labelColor }}>
            ยืนยันการลบ
          </Typography>
        </DialogTitle>
        <DialogContent>
          <Typography variant="body2" sx={{ mb: 2, color: secondaryColor }}>
            คุณต้องการลบประกาศนี้หรือไม่? การดำเนินการนี้ไม่สามารถย้อนกลับได้
          </Typography>
          <Box sx={{ display: "flex", gap: 1 }}>
            <Button
              variant="outlined"
              fullWidth
              onClick={() => setDeleteId(null)}
              disabled={deleteLoading}
              sx={{ textTransform: "none", borderColor: "rgba(44,165,141,0.3)", color: primaryColor }}
            >
              ยกเลิก
            </Button>
            <Button
              variant="contained"
              fullWidth
              color="error"
              onClick={handleDelete}
              disabled={deleteLoading}
              sx={{ textTransform: "none" }}
            >
              {deleteLoading ? (
                <CircularProgress size={22} color="inherit" />
              ) : (
                "ลบ"
              )}
            </Button>
          </Box>
        </DialogContent>
      </Dialog>

      {/* Snackbar */}
      <Snackbar
        open={snackbar.open}
        autoHideDuration={3000}
        onClose={() => setSnackbar({ ...snackbar, open: false })}
        anchorOrigin={{ vertical: "top", horizontal: "center" }}
      >
        <Alert
          onClose={() => setSnackbar({ ...snackbar, open: false })}
          severity={snackbar.severity}
          variant="filled"
          sx={{ width: "100%" }}
        >
          {snackbar.message}
        </Alert>
      </Snackbar>
    </>
  );
};

export default AnnouncementManagement;
