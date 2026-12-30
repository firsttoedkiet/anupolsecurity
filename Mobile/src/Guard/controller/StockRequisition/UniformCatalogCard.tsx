import { useState } from "react";
import { Box, Button, IconButton, Typography, useTheme } from "@mui/material";
import { Add, Remove } from "@mui/icons-material";
import { formatTHB } from "../../../utils/formatMoney";
import ItemThumbnail from "./ItemThumbnail";
import type { CartLine, CatalogGroup, Translate } from "./types";

interface Props {
  group: CatalogGroup;
  index?: number;
  cart: CartLine[];
  /** จำนวนที่ยังเพิ่มได้ตามสัญญา หลังหักของในตะกร้าแล้ว, null = ไม่จำกัด */
  available: number | null;
  onAdd: (stockItemId: number, quantity: number) => void;
  t: Translate;
}

const UniformCatalogCard = ({ group, index, cart, available, onAdd, t }: Props) => {
  const isDark = useTheme().palette.mode === "dark";
  const single = group.variants.length === 1;
  const [selectedId, setSelectedId] = useState<number | null>(single ? group.variants[0].stock_item_id : null);
  const [quantity, setQuantity] = useState(1);

  const selected = group.variants.find((v) => v.stock_item_id === selectedId) ?? null;

  // Swiss design tokens: pure white / neutral ground, 1px hairline rules, Yves Klein Blue accent
  const ink = isDark ? "#F7F7F8" : "#111111";
  const muted = isDark ? "#9CA3AF" : "#5A606B";
  const hairline = isDark ? "rgba(255,255,255,0.14)" : "#E2E4E9";
  const subtleSurface = isDark ? "#181B21" : "#F7F7F8";
  const accent = isDark ? "#4D7CFE" : "#002FA7";
  const accentHover = isDark ? "#3B6BF0" : "#002382";
  const warnColor = isDark ? "#F59E0B" : "#B45309";

  const usedUp = available !== null && available <= 0;
  const maxQty = available ?? 9999;
  const freeSize = t("ขนาดเดียว", "One size");

  const cartQtyById = new Map<number, number>();
  for (const line of cart) {
    cartQtyById.set(line.stock_item_id, line.quantity);
  }
  const chosen = group.variants
    .map((v) => ({ size: v.size, quantity: cartQtyById.get(v.stock_item_id) ?? 0 }))
    .filter((v) => v.quantity > 0);
  const totalChosenQty = chosen.reduce((sum, item) => sum + item.quantity, 0);

  const priceLabel = !group.is_chargeable
    ? t("ไม่คิดค่าใช้จ่าย", "No charge")
    : selected
      ? formatTHB(selected.unit_price)
      : group.price_min === group.price_max
        ? formatTHB(group.price_min)
        : `${formatTHB(group.price_min)} – ${formatTHB(group.price_max)}`;

  const singleSizeLabel = single ? (group.variants[0].size ? `${t("ไซซ์", "Size")} ${group.variants[0].size}` : freeSize) : null;
  const singleOutOfStock = single && !group.variants[0].in_stock;
  const hasLongVariantLabels = group.variants.some((v) => (v.size ?? v.equipment_code).length > 4 || !v.in_stock);

  const add = () => {
    if (!selected) return;
    onAdd(selected.stock_item_id, Math.min(quantity, maxQty));
    setQuantity(1);
  };

  return (
    <Box
      sx={{
        py: 2,
        px: 2,
        borderBottom: `1px solid ${hairline}`,
        borderLeft: totalChosenQty > 0 ? `3px solid ${accent}` : "3px solid transparent",
        bgcolor: totalChosenQty > 0 ? (isDark ? "rgba(77,124,254,0.06)" : "rgba(0,47,167,0.025)") : "transparent",
        transition: "background-color 0.15s ease, border-color 0.15s ease",
      }}
    >
      {/* Top row: Swiss index + sharp square thumbnail + title/meta + tabular price */}
      <Box sx={{ display: "flex", gap: 1.5, alignItems: "flex-start", minWidth: 0 }}>
        <ItemThumbnail url={group.image_url} alt={group.title} size={56} closeLabel={t("ปิด", "Close")} square />

        <Box sx={{ minWidth: 0, flex: 1 }}>
          <Box sx={{ display: "flex", alignItems: "baseline", justifyContent: "space-between", gap: 1 }}>
            <Box sx={{ display: "flex", alignItems: "baseline", gap: 0.75, minWidth: 0 }}>
              {typeof index === "number" && (
                <Typography
                  component="span"
                  sx={{
                    fontSize: 11,
                    fontWeight: 700,
                    color: muted,
                    fontVariantNumeric: "tabular-nums",
                    letterSpacing: "0.04em",
                    flexShrink: 0,
                  }}
                >
                  {String(index + 1).padStart(2, "0")}
                </Typography>
              )}
              <Typography sx={{ fontWeight: 700, fontSize: 15, lineHeight: 1.3, color: ink, overflowWrap: "anywhere" }}>
                {group.title}
              </Typography>
            </Box>

            <Typography
              sx={{
                fontSize: 14,
                fontWeight: 700,
                color: ink,
                fontVariantNumeric: "tabular-nums",
                whiteSpace: "nowrap",
                flexShrink: 0,
              }}
            >
              {priceLabel}
            </Typography>
          </Box>

          {/* Compact Swiss hairline metadata strip */}
          <Box sx={{ display: "flex", flexWrap: "wrap", alignItems: "center", gap: 0.75, mt: 0.5 }}>
            <Box
              component="span"
              sx={{
                px: 0.75,
                py: 0.15,
                fontSize: 11,
                fontWeight: 600,
                letterSpacing: "0.01em",
                border: "1px solid",
                borderColor: group.item_condition === "second_hand" ? warnColor : hairline,
                color: group.item_condition === "second_hand" ? warnColor : muted,
                bgcolor: group.item_condition === "second_hand" ? (isDark ? "rgba(245,158,11,0.12)" : "rgba(180,83,9,0.06)") : subtleSurface,
              }}
            >
              {group.item_condition === "second_hand" ? t("มือสอง", "Second-hand") : t("มือหนึ่ง", "New")}
            </Box>

            {group.is_contract_recommended && (
              <Box
                component="span"
                sx={{
                  px: 0.75,
                  py: 0.15,
                  fontSize: 11,
                  fontWeight: 700,
                  border: `1px solid ${accent}`,
                  color: accent,
                }}
              >
                {t("ตามสัญญา", "In contract")}
              </Box>
            )}

            {singleSizeLabel && (
              <Typography component="span" sx={{ fontSize: 12, color: muted, fontVariantNumeric: "tabular-nums" }}>
                {singleSizeLabel}
                {singleOutOfStock ? ` · ${t("รอจัดซื้อ", "To be ordered")}` : ""}
              </Typography>
            )}

            {totalChosenQty > 0 && (
              <Typography
                component="span"
                sx={{
                  fontSize: 11,
                  fontWeight: 700,
                  color: accent,
                  fontVariantNumeric: "tabular-nums",
                  ml: "auto",
                }}
              >
                {t("ในตะกร้า", "In cart")} {totalChosenQty}
              </Typography>
            )}
          </Box>

          {(group.brand_model || group.description) && (
            <Typography sx={{ fontSize: 12, color: muted, mt: 0.5, lineHeight: 1.35, overflowWrap: "anywhere" }}>
              {[group.brand_model, group.description].filter(Boolean).join(" · ")}
            </Typography>
          )}
        </Box>
      </Box>

      {/* Size matrix: only shown when there are multiple sizes */}
      {!single && (
        <Box sx={{ mt: 1.5 }}>
          <Box sx={{ display: "flex", alignItems: "baseline", justifyContent: "space-between", mb: 0.75 }}>
            <Typography sx={{ fontSize: 11, fontWeight: 700, color: muted, letterSpacing: "0.04em", textTransform: "uppercase" }}>
              {t("เลือกไซซ์", "Select size")}
            </Typography>
            {selected && (
              <Typography sx={{ fontSize: 11, fontWeight: 700, color: accent, fontVariantNumeric: "tabular-nums" }}>
                {selected.size ?? selected.equipment_code}
                {!selected.in_stock ? ` · ${t("รอจัดซื้อ", "To be ordered")}` : ""}
              </Typography>
            )}
          </Box>

          <Box
            role="group"
            aria-label={t("เลือกไซซ์", "Choose size")}
            sx={{
              display: "grid",
              gridTemplateColumns: hasLongVariantLabels ? "repeat(auto-fill, minmax(92px, 1fr))" : "repeat(5, minmax(0, 1fr))",
              gap: "6px",
            }}
          >
            {group.variants.map((variant) => {
              const active = variant.stock_item_id === selectedId;
              const inCartQty = cartQtyById.get(variant.stock_item_id) ?? 0;
              const label = variant.size ?? variant.equipment_code;
              return (
                <Box
                  key={variant.stock_item_id}
                  component="button"
                  type="button"
                  onClick={() => setSelectedId(variant.stock_item_id)}
                  aria-pressed={active}
                  sx={{
                    position: "relative",
                    minHeight: 36,
                    px: 0.75,
                    py: 0.5,
                    borderRadius: 0,
                    border: "1px solid",
                    borderStyle: variant.in_stock ? "solid" : "dashed",
                    borderColor: active ? accent : !variant.in_stock ? warnColor : inCartQty > 0 ? accent : hairline,
                    bgcolor: active ? accent : subtleSurface,
                    color: active ? "#FFFFFF" : ink,
                    cursor: "pointer",
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    justifyContent: "center",
                    lineHeight: 1.15,
                    fontFamily: "inherit",
                    fontVariantNumeric: "tabular-nums",
                    transition: "background-color 0.12s ease, border-color 0.12s ease, color 0.12s ease",
                    "&:hover": {
                      borderColor: accent,
                      bgcolor: active ? accentHover : isDark ? "rgba(77,124,254,0.12)" : "rgba(0,47,167,0.06)",
                    },
                  }}
                >
                  <Box component="span" sx={{ fontSize: 13, fontWeight: 700 }}>
                    {label}
                  </Box>
                  {!variant.in_stock && (
                    <Box component="span" sx={{ fontSize: 9.5, fontWeight: 600, color: active ? "rgba(255,255,255,0.85)" : warnColor, mt: 0.15 }}>
                      {t("รอจัดซื้อ", "Order")}
                    </Box>
                  )}
                  {inCartQty > 0 && (
                    <Box
                      component="span"
                      sx={{
                        position: "absolute",
                        top: 2,
                        right: 3,
                        fontSize: 9.5,
                        fontWeight: 700,
                        color: active ? "#FFFFFF" : accent,
                      }}
                    >
                      ×{inCartQty}
                    </Box>
                  )}
                </Box>
              );
            })}
          </Box>
        </Box>
      )}

      {group.contract_allowance_qty !== null && (
        <Typography sx={{ fontSize: 12, mt: 1, color: usedUp ? "error.main" : muted, fontVariantNumeric: "tabular-nums" }}>
          {usedUp
            ? t(`ครบสิทธิ์ตามสัญญาแล้ว (${group.contract_allowance_qty} ชิ้น)`, `Contract allowance used (${group.contract_allowance_qty})`)
            : t(`เบิกได้อีก ${available} จาก ${group.contract_allowance_qty} ชิ้นตามสัญญา`, `${available} of ${group.contract_allowance_qty} left in contract`)}
        </Typography>
      )}

      {/* Progressive action row: compact prompt until a size is chosen, crisp stepper + Swiss CTA once ready */}
      {!selected && !usedUp ? (
        <Box
          sx={{
            mt: 1.25,
            py: 0.75,
            px: 1.25,
            border: `1px dashed ${hairline}`,
            color: muted,
            fontSize: 12,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
          }}
        >
          <span>{t("แตะเลือกไซซ์ด้านบนเพื่อเพิ่มรายการ", "Select a size above to add")}</span>
        </Box>
      ) : (
        <Box sx={{ display: "flex", alignItems: "stretch", gap: 1, mt: 1.25 }}>
          <Box
            sx={{
              display: "inline-flex",
              alignItems: "center",
              border: `1px solid ${hairline}`,
              borderRadius: 0,
              bgcolor: subtleSurface,
              height: 38,
            }}
          >
            <IconButton
              size="small"
              onClick={() => setQuantity((q) => Math.max(1, q - 1))}
              disabled={quantity <= 1 || usedUp}
              aria-label={t("ลดจำนวน", "Decrease")}
              sx={{ borderRadius: 0, width: 34, height: "100%", color: ink }}
            >
              <Remove sx={{ fontSize: 16 }} />
            </IconButton>
            <Typography
              aria-live="polite"
              sx={{
                minWidth: 30,
                textAlign: "center",
                fontWeight: 700,
                fontSize: 14,
                color: ink,
                fontVariantNumeric: "tabular-nums",
              }}
            >
              {quantity}
            </Typography>
            <IconButton
              size="small"
              onClick={() => setQuantity((q) => q + 1)}
              disabled={quantity >= maxQty || usedUp}
              aria-label={t("เพิ่มจำนวน", "Increase")}
              sx={{ borderRadius: 0, width: 34, height: "100%", color: ink }}
            >
              <Add sx={{ fontSize: 16 }} />
            </IconButton>
          </Box>

          <Button
            variant="contained"
            disableElevation
            onClick={add}
            disabled={!selected || usedUp}
            sx={{
              flex: 1,
              minHeight: 38,
              borderRadius: 0,
              textTransform: "none",
              fontWeight: 700,
              fontSize: 13.5,
              letterSpacing: "0.01em",
              bgcolor: accent,
              color: "#FFFFFF",
              "&:hover": { bgcolor: accentHover },
              "&.Mui-disabled": { bgcolor: subtleSurface, color: muted, border: `1px solid ${hairline}` },
            }}
          >
            {usedUp ? t("ครบสิทธิ์แล้ว", "Allowance used") : t("เพิ่มรายการ", "Add item")}
          </Button>
        </Box>
      )}
    </Box>
  );
};

export default UniformCatalogCard;
