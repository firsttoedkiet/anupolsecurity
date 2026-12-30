import { useCallback, useContext, useEffect, useState } from "react";
import {
  Badge,
  Box,
  Button,
  CircularProgress,
  Drawer,
  IconButton,
  List,
  ListItemButton,
  Typography,
} from "@mui/material";
import { ChevronRight, Close, Notifications } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext } from "@/context/Context";

interface NotificationItem {
  id: number;
  type: string;
  severity: "info" | "warn" | "critical";
  title: string;
  body: string | null;
  is_read: boolean;
  created_at: string;
  mobile_route: string | null;
}

const POLL_MS = 60_000;

const SEVERITY_COLOR = {
  info: "info.main",
  warn: "warning.main",
  critical: "error.main",
} as const;

/** กระดิ่งแจ้งเตือนบนแถบหัว ใช้รายการและสถานะอ่านชุดเดียวกับเว็บ */
const NotificationBell = () => {
  const { Get, Post } = useContext(HttpContext);
  const navigate = useNavigate();
  const [open, setOpen] = useState(false);
  const [unread, setUnread] = useState(0);
  const [items, setItems] = useState<NotificationItem[]>([]);
  const [status, setStatus] = useState<"loading" | "ready" | "error">("loading");

  const refreshCount = useCallback(async () => {
    try {
      const res = await Get("notifications/unread-count");
      setUnread(Number(res?.data?.unread_count) || 0);
    } catch {
      // คงตัวเลขเดิมไว้ แล้วลองใหม่ในรอบถัดไป
    }
  }, [Get]);

  // แถบหัวถูกสร้างใหม่ทุกครั้งที่เปลี่ยนหน้า จึงได้ตัวเลขล่าสุดตอนเปลี่ยนหน้าด้วย
  useEffect(() => {
    const refreshIfVisible = () => {
      if (document.visibilityState === "visible") refreshCount();
    };
    refreshIfVisible();
    const timer = window.setInterval(refreshIfVisible, POLL_MS);
    document.addEventListener("visibilitychange", refreshIfVisible);
    return () => {
      window.clearInterval(timer);
      document.removeEventListener("visibilitychange", refreshIfVisible);
    };
    // HttpProvider สร้าง Get ใหม่ทุกครั้งที่ render จึงผูกแค่ตอนเปิดหน้า
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const loadItems = async () => {
    setStatus("loading");
    try {
      const res = await Get("notifications");
      setItems(Array.isArray(res?.data?.items) ? res.data.items : []);
      setUnread(Number(res?.data?.unread_count) || 0);
      setStatus("ready");
    } catch {
      setStatus("error");
    }
  };

  const handleOpen = () => {
    setOpen(true);
    loadItems();
  };

  const markRead = async (item: NotificationItem) => {
    if (item.is_read) return;
    try {
      const res = await Post(`notifications/${item.id}/read`, {});
      setItems((rows) => rows.map((row) => (row.id === item.id ? { ...row, is_read: true } : row)));
      setUnread(Number(res?.data?.unread_count) || 0);
    } catch {
      // ยังเปิดงานได้ตามปกติ รายการจะค้างเป็นยังไม่อ่าน
    }
  };

  const handleSelect = async (item: NotificationItem) => {
    // รอให้บันทึกก่อน หน้าใหม่จะได้ตัวเลขที่ลดลงแล้ว
    await markRead(item);
    if (item.mobile_route) {
      setOpen(false);
      navigate(item.mobile_route);
    }
  };

  const handleReadAll = async () => {
    try {
      const res = await Post("notifications/read-all", {});
      setItems((rows) => rows.map((row) => ({ ...row, is_read: true })));
      setUnread(Number(res?.data?.unread_count) || 0);
    } catch {
      setStatus("error");
    }
  };

  return (
    <>
      <IconButton
        onClick={handleOpen}
        aria-label={unread > 0 ? `การแจ้งเตือน ยังไม่อ่าน ${unread} รายการ` : "การแจ้งเตือน"}
        sx={{ width: 40, height: 40, borderRadius: 2, color: "text.primary", "&:hover": { bgcolor: "action.hover" } }}
      >
        <Badge badgeContent={unread} max={99} color="error">
          <Notifications fontSize="small" />
        </Badge>
      </IconButton>

      <Drawer
        anchor="right"
        open={open}
        onClose={() => setOpen(false)}
        PaperProps={{ sx: { width: "min(100vw, 400px)", display: "flex", flexDirection: "column" } }}
      >
        <Box sx={{ display: "flex", alignItems: "center", gap: 1, px: 4, py: 2, borderBottom: 1, borderColor: "divider" }}>
          <Typography component="h2" sx={{ flex: 1, fontWeight: 700, fontSize: "1rem" }}>
            การแจ้งเตือน
          </Typography>
          {unread > 0 && (
            <Button size="small" onClick={handleReadAll} sx={{ color: "text.primary" }}>
              อ่านทั้งหมด
            </Button>
          )}
          <IconButton onClick={() => setOpen(false)} aria-label="ปิด">
            <Close fontSize="small" />
          </IconButton>
        </Box>

        {status === "loading" && (
          <Box sx={{ display: "flex", justifyContent: "center", py: 10 }}>
            <CircularProgress size={28} sx={{ color: "text.secondary" }} />
          </Box>
        )}
        {status === "error" && (
          <Box sx={{ textAlign: "center", py: 10, px: 4 }}>
            <Typography color="text.secondary">โหลดหรือบันทึกการแจ้งเตือนไม่สำเร็จ</Typography>
            <Button onClick={loadItems} sx={{ mt: 2, color: "text.primary" }}>
              ลองใหม่
            </Button>
          </Box>
        )}
        {status === "ready" && items.length === 0 && (
          <Typography color="text.secondary" sx={{ textAlign: "center", py: 10 }}>
            ไม่มีการแจ้งเตือน
          </Typography>
        )}
        {status === "ready" && items.length > 0 && (
          <List disablePadding sx={{ flex: 1, overflowY: "auto", pb: "env(safe-area-inset-bottom, 0px)" }}>
            {items.map((item) => (
              <ListItemButton
                key={item.id}
                onClick={() => handleSelect(item)}
                sx={{
                  alignItems: "flex-start",
                  gap: 2,
                  px: 4,
                  py: 3,
                  borderBottom: 1,
                  borderColor: "divider",
                  bgcolor: item.is_read ? "transparent" : "action.hover",
                }}
              >
                <Box
                  role={item.is_read ? undefined : "img"}
                  aria-label={item.is_read ? undefined : "ยังไม่อ่าน"}
                  sx={{
                    width: 8,
                    height: 8,
                    mt: 2,
                    flexShrink: 0,
                    borderRadius: "50%",
                    bgcolor: item.is_read ? "transparent" : SEVERITY_COLOR[item.severity] ?? "info.main",
                  }}
                />
                <Box sx={{ flex: 1, minWidth: 0 }}>
                  <Typography sx={{ fontSize: "0.9rem", fontWeight: item.is_read ? 400 : 700, overflowWrap: "anywhere" }}>
                    {item.title}
                  </Typography>
                  {item.body && (
                    <Typography color="text.secondary" sx={{ fontSize: "0.8rem", overflowWrap: "anywhere" }}>
                      {item.body}
                    </Typography>
                  )}
                  <Typography color="text.secondary" sx={{ fontSize: "0.75rem", mt: 0.5 }}>
                    {item.created_at} น.
                  </Typography>
                </Box>
                {item.mobile_route && <ChevronRight fontSize="small" sx={{ mt: 0.5, color: "text.secondary" }} />}
              </ListItemButton>
            ))}
          </List>
        )}
      </Drawer>
    </>
  );
};

export default NotificationBell;
