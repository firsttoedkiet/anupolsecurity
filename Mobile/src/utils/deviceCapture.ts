/** ตัวเลือก GPS — ไม่บังคับขอพิกัดใหม่ทุกครั้ง (ลด timeout และความรู้สึกว่า “สิทธิ์หาย”) */
export const GEO_FOR_CHECK_IN: PositionOptions = {
  enableHighAccuracy: true,
  timeout: 25_000,
  maximumAge: 90_000,
};

export const GEO_FOR_LIVE: PositionOptions = {
  enableHighAccuracy: false,
  timeout: 15_000,
  maximumAge: 120_000,
};

export function geolocationErrorMessageThai(err: GeolocationPositionError | { code?: number }): string {
  if (err?.code === 1) {
    return "ไม่ได้รับอนุญาตให้ใช้ตำแหน่ง — เปิด Location สำหรับ Chrome/Safari (เลือก “อนุญาตตลอด” หรือ “ขณะใช้เว็บ” ไม่ใช่แค่ครั้งเดียว)";
  }
  if (err?.code === 2) {
    return "ไม่สามารถระบุตำแหน่งได้ — เปิด GPS ของเครื่องแล้วลองใหม่";
  }
  if (err?.code === 3) {
    return "หมดเวลาขอตำแหน่ง — ลองออกที่โล่งหรือรีเฟรชหน้าแล้วกดใหม่";
  }
  return "ขอพิกัดไม่สำเร็จ";
}

export function getCurrentPositionAsync(
  options: PositionOptions = GEO_FOR_CHECK_IN
): Promise<{ latitude: number; longitude: number }> {
  if (!navigator.geolocation) {
    return Promise.reject(new Error("อุปกรณ์นี้ไม่รองรับการระบุตำแหน่ง"));
  }
  return new Promise((resolve, reject) => {
    navigator.geolocation.getCurrentPosition(
      (pos) =>
        resolve({
          latitude: pos.coords.latitude,
          longitude: pos.coords.longitude,
        }),
      (err) => reject(new Error(geolocationErrorMessageThai(err))),
      options
    );
  });
}

export async function queryCameraPermissionState(): Promise<PermissionState | "unknown"> {
  try {
    const result = await navigator.permissions.query({ name: "camera" as PermissionName });
    return result.state;
  } catch {
    return "unknown";
  }
}

export function cameraErrorMessageThai(err: unknown): string {
  const name =
    err && typeof err === "object" && "name" in err ? String((err as DOMException).name) : "";
  if (name === "NotAllowedError" || name === "PermissionDeniedError") {
    return "ไม่ได้รับอนุญาตให้ใช้กล้อง — เลือก “อนุญาตทุกครั้ง” / “ขณะใช้เว็บ” (iPhone: อย่ากด “อนุญาตแค่ครั้งเดียว” ถ้าใช้งานทุกวัน) หรือตั้งค่าจากไอคอนแม่กุญแจที่แถบที่อยู่";
  }
  if (name === "NotFoundError" || name === "OverconstrainedError") {
    return "ไม่พบกล้องหรือโหมดกล้องไม่รองรับ — แตะสลับกล้องหน้า/หลังแล้วลองใหม่";
  }
  if (name === "NotReadableError") {
    return "กล้องถูกแอปอื่นใช้อยู่ — ปิดแอปกล้อง/โทรวิดีโอแล้วลองใหม่";
  }
  if (name === "NotSupportedError") {
    return "เบราว์เซอร์นี้เปิดกล้องไม่ได้ — ใช้ Chrome หรือ Safari ผ่าน https://anupolsecurity.online (อย่าเปิดจากแชท LINE)";
  }
  return "เปิดกล้องไม่สำเร็จ — ตรวจสอบสิทธิ์กล้องในการตั้งค่าเบราว์เซอร์แล้วรีเฟรชหน้า";
}

export async function getCameraStreamWithFallback(
  facing: "user" | "environment"
): Promise<MediaStream> {
  if (!navigator.mediaDevices?.getUserMedia) {
    throw new DOMException("Camera API ไม่พร้อมใช้งาน", "NotSupportedError");
  }
  const attempts: MediaStreamConstraints[] = [
    {
      audio: false,
      video: {
        facingMode: { ideal: facing },
        width: { ideal: 640 },
        height: { ideal: 480 },
      },
    },
    { audio: false, video: { facingMode: facing } },
    { audio: false, video: { width: { ideal: 640 }, height: { ideal: 480 } } },
    { audio: false, video: true },
  ];
  let lastErr: unknown;
  for (const constraints of attempts) {
    try {
      return await navigator.mediaDevices.getUserMedia(constraints);
    } catch (e) {
      lastErr = e;
    }
  }
  throw lastErr instanceof Error ? lastErr : new Error(String(lastErr));
}