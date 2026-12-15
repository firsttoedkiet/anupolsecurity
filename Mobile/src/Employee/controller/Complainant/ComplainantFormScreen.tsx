import { useState, useContext, useEffect, useRef } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  Paper,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  IconButton,
  Chip,
  useTheme,
} from "@mui/material";
import {
  AttachFile,
  Close,
  Send,
  Gavel,
} from "@mui/icons-material";
import AppLayout from "@/_layout/Applayout";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";

interface UserOption {
  id: number;
  name: string;
}

interface PriorityOption {
  value: string;
  label: string;
}

type ComplainantFormScreenProps = {
  listPath: string;
};

const ComplainantFormScreen = ({ listPath }: ComplainantFormScreenProps) => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, PostForm } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const fileInputRef = useRef<HTMLInputElement>(null);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const [loadingForm, setLoadingForm] = useState(true);
  const [submitting, setSubmitting] = useState(false);
  const [users, setUsers] = useState<UserOption[]>([]);
  const [priorities, setPriorities] = useState<PriorityOption[]>([]);

  const [title, setTitle] = useState("");
  const [description, setDescription] = useState("");
  const [reportedById, setReportedById] = useState<number>(0);
  const [reportedByName, setReportedByName] = useState("");
  const [againstId, setAgainstId] = useState<number | "">("");
  const [priority, setPriority] = useState("medium");
  const [attachments, setAttachments] = useState<File[]>([]);

  const fieldSx = {
    "& .MuiOutlinedInput-root": {
      borderRadius: 3,
      bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f6f8f8",
      fontSize: 14,
      "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
      "&.Mui-focused fieldset": { borderColor: "#2ca58d", borderWidth: 2 },
    },
    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
  };

  const selectSx = {
    borderRadius: 3,
    bgcolor: isDark ? "rgba(10,35,66,0.3)" : "#f6f8f8",
    "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.25)" },
    "&:hover .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.5)" },
    "&.Mui-focused .MuiOutlinedInput-notchedOutline": { borderColor: "#2ca58d", borderWidth: 2 },
  };

  useEffect(() => {
    const load = async () => {
      setLoadingForm(true);
      try {
        const res = await Get("complainant/form-data");
        if (res?.data?.status === "success" && res?.data?.data) {
          const data = res.data.data;
          setUsers(data.users ?? []);
          setPriorities(data.priorities ?? []);
          const reporterId = Number(data.reported_by_id ?? auth?.user?.id ?? 0);
          const reporterName = String(data.reported_by_name ?? auth?.user?.name ?? "");
          setReportedById(reporterId);
          setReportedByName(reporterName);
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถโหลดฟอร์มได้", "error");
          navigate(listPath);
        }
      } catch (err: unknown) {
        const msg =
          (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
          "ไม่สามารถโหลดฟอร์มได้";
        AddAlert(msg, "error");
        navigate(listPath);
      } finally {
        setLoadingForm(false);
      }
    };
    load();
  }, [Get, AddAlert, navigate, listPath, auth?.user?.id]);

  const handleFileSelect = (e: React.ChangeEvent<HTMLInputElement>) => {
    const files = e.target.files;
    if (!files?.length) return;
    const next: File[] = [];
    for (let i = 0; i < files.length; i++) {
      const file = files[i];
      if (file.size > 10 * 1024 * 1024) {
        AddAlert(`ไฟล์ ${file.name} เกิน 10MB`, "error");
        continue;
      }
      next.push(file);
    }
    setAttachments((prev) => [...prev, ...next]);
    if (fileInputRef.current) fileInputRef.current.value = "";
  };

  const removeAttachment = (index: number) => {
    setAttachments((prev) => prev.filter((_, i) => i !== index));
  };

  const handleSubmit = async () => {
    if (!title.trim()) {
      AddAlert("กรุณากรอกหัวข้อ", "error");
      return;
    }
    if (!reportedById) {
      AddAlert("ไม่พบข้อมูลผู้รายงาน", "error");
      return;
    }
    if (!againstId) {
      AddAlert("กรุณาเลือกร้องเรียนต่อ", "error");
      return;
    }
    if (reportedById === againstId) {
      AddAlert("รายงานโดยและร้องเรียนต่อต้องเป็นคนละคน", "error");
      return;
    }

    try {
      setSubmitting(true);
      const fd = new FormData();
      fd.append("title", title.trim());
      fd.append("description", description.trim());
      fd.append("reported_by_id", String(reportedById));
      fd.append("against_id", String(againstId));
      fd.append("priority", priority);
      attachments.forEach((file) => fd.append("attachment[]", file));

      const res = await PostForm("complainant/store", fd);
      if (res?.data?.status === "success") {
        AddAlert(res?.data?.message || "สร้างเรื่องร้องเรียนเรียบร้อยแล้ว", "success");
        navigate(listPath);
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถสร้างเรื่องร้องเรียนได้", "error");
      }
    } catch (err: unknown) {
      const msg =
        (err as { response?: { data?: { message?: string } } })?.response?.data?.message ||
        "เกิดข้อผิดพลาดในการส่งข้อมูล";
      AddAlert(msg, "error");
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      title="สร้างเรื่องร้องเรียน"
      showBackButton={true}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showBottomNav={true}
      onBackClick={() => navigate(listPath)}
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{ pt: 1, pb: 10, px: 2 }}
    >
      <Box sx={{ maxWidth: 560, mx: "auto", width: "100%" }}>
        {loadingForm ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 10, gap: 2 }}>
            <CircularProgress size={44} sx={{ color: "#2ca58d" }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>
              กำลังโหลดฟอร์ม...
            </Typography>
          </Box>
        ) : (
          <Paper
            elevation={0}
            sx={{
              p: 2.5,
              borderRadius: "16px",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
            }}
          >
            <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 2.5 }}>
              <Box
                sx={{
                  width: 40,
                  height: 40,
                  borderRadius: 2,
                  bgcolor: "#2ca58d",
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
                  แบบฟอร์มร้องเรียน
                </Typography>
                <Typography variant="caption" sx={{ color: secondaryColor }}>
                  กรอกข้อมูลและเลือกผู้เกี่ยวข้อง
                </Typography>
              </Box>
            </Box>

            <TextField
              fullWidth
              label="หัวข้อ"
              value={title}
              onChange={(e) => setTitle(e.target.value)}
              required
              sx={{ ...fieldSx, mb: 2 }}
            />

            <TextField
              fullWidth
              label="รายงานโดย"
              value={reportedByName}
              disabled
              sx={{ ...fieldSx, mb: 2 }}
              helperText="ล็อกเป็นผู้ใช้ที่ล็อกอิน"
            />

            <FormControl fullWidth sx={{ mb: 2 }} required>
              <InputLabel>ร้องเรียนต่อ</InputLabel>
              <Select
                value={againstId === "" ? "" : againstId}
                label="ร้องเรียนต่อ"
                onChange={(e) => setAgainstId(Number(e.target.value))}
                sx={selectSx}
              >
                <MenuItem value="" disabled>
                  เลือกผู้ใช้
                </MenuItem>
                {users.map((u) => (
                  <MenuItem key={u.id} value={u.id}>
                    {u.name}
                  </MenuItem>
                ))}
              </Select>
            </FormControl>

            <FormControl fullWidth sx={{ mb: 2 }} required>
              <InputLabel>ความสำคัญ</InputLabel>
              <Select
                value={priority}
                label="ความสำคัญ"
                onChange={(e) => setPriority(e.target.value)}
                sx={selectSx}
              >
                {priorities.map((p) => (
                  <MenuItem key={p.value} value={p.value}>
                    {p.label}
                  </MenuItem>
                ))}
              </Select>
            </FormControl>

            <TextField
              fullWidth
              label="รายละเอียด"
              value={description}
              onChange={(e) => setDescription(e.target.value)}
              multiline
              rows={4}
              sx={{ ...fieldSx, mb: 2 }}
            />

            <Typography variant="subtitle2" sx={{ color: labelColor, mb: 1 }}>
              ไฟล์แนบ (ไม่บังคับ)
            </Typography>
            <input
              ref={fileInputRef}
              type="file"
              multiple
              accept="image/*,.pdf,.doc,.docx"
              style={{ display: "none" }}
              onChange={handleFileSelect}
            />
            <Button
              variant="outlined"
              startIcon={<AttachFile />}
              onClick={() => fileInputRef.current?.click()}
              sx={{
                mb: 1.5,
                borderRadius: 3,
                borderColor: "rgba(44,165,141,0.4)",
                color: "#2ca58d",
                textTransform: "none",
              }}
            >
              แนบไฟล์
            </Button>
            {attachments.length > 0 && (
              <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1, mb: 2 }}>
                {attachments.map((file, idx) => (
                  <Chip
                    key={`${file.name}-${idx}`}
                    label={file.name}
                    size="small"
                    onDelete={() => removeAttachment(idx)}
                    deleteIcon={<Close />}
                    sx={{ maxWidth: "100%" }}
                  />
                ))}
              </Box>
            )}

            <Button
              fullWidth
              variant="contained"
              size="large"
              disabled={submitting}
              onClick={handleSubmit}
              startIcon={submitting ? <CircularProgress size={20} color="inherit" /> : <Send />}
              sx={{
                mt: 1,
                py: 1.4,
                borderRadius: 3,
                bgcolor: "#2ca58d",
                textTransform: "none",
                fontWeight: 700,
                boxShadow: "0 4px 14px rgba(44,165,141,0.35)",
                "&:hover": { bgcolor: "#248f7a" },
              }}
            >
              {submitting ? "กำลังส่ง..." : "ส่งเรื่องร้องเรียน"}
            </Button>
          </Paper>
        )}
      </Box>
    </AppLayout>
  );
};

export default ComplainantFormScreen;
