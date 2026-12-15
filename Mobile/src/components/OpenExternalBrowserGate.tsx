import { useCallback, useState } from "react";
import { Box, Button, Typography, Paper } from "@mui/material";
import OpenInNewIcon from "@mui/icons-material/OpenInNew";
import ContentCopyIcon from "@mui/icons-material/ContentCopy";
import {
  shouldBlockInAppBrowser,
  tryOpenInChromeOrSafari,
  copyPageUrlToClipboard,
} from "@/utils/inAppBrowser";

type Props = {
  children: React.ReactNode;
};

export default function OpenExternalBrowserGate({ children }: Props) {
  const [copyDone, setCopyDone] = useState(false);

  const pageUrl = typeof window !== "undefined" ? window.location.href : "";

  const handleOpenExternal = useCallback(() => {
    tryOpenInChromeOrSafari(pageUrl);
  }, [pageUrl]);

  const handleCopy = useCallback(async () => {
    const ok = await copyPageUrlToClipboard(pageUrl);
    setCopyDone(ok);
    if (ok) {
      window.setTimeout(() => setCopyDone(false), 4000);
    }
  }, [pageUrl]);

  if (!shouldBlockInAppBrowser()) {
    return <>{children}</>;
  }

  return (
    <Box
      sx={{
        position: "fixed",
        inset: 0,
        zIndex: 99999,
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        p: 2,
        bgcolor: "rgba(10, 35, 66, 0.97)",
        overflow: "auto",
      }}
    >
      <Paper
        elevation={8}
        sx={{
          maxWidth: 420,
          width: "100%",
          p: 3,
          borderRadius: 3,
          textAlign: "center",
        }}
      >
        <Typography variant="h6" fontWeight={700} gutterBottom sx={{ color: "#0a2342" }}>
          เปิดใน Chrome หรือ Safari
        </Typography>
        <Typography variant="body2" sx={{ color: "text.secondary", mb: 2, lineHeight: 1.6 }}>
          แอปนี้ต้องใช้กล้องและตำแหน่ง — เบราว์เซอร์ภายใน LINE / Facebook / Instagram มักบล็อกฟีเจอร์เหล่านี้
          กรุณาเปิดลิงก์นี้ใน{" "}
          <strong>Google Chrome</strong> หรือ <strong>Safari</strong>
        </Typography>
        <Button
          variant="contained"
          fullWidth
          size="large"
          startIcon={<OpenInNewIcon />}
          onClick={handleOpenExternal}
          sx={{
            mb: 1.5,
            py: 1.25,
            bgcolor: "#2ca58d",
            "&:hover": { bgcolor: "#248f7a" },
            fontWeight: 700,
          }}
        >
          เปิดใน Chrome / Safari
        </Button>
        <Button
          variant="outlined"
          fullWidth
          size="medium"
          startIcon={<ContentCopyIcon />}
          onClick={handleCopy}
          sx={{ mb: 2, textTransform: "none" }}
        >
          {copyDone ? "คัดลอกแล้ว — วางในเบราว์เซอร์" : "คัดลอกลิงก์"}
        </Button>
        <Typography variant="caption" display="block" sx={{ color: "text.secondary", lineHeight: 1.5 }}>
          iOS: หากไม่สลับอัตโนมัติ ให้แตะ ⋮ หรือแชร์ → เปิดใน Safari
          <br />
          Android: หาก Chrome ไม่เปิด ให้วางลิงก์ที่คัดลอกใน Chrome
          <br />
          หลังอนุญาตกล้อง/ตำแหน่ง เลือก “ขณะใช้เว็บ” หรือ “อนุญาตทุกครั้ง” — อย่าเลือกแค่ครั้งเดียวจะต้องอนุญาตใหม่บ่อย
        </Typography>
      </Paper>
    </Box>
  );
}
