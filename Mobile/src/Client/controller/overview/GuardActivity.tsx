import {
  Avatar,
  Box,
  Button,
  Card,
  Chip,
  CircularProgress,
  Tab,
  Tabs,
  TextField,
  Typography,
  Divider,
} from "@mui/material";
import { ChevronLeft, AssignmentInd, Event, FilterList, CorporateFare, AccessTime, FactCheck, Person } from "@mui/icons-material";
import { useContext, useEffect, useMemo, useState } from "react";
import { useNavigate, useParams, useSearchParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import { CLIENT_ATTENDANCES_PATH, CLIENT_OVERVIEW_PATH, CLIENT_SPOT_CHECK_DETAIL_PATH } from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";
import { resolveLaravelFileUrl } from "@/utils/laravelPublicBaseUrl";
import { resolveMediaUrl } from "@/utils/resolveMediaUrl";

type Pag = { current_page: number; last_page: number; per_page: number; total: number };

function statusLabelTh(status: string): string {
  if (status === "active") return "กำลังปฏิบัติงาน";
  if (status === "ended") return "สิ้นสุดแล้ว";
  if (status === "upcoming") return "ยังไม่ถึงกำหนด";
  if (status === "legacy") return "ไม่ระบุช่วงวันที่";
  return status;
}

/** รูปจาก API มักเป็น APP_URL (localhost ไม่มีพอร์ต) — ชี้ไปฐาน Laravel จริงจาก VITE */
function profileImageSrc(url: string | null | undefined): string | undefined {
  if (!url) return undefined;
  return resolveLaravelFileUrl(url) || resolveMediaUrl(url) || undefined;
}

const ClientGuardActivity = () => {
  const { guardId } = useParams();
  const [search] = useSearchParams();
  const navigate = useNavigate();
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg } = useEmployeePortalTheme();
  const [tab, setTab] = useState(0);
  const [loading, setLoading] = useState(true);
  const [payload, setPayload] = useState<any>(null);
  const monthStartYmd = () => {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    return `${y}-${m}-01`;
  };
  const todayYmd = () => {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, "0");
    const day = String(d.getDate()).padStart(2, "0");
    return `${y}-${m}-${day}`;
  };
  const [dateFrom, setDateFrom] = useState(() => search.get("from") || monthStartYmd());
  const [dateTo, setDateTo] = useState(() => search.get("to") || todayYmd());
  const [schedPage, setSchedPage] = useState(1);
  const [attPage, setAttPage] = useState(1);
  const [spotPage, setSpotPage] = useState(1);

  const idNum = useMemo(() => {
    const n = Number(guardId);
    return Number.isFinite(n) && n > 0 ? n : 0;
  }, [guardId]);

  const buildQs = (overrides: Record<string, string | number>) => {
    const o = {
      guard_id: idNum,
      date_from: dateFrom,
      date_to: dateTo,
      sched_page: schedPage,
      att_page: attPage,
      spot_page: spotPage,
      ...overrides,
    };
    return new URLSearchParams(
      Object.entries(o).map(([k, v]) => [k, String(v)])
    ).toString();
  };

  const load = async (overrides: Record<string, string | number> = {}) => {
    if (idNum < 1) return;
    setLoading(true);
    try {
      const qs = buildQs(overrides);
      const res = await Get(`client-portal/guard-activity?${qs}`);
      if (res?.data?.status === "success" && res?.data?.data) {
        setPayload(res.data.data);
      } else {
        setPayload(null);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setPayload(null);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    const fromQ = search.get("from");
    const toQ = search.get("to");
    if (fromQ) setDateFrom(fromQ);
    if (toQ) setDateTo(toQ);
  }, [search]);

  useEffect(() => {
    if (idNum < 1) {
      AddAlert("รหัส รปภ. ไม่ถูกต้อง", "error");
      return;
    }
    load();
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [idNum]);

  const applyDateFilter = () => {
    setSchedPage(1);
    setAttPage(1);
    setSpotPage(1);
    load({ sched_page: 1, att_page: 1, spot_page: 1 });
  };

  const schedPag: Pag | undefined = payload?.schedulings?.pagination;
  const attPag: Pag | undefined = payload?.attendances?.pagination;
  const spotPag: Pag | undefined = payload?.spot_check_groups?.pagination;

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showLogoutButton={true}
      showBackButton={true}
      onBackClick={() => navigate(CLIENT_OVERVIEW_PATH)}
      showSubmitButton={false}
      showBackgroundCircles={false}
      showHomeButton={true}
      showBottomNav={true}
      homePath={CLIENT_OVERVIEW_PATH}
      containerSx={{ backgroundColor: pageBg, minHeight: "100vh" }}
      contentSx={{
        pt: 0,
        pb: 10,
        justifyContent: "flex-start",
        alignItems: "stretch",
        overflowY: "auto",
        px: 0,
      }}
    >
      <Box sx={{ maxWidth: { xs: "100%", sm: "480px" }, mx: "auto", width: "100%", px: 2, pb: 10 }}>
        <Button
          size="small"
          startIcon={<ChevronLeft />}
          onClick={() => navigate(CLIENT_OVERVIEW_PATH)}
          sx={{ mb: 1, mt: 1, textTransform: "none", fontWeight: 600, color: "text.secondary" }}
        >
          กลับภาพรวม
        </Button>
        <Typography variant="h5" fontWeight={800} sx={{ color: labelColor, mb: 2, display: "flex", alignItems: "center", gap: 1 }}>
          <AssignmentInd fontSize="medium" color="primary" /> กิจกรรม รปภ.
        </Typography>

        {loading && (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} thickness={4} />
          </Box>
        )}

        {!loading && payload && (
          <>
            <Card elevation={0} sx={{ mb: 3, borderRadius: 3, border: "1px solid", borderColor: "divider", overflow: "hidden", boxShadow: "0 4px 12px rgba(0,0,0,0.03)" }}>
              <Box sx={{ bgcolor: "primary.main", height: 60, position: "relative" }} />
              <Box sx={{ px: 3, pb: 3, pt: 0, position: "relative", display: "flex", flexDirection: "column", alignItems: "center", mt: -4 }}>
                <Avatar
                  src={profileImageSrc(payload.guard?.profile_image_url)}
                  alt=""
                  sx={{ width: 80, height: 80, border: "4px solid white", boxShadow: "0 2px 8px rgba(0,0,0,0.1)", bgcolor: "grey.200", mb: 1.5 }}
                >
                  <Person sx={{ fontSize: 40, color: "grey.400" }} />
                </Avatar>
                <Chip label="เจ้าหน้าที่รักษาความปลอดภัย" size="small" color="primary" variant="outlined" sx={{ mb: 1, fontWeight: 600, height: 24 }} />
                <Typography variant="h6" fontWeight={800} sx={{ textAlign: "center", color: labelColor }}>
                  {payload.guard?.name || "—"}
                </Typography>
                <Typography variant="body2" color="text.secondary" sx={{ textAlign: "center" }}>
                  {payload.guard?.email || "ไม่มีอีเมล"}
                </Typography>
                
                {payload.client_user && (
                  <Box sx={{ width: "100%", mt: 2, pt: 2, borderTop: "1px dashed", borderColor: "divider", display: "flex", justifyContent: "center" }}>
                    <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                      ลูกค้า: <Typography component="span" fontWeight={700} color="text.primary">{payload.client_user.name}</Typography>
                    </Typography>
                  </Box>
                )}
              </Box>
            </Card>

            <Card elevation={0} sx={{ p: 2, mb: 3, borderRadius: 3, border: "1px solid", borderColor: "divider", bgcolor: "grey.50" }}>
              <Typography variant="subtitle2" fontWeight={700} sx={{ mb: 1.5, display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
                <FilterList fontSize="small" color="primary" />
                ตัวกรองช่วงเวลา
              </Typography>
              <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1.5, alignItems: "center" }}>
                <Box sx={{ display: "flex", gap: 1.5, flexGrow: 1, width: "100%" }}>
                  <TextField
                    type="date"
                    size="small"
                    label="ตั้งแต่"
                    value={dateFrom}
                    onChange={(e) => setDateFrom(e.target.value)}
                    InputLabelProps={{ shrink: true }}
                    InputProps={{ sx: { borderRadius: 2, bgcolor: "white" } }}
                    sx={{ flexGrow: 1 }}
                  />
                  <TextField
                    type="date"
                    size="small"
                    label="จนถึง"
                    value={dateTo}
                    onChange={(e) => setDateTo(e.target.value)}
                    InputLabelProps={{ shrink: true }}
                    InputProps={{ sx: { borderRadius: 2, bgcolor: "white" } }}
                    sx={{ flexGrow: 1 }}
                  />
                </Box>
                <Button variant="contained" size="small" onClick={applyDateFilter} sx={{ width: "100%", borderRadius: 2, py: 1, boxShadow: "none" }}>
                  ค้นหาข้อมูล
                </Button>
              </Box>
            </Card>

            <Box sx={{ borderBottom: 1, borderColor: 'divider', mb: 2 }}>
              <Tabs 
                value={tab} 
                onChange={(_, v) => setTab(v)} 
                variant="fullWidth"
                sx={{
                  "& .MuiTab-root": { fontWeight: 600, textTransform: "none", fontSize: "0.95rem" },
                }}
              >
                <Tab icon={<Event sx={{ mb: "0 !important", mr: 1 }} />} iconPosition="start" label="ตารางเวร" sx={{ minHeight: 48 }} />
                <Tab icon={<AccessTime sx={{ mb: "0 !important", mr: 1 }} />} iconPosition="start" label="การเข้างาน" sx={{ minHeight: 48 }} />
                <Tab icon={<FactCheck sx={{ mb: "0 !important", mr: 1 }} />} iconPosition="start" label="ตรวจจุด" sx={{ minHeight: 48 }} />
              </Tabs>
            </Box>

            {tab === 0 && (
              <Box>
                {(payload.schedulings?.items || []).length === 0 && (
                  <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 4 }}>ไม่มีข้อมูลตารางเวร</Typography>
                )}
                {(payload.schedulings?.items || []).map((row: any) => (
                  <Card key={row.id} variant="outlined" sx={{ p: 2, mb: 1.5, borderRadius: 3, borderColor: "grey.200", boxShadow: "0 2px 4px rgba(0,0,0,0.01)" }}>
                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1 }}>
                      <Typography fontWeight={700} sx={{ display: "flex", alignItems: "center", gap: 0.5, color: labelColor, fontSize: "1rem" }}>
                        <CorporateFare fontSize="small" color="action" /> {row.client_location}
                      </Typography>
                      <Chip
                        size="small"
                        label={statusLabelTh(row.assignment_status)}
                        color={row.assignment_status === "active" ? "success" : row.assignment_status === "upcoming" ? "info" : "default"}
                        sx={{ height: 20, fontSize: "0.7rem", fontWeight: 600 }}
                      />
                    </Box>
                    <Divider sx={{ my: 1, borderStyle: "dashed" }} />
                    <Box sx={{ display: "flex", flexDirection: "column", gap: 0.5 }}>
                      <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                        <Event fontSize="small" /> {row.start_date} – {row.end_date}
                      </Typography>
                      <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                        <AccessTime fontSize="small" /> เวร: <Typography component="span" fontWeight={600} color="text.primary">{row.duty_time || "—"}</Typography>
                      </Typography>
                    </Box>
                    {row.notes && (
                      <Box sx={{ mt: 1.5, p: 1, bgcolor: "grey.50", borderRadius: 1 }}>
                        <Typography variant="caption" display="block" sx={{ color: secondaryColor }}>
                          หมายเหตุ: {row.notes}
                        </Typography>
                      </Box>
                    )}
                  </Card>
                ))}
                {schedPag && schedPag.last_page > 1 && (
                  <Box sx={{ display: "flex", justifyContent: "center", gap: 2, mt: 2 }}>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={schedPag.current_page <= 1} onClick={() => { const p = schedPag.current_page - 1; setSchedPage(p); load({ sched_page: p }); }}>ก่อนหน้า</Button>
                    <Typography variant="caption" fontWeight={600} sx={{ alignSelf: "center", color: "text.secondary" }}>{schedPag.current_page} / {schedPag.last_page}</Typography>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={schedPag.current_page >= schedPag.last_page} onClick={() => { const p = schedPag.current_page + 1; setSchedPage(p); load({ sched_page: p }); }}>ถัดไป</Button>
                  </Box>
                )}
              </Box>
            )}

            {tab === 1 && (
              <Box>
                {(payload.attendances?.items || []).length === 0 && (
                  <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 4 }}>ไม่มีข้อมูลการเข้างาน</Typography>
                )}
                {(payload.attendances?.items || []).map((row: any) => (
                  <Card
                    key={row.id}
                    variant="outlined"
                    sx={{ p: 2, mb: 1.5, borderRadius: 3, cursor: "pointer", borderColor: "grey.200", "&:hover": { borderColor: "primary.main", bgcolor: "primary.50" }, transition: "all 0.2s" }}
                    onClick={() => navigate(`${CLIENT_ATTENDANCES_PATH}/${row.id}`)}
                  >
                    <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                      <Box>
                        <Typography fontWeight={700} sx={{ color: labelColor, fontSize: "0.95rem", display: "flex", alignItems: "center", gap: 0.5, mb: 0.5 }}>
                          <CorporateFare fontSize="small" color="action" /> {row.client_location}
                        </Typography>
                        <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                          <AccessTime sx={{ fontSize: 16 }} /> {row.date} | <Typography component="span" fontWeight={600} color="text.primary">{row.start_time} – {row.end_time}</Typography>
                        </Typography>
                      </Box>
                      <ChevronLeft sx={{ transform: "rotate(180deg)", color: "action.active" }} />
                    </Box>
                  </Card>
                ))}
                {attPag && attPag.last_page > 1 && (
                  <Box sx={{ display: "flex", justifyContent: "center", gap: 2, mt: 2 }}>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={attPag.current_page <= 1} onClick={() => { const p = attPag.current_page - 1; setAttPage(p); load({ att_page: p }); }}>ก่อนหน้า</Button>
                    <Typography variant="caption" fontWeight={600} sx={{ alignSelf: "center", color: "text.secondary" }}>{attPag.current_page} / {attPag.last_page}</Typography>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={attPag.current_page >= attPag.last_page} onClick={() => { const p = attPag.current_page + 1; setAttPage(p); load({ att_page: p }); }}>ถัดไป</Button>
                  </Box>
                )}
              </Box>
            )}

            {tab === 2 && (
              <Box>
                {(payload.spot_check_groups?.items || []).length === 0 && (
                  <Typography variant="body2" color="text.secondary" align="center" sx={{ py: 4 }}>ไม่มีข้อมูลการตรวจจุด</Typography>
                )}
                {(payload.spot_check_groups?.items || []).map((g: any) => {
                  const qs = new URLSearchParams({
                    guard_id: String(g.guard_id),
                    client_location_id: String(g.client_location_id),
                    date: g.date,
                  });
                  return (
                    <Card key={`${g.guard_id}-${g.client_location_id}-${g.date}`} variant="outlined" sx={{ p: 2, mb: 1.5, borderRadius: 3, borderColor: g.has_abnormal ? "error.light" : "grey.200" }}>
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", mb: 1 }}>
                        <Typography fontWeight={700} sx={{ color: labelColor, fontSize: "0.95rem", display: "flex", alignItems: "center", gap: 0.5 }}>
                          <CorporateFare fontSize="small" color="action" /> {g.site_name}
                        </Typography>
                        <Chip
                          size="small"
                          label={g.has_abnormal ? "ผิดปกติ" : "ปกติ"}
                          color={g.has_abnormal ? "error" : "success"}
                          sx={{ height: 20, fontSize: "0.7rem", fontWeight: 600 }}
                        />
                      </Box>
                      <Divider sx={{ my: 1, borderStyle: "dashed" }} />
                      <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                        <Box>
                          <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5, mb: 0.5 }}>
                            <Event sx={{ fontSize: 16 }} /> {g.date_display}
                          </Typography>
                          <Typography variant="body2" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                            <AccessTime sx={{ fontSize: 16 }} /> <Typography component="span" fontWeight={600} color="text.primary">{g.shift_text}</Typography>
                          </Typography>
                        </Box>
                        <Button
                          size="small"
                          variant={g.has_abnormal ? "contained" : "outlined"}
                          color={g.has_abnormal ? "error" : "primary"}
                          sx={{ borderRadius: 2, textTransform: "none", boxShadow: "none" }}
                          onClick={() => navigate(`${CLIENT_SPOT_CHECK_DETAIL_PATH}?${qs.toString()}`)}
                        >
                          รายละเอียด
                        </Button>
                      </Box>
                    </Card>
                  );
                })}
                {spotPag && spotPag.last_page > 1 && (
                  <Box sx={{ display: "flex", justifyContent: "center", gap: 2, mt: 2 }}>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={spotPag.current_page <= 1} onClick={() => { const p = spotPag.current_page - 1; setSpotPage(p); load({ spot_page: p }); }}>ก่อนหน้า</Button>
                    <Typography variant="caption" fontWeight={600} sx={{ alignSelf: "center", color: "text.secondary" }}>{spotPag.current_page} / {spotPag.last_page}</Typography>
                    <Button size="small" variant="outlined" sx={{ borderRadius: 2 }} disabled={spotPag.current_page >= spotPag.last_page} onClick={() => { const p = spotPag.current_page + 1; setSpotPage(p); load({ spot_page: p }); }}>ถัดไป</Button>
                  </Box>
                )}
              </Box>
            )}
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientGuardActivity;
