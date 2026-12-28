import { useState, useEffect, useCallback } from "react";

export type WarehouseLang = "th" | "en";

export const WAREHOUSE_LANG_EVENT = "warehouse-lang-change";

export function getWarehouseLang(): WarehouseLang {
  if (typeof window === "undefined") return "th";
  try {
    const saved =
      window.localStorage.getItem("app_lang") ||
      window.localStorage.getItem("lang");
    if (saved) {
      const normalized = saved.toLowerCase();
      if (normalized.startsWith("en")) return "en";
      if (normalized.startsWith("th")) return "th";
    }
    const nav = window.navigator?.language?.toLowerCase() || "";
    if (nav.startsWith("en")) return "en";
  } catch {
    // Ignore storage access errors
  }
  return "th";
}

export function setWarehouseLang(lang: WarehouseLang): void {
  if (typeof window === "undefined") return;
  try {
    window.localStorage.setItem("app_lang", lang);
    window.dispatchEvent(
      new CustomEvent<WarehouseLang>(WAREHOUSE_LANG_EVENT, { detail: lang })
    );
  } catch {
    // Ignore storage access errors
  }
}

export function tw(th: string, en: string, lang?: WarehouseLang): string {
  const active = lang ?? getWarehouseLang();
  return active === "en" ? en : th;
}

export function useWarehouseLang() {
  const [lang, setLangState] = useState<WarehouseLang>(() => getWarehouseLang());

  useEffect(() => {
    const handleChange = (e: Event) => {
      const custom = e as CustomEvent<WarehouseLang>;
      if (custom?.detail === "th" || custom?.detail === "en") {
        setLangState(custom.detail);
      } else {
        setLangState(getWarehouseLang());
      }
    };
    const handleStorage = (e: StorageEvent) => {
      if (e.key === "app_lang" || e.key === "lang" || e.key === null) {
        setLangState(getWarehouseLang());
      }
    };
    window.addEventListener(WAREHOUSE_LANG_EVENT, handleChange);
    window.addEventListener("storage", handleStorage);
    return () => {
      window.removeEventListener(WAREHOUSE_LANG_EVENT, handleChange);
      window.removeEventListener("storage", handleStorage);
    };
  }, []);

  const setLang = useCallback((next: WarehouseLang) => {
    setWarehouseLang(next);
    setLangState(next);
  }, []);

  const t = useCallback(
    (th: string, en: string): string => (lang === "en" ? en : th),
    [lang]
  );

  return { lang, setLang, t };
}
