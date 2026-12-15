import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  Paper,
  LinearProgress,
  Button,
  List,
  ListItem,
  Divider,
} from "@mui/material";
import Rating from "@mui/material/Rating";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { MainContext, HttpContext } from "@/context/Context";
import { GUARD_PROFILE_PATH } from "@/constants/guardPaths";
import { useNavigate } from "react-router-dom";
import * as Icons from "@mui/icons-material";

type RatingSummary = {
  average: number;
  total: number;
  distribution: { [k: number]: number };
};

const DriverRatings = () => {
  const navigate = useNavigate();
  const ctx = useContext(MainContext) as {
    auth?: { user?: { id?: number; name?: string; profile_image?: string } };
  };
  const auth = ctx.auth;
  const { Get, ErrorResponse } = useContext(HttpContext);

  const [summary, setSummary] = useState<RatingSummary | null>(null);
  // รวม tag เป็นสถิติ ใช้แสดงหน้ารีวิวคนขับ
  const [tagStats, setTagStats] = useState<{ label: string; count: number }[]>(
    []
  );
  const [showTags, setShowTags] = useState(false);
  const [loading, setLoading] = useState<boolean>(false);

  useEffect(() => {
    const driverId = auth?.user?.id;
    if (!driverId) return;

    setLoading(true);
    Get(`ratings/driver/${driverId}/reviews`)
      .then(
        (
          res:
            | {
                data?: {
                  data?: {
                    summary?: RatingSummary;
                    reviews?: { meta?: { tags?: string[] } }[];
                  };
                };
              }
            | null
        ) => {
          const data = res?.data?.data;
          if (data?.summary) {
            setSummary(data.summary as RatingSummary);
          } else {
            setSummary(null);
          }

          const list = (data?.reviews || []) as { meta?: { tags?: string[] } }[];

          // รวม tag เป็นจำนวนโหวตต่อแท็ก
          const counts: Record<string, number> = {};
          for (const r of list) {
            const tags: string[] = Array.isArray(r.meta?.tags)
              ? r.meta!.tags
              : [];
            for (const t of tags) {
              const key = t.trim();
              if (!key) continue;
              counts[key] = (counts[key] || 0) + 1;
            }
          }
          const stats = Object.entries(counts).map(([label, count]) => ({
            label,
            count,
          }));
          setTagStats(stats);
        }
      )
      .catch((err: unknown) => {
        const msg = ErrorResponse?.(err) || "ไม่สามารถโหลดข้อมูลการประเมินได้";
        console.error(msg, err);
      })
      .finally(() => setLoading(false));
  }, [Get, ErrorResponse, auth?.user?.id]);

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showBackButton={true}
      onBackClick={() => navigate(-1)}
      showSetting={true}
      onSettingClick={() => navigate(GUARD_PROFILE_PATH)}
      showBackgroundCircles={true}
      containerSx={{ backgroundColor: "#f5f5f5" }}
      contentSx={{
        pt: 4,
        pb: 8,
        justifyContent: "flex-start",
        alignItems: "center",
        overflowY: "auto",
      }}
    >
      <ProfileComponent
        profileImage={auth?.user?.profile_image || profileImage}
        userName={auth?.user?.name || "สมชาย ใจดี"}
        showName={true}
        greeting="ผลการประเมินของคุณ"
        containerSx={{ mt: 2, mb: 2 }}
      />

      <Paper
        elevation={1}
        sx={{
          width: "100%",
          maxWidth: 480,
          borderRadius: 3,
          p: 3,
          my: 3,
        }}
      >
        <Typography
          sx={{
            fontWeight: "bold",
            textAlign: "center",
            color: "#1a73e8",
            fontSize: 18,
            mb: 2,
          }}
        >
          ผลการประเมินของคุณ
        </Typography>

        {loading ? (
          <Box sx={{ py: 3, display: "flex", justifyContent: "center" }}>
            <LinearProgress sx={{ width: "80%" }} />
          </Box>
        ) : !summary || summary.total === 0 ? (
          <Typography align="center" sx={{ py: 2, color: "#777" }}>
            ยังไม่มีการประเมิน
          </Typography>
        ) : (
          <>
            <Box
              sx={{
                display: "flex",
                alignItems: "center",
                justifyContent: "center",
                gap: 1,
                mb: 2,
              }}
            >
              <Rating
                name="driver-rating-average"
                value={summary.average}
                precision={0.1}
                readOnly
              />
              <Typography sx={{ fontWeight: "bold", fontSize: 18 }}>
                {summary.average.toFixed(1)}
              </Typography>
              <Typography sx={{ fontSize: 12, color: "#777" }}>
                ({summary.total} ratings)
              </Typography>
            </Box>

            <Box sx={{ maxWidth: 320, mx: "auto", mb: 2 }}>
              {[5, 4, 3, 2, 1].map((score) => (
                <Box
                  key={score}
                  sx={{
                    display: "flex",
                    alignItems: "center",
                    gap: 1,
                    mb: 0.5,
                  }}
                >
                  <Typography sx={{ width: 16, fontSize: 12 }}>
                    {score}
                  </Typography>
                  <Box sx={{ flex: 1 }}>
                    <LinearProgress
                      variant="determinate"
                      value={summary.distribution[score] || 0}
                      sx={{
                        height: 6,
                        borderRadius: 3,
                        "& .MuiLinearProgress-bar": {
                          backgroundColor: "#4caf50",
                        },
                      }}
                    />
                  </Box>
                  <Typography
                    sx={{ width: 36, fontSize: 11, textAlign: "right" }}
                  >
                    {(summary.distribution[score] || 0).toString()}%
                  </Typography>
                </Box>
              ))}
            </Box>
            <Box sx={{ display: "flex", justifyContent: "center" }}>
              <Button
                variant="outlined"
                size="small"
                onClick={() => setShowTags((prev) => !prev)}
                sx={{
                  borderRadius: 999,
                  px: 3,
                  textTransform: "none",
                  fontSize: 13,
                  mt: 1,
                  display: "flex",
                  alignItems: "center",
                  gap: 0.5,
                }}
                disabled={tagStats.length === 0}
                endIcon={
                  showTags ? (
                    <Icons.ExpandLess fontSize="small" />
                  ) : (
                    <Icons.ExpandMore fontSize="small" />
                  )
                }
              >
                View reviews
              </Button>
            </Box>
          </>
        )}
      </Paper>

      {showTags && (
        <Paper
          elevation={1}
          sx={{
            width: "100%",
            maxWidth: 480,
            borderRadius: 3,
            p: 2,
          }}
        >
          <Typography
            sx={{
              fontWeight: "bold",
              textAlign: "center",
              color: "#1a237e",
              fontSize: 16,
              mb: 1.5,
            }}
          >
            รีวิวคนขับ
          </Typography>

          {loading ? (
            <Box sx={{ py: 2 }}>
              <LinearProgress />
            </Box>
          ) : tagStats.length === 0 ? (
            <Typography align="center" sx={{ py: 2, color: "#777" }}>
              ยังไม่มีรีวิวแท็ก
            </Typography>
          ) : (
            <List>
              {tagStats.map((t, idx) => (
                <Box key={t.label}>
                  <ListItem
                    sx={{
                      py: 1,
                      px: 1,
                    }}
                  >
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        justifyContent: "space-between",
                        width: "100%",
                      }}
                    >
                      <Box sx={{ display: "flex", alignItems: "center", gap: 1 }}>
                        <Icons.ShieldOutlined
                          sx={{ fontSize: 18, color: "#4caf50" }}
                        />
                        <Typography sx={{ fontSize: 14, color: "#333" }}>
                          {t.label}
                        </Typography>
                      </Box>
                      <Typography sx={{ fontSize: 13, color: "#555" }}>
                        {t.count} โหวต
                      </Typography>
                    </Box>
                  </ListItem>
                  {idx < tagStats.length - 1 && <Divider />}
                </Box>
              ))}
            </List>
          )}
        </Paper>
      )}
    </AppLayout>
  );
};

export default DriverRatings;


