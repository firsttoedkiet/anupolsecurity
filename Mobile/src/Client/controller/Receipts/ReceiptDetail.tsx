import {
  Avatar,
  Box,
  Card,
  CircularProgress,
  Divider,
  Stack,
  Typography,
  Chip,
  Button,
  useTheme
} from "@mui/material";
import { 
  Receipt, 
  CalendarMonth, 
  Business,
  Person,
  PictureAsPdf,
  ListAlt,
  MonetizationOn,
  ReceiptLong
} from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate, useParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_RECEIPTS_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

interface LineGroup {
  description?: string | null;
  notes?: string | null;
  children?: Array<{
    description?: string | null;
    quantity?: number;
    unit_price?: number;
    amount?: number;
  }>;
}

interface ReceiptDetailData {
  id: number;
  ref_no?: string;
  receipt_date?: string | null;
  status?: string;
  status_label?: string;
  customer_name?: string | null;
  main_site_label?: string;
  source_invoice_text?: string | null;
  totals?: Record<string, number>;
  attachment_url?: string | null;
  line_items?: LineGroup[];
  total_amount?: number;
}

function getStatusColor(statusStr: string) {
  const s = (statusStr || "").toLowerCase();
  if (s.includes("overdue") || s.includes("เลยกำหนด") || s.includes("cancel") || s.includes("ยกเลิก") || s.includes("void")) return { bg: "#dc2626", text: "#fff" };
  if (s.includes("draft") || s.includes("ร่าง")) return { bg: "#64748b", text: "#fff" };
  if (s.includes("pending") || s.includes("รอ")) return { bg: "#f59e0b", text: "#fff" };
  return { bg: "#10b981", text: "#fff" }; // default success/paid for receipts
}

