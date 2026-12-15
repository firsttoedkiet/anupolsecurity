import { useEffect, useMemo, useRef, useState } from "react";
import { Box, TextField, Typography } from "@mui/material";
import ArrowDropDown from "@mui/icons-material/ArrowDropDown";

type ProvinceSearchSelectProps = {
  label: string;
  options: string[];
  value: string;
  onChange: (value: string) => void;
  disabled?: boolean;
  required?: boolean;
  error?: boolean;
  helperText?: string;
  searchPlaceholder?: string;
  emptyText?: string;
};

export default function ProvinceSearchSelect({
  label,
  options,
  value,
  onChange,
  disabled = false,
  required = false,
  error = false,
  helperText = " ",
  searchPlaceholder = "พิมพ์ค้นหา...",
  emptyText = "ไม่พบรายการ",
}: ProvinceSearchSelectProps) {
  const rootRef = useRef<HTMLDivElement>(null);
  const listRef = useRef<HTMLDivElement>(null);
  const [open, setOpen] = useState(false);
  const [query, setQuery] = useState("");

  const filtered = useMemo(() => {
    const q = query.trim().toLowerCase();
    if (!q) return options;
    return options.filter((o) => o.toLowerCase().includes(q));
  }, [options, query]);

  useEffect(() => {
    if (!open) return;
    const onPointerDown = (e: PointerEvent) => {
      if (!rootRef.current?.contains(e.target as Node)) {
        setOpen(false);
        setQuery("");
      }
    };
    document.addEventListener("pointerdown", onPointerDown);
    const frame = window.requestAnimationFrame(() => {
      listRef.current?.scrollIntoView({ block: "nearest", behavior: "smooth" });
    });
    return () => {
      document.removeEventListener("pointerdown", onPointerDown);
      window.cancelAnimationFrame(frame);
    };
  }, [open]);

  const pick = (opt: string) => {
    onChange(opt);
    setOpen(false);
    setQuery("");
  };

  return (
    <Box ref={rootRef}>
      <TextField
        fullWidth
        label={label}
        required={required}
        error={error}
        helperText={helperText}
        disabled={disabled}
        placeholder={searchPlaceholder}
        value={open ? query : value}
        autoComplete="off"
        inputProps={{
          autoComplete: "off",
          inputMode: "search",
          style: { fontSize: 16 },
        }}
        InputProps={{
          endAdornment: (
            <ArrowDropDown
              sx={{ color: disabled ? "action.disabled" : "text.secondary", pointerEvents: "none" }}
            />
          ),
        }}
        onFocus={() => {
          if (disabled) return;
          setOpen(true);
          setQuery("");
        }}
        onClick={() => {
          if (disabled) return;
          setOpen(true);
        }}
        onChange={(e) => {
          setOpen(true);
          setQuery(e.target.value);
        }}
        sx={{
          "& .MuiOutlinedInput-root": {
            borderRadius: 3,
            backgroundColor: "rgba(255, 255, 255, 0.8)",
          },
        }}
      />
      {open && !disabled && (
        <Box
          ref={listRef}
          role="listbox"
          sx={{
            mt: 0.5,
            maxHeight: 240,
            overflowY: "auto",
            WebkitOverflowScrolling: "touch",
            border: "1px solid",
            borderColor: "rgba(44, 165, 141, 0.25)",
            borderRadius: 2,
            bgcolor: "#fff",
            boxShadow: "0 8px 24px rgba(10, 35, 66, 0.12)",
          }}
        >
          {filtered.length === 0 ? (
            <Typography variant="body2" sx={{ px: 1.5, py: 1.5, color: "text.secondary" }}>
              {options.length === 0 ? emptyText : "ไม่พบรายการ"}
            </Typography>
          ) : (
            filtered.map((opt) => {
              const selected = opt === value;
              return (
                <Box
                  key={opt}
                  role="option"
                  aria-selected={selected}
                  component="button"
                  type="button"
                  onMouseDown={(e) => e.preventDefault()}
                  onClick={() => pick(opt)}
                  sx={{
                    display: "block",
                    width: "100%",
                    textAlign: "left",
                    px: 1.5,
                    py: 1.25,
                    border: 0,
                    borderBottom: "1px solid rgba(10, 35, 66, 0.06)",
                    bgcolor: selected ? "rgba(44, 165, 141, 0.12)" : "#fff",
                    color: "#0a2342",
                    cursor: "pointer",
                    fontSize: 16,
                    fontFamily: "inherit",
                    WebkitTapHighlightColor: "rgba(44, 165, 141, 0.2)",
                    "&:last-of-type": { borderBottom: 0 },
                    "&:hover, &:active": { bgcolor: "rgba(44, 165, 141, 0.18)" },
                  }}
                >
                  {opt}
                </Box>
              );
            })
          )}
        </Box>
      )}
    </Box>
  );
}
