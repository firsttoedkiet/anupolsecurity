/**
 * Burn capture date/time onto attendance photo (bottom-left watermark).
 */
export function drawAttendancePhotoTimestamp(
  ctx: CanvasRenderingContext2D,
  canvasWidth: number,
  canvasHeight: number,
  capturedAt: Date = new Date()
): void {
  const tz = "Asia/Bangkok";
  const datePart = capturedAt.toLocaleDateString("th-TH", {
    timeZone: tz,
    day: "2-digit",
    month: "2-digit",
    year: "numeric",
  });
  const timePart = capturedAt.toLocaleTimeString("th-TH", {
    timeZone: tz,
    hour: "2-digit",
    minute: "2-digit",
    second: "2-digit",
    hour12: false,
  });
  const label = `${datePart} ${timePart}`;

  const fontSize = Math.max(14, Math.round(canvasWidth * 0.035));
  const padding = Math.round(fontSize * 0.55);

  ctx.save();
  ctx.setTransform(1, 0, 0, 1, 0, 0);
  ctx.font = `600 ${fontSize}px system-ui, -apple-system, "Segoe UI", sans-serif`;
  const textWidth = ctx.measureText(label).width;
  const boxW = textWidth + padding * 2;
  const boxH = fontSize + padding * 1.4;
  const x = padding;
  const y = canvasHeight - boxH - padding;

  ctx.fillStyle = "rgba(0, 0, 0, 0.58)";
  ctx.fillRect(x, y, boxW, boxH);
  ctx.fillStyle = "#ffffff";
  ctx.textBaseline = "top";
  ctx.fillText(label, x + padding, y + padding * 0.7);
  ctx.restore();
}