const ClientReceiptDetail = () => {
  const { id } = useParams();
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<ReceiptDetailData | null>(null);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      if (!id) {
        navigate(-1);
        return;
      }
      setLoading(true);
      try {
        const res = await Get(`client-portal/receipts/${id}`);
        const payload = res?.data?.data as ReceiptDetailData | undefined;
        if (!cancelled) {
          if (res?.data?.status === "success" && payload) {
            setData(payload);
          } else {
            AddAlert(res?.data?.message || "ไม่พบข้อมูล", "error");
            navigate(-1);
          }
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          navigate(-1);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get, id, navigate]);

  const totals = data?.totals ?? {};
  
  // Calculate total amount if not explicitly provided at root level
  let grandTotal = data?.total_amount;
  if (grandTotal === undefined) {
    if (totals && "total_amount" in totals) {
      grandTotal = totals["total_amount"];
    } else if (totals && "ยอดรวมสุทธิ" in totals) {
      grandTotal = totals["ยอดรวมสุทธิ"];
    } else if (totals && "total" in totals) {
      grandTotal = totals["total"];
    } else {
      grandTotal = 0;
    }
  }

  const statusColor = getStatusColor(data?.status_label || data?.status || "");

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_RECEIPTS_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        <Box sx={{ py: 3 }}>
          <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
            รายละเอียดใบเสร็จ
          </Typography>
        </Box>
        
        {loading || !data ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : (
          <Stack spacing={2.5}>
            {/* Main Info Card */}
            <Card
              elevation={0}
              sx={{
                borderRadius: "16px",
                border: "1px solid",
                borderColor: "rgba(44,165,141,0.2)",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                boxShadow: isDark ? "none" : "0 8px 32px rgba(10,35,66,0.06)",
                overflow: "hidden"
              }}
            >
              {/* Grand Total Highlight */}
              <Box
                sx={{
                  background: isDark 
                    ? `linear-gradient(135deg, rgba(16,185,129,0.2) 0%, rgba(10,35,66,0.8) 100%)`
                    : `linear-gradient(135deg, rgba(16,185,129,0.1) 0%, rgba(255,255,255,1) 100%)`,
                  px: 3,
                  py: 4,
                  borderBottom: "1px solid rgba(16,185,129,0.1)",
                  textAlign: "center",
                  position: "relative"
                }}
              >
                <Chip 
                  label={data.status_label ?? data.status ?? "ชำระเงินแล้ว"} 
                  size="small" 
                  sx={{ 
                    position: "absolute", 
                    top: 16, 
                    right: 16, 
                    height: 24, 
                    fontSize: "0.75rem", 
                    fontWeight: 700, 
                    bgcolor: statusColor.bg, 
                    color: statusColor.text,
                    border: "none",
                    px: 1
                  }} 
                />
                
                <Box sx={{ display: "flex", justifyContent: "center", mb: 1 }}>
                  <Avatar
                    sx={{
                      width: 64,
                      height: 64,
                      bgcolor: "rgba(16,185,129,0.1)",
                      color: "#10b981",
                    }}
                  >
                    <Receipt sx={{ fontSize: 36 }} />
                  </Avatar>
                </Box>
                
                <Typography variant="body2" sx={{ color: secondaryColor, fontWeight: 600, mb: 0.5 }}>
                  ยอดรับชำระสุทธิ
                </Typography>
                <Typography variant="h3" fontWeight={800} sx={{ color: labelColor, fontFamily: "monospace", letterSpacing: -1 }}>
                  <Typography component="span" variant="h5" sx={{ color: secondaryColor, fontWeight: 600, mr: 0.5 }}>฿</Typography>
                  {Number(grandTotal ?? 0).toLocaleString("th-TH", { minimumFractionDigits: 2 })}
                </Typography>
                <Typography variant="subtitle2" sx={{ color: labelColor, fontWeight: 700, mt: 1, letterSpacing: 1 }}>
                  {data.ref_no ?? `#${data.id}`}
                </Typography>
              </Box>

              <Box sx={{ p: 2 }}>
                <Stack spacing={2.5}>
                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <CalendarMonth sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        วันที่ออกใบเสร็จ
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.receipt_date ?? "-"}
                      </Typography>
                    </Box>
                  </Box>

                  <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                    <Person sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                    <Box sx={{ flex: 1 }}>
                      <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                        ลูกค้า
                      </Typography>
                      <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                        {data.customer_name ?? "-"}
                      </Typography>
                    </Box>
                  </Box>

                  {data.source_invoice_text && (
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                      <ReceiptLong sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          ใบแจ้งหนี้อ้างอิง
                        </Typography>
                        <Typography variant="body2" sx={{ color: labelColor, mt: 0.25, p: 1, bgcolor: isDark ? "rgba(0,0,0,0.2)" : "rgba(0,0,0,0.02)", borderRadius: 1 }}>
                          {data.source_invoice_text}
                        </Typography>
                      </Box>
                    </Box>
                  )}

                  {data.main_site_label && (
                    <Box sx={{ display: "flex", alignItems: "flex-start", gap: 1.5 }}>
                      <Business sx={{ fontSize: 20, color: "text.secondary", mt: 0.25 }} />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="caption" sx={{ color: secondaryColor, fontWeight: 600 }}>
                          ไซต์งานอ้างอิง
                        </Typography>
                        <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                          {data.main_site_label}
                        </Typography>
                      </Box>
                    </Box>
                  )}
                  
                  {data.attachment_url && (
                    <Box pt={1}>
                      <Button 
                        variant="outlined" 
                        fullWidth
                        href={resolveMediaUrl(data.attachment_url)} 
                        target="_blank" 
                        rel="noopener noreferrer"
                        startIcon={<PictureAsPdf />}
                        sx={{ 
                          borderRadius: "10px", 
                          borderColor: "rgba(16,185,129,0.5)",
                          color: "#10b981",
                          fontWeight: 700,
                          py: 1,
                          "&:hover": {
                            bgcolor: "rgba(16,185,129,0.05)",
                            borderColor: "#10b981",
                          }
                        }}
                      >
                        เปิดดูเอกสารฉบับเต็ม
                      </Button>
                    </Box>
                  )}
                </Stack>
              </Box>
            </Card>

            {/* General Summary Totals */}
            <Card
              elevation={0}
              sx={{
                borderRadius: "16px",
                border: "1px solid",
                borderColor: "rgba(44,165,141,0.2)",
                bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                boxShadow: isDark ? "none" : "0 4px 12px rgba(10,35,66,0.03)",
              }}
            >
              <Box sx={{ p: 2, borderBottom: "1px solid", borderColor: "rgba(10,35,66,0.05)", bgcolor: isDark ? "rgba(255,255,255,0.02)" : "rgba(0,0,0,0.01)" }}>
                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, display: "flex", alignItems: "center", gap: 1 }}>
                  <MonetizationOn sx={{ color: accentTeal, fontSize: 18 }} /> สรุปยอดเงิน
                </Typography>
              </Box>
              <Box sx={{ p: 2 }}>
                <Stack spacing={1}>
                  {Object.entries(totals).map(([k, v]) => {
                    if (k === "vat_included") return null;
                    
                    const isTotalAmount = k === "total_amount" || k === "ยอดรวมสุทธิ";
                    let displayValue = `฿${Number(v).toLocaleString("th-TH", { minimumFractionDigits: 2 })}`;
                    
                    if (k === "vat_rate") {
                      displayValue = `${Number(Number(v) * 100).toFixed(0)}%`;
                    }

                    return (
                      <Stack key={k} direction="row" justifyContent="space-between" sx={{ py: 0.5 }}>
                        <Typography variant="body2" sx={{ color: isTotalAmount ? labelColor : secondaryColor, fontWeight: isTotalAmount ? 700 : 500 }}>
                          {k}
                        </Typography>
                        <Typography variant="body2" sx={{ color: isTotalAmount ? accentTeal : labelColor, fontWeight: isTotalAmount ? 800 : 500 }}>
                          {displayValue}
                        </Typography>
                      </Stack>
                    );
                  })}
                </Stack>
              </Box>
            </Card>

            {/* Line Items Detail */}
            {(data.line_items ?? []).length > 0 && (
              <Box sx={{ pt: 1 }}>
                <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor, mb: 1.5, px: 0.5, display: "flex", alignItems: "center", gap: 1 }}>
                  <ListAlt sx={{ color: accentTeal, fontSize: 20 }} /> รายการที่ชำระ
                </Typography>
                
                <Stack spacing={1.5}>
                  {(data.line_items ?? []).map((g, idx) => (
                    <Card 
                      key={idx} 
                      elevation={0} 
                      sx={{
                        borderRadius: "12px",
                        border: "1px solid",
                        borderColor: "rgba(44,165,141,0.15)",
                        bgcolor: isDark ? "rgba(10,35,66,0.2)" : "rgba(255,255,255,0.7)",
                      }}
                    >
                      <Box sx={{ p: 2, pb: 1.5 }}>
                        <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }}>
                          {g.description ?? "(กลุ่มรายการ)"}
                        </Typography>
                        {g.notes ? (
                          <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mt: 0.5 }}>
                            {g.notes}
                          </Typography>
                        ) : null}
                      </Box>
                      
                      {g.children && g.children.length > 0 && (
                        <>
                          <Divider sx={{ borderStyle: "dashed", borderColor: isDark ? "rgba(255,255,255,0.1)" : "rgba(0,0,0,0.1)", mx: 2 }} />
                          <Box sx={{ p: 2, pt: 1.5 }}>
                            <Stack spacing={1.5}>
                              {g.children.map((c, j) => (
                                <Stack key={j} direction="row" justifyContent="space-between" alignItems="flex-start" spacing={2}>
                                  <Box sx={{ flex: 1 }}>
                                    <Typography variant="body2" sx={{ color: labelColor, fontWeight: 500 }}>
                                      {c.description}
                                    </Typography>
                                    {(c.quantity || c.unit_price) ? (
                                      <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mt: 0.25 }}>
                                        จำนวน: {c.quantity ?? 1} &times; ฿{Number(c.unit_price ?? c.amount ?? 0).toLocaleString("th-TH")}
                                      </Typography>
                                    ) : null}
                                  </Box>
                                  <Typography variant="body2" fontWeight={600} sx={{ color: labelColor, mt: 0.25 }}>
                                    ฿{Number(c.amount ?? 0).toLocaleString("th-TH", { minimumFractionDigits: 2 })}
                                  </Typography>
                                </Stack>
                              ))}
                            </Stack>
                          </Box>
                        </>
                      )}
                    </Card>
                  ))}
                </Stack>
              </Box>
            )}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientReceiptDetail;
