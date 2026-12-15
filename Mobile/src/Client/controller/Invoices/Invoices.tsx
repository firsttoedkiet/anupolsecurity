import { Box, Card, CardActionArea, CircularProgress, Stack, Typography, useTheme, Chip } from "@mui/material";
import { ReceiptLong, Business } from "@mui/icons-material";
import { useContext, useEffect, useState } from "react";
import { useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_HOME_PATH, CLIENT_INVOICES_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

interface InvoiceRow {
  id: number;
  ref_no?: string;
  invoice_date?: string | null;
  status?: string;
  status_label?: string;
  total_amount?: number;
  main_site_label?: string;
}

function getStatusColor(statusStr: string) {
  const s = (statusStr || "").toLowerCase();
  if (s.includes("paid") || s.includes("ชำระ") || s.includes("success") || s.includes("เสร็จ")) return { bg: "#10b981", text: "#fff" };
  if (s.includes("overdue") || s.includes("เลยกำหนด") || s.includes("cancel") || s.includes("ยกเลิก") || s.includes("void")) return { bg: "#dc2626", text: "#fff" };
  if (s.includes("draft") || s.includes("ร่าง")) return { bg: "#64748b", text: "#fff" };
  return { bg: "#f59e0b", text: "#fff" }; // default pending/open
}

const ClientInvoices = () => {
  const navigate = useNavigate();
  const theme = useTheme();
  const isDark = theme.palette.mode === "dark";
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg, accentTeal } =
    useEmployeePortalTheme();
  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<InvoiceRow[]>([]);

  useEffect(() => {
    let cancelled = false;
    (async () => {
      setLoading(true);
      try {
        const res = await Get("client-portal/invoices");
        const list = res?.data?.data as InvoiceRow[] | undefined;
        if (!cancelled && res?.data?.status === "success" && Array.isArray(list)) {
          setRows(list);
        } else if (!cancelled) {
          setRows([]);
          AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
        }
      } catch (e) {
        if (!cancelled) {
          AddAlert(ErrorResponse(e), "error");
          setRows([]);
        }
      } finally {
        if (!cancelled) setLoading(false);
      }
    })();
    return () => {
      cancelled = true;
    };
  }, [AddAlert, ErrorResponse, Get]);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_HOME_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={false}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{ pt: 0, pb: 10, justifyContent: "flex-start", alignItems: "stretch", overflowY: "auto", px: 0 }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 1.5, pb: 4 }}>
        
        {/* Modern Header Section */}
        <Box sx={{ py: 3, display: "flex", alignItems: "center", gap: 2 }}>
          <Box
            sx={{
              width: 56,
              height: 56,
              borderRadius: "16px",
              bgcolor: "rgba(99, 102, 241, 0.15)", // Indigo color theme
              color: "#6366f1",
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              boxShadow: isDark ? "none" : "0 4px 12px rgba(99, 102, 241, 0.15)",
            }}
          >
            <ReceiptLong sx={{ fontSize: 32 }} />
          </Box>
          <Box>
            <Typography variant="h5" fontWeight={800} sx={{ color: labelColor }}>
              ใบแจ้งหนี้
            </Typography>
            <Typography variant="caption" sx={{ color: secondaryColor }}>
              ตรวจสอบรายการค่าบริการ
            </Typography>
          </Box>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", flexDirection: "column", alignItems: "center", py: 6, gap: 2 }}>
            <CircularProgress size={36} sx={{ color: accentTeal }} />
            <Typography variant="body2" sx={{ color: secondaryColor }}>กำลังโหลดข้อมูล...</Typography>
          </Box>
        ) : rows.length === 0 ? (
          <Box
            sx={{
              textAlign: "center",
              py: 6,
              borderRadius: "16px",
              border: "2px dashed rgba(99,102,241,0.2)",
              bgcolor: isDark ? "rgba(99,102,241,0.05)" : "rgba(99,102,241,0.02)",
            }}
          >
            <Typography sx={{ color: secondaryColor, fontWeight: 500 }}>ไม่มีรายการใบแจ้งหนี้</Typography>
          </Box>
        ) : (
          <Stack spacing={1.5}>
            {rows.map((r) => {
              const statusColor = getStatusColor(r.status_label || r.status || "");
              return (
                <Card 
                  key={r.id} 
                  elevation={0} 
                  sx={{
                    position: "relative",
                    borderRadius: "16px",
                    border: "1px solid",
                    borderColor: "rgba(44,165,141,0.2)",
                    bgcolor: isDark ? "rgba(10,35,66,0.4)" : "#ffffff",
                    boxShadow: isDark ? "none" : "0 4px 20px rgba(10,35,66,0.06)",
                    transition: "all 0.2s ease",
                    "&:hover": {
                      borderColor: "rgba(44,165,141,0.4)",
                      boxShadow: isDark ? "0 4px 16px rgba(0,0,0,0.3)" : "0 6px 24px rgba(10,35,66,0.1)",
                    }
                  }}
                >
                  <CardActionArea
                    onClick={() => navigate(`${CLIENT_INVOICES_PATH}/${r.id}`)}
                    sx={{ p: 2 }}
                  >
                    <Stack direction="row" spacing={2} alignItems="center" justifyContent="space-between">
                      <Stack direction="row" spacing={2} alignItems="center" sx={{ flex: 1, minWidth: 0 }}>
                        <Box
                          sx={{
                            width: 48,
                            height: 48,
                            borderRadius: "12px",
                            bgcolor: "rgba(99, 102, 241, 0.1)",
                            color: "#6366f1",
                            display: "flex",
                            alignItems: "center",
                            justifyContent: "center",
                            flexShrink: 0,
                          }}
                        >
                          <ReceiptLong sx={{ fontSize: 24 }} />
                        </Box>
                        <Box sx={{ minWidth: 0 }}>
                          <Box sx={{ display: "flex", alignItems: "center", gap: 1, mb: 0.25 }}>
                            <Typography variant="subtitle2" fontWeight={700} sx={{ color: labelColor }} noWrap>
                              {r.ref_no ?? `#${r.id}`}
                            </Typography>
                          </Box>
                          <Typography variant="caption" sx={{ color: secondaryColor, display: "block", mb: 0.5 }}>
                            {r.invoice_date ?? "-"}
                          </Typography>
                          {r.main_site_label && (
                            <Box sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                              <Business sx={{ fontSize: 14, color: secondaryColor }} />
                              <Typography variant="caption" sx={{ color: secondaryColor }} noWrap>
                                {r.main_site_label}
                              </Typography>
                            </Box>
                          )}
                        </Box>
                      </Stack>
                      <Stack alignItems="flex-end" spacing={1} sx={{ pl: 1 }}>
                        <Typography variant="subtitle2" fontWeight={800} sx={{ color: labelColor }}>
                          ฿{Number(r.total_amount ?? 0).toLocaleString("th-TH", { minimumFractionDigits: 2 })}
                        </Typography>
                        <Chip 
                          label={r.status_label ?? r.status ?? "ไม่ระบุ"} 
                          size="small" 
                          sx={{ 
                            height: 20, 
                            fontSize: "0.65rem", 
                            fontWeight: 700, 
                            bgcolor: statusColor.bg, 
                            color: statusColor.text,
                            border: "none"
                          }} 
                        />
                      </Stack>
                    </Stack>
                  </CardActionArea>
                </Card>
              );
            })}
          </Stack>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientInvoices;
