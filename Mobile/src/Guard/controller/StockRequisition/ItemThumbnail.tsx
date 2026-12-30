import { useEffect, useState } from "react";
import { Box, Dialog, IconButton } from "@mui/material";
import { CheckroomOutlined, Close } from "@mui/icons-material";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface Props {
  url: string | null | undefined;
  alt: string;
  size: number;
  closeLabel: string;
  square?: boolean;
}

/** รูปสินค้า แตะเพื่อดูภาพใหญ่ ถ้าไม่มีรูปหรือโหลดไม่ได้แสดงไอคอนแทน */
const ItemThumbnail = ({ url, alt, size, closeLabel, square = false }: Props) => {
  const src = resolveMediaUrl(url);
  const [failed, setFailed] = useState(false);
  const [zoomed, setZoomed] = useState(false);
  useEffect(() => setFailed(false), [src]);

  const frame = square
    ? {
        width: size,
        height: size,
        flexShrink: 0,
        borderRadius: 0,
        border: "1px solid #E2E4E9",
        bgcolor: "#F7F7F8",
        overflow: "hidden",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        p: 0,
      }
    : {
        width: size,
        height: size,
        flexShrink: 0,
        borderRadius: "12px",
        border: "1px solid rgba(44,165,141,0.25)",
        bgcolor: "rgba(44,165,141,0.08)",
        overflow: "hidden",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        p: 0,
      };

  if (!src || failed) {
    return (
      <Box sx={frame} aria-hidden>
        <CheckroomOutlined sx={{ fontSize: Math.round(size * 0.42), color: square ? "#9CA3AF" : "rgba(44,165,141,0.6)" }} />
      </Box>
    );
  }

  return (
    <>
      <Box component="button" type="button" onClick={() => setZoomed(true)} aria-label={alt} sx={{ ...frame, cursor: "zoom-in" }}>
        <Box
          component="img"
          src={src}
          alt={alt}
          loading="lazy"
          onError={() => setFailed(true)}
          sx={{ width: "100%", height: "100%", objectFit: "cover" }}
        />
      </Box>
      <Dialog open={zoomed} onClose={() => setZoomed(false)} maxWidth="sm">
        <IconButton
          onClick={() => setZoomed(false)}
          aria-label={closeLabel}
          sx={{ position: "absolute", top: 8, right: 8, bgcolor: "rgba(0,0,0,0.5)", color: "white", "&:hover": { bgcolor: "rgba(0,0,0,0.7)" } }}
        >
          <Close />
        </IconButton>
        <Box component="img" src={src} alt={alt} sx={{ width: "100%", maxHeight: "80vh", objectFit: "contain" }} />
      </Dialog>
    </>
  );
};

export default ItemThumbnail;
