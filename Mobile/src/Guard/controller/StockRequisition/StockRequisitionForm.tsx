import { useState, useContext, useEffect } from "react";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  Paper,
  IconButton,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  useTheme,
} from "@mui/material";
import { Add, Delete, HistoryOutlined } from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";

interface StockItemOption {
  id: number;
  warehouse_id: number;
  equipment_code: string;
  name: string;
  /** ราคาขายต่อหน่วย (API ส่งเป็น unit_price และ/หรือ selling_price) */
  unit_price: number;
  selling_price?: number;
  /** ซ่อนจากผู้เบิกทั่วไปตาม WH-03 (ส่งเฉพาะผู้มีสิทธิ์ manage stock) */
  quantity?: number;
}

interface FormItem {
  stock_item_id: number;
  quantity: number;
  unit: string;
  remark: string;
}

const getPurposes = (t: (th: string, en: string) => string): Record<string, string> => ({
  operational: t("ใช้ในการทำงาน", "For work use"),
  new_unit: t("เปิดจุดทำงานใหม่", "For new site"),
  replacement: t("เปลี่ยนแทนของเก่า/ชำรุด", "Replace worn/damaged item"),
  other: t("อื่นๆ", "Other"),
});

const localDateYmd = (): string => {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${y}-${m}-${day}`;
};

/** กันความกว้างฟอร์มขยาย/หดตามเนื้อหาเมื่อ AppLayout ใช้ alignItems: center กับหลาย child */
const FORM_PAGE_WRAPPER_SX = {
  width: "100%",
  maxWidth: "100%",
  minWidth: 0,
  alignSelf: "stretch",
  boxSizing: "border-box" as const,
  px: 2,
};

const StockRequisitionForm = () => {
  const navigate = useNavigate();
  // มี id = แก้ใบที่ไม่อนุมัติแล้วส่งใหม่ด้วยเลขเดิม
  const { id: editId } = useParams<{ id: string }>();
  const pageTitle = (t: (th: string, en: string) => string) =>
    editId ? t("แก้ไขใบเบิก", "Edit Request") : t("สร้างใบเบิก", "New Request");
  const theme = useTheme();
  const { Get, Post } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { lang, setLang, t } = useWarehouseLang();
  const PURPOSES = getPurposes(t);

  const [loading, setLoading] = useState(false);
  const [formDataLoading, setFormDataLoading] = useState(true);
  const [warehouses, setWarehouses] = useState<{ id: number; name: string }[]>([]);
  const [stockItems, setStockItems] = useState<StockItemOption[]>([]);
  const [requesterPosition, setRequesterPosition] = useState("");
  const [requesterAffiliation, setRequesterAffiliation] = useState("");
  const [purpose, setPurpose] = useState<string>("operational");
  const [purposeOther, setPurposeOther] = useState("");
  const [warehouseId, setWarehouseId] = useState<number | "">("");
  const [requisitionDate, setRequisitionDate] = useState(localDateYmd);
  const [items, setItems] = useState<FormItem[]>([
    { stock_item_id: 0, quantity: 1, unit: "ชิ้น", remark: "" },
  ]);

  useEffect(() => {
    const loadFormData = async () => {
      try {
        setFormDataLoading(true);
        const res = await Get("stock-requisition/form-data");
        if (res.data.success) {
          const d = res.data.data;
          setWarehouses(d.warehouses || []);
          setStockItems(d.stock_items || []);
          setRequesterPosition(d.requester_position || "");
          setRequesterAffiliation(d.requester_affiliation || "");
        }
        if (editId) {
          const detail = (await Get(`stock-requisition/${editId}`)).data.data;
          if (!detail.can_resubmit) {
            AddAlert(t("แก้ไขได้เฉพาะใบที่ไม่อนุมัติ", "Only rejected requests can be edited"), "error");
            navigate(`/driver/stock-requisition/${editId}`, { replace: true });
            return;
          }
          setRequesterPosition(detail.requester_position || "");
          setRequesterAffiliation(detail.requester_affiliation || "");
          setPurpose(detail.purpose);
          setPurposeOther(detail.purpose_other || "");
          setWarehouseId(detail.warehouse_id);
          setItems(
            detail.items.map((i: FormItem) => ({
              stock_item_id: i.stock_item_id,
              quantity: i.quantity,
              unit: i.unit || "ชิ้น",
              remark: i.remark || "",
            }))
          );
        }
      } catch (error) {
        AddAlert(t("โหลดข้อมูลไม่สำเร็จ", "Could not load form data"), "error");
      } finally {
        setFormDataLoading(false);
      }
    };
    loadFormData();
  }, []);

  const filteredStockItems = warehouseId
    ? stockItems.filter((s) => s.warehouse_id === warehouseId)
    : stockItems;

  const addItem = () => {
    setItems([...items, { stock_item_id: 0, quantity: 1, unit: "ชิ้น", remark: "" }]);
  };

  const removeItem = (idx: number) => {
    if (items.length <= 1) return;
    setItems(items.filter((_, i) => i !== idx));
  };

  const updateItem = (idx: number, field: keyof FormItem, value: any) => {
    const next = [...items];
    next[idx] = { ...next[idx], [field]: value };
    setItems(next);
  };

  const getItemName = (stockItemId: number) => {
    const si = stockItems.find((s) => s.id === stockItemId);
    return si ? `${si.equipment_code} - ${si.name}` : t("เลือกรายการ", "Choose item");
  };

  const getSellingPrice = (stockItemId: number) => {
    const si = stockItems.find((s) => s.id === stockItemId);
    if (!si) return 0;
    const sp = si.selling_price;
    return sp != null && !Number.isNaN(Number(sp)) ? Number(sp) : Number(si.unit_price) || 0;
  };

  const getItemStockQty = (stockItemId: number): number | null => {
    const si = stockItems.find((s) => s.id === stockItemId);
    return si && typeof si.quantity === "number" ? si.quantity : null;
  };

  const totalAmount = items.reduce((sum, it) => {
    const price = getSellingPrice(it.stock_item_id);
    return sum + it.quantity * price;
  }, 0);

  const handleSubmit = async () => {
    if (!warehouseId) {
      AddAlert(t("กรุณาเลือกคลัง", "Please choose a warehouse"), "error");
      return;
    }
    const validItems = items.filter((i) => i.stock_item_id && i.quantity >= 1);
    if (validItems.length === 0) {
      AddAlert(t("กรุณาเพิ่มของอย่างน้อย 1 รายการ", "Please add at least 1 item"), "error");
      return;
    }
    const overStock = validItems.find((i) => {
      const avail = getItemStockQty(i.stock_item_id);
      return avail !== null && i.quantity > avail;
    });
    if (overStock) {
      const avail = getItemStockQty(overStock.stock_item_id);
      AddAlert(
        t(
          `ขอเกินจำนวนที่มีในคลัง (${getItemName(overStock.stock_item_id)} มี ${avail} ชิ้น) คลังจะตรวจและจัดหาเพิ่ม`,
          `More than available in stock (${getItemName(overStock.stock_item_id)}: ${avail} left). The warehouse will review it.`
        ),
        "warning"
      );
    }
    if (purpose === "other" && !purposeOther.trim()) {
      AddAlert(t("กรุณาระบุเหตุผลที่เลือกอื่นๆ", "Please type your reason"), "error");
      return;
    }
    if (!requisitionDate) {
      AddAlert(t("กรุณาเลือกวันเบิก", "Please choose a date"), "error");
      return;
    }

    try {
      setLoading(true);
      const payload = {
        requester_position: requesterPosition,
        requester_affiliation: requesterAffiliation,
        requisition_date: requisitionDate,
        purpose,
        purpose_other: purpose === "other" ? purposeOther : null,
        warehouse_id: warehouseId,
        items: validItems.map((i) => ({
          stock_item_id: i.stock_item_id,
          quantity: i.quantity,
          unit: i.unit || "ชิ้น",
          remark: i.remark || null,
        })),
      };
      const res = await Post(editId ? `stock-requisition/${editId}/resubmit` : "stock-requisition/submit", payload);
      if (res.data.success) {
        AddAlert(t("ส่งใบเบิกเรียบร้อยแล้ว", "Request submitted"), "success");
        navigate("/driver/stock-requisition/history");
      } else {
        AddAlert(res.data.message || t("ส่งใบเบิกไม่สำเร็จ", "Could not submit request"), "error");
      }
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("เกิดข้อผิดพลาดในการส่งใบเบิก", "Could not submit request"), "error");
    } finally {
      setLoading(false);
    }
  };

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.8)" : "#0a2342";
  const inputSx = {
    "& .MuiOutlinedInput-root": {
      borderRadius: "12px",
      maxWidth: "100%",
      bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
      "& fieldset": { borderColor: "rgba(44,165,141,0.25)" },
      "&:hover fieldset": { borderColor: "rgba(44,165,141,0.5)" },
      "&.Mui-focused fieldset": { borderWidth: "2px", borderColor: "#2ca58d" },
    },
    "& .MuiInputLabel-root.Mui-focused": { color: "#2ca58d" },
  };

  if (formDataLoading) {
    return (
      <AppLayout
        showLogo={false}
        showHeader={true}
        showBackButton={true}
        onBackClick={() => navigate(-1)}
        title={pageTitle(t)}
        contentSx={{ alignItems: "stretch", width: "100%" }}
      >
        <Box sx={FORM_PAGE_WRAPPER_SX}>
          <Box sx={{ display: "flex", justifyContent: "center", alignItems: "center", minHeight: 200 }}>
            <CircularProgress sx={{ color: "#2ca58d" }} />
          </Box>
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      title={pageTitle(t)}
      containerSx={{
        backgroundColor: isDark ? "#10221e" : "#f6f8f8",
      }}
      contentSx={{
        pt: 1,
        px: 0,
        justifyContent: "flex-start",
        alignItems: "stretch",
        width: "100%",
        overflowY: "auto",
      }}
    >
      <Box sx={FORM_PAGE_WRAPPER_SX}>
        <Box sx={{ display: "flex", justifyContent: "flex-end", pt: 0.5 }}>
          <Box sx={{ display: "inline-flex", bgcolor: isDark ? "rgba(255,255,255,0.08)" : "rgba(10,35,66,0.06)", borderRadius: "99px", p: "2px", border: "1px solid rgba(44,165,141,0.25)" }}>
            {(["th", "en"] as const).map((code) => (
              <Box
                key={code}
                component="button"
                type="button"
                onClick={() => setLang(code)}
                sx={{
                  border: "none",
                  cursor: "pointer",
                  px: 1.25,
                  py: 0.35,
                  borderRadius: "99px",
                  fontSize: 11,
                  fontWeight: 700,
                  bgcolor: lang === code ? "#2ca58d" : "transparent",
                  color: lang === code ? "#fff" : secondaryColor,
                  transition: "all 0.15s ease",
                }}
              >
                {code.toUpperCase()}
              </Box>
            ))}
          </Box>
        </Box>
        <Box sx={{ textAlign: "center", pt: 1, pb: 2 }}>
          <Typography sx={{ fontWeight: 700, fontSize: 20, color: labelColor }}>
            {editId ? pageTitle(t) : t("สร้างใบเบิกชุดและอุปกรณ์", "New Uniform & Gear Request")}
          </Typography>
        </Box>

      <Paper
        elevation={0}
        sx={{
          width: "100%",
          maxWidth: "100%",
          minWidth: 0,
          boxSizing: "border-box",
          borderRadius: "16px",
          p: 2.5,
          mb: 2,
          bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
          border: "1px solid",
          borderColor: "rgba(44,165,141,0.2)",
          boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
        }}
      >
        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
          {t("ตำแหน่ง / สังกัด", "Role / Team")}
        </Typography>
        <TextField
          fullWidth
          size="small"
          label={t("ตำแหน่ง", "Role")}
          value={requesterPosition}
          onChange={(e) => setRequesterPosition(e.target.value)}
          sx={{ mb: 1.5, ...inputSx }}
        />
        <TextField
          fullWidth
          size="small"
          label={t("สังกัด", "Team / Site")}
          value={requesterAffiliation}
          onChange={(e) => setRequesterAffiliation(e.target.value)}
          sx={{ mb: 2, ...inputSx }}
        />

        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
          {t("เบิกไปใช้ทำอะไร", "Reason for Request")}
        </Typography>
        <FormControl fullWidth size="small" sx={{ mb: 2, ...inputSx }}>
          <InputLabel>{t("จุดประสงค์", "Reason")}</InputLabel>
          <Select
            value={purpose}
            label={t("จุดประสงค์", "Reason")}
            onChange={(e) => setPurpose(e.target.value)}
          >
            {Object.entries(PURPOSES).map(([k, v]) => (
              <MenuItem key={k} value={k}>
                {v}
              </MenuItem>
            ))}
          </Select>
        </FormControl>
        {purpose === "other" && (
          <TextField
            fullWidth
            size="small"
            label={t("ระบุเหตุผล", "Please explain")}
            value={purposeOther}
            onChange={(e) => setPurposeOther(e.target.value)}
            sx={{ mb: 2, ...inputSx }}
          />
        )}

        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
          {t("คลังที่เบิก", "Warehouse")}
        </Typography>
        <FormControl fullWidth size="small" sx={{ mb: 2, ...inputSx }}>
          <InputLabel>{t("เลือกคลัง", "Choose Warehouse")}</InputLabel>
          <Select
            value={warehouseId}
            label={t("เลือกคลัง", "Choose Warehouse")}
            onChange={(e) => setWarehouseId(e.target.value as number)}
          >
            <MenuItem value="">
              <em>{t("-- เลือกคลัง --", "-- Choose Warehouse --")}</em>
            </MenuItem>
            {warehouses.map((w) => (
              <MenuItem key={w.id} value={w.id}>
                {w.name}
              </MenuItem>
            ))}
          </Select>
        </FormControl>

        <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor, mt: 1 }}>
          {t("วันเบิก", "Request Date")}
        </Typography>
        <TextField
          fullWidth
          type="date"
          size="small"
          label={t("วันเบิก", "Request Date")}
          value={requisitionDate}
          onChange={(e) => setRequisitionDate(e.target.value)}
          InputLabelProps={{ shrink: true }}
          required
          sx={{ ...inputSx }}
        />
      </Paper>

      <Paper
        elevation={0}
        sx={{
          width: "100%",
          maxWidth: "100%",
          minWidth: 0,
          boxSizing: "border-box",
          borderRadius: "16px",
          p: 2.5,
          mb: 2,
          bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
          border: "1px solid",
          borderColor: "rgba(44,165,141,0.2)",
          boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.08)",
        }}
      >
        <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 2 }}>
          <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor }}>
            {t("รายการของที่เบิก", "Items")}
          </Typography>
          <Button
            size="small"
            startIcon={<Add />}
            onClick={addItem}
            sx={{
              textTransform: "none",
              fontWeight: 600,
              color: "#2ca58d",
              "&:hover": { bgcolor: "rgba(44,165,141,0.08)" },
            }}
          >
            {t("เพิ่มรายการ", "Add Item")}
          </Button>
        </Box>

        {items.map((item, idx) => (
          <Box
            key={idx}
            sx={{
              p: 1.5,
              mb: 1.5,
              borderRadius: "12px",
              bgcolor: "rgba(44,165,141,0.06)",
              border: "1px solid",
              borderColor: "rgba(44,165,141,0.2)",
              minWidth: 0,
              maxWidth: "100%",
              overflowX: "hidden",
            }}
          >
            <Box sx={{ display: "flex", justifyContent: "flex-end", mb: 0.5 }}>
              <IconButton
                size="small"
                onClick={() => removeItem(idx)}
                disabled={items.length <= 1}
                sx={{ color: "error.main" }}
              >
                <Delete fontSize="small" />
              </IconButton>
            </Box>
            <FormControl fullWidth size="small" sx={{ mb: 1, minWidth: 0, ...inputSx }}>
              <InputLabel>{t("เลือกรายการ", "Choose Item")}</InputLabel>
              <Select
                value={item.stock_item_id || ""}
                label={t("เลือกรายการ", "Choose Item")}
                displayEmpty
                onChange={(e) => updateItem(idx, "stock_item_id", Number(e.target.value))}
                renderValue={(selected) => {
                  if (selected === "" || selected === 0) {
                    return (
                      <Typography component="span" sx={{ color: "text.secondary" }}>
                        <em>{t("-- เลือก --", "-- Choose --")}</em>
                      </Typography>
                    );
                  }
                  const si = stockItems.find((s) => s.id === Number(selected));
                  if (!si) return "";
                  return (
                    <Typography
                      component="span"
                      sx={{
                        display: "block",
                        maxWidth: "100%",
                        whiteSpace: "normal",
                        wordBreak: "break-word",
                        overflowWrap: "break-word",
                      }}
                    >
                      {si.equipment_code} - {si.name}
                    </Typography>
                  );
                }}
                sx={{
                  ...inputSx,
                  "& .MuiSelect-select": {
                    whiteSpace: "normal",
                    wordBreak: "break-word",
                    overflowWrap: "break-word",
                    textOverflow: "clip",
                    alignItems: "flex-start",
                    maxWidth: "100%",
                  },
                }}
              >
                <MenuItem value="">
                  <em>{t("-- เลือก --", "-- Choose --")}</em>
                </MenuItem>
                {filteredStockItems.map((si) => {
                  const sell = si.selling_price != null ? Number(si.selling_price) : Number(si.unit_price) || 0;
                  return (
                    <MenuItem
                      key={si.id}
                      value={si.id}
                      sx={{
                        whiteSpace: "normal",
                        alignItems: "flex-start",
                        py: 0.75,
                      }}
                    >
                      <Box sx={{ display: "flex", flexDirection: "column", gap: 0.35, width: "100%", minWidth: 0 }}>
                        <Typography
                          component="span"
                          sx={{ fontWeight: 600, fontSize: 14, wordBreak: "break-word", overflowWrap: "break-word" }}
                        >
                          {si.equipment_code} - {si.name}
                        </Typography>
                        <Box
                          sx={{
                            display: "flex",
                            flexWrap: "wrap",
                            alignItems: "baseline",
                            columnGap: 1,
                            rowGap: 0,
                          }}
                        >
                          <Typography component="span" variant="caption" sx={{ color: secondaryColor, lineHeight: 1.2 }}>
                            {t("ราคา", "Price")} ฿{sell.toLocaleString()}
                          </Typography>
                          {typeof si.quantity === "number" && (
                            <Typography component="span" variant="caption" sx={{ color: secondaryColor, lineHeight: 1.2 }}>
                              {t("มีในคลัง:", "In stock:")} {si.quantity}
                            </Typography>
                          )}
                        </Box>
                      </Box>
                    </MenuItem>
                  );
                })}
              </Select>
            </FormControl>
            {item.stock_item_id > 0 && (() => {
              const availQty = getItemStockQty(item.stock_item_id);
              return (
                <Box sx={{ display: "flex", gap: 1, width: "100%", minWidth: 0, mb: 1 }}>
                  <TextField
                    size="small"
                    label={t("ราคาต่อชิ้น", "Item price")}
                    value={`฿${getSellingPrice(item.stock_item_id).toLocaleString()}`}
                    InputProps={{ readOnly: true }}
                    sx={{ flex: 1, minWidth: 0, ...inputSx }}
                  />
                  {availQty !== null && (
                    <TextField
                      size="small"
                      label={t("มีในคลัง", "In stock")}
                      value={String(availQty)}
                      InputProps={{ readOnly: true }}
                      sx={{ flex: 1, minWidth: 0, ...inputSx }}
                    />
                  )}
                </Box>
              );
            })()}
            {(() => {
              const availQty = item.stock_item_id > 0 ? getItemStockQty(item.stock_item_id) : null;
              const isOverStock = availQty !== null && item.quantity > availQty;
              return (
                <Box sx={{ display: "flex", gap: 1, width: "100%", minWidth: 0 }}>
                  <TextField
                    type="number"
                    size="small"
                    label={t("จำนวน", "Qty")}
                    value={item.quantity}
                    onChange={(e) => updateItem(idx, "quantity", Math.max(1, parseInt(e.target.value) || 1))}
                    inputProps={{ min: 1, max: availQty ?? undefined }}
                    error={isOverStock}
                    helperText={isOverStock ? t("เกินจำนวนที่มีในคลัง", "More than in stock") : ""}
                    sx={{ flex: 1, minWidth: 0, ...inputSx }}
                  />
                  <TextField
                    size="small"
                    label={t("หน่วย", "Unit")}
                    value={item.unit}
                    onChange={(e) => updateItem(idx, "unit", e.target.value)}
                    sx={{ flex: 1, minWidth: 0, ...inputSx }}
                  />
                </Box>
              );
            })()}
            <TextField
              fullWidth
              size="small"
              label={t("หมายเหตุ", "Note")}
              value={item.remark}
              onChange={(e) => updateItem(idx, "remark", e.target.value)}
              sx={{ mt: 1, ...inputSx }}
            />
            {item.stock_item_id > 0 && (
              <Typography sx={{ fontSize: 12, color: "#2ca58d", mt: 0.5, fontWeight: 600 }}>
                {t("รวม:", "Subtotal:")} ฿{(item.quantity * getSellingPrice(item.stock_item_id)).toLocaleString()}
              </Typography>
            )}
          </Box>
        ))}

        <Box sx={{ display: "flex", justifyContent: "flex-end", mt: 2 }}>
          <Typography sx={{ fontWeight: 700, fontSize: 16, color: "#2ca58d" }}>
            {t("รวมทั้งหมด:", "Grand Total:")} ฿{totalAmount.toLocaleString()}
          </Typography>
        </Box>
      </Paper>

      <Box sx={{ px: 2, pt: 2, display: "flex", justifyContent: "flex-end" }}>
        <Button
          size="small"
          endIcon={<HistoryOutlined sx={{ fontSize: "16px !important" }} />}
          onClick={() => navigate("/driver/stock-requisition/history")}
          sx={{
            textTransform: "none",
            fontWeight: 600,
            fontSize: 13,
            color: "#2ca58d",
            borderRadius: "12px",
            px: 1.5,
            "&:hover": { bgcolor: "rgba(44,165,141,0.08)" },
          }}
        >
          {t("ดูประวัติการเบิก", "View My Requests")}
        </Button>
      </Box>

      <Box sx={{ px: 3, pt: 2, pb: 8, display: "flex", justifyContent: "center" }}>
        <Button
          variant="contained"
          onClick={handleSubmit}
          disabled={loading}
          sx={{
            width: "90%",
            minWidth: 300,
            maxWidth: 360,
            py: 1.8,
            borderRadius: "16px",
            textTransform: "none",
            fontWeight: 700,
            fontSize: 17,
            letterSpacing: 0.5,
            bgcolor: "#2ca58d",
            color: "white",
            boxShadow: "0 4px 20px rgba(44,165,141,0.35)",
            transition: "all 0.2s ease",
            "&:hover": {
              bgcolor: "#248f7a",
              boxShadow: "0 6px 24px rgba(44,165,141,0.4)",
            },
            "&:active": { transform: "scale(0.98)" },
            "&:disabled": {
              bgcolor: "grey.400",
              color: "white",
              boxShadow: "none",
            },
          }}
        >
          {loading ? (
            <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
              <CircularProgress size={20} color="inherit" />
              {t("กำลังส่ง...", "Sending...")}
            </Box>
          ) : (
            editId ? t("ส่งใบเบิกใหม่", "Resubmit Request") : t("ส่งใบเบิก", "Submit Request")
          )}
        </Button>
      </Box>
      </Box>
    </AppLayout>
  );
};

export default StockRequisitionForm;
