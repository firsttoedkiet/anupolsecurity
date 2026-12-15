import { useState, useEffect, useContext, useMemo, useRef } from "react";
import ReserveWithdrawFormFields, {
  type BankOption,
  type ReserveRequesterUser,
  type ReserveWithdrawFormHandle,
} from "@/components/withdrawMoney/ReserveWithdrawFormFields";
import {
  Box,
  Typography,
  TextField,
  Button,
  CircularProgress,
  InputAdornment,
  FormControl,
  InputLabel,
  Select,
  MenuItem,
  Tooltip,
  useTheme,
  IconButton,
} from "@mui/material";
import { AccountBalanceWalletOutlined, InfoOutlined, AttachFile, Close } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { normalizePortalRole } from "@/Employee/employeePortalRoles";
import AppLayout from "@/_layout/Applayout";
import { MobileDatePicker } from "@mui/x-date-pickers";
import dayjs, { Dayjs } from "dayjs";
import {
  DEFAULT_NORMAL_TIER_OPTIONS,
  UNDER_2_MONTHS_RULES_TEXT,
  normalTierAmountHelperText,
  tierShortLabel,
  validateNormalTierAmount,
  type NormalTier,
  type NormalTierOption,
} from "@/utils/withdrawMoneyTierRules";

type WithdrawalType =
  | "normal"
  | "cash"
  | "non_security_guard"
  | "rent_withdraw"
  | "mts_salary"
  | "fuel_withdraw"
  | "reserve_general"
  | "reserve_fuel";

const isReserveWithdrawalType = (t: WithdrawalType): boolean =>
  t === "reserve_general" || t === "reserve_fuel";

const ATTACHMENT_WITHDRAWAL_TYPES = ["rent_withdraw", "fuel_withdraw"] as const;

const isAttachmentWithdrawalType = (t: WithdrawalType): boolean =>
  (ATTACHMENT_WITHDRAWAL_TYPES as readonly string[]).includes(t);

