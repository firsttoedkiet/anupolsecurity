import React, { useContext, useEffect, useMemo, useState } from "react";
import {
  Box,
  Typography,
  Paper,
  LinearProgress,
  List,
  ListItem,
  Divider,
} from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import * as Icons from "@mui/icons-material";
import { useNavigate } from "react-router-dom";
import { HttpContext, MainContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";

type DriverComplaint = {
  id: number;
  title: string;
  category: string | null;
  qcp_type: string | null;
  qcp_code: string | null;
  severity: string | null;
  status: string | null;
  submission_date: string | null;
  created_at: string | null;
};

const DriverComplaints: React.FC = () => {
  const navigate = useNavigate();
  const { Get, ErrorResponse } = useContext(HttpContext);
  const { auth } = useContext(MainContext) as {
    auth?: { user?: { name?: string; profile_image?: string } };
  };

  const [items, setItems] = useState<DriverComplaint[]>([]);
  const [loading, setLoading] = useState<boolean>(false);

  const grouped = useMemo(() => {
    const map = new Map<
      string,
      { category: string; count: number; latestId: number }
    >();
    for (const c of items) {
      const key = (c.category || "อื่น ๆ").trim();
      const current = map.get(key);
      if (current) {
        current.count += 1;
      } else {
        map.set(key, { category: key, count: 1, latestId: c.id });
      }
    }
    return Array.from(map.values());
  }, [items]);

  useEffect(() => {
    const fetchComplaints = async () => {
      setLoading(true);
      try {
        const res = await Get("driver/complaints");
        const data = res?.data?.data as DriverComplaint[] | undefined;
        setItems(Array.isArray(data) ? data : []);
      } catch (err) {
        const msg = ErrorResponse?.(err) || "ไม่สามารถโหลดรายการร้องเรียนได้";
        console.error(msg, err);
      } finally {
        setLoading(false);
      }
    };

    fetchComplaints();
  }, [Get, ErrorResponse]);

  const handleBackStep = () => navigate(-1);
  const handleSettingClick = () => navigate(GUARD_PROFILE_PATH);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBackButton={true}
      onBackClick={handleBackStep}
      showSubmitButton={false}
      showBackgroundCircles={true}
      onSettingClick={handleSettingClick}
      containerSx={{
        backgroundColor: "#f9f9f9",
      }}
      contentSx={{
        pt: 4,
        justifyContent: "flex-start",
        alignItems: "flex-start",
        overflowY: "auto",
      }}
    >
      <ProfileComponent
        profileImage={auth?.user?.profile_image || profileImage}
        userName={auth?.user?.name || "ผู้ขับรถ"}
        showName={true}
        greeting="รายการร้องเรียน"
        containerSx={{ mt: 2, ml: 10, mb: 2 }}
      />

      <Paper
        elevation={1}
        sx={{
          width: "100%",
          borderRadius: 3,
          p: 3,
          my: 1,
        }}
      >
        <Typography
          sx={{
            fontWeight: "bold",
            mb: 2,
            textAlign: "center",
            color: "#555",
          }}
        >
          รายการร้องเรียน
        </Typography>

        {loading ? (
          <Box sx={{ py: 3, display: "flex", justifyContent: "center" }}>
            <LinearProgress sx={{ width: "80%" }} />
          </Box>
        ) : grouped.length === 0 ? (
          <Typography align="center" sx={{ py: 2, color: "#777" }}>
            ยังไม่มีรายการร้องเรียน
          </Typography>
        ) : (
          <List sx={{ p: 0 }}>
            {grouped.map((g, idx) => (
              <React.Fragment key={g.category}>
                <ListItem
                  button
                  onClick={() => navigate(`/driver/complaints/${g.latestId}`)}
                  sx={{
                    px: 1,
                  }}
                >
                  <Box
                    sx={{
                      display: "flex",
                      alignItems: "center",
                      gap: 1,
                      width: "100%",
                      justifyContent: "space-between",
                    }}
                  >
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        gap: 1,
                      }}
                    >
                      <Icons.VerifiedUserOutlined
                        sx={{ color: "#607D8B", fontSize: 22 }}
                      />
                      <Typography
                        sx={{
                          fontSize: 14,
                          fontWeight: 600,
                          color: "#000066",
                        }}
                      >
                        {g.category}
                      </Typography>
                    </Box>
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        gap: 1,
                      }}
                    >
                      <Box
                        sx={{
                          minWidth: 28,
                          height: 22,
                          borderRadius: 999,
                          bgcolor: "#E3F2FD",
                          display: "flex",
                          alignItems: "center",
                          justifyContent: "center",
                        }}
                      >
                        <Typography
                          sx={{
                            fontSize: 12,
                            fontWeight: 600,
                            color: "#1565C0",
                          }}
                        >
                          {g.count}
                        </Typography>
                      </Box>
                      <Icons.ChevronRight sx={{ color: "#BDBDBD" }} />
                    </Box>
                  </Box>
                </ListItem>
                {idx < grouped.length - 1 && <Divider sx={{ my: 0.5 }} />}
              </React.Fragment>
            ))}
          </List>
        )}
      </Paper>
    </AppLayout>
  );
};

export default DriverComplaints;


