import React, { useState, useRef, useEffect } from "react";
import {
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
  Button,
  Checkbox,
  FormControlLabel,
  Box,
  Typography,
  CircularProgress,
} from "@mui/material";
import { HttpContext, MainContext } from "@/context/Context";

interface PolicyDialogProps {
  open: boolean;
  policy: {
    id: number;
    title: string;
    version: string;
    content: string;
  } | null;
  onAccept: () => void;
}

const PolicyDialog: React.FC<PolicyDialogProps> = ({ open, policy, onAccept }) => {
  const { Post, ErrorResponse, MessageResponse } = React.useContext(HttpContext);
  const { AddAlert } = React.useContext(MainContext);
  const [accepted, setAccepted] = useState(false);
  const [loading, setLoading] = useState(false);
  const [canScroll, setCanScroll] = useState(false);
  const contentRef = useRef<HTMLDivElement>(null);
  const scrollContainerRef = useRef<HTMLDivElement>(null);

  // Reset state เมื่อ dialog เปิด/ปิด
  useEffect(() => {
    if (!open) {
      setAccepted(false);
      setCanScroll(false);
      setLoading(false);
    }
  }, [open]);

  // ตรวจสอบว่าสามารถ scroll ลงสุดได้หรือไม่
  useEffect(() => {
    if (!open) return;

    let container: HTMLDivElement | null = null;
    let retryTimeout: ReturnType<typeof setTimeout> | null = null;

    const checkScroll = () => {
      if (!container) return;

      const { scrollTop, scrollHeight, clientHeight } = container;

      if (scrollHeight <= clientHeight) {
        setCanScroll(true);
        return;
      }

      const isAtBottom = scrollHeight - scrollTop - clientHeight < 10;
      setCanScroll(isAtBottom);
    };

    const setup = () => {
      container = scrollContainerRef.current;

      if (!container) {
        retryTimeout = setTimeout(setup, 150);
        return;
      }

      container.addEventListener("scroll", checkScroll);
      setTimeout(checkScroll, 50);
    };

    setup();

    return () => {
      if (retryTimeout) {
        clearTimeout(retryTimeout);
      }
      if (container) {
        container.removeEventListener("scroll", checkScroll);
      }
    };
  }, [open, policy?.content]);

  const handleAccept = async () => {
    if (!accepted) {
      AddAlert("กรุณายอมรับ Policy ก่อน", "warning");
      return;
    }

    // ป้องกันการเรียก API ซ้ำ
    if (loading) {
      return;
    }

    setLoading(true);
    try {
      const response = await Post("policy/accept", {});
      AddAlert(MessageResponse(response) || "ยอมรับ Policy สำเร็จ", "success");
      
      // เรียก onAccept หลังจาก API สำเร็จ
      setTimeout(() => {
        onAccept();
      }, 100);
    } catch (err) {
      AddAlert(ErrorResponse(err), "error");
      setLoading(false);
    }
  };

  if (!policy) return null;

  return (
    <Dialog
      open={open}
      maxWidth="md"
      fullWidth
      PaperProps={{
        sx: {
          borderRadius: 3,
          maxHeight: "90vh",
        },
      }}
    >
      <DialogTitle>
        <Typography variant="h6" component="div">
          {policy.title}
        </Typography>
        <Typography variant="caption" color="text.secondary">
          เวอร์ชั่น: {policy.version}
        </Typography>
      </DialogTitle>
      <DialogContent dividers>
        <Box
          ref={scrollContainerRef}
          sx={{
            maxHeight: "400px",
            overflowY: "auto",
            pr: 1,
            "&::-webkit-scrollbar": {
              width: "8px",
            },
            "&::-webkit-scrollbar-track": {
              background: "#f1f1f1",
              borderRadius: "4px",
            },
            "&::-webkit-scrollbar-thumb": {
              background: "#888",
              borderRadius: "4px",
              "&:hover": {
                background: "#555",
              },
            },
          }}
        >
          <Typography
            ref={contentRef}
            variant="body1"
            component="div"
            sx={{
              whiteSpace: "pre-wrap",
              wordBreak: "break-word",
            }}
          >
            {policy.content}
          </Typography>
        </Box>
      </DialogContent>
      <DialogActions sx={{ px: 3, pb: 2, flexDirection: "column", gap: 2 }}>
        <FormControlLabel
          control={
            <Checkbox
              checked={accepted}
              onChange={(e) => setAccepted(e.target.checked)}
              disabled={!canScroll || loading}
            />
          }
          label="ยอมรับเงื่อนไข"
          sx={{ width: "100%", m: 0 }}
        />
        <Button
          variant="contained"
          color="primary"
          onClick={handleAccept}
          disabled={!accepted || !canScroll || loading}
          fullWidth
          sx={{
            bgcolor: "#00c853",
            color: "#000",
            fontWeight: "bold",
            "&:hover": {
              bgcolor: "#00a844",
            },
            "&:disabled": {
              bgcolor: "#ccc",
              color: "#666",
            },
          }}
        >
          {loading ? <CircularProgress size={24} /> : "ยืนยัน"}
        </Button>
      </DialogActions>
    </Dialog>
  );
};

export default PolicyDialog;

