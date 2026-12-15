import {
  Box,
  Button,
  Card,
  Chip,
  CircularProgress,
  Collapse,
  TextField,
  Typography,
  Divider,
} from "@mui/material";
import {
  ChevronRight,
  ExpandLess,
  ExpandMore,
  Map as MapIcon,
  Person,
  Event,
  Dashboard,
  LocationOn,
  AssignmentInd,
  CorporateFare,
} from "@mui/icons-material";
import { useCallback, useContext, useEffect, useMemo, useState } from "react";
import { useNavigate, useSearchParams } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import { HttpContext, MainContext } from "@/context/Context";
import {
  CLIENT_HOME_PATH,
  CLIENT_OVERVIEW_GUARD_PATH,
  CLIENT_OVERVIEW_LOCATION_PATH,
} from "@/constants/clientPaths";
import { useEmployeePortalTheme } from "@/Client/useEmployeePortalTheme";

function todayYmd(): string {
  const d = new Date();
  const y = d.getFullYear();
  const m = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${y}-${m}-${day}`;
}

function isValidYmd(s: string): boolean {
  return /^\d{4}-\d{2}-\d{2}$/.test(s) && !Number.isNaN(Date.parse(s + "T12:00:00"));
}

function statusLabelTh(status: string): string {
  if (status === "active") return "กำลังปฏิบัติงาน";
  if (status === "ended") return "สิ้นสุดแล้ว";
  if (status === "upcoming") return "ยังไม่ถึงกำหนด";
  if (status === "legacy") return "ไม่ระบุช่วงวันที่";
  return status;
}

function statusChipColor(
  status: string
): "success" | "default" | "info" | "warning" {
  if (status === "active") return "success";
  if (status === "ended") return "default";
  if (status === "upcoming") return "info";
  return "warning";
}

interface SiteRow {
  id: number;
  site_name?: string | null;
  location?: string | null;
  site_instruction_preview?: string | null;
}

interface OfficerRow {
  scheduling_id: number;
  guard?: {
    id: number;
    name?: string;
  } | null;
  location?: { id: number; site_name?: string; location?: string } | null;
  assignment_status: string;
}

interface OverviewPayload {
  assignment_view_date: string;
  guard_activity_date_from: string;
  guard_activity_date_to: string;
  parameter_zone: { id: number; name: string } | null;
  sites: SiteRow[];
  assigned_officers: OfficerRow[];
}

const ClientOverview = () => {
  const navigate = useNavigate();
  const [searchParams, setSearchParams] = useSearchParams();
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { AddAlert }: any = useContext(MainContext);
  const { labelColor, secondaryColor, pageBg } = useEmployeePortalTheme();
  const paramDate = searchParams.get("assignment_date");
  const assignmentDate = useMemo(() => {
    if (paramDate && isValidYmd(paramDate)) return paramDate;
    return todayYmd();
  }, [paramDate]);

  const [loading, setLoading] = useState(true);
  const [data, setData] = useState<OverviewPayload | null>(null);
  const [openSites, setOpenSites] = useState(true);
  const [openOfficers, setOpenOfficers] = useState(true);

  const setFilterDate = useCallback(
    (d: string) => {
      if (!isValidYmd(d)) {
        AddAlert("รูปแบบวันที่ไม่ถูกต้อง", "error");
        return;
      }
      setSearchParams(
        (prev) => {
          const next = new URLSearchParams(prev);
          next.set("assignment_date", d);
          return next;
        },
        { replace: true }
      );
    },
    [AddAlert, setSearchParams]
  );

  // ยังไม่มี query หรือวันที่ไม่ valid → บันทึกค่าเริ่มต้น (วันนี้) ลง URL
  useEffect(() => {
    if (!paramDate || !isValidYmd(paramDate)) {
      setSearchParams(
        (prev) => {
          const next = new URLSearchParams(prev);
          next.set("assignment_date", todayYmd());
          return next;
        },
        { replace: true }
      );
    }
  }, [paramDate, setSearchParams]);

  const load = useCallback(async () => {
    if (!isValidYmd(assignmentDate)) {
      return;
    }
    setLoading(true);
    try {
      const res = await Get(
        `client-portal/overview?assignment_date=${encodeURIComponent(assignmentDate.trim())}`
      );
      if (res?.data?.status === "success" && res?.data?.data) {
        setData(res.data.data as OverviewPayload);
      } else {
        setData(null);
        AddAlert(res?.data?.message || "ไม่พบข้อมูล", "warning");
      }
    } catch (e) {
      AddAlert(ErrorResponse(e), "error");
      setData(null);
    } finally {
      setLoading(false);
    }
  }, [AddAlert, ErrorResponse, Get, assignmentDate]);

  useEffect(() => {
    void load();
  }, [load]);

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
      showHomeButton={true}
      showBottomNav={true}
      homePath={CLIENT_HOME_PATH}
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
        <Box sx={{ mb: 3, mt: 2 }}>
          <Typography variant="h5" fontWeight={800} sx={{ color: labelColor, display: "flex", alignItems: "center", gap: 1 }}>
            <Dashboard fontSize="medium" color="primary" /> ภาพรวมไซต์ / รปภ.
          </Typography>
          <Typography variant="body2" sx={{ color: secondaryColor, mt: 0.5 }}>
            แสดงรายการองค์กรและรปภ. ที่อยู่ในความดูแลของท่าน
          </Typography>
        </Box>

        <Card elevation={0} sx={{ p: 2, mb: 3, borderRadius: 3, border: "1px solid", borderColor: "divider", boxShadow: "0 4px 12px rgba(0,0,0,0.03)" }}>
          <Typography variant="subtitle2" fontWeight={700} sx={{ mb: 1.5, display: "flex", alignItems: "center", gap: 1, color: labelColor }}>
            <Event fontSize="small" color="primary" />
            ข้อมูลการมอบหมาย ณ วันที่
          </Typography>
          <Box sx={{ display: "flex", flexWrap: "wrap", gap: 1.5, alignItems: "center" }}>
            <TextField
              type="date"
              size="small"
              value={assignmentDate}
              onChange={(e) => {
                const v = e.target.value;
                if (v && isValidYmd(v)) setFilterDate(v);
              }}
              InputProps={{ sx: { borderRadius: 2 } }}
              sx={{ flexGrow: 1, minWidth: "140px" }}
            />
            <Box sx={{ display: "flex", gap: 1, flexWrap: "wrap" }}>
              <Button
                variant="outlined"
                size="small"
                onClick={() => setFilterDate(todayYmd())}
                disabled={loading}
                sx={{ borderRadius: 2, textTransform: "none" }}
              >
                วันนี้
              </Button>
              <Button
                variant="contained"
                size="small"
                onClick={() => void load()}
                disabled={loading}
                sx={{ borderRadius: 2, textTransform: "none", boxShadow: "none" }}
              >
                รีเฟรช
              </Button>
            </Box>
          </Box>
        </Card>

        {loading && (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress size={32} thickness={4} />
          </Box>
        )}

        {!loading && data && (
          <>
            {data.parameter_zone && (
              <Box sx={{ mb: 3 }}>
                <Typography variant="caption" fontWeight={600} color="text.secondary" sx={{ ml: 1, mb: 0.5, display: "block", textTransform: "uppercase", letterSpacing: 0.5 }}>
                  โซนที่รับผิดชอบ
                </Typography>
                <Card elevation={0} sx={{ p: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", bgcolor: "primary.50", display: "flex", alignItems: "center", gap: 1.5 }}>
                  <Box sx={{ bgcolor: "primary.main", p: 1, borderRadius: 2, display: "flex" }}>
                    <MapIcon sx={{ color: "white", fontSize: 20 }} />
                  </Box>
                  <Typography variant="subtitle1" fontWeight={700} color="primary.900">
                    {data.parameter_zone.name}
                  </Typography>
                </Card>
              </Box>
            )}

            <Card
              elevation={0}
              sx={{ mb: 2.5, borderRadius: 3, border: "1px solid", borderColor: "divider", boxShadow: "0 2px 8px rgba(0,0,0,0.02)", overflow: "hidden" }}
            >
              <Box
                onClick={() => setOpenSites((v) => !v)}
                role="button"
                sx={{
                  p: 2,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "space-between",
                  cursor: "pointer",
                  bgcolor: openSites ? "grey.50" : "transparent",
                  transition: "background-color 0.2s"
                }}
              >
                <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                  <CorporateFare color="primary" />
                  <Typography fontWeight={700} sx={{ color: labelColor }}>รายการไซต์ ({data.sites.length})</Typography>
                </Box>
                {openSites ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openSites}>
                <Divider />
                <Box sx={{ p: 2, pt: 1.5 }}>
                  {data.sites.length === 0 && (
                    <Typography variant="body2" color="text.secondary" sx={{ textAlign: "center", py: 2 }}>
                      ไม่มีไซต์ที่รับผิดชอบ
                    </Typography>
                  )}
                  {data.sites.map((s) => (
                    <Card
                      key={s.id}
                      variant="outlined"
                      sx={{
                        mb: 1.5,
                        p: 1.5,
                        borderRadius: 2.5,
                        "&:last-child": { mb: 0 },
                        borderColor: "grey.200",
                        transition: "border-color 0.2s",
                        "&:hover": { borderColor: "primary.main" }
                      }}
                    >
                      <Box sx={{ display: "flex", justifyContent: "space-between", gap: 2, alignItems: "center" }}>
                        <Box sx={{ minWidth: 0, flex: 1 }}>
                          <Typography fontWeight={700} noWrap sx={{ color: labelColor, fontSize: "0.95rem" }}>
                            {s.site_name || s.location || "ไซต์"}
                          </Typography>
                          {s.location && (
                            <Typography variant="caption" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5, mt: 0.5 }} noWrap>
                              <LocationOn sx={{ fontSize: 14 }} /> {s.location}
                            </Typography>
                          )}
                        </Box>
                        <Button
                          size="small"
                          variant="contained"
                          color="primary"
                          sx={{ minWidth: "40px", width: "40px", height: "40px", p: 0, borderRadius: 2, boxShadow: "none" }}
                          onClick={() => navigate(`${CLIENT_OVERVIEW_LOCATION_PATH}/${s.id}`)}
                        >
                          <ChevronRight />
                        </Button>
                      </Box>
                    </Card>
                  ))}
                </Box>
              </Collapse>
            </Card>

            <Card
              elevation={0}
              sx={{ mb: 2, borderRadius: 3, border: "1px solid", borderColor: "divider", boxShadow: "0 2px 8px rgba(0,0,0,0.02)", overflow: "hidden" }}
            >
              <Box
                onClick={() => setOpenOfficers((v) => !v)}
                role="button"
                sx={{
                  p: 2,
                  display: "flex",
                  alignItems: "center",
                  justifyContent: "space-between",
                  cursor: "pointer",
                  bgcolor: openOfficers ? "grey.50" : "transparent",
                  transition: "background-color 0.2s"
                }}
              >
                <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                  <AssignmentInd color="primary" />
                  <Typography fontWeight={700} sx={{ color: labelColor }}>
                    รปภ. ที่มอบหมาย ({data.assigned_officers.length})
                  </Typography>
                </Box>
                {openOfficers ? <ExpandLess color="action" /> : <ExpandMore color="action" />}
              </Box>
              <Collapse in={openOfficers}>
                <Divider />
                <Box sx={{ p: 2, pt: 1.5 }}>
                  {data.assigned_officers.length === 0 && (
                    <Typography variant="body2" color="text.secondary" sx={{ textAlign: "center", py: 2 }}>
                      ยังไม่มีรายการมอบหมาย ณ วันที่เลือก
                    </Typography>
                  )}
                  {data.assigned_officers.map((row) => {
                    const g = row.guard;
                    if (!g?.id) return null;
                    const locLabel = row.location?.site_name || row.location?.location || "—";
                    return (
                      <Card
                        key={row.scheduling_id}
                        variant="outlined"
                        sx={{
                          mb: 1.5,
                          p: 1.5,
                          borderRadius: 2.5,
                          "&:last-child": { mb: 0 },
                          borderColor: "grey.200",
                          position: "relative",
                          overflow: "hidden"
                        }}
                      >
                        <Box
                          sx={{
                            display: "flex",
                            flexDirection: "column",
                            gap: 1.5,
                          }}
                        >
                          <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", gap: 1 }}>
                            <Box sx={{ display: "flex", alignItems: "center", gap: 1.5 }}>
                              <Box sx={{ width: 40, height: 40, borderRadius: "50%", bgcolor: "grey.100", display: "flex", alignItems: "center", justifyContent: "center" }}>
                                <Person sx={{ color: "grey.500" }} />
                              </Box>
                              <Box>
                                <Typography fontWeight={700} sx={{ color: labelColor, fontSize: "0.95rem" }}>
                                  {g.name || "—"}
                                </Typography>
                                <Chip
                                  size="small"
                                  label={statusLabelTh(row.assignment_status)}
                                  color={statusChipColor(row.assignment_status)}
                                  sx={{ height: 20, fontSize: "0.7rem", fontWeight: 600, mt: 0.5 }}
                                />
                              </Box>
                            </Box>
                          </Box>
                          
                          <Divider sx={{ borderStyle: "dashed" }} />
                          
                          <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                            <Typography variant="caption" color="text.secondary" sx={{ display: "flex", alignItems: "center", gap: 0.5 }}>
                              <CorporateFare sx={{ fontSize: 14 }} /> {locLabel}
                            </Typography>
                            <Button
                              size="small"
                              variant="text"
                              endIcon={<ChevronRight />}
                              sx={{ fontWeight: 600, textTransform: "none", p: 0, minWidth: "auto" }}
                              onClick={() => {
                                const qs = new URLSearchParams({
                                  from: data.guard_activity_date_from,
                                  to: data.guard_activity_date_to,
                                });
                                navigate(`${CLIENT_OVERVIEW_GUARD_PATH}/${g.id}?${qs.toString()}`);
                              }}
                            >
                              กิจกรรม
                            </Button>
                          </Box>
                        </Box>
                      </Card>
                    );
                  })}
                </Box>
              </Collapse>
            </Card>
          </>
        )}
      </Box>
    </AppLayout>
  );
};

export default ClientOverview;
