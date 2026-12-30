import { useState, useContext, useEffect, useMemo, useRef } from "react";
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
  Alert,
  FormControlLabel,
  InputAdornment,
  Radio,
  RadioGroup,
  useTheme,
} from "@mui/material";
import { Add, Close, Delete, HistoryOutlined, Remove, Search } from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";
import UniformCatalogCard from "./UniformCatalogCard";
import ItemThumbnail from "./ItemThumbnail";
import type { ActiveContractInfo, CartLine, CatalogGroup, DeductionRow, PaymentMethod, PayrollCapPolicy } from "./types";
import { formatTHB } from "../../../utils/formatMoney";

const getPurposes = (t: (th: string, en: string) => string): Record<string, string> => ({
  operational: t("ใช้ในการทำงาน", "For work use"),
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

const variantIds = (groups: CatalogGroup[]) => new Set(groups.flatMap((g) => g.variants.map((v) => v.stock_item_id)));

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
  const [groups, setGroups] = useState<CatalogGroup[]>([]);
  const [activeContract, setActiveContract] = useState<ActiveContractInfo | null>(null);
  const [contracts, setContracts] = useState<ActiveContractInfo[]>([]);
  const [contractNotice, setContractNotice] = useState<string | null>(null);
  const [capPolicy, setCapPolicy] = useState<PayrollCapPolicy>({ weekly_cap: 500, monthly_cap: 1000 });
  const [switching, setSwitching] = useState(false);
  const [search, setSearch] = useState("");
  const [category, setCategory] = useState<string>("");
  const [condition, setCondition] = useState<"" | "new" | "second_hand">("");
  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>("payroll_deduction");
  const [preview, setPreview] = useState<DeductionRow[]>([]);
  const previewRun = useRef(0);
  const [requesterPosition, setRequesterPosition] = useState("");
  const [requesterAffiliation, setRequesterAffiliation] = useState("");
  const [purpose, setPurpose] = useState<string>("operational");
  const [purposeOther, setPurposeOther] = useState("");
  const [warehouseId, setWarehouseId] = useState<number | "">("");
  const [requisitionDate, setRequisitionDate] = useState(localDateYmd);
  const [cart, setCart] = useState<CartLine[]>([]);
  const cartSectionRef = useRef<HTMLDivElement | null>(null);

  const readFormData = async (contractId?: number) => {
    const params = new URLSearchParams();
    if (contractId) params.set("contract_id", String(contractId));
    if (editId) params.set("requisition_id", editId);
    const query = params.toString();
    const d = (await Get(`stock-requisition/form-data${query ? `?${query}` : ""}`)).data.data;
    setWarehouses(d.warehouses || []);
    setGroups(d.catalog_groups || []);
    setActiveContract(d.active_contract || null);
    setContracts(d.eligible_contracts || []);
    setContractNotice(d.contract_notice || null);
    if (d.payroll_cap_policy) setCapPolicy(d.payroll_cap_policy);
    return d;
  };

  useEffect(() => {
    const loadFormData = async () => {
      try {
        setFormDataLoading(true);
        const d = await readFormData();
        const stocked = new Set((d.catalog_groups || []).map((g: CatalogGroup) => g.warehouse_id));
        const choices = (d.warehouses || []).filter((w: { id: number }) => stocked.has(w.id));
        if (choices.length === 1) setWarehouseId(choices[0].id);
        setRequesterPosition(d.requester_position || "");
        setRequesterAffiliation(d.requester_affiliation || "");
        if (editId) {
          const detail = (await Get(`stock-requisition/${editId}`)).data.data;
          if (!detail.can_resubmit) {
            AddAlert(t("แก้ไขได้เฉพาะใบที่ไม่อนุมัติ", "Only rejected requests can be edited"), "error");
            navigate(`/driver/stock-requisition/${editId}`, { replace: true });
            return;
          }
          setRequesterPosition(detail.requester_position || "");
          setRequesterAffiliation(detail.requester_affiliation || "");
          setPurpose(detail.purpose in PURPOSES ? detail.purpose : "operational");
          setPurposeOther(detail.purpose_other || "");
          setWarehouseId(detail.warehouse_id);
          setPaymentMethod(detail.payment_method === "cash" ? "cash" : "payroll_deduction");
          const known = variantIds(d.catalog_groups || []);
          const lines: CartLine[] = detail.items.map((i: CartLine) => ({
            stock_item_id: i.stock_item_id,
            quantity: i.quantity,
            unit: i.unit || "ชิ้น",
            remark: i.remark || "",
          }));
          setCart(lines.filter((line) => known.has(line.stock_item_id)));
          if (lines.some((line) => !known.has(line.stock_item_id))) {
            AddAlert(t("บางรายการในใบเดิมเบิกไม่ได้แล้ว กรุณาเลือกใหม่", "Some items can no longer be requested. Please choose again."), "warning");
          }
        }
      } catch {
        AddAlert(t("โหลดข้อมูลไม่สำเร็จ", "Could not load form data"), "error");
      } finally {
        setFormDataLoading(false);
      }
    };
    loadFormData();
    // โหลดครั้งเดียวเมื่อเปิดหน้า
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const keepAvailable = (known: Set<number>) => {
    if (cart.some((line) => !known.has(line.stock_item_id))) {
      AddAlert(t("นำรายการที่เบิกไม่ได้ออกจากตะกร้าแล้ว", "Items that are not available here were removed"), "warning");
    }
    setCart(cart.filter((line) => known.has(line.stock_item_id)));
  };

  const switchContract = async (contractId: number) => {
    try {
      setSwitching(true);
      const d = await readFormData(contractId);
      const next: CatalogGroup[] = d.catalog_groups || [];
      keepAvailable(variantIds(next.filter((g) => !warehouseId || g.warehouse_id === warehouseId)));
      setCategory("");
    } catch (error: any) {
      AddAlert(error?.response?.data?.message || t("โหลดข้อมูลไม่สำเร็จ", "Could not load form data"), "error");
    } finally {
      setSwitching(false);
    }
  };

  const changeWarehouse = (id: number | "") => {
    setWarehouseId(id);
    setCategory("");
    if (id) keepAvailable(variantIds(groups.filter((g) => g.warehouse_id === id)));
  };

  const inWarehouse = useMemo(() => groups.filter((g) => g.warehouse_id === warehouseId), [groups, warehouseId]);
  const categories = useMemo(
    () => [...new Set(inWarehouse.map((g) => g.category_name).filter((name): name is string => !!name))],
    [inWarehouse]
  );
  const visibleGroups = useMemo(() => {
    const keyword = search.trim().toLowerCase();
    return inWarehouse.filter(
      (g) =>
        (!category || g.category_name === category) &&
        (!condition || g.item_condition === condition) &&
        (!keyword ||
          [g.title, g.brand_model, ...g.variants.map((v) => v.equipment_code)].some((v) => v?.toLowerCase().includes(keyword)))
    );
  }, [inWarehouse, category, condition, search]);

  const byItem = useMemo(() => {
    const map = new Map<number, { group: CatalogGroup; variant: CatalogGroup["variants"][number] }>();
    groups.forEach((group) => group.variants.forEach((variant) => map.set(variant.stock_item_id, { group, variant })));
    return map;
  }, [groups]);

  /** สิทธิ์ตามสัญญานับรวมทุกการ์ดที่อยู่ในรายการสัญญาเดียวกัน (ทุกไซซ์ มือหนึ่งและมือสอง) */
  const availableFor = (group: CatalogGroup): number | null => {
    if (group.remaining_allowance_qty === null) return null;
    const inCart = cart.reduce((sum, line) => {
      const other = byItem.get(line.stock_item_id)?.group;
      return other?.contract_equipment_item_id === group.contract_equipment_item_id ? sum + line.quantity : sum;
    }, 0);
    return group.remaining_allowance_qty - inCart;
  };

  const addToCart = (stockItemId: number, quantity: number) => {
    setCart((lines) =>
      lines.some((line) => line.stock_item_id === stockItemId)
        ? lines.map((line) => (line.stock_item_id === stockItemId ? { ...line, quantity: line.quantity + quantity } : line))
        : [...lines, { stock_item_id: stockItemId, quantity, unit: "ชิ้น", remark: "" }]
    );
  };

  const updateLine = (stockItemId: number, change: Partial<CartLine>) =>
    setCart((lines) => lines.map((line) => (line.stock_item_id === stockItemId ? { ...line, ...change } : line)));

  const removeLine = (stockItemId: number) => setCart((lines) => lines.filter((line) => line.stock_item_id !== stockItemId));

  const setCartQty = (stockItemId: number, quantity: number) => {
    if (quantity <= 0) {
      removeLine(stockItemId);
      return;
    }
    setCart((lines) =>
      lines.some((line) => line.stock_item_id === stockItemId)
        ? lines.map((line) => (line.stock_item_id === stockItemId ? { ...line, quantity } : line))
        : [...lines, { stock_item_id: stockItemId, quantity, unit: "ชิ้น", remark: "" }]
    );
  };

  const chargeableAmount = cart.reduce((sum, line) => {
    const entry = byItem.get(line.stock_item_id);
    return entry?.group.is_chargeable ? sum + line.quantity * entry.variant.unit_price : sum;
  }, 0);

  useEffect(() => {
    const run = ++previewRun.current;
    if (paymentMethod !== "payroll_deduction" || chargeableAmount <= 0) {
      setPreview([]);
      return;
    }
    const timer = setTimeout(async () => {
      try {
        const res = await Get(`stock-requisition/deduction-preview?amount=${chargeableAmount}`);
        if (run === previewRun.current) setPreview(res.data.data.rows || []);
      } catch {
        if (run === previewRun.current) setPreview([]);
      }
    }, 350);
    return () => clearTimeout(timer);
    // Get สร้างใหม่ทุกครั้งที่ context เปลี่ยน จึงไม่ใช้เป็นเงื่อนไข
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [chargeableAmount, paymentMethod]);

  const handleSubmit = async () => {
    if (!warehouseId) {
      AddAlert(t("กรุณาเลือกคลัง", "Please choose a warehouse"), "error");
      return;
    }
    if (cart.length === 0) {
      AddAlert(t("กรุณาเพิ่มของอย่างน้อย 1 รายการ", "Please add at least 1 item"), "error");
      return;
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
        contract_id: activeContract?.id ?? null,
        payment_method: paymentMethod,
        items: cart.map((line) => ({ ...line, unit: line.unit || "ชิ้น", remark: line.remark || null })),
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

  const cardSx = {
    borderRadius: "16px",
    p: 2.5,
    mb: 2,
    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "white",
    border: "1px solid rgba(44,165,141,0.2)",
  };
  const catalogBorder = isDark ? "rgba(44,165,141,0.22)" : "rgba(10,35,66,0.09)";
  const catalogSurface = isDark ? "rgba(10,35,66,0.42)" : "#ffffff";
  const catalogSoft = isDark ? "rgba(255,255,255,0.06)" : "#f2f6f5";
  const catalogBrand = isDark ? "#4fd1b5" : "#1d7a68";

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

        {activeContract && (
          <Paper elevation={0} sx={{ p: 2, mb: 2, borderRadius: "16px", bgcolor: isDark ? "rgba(44,165,141,0.18)" : "#e6f5f1", border: "1px solid rgba(44,165,141,0.35)" }}>
            <Typography sx={{ fontSize: 12, color: secondaryColor }}>{t("หน่วยงานและสัญญา", "Site and contract")}</Typography>
            <Typography sx={{ fontWeight: 700, fontSize: 15, color: labelColor, overflowWrap: "anywhere" }}>{activeContract.employer_company_name || "-"}</Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor }}>{activeContract.contract_no}</Typography>
            {contracts.length > 1 && (
              <FormControl fullWidth size="small" sx={{ mt: 1.5, ...inputSx }}>
                <InputLabel>{t("เปลี่ยนหน่วยงาน", "Change site")}</InputLabel>
                <Select
                  value={activeContract.id}
                  label={t("เปลี่ยนหน่วยงาน", "Change site")}
                  disabled={switching}
                  onChange={(e) => switchContract(Number(e.target.value))}
                >
                  {contracts.map((c) => (
                    <MenuItem key={c.id} value={c.id} sx={{ whiteSpace: "normal" }}>
                      {c.employer_company_name || "-"} ({c.contract_no})
                    </MenuItem>
                  ))}
                </Select>
              </FormControl>
            )}
          </Paper>
        )}
        {contractNotice && (
          <Alert severity="info" sx={{ mb: 2, borderRadius: "12px" }}>
            {contractNotice}
          </Alert>
        )}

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
            onChange={(e) => changeWarehouse(e.target.value as number | "")}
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
          borderRadius: "18px",
          overflow: "hidden",
          mb: 2,
          bgcolor: catalogSurface,
          border: `1px solid ${catalogBorder}`,
          boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
        }}
      >
        {/* Clean Header */}
        <Box
          sx={{
            px: 2,
            pt: 2,
            pb: 1.25,
            display: "flex",
            alignItems: "center",
            justifyContent: "space-between",
            gap: 1,
          }}
        >
          <Typography sx={{ fontWeight: 700, fontSize: 15.5, color: labelColor }}>
            {t("เลือกชุดและอุปกรณ์", "Choose Uniform & Gear")}
          </Typography>
          {warehouseId && (
            <Typography sx={{ fontSize: 12, fontWeight: 600, color: secondaryColor, fontVariantNumeric: "tabular-nums" }}>
              {visibleGroups.length} {t("รายการ", "items")}
            </Typography>
          )}
        </Box>

        {!warehouseId ? (
          <Typography sx={{ fontSize: 14, color: secondaryColor, px: 2, pb: 2.5 }}>
            {t("เลือกคลังก่อน แล้วรายการของจะแสดงที่นี่", "Choose a warehouse to see its items")}
          </Typography>
        ) : (
          <>
            {/* Search + Theme-Matched Segmented Control + Scrollable Category Pills */}
            <Box sx={{ px: 1.75, pb: 1.5, borderBottom: `1px solid ${catalogBorder}` }}>
              <TextField
                fullWidth
                size="small"
                value={search}
                onChange={(e) => setSearch(e.target.value)}
                placeholder={t("ค้นหาชื่อหรือรหัสสินค้า...", "Search item name or code...")}
                InputProps={{
                  startAdornment: (
                    <InputAdornment position="start">
                      <Search sx={{ fontSize: 18, color: secondaryColor }} />
                    </InputAdornment>
                  ),
                  endAdornment: search ? (
                    <InputAdornment position="end">
                      <IconButton size="small" onClick={() => setSearch("")} aria-label={t("ล้างคำค้นหา", "Clear search")} sx={{ p: 0.25, color: secondaryColor }}>
                        <Close sx={{ fontSize: 16 }} />
                      </IconButton>
                    </InputAdornment>
                  ) : null,
                }}
                inputProps={{ "aria-label": t("ค้นหาชื่อหรือรหัส", "Search name or code") }}
                sx={{
                  mb: 1.25,
                  "& .MuiOutlinedInput-root": {
                    borderRadius: "12px",
                    bgcolor: catalogSoft,
                    fontSize: 14,
                    "& fieldset": { borderColor: "transparent" },
                    "&:hover fieldset": { borderColor: "rgba(44,165,141,0.35)" },
                    "&.Mui-focused fieldset": { borderWidth: "1.5px", borderColor: "#2ca58d" },
                    "&.Mui-focused": { bgcolor: isDark ? "rgba(10,35,66,0.6)" : "#ffffff" },
                  },
                }}
              />

              {/* Condition Segmented Control (immune to global button border-radius) */}
              <Box
                role="group"
                aria-label={t("สภาพสินค้า", "Item condition")}
                sx={{
                  display: "grid",
                  gridTemplateColumns: "repeat(3, 1fr)",
                  gap: "4px",
                  p: "4px",
                  borderRadius: "12px",
                  bgcolor: catalogSoft,
                }}
              >
                {([["", t("ทั้งหมด", "All")], ["new", t("มือหนึ่ง", "New")], ["second_hand", t("มือสอง", "Second-hand")]] as const).map(([value, label]) => {
                  const active = condition === value;
                  return (
                    <Box
                      key={value}
                      component="button"
                      type="button"
                      aria-pressed={active}
                      onClick={() => setCondition(value)}
                      sx={{
                        py: 0.85,
                        px: 1,
                        border: "none",
                        borderRadius: "9px",
                        bgcolor: active ? (isDark ? "#1d7a68" : "#ffffff") : "transparent",
                        color: active ? (isDark ? "#ffffff" : "#1d7a68") : secondaryColor,
                        boxShadow: active && !isDark ? "0 1px 4px rgba(10,35,66,0.12)" : "none",
                        fontFamily: "inherit",
                        fontSize: 13,
                        fontWeight: active ? 700 : 500,
                        cursor: "pointer",
                        transition: "all 0.15s ease",
                      }}
                    >
                      {label}
                    </Box>
                  );
                })}
              </Box>

              {/* Category Scrollable Pills */}
              {categories.length > 1 && (
                <Box
                  role="group"
                  aria-label={t("หมวดหมู่สินค้า", "Category")}
                  sx={{
                    display: "flex",
                    gap: 0.75,
                    mt: 1.25,
                    overflowX: "auto",
                    scrollbarWidth: "none",
                    "&::-webkit-scrollbar": { display: "none" },
                  }}
                >
                  {["", ...categories].map((name) => {
                    const active = category === name;
                    return (
                      <Box
                        key={name}
                        component="button"
                        type="button"
                        aria-pressed={active}
                        onClick={() => setCategory(name)}
                        sx={{
                          py: 0.55,
                          px: 1.4,
                          border: "1px solid",
                          borderColor: active ? (isDark ? "#4fd1b5" : "#0a2342") : "transparent",
                          borderRadius: "999px",
                          bgcolor: active ? (isDark ? "rgba(79,209,181,0.18)" : "#0a2342") : catalogSoft,
                          color: active ? (isDark ? "#6ee7cf" : "#ffffff") : secondaryColor,
                          fontFamily: "inherit",
                          fontSize: 12,
                          fontWeight: active ? 700 : 500,
                          whiteSpace: "nowrap",
                          cursor: "pointer",
                          flexShrink: 0,
                          transition: "all 0.14s ease",
                        }}
                      >
                        {name || t("ทุกหมวด", "All types")}
                      </Box>
                    );
                  })}
                </Box>
              )}
            </Box>

            {/* Compact Scannable Item List */}
            <Box>
              {visibleGroups.map((group) => (
                <UniformCatalogCard
                  key={group.group_key}
                  group={group}
                  cart={cart}
                  available={availableFor(group)}
                  onAdd={addToCart}
                  onSetQty={setCartQty}
                  t={t}
                />
              ))}
              {visibleGroups.length === 0 && (
                <Typography sx={{ fontSize: 14, py: 4, textAlign: "center", color: secondaryColor }}>
                  {t("ไม่พบของที่เบิกได้", "No items found")}
                </Typography>
              )}
            </Box>

            {/* Quick Cart Jump Bar when items are selected */}
            {cart.length > 0 && (
              <Box
                sx={{
                  px: 2,
                  py: 1.25,
                  borderTop: `1px solid ${catalogBorder}`,
                  bgcolor: isDark ? "rgba(29,122,104,0.22)" : "#e8f5f2",
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "space-between",
                  gap: 1,
                }}
              >
                <Box>
                  <Typography sx={{ fontSize: 12, fontWeight: 600, color: labelColor, fontVariantNumeric: "tabular-nums" }}>
                    {t("เลือกแล้ว", "Selected")} {cart.reduce((s, l) => s + l.quantity, 0)} {t("ชิ้น", "pcs")}
                  </Typography>
                  <Typography sx={{ fontSize: 14, fontWeight: 700, color: catalogBrand, fontVariantNumeric: "tabular-nums" }}>
                    {formatTHB(chargeableAmount)}
                  </Typography>
                </Box>
                <Button
                  size="small"
                  variant="contained"
                  disableElevation
                  onClick={() => cartSectionRef.current?.scrollIntoView({ behavior: "smooth", block: "start" })}
                  sx={{
                    borderRadius: "10px",
                    textTransform: "none",
                    fontWeight: 700,
                    fontSize: 12.5,
                    bgcolor: "#1d7a68",
                    "&:hover": { bgcolor: "#165f51" },
                  }}
                >
                  {t("ดูรายการที่เลือก", "View selected")}
                </Button>
              </Box>
            )}
          </>
        )}
      </Paper>

      {cart.length > 0 && (
        <Paper ref={cartSectionRef} elevation={0} sx={cardSx}>
          <Typography sx={{ fontWeight: 700, fontSize: 15, mb: 1.5, color: labelColor }}>
            {t("รายการที่เลือก", "Selected Items")} ({cart.length})
          </Typography>
          {cart.map((line) => {
            const entry = byItem.get(line.stock_item_id);
            if (!entry) return null;
            const { group, variant } = entry;
            const left = availableFor(group);
            const name = `${group.title}${variant.size ? ` (${variant.size})` : ""}`;
            return (
              <Box key={line.stock_item_id} sx={{ py: 1.25, borderBottom: "1px solid rgba(44,165,141,0.2)" }}>
                <Box sx={{ display: "flex", alignItems: "center", gap: 1, minWidth: 0 }}>
                  <ItemThumbnail url={group.image_url} alt={name} size={44} closeLabel={t("ปิด", "Close")} />
                  <Box sx={{ flex: 1, minWidth: 0 }}>
                    <Typography sx={{ fontSize: 14, fontWeight: 600, color: labelColor, overflowWrap: "anywhere" }}>
                      {name}
                      {group.item_condition === "second_hand" ? ` · ${t("มือสอง", "Second-hand")}` : ""}
                    </Typography>
                    <Typography sx={{ fontSize: 13, color: secondaryColor }}>
                      {group.is_chargeable ? formatTHB(line.quantity * variant.unit_price) : t("ไม่คิดค่าใช้จ่าย", "No charge")}
                    </Typography>
                  </Box>
                  <IconButton onClick={() => removeLine(line.stock_item_id)} aria-label={`${t("ลบ", "Remove")} ${name}`} sx={{ color: "error.main" }}>
                    <Delete fontSize="small" />
                  </IconButton>
                </Box>
                <Box sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.5 }}>
                  <IconButton onClick={() => updateLine(line.stock_item_id, { quantity: line.quantity - 1 })} disabled={line.quantity <= 1} aria-label={`${t("ลดจำนวน", "Decrease")} ${name}`}>
                    <Remove fontSize="small" />
                  </IconButton>
                  <Typography sx={{ minWidth: 24, textAlign: "center", fontWeight: 700, color: labelColor }}>{line.quantity}</Typography>
                  <IconButton onClick={() => updateLine(line.stock_item_id, { quantity: line.quantity + 1 })} disabled={left !== null && left <= 0} aria-label={`${t("เพิ่มจำนวน", "Increase")} ${name}`}>
                    <Add fontSize="small" />
                  </IconButton>
                  <TextField
                    size="small"
                    fullWidth
                    value={line.remark}
                    onChange={(e) => updateLine(line.stock_item_id, { remark: e.target.value })}
                    placeholder={t("หมายเหตุ", "Note")}
                    inputProps={{ "aria-label": `${t("หมายเหตุ", "Note")} ${name}`, maxLength: 500 }}
                    sx={inputSx}
                  />
                </Box>
              </Box>
            );
          })}
          <Typography sx={{ fontWeight: 700, fontSize: 16, mt: 2, textAlign: "right", color: "#2ca58d" }}>
            {t("รวมทั้งหมด:", "Grand Total:")} {formatTHB(chargeableAmount)}
          </Typography>
        </Paper>
      )}

      {(cart.length === 0 || chargeableAmount > 0) && (
        <Paper elevation={0} sx={cardSx}>
          <Typography id="payment-method" sx={{ fontWeight: 700, fontSize: 15, mb: 1, color: labelColor }}>
            {t("วิธีชำระเงิน", "Payment")}
          </Typography>
          <RadioGroup aria-labelledby="payment-method" value={paymentMethod} onChange={(e) => setPaymentMethod(e.target.value as PaymentMethod)}>
            <FormControlLabel
              value="payroll_deduction"
              control={<Radio sx={{ "&.Mui-checked": { color: "#2ca58d" } }} />}
              label={t(
                `หักเงินเดือน (ไม่เกิน ${capPolicy.weekly_cap.toLocaleString()}/สัปดาห์ และ ${capPolicy.monthly_cap.toLocaleString()}/เดือน)`,
                `Salary deduction (up to ${capPolicy.weekly_cap.toLocaleString()}/week and ${capPolicy.monthly_cap.toLocaleString()}/month)`
              )}
              sx={{ color: labelColor }}
            />
            <FormControlLabel value="cash" control={<Radio sx={{ "&.Mui-checked": { color: "#2ca58d" } }} />} label={t("ชำระเงินสด", "Cash")} sx={{ color: labelColor }} />
          </RadioGroup>
          {preview.length > 0 && (
            <Box sx={{ mt: 1, p: 1.5, borderRadius: "12px", bgcolor: "rgba(44,165,141,0.1)" }}>
              <Typography sx={{ fontSize: 13, fontWeight: 700, color: labelColor }}>{t("ประมาณการงวดหัก", "Estimated deductions")}</Typography>
              {preview.map((row) => (
                <Box key={row.date} sx={{ display: "flex", justifyContent: "space-between", fontSize: 13, color: secondaryColor }}>
                  <span>{row.date}</span>
                  <span>{formatTHB(row.amount)}</span>
                </Box>
              ))}
              <Typography sx={{ fontSize: 12, mt: 0.5, color: secondaryColor }}>
                {t("วันจริงนับจากวันที่การเงินยืนยันยอด", "Actual dates start when Finance confirms the amount")}
              </Typography>
            </Box>
          )}
        </Paper>
      )}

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
          disabled={loading || switching}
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
