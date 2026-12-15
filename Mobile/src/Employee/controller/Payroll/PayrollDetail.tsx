import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  CircularProgress,
  useTheme,
  Divider,
  Fade,
  Grow,
  Button,
} from "@mui/material";
import {
  PersonOutline,
  ReceiptLong,
  Schedule,
  TrendingUp,
  TrendingDown,
  WorkOutline,
  EmailOutlined,
  PhoneOutlined,
  LocationOnOutlined,
  DateRange,
  AccessTime,
  MonetizationOnOutlined,
  AttachMoney,
  CheckCircleOutline,
  PendingOutlined,
  EditOutlined,
} from "@mui/icons-material";
import { useNavigate, useParams } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import PayrollSlipEditForm, { slipFieldsFromApi } from "./PayrollSlipEditForm";

const PayrollDetail = () => {
  const { id } = useParams<{ id: string }>();
  const navigate = useNavigate();
  const theme = useTheme();
  const { Get, Put } = useContext(HttpContext);
  const { AddAlert, auth } = useContext(MainContext);
  const canChangeStatus = auth?.role === "owner" || auth?.role === "manager";

  const [loading, setLoading] = useState(true);
  const [detail, setDetail] = useState<any>(null);
  const [statusUpdating, setStatusUpdating] = useState(false);
  const [showSlipEdit, setShowSlipEdit] = useState(false);

  const loadDetail = async (showLoader = true) => {
    if (!id) return;
    try {
      if (showLoader) setLoading(true);
      const res = await Get(`payroll/manager/${id}`);
      if (res.data.success) {
        setDetail(res.data.data);
      } else {
        AddAlert("ไม่พบข้อมูล", "error");
        navigate("/payroll-management");
      }
    } catch {
      AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      navigate("/payroll-management");
    } finally {
      if (showLoader) setLoading(false);
    }
  };

  useEffect(() => {
    loadDetail();
  }, [id]);

  const handleStatusChange = async (newStatus: "Paid" | "Unpaid") => {
    if (!id || !canChangeStatus || statusUpdating) return;
    try {
      setStatusUpdating(true);
      const res = await Put(`payroll/manager/${id}/status`, { status: newStatus });
      if (res.data.success) {
        setDetail((prev: any) =>
          prev
            ? {
                ...prev,
                status: newStatus,
                status_label: newStatus === "Paid" ? "จ่ายแล้ว" : "ยังไม่จ่าย",
              }
            : null
        );
        AddAlert(res.data.message || "เปลี่ยนสถานะเรียบร้อยแล้ว", "success");
      } else {
        AddAlert(res.data.message || "ไม่สามารถเปลี่ยนสถานะได้", "error");
      }
    } catch (err: any) {
      AddAlert(err?.response?.data?.message || "เกิดข้อผิดพลาดในการเปลี่ยนสถานะ", "error");
    } finally {
      setStatusUpdating(false);
    }
  };

  const isDarkLoading = theme.palette.mode === "dark";
  const secondaryColorLoading = isDarkLoading ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";

  if (loading) {
    return (
      <AppLayout showLogo={false} showHeader={true} showBackButton={true} onBackClick={() => navigate(-1)} title="สลิปเงินเดือน" containerSx={{ backgroundColor: isDarkLoading ? "#10221e" : "#f6f8f8" }}>
        <Box sx={{ display: "flex", flexDirection: "column", justifyContent: "center", alignItems: "center", minHeight: 320, gap: 2 }}>
          <CircularProgress size={44} sx={{ color: "#2ca58d" }} thickness={3.6} />
          <Typography sx={{ fontSize: 14, color: secondaryColorLoading, fontWeight: 500 }}>กำลังโหลดสลิปเงินเดือน...</Typography>
        </Box>
      </AppLayout>
    );
  }

  if (!detail) return null;

  const isDark = theme.palette.mode === "dark";
  const textSecondary = isDark ? "rgba(255,255,255,0.75)" : "rgba(10,35,66,0.75)";
  const textPrimary = isDark ? "white" : "#0a2342";

  const statusCfg =
    detail.status === "Paid"
      ? { label: "ชำระแล้ว", bg: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)", color: "#2ca58d", dot: "#2ca58d" }
      : detail.status === "Unpaid"
        ? { label: "รอชำระ", bg: isDark ? "rgba(245,158,11,0.15)" : "#fef3c7", color: "#d97706", dot: "#f59e0b" }
        : { label: detail.status, bg: isDark ? "rgba(148,163,184,0.15)" : "#f1f5f9", color: textSecondary, dot: "#94a3b8" };

  const hasOtOrLateOrDeductions =
    (detail.total_ot_minutes ?? 0) > 0 ||
    (detail.total_late_fine ?? 0) > 0 ||
    (detail.withdraw_deductions?.length ?? 0) > 0 ||
    (detail.accept_the_debt_deductions?.length ?? 0) > 0 ||
    (detail.stock_requisition_deductions?.length ?? 0) > 0 ||
    (detail.withheld_tax ?? 0) > 0 ||
    (detail.social_security ?? 0) > 0;

  const formatCurrency = (v: any): string => {
    if (v == null || v === "") return "0.00";
    const num = typeof v === "number" ? v : parseFloat(String(v).replace(/[^\d.-]/g, ""));
    return isNaN(num) ? "0.00" : num.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  };

  const formatAmtDash = (v: number | null | undefined, isDayUnit?: boolean): string => {
    if (v == null || v === undefined || (typeof v === "number" && Math.abs(v) < 0.00001)) return "—";
    if (isDayUnit) return Number(v).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    return `฿${formatCurrency(v)}`;
  };

  const thaiSlip = detail.thai_slip as
    | {
        period: { start_date: string | null; end_date: string | null; month_year_label: string; payment_date: string | null };
        employee: {
          name?: string | null;
          position?: string | null;
          work_unit?: string | null;
          employee_id?: string | null;
          pay_per_day?: number;
          ot_pay_per_day?: number;
          pay_per_hour?: number | null;
          ot_rate_per_hour?: number | null;
          bank_name?: string | null;
          bank_account_number?: string | null;
        };
        slip_fields?: Record<string, unknown>;
        income_rows: Array<{ label: string; amount: number | null; raw?: number | null; is_day_count?: boolean }>;
        deduction_rows: Array<{
          label: string;
          amount: number | null;
          lines?: Array<Record<string, unknown>>;
        }>;
        summary: { sum_income: number | null; sum_deduction: number | null; net_salary: number };
        ytd: { income: number | null; tax: number | null; social_security: number | null; provident_fund: number | null };
        footer_note?: string;
      }
    | null
    | undefined;

  /** รปภ. 720 นาที/แรง · พนักงาน/ตรวจ (user) 480 นาที/แรง */
  const minutesPerRang = detail.payroll_kind === "user" ? 480 : 720;
  const formatRang = (minutes: number) =>
    `${(Number(minutes) / minutesPerRang).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })} แรง`;

  const SectionCard = ({ children, sx = {} }: { children: React.ReactNode; sx?: any }) => (
    <Box
      sx={{
        p: 2.5,
        borderRadius: "16px",
        bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
        border: "1px solid",
        borderColor: "rgba(44,165,141,0.2)",
        boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
        ...sx,
      }}
    >
      {children}
    </Box>
  );

  const Row = ({ label, value, valueColor, icon }: { label: string; value: string | null | undefined; valueColor?: string; icon?: React.ReactNode }) => (
    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)", "&:last-child": { borderBottom: "none", pb: 0 } }}>
      <Box sx={{ display: "flex", alignItems: "center", gap: 1.2 }}>
        {icon && <Box sx={{ display: "flex", color: textSecondary }}>{icon}</Box>}
        <Typography sx={{ fontSize: 13.5, color: textSecondary, fontWeight: 500 }}>{label}</Typography>
      </Box>
      <Typography sx={{ fontSize: 14, fontWeight: 600, color: valueColor || textPrimary }}>{value || "-"}</Typography>
    </Box>
  );

  const SectionHeader = ({ icon, title, color }: { icon: React.ReactNode; title: string; color: string }) => (
    <Box sx={{ display: "flex", alignItems: "center", gap: 1.5, mb: 2 }}>
      <Box sx={{ width: 36, height: 36, borderRadius: "10px", bgcolor: color === "#2ca58d" ? "rgba(44,165,141,0.2)" : (isDark ? `${color}25` : `${color}15`), display: "flex", alignItems: "center", justifyContent: "center", color }}>{icon}</Box>
      <Typography sx={{ fontWeight: 700, fontSize: 15, color: textPrimary }}>{title}</Typography>
    </Box>
  );

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBottomNav={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      title="สลิปเงินเดือน"
      containerSx={{ backgroundColor: isDark ? "#10221e" : "#f6f8f8" }}
      contentSx={{
        pt: 0,
        px: 0,
        pb: 14,
        overflowY: "auto",
        minHeight: "100%",
      }}
    >
      <Fade in={true} timeout={600}>
        <Box>
          <Box sx={{ px: 2, pt: 2, pb: 3, background: isDark ? "linear-gradient(180deg, rgba(16,34,30,1) 0%, transparent 100%)" : "linear-gradient(180deg, #ffffff 0%, #f6f8f8 100%)" }}>
            <Box
              sx={{
                p: { xs: 3, sm: 4 },
                borderRadius: "16px",
                background: isDark ? "linear-gradient(135deg, rgba(44,165,141,0.3) 0%, rgba(10,35,66,0.6) 100%)" : "linear-gradient(135deg, #2ca58d 0%, #248f7a 100%)",
                border: "1px solid rgba(44,165,141,0.2)",
                boxShadow: isDark ? "0 10px 30px rgba(44,165,141,0.15)" : "0 12px 30px rgba(44,165,141,0.25)",
                textAlign: "center",
                position: "relative",
                overflow: "hidden",
              }}
            >
              <Box sx={{ position: "absolute", top: -30, right: -20, width: 100, height: 100, borderRadius: "50%", background: "rgba(255,255,255,0.1)", filter: "blur(4px)" }} />
              <Box sx={{ position: "absolute", bottom: -40, left: -20, width: 120, height: 120, borderRadius: "50%", background: "rgba(255,255,255,0.05)", filter: "blur(4px)" }} />
              <Box sx={{ position: "absolute", top: 16, right: 16, px: 1.5, py: 0.5, borderRadius: 3, bgcolor: isDark ? "rgba(0,0,0,0.3)" : "rgba(255,255,255,0.9)", display: "flex", alignItems: "center", gap: 0.8, backdropFilter: "blur(4px)" }}>
                <Box sx={{ width: 6, height: 6, borderRadius: "50%", bgcolor: statusCfg.dot, boxShadow: `0 0 6px ${statusCfg.dot}` }} />
                <Typography sx={{ fontSize: 12, fontWeight: 700, color: isDark ? "#fff" : statusCfg.color }}>{detail.status_label || statusCfg.label}</Typography>
              </Box>
              <Typography sx={{ fontSize: 13, color: isDark ? "rgba(255,255,255,0.8)" : "rgba(255,255,255,0.9)", fontWeight: 500, mb: 0.5, mt: 1 }}>เงินเดือนสุทธิ</Typography>
              <Typography sx={{ fontWeight: 800, fontSize: 40, color: "#fff", letterSpacing: "-0.02em", lineHeight: 1.1, textShadow: "0 2px 10px rgba(0,0,0,0.1)", mb: 1 }}>
                <Typography component="span" sx={{ fontSize: 24, fontWeight: 600, mr: 0.5, opacity: 0.9 }}>฿</Typography>
                {Number(detail.total_salary).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })}
              </Typography>
            </Box>
          </Box>

          {canChangeStatus && (
            <Box sx={{ px: 2, pt: 2, pb: 1 }}>
              <Grow in={true} timeout={650}>
                <Box
                  sx={{
                    p: 2,
                    borderRadius: "12px",
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                    display: "flex",
                    flexDirection: "column",
                    gap: 1.5,
                  }}
                >
                  <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                    <Typography sx={{ fontSize: 13, fontWeight: 600, color: textSecondary }}>
                      เปลี่ยนสถานะ
                    </Typography>
                    {statusUpdating && (
                      <CircularProgress size={14} sx={{ color: "#2ca58d" }} />
                    )}
                  </Box>
                  <Box sx={{ display: "flex", gap: 1.5, flexWrap: "wrap" }}>
                    <Button
                      size="small"
                      variant={detail.status === "Paid" ? "contained" : "outlined"}
                      startIcon={statusUpdating ? null : <CheckCircleOutline sx={{ fontSize: 18 }} />}
                      disabled={statusUpdating}
                      onClick={() => handleStatusChange("Paid")}
                      sx={{
                        borderRadius: 2,
                        fontWeight: 600,
                        fontSize: 13,
                        textTransform: "none",
                        ...(detail.status === "Paid"
                          ? { bgcolor: "#2ca58d", "&:hover": { bgcolor: "#248f7a" } }
                          : { borderColor: "#2ca58d", color: "#2ca58d", "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" } }),
                      }}
                    >
                      ชำระแล้ว
                    </Button>
                    <Button
                      size="small"
                      variant={detail.status === "Unpaid" ? "contained" : "outlined"}
                      startIcon={statusUpdating ? null : <PendingOutlined sx={{ fontSize: 18 }} />}
                      disabled={statusUpdating}
                      onClick={() => handleStatusChange("Unpaid")}
                      sx={{
                        borderRadius: 2,
                        fontWeight: 600,
                        fontSize: 13,
                        textTransform: "none",
                        ...(detail.status === "Unpaid"
                          ? { bgcolor: "#f59e0b", "&:hover": { bgcolor: "#d97706" } }
                          : { borderColor: "#f59e0b", color: "#d97706", "&:hover": { borderColor: "#d97706", bgcolor: "rgba(245,158,11,0.08)" } }),
                      }}
                    >
                      รอชำระ
                    </Button>
                  </Box>
                </Box>
              </Grow>
            </Box>
          )}

          <Box sx={{ px: 2, display: "flex", flexDirection: "column", gap: 2 }}>
            {detail.payroll_kind === "user" && canChangeStatus && thaiSlip && (
              <Grow in={true} timeout={520}>
                <Box>
                  {showSlipEdit ? (
                    <PayrollSlipEditForm
                      payrollId={id!}
                      initialFields={slipFieldsFromApi(thaiSlip.slip_fields)}
                      onSaved={() => {
                        setShowSlipEdit(false);
                        loadDetail(false);
                      }}
                      onCancel={() => setShowSlipEdit(false)}
                    />
                  ) : (
                    <Button
                      fullWidth
                      variant="outlined"
                      startIcon={<EditOutlined />}
                      onClick={() => setShowSlipEdit(true)}
                      sx={{
                        borderRadius: 2,
                        borderColor: "#2ca58d",
                        color: "#2ca58d",
                        fontWeight: 600,
                        textTransform: "none",
                        py: 1.25,
                        "&:hover": { borderColor: "#248f7a", bgcolor: "rgba(44,165,141,0.08)" },
                      }}
                    >
                      แก้ไขรายการรับ/หักบนสลิป
                    </Button>
                  )}
                </Box>
              </Grow>
            )}

            {thaiSlip && (
              <Grow in={true} timeout={550}>
                <Box>
                  <SectionCard>
                    <SectionHeader
                      icon={<ReceiptLong sx={{ fontSize: 20 }} />}
                      title={detail.payroll_kind === "user" ? "สลิปเงินเดือนพนักงาน" : "สลิปเงินเดือน รปภ."}
                      color="#2ca58d"
                    />
                    <Typography sx={{ fontSize: 12.5, color: textSecondary, mb: 1.5, lineHeight: 1.5 }}>
                      งวด {thaiSlip.period.start_date} – {thaiSlip.period.end_date}
                      {" · "}เดือน/ปี {thaiSlip.period.month_year_label}
                      {thaiSlip.period.payment_date ? (
                        <>
                          {" · "}วันที่จ่าย {thaiSlip.period.payment_date}
                        </>
                      ) : null}
                    </Typography>
                    <Divider sx={{ borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)", my: 1.5 }} />
                    <Typography sx={{ fontWeight: 700, fontSize: 13, color: textPrimary, mb: 1 }}>ข้อมูลพนักงาน</Typography>
                    <Row label="ชื่อ-นามสกุล" value={thaiSlip.employee.name || "—"} />
                    <Row label="ตำแหน่ง" value={thaiSlip.employee.position || "—"} />
                    <Row label="ประจำหน่วยงาน" value={thaiSlip.employee.work_unit || "—"} />
                    <Row label="รหัสพนักงาน" value={thaiSlip.employee.employee_id || "—"} />
                    {detail.payroll_kind === "user" ? (
                      <>
                        <Row
                          label="ค่าแรง / ชม."
                          value={
                            thaiSlip.employee.pay_per_hour != null && thaiSlip.employee.pay_per_hour > 0
                              ? `${formatCurrency(thaiSlip.employee.pay_per_hour)} ชม.`
                              : "—"
                          }
                        />
                        <Row
                          label="โอที / ชม."
                          value={
                            thaiSlip.employee.ot_rate_per_hour != null && thaiSlip.employee.ot_rate_per_hour > 0
                              ? `${formatCurrency(thaiSlip.employee.ot_rate_per_hour)} ชม.`
                              : "—"
                          }
                        />
                      </>
                    ) : (
                      <>
                        <Row
                          label="ค่าแรง / วัน"
                          value={
                            thaiSlip.employee.pay_per_day != null && thaiSlip.employee.pay_per_day > 0
                              ? `${formatCurrency(thaiSlip.employee.pay_per_day)} วัน`
                              : "—"
                          }
                        />
                        <Row
                          label="โอที / วัน"
                          value={
                            thaiSlip.employee.ot_pay_per_day != null && thaiSlip.employee.ot_pay_per_day > 0
                              ? `${formatCurrency(thaiSlip.employee.ot_pay_per_day)} วัน`
                              : "—"
                          }
                        />
                      </>
                    )}
                    <Row
                      label="ธนาคาร / เลขบัญชี"
                      value={
                        [thaiSlip.employee.bank_name, thaiSlip.employee.bank_account_number].filter(Boolean).join(" · ") || "—"
                      }
                    />

                    <Typography sx={{ fontWeight: 700, fontSize: 13, color: "#2ca58d", mt: 2, mb: 1 }}>รายได้</Typography>
                    {thaiSlip.income_rows.map((row, idx) => (
                      <Box key={`inc-${idx}`} sx={{ py: 1, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.12)" }}>
                        <Box sx={{ display: "flex", justifyContent: "space-between", gap: 1, alignItems: "flex-start" }}>
                          <Typography sx={{ fontSize: 13, color: textSecondary, fontWeight: 500, flex: 1 }}>{row.label}</Typography>
                          <Typography
                            sx={{
                              fontSize: 13,
                              fontWeight: 700,
                              color: row.amount != null && row.amount > 0 ? "#2ca58d" : textPrimary,
                              flexShrink: 0,
                            }}
                          >
                            {formatAmtDash(row.amount, !!row.is_day_count)}
                          </Typography>
                        </Box>
                      </Box>
                    ))}

                    <Typography sx={{ fontWeight: 700, fontSize: 13, color: "#dc2626", mt: 2, mb: 1 }}>รายการหัก</Typography>
                    {thaiSlip.deduction_rows.map((row, idx) => (
                      <Box key={`ded-${idx}`} sx={{ py: 1, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.12)" }}>
                        <Box sx={{ display: "flex", justifyContent: "space-between", gap: 1, alignItems: "flex-start" }}>
                          <Box sx={{ flex: 1 }}>
                            <Typography sx={{ fontSize: 13, color: textSecondary, fontWeight: 500 }}>{row.label}</Typography>
                            {Array.isArray(row.lines) && row.lines.length > 0 && (
                              <Box sx={{ pl: 1, mt: 0.75, borderLeft: "2px solid rgba(44,165,141,0.25)" }}>
                                {row.lines.map((ln: any, li: number) => (
                                  <Typography key={li} sx={{ fontSize: 11.5, color: textSecondary, display: "block" }}>
                                    {ln.date != null && String(ln.date)}
                                    {ln.type_label != null && ln.date != null ? " · " : ""}
                                    {ln.type_label != null && String(ln.type_label)}
                                    {ln.document_no != null ? `${ln.document_no} · ` : ""}
                                    {ln.requisition_no != null ? `${ln.requisition_no} · ` : ""}
                                    {ln.amount != null ? `฿${formatCurrency(ln.amount)}` : ""}
                                  </Typography>
                                ))}
                              </Box>
                            )}
                          </Box>
                          <Typography
                            sx={{
                              fontSize: 13,
                              fontWeight: 700,
                              color: row.amount != null && row.amount > 0 ? "#dc2626" : textPrimary,
                              flexShrink: 0,
                            }}
                          >
                            {formatAmtDash(row.amount)}
                          </Typography>
                        </Box>
                      </Box>
                    ))}

                    <Divider sx={{ borderStyle: "dashed", my: 2, borderColor: "rgba(44,165,141,0.25)" }} />
                    <Row label="รวมรายได้" value={formatAmtDash(thaiSlip.summary.sum_income)} valueColor="#2ca58d" />
                    <Row label="รวมรายการหัก" value={formatAmtDash(thaiSlip.summary.sum_deduction)} valueColor="#dc2626" />
                    <Row label="เงินได้สุทธิ (Net)" value={`฿${formatCurrency(thaiSlip.summary.net_salary)}`} valueColor="#2ca58d" />

                    <Typography sx={{ fontWeight: 700, fontSize: 13, color: textPrimary, mt: 2, mb: 1 }}>ยอดสะสม (YTD)</Typography>
                    <Row label="เงินได้สะสม" value={formatAmtDash(thaiSlip.ytd.income)} />
                    <Row label="ภาษีสะสม" value={formatAmtDash(thaiSlip.ytd.tax)} />
                    <Row label="ประกันสังคมสะสม" value={formatAmtDash(thaiSlip.ytd.social_security)} />
                    <Row label="กองทุนสำรองเลี้ยงชีพสะสม" value={formatAmtDash(thaiSlip.ytd.provident_fund)} />

                    {thaiSlip.footer_note ? (
                      <Typography sx={{ fontSize: 11.5, color: textSecondary, mt: 2, lineHeight: 1.45 }}>{thaiSlip.footer_note}</Typography>
                    ) : null}
                  </SectionCard>
                </Box>
              </Grow>
            )}

            {!thaiSlip && (
              <>
            <Grow in={true} timeout={700}>
              <Box>
                <SectionCard>
                  <SectionHeader icon={<ReceiptLong sx={{ fontSize: 20 }} />} title="ข้อมูลเอกสาร" color="#2ca58d" />
                  <Row icon={<WorkOutline sx={{ fontSize: 18 }} />} label="บริษัท" value={detail.company_name} valueColor="#2ca58d" />
                  <Row icon={<ReceiptLong sx={{ fontSize: 18 }} />} label="เลขที่สลิป" value={detail.payroll_no} />
                  <Row icon={<DateRange sx={{ fontSize: 18 }} />} label="รอบการจ่าย" value={detail.start_date && detail.end_date ? `${detail.start_date} ถึง ${detail.end_date}` : null} />
                  <Row icon={<AccessTime sx={{ fontSize: 18 }} />} label="วันที่ออกเอกสาร" value={detail.created_at} />
                </SectionCard>
              </Box>
            </Grow>

            <Grow in={true} timeout={900}>
              <Box>
                <SectionCard>
                  <SectionHeader icon={<PersonOutline sx={{ fontSize: 20 }} />} title="ข้อมูลพนักงาน" color="#2ca58d" />
                  <Row icon={<PersonOutline sx={{ fontSize: 18 }} />} label="ชื่อ-นามสกุล" value={detail.guard_detail?.name} />
                  <Row icon={<WorkOutline sx={{ fontSize: 18 }} />} label="ตำแหน่ง/ประเภท" value={detail.guard_detail?.type} />
                  <Row icon={<EmailOutlined sx={{ fontSize: 18 }} />} label="อีเมล" value={detail.guard_detail?.email} />
                  <Row icon={<PhoneOutlined sx={{ fontSize: 18 }} />} label="เบอร์โทรศัพท์" value={detail.guard_detail?.phone_number} />
                  {(detail.guard_detail?.city || detail.guard_detail?.state || detail.guard_detail?.country) && (
                    <Row
                      icon={<LocationOnOutlined sx={{ fontSize: 18 }} />}
                      label="ที่อยู่"
                      value={[detail.guard_detail?.city, detail.guard_detail?.state, detail.guard_detail?.country].filter(Boolean).join(", ")}
                    />
                  )}
                </SectionCard>
              </Box>
            </Grow>

            <Grow in={true} timeout={1100}>
              <Box>
                <SectionCard>
                  <SectionHeader icon={<Schedule sx={{ fontSize: 20 }} />} title="รายละเอียดการทำงาน" color="#2ca58d" />
                  {detail.payroll_kind === "user" &&
                    ((detail.attendance_raw_minutes ?? 0) > 0 || (detail.patrol_raw_minutes ?? 0) > 0) && (
                      <>
                        {(detail.attendance_raw_minutes ?? 0) > 0 && (
                          <Row
                            icon={<Schedule sx={{ fontSize: 18 }} />}
                            label="เวลาจากลงเวลามอบหมาย"
                            value={detail.attendance_time ?? "-"}
                          />
                        )}
                        {(detail.patrol_raw_minutes ?? 0) > 0 && (
                          <Row
                            icon={<Schedule sx={{ fontSize: 18 }} />}
                            label="เวลาจากงานตรวจ (Patrol)"
                            value={detail.patrol_time ?? "-"}
                          />
                        )}
                      </>
                    )}
                  <Row icon={<Schedule sx={{ fontSize: 18 }} />} label="จำนวนแรง" value={formatRang(detail.total_minutes ?? 0)} />
                  <Row icon={<Schedule sx={{ fontSize: 18 }} />} label="จำนวนแรง OT" value={formatRang(detail.total_ot_minutes ?? 0)} />
                  <Row icon={<MonetizationOnOutlined sx={{ fontSize: 18 }} />} label="อัตราค่าจ้าง/ชั่วโมง" value={`฿${formatCurrency(detail.pay_per_hour)}`} />
                </SectionCard>
              </Box>
            </Grow>

            {hasOtOrLateOrDeductions && (
              <Grow in={true} timeout={1300}>
                <Box>
                  <SectionCard>
                    <SectionHeader icon={<AttachMoney sx={{ fontSize: 20 }} />} title="รายการรับเพิ่ม และ หักออก" color="#2ca58d" />
                    {detail.gross_salary && (
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.15)", mb: 1 }}>
                        <Typography sx={{ fontSize: 13.5, color: textSecondary, fontWeight: 500 }}>เงินเดือนก่อนหัก</Typography>
                        <Typography sx={{ fontSize: 14, fontWeight: 600, color: textPrimary }}>฿{formatCurrency(detail.gross_salary)}</Typography>
                      </Box>
                    )}
                    {detail.total_ot_minutes > 0 && (
                      <Box sx={{ mb: detail.total_late_fine > 0 ? 2 : 0 }}>
                        <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)" }}>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                            <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(44,165,141,0.2)" : "rgba(44,165,141,0.15)", display: "flex", alignItems: "center", justifyContent: "center" }}>
                              <TrendingUp sx={{ fontSize: 16, color: "#2ca58d" }} />
                            </Box>
                            <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>ค่าล่วงเวลา (OT)</Typography>
                          </Box>
                          <Box sx={{ textAlign: "right" }}>
                            <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#2ca58d" }}>+ ฿{formatCurrency(detail.ot_pay)}</Typography>
                            <Typography sx={{ fontSize: 12, color: textSecondary }}>{formatRang(detail.total_ot_minutes ?? 0)}</Typography>
                          </Box>
                        </Box>
                      </Box>
                    )}
                    {detail.total_late_fine > 0 && (
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                          <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                            <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                          </Box>
                          <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>หักค่ามาสาย</Typography>
                        </Box>
                        <Box sx={{ textAlign: "right" }}>
                          <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(detail.late_fine)}</Typography>
                        </Box>
                      </Box>
                    )}
                    {(detail.social_security ?? 0) > 0 && (
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                          <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                            <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                          </Box>
                          <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>ประกันสังคม</Typography>
                        </Box>
                        <Box sx={{ textAlign: "right" }}>
                          <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(detail.social_security)}</Typography>
                        </Box>
                      </Box>
                    )}
                    {(detail.withheld_tax ?? 0) > 0 && (
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", py: 1.5, borderBottom: "1px dashed", borderColor: "rgba(44,165,141,0.2)" }}>
                        <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                          <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                            <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                          </Box>
                          <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>ภาษีหัก ณ ที่จ่าย</Typography>
                        </Box>
                        <Box sx={{ textAlign: "right" }}>
                          <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(detail.withheld_tax)}</Typography>
                        </Box>
                      </Box>
                    )}
                    {(detail.withdraw_deductions?.length ?? 0) > 0 &&
                      detail.withdraw_deductions.map((w: any, idx: number) => (
                        <Box
                          key={`wd-${idx}`}
                          sx={{
                            display: "flex",
                            justifyContent: "space-between",
                            alignItems: "center",
                            py: 1.5,
                            borderBottom: idx < detail.withdraw_deductions.length - 1 ? "1px dashed" : "none",
                            borderColor: "rgba(44,165,141,0.2)",
                          }}
                        >
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                            <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                              <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                            </Box>
                            <Box>
                              <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>
                                หัก{w.withdrawal_type_label ?? "เบิกเงิน"} · {w.withdraw_date}
                              </Typography>
                            </Box>
                          </Box>
                          <Box sx={{ textAlign: "right" }}>
                            <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(w.amount)}</Typography>
                          </Box>
                        </Box>
                      ))}
                    {(detail.accept_the_debt_deductions?.length ?? 0) > 0 &&
                      detail.accept_the_debt_deductions.map((item: any, idx: number) => (
                        <Box
                          key={`atd-${idx}`}
                          sx={{
                            display: "flex",
                            justifyContent: "space-between",
                            alignItems: "center",
                            py: 1.5,
                            borderBottom: idx < detail.accept_the_debt_deductions.length - 1 ? "1px dashed" : "none",
                            borderColor: "rgba(44,165,141,0.2)",
                          }}
                        >
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                            <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                              <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                            </Box>
                            <Box>
                              <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>
                                รับสภาพหนี้ · {item.document_no ?? "-"} · {item.installment_date}
                              </Typography>
                            </Box>
                          </Box>
                          <Box sx={{ textAlign: "right" }}>
                            <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(item.amount)}</Typography>
                          </Box>
                        </Box>
                      ))}
                    {(detail.stock_requisition_deductions?.length ?? 0) > 0 &&
                      detail.stock_requisition_deductions.map((sr: any, idx: number) => (
                        <Box
                          key={`sr-${idx}`}
                          sx={{
                            display: "flex",
                            justifyContent: "space-between",
                            alignItems: "center",
                            py: 1.5,
                            borderBottom: idx < detail.stock_requisition_deductions.length - 1 ? "1px dashed" : "none",
                            borderColor: "rgba(44,165,141,0.2)",
                          }}
                        >
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                            <Box sx={{ width: 28, height: 28, borderRadius: "50%", bgcolor: isDark ? "rgba(239,68,68,0.15)" : "#fee2e2", display: "flex", alignItems: "center", justifyContent: "center" }}>
                              <TrendingDown sx={{ fontSize: 16, color: "#dc2626" }} />
                            </Box>
                            <Box>
                              <Typography sx={{ fontSize: 14, color: textPrimary, fontWeight: 500 }}>
                                ใบเบิก · {sr.requisition_no ?? "-"} · {sr.disbursed_at}
                              </Typography>
                            </Box>
                          </Box>
                          <Box sx={{ textAlign: "right" }}>
                            <Typography sx={{ fontSize: 14, fontWeight: 700, color: "#dc2626" }}>- ฿{formatCurrency(sr.amount)}</Typography>
                          </Box>
                        </Box>
                      ))}
                  </SectionCard>
                </Box>
              </Grow>
            )}
              </>
            )}

            {thaiSlip && detail.guard_detail && (detail.guard_detail.email !== "-" || detail.guard_detail.phone_number !== "-") && (
              <Grow in={true} timeout={650}>
                <Box>
                  <SectionCard>
                    <SectionHeader icon={<EmailOutlined sx={{ fontSize: 20 }} />} title="ติดต่อ" color="#2ca58d" />
                    <Row icon={<EmailOutlined sx={{ fontSize: 18 }} />} label="อีเมล" value={detail.guard_detail.email} />
                    <Row icon={<PhoneOutlined sx={{ fontSize: 18 }} />} label="โทรศัพท์" value={detail.guard_detail.phone_number} />
                  </SectionCard>
                </Box>
              </Grow>
            )}

            <Grow in={true} timeout={1500}>
              <Box sx={{ py: 3, display: "flex", flexDirection: "column", alignItems: "center", gap: 1 }}>
                <Divider sx={{ width: "100%", mb: 1, borderStyle: "dashed", borderColor: "rgba(44,165,141,0.2)" }} />
                <Typography sx={{ fontSize: 12, color: textSecondary, fontWeight: 500 }}>เอกสารนี้สร้างโดยระบบอัตโนมัติ</Typography>
                <Typography sx={{ fontSize: 11, color: textSecondary }}>หากมีข้อสงสัย โปรดติดต่อฝ่ายรับผิดชอบ</Typography>
              </Box>
            </Grow>
          </Box>
        </Box>
      </Fade>
    </AppLayout>
  );
};

export default PayrollDetail;
