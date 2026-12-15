// src/pages/appeal/RateDriver.tsx
import {
  Box,
  Typography,
  Button,
  Rating,
  Divider,
  TextField,
  CircularProgress,
  Chip,
  Link,
} from "@mui/material";
import { useEffect, useState, useContext, useMemo } from "react";
import { useParams, useNavigate } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { HttpContext, MainContext } from "@/context/Context";

type Dist = { [k: number]: number }; // ไม่ใช้แสดง แต่ยังรับมาจาก init ได้

interface InitData {
  detail: {
    id: number;
    booking_type: string | null;
    booking_time: string | null;
    route_name: string | null;
    finished_at: string | null;
  } | null;
  vehicle: { id: number; plate: string | null; type_name: string | null } | null;
  driver: { id: number; name: string | null; profile_image: string | null; phone: string | null } | null;
  my_rating: { score: number; comment: string | null } | null;
  summary: { average: number; total: number; distribution: Dist };
}

const QUICK_TAGS = ["บริการดี", "สุภาพ", "ตรงต่อเวลา"];

const RateDriver = () => {
  const { busId } = useParams(); // detailId
  const navigate = useNavigate();
  const { Get, Post } = useContext(HttpContext);
  const { auth, AddAlert } = useContext(MainContext);

  const [loading, setLoading] = useState(true);
  const [init, setInit] = useState<InitData | null>(null);

  const [score, setScore] = useState<number | null>(null);
  const [comment, setComment] = useState<string>("");
  const [selectedTags, setSelectedTags] = useState<string[]>([]);

  useEffect(() => {
    if (!busId) return;
    setLoading(true);
    Get(`ratings/init/${busId}`)
      .then((res: any) => {
        if (res?.data?.success) {
          const data: InitData = res.data.data;
          setInit(data);
          // preload ถ้าเคยให้ไว้
          if (data.my_rating) {
            setScore(data.my_rating.score);
            setComment(data.my_rating.comment ?? "");
            setSelectedTags(data.my_rating.tags ?? []);
          }
        } else {
          AddAlert(res?.data?.message || "ไม่สามารถโหลดข้อมูลได้", "error");
        }
      })
      .catch((e: any) => {
        console.error(e);
        AddAlert("เกิดข้อผิดพลาดในการโหลดข้อมูล", "error");
      })
      .finally(() => setLoading(false));
  }, [busId, Get, AddAlert]);

  const toggleTag = (t: string) => {
    setSelectedTags((prev) =>
      prev.includes(t) ? prev.filter((x) => x !== t) : [...prev, t]
    );
  };

  const handleSubmit = () => {
    if (!busId) return;
    if (!score) {
      AddAlert("กรุณาเลือกคะแนน (อย่างน้อย 1 ดาว)", "warning");
      return;
    }
    Post("ratings", {
      detail_id: Number(busId),
      score,
      comment: comment?.trim() || null,
      // ส่ง tags ไปเก็บใน meta (ฝั่ง backend รองรับได้ตามหมายเหตุด้านล่าง)
      tags: selectedTags,
    })
      .then((res: any) => {
        if (res?.data?.success) {
          AddAlert("บันทึกคะแนนเรียบร้อย", "success");
          // กลับหน้าก่อน หรืออยู่หน้าเดิมก็ได้
          // navigate(-1);
        } else {
          AddAlert(res?.data?.message || "บันทึกไม่สำเร็จ", "error");
        }
      })
      .catch((e: any) => {
        console.error(e);
        AddAlert("เกิดข้อผิดพลาดในการบันทึกคะแนน", "error");
      });
  };

  // ปุ่ม view: ไปหน้าแสดงคะแนนรวมของคนขับ (ใช้ route เดิมของคุณ)
  const handleViewSummary = () => {
    const driverId = init?.driver?.id;
    if (!driverId) return;
    // คุณมีเส้นทาง: <Route path="/appeal/review/show/:id" element={<ShowReviewDriver />} />
    navigate(`/appeal/review/rating-summary/${driverId}`);
  };

  const driverName = init?.driver?.name ?? "-";
  const vehiclePlate = init?.vehicle?.plate ?? "-";
  const vehicleType = init?.vehicle?.type_name ?? "-";
  const avatar = init?.driver?.profile_image || profileImage;

  return (
    <Box sx={{ bgcolor: "#fff", minHeight: "100vh" }}>
      <AppLayout showLogo={false} showHeader={true} containerSx={{ minHeight: "100vh", overflowY: "auto" }}>
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          userName={auth?.user?.name || "ผู้ใช้"}
          greeting="สวัสดี"
          showEdit={true}
          showHistoryButton={true}
          containerSx={{ mb: 2 }}
        />

        <Box
          sx={{
            width: "100%",
            maxWidth: 500,
            mx: "auto",
            bgcolor: "#fff",
            borderRadius: 3,
            boxShadow: 1,
            px: 5,
            py: 2,
            mb: 4,
            mt: 8,
            border: "1px solid #e0e0e0",
          }}
        >
          <Typography variant="h6" sx={{ fontWeight: "bold", color: "#1A237E", mt: 1, textAlign: "center" }}>
            ให้คะแนนคนขับ
          </Typography>

          {loading ? (
            <Box sx={{ textAlign: "center", py: 4 }}>
              <CircularProgress />
            </Box>
          ) : !init ? (
            <Box sx={{ textAlign: "center", py: 4 }}>
              <Typography color="error">ไม่พบข้อมูล</Typography>
            </Box>
          ) : (
            <>
              {/* Avatar */}
              <Box sx={{ display: "flex", justifyContent: "center", mb: 2, mt: 1 }}>
                <ProfileComponent
                  profileImage={avatar}
                  showName={false}
                  centerLayout={true}
                  showEdit={false}
                  statusColor="#44b700"
                  avatarSize="90px"
                  containerSx={{ px: 0, mb: 0, justifyContent: "center", width: "auto" }}
                />
              </Box>

              <Divider sx={{ my: 2, mx: 2 }} />

              {/* Driver + Vehicle */}
              <Box sx={{ textAlign: "left", mb: 1, px: 2 }}>
                <Typography sx={{ fontWeight: "bold", fontSize: 16, color: "#1A237E" }}>
                  {driverName}
                </Typography>
                <Typography sx={{ fontSize: 14, color: "#1A237E" }}>
                  ทะเบียน: {vehiclePlate}
                </Typography>
                <Typography sx={{ fontSize: 14, color: "#1A237E" }}>
                  ประเภทรถ: {vehicleType}
                </Typography>
              </Box>

              <Divider sx={{ my: 2, mx: 2 }} />

              {/* Rating stars + view link */}
              <Box sx={{ px: 2, mb: 1 }}>
                <Box sx={{ display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                  <Typography></Typography>
                  <Link
                    component="button"
                    variant="body2"
                    onClick={handleViewSummary}
                    sx={{ color: "#3f51b5", textDecoration: "none", fontSize: 12 }}
                  >
                    view
                  </Link>
                </Box>
                <Box sx={{ mt: 1, mb: 1, textAlign: "center" }}>
                  <Rating
                    name="my-score"
                    value={score ?? 0}
                    onChange={(_, v) => setScore(v ?? null)}
                    sx={{ color: "#FFC107", fontSize: 36 }}
                  />
                </Box>
              </Box>

              {/* Quick tags */}
              <Box sx={{ px: 2, mt: 1, display: "flex", gap: 1, flexWrap: "wrap", justifyContent: "center" }}>
                {QUICK_TAGS.map((t) => {
                  const active = selectedTags.includes(t);
                  return (
                    <Chip
                      key={t}
                      label={t}
                      onClick={() => toggleTag(t)}
                      variant={active ? "filled" : "outlined"}
                      color={active ? "success" : "default"}
                      sx={{
                        borderRadius: "16px",
                        fontSize: 12,
                        height: 28,
                        px: 0.5,
                      }}
                    />
                  );
                })}
              </Box>

              {/* Comment */}
              <Box sx={{ px: 2, mt: 3 }}>
                <Typography sx={{ mb: 1, fontSize: 14, color: "#1A237E" }}>
                  ความคิดเห็นเพิ่มเติม
                </Typography>
                <TextField
                  fullWidth
                  multiline
                  minRows={4}
                  placeholder=""
                  value={comment}
                  onChange={(e) => setComment(e.target.value)}
                />
              </Box>

              {/* Submit */}
              <Box sx={{ px: 8, my: 4 }}>
                <Button
                  variant="contained"
                  fullWidth
                  onClick={handleSubmit}
                  sx={{
                    bgcolor: "#4CAF50",
                    color: "#fff",
                    fontWeight: "bold",
                    borderRadius: 30,
                    py: 1.2,
                    "&:hover": { bgcolor: "#388E3C" },
                  }}
                >
                  ส่งข้อมูล
                </Button>
              </Box>
            </>
          )}
        </Box>
      </AppLayout>
    </Box>
  );
};

export default RateDriver;
