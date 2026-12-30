import { useState } from "react";
import { Box, Button, Drawer, IconButton, Typography, useTheme } from "@mui/material";
import { Add, ChevronRight, Close, Remove } from "@mui/icons-material";
import { formatTHB } from "../../../utils/formatMoney";
import ItemThumbnail from "./ItemThumbnail";
import type { CartLine, CatalogGroup, Translate } from "./types";

interface Props {
  group: CatalogGroup;
  cart: CartLine[];
  /** จำนวนที่ยังเพิ่มได้ตามสัญญา หลังหักของในตะกร้าแล้ว, null = ไม่จำกัด */
  available: number | null;
  onAdd: (stockItemId: number, quantity: number) => void;
  onSetQty?: (stockItemId: number, quantity: number) => void;
  t: Translate;
}

const UniformCatalogCard = ({ group, cart, available, onAdd, onSetQty, t }: Props) => {
  const isDark = useTheme().palette.mode === "dark";
  const single = group.variants.length === 1;
  const singleVariant = single ? group.variants[0] : null;

  const [sheetOpen, setSheetOpen] = useState(false);
  const [selectedId, setSelectedId] = useState<number | null>(singleVariant ? singleVariant.stock_item_id : null);
  const [quantity, setQuantity] = useState(1);

  const selected = group.variants.find((v) => v.stock_item_id === selectedId) ?? null;

  // Theme-matched Anupol palette: Deep Navy + Emerald Teal
  const ink = isDark ? "#F2F7F6" : "#0a2342";
  const muted = isDark ? "rgba(255,255,255,0.65)" : "#5c6f7e";
  const divider = isDark ? "rgba(255,255,255,0.1)" : "rgba(10,35,66,0.08)";
  const surfaceSoft = isDark ? "rgba(44,165,141,0.14)" : "#eef7f5";
  const brand = isDark ? "#4fd1b5" : "#1d7a68";
  const brandSolid = "#1d7a68";
  const brandHover = "#165f51";
  const secondHandBg = isDark ? "rgba(245,158,11,0.16)" : "#fff4e5";
  const secondHandInk = isDark ? "#fbbf24" : "#b45309";
  const newBg = isDark ? "rgba(44,165,141,0.18)" : "#e8f5f2";
  const newInk = isDark ? "#6ee7cf" : "#146356";

  const usedUp = available !== null && available <= 0;
  const maxQty = available ?? 9999;

  const cartQtyById = new Map<number, number>();
  for (const line of cart) {
    cartQtyById.set(line.stock_item_id, line.quantity);
  }
  const chosen = group.variants
    .map((v) => ({ id: v.stock_item_id, size: v.size, quantity: cartQtyById.get(v.stock_item_id) ?? 0 }))
    .filter((v) => v.quantity > 0);
  const totalChosenQty = chosen.reduce((sum, item) => sum + item.quantity, 0);
  const singleInCartQty = singleVariant ? (cartQtyById.get(singleVariant.stock_item_id) ?? 0) : 0;

  const priceDisplay = !group.is_chargeable
    ? t("ไม่คิดค่าใช้จ่าย", "No charge")
    : group.price_min === group.price_max
      ? formatTHB(group.price_min)
      : `${formatTHB(group.price_min)} – ${formatTHB(group.price_max)}`;

  const sheetPriceDisplay = !group.is_chargeable
    ? t("ไม่คิดค่าใช้จ่าย", "No charge")
    : selected
      ? formatTHB(selected.unit_price)
      : priceDisplay;

  const singleSizeLabel = singleVariant
    ? singleVariant.size
      ? `${t("ไซซ์", "Size")} ${singleVariant.size}`
      : t("ขนาดเดียว", "One size")
    : null;

  const hasLongVariantLabels = group.variants.some((v) => (v.size ?? v.equipment_code).length > 4 || !v.in_stock);

  const openSheet = () => {
    setQuantity(1);
    if (!selectedId && chosen.length === 1) {
      setSelectedId(chosen[0].id);
    }
    setSheetOpen(true);
  };

  const handleConfirmAdd = () => {
    if (!selected || usedUp) return;
    onAdd(selected.stock_item_id, Math.min(quantity, maxQty));
    setQuantity(1);
    setSheetOpen(false);
  };

  const handleSingleQuickAdd = () => {
    if (!singleVariant || usedUp) return;
    onAdd(singleVariant.stock_item_id, 1);
  };

  const handleSingleStep = (nextQty: number) => {
    if (!singleVariant) return;
    if (onSetQty) {
      onSetQty(singleVariant.stock_item_id, nextQty);
    } else if (nextQty > singleInCartQty && !usedUp) {
      onAdd(singleVariant.stock_item_id, 1);
    }
  };

  return (
    <>
      {/* Compact, calm, scannable catalog row */}
      <Box
        onClick={!single ? openSheet : undefined}
        sx={{
          display: "flex",
          alignItems: "center",
          gap: 1.5,
          py: 1.4,
          px: 1.75,
          borderBottom: `1px solid ${divider}`,
          bgcolor: totalChosenQty > 0 ? (isDark ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.05)") : "transparent",
          cursor: !single ? "pointer" : "default",
          transition: "background-color 0.15s ease",
          "&:last-of-type": { borderBottom: "none" },
          "&:active": !single ? { bgcolor: surfaceSoft } : undefined,
        }}
      >
        <Box onClick={(e) => e.stopPropagation()} sx={{ flexShrink: 0 }}>
          <ItemThumbnail url={group.image_url} alt={group.title} size={56} closeLabel={t("ปิด", "Close")} square />
        </Box>

        {/* Middle: Title + quiet metadata + price */}
        <Box sx={{ minWidth: 0, flex: 1 }}>
          <Typography
            sx={{
              fontWeight: 700,
              fontSize: 14.5,
              lineHeight: 1.3,
              color: ink,
              overflow: "hidden",
              textOverflow: "ellipsis",
              display: "-webkit-box",
              WebkitLineClamp: 2,
              WebkitBoxOrient: "vertical",
            }}
          >
            {group.title}
          </Typography>

          <Box sx={{ display: "flex", flexWrap: "wrap", alignItems: "center", gap: 0.6, mt: 0.4 }}>
            <Box
              component="span"
              sx={{
                px: 0.75,
                py: 0.1,
                borderRadius: "6px",
                fontSize: 10.5,
                fontWeight: 700,
                bgcolor: group.item_condition === "second_hand" ? secondHandBg : newBg,
                color: group.item_condition === "second_hand" ? secondHandInk : newInk,
              }}
            >
              {group.item_condition === "second_hand" ? t("มือสอง", "Second-hand") : t("มือหนึ่ง", "New")}
            </Box>

            {group.is_contract_recommended && (
              <Box
                component="span"
                sx={{
                  px: 0.75,
                  py: 0.1,
                  borderRadius: "6px",
                  fontSize: 10.5,
                  fontWeight: 700,
                  bgcolor: isDark ? "rgba(59,130,246,0.18)" : "#e8f0fe",
                  color: isDark ? "#93c5fd" : "#1a56db",
                }}
              >
                {t("ตามสัญญา", "In contract")}
              </Box>
            )}

            <Typography component="span" sx={{ fontSize: 11.5, color: muted, fontVariantNumeric: "tabular-nums" }}>
              {single
                ? `${singleSizeLabel}${singleVariant && !singleVariant.in_stock ? ` · ${t("รอจัดซื้อ", "Order")}` : ""}`
                : t(`มี ${group.variants.length} ไซซ์`, `${group.variants.length} sizes`)}
            </Typography>
          </Box>

          <Box sx={{ display: "flex", alignItems: "center", gap: 1, mt: 0.45 }}>
            <Typography sx={{ fontSize: 14, fontWeight: 700, color: brand, fontVariantNumeric: "tabular-nums" }}>
              {priceDisplay}
            </Typography>
            {group.contract_allowance_qty !== null && (
              <Typography sx={{ fontSize: 11, color: usedUp ? "error.main" : muted, fontVariantNumeric: "tabular-nums" }}>
                {usedUp
                  ? t("ครบสิทธิ์แล้ว", "Limit reached")
                  : t(`เหลือสิทธิ์ ${available}/${group.contract_allowance_qty}`, `${available}/${group.contract_allowance_qty} left`)}
              </Typography>
            )}
          </Box>

          {/* Compact chosen summary for multi-size items */}
          {!single && chosen.length > 0 && (
            <Typography sx={{ fontSize: 11.5, fontWeight: 600, color: brand, mt: 0.35, fontVariantNumeric: "tabular-nums" }}>
              {t("เลือกแล้ว:", "In cart:")} {chosen.map((v) => `${v.size ?? t("ขนาดเดียว", "One size")} ×${v.quantity}`).join(", ")}
            </Typography>
          )}
        </Box>

        {/* Right: Single clean action control */}
        <Box onClick={(e) => e.stopPropagation()} sx={{ flexShrink: 0 }}>
          {single ? (
            singleInCartQty > 0 && onSetQty ? (
              <Box
                sx={{
                  display: "inline-flex",
                  alignItems: "center",
                  borderRadius: "10px",
                  border: `1px solid ${brandSolid}`,
                  bgcolor: surfaceSoft,
                  height: 34,
                }}
              >
                <IconButton
                  size="small"
                  onClick={() => handleSingleStep(singleInCartQty - 1)}
                  aria-label={t("ลดจำนวน", "Decrease")}
                  sx={{ width: 28, height: 32, color: brand }}
                >
                  <Remove sx={{ fontSize: 15 }} />
                </IconButton>
                <Typography sx={{ minWidth: 22, textAlign: "center", fontSize: 13, fontWeight: 700, color: ink, fontVariantNumeric: "tabular-nums" }}>
                  {singleInCartQty}
                </Typography>
                <IconButton
                  size="small"
                  onClick={() => handleSingleStep(singleInCartQty + 1)}
                  disabled={usedUp}
                  aria-label={t("เพิ่มจำนวน", "Increase")}
                  sx={{ width: 28, height: 32, color: brand }}
                >
                  <Add sx={{ fontSize: 15 }} />
                </IconButton>
              </Box>
            ) : (
              <Button
                variant="contained"
                disableElevation
                size="small"
                disabled={usedUp}
                onClick={handleSingleQuickAdd}
                startIcon={<Add sx={{ fontSize: "16px !important", mr: -0.5 }} />}
                sx={{
                  minHeight: 34,
                  px: 1.5,
                  borderRadius: "10px",
                  textTransform: "none",
                  fontWeight: 700,
                  fontSize: 12.5,
                  bgcolor: brandSolid,
                  color: "#fff",
                  "&:hover": { bgcolor: brandHover },
                }}
              >
                {usedUp ? t("ครบสิทธิ์", "Full") : t("เพิ่ม", "Add")}
              </Button>
            )
          ) : (
            <Button
              variant={totalChosenQty > 0 ? "contained" : "outlined"}
              disableElevation
              size="small"
              disabled={usedUp && totalChosenQty === 0}
              onClick={openSheet}
              endIcon={<ChevronRight sx={{ fontSize: "16px !important", ml: -0.5 }} />}
              sx={{
                minHeight: 34,
                px: 1.25,
                borderRadius: "10px",
                textTransform: "none",
                fontWeight: 700,
                fontSize: 12.5,
                borderColor: "rgba(29,122,104,0.45)",
                bgcolor: totalChosenQty > 0 ? brandSolid : surfaceSoft,
                color: totalChosenQty > 0 ? "#fff" : brand,
                "&:hover": {
                  bgcolor: totalChosenQty > 0 ? brandHover : isDark ? "rgba(44,165,141,0.22)" : "#dcf0eb",
                  borderColor: brandSolid,
                },
              }}
            >
              {totalChosenQty > 0 ? t(`เพิ่มอีก`, "More") : t("เลือกไซซ์", "Size")}
            </Button>
          )}
        </Box>
      </Box>

      {/* Focused Bottom Sheet Drawer for Multi-Size Selection */}
      {!single && (
        <Drawer
          anchor="bottom"
          open={sheetOpen}
          onClose={() => setSheetOpen(false)}
          PaperProps={{
            sx: {
              borderTopLeftRadius: "22px",
              borderTopRightRadius: "22px",
              bgcolor: isDark ? "#112220" : "#ffffff",
              maxWidth: 540,
              mx: "auto",
              maxHeight: "82vh",
            },
          }}
        >
          {/* Drag handle */}
          <Box sx={{ display: "flex", justifyContent: "center", pt: 1.25, pb: 0.5 }}>
            <Box sx={{ width: 38, height: 4, borderRadius: "99px", bgcolor: isDark ? "rgba(255,255,255,0.22)" : "rgba(10,35,66,0.16)" }} />
          </Box>

          {/* Sheet Header */}
          <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5, px: 2.25, pt: 1, pb: 1.75, borderBottom: `1px solid ${divider}` }}>
            <ItemThumbnail url={group.image_url} alt={group.title} size={64} closeLabel={t("ปิด", "Close")} square />
            <Box sx={{ flex: 1, minWidth: 0 }}>
              <Typography sx={{ fontWeight: 700, fontSize: 16, color: ink, lineHeight: 1.3 }}>{group.title}</Typography>
              <Box sx={{ display: "flex", alignItems: "center", gap: 0.75, mt: 0.5 }}>
                <Box
                  component="span"
                  sx={{
                    px: 0.85,
                    py: 0.15,
                    borderRadius: "6px",
                    fontSize: 11,
                    fontWeight: 700,
                    bgcolor: group.item_condition === "second_hand" ? secondHandBg : newBg,
                    color: group.item_condition === "second_hand" ? secondHandInk : newInk,
                  }}
                >
                  {group.item_condition === "second_hand" ? t("มือสอง", "Second-hand") : t("มือหนึ่ง", "New")}
                </Box>
                <Typography sx={{ fontSize: 15, fontWeight: 700, color: brand, fontVariantNumeric: "tabular-nums" }}>
                  {sheetPriceDisplay}
                </Typography>
              </Box>
              {(group.brand_model || group.description) && (
                <Typography sx={{ fontSize: 12, color: muted, mt: 0.4 }}>
                  {[group.brand_model, group.description].filter(Boolean).join(" · ")}
                </Typography>
              )}
            </Box>
            <IconButton onClick={() => setSheetOpen(false)} aria-label={t("ปิด", "Close")} size="small" sx={{ color: muted }}>
              <Close fontSize="small" />
            </IconButton>
          </Box>

          {/* Size Selection Grid */}
          <Box sx={{ px: 2.25, py: 2, overflowY: "auto" }}>
            <Box sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", mb: 1.25 }}>
              <Typography sx={{ fontSize: 13.5, fontWeight: 700, color: ink }}>
                {t("เลือกไซซ์ที่ต้องการ", "Choose size")}
              </Typography>
              {selected && (
                <Typography sx={{ fontSize: 12.5, fontWeight: 700, color: brand, fontVariantNumeric: "tabular-nums" }}>
                  {t("ไซซ์", "Size")} {selected.size ?? selected.equipment_code}
                  {!selected.in_stock ? ` · ${t("รอจัดซื้อ", "To be ordered")}` : ""}
                </Typography>
              )}
            </Box>

            <Box
              role="group"
              aria-label={t("เลือกไซซ์", "Choose size")}
              sx={{
                display: "grid",
                gridTemplateColumns: hasLongVariantLabels ? "repeat(auto-fill, minmax(96px, 1fr))" : "repeat(5, minmax(0, 1fr))",
                gap: 1,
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
                      minHeight: 44,
                      px: 1,
                      py: 0.75,
                      borderRadius: "10px",
                      border: "1.5px solid",
                      borderStyle: variant.in_stock ? "solid" : "dashed",
                      borderColor: active ? brandSolid : !variant.in_stock ? secondHandInk : inCartQty > 0 ? brandSolid : divider,
                      bgcolor: active ? brandSolid : isDark ? "rgba(255,255,255,0.04)" : "#f7faf9",
                      color: active ? "#ffffff" : ink,
                      cursor: "pointer",
                      display: "flex",
                      flexDirection: "column",
                      alignItems: "center",
                      justifyContent: "center",
                      lineHeight: 1.15,
                      fontFamily: "inherit",
                      fontVariantNumeric: "tabular-nums",
                      transition: "all 0.14s ease",
                      "&:hover": {
                        borderColor: brandSolid,
                        bgcolor: active ? brandHover : surfaceSoft,
                      },
                    }}
                  >
                    <Box component="span" sx={{ fontSize: 14, fontWeight: 700 }}>
                      {label}
                    </Box>
                    {!variant.in_stock && (
                      <Box component="span" sx={{ fontSize: 9.5, fontWeight: 600, color: active ? "rgba(255,255,255,0.85)" : secondHandInk, mt: 0.2 }}>
                        {t("รอจัดซื้อ", "Order")}
                      </Box>
                    )}
                    {inCartQty > 0 && (
                      <Box
                        component="span"
                        sx={{
                          position: "absolute",
                          top: 3,
                          right: 5,
                          fontSize: 10,
                          fontWeight: 700,
                          color: active ? "#ffffff" : brand,
                        }}
                      >
                        ×{inCartQty}
                      </Box>
                    )}
                  </Box>
                );
              })}
            </Box>

            {group.contract_allowance_qty !== null && (
              <Typography sx={{ fontSize: 12, mt: 1.5, color: usedUp ? "error.main" : muted, fontVariantNumeric: "tabular-nums" }}>
                {usedUp
                  ? t(`ครบสิทธิ์ตามสัญญาแล้ว (${group.contract_allowance_qty} ชิ้น)`, `Contract allowance used (${group.contract_allowance_qty})`)
                  : t(`เบิกได้อีก ${available} จาก ${group.contract_allowance_qty} ชิ้นตามสัญญา`, `${available} of ${group.contract_allowance_qty} left in contract`)}
              </Typography>
            )}
          </Box>

          {/* Sticky Bottom Action Bar */}
          <Box
            sx={{
              display: "flex",
              alignItems: "center",
              gap: 1.25,
              px: 2.25,
              py: 1.75,
              borderTop: `1px solid ${divider}`,
              bgcolor: isDark ? "#0d1b19" : "#fafcfb",
            }}
          >
            <Box
              sx={{
                display: "inline-flex",
                alignItems: "center",
                borderRadius: "12px",
                border: `1px solid ${divider}`,
                bgcolor: isDark ? "rgba(255,255,255,0.05)" : "#ffffff",
                height: 44,
              }}
            >
              <IconButton
                size="small"
                onClick={() => setQuantity((q) => Math.max(1, q - 1))}
                disabled={quantity <= 1 || usedUp}
                aria-label={t("ลดจำนวน", "Decrease")}
                sx={{ width: 38, height: 42, color: ink }}
              >
                <Remove fontSize="small" />
              </IconButton>
              <Typography sx={{ minWidth: 30, textAlign: "center", fontWeight: 700, fontSize: 15, color: ink, fontVariantNumeric: "tabular-nums" }}>
                {quantity}
              </Typography>
              <IconButton
                size="small"
                onClick={() => setQuantity((q) => q + 1)}
                disabled={quantity >= maxQty || usedUp}
                aria-label={t("เพิ่มจำนวน", "Increase")}
                sx={{ width: 38, height: 42, color: ink }}
              >
                <Add fontSize="small" />
              </IconButton>
            </Box>

            <Button
              variant="contained"
              disableElevation
              onClick={handleConfirmAdd}
              disabled={!selected || usedUp}
              sx={{
                flex: 1,
                minHeight: 44,
                borderRadius: "12px",
                textTransform: "none",
                fontWeight: 700,
                fontSize: 14.5,
                bgcolor: brandSolid,
                color: "#ffffff",
                "&:hover": { bgcolor: brandHover },
              }}
            >
              {usedUp
                ? t("ครบสิทธิ์แล้ว", "Allowance used")
                : !selected
                  ? t("กรุณาเลือกไซซ์", "Select a size")
                  : group.is_chargeable
                    ? `${t("เพิ่มรายการ", "Add")} · ${formatTHB(selected.unit_price * quantity)}`
                    : t("เพิ่มรายการ", "Add item")}
            </Button>
          </Box>
        </Drawer>
      )}
    </>
  );
};

export default UniformCatalogCard;
