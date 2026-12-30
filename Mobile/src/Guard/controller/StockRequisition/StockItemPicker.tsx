import { useMemo, useState } from "react";
import {
  Box,
  Dialog,
  DialogContent,
  DialogTitle,
  IconButton,
  InputAdornment,
  List,
  ListItemButton,
  TextField,
  Typography,
} from "@mui/material";
import { ArrowDropDown, Close, Search } from "@mui/icons-material";
import { formatTHB } from "../../../utils/formatMoney";

export interface StockItemOption {
  id: number;
  warehouse_id: number;
  equipment_code: string;
  name: string;
  /** ราคาขายต่อหน่วย (API ส่งเป็น unit_price และ/หรือ selling_price) */
  unit_price: number;
  selling_price?: number;
  /** ซ่อนจากผู้เบิกทั่วไปตาม WH-03 (ส่งเฉพาะผู้มีสิทธิ์ manage stock) */
  quantity?: number;
  /** ผู้เบิกทั่วไปเห็นแค่มีของหรือไม่มี */
  in_stock?: boolean;
}

export const sellingPrice = (item?: StockItemOption): number =>
  Number(item?.selling_price ?? item?.unit_price) || 0;

interface Props {
  items: StockItemOption[];
  value: number;
  onChange: (id: number) => void;
  t: (th: string, en: string) => string;
  inputSx?: object;
}

/** ช่องเลือกของที่กดแล้วเปิดหน้าค้นหา ใช้แทนรายการยาวที่ต้องเลื่อนหา */
const StockItemPicker = ({ items, value, onChange, t, inputSx }: Props) => {
  const [open, setOpen] = useState(false);
  const [keyword, setKeyword] = useState("");
  const selected = items.find((i) => i.id === value);

  const found = useMemo(() => {
    const words = keyword.toLowerCase().split(/\s+/).filter(Boolean);
    return items.filter((i) => {
      const text = `${i.equipment_code || ""} ${i.name}`.toLowerCase();
      return words.every((w) => text.includes(w));
    });
  }, [items, keyword]);

  const openPicker = () => {
    setKeyword("");
    setOpen(true);
  };

  const stockLabel = (item: StockItemOption) => {
    if (typeof item.quantity === "number") {
      return { text: `${t("คงเหลือ", "Left")} ${item.quantity}`, ok: item.quantity > 0 };
    }
    if (typeof item.in_stock === "boolean") {
      return { text: item.in_stock ? t("มีของ", "In stock") : t("ของหมด", "Out of stock"), ok: item.in_stock };
    }
    return null;
  };

  return (
    <>
      <TextField
        fullWidth
        multiline
        size="small"
        label={t("เลือกรายการ", "Choose Item")}
        placeholder={t("แตะเพื่อค้นหาของ", "Tap to search items")}
        value={selected ? `${selected.equipment_code || "-"} - ${selected.name}` : ""}
        onClick={openPicker}
        onKeyDown={(e) => {
          if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            openPicker();
          }
        }}
        InputLabelProps={{ shrink: true }}
        InputProps={{ readOnly: true, endAdornment: <ArrowDropDown color="action" /> }}
        inputProps={{ "aria-haspopup": "dialog", style: { cursor: "pointer" } }}
        sx={{ mb: 1, minWidth: 0, ...inputSx }}
      />
      <Dialog open={open} onClose={() => setOpen(false)} fullScreen aria-labelledby="stock-item-picker-title">
        <DialogTitle id="stock-item-picker-title" sx={{ display: "flex", alignItems: "center", justifyContent: "space-between", pb: 1 }}>
          {t("เลือกรายการ", "Choose Item")}
          <IconButton onClick={() => setOpen(false)} aria-label={t("ปิด", "Close")}>
            <Close />
          </IconButton>
        </DialogTitle>
        <Box sx={{ px: 2, pb: 1 }}>
          <TextField
            fullWidth
            autoFocus
            value={keyword}
            onChange={(e) => setKeyword(e.target.value)}
            placeholder={t("ค้นหาชื่อหรือรหัส", "Search by name or code")}
            inputProps={{ "aria-label": t("ค้นหาชื่อหรือรหัส", "Search by name or code") }}
            InputProps={{ startAdornment: <InputAdornment position="start"><Search /></InputAdornment> }}
          />
          <Typography variant="caption" color="text.secondary">
            {t(`พบ ${found.length} รายการ`, `${found.length} items found`)}
          </Typography>
        </Box>
        <DialogContent dividers sx={{ p: 0 }}>
          {found.length === 0 && (
            <Typography sx={{ p: 3, textAlign: "center" }} color="text.secondary">
              {t("ไม่พบของที่ค้นหา", "No matching items")}
            </Typography>
          )}
          <List disablePadding>
            {found.map((item) => {
              const stock = stockLabel(item);
              return (
                <ListItemButton
                  key={item.id}
                  divider
                  selected={item.id === value}
                  onClick={() => {
                    onChange(item.id);
                    setOpen(false);
                  }}
                  sx={{ minHeight: 60, alignItems: "flex-start", justifyContent: "space-between", gap: 1.5 }}
                >
                  <Box sx={{ minWidth: 0 }}>
                    <Typography sx={{ fontWeight: 600, fontSize: 15, overflowWrap: "anywhere" }}>{item.name}</Typography>
                    <Typography variant="caption" color="text.secondary">{item.equipment_code || "-"}</Typography>
                  </Box>
                  <Box sx={{ textAlign: "right", flexShrink: 0 }}>
                    <Typography sx={{ fontWeight: 600, fontSize: 14 }}>{formatTHB(sellingPrice(item))}</Typography>
                    {stock && (
                      <Typography variant="caption" sx={{ color: stock.ok ? "success.main" : "error.main" }}>
                        {stock.text}
                      </Typography>
                    )}
                  </Box>
                </ListItemButton>
              );
            })}
          </List>
        </DialogContent>
      </Dialog>
    </>
  );
};

export default StockItemPicker;
