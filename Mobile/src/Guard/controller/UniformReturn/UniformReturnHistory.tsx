import { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  CircularProgress,
  Chip,
  Button,
  Fab,
} from "@mui/material";
import { Add, Checkroom } from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import AppLayout from "@/_layout/Applayout";
import { useWarehouseLang } from "@/utils/warehouseI18n";
import { formatMoney } from "../../../utils/formatMoney";

interface UniformReturnRow {
  id: number;
  return_no: string;
  item_name: string;
  item_size?: string | null;
  quantity: number;
  refund_amount: number;
  approval_status: string;
  stage_label: string;
  returned_at?: string | null;
  can_agree: boolean;
  can_resubmit: boolean;
  can_acknowledge_return: boolean;
}

const UniformReturnHistory = () => {
  const navigate = useNavigate();
  const { Get } = useContext(HttpContext);
  const { AddAlert } = useContext(MainContext);
  const { lang, setLang, t } = useWarehouseLang();

  const [loading, setLoading] = useState(true);
  const [rows, setRows] = useState<UniformReturnRow[]>([]);

  useEffect(() => {
    let active = true;
    (async () => {
      try {
        setLoading(true);
        const res = await Get("uniform-return/my");
        if (active && res.data?.success) {
          setRows(res.data.data || []);
        } else if (active) {
          AddAlert(t("โหลดประวัติการขายคืนชุดไม่สำเร็จ", "Could not load uniform return history"), "error");
        }
      } catch {
        if (active) {
          AddAlert(t("เกิดข้อผิดพลาดในการโหลดประวัติการขายคืนชุด", "Error loading uniform return history"), "error");
        }
      } finally {
        if (active) setLoading(false);
      }
    })();
    return () => {
      active = false;
    };
  }, []);

  return (
    <AppLayout title={t("ขายคืนชุดพนักงาน", "Uniform Buyback")}>
      <Box sx={{ p: 2, pb: 10 }}>
        <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 2 }}>
          <Typography variant="h6" fontWeight={700}>
            {t("คำขอขายคืนชุดของฉัน", "My Buyback Requests")}
          </Typography>
          <Button
            size="small"
            variant="outlined"
            onClick={() => setLang(lang === "th" ? "en" : "th")}
          >
            {lang === "th" ? "EN" : "TH"}
          </Button>
        </Box>

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : rows.length === 0 ? (
          <Paper sx={{ p: 3, textAlign: "center", borderRadius: 2 }}>
            <Checkroom sx={{ fontSize: 40, color: "text.secondary", mb: 1 }} />
            <Typography color="text.secondary" sx={{ mb: 2 }}>
              {t("ยังไม่มีคำขอขายคืนชุด", "No uniform buyback requests yet")}
            </Typography>
            <Button
              variant="contained"
              startIcon={<Add />}
              onClick={() => navigate("/driver/uniform-return/form")}
            >
              {t("ส่งคำขอขายคืนชุด", "Request Buyback")}
            </Button>
          </Paper>
        ) : (
          rows.map((row) => (
            <Paper
              key={row.id}
              onClick={() => navigate(`/driver/uniform-return/${row.id}`)}
              sx={{
                p: 2,
                mb: 1.5,
                borderRadius: 2,
                cursor: "pointer",
                border: "1px solid",
                borderColor: "divider",
              }}
            >
              <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center", mb: 0.5 }}>
                <Typography fontWeight={700}>{row.return_no}</Typography>
                <Chip
                  size="small"
                  label={row.stage_label}
                  color={
                    row.can_agree || row.can_resubmit || row.can_acknowledge_return
                      ? "warning"
                      : row.approval_status === "approved"
                        ? "success"
                        : "default"
                  }
                />
              </Box>
              <Typography variant="body2">
                {row.item_name}
                {row.item_size ? ` (${row.item_size})` : ""} × {row.quantity}
              </Typography>
              <Box sx={{ display: "flex", justifyContent: "space-between", mt: 0.5 }}>
                <Typography variant="caption" color="text.secondary">
                  {row.returned_at || "-"}
                </Typography>
                {row.refund_amount > 0 && (
                  <Typography variant="body2" fontWeight={600} color="primary">
                    {formatMoney(row.refund_amount)} {t("บาท", "THB")}
                  </Typography>
                )}
              </Box>
            </Paper>
          ))
        )}

        <Fab
          color="primary"
          aria-label={t("ส่งคำขอขายคืนชุด", "Request Buyback")}
          onClick={() => navigate("/driver/uniform-return/form")}
          sx={{ position: "fixed", bottom: 80, right: 20 }}
        >
          <Add />
        </Fab>
      </Box>
    </AppLayout>
  );
};

export default UniformReturnHistory;
