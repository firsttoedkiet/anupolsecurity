import { useRef, useEffect, useCallback } from "react";
import { Box, Button, Typography, useTheme } from "@mui/material";

type ApplicantSignaturePadProps = {
  value: string;
  onChange: (dataUrl: string) => void;
  error?: boolean;
  errorMessage?: string;
};

const CANVAS_WIDTH = 300;
const CANVAS_HEIGHT = 120;

const ApplicantSignaturePad = ({
  value,
  onChange,
  error,
  errorMessage = "กรุณาลงลายเซ็นผู้ขอลา",
}: ApplicantSignaturePadProps) => {
  const theme = useTheme();
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const drawingRef = useRef(false);
  const dirtyRef = useRef(false);

  const getPos = useCallback((e: MouseEvent | TouchEvent, canvas: HTMLCanvasElement) => {
    const r = canvas.getBoundingClientRect();
    const scaleX = canvas.width / r.width;
    const scaleY = canvas.height / r.height;
    let cx = 0;
    let cy = 0;
    if ("touches" in e && e.touches.length > 0) {
      cx = e.touches[0].clientX;
      cy = e.touches[0].clientY;
    } else if ("clientX" in e) {
      cx = e.clientX;
      cy = e.clientY;
    }
    return { x: (cx - r.left) * scaleX, y: (cy - r.top) * scaleY };
  }, []);

  const exportSignature = useCallback(() => {
    const canvas = canvasRef.current;
    if (!canvas || !dirtyRef.current) {
      onChange("");
      return;
    }
    onChange(canvas.toDataURL("image/png"));
  }, [onChange]);

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext("2d");
    if (!ctx) return;

    ctx.lineWidth = 2;
    ctx.lineCap = "round";
    ctx.strokeStyle = "#111111";

    const start = (e: MouseEvent | TouchEvent) => {
      e.preventDefault();
      drawingRef.current = true;
      dirtyRef.current = true;
      const p = getPos(e, canvas);
      ctx.beginPath();
      ctx.moveTo(p.x, p.y);
    };

    const move = (e: MouseEvent | TouchEvent) => {
      if (!drawingRef.current) return;
      e.preventDefault();
      const p = getPos(e, canvas);
      ctx.lineTo(p.x, p.y);
      ctx.stroke();
    };

    const stop = () => {
      if (drawingRef.current) {
        drawingRef.current = false;
        exportSignature();
      }
    };

    canvas.addEventListener("mousedown", start);
    canvas.addEventListener("mousemove", move);
    canvas.addEventListener("mouseup", stop);
    canvas.addEventListener("mouseleave", stop);
    canvas.addEventListener("touchstart", start, { passive: false });
    canvas.addEventListener("touchmove", move, { passive: false });
    canvas.addEventListener("touchend", stop);

    return () => {
      canvas.removeEventListener("mousedown", start);
      canvas.removeEventListener("mousemove", move);
      canvas.removeEventListener("mouseup", stop);
      canvas.removeEventListener("mouseleave", stop);
      canvas.removeEventListener("touchstart", start);
      canvas.removeEventListener("touchmove", move);
      canvas.removeEventListener("touchend", stop);
    };
  }, [getPos, exportSignature]);

  const handleClear = () => {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext("2d");
    if (ctx) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
    }
    dirtyRef.current = false;
    onChange("");
  };

  const labelColor = theme.palette.mode === "dark" ? "rgba(255,255,255,0.9)" : "#0a2342";
  const borderColor = error ? "#ef4444" : "rgba(44,165,141,0.35)";

  return (
    <Box>
      <canvas
        ref={canvasRef}
        width={CANVAS_WIDTH}
        height={CANVAS_HEIGHT}
        style={{
          width: "100%",
          maxWidth: CANVAS_WIDTH,
          height: CANVAS_HEIGHT,
          touchAction: "none",
          border: `2px solid ${borderColor}`,
          borderRadius: 12,
          backgroundColor: theme.palette.mode === "dark" ? "rgba(255,255,255,0.95)" : "#ffffff",
          display: "block",
        }}
      />
      {error && !value && (
        <Typography sx={{ fontSize: 12, color: "#ef4444", mt: 0.5 }}>
          {errorMessage}
        </Typography>
      )}
      <Box sx={{ mt: 1, display: "flex", gap: 1 }}>
        <Button
          size="small"
          variant="outlined"
          onClick={handleClear}
          sx={{
            textTransform: "none",
            fontSize: 13,
            borderColor: "rgba(44,165,141,0.4)",
            color: labelColor,
          }}
        >
          ล้าง
        </Button>
      </Box>
    </Box>
  );
};

export default ApplicantSignaturePad;