const WithdrawMoneyForm = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post, PostForm } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [withdrawalType, setWithdrawalType] = useState<WithdrawalType>("normal");
  const [tier, setTier] = useState<NormalTier | "">("");
  const [tierOptions, setTierOptions] = useState<NormalTierOption[]>(DEFAULT_NORMAL_TIER_OPTIONS);
  const [withdrawDate, setWithdrawDate] = useState<Dayjs | null>(dayjs());
  const [amount, setAmount] = useState("");
  const [notes, setNotes] = useState("");
  const [requestAttachment, setRequestAttachment] = useState<File | null>(null);
  const requestAttachmentInputRef = useRef<HTMLInputElement>(null);
  const reserveFormRef = useRef<ReserveWithdrawFormHandle>(null);
  const [canCreateReserve, setCanCreateReserve] = useState(false);
  const [banks, setBanks] = useState<BankOption[]>([]);
  const [reserveRequesterUsers, setReserveRequesterUsers] = useState<ReserveRequesterUser[]>([]);
  const [defaultRequesterUserId, setDefaultRequesterUserId] = useState<number | undefined>(undefined);

  const userPermissions: string[] = Array.isArray(auth?.user?.permissions) ? auth.user.permissions : [];
  const showReserveWithdrawOptions =
    canCreateReserve || userPermissions.includes("create reserve money");
  /** free = เฉพาะไม่ย้อนหลัง | whitelist = เฉพาะวันในรายการ | blocked = ไม่มีวันในรายการ */
  const [datePickKind, setDatePickKind] = useState<"free" | "whitelist" | "blocked">("free");
  const [allowedYmdList, setAllowedYmdList] = useState<string[]>([]);
  /** คำอธิบายจาก API เมื่อยังคำนวณเบิก normal ไม่ได้ (เช่น ยังไม่มี join_date) */
  const [profileHint, setProfileHint] = useState<string | null>(null);

  const allowedYmdSet = useMemo(() => new Set(allowedYmdList), [allowedYmdList]);

  /** บทบาท รปภ. เบิกเอง — ล็อกระดับและยอดเงินตามระบบ */
  const isSecurityGuardUser = useMemo(() => {
    const t = String(auth?.user?.type ?? "").toLowerCase();
    return t === "security guard" || t === "security_guard";
  }, [auth?.user?.type]);

  useEffect(() => {
    let cancelled = false;
    Get("withdraw-money/form-options")
      .then((res) => {
        if (cancelled) return;
        const opts = res?.data?.data?.normal_withdraw_tier_options;
        if (Array.isArray(opts) && opts.length > 0) {
          setTierOptions(opts as NormalTierOption[]);
        }
        setCanCreateReserve(!!res?.data?.data?.can_create_reserve_money);
        const bankList = res?.data?.data?.banks;
        if (Array.isArray(bankList)) {
          setBanks(bankList as BankOption[]);
        }
        const requesters = res?.data?.data?.reserve_requester_users;
        if (Array.isArray(requesters)) {
          setReserveRequesterUsers(requesters as ReserveRequesterUser[]);
        }
        const defaultReqId = res?.data?.data?.default_requester_user_id;
        if (typeof defaultReqId === "number") {
          setDefaultRequesterUserId(defaultReqId);
        } else if (auth?.user?.id) {
          setDefaultRequesterUserId(Number(auth.user.id));
        }
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [Get]);

  /** ดึงวันที่อนุญาต / แนะนำระดับและจำนวนเงิน — สอดคล้อง backend */
  useEffect(() => {
    if (isReserveWithdrawalType(withdrawalType)) {
      return;
    }
    let cancelled = false;
    const qs = new URLSearchParams();
    qs.set("withdrawal_type", withdrawalType);
    if (tier) {
      qs.set("tier", tier);
    }
    Get(`withdraw-money/allowed-dates?${qs.toString()}`)
      .then((res) => {
        if (cancelled) return;
        const p = res?.data as {
          success?: boolean;
          dates?: string[] | null;
          mode?: string;
          suggested_tier?: NormalTier | null;
          suggested_amount?: number | null;
          today?: string;
          profile_hint?: string | null;
        };
        if (!p?.success) {
          return;
        }

        if (withdrawalType === "normal" && p.profile_hint) {
          setProfileHint(p.profile_hint);
        } else {
          setProfileHint(null);
        }

        if (withdrawalType === "normal" && p.suggested_tier) {
          if (isSecurityGuardUser) {
            setTier(p.suggested_tier as NormalTier);
          } else {
            setTier((prev) => (prev ? prev : (p.suggested_tier as NormalTier)));
          }
        }

        const rawDates = p.dates;
        if (rawDates === null) {
          setDatePickKind("free");
          setAllowedYmdList([]);
          setWithdrawDate((prev) => {
            const t = p.today ? dayjs(p.today) : dayjs();
            if (!prev || prev.isBefore(t, "day")) {
              return t;
            }
            return prev;
          });
        } else if (!rawDates.length) {
          setDatePickKind("blocked");
          setAllowedYmdList([]);
          setWithdrawDate(null);
        } else {
          setDatePickKind("whitelist");
          const sorted = [...rawDates].sort();
          setAllowedYmdList(sorted);
          setWithdrawDate((prev) => {
            const cur = prev?.format("YYYY-MM-DD");
            if (cur && sorted.includes(cur)) {
              return prev;
            }
            return dayjs(sorted[0]);
          });
        }

        const simpleManual = ["cash", "rent_withdraw", "mts_salary", "fuel_withdraw"] as const;
        if ((simpleManual as readonly string[]).includes(withdrawalType)) {
          setAmount("");
          return;
        }
        if (p.suggested_amount != null && p.suggested_amount !== undefined) {
          setAmount(String(p.suggested_amount));
        } else if (withdrawalType === "normal") {
          setAmount("");
        }
      })
      .catch(() => {});
    return () => {
      cancelled = true;
    };
  }, [Get, withdrawalType, tier, isSecurityGuardUser]);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const portalRole = normalizePortalRole(auth?.user?.role ?? auth?.user?.type ?? auth?.role);
  const showNonSecurityGuardWithdrawal =
    auth?.user?.is_patrol_role === true || portalRole === "patrol";

  const selectedTierFullLabel = useMemo(() => {
    const o = tierOptions.find((x) => x.tier === tier);
    return o?.label?.trim() ?? "";
  }, [tierOptions, tier]);

  const infoBannerRowSx = useMemo(
    () => ({
      mb: 2,
      p: 2,
      borderRadius: "16px",
      display: "flex",
      alignItems: "flex-start",
      gap: 1.5,
    }),
    [],
  );

  const infoBannerTextSx = useMemo(
    () => ({
      fontSize: 13,
      color: secondaryColor,
      flex: 1,
      minWidth: 0,
      whiteSpace: "normal" as const,
      wordBreak: "break-word" as const,
      lineHeight: 1.45,
    }),
    [secondaryColor],
  );

  const infoBannerIconSx = { fontSize: 22, flexShrink: 0 };

  const strongInfoBannerTextSx = useMemo(
    () => ({
      fontSize: 14,
      color: labelColor,
      fontWeight: 500,
      flex: 1,
      minWidth: 0,
      whiteSpace: "normal" as const,
      wordBreak: "break-word" as const,
      lineHeight: 1.45,
    }),
    [labelColor],
  );

  const simpleAmountTypes: WithdrawalType[] = [
    "normal",
    "cash",
    "non_security_guard",
    "rent_withdraw",
    "mts_salary",
    "fuel_withdraw",
  ];
  const needsAmount = simpleAmountTypes.includes(withdrawalType);

  const handleSubmit = async () => {
    if (isReserveWithdrawalType(withdrawalType)) {
      const err = reserveFormRef.current?.validate();
      if (err) {
        AddAlert(err, "error");
        return;
      }
      try {
        setLoading(true);
        const fd = new FormData();
        fd.append("withdrawal_type", withdrawalType);
        reserveFormRef.current?.appendToFormData(fd);
        const res = await PostForm("withdraw-money", fd);
        if (res?.data?.success) {
          AddAlert(res.data.message || "บันทึกสำรองเบิกเงินสำเร็จ รอการอนุมัติ", "success");
          navigate("/driver/withdraw-money/history");
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถบันทึกได้", "error");
        }
      } catch (submitErr: unknown) {
        const msg = (submitErr as { response?: { data?: { message?: string } } })?.response?.data?.message;
        AddAlert(msg || "เกิดข้อผิดพลาด", "error");
      } finally {
        setLoading(false);
      }
      return;
    }

    if (datePickKind === "blocked") {
      AddAlert("ไม่มีวันที่ในรายการ — ตรวจสอบระดับพนักงานหรือวันเข้างานในระบบ", "error");
      return;
    }
    if (!withdrawDate) {
      AddAlert("กรุณาเลือกวันที่เบิก", "error");
      return;
    }

    if (needsAmount) {
      const amt = parseFloat(amount);
      if (isNaN(amt) || amt <= 0) {
        AddAlert("กรุณาระบุจำนวนเงินที่ต้องการเบิก", "error");
        return;
      }
      if (withdrawalType === "normal") {
        const tierErr = validateNormalTierAmount(tier, amt);
        if (tierErr) {
          AddAlert(tierErr, "error");
          return;
        }
      }
    }
    if (withdrawalType === "normal" && !tier) {
      AddAlert("กรุณาเลือกระดับพนักงาน", "error");
      return;
    }
    if (isAttachmentWithdrawalType(withdrawalType) && !requestAttachment) {
      AddAlert(
        withdrawalType === "rent_withdraw"
          ? "กรุณาแนบหลักฐานการขอเบิกค่าห้องเช่า"
          : "กรุณาแนบหลักฐานการขอเบิกค่าน้ำมัน",
        "error"
      );
      return;
    }

    try {
      setLoading(true);
      let res;
      if (isAttachmentWithdrawalType(withdrawalType) && requestAttachment) {
        const fd = new FormData();
        fd.append("withdrawal_type", withdrawalType);
        fd.append("withdraw_date", withdrawDate.format("YYYY-MM-DD"));
        fd.append("amount", String(parseFloat(amount)));
        if (notes.trim()) {
          fd.append("notes", notes.trim());
        }
        fd.append("request_attachment", requestAttachment);
        res = await PostForm("withdraw-money", fd);
      } else {
        const payload: Record<string, unknown> = {
          withdrawal_type: withdrawalType,
          withdraw_date: withdrawDate.format("YYYY-MM-DD"),
          notes: notes.trim() || undefined,
        };
        if (needsAmount) {
          payload.amount = parseFloat(amount);
        }
        if (withdrawalType === "normal") {
          payload.tier = tier;
        }
        res = await Post("withdraw-money", payload);
      }
      if (res?.data?.success) {
        AddAlert(res.data.message || "เบิกเงินสำเร็จ รอการอนุมัติ", "success");
        navigate("/driver/withdraw-money/history");
      } else {
        AddAlert(res?.data?.message || "ไม่สามารถเบิกเงินได้", "error");
      }
    } catch (err: unknown) {
      const msg = (err as { response?: { data?: { message?: string } } })?.response?.data?.message;
      AddAlert(msg || "เกิดข้อผิดพลาดในการเบิกเงิน", "error");
    } finally {
      setLoading(false);
    }
  };

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSetting={true}
      showBottomNav={true}
      title="เบิกเงิน"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{ pt: 2, px: 3, pb: 18, overflowY: "auto" }}
    >
      <Box>
        <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 3 }}>
          <Box
            sx={{
              width: 48,
              height: 48,
              borderRadius: "12px",
              bgcolor: "#2ca58d",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
            }}
          >
            <AccountBalanceWalletOutlined sx={{ color: "#fff", fontSize: 26 }} />
          </Box>
          <Box>
            <Typography sx={{ fontSize: 20, fontWeight: 700, color: labelColor }}>
              เบิกเงิน / เบิกเงินสด
            </Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor }}>ยื่นคำขอเบิกเงิน</Typography>
          </Box>
        </Box>

        <FormControl fullWidth sx={{ mb: 2 }}>
          <InputLabel id="withdrawal-type-label">ประเภทการเบิก</InputLabel>
          <Select
            labelId="withdrawal-type-label"
            value={withdrawalType}
            label="ประเภทการเบิก"
            onChange={(e) => {
              const v = e.target.value as WithdrawalType;
              setWithdrawalType(v);
              if (v !== "normal") {
                setTier("");
              }
              if (!isAttachmentWithdrawalType(v)) {
                setRequestAttachment(null);
                if (requestAttachmentInputRef.current) {
                  requestAttachmentInputRef.current.value = "";
                }
              }
            }}
            sx={{
              borderRadius: "12px",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
              "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
            }}
          >
            <MenuItem value="normal">เบิกเงิน (หักจากเงินเดือน)</MenuItem>
            <MenuItem value="cash">เบิกเงินสด</MenuItem>
            <MenuItem value="rent_withdraw">เบิกค่าห้องเช่า</MenuItem>
            <MenuItem value="fuel_withdraw">เบิกค่าน้ำมัน</MenuItem>
            {showNonSecurityGuardWithdrawal && (
              <MenuItem value="non_security_guard">เบิกเงิน ยกเว้น security guard</MenuItem>
            )}
            {showReserveWithdrawOptions ? (
              <MenuItem value="reserve_general">สำรองเบิกเงินทั่วไป</MenuItem>
            ) : null}
            {showReserveWithdrawOptions ? (
              <MenuItem value="reserve_fuel">สำรองเบิกเงินค่าน้ำมัน</MenuItem>
            ) : null}
          </Select>
        </FormControl>

        {isReserveWithdrawalType(withdrawalType) ? (
          <ReserveWithdrawFormFields
            ref={reserveFormRef}
            mode={withdrawalType === "reserve_fuel" ? "fuel" : "general"}
            banks={banks}
            requesterUsers={
              reserveRequesterUsers.length > 0
                ? reserveRequesterUsers
                : auth?.user?.id
                  ? [{ id: Number(auth.user.id), name: String(auth.user.name ?? "") }]
                  : []
            }
            defaultRequesterUserId={defaultRequesterUserId}
            lockRequester
          />
        ) : (
          <>
        {withdrawalType === "normal" && (
          <FormControl fullWidth sx={{ mb: 2 }}>
            <InputLabel id="wm-tier-label-guard">ระดับพนักงาน</InputLabel>
            <Select
              labelId="wm-tier-label-guard"
              value={tier}
              label="ระดับพนักงาน"
              disabled={isSecurityGuardUser}
              onChange={(e) => setTier(e.target.value as NormalTier | "")}
              renderValue={(selected) => {
                if (!selected) {
                  return (
                    <Typography component="em" variant="body2" sx={{ color: "text.secondary", fontStyle: "italic" }}>
                      เลือกระดับพนักงาน
                    </Typography>
                  );
                }
                const short = tierShortLabel(selected as NormalTier);
                const inner = (
                  <Typography
                    component="span"
                    variant="body2"
                    sx={{
                      display: "block",
                      overflow: "hidden",
                      textOverflow: "ellipsis",
                      whiteSpace: "nowrap",
                      width: "100%",
                      minWidth: 0,
                    }}
                  >
                    {short}
                  </Typography>
                );
                if (selectedTierFullLabel) {
                  return (
                    <Tooltip title={selectedTierFullLabel} placement="top" enterTouchDelay={400}>
                      <Box component="span" sx={{ display: "block", width: "100%", minWidth: 0 }}>
                        {inner}
                      </Box>
                    </Tooltip>
                  );
                }
                return inner;
              }}
              sx={{
                borderRadius: "12px",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
                "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
                "& .MuiSelect-select": { display: "flex", alignItems: "center", minWidth: 0 },
              }}
              MenuProps={{
                PaperProps: {
                  sx: { maxWidth: "calc(100vw - 32px)" },
                },
              }}
            >
              <MenuItem value="">
                <em>เลือกระดับพนักงาน</em>
              </MenuItem>
              {tierOptions.map((o) => (
                <MenuItem key={o.tier} value={o.tier}>
                  <Typography variant="body2" sx={{ fontWeight: isSecurityGuardUser ? 500 : 600 }}>
                    {tierShortLabel(o.tier)}
                  </Typography>
                </MenuItem>
              ))}
            </Select>
          </FormControl>
        )}

        {withdrawalType === "normal" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(59,130,246,0.08)" : "rgba(59,130,246,0.05)",
              border: "1px solid",
              borderColor: isDark ? "rgba(59,130,246,0.2)" : "rgba(59,130,246,0.15)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#3b82f6" }} />
            <Typography sx={infoBannerTextSx}>
              {isSecurityGuardUser
                ? "ระดับและยอดล็อกโดยระบบ (เบิกเป็นรปภ.) — แตะช่องระดับด้านบนเพื่อดูเงื่อนไขเต็ม"
                : "ระบบแนะนำระดับและยอดตามเพดา — แก้ยอดได้หากไม่เต็มเพดา"}
            </Typography>
          </Box>
        )}

        {withdrawalType === "normal" && tier === "under_2_months" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.18)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#2ca58d" }} />
            <Typography sx={infoBannerTextSx}>{UNDER_2_MONTHS_RULES_TEXT}</Typography>
          </Box>
        )}

        {withdrawalType === "cash" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(100,116,139,0.1)" : "rgba(100,116,139,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(100,116,139,0.2)" : "rgba(100,116,139,0.15)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: isDark ? "#94a3b8" : "#64748b" }} />
            <Typography sx={strongInfoBannerTextSx}>เบิกเงินสด — กรอกจำนวนเงินที่ต้องการเบิก</Typography>
          </Box>
        )}

        {withdrawalType === "rent_withdraw" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(14,165,233,0.1)" : "rgba(14,165,233,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(14,165,233,0.22)" : "rgba(14,165,233,0.18)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#0ea5e9" }} />
            <Typography sx={strongInfoBannerTextSx}>
              เบิกค่าห้องเช่า — กรอกจำนวนเงินและแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)
            </Typography>
          </Box>
        )}

        {withdrawalType === "mts_salary" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(245,158,11,0.1)" : "rgba(245,158,11,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(245,158,11,0.22)" : "rgba(245,158,11,0.18)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#d97706" }} />
            <Typography sx={strongInfoBannerTextSx}>เงินเบิกเงินเดือน มทส. — กรอกจำนวนเงินที่ต้องการเบิก</Typography>
          </Box>
        )}

        {withdrawalType === "fuel_withdraw" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(234,88,12,0.1)" : "rgba(234,88,12,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(234,88,12,0.22)" : "rgba(234,88,12,0.18)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#ea580c" }} />
            <Typography sx={strongInfoBannerTextSx}>
              เบิกค่าน้ำมัน — กรอกจำนวนเงินและแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)
            </Typography>
          </Box>
        )}

        {withdrawalType === "non_security_guard" && (
          <Box
            sx={{
              ...infoBannerRowSx,
              bgcolor: isDark ? "rgba(99,102,241,0.12)" : "rgba(99,102,241,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(99,102,241,0.25)" : "rgba(99,102,241,0.18)",
            }}
          >
            <InfoOutlined sx={{ ...infoBannerIconSx, color: "#6366f1" }} />
            <Typography sx={strongInfoBannerTextSx}>
              เบิกเงินประเภทพนักงานยกเว้น รปภ. — ครั้งละ 2,000 บาท (ระบบเติมให้อัตโนมัติ)
            </Typography>
          </Box>
        )}

        {datePickKind === "blocked" && (
          <Box
            sx={{
              mb: 2,
              p: 2,
              borderRadius: "16px",
              bgcolor: isDark ? "rgba(239,68,68,0.12)" : "rgba(239,68,68,0.06)",
              border: "1px solid",
              borderColor: isDark ? "rgba(239,68,68,0.35)" : "rgba(239,68,68,0.22)",
            }}
          >
            <Typography
              sx={{
                fontSize: 13,
                color: labelColor,
                whiteSpace: "normal",
                wordBreak: "break-word",
                lineHeight: 1.45,
              }}
            >
              {profileHint ||
                "ไม่มีวันที่ให้เลือกตามเงื่อนไข — ตรวจสอบระดับพนักงานหรือวันเข้างานในระบบ"}
            </Typography>
          </Box>
        )}

        <MobileDatePicker
          label="วันที่เบิก"
          value={withdrawDate}
          onChange={(v) => setWithdrawDate(v)}
          minDate={datePickKind === "free" ? dayjs().startOf("day") : undefined}
          shouldDisableDate={(d) => {
            if (!d) {
              return true;
            }
            if (datePickKind === "free") {
              return d.isBefore(dayjs(), "day");
            }
            if (datePickKind === "blocked") {
              return true;
            }
            return !allowedYmdSet.has(d.format("YYYY-MM-DD"));
          }}
          slotProps={{
            textField: {
              fullWidth: true,
              disabled: datePickKind === "blocked",
              sx: {
                mb: 2,
                borderRadius: "12px",
                "& .MuiOutlinedInput-root": {
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
                  "& fieldset": { borderColor: "rgba(44,165,141,0.3)" },
                },
              },
            },
          }}
        />

        {needsAmount && (
          <TextField
            fullWidth
            label="จำนวนเงิน (บาท)"
            type="number"
            value={amount}
            onChange={(e) => setAmount(e.target.value)}
            placeholder={
              withdrawalType === "normal" || withdrawalType === "non_security_guard"
                ? "ระบบเติมให้อัตโนมัติ"
                : "กรอกจำนวนเงิน"
            }
            inputProps={{ step: 0.01, min: 0.01 }}
            InputProps={{
              readOnly:
                withdrawalType === "non_security_guard" ||
                (withdrawalType === "normal" && isSecurityGuardUser),
              startAdornment: <InputAdornment position="start">฿</InputAdornment>,
            }}
            helperText={
              withdrawalType === "non_security_guard"
                ? "ครั้งละ 2,000 บาท — ไม่ต้องแก้ไข"
                : withdrawalType === "normal" && isSecurityGuardUser
                  ? normalTierAmountHelperText(tier) ?? "ระบบล็อกตามระดับ — ไม่ต้องแก้ไข"
                  : withdrawalType === "normal"
                    ? normalTierAmountHelperText(tier) ?? "เติมตามเพดาต่อครั้งของระดับ — แก้ได้หากเบิกไม่เต็มเพดา"
                    : undefined
            }
            FormHelperTextProps={{ sx: { fontSize: 12 } }}
            sx={{
              mb: 2,
              "& .MuiOutlinedInput-root": {
                borderRadius: "12px",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
                "& fieldset": { borderColor: "rgba(44,165,141,0.3)" },
              },
            }}
          />
        )}

        {isAttachmentWithdrawalType(withdrawalType) && (
          <Box sx={{ mb: 2 }}>
            <Typography sx={{ fontSize: 13, fontWeight: 600, color: labelColor, mb: 1 }}>
              หลักฐานการขอเบิก <Typography component="span" sx={{ color: "#ef4444" }}>*</Typography>
            </Typography>
            <input
              ref={requestAttachmentInputRef}
              type="file"
              accept=".pdf,.jpg,.jpeg,.png,image/*,application/pdf"
              style={{ display: "none" }}
              onChange={(e) => {
                const file = e.target.files?.[0];
                if (!file) {
                  return;
                }
                if (file.size > 5 * 1024 * 1024) {
                  AddAlert("ไฟล์มีขนาดเกิน 5MB", "error");
                  e.target.value = "";
                  return;
                }
                setRequestAttachment(file);
              }}
            />
            {requestAttachment ? (
              <Box
                sx={{
                  display: "flex",
                  alignItems: "center",
                  gap: 1,
                  p: 1.5,
                  borderRadius: "12px",
                  bgcolor:
                    withdrawalType === "fuel_withdraw"
                      ? isDark
                        ? "rgba(234,88,12,0.12)"
                        : "rgba(234,88,12,0.06)"
                      : isDark
                        ? "rgba(14,165,233,0.12)"
                        : "rgba(14,165,233,0.06)",
                  border: "1px solid",
                  borderColor:
                    withdrawalType === "fuel_withdraw"
                      ? isDark
                        ? "rgba(234,88,12,0.25)"
                        : "rgba(234,88,12,0.2)"
                      : isDark
                        ? "rgba(14,165,233,0.25)"
                        : "rgba(14,165,233,0.2)",
                }}
              >
                <AttachFile
                  sx={{
                    color: withdrawalType === "fuel_withdraw" ? "#ea580c" : "#0ea5e9",
                    flexShrink: 0,
                  }}
                />
                <Typography
                  sx={{
                    flex: 1,
                    fontSize: 13,
                    color: labelColor,
                    overflow: "hidden",
                    textOverflow: "ellipsis",
                    whiteSpace: "nowrap",
                  }}
                >
                  {requestAttachment.name}
                </Typography>
                <IconButton
                  size="small"
                  onClick={() => {
                    setRequestAttachment(null);
                    if (requestAttachmentInputRef.current) {
                      requestAttachmentInputRef.current.value = "";
                    }
                  }}
                  aria-label="ลบไฟล์"
                >
                  <Close fontSize="small" />
                </IconButton>
              </Box>
            ) : (
              <Button
                fullWidth
                variant="outlined"
                startIcon={<AttachFile />}
                onClick={() => requestAttachmentInputRef.current?.click()}
                sx={{
                  py: 1.25,
                  borderRadius: "12px",
                  borderColor:
                    withdrawalType === "fuel_withdraw"
                      ? "rgba(234,88,12,0.4)"
                      : "rgba(14,165,233,0.4)",
                  color: withdrawalType === "fuel_withdraw" ? "#ea580c" : "#0ea5e9",
                  "&:hover": {
                    borderColor: withdrawalType === "fuel_withdraw" ? "#ea580c" : "#0ea5e9",
                    bgcolor:
                      withdrawalType === "fuel_withdraw"
                        ? "rgba(234,88,12,0.06)"
                        : "rgba(14,165,233,0.06)",
                  },
                }}
              >
                เลือกไฟล์หลักฐาน
              </Button>
            )}
          </Box>
        )}

          </>
        )}

        {!isReserveWithdrawalType(withdrawalType) && (
        <TextField
          fullWidth
          label="หมายเหตุ (ถ้ามี)"
          value={notes}
          onChange={(e) => setNotes(e.target.value)}
          multiline
          rows={3}
          placeholder="กรอกหมายเหตุ"
          sx={{
            mb: 3,
            "& .MuiOutlinedInput-root": {
              borderRadius: "12px",
              bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
              "& fieldset": { borderColor: "rgba(44,165,141,0.3)" },
            },
          }}
        />
        )}

        <Button
          fullWidth
          variant="contained"
          onClick={handleSubmit}
          disabled={loading}
          sx={{
            py: 1.5,
            borderRadius: "12px",
            bgcolor: "#2ca58d",
            fontWeight: 700,
            fontSize: 16,
            "&:hover": { bgcolor: "#248f7a" },
          }}
        >
          {loading ? (
            <CircularProgress size={24} sx={{ color: "#fff" }} />
          ) : isReserveWithdrawalType(withdrawalType) ? (
            "บันทึกสำรองเบิกเงิน"
          ) : (
            "ยืนยันเบิกเงิน"
          )}
        </Button>

        <Button
          fullWidth
          variant="outlined"
          onClick={() => navigate(-1)}
          sx={{
            mt: 1.5,
            py: 1.5,
            borderRadius: "12px",
            borderColor: "rgba(44,165,141,0.5)",
            color: "#2ca58d",
            "&:hover": { borderColor: "#2ca58d", bgcolor: "rgba(44,165,141,0.08)" },
          }}
        >
          ยกเลิก
        </Button>
      </Box>
    </AppLayout>
  );
};

export default WithdrawMoneyForm;
