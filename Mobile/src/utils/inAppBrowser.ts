/**
 * ตรวจจับ WebView / in-app browser ที่มักบล็อก getUserMedia (LINE, Facebook, Instagram ฯลฯ)
 */
export function isEmbeddedInAppBrowser(): boolean {
  if (typeof navigator === "undefined") return false;
  const ua = navigator.userAgent || "";
  if (/Line\//i.test(ua)) return true;
  if (/FBAN|FBAV|FB_IAB|FBIOS/i.test(ua)) return true;
  if (/Instagram/i.test(ua)) return true;
  if (/MicroMessenger/i.test(ua)) return true;
  if (/KAKAOTALK/i.test(ua)) return true;
  if (/TwitterAndroid|Twitter for iPhone/i.test(ua)) return true;
  // Android System WebView แบบฝัง (ไม่ใช่ Chrome แท็บเต็ม)
  if (/; wv\)/.test(ua)) return true;
  return false;
}

export function shouldBlockInAppBrowser(): boolean {
  if (typeof import.meta !== "undefined" && import.meta.env?.VITE_ALLOW_IN_APP_BROWSER === "true") {
    return false;
  }
  return isEmbeddedInAppBrowser();
}

/**
 * พยายามเปิด URL ใน Chrome (Android) หรือ Safari (iOS)
 */
export function tryOpenInChromeOrSafari(fullUrl: string): void {
  const ua = navigator.userAgent || "";
  const isIOS = /iPhone|iPad|iPod/i.test(ua);
  const isAndroid = /Android/i.test(ua);

  if (isIOS) {
    const stripped = fullUrl.replace(/^https?:\/\//i, "");
    window.location.assign(`x-safari-https://${stripped}`);
    return;
  }

  if (isAndroid) {
    try {
      const u = new URL(fullUrl);
      const authorityPath = `${u.host}${u.pathname}${u.search}${u.hash}`;
      const scheme = u.protocol.replace(":", "") || "https";
      const fallback = encodeURIComponent(fullUrl);
      window.location.href = `intent://${authorityPath}#Intent;scheme=${scheme};package=com.android.chrome;action=android.intent.action.VIEW;S.browser_fallback_url=${fallback};end`;
    } catch {
      window.location.assign(fullUrl);
    }
    return;
  }

  window.open(fullUrl, "_blank", "noopener,noreferrer");
}

export async function copyPageUrlToClipboard(url: string): Promise<boolean> {
  try {
    await navigator.clipboard.writeText(url);
    return true;
  } catch {
    try {
      const ta = document.createElement("textarea");
      ta.value = url;
      ta.style.position = "fixed";
      ta.style.left = "-9999px";
      document.body.appendChild(ta);
      ta.select();
      const ok = document.execCommand("copy");
      document.body.removeChild(ta);
      return ok;
    } catch {
      return false;
    }
  }
}
