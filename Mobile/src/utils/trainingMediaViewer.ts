import { resolveMediaUrl } from "./resolveMediaUrl";

export type VideoEmbed =
  | { variant: "iframe"; src: string }
  | { variant: "video"; src: string };

/**
 * ดึง YouTube video id จาก URL หลายรูปแบบ
 */
function youtubeVideoId(url: string): string | null {
  const m =
    url.match(/[?&]v=([a-zA-Z0-9_-]{11})/) ||
    url.match(/youtu\.be\/([a-zA-Z0-9_-]{11})/) ||
    url.match(/youtube\.com\/embed\/([a-zA-Z0-9_-]{11})/) ||
    url.match(/youtube\.com\/shorts\/([a-zA-Z0-9_-]{11})/);
  return m ? m[1] : null;
}

function vimeoId(url: string): string | null {
  const m = url.match(/vimeo\.com\/(\d+)/);
  return m ? m[1] : null;
}

/**
 * เตรียมแสดงวิดีโอในแอป: YouTube/Vimeo เป็น iframe embed, ไฟล์ตรงใช้แท็ก video
 */
export function buildVideoEmbed(rawUrl: string): VideoEmbed {
  const url = resolveMediaUrl(rawUrl) || rawUrl;
  const trimmed = url.trim();

  const yt = youtubeVideoId(trimmed);
  if (yt) {
    return {
      variant: "iframe",
      src: `https://www.youtube.com/embed/${yt}?playsinline=1&rel=0`,
    };
  }

  const vm = vimeoId(trimmed);
  if (vm) {
    return {
      variant: "iframe",
      src: `https://player.vimeo.com/video/${vm}`,
    };
  }

  if (/\.(mp4|webm|ogg|ogv|m4v|m3u8)(\?|#|$)/i.test(trimmed)) {
    return { variant: "video", src: trimmed };
  }

  return { variant: "iframe", src: trimmed };
}
