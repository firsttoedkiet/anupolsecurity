import { useState } from "react";
import { Box, Button, Chip, IconButton, Paper, Typography, useTheme } from "@mui/material";
import { Add, Remove } from "@mui/icons-material";
import { formatTHB } from "../../../utils/formatMoney";
import ItemThumbnail from "./ItemThumbnail";
import type { CartLine, CatalogGroup, Translate } from "./types";

interface Props {
  group: CatalogGroup;
  cart: CartLine[];
  /** จำนวนที่ยังเพิ่มได้ตามสัญญา หลังหักของในตะกร้าแล้ว, null = ไม่จำกัด */
  available: number | null;
  onAdd: (stockItemId: number, quantity: number) => void;
  t: Translate;
}

const UniformCatalogCard = ({ group, cart, available, onAdd, t }: Props) => {
  const isDark = useTheme().palette.mode === "dark";
  const single = group.variants.length === 1;
  const [selectedId, setSelectedId] = useState<number | null>(single ? group.variants[0].stock_item_id : null);
  const [quantity, setQuantity] = useState(1);

  const selected = group.variants.find((v) => v.stock_item_id === selectedId) ?? null;
  const text = isDark ? "white" : "#0a2342";
  const muted = isDark ? "rgba(255,255,255,0.7)" : "rgba(10,35,66,0.7)";
  const usedUp = available !== null && available <= 0;
  const maxQty = available ?? 9999;
  const freeSize = t("ขนาดเดียว / Free Size", "One size / Free Size");
  const chosen = group.variants
    .map((v) => ({ size: v.size, quantity: cart.find((line) => line.stock_item_id === v.stock_item_id)?.quantity ?? 0 }))
    .filter((v) => v.quantity > 0);

  const add = () => {
    if (!selected) return;
    onAdd(selected.stock_item_id, Math.min(quantity, maxQty));
    setQuantity(1);
  };

  return (
    <Paper
      elevation={0}
      sx={{
        p: 1.5,
        mb: 1.5,
        borderRadius: "16px",
        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
        border: "1px solid",
        borderColor: chosen.length ? "#2ca58d" : "rgba(44,165,141,0.2)",
      }}
    >
      <Box sx={{ display: "flex", gap: 1.5, minWidth: 0 }}>
        <ItemThumbnail url={group.image_url} alt={group.title} size={88} closeLabel={t("ปิด", "Close")} />
        <Box sx={{ minWidth: 0, flex: 1 }}>
          <Typography sx={{ fontWeight: 700, fontSize: 15, color: text, overflowWrap: "anywhere" }}>{group.title}</Typography>
          <Box sx={{ display: "flex", flexWrap: "wrap", gap: 0.5, my: 0.5 }}>
            <Chip
              size="small"
              label={group.item_condition === "second_hand" ? t("มือสอง", "Second-hand") : t("มือหนึ่ง", "New")}
              sx={{
                height: 22,
                fontSize: 11,
                fontWeight: 700,
                bgcolor: group.item_condition === "second_hand" ? "#fff3e0" : "#e3f2fd",
                color: group.item_condition === "second_hand" ? "#a84300" : "#1565c0",
              }}
            />
            {group.is_contract_recommended && (
              <Chip size="small" label={t("ตามสัญญา", "In contract")} sx={{ height: 22, fontSize: 11, fontWeight: 700, bgcolor: "#e8f5e9", color: "#1b5e20" }} />
            )}
          </Box>
          {(group.brand_model || group.description) && (
            <Typography sx={{ fontSize: 12, color: muted, overflowWrap: "anywhere" }}>
              {[group.brand_model, group.description].filter(Boolean).join(" · ")}
            </Typography>
          )}
          <Typography sx={{ fontSize: 14, fontWeight: 700, color: isDark ? "#4fd1b5" : "#1d7a68", mt: 0.25 }}>
            {!group.is_chargeable
              ? t("ไม่คิดค่าใช้จ่าย", "No charge")
              : selected
                ? formatTHB(selected.unit_price)
                : group.price_min === group.price_max
                  ? formatTHB(group.price_min)
                  : `${formatTHB(group.price_min)} - ${formatTHB(group.price_max)}`}
          </Typography>
        </Box>
      </Box>

      <Box role="group" aria-label={t("เลือกไซซ์", "Choose size")} sx={{ display: "flex", flexWrap: "wrap", gap: 0.75, mt: 1.25 }}>
        {group.variants.map((variant) => {
          const active = variant.stock_item_id === selectedId;
          const label = variant.size ?? (single ? freeSize : variant.equipment_code);
          return (
            <Chip
              key={variant.stock_item_id}
              clickable
              onClick={() => setSelectedId(variant.stock_item_id)}
              aria-pressed={active}
              label={variant.in_stock ? label : `${label} · ${t("รอจัดซื้อ", "To be ordered")}`}
              variant={active ? "filled" : "outlined"}
              sx={{
                minWidth: 48,
                height: 36,
                fontWeight: 700,
                color: active ? "white" : text,
                bgcolor: active ? "#1d7a68" : "transparent",
                borderColor: variant.in_stock ? "rgba(44,165,141,0.6)" : "#ed6c02",
                borderStyle: variant.in_stock ? "solid" : "dashed",
                "&:hover, &.MuiChip-clickable:hover": { bgcolor: active ? "#1d7a68" : "rgba(44,165,141,0.1)" },
              }}
            />
          );
        })}
      </Box>

      {group.contract_allowance_qty !== null && (
        <Typography sx={{ fontSize: 12, mt: 1, color: usedUp ? "error.main" : muted }}>
          {usedUp
            ? t(`ครบสิทธิ์ตามสัญญาแล้ว (${group.contract_allowance_qty} ชิ้น)`, `Contract allowance used (${group.contract_allowance_qty})`)
            : t(`เบิกได้อีก ${available} จาก ${group.contract_allowance_qty} ชิ้นตามสัญญา`, `${available} of ${group.contract_allowance_qty} left in contract`)}
        </Typography>
      )}

      <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 1 }}>
        <Box sx={{ display: "flex", alignItems: "center", border: "1px solid rgba(44,165,141,0.4)", borderRadius: "12px" }}>
          <IconButton onClick={() => setQuantity((q) => Math.max(1, q - 1))} disabled={quantity <= 1} aria-label={t("ลดจำนวน", "Decrease")}>
            <Remove fontSize="small" />
          </IconButton>
          <Typography aria-live="polite" sx={{ minWidth: 28, textAlign: "center", fontWeight: 700, color: text }}>
            {quantity}
          </Typography>
          <IconButton onClick={() => setQuantity((q) => q + 1)} disabled={quantity >= maxQty} aria-label={t("เพิ่มจำนวน", "Increase")}>
            <Add fontSize="small" />
          </IconButton>
        </Box>
        <Button
          variant="contained"
          onClick={add}
          disabled={!selected || usedUp}
          sx={{ flex: 1, minHeight: 42, borderRadius: "12px", textTransform: "none", fontWeight: 700, bgcolor: "#1d7a68", "&:hover": { bgcolor: "#17614f" } }}
        >
          {selected || usedUp ? t("เพิ่มรายการ", "Add Item") : t("เลือกไซซ์ก่อน", "Choose a size")}
        </Button>
      </Box>

      {chosen.length > 0 && (
        <Typography sx={{ fontSize: 13, fontWeight: 600, mt: 1, color: isDark ? "#4fd1b5" : "#1d7a68" }}>
          {t("เลือกแล้ว:", "Selected:")} {chosen.map((v) => `${v.size ?? t("ขนาดเดียว", "One size")} x${v.quantity}`).join(", ")}
        </Typography>
      )}
    </Paper>
  );
};

export default UniformCatalogCard;
