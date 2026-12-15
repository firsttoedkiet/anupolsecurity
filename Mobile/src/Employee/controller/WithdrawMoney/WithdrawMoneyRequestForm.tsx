import { useState, useEffect, useContext, useMemo, useCallback, useRef } from "react";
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
  | "rent_withdraw"
  | "mts_salary"
  | "fuel_withdraw"
  | "non_security_guard"
  | "reserve_general"
  | "reserve_fuel";

const isReserveWithdrawalType = (t: WithdrawalType): boolean =>
  t === "reserve_general" || t === "reserve_fuel";

const ATTACHMENT_WITHDRAWAL_TYPES = ["rent_withdraw", "fuel_withdraw"] as const;

const isAttachmentWithdrawalType = (t: WithdrawalType): boolean =>
  (ATTACHMENT_WITHDRAWAL_TYPES as readonly string[]).includes(t);

interface FormOptionUser {
  id: number;
  name: string;
}

const WithdrawMoneyRequestForm = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Post, PostForm } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);

  const [loading, setLoading] = useState(false);
  const [optionsLoading, setOptionsLoading] = useState(true);
  const [guards, setGuards] = useState<FormOptionUser[]>([]);
  const [staffNonGuard, setStaffNonGuard] = useState<FormOptionUser[]>([]);

  const [withdrawalType, setWithdrawalType] = useState<WithdrawalType>("normal");
  const [normalTier, setNormalTier] = useState<NormalTier | "">("");
  const [tierOptions, setTierOptions] = useState<NormalTierOption[]>(DEFAULT_NORMAL_TIER_OPTIONS);
  const [employeeId, setEmployeeId] = useState<number | "">("");
  const [withdrawDate, setWithdrawDate] = useState<Dayjs | null>(dayjs());
  const [amount, setAmount] = useState("");
  const [notes, setNotes] = useState("");
  const [requestAttachment, setRequestAttachment] = useState<File | null>(null);
  const requestAttachmentInputRef = useRef<HTMLInputElement>(null);
  const reserveFormRef = useRef<ReserveWithdrawFormHandle>(null);
  const [canCreateReserve, setCanCreateReserve] = useState(false);
  const [banks, setBanks] = useState<BankOption[]>([]);
  const [reserveRequesterUsers, setReserveRequesterUsers] = useState<ReserveRequesterUser[]>([]);

  const userPermissions: string[] = Array.isArray(auth?.user?.permissions) ? auth.user.permissions : [];
  const showReserveWithdrawOptions =
    canCreateReserve || userPermissions.includes("create reserve money");

  /** สอดคล้องกับฟอร์มรปภ. — ดึงจาก withdraw-money/allowed-dates เมื่อเลือกพนักงาน */
  const [datePickKind, setDatePickKind] = useState<"free" | "whitelist" | "blocked">("free");
  const [allowedYmdList, setAllowedYmdList] = useState<string[]>([]);
  const [profileHint, setProfileHint] = useState<string | null>(null);

  const isDark = theme.palette.mode === "dark";
  const labelColor = isDark ? "white" : "#0a2342";
  const secondaryColor = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  const needsAmount =
    withdrawalType === "normal" ||
    withdrawalType === "cash" ||
    withdrawalType === "rent_withdraw" ||
    withdrawalType === "mts_salary" ||
    withdrawalType === "fuel_withdraw" ||
    withdrawalType === "non_security_guard";

  const employeeList = useMemo(() => {
    if (withdrawalType === "non_security_guard") return staffNonGuard;
    return guards;
  }, [withdrawalType, guards, staffNonGuard]);

  const allowedYmdSet = useMemo(() => new Set(allowedYmdList), [allowedYmdList]);

  const selectedTierFullLabel = useMemo(() => {
    const o = tierOptions.find((x) => x.tier === normalTier);
    return o?.label?.trim() ?? "";
  }, [tierOptions, normalTier]);

  const syncFieldsFromAllowedDates = useCallback(
    (payload: {
      withdrawalTypeLocal: WithdrawalType;
      dates: string[] | null | undefined;
      today?: string | null;
      suggestedTier?: NormalTier | null;
      suggestedAmount?: number | null;
      profileHintLocal?: string | null;
      /** true เมื่อเปลี่ยนพนักงาน — ใช้ระดับจาก API แทนค่าค้างของคนก่อนหน้า */
      replaceTier?: boolean;
    }) => {
      const {
        withdrawalTypeLocal,
        dates: rawDates,
        today,
        suggestedTier,
        suggestedAmount,
        profileHintLocal,
        replaceTier,
      } = payload;

      if (withdrawalTypeLocal === "normal" && profileHintLocal) {
        setProfileHint(profileHintLocal);
      } else {
        setProfileHint(null);
      }

      if (withdrawalTypeLocal === "normal") {
        if (replaceTier) {
          setNormalTier((suggestedTier ?? "") as NormalTier | "");
        } else if (suggestedTier) {
          setNormalTier((prev) => (prev ? prev : suggestedTier));
        }
      }

      if (rawDates === null || rawDates === undefined) {
        setDatePickKind("free");
        setAllowedYmdList([]);
        setWithdrawDate((prev) => {
          const t = today ? dayjs(today) : dayjs();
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

      if (suggestedAmount != null && suggestedAmount !== undefined) {
        setAmount(String(suggestedAmount));
      } else if (withdrawalTypeLocal === "normal") {
        setAmount("");
      }
    },
    [],
  );

  useEffect(() => {
    let cancelled = false;
    (async () => {
      try {
        setOptionsLoading(true);
        const res = await Get("withdraw-money/form-options");
        if (cancelled) return;
        if (res?.data?.success && res?.data?.data?.mode === "select_employee") {
          setGuards(res.data.data.guards ?? []);
          setStaffNonGuard(res.data.data.staff_non_guard ?? []);
          const topts = res.data.data.normal_withdraw_tier_options;
          if (Array.isArray(topts) && topts.length > 0) {
            setTierOptions(topts as NormalTierOption[]);
          }
          setCanCreateReserve(!!res.data.data.can_create_reserve_money);
          const bankList = res.data.data.banks;
          if (Array.isArray(bankList)) {
            setBanks(bankList as BankOption[]);
          }
          const requesters = res.data.data.reserve_requester_users;
          if (Array.isArray(requesters)) {
            setReserveRequesterUsers(requesters as ReserveRequesterUser[]);
          }
        } else {
          AddAlert("ไม่สามารถโหลดรายชื่อพนักงานได้", "error");
          navigate(-1);
        }
      } catch {
        if (!cancelled) {
          AddAlert("ไม่สามารถโหลดข้อมูลฟอร์มได้", "error");
          navigate(-1);
        }
      } finally {
        if (!cancelled) setOptionsLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [Get, AddAlert, navigate]);

  useEffect(() => {
    setEmployeeId("");
    setNormalTier("");
    setAmount("");
    setDatePickKind("free");
    setAllowedYmdList([]);
    setProfileHint(null);
    setRequestAttachment(null);
    if (requestAttachmentInputRef.current) {
      requestAttachmentInputRef.current.value = "";
    }
  }, [withdrawalType]);

  /** อัปเดตเมื่อดึง allowed-dates สำเร็จ — ใช้แยกว่าเป็นการเปลี่ยนพนักงานจริงหรือแค่เปลี่ยนระดับ */
  const prevResolvedEmployeeRef = useRef<number | null>(null);

  /** หลังเลือกพนักงาน: ดึงระดับแนะนำ / จำนวนเงิน / วันที่เลือกได้ — เฉพาะเบิกแบบ normal และยกเว้น รปภ. */
  useEffect(() => {
    let cancelled = false;
    if (
      isReserveWithdrawalType(withdrawalType) ||
      employeeId === "" ||
      (withdrawalType !== "normal" && withdrawalType !== "non_security_guard")
    ) {
      prevResolvedEmployeeRef.current = null;
      setDatePickKind("free");
      setAllowedYmdList([]);
      setProfileHint(null);
      return () => {
        cancelled = true;
      };
    }

    const empIdNum = typeof employeeId === "number" ? employeeId : Number(employeeId);
    const switchedEmployee =
      prevResolvedEmployeeRef.current === null || prevResolvedEmployeeRef.current !== empIdNum;

    const qs = new URLSearchParams();
    qs.set("withdrawal_type", withdrawalType);
    qs.set("guard_id", String(empIdNum));
    if (withdrawalType === "normal") {
      if (!switchedEmployee && normalTier) {
        qs.set("tier", normalTier);
      }
    }

    Get(`withdraw-money/allowed-dates?${qs.toString()}`)
      .then((res) => {
        if (cancelled) return;
        const p = res?.data as {
          success?: boolean;
          dates?: string[] | null;
          suggested_tier?: NormalTier | null;
          suggested_amount?: number | null;
          today?: string;
          profile_hint?: string | null;
        };
        if (!p?.success) {
          return;
        }
        prevResolvedEmployeeRef.current = empIdNum;
        syncFieldsFromAllowedDates({
          withdrawalTypeLocal: withdrawalType,
          dates: p.dates,
          today: p.today,
          suggestedTier: p.suggested_tier ?? null,
          suggestedAmount: p.suggested_amount ?? null,
          profileHintLocal: withdrawalType === "normal" ? (p.profile_hint ?? null) : null,
          replaceTier: switchedEmployee,
        });
      })
      .catch(() => {});

    return () => {
      cancelled = true;
    };
  }, [Get, employeeId, withdrawalType, normalTier, syncFieldsFromAllowedDates]);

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
          navigate("/withdraw-money-management");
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

    if (
      (withdrawalType === "normal" || withdrawalType === "non_security_guard") &&
      datePickKind === "blocked"
    ) {
      AddAlert(
        profileHint ||
          "ไม่มีวันที่ให้เลือกตามเงื่อนไข — ตรวจสอบระดับพนักงานหรือวันเข้างานของพนักงานในระบบ",
        "error",
      );
      return;
    }
    if (!withdrawDate) {
      AddAlert("กรุณาเลือกวันที่เบิก", "error");
      return;
    }
    if (employeeId === "") {
      AddAlert("กรุณาเลือกพนักงาน", "error");
      return;
    }

    if (needsAmount) {
      const amt = parseFloat(amount);
      if (isNaN(amt) || amt <= 0) {
        AddAlert("กรุณาระบุจำนวนเงินที่ต้องการเบิก", "error");
        return;
      }
      if (withdrawalType === "normal") {
        const tierErr = validateNormalTierAmount(normalTier, amt);
        if (tierErr) {
          AddAlert(tierErr, "error");
          return;
        }
      }
    }
    if (withdrawalType === "normal" && !normalTier) {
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
        fd.append("guard_id", String(employeeId));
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
          guard_id: employeeId,
          notes: notes.trim() || undefined,
        };
        if (needsAmount) {
          payload.amount = parseFloat(amount);
        }
        if (withdrawalType === "normal") {
          payload.tier = normalTier;
        }
        res = await Post("withdraw-money", payload);
      }
      if (res?.data?.success) {
        AddAlert(res.data.message || "เบิกเงินสำเร็จ รอการอนุมัติ", "success");
        navigate("/withdraw-money-management");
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

  const amtNum = parseFloat(amount);
  const amountOk = !needsAmount || (!isNaN(amtNum) && amtNum > 0);

  const dateBlockedForEmployee =
    (withdrawalType === "normal" || withdrawalType === "non_security_guard") && datePickKind === "blocked";

  const submitDisabled = isReserveWithdrawalType(withdrawalType)
    ? loading || optionsLoading
    : loading ||
      optionsLoading ||
      employeeId === "" ||
      !amountOk ||
      dateBlockedForEmployee ||
      (withdrawalType === "normal" && !normalTier) ||
      (isAttachmentWithdrawalType(withdrawalType) && !requestAttachment);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSetting={true}
      showBottomNav={true}
      title="ยื่นคำขอเบิกเงิน"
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
              ยื่นคำขอเบิกเงิน
            </Typography>
            <Typography sx={{ fontSize: 13, color: secondaryColor }}>เลือกพนักงานและประเภทการเบิก</Typography>
          </Box>
        </Box>

        {optionsLoading ? (
          <Box sx={{ py: 6, textAlign: "center" }}>
            <CircularProgress sx={{ color: "#2ca58d" }} />
          </Box>
        ) : (
          <>
            <FormControl fullWidth sx={{ mb: 2 }}>
              <InputLabel id="wm-type-label">ประเภทการเบิก</InputLabel>
              <Select
                labelId="wm-type-label"
                value={withdrawalType}
                label="ประเภทการเบิก"
                onChange={(e) => setWithdrawalType(e.target.value as WithdrawalType)}
                sx={{
                  borderRadius: "12px",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
                  "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
                }}
              >
                <MenuItem value="normal">เบิกเงิน (หักเงินเดือน / รปภ.)</MenuItem>
                <MenuItem value="cash">เบิกเงินสด</MenuItem>
                <MenuItem value="rent_withdraw">เบิกค่าห้องเช่า</MenuItem>
                <MenuItem value="fuel_withdraw">เบิกค่าน้ำมัน</MenuItem>
                <MenuItem value="non_security_guard">เบิกเงิน ยกเว้น security guard</MenuItem>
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
                requesterUsers={reserveRequesterUsers}
              />
            ) : (
              <>
            <FormControl fullWidth sx={{ mb: 2 }}>
              <InputLabel id="wm-emp-label">
                {withdrawalType === "non_security_guard" ? "พนักงาน (ยกเว้น รปภ.)" : "พนักงาน (รปภ.)"}
              </InputLabel>
              <Select
                labelId="wm-emp-label"
                value={employeeId === "" ? "" : employeeId}
                label={withdrawalType === "non_security_guard" ? "พนักงาน (ยกเว้น รปภ.)" : "พนักงาน (รปภ.)"}
                onChange={(e) => setEmployeeId(e.target.value === "" ? "" : Number(e.target.value))}
                sx={{
                  borderRadius: "12px",
                  bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#fff",
                  "& .MuiOutlinedInput-notchedOutline": { borderColor: "rgba(44,165,141,0.3)" },
                }}
              >
                <MenuItem value="">
                  <em>เลือกพนักงาน</em>
                </MenuItem>
                {employeeList.map((u) => (
                  <MenuItem key={u.id} value={u.id}>
                    {u.name}
                  </MenuItem>
                ))}
              </Select>
            </FormControl>

            {withdrawalType === "normal" && (
              <FormControl fullWidth sx={{ mb: 2 }}>
                <InputLabel id="wm-tier-label-emp">ระดับพนักงาน</InputLabel>
                <Select
                  labelId="wm-tier-label-emp"
                  value={normalTier}
                  label="ระดับพนักงาน"
                  onChange={(e) => setNormalTier(e.target.value as NormalTier | "")}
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
                      <Typography variant="body2" sx={{ fontWeight: 600 }}>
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
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "flex-start",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(59,130,246,0.08)" : "rgba(59,130,246,0.05)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(59,130,246,0.2)" : "rgba(59,130,246,0.15)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#3b82f6", flexShrink: 0 }} />
                <Typography
                  sx={{
                    fontSize: 13,
                    color: secondaryColor,
                    flex: 1,
                    minWidth: 0,
                    whiteSpace: "normal",
                    wordBreak: "break-word",
                    lineHeight: 1.45,
                  }}
                >
                  {employeeId === ""
                    ? "เลือกพนักงานก่อน — ระบบจะแนะนำระดับ เติมยอด และจำกัดวันที่ตามกติกา"
                    : "แนะนำระดับและยอดตามเพดา — แก้ได้ · แตะช่องระดับเพื่อดูเงื่อนไขเต็ม"}
                  {employeeId !== "" && (
                    <>
                      <br />
                      <span style={{ opacity: 0.9 }}>
                        วันเข้างานในระบบถูกใช้เป็น ค.ศ. ในการคิดเพดาน — ถ้าเคยกรอกเป็นปี พ.ศ. ระบบจะแปลงให้อัตโนมัติ
                      </span>
                    </>
                  )}
                </Typography>
              </Box>
            )}

            {withdrawalType === "normal" && normalTier === "under_2_months" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "flex-start",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(44,165,141,0.1)" : "rgba(44,165,141,0.06)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(44,165,141,0.25)" : "rgba(44,165,141,0.18)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#2ca58d", flexShrink: 0 }} />
                <Typography
                  sx={{
                    fontSize: 13,
                    color: secondaryColor,
                    flex: 1,
                    minWidth: 0,
                    whiteSpace: "normal",
                    wordBreak: "break-word",
                    lineHeight: 1.45,
                  }}
                >
                  {UNDER_2_MONTHS_RULES_TEXT}
                </Typography>
              </Box>
            )}

            {withdrawalType === "normal" && employeeId !== "" && datePickKind === "blocked" && (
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
                    "ไม่มีวันที่ให้เลือกตามเงื่อนไข — ตรวจสอบระดับพนักงานหรือวันเข้างานของพนักงานในระบบ"}
                </Typography>
              </Box>
            )}

            {withdrawalType === "non_security_guard" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "flex-start",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(124,58,237,0.08)" : "rgba(124,58,237,0.05)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(124,58,237,0.2)" : "rgba(124,58,237,0.15)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#7c3aed", flexShrink: 0 }} />
                <Typography
                  sx={{
                    fontSize: 13,
                    color: secondaryColor,
                    flex: 1,
                    minWidth: 0,
                    whiteSpace: "normal",
                    wordBreak: "break-word",
                    lineHeight: 1.45,
                  }}
                >
                  พนักงานที่ไม่ใช่ รปภ. — เลือกพนักงานแล้วระบบเติมยอดและวันที่ตามกติกา
                </Typography>
              </Box>
            )}

            {withdrawalType === "cash" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "center",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(100,116,139,0.1)" : "rgba(100,116,139,0.06)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(100,116,139,0.2)" : "rgba(100,116,139,0.15)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: isDark ? "#94a3b8" : "#64748b" }} />
                <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                  เบิกเงินสด — กรอกจำนวนเงินที่ต้องการเบิก
                </Typography>
              </Box>
            )}

            {withdrawalType === "rent_withdraw" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "center",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(14,165,233,0.1)" : "rgba(14,165,233,0.06)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(14,165,233,0.22)" : "rgba(14,165,233,0.18)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#0ea5e9" }} />
                <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                  เบิกค่าห้องเช่า — กรอกจำนวนเงินและแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)
                </Typography>
              </Box>
            )}

            {withdrawalType === "mts_salary" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "center",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(245,158,11,0.1)" : "rgba(245,158,11,0.06)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(245,158,11,0.22)" : "rgba(245,158,11,0.18)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#d97706" }} />
                <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                  เงินเบิกเงินเดือน มทส. — กรอกจำนวนเงินที่ต้องการเบิก
                </Typography>
              </Box>
            )}

            {withdrawalType === "fuel_withdraw" && (
              <Box
                sx={{
                  mb: 2,
                  p: 2,
                  borderRadius: "16px",
                  display: "flex",
                  alignItems: "center",
                  gap: 1.5,
                  bgcolor: isDark ? "rgba(234,88,12,0.1)" : "rgba(234,88,12,0.06)",
                  border: "1px solid",
                  borderColor: isDark ? "rgba(234,88,12,0.22)" : "rgba(234,88,12,0.18)",
                }}
              >
                <InfoOutlined sx={{ fontSize: 22, color: "#ea580c" }} />
                <Typography sx={{ fontSize: 14, color: labelColor, fontWeight: 500 }}>
                  เบิกค่าน้ำมัน — กรอกจำนวนเงินและแนบหลักฐานการขอเบิก (PDF/JPG/PNG ไม่เกิน 5MB)
                </Typography>
              </Box>
            )}

            <MobileDatePicker
              label="วันที่เบิก"
              value={withdrawDate}
              onChange={(v) => setWithdrawDate(v)}
              minDate={
                withdrawalType === "normal" || withdrawalType === "non_security_guard"
                  ? datePickKind === "free"
                    ? dayjs().startOf("day")
                    : undefined
                  : undefined
              }
              shouldDisableDate={(d) => {
                if (!d) return true;
                if (withdrawalType !== "normal" && withdrawalType !== "non_security_guard") {
                  return false;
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
                  disabled:
                    (withdrawalType === "normal" || withdrawalType === "non_security_guard") &&
                    datePickKind === "blocked",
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
                    ? "ระบบเติมให้อัตโนมัติ — แก้ได้"
                    : "กรอกจำนวนเงิน"
                }
                inputProps={{ step: 0.01, min: 0.01 }}
                InputProps={{
                  startAdornment: <InputAdornment position="start">฿</InputAdornment>,
                }}
                helperText={
                  withdrawalType === "normal"
                    ? normalTierAmountHelperText(normalTier) ?? "ตามเพดาของระดับ — แก้ได้"
                    : withdrawalType === "non_security_guard"
                      ? "2,000 บาท/ครั้ง — แก้ได้เมื่อจำเป็น"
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
              disabled={submitDisabled}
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
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default WithdrawMoneyRequestForm;
