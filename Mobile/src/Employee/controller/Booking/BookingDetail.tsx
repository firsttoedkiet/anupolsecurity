import { useContext, useEffect, useState } from "react";
import {
  Box,
  Typography,
  Divider,
  Button,
  CircularProgress,
  Dialog,
  DialogTitle,
  DialogContent,
  DialogActions,
} from "@mui/material";
import { useParams, useNavigate, useLocation } from "react-router-dom";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import iconSwap from "../../../assets/icon/swap.png";
import { HttpContext, MainContext, ToolsContext } from "@/context/Context";

const BookingDetail = () => {
  const { bookingId } = useParams();
  const navigate = useNavigate();
  const location = useLocation();
  const { Get } = useContext(HttpContext);
  const { toDate, getDayName } = useContext(ToolsContext);
  const [booking, setBooking] = useState<any>(null);
  const [loading, setLoading] = useState(true);
  const [openTermsDialog, setOpenTermsDialog] = useState(false);
  const searchParams = new URLSearchParams(location.search);
  const detailId = searchParams.get("detail_id");

  const { auth } = useContext(MainContext);

  useEffect(() => {
    if (bookingId) {
      // ส่ง detail_id ไปด้วยถ้ามี (สำหรับ weekly booking)
      const url = detailId 
        ? `bookingCars/${bookingId}?detail_id=${detailId}`
        : `bookingCars/${bookingId}`;
      
      Get(url)
        .then((res) => {
          if (res.data?.success) {
            setBooking(res.data.data);
          }
        })
        .catch(() => {})
        .finally(() => setLoading(false));
    }
  }, [bookingId, detailId]);

  const bookingDetail =
    booking?.booking_details?.find((d: any) => d.id.toString() === detailId) ??
    booking?.booking_details?.[0];

  const isWeekly = booking?.is_weekly_booking ?? false;

  const rawStatus = isWeekly
    ? booking?.selected_detail_status
    : booking?.status;

  const effectiveStatus =
    booking?.final_status ??
    (rawStatus === "completed" && booking?.finish_state === "closed"
      ? "closed"
      : rawStatus);

  const getStatusColor = (status: string) => {
    switch (status) {
      case "approved":
      case "pending":
      case "recheck":
      case "review":
      case "assigned":
      case "confirmed":
        return "#ff9800";
      case "completed":
        return "#034303ff";
      case "finished":
      case "closed":
        return "#1b5e20";
      case "cancelled":
        return "#f44336";
      default:
        return "#9e9e9e";
    }
  };

  const getStatusLabel = (status: string) => {
    switch (status) {
      case "pending":
        return "รอดำเนินการ";
      case "recheck":
      case "review":
      case "approved":
      case "assigned":
      case "confirmed":
        return "รอตรวจสอบ";
      case "completed":
        return "จองสำเร็จ รอใช้บริการ";
      case "finished":
      case "closed":
        return "จบงานแล้ว";
      case "cancelled":
        return "จองไม่สำเร็จ";
      default:
        return "-";
    }
  };

  const isPending = effectiveStatus === "pending";

  // ฟังก์ชันสำหรับกดปุ่มแก้ไข
  const handleEdit = () => {
    if (isWeekly && booking.weekly_metadata) {
      const metadata = booking.weekly_metadata;
      navigate(
        `/reservation/weekly/${metadata.route_id}?` +
          `startDate=${metadata.start_date}&` +
          `endDate=${metadata.end_date}&` +
          `mode=edit&` +
          `bookingId=${bookingId}`
      );
    } else {
      navigate(`/reservation/edit/${booking.id}`);
    }
  };

  return (
    <Box sx={{ bgcolor: "#fff", minHeight: "150vh" }}>
      <AppLayout
        showLogo={false}
        showHeader={true}
        showSetting={true}
        containerSx={{ minHeight: "100vh" }}
      >
        <ProfileComponent
          profileImage={auth?.user?.profile_image || profileImage}
          greeting="สวัสดี"
          showEdit={true}
          showHistoryButton={true}
          containerSx={{ mb: 7 }}
        />

        {loading ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <CircularProgress />
          </Box>
        ) : !booking ? (
          <Box sx={{ display: "flex", justifyContent: "center", py: 6 }}>
            <Typography color="text.secondary">ไม่พบรายการจอง</Typography>
          </Box>
        ) : (
          <>
            {/* กล่องข้อมูลการจอง */}
            <Box
              sx={{
                width: "100%",
                display: "flex",
                justifyContent: "center",
                mt: 3,
                mb: 2,
                zIndex: 10,
                position: "relative",
              }}
            >
              <Box
                sx={{
                  width: "100%",
                  maxWidth: 400,
                  borderRadius: 3,
                  border: "1px solid #ddd",
                  px: 3,
                  py: 4,
                  bgcolor: "#fff",
                  boxShadow: 2,
                }}
              >
                <Typography
                  variant="h6"
                  align="center"
                  sx={{
                    fontWeight: "bold",
                    color: getStatusColor(effectiveStatus),
                  }}
                >
                  {getStatusLabel(effectiveStatus)}
                </Typography>

                {/* แสดงป้าย Weekly */}
                {/* {isWeekly && (
                  <Box
                    sx={{ display: "flex", justifyContent: "center", mt: 1 }}
                  >
                    <Chip
                      label={`รายสัปดาห์ ${
                        booking.weekly_metadata?.all_days?.filter(
                          (d: any) => !d.is_skip && d.booking_time
                        ).length || 0
                      } วัน`}
                      sx={{
                        bgcolor: "#e3f2fd",
                        color: "#1976d2",
                        fontWeight: "bold",
                      }}
                    />
                  </Box>
                )} */}

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />

                <Box sx={{ display: "flex", justifyContent: "center" }}>
                  <Box sx={{ px: 2 }}>
                    <Typography sx={{ color: "green", fontWeight: "bold" }}>
                      รหัสสาย : {bookingDetail?.route?.code}
                    </Typography>
                    <Typography sx={{ color: "green", fontSize: 14, mt: 0.5 }}>
                      ชื่อสาย : {bookingDetail?.route?.route}
                    </Typography>
                  </Box>
                </Box>

                <Divider sx={{ my: 2, mx: 4, borderBottomWidth: 2 }} />

                {/* แสดงช่วงวันที่สำหรับ Weekly */}
                {isWeekly && booking.weekly_metadata ? (
                  <Box sx={{ px: 4, py: 2 }}>
                    <Box
                      sx={{
                        display: "flex",
                        justifyContent: "space-between",
                        mb: 3,
                      }}
                    >
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          textDecoration: "underline",
                          color: "#000",
                        }}
                      >
                        ช่วงวันที่
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {toDate(booking.weekly_metadata.start_date, 1, "th")} -{" "}
                        {toDate(booking.weekly_metadata.end_date, 1, "th")}
                      </Typography>
                    </Box>

                    <Divider sx={{ my: 2, borderBottomWidth: 2 }} />

                    {/* แสดงรายการทุกวันที่จอง (ไม่รวม skip) */}
                    <Typography
                      sx={{
                        fontWeight: "bold",
                        color: "#2E3A8C",
                        mb: 2,
                        textAlign: "center",
                      }}
                    >
                      รายการจองทั้งหมด
                    </Typography>

                    {booking.weekly_metadata.all_days
                      ?.filter((day: any) => !day.is_skip && day.booking_time)
                      .map((day: any, idx: number) => (
                        <Box
                          key={`${day.date}-${idx}`}
                          sx={{
                            bgcolor: "#f9f9f9",
                            borderRadius: 2,
                            p: 2,
                            mb: 2,
                          }}
                        >
                          <Typography
                            sx={{
                              fontWeight: "bold",
                              color: "#1976d2",
                              mb: 1,
                            }}
                          >
                            {getDayName(day.date) || "วันที่"} (
                            {toDate(day.date, 1, "th")})
                          </Typography>
                          <Box
                            sx={{
                              display: "flex",
                              justifyContent: "space-between",
                              mb: 0.5,
                            }}
                          >
                            <Typography sx={{ fontSize: 14, color: "#000" }}>
                              ประเภท:
                            </Typography>
                            <Typography
                              sx={{ fontSize: 14, fontWeight: "bold", color: "#000" }}
                            >
                              {day.booking_type}
                            </Typography>
                          </Box>
                          <Box
                            sx={{
                              display: "flex",
                              justifyContent: "space-between",
                            }}
                          >
                            <Typography sx={{ fontSize: 14, color: "#000" }}>
                              เวลา:
                            </Typography>
                            <Typography
                              sx={{ fontSize: 14, fontWeight: "bold", color: "#000" }}
                            >
                              {day.booking_time} น.
                            </Typography>
                          </Box>
                        </Box>
                      ))}

                    {booking.weekly_metadata.all_days?.filter(
                      (day: any) => !day.is_skip && day.booking_time
                    ).length === 0 && (
                      <Typography
                        sx={{ textAlign: "center", color: "#000", py: 2 }}
                      >
                        ไม่มีรายการจอง
                      </Typography>
                    )}
                  </Box>
                ) : (
                  // การจองปกติ
                  <>
                    <Box
                      sx={{
                        display: "flex",
                        justifyContent: "space-between",
                        py: 2,
                        mx: 4,
                      }}
                    >
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          textDecoration: "underline",
                          color: "#000",
                        }}
                      >
                        วันที่
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {toDate(booking.start_date, 1, "th")}
                      </Typography>
                    </Box>

                    <Box
                      sx={{
                        display: "flex",
                        justifyContent: "space-between",
                        py: 2,
                        mx: 4,
                      }}
                    >
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          textDecoration: "underline",
                          color: "#000",
                        }}
                      >
                        เวลามาถึง
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {bookingDetail?.booking_time}
                      </Typography>
                    </Box>

                    <Box
                      sx={{
                        display: "flex",
                        justifyContent: "space-between",
                        py: 2,
                        mx: 4,
                      }}
                    >
                      <Typography
                        sx={{
                          fontWeight: "bold",
                          textDecoration: "underline",
                          color: "#000",
                        }}
                      >
                        ถึงที่หมาย
                      </Typography>
                      <Typography sx={{ color: "#000" }}>
                        {bookingDetail?.booking_time}
                      </Typography>
                    </Box>
                  </>
                )}

                <Divider sx={{ mt: 2, mb: 8, mx: 4, borderBottomWidth: 2 }} />
              </Box>
            </Box>

            {/* หมายเหตุ */}
            {isPending && (
              <Box
                sx={{
                  width: "100%",
                  display: "flex",
                  flexDirection: "column",
                  alignItems: "flex-end",
                  px: 2,
                  gap: 1,
                }}
              >
                <Typography sx={{ fontSize: 12, color: "red" }}>
                  หมายเหตุ: จองรถภายใน{" "}
                  <span style={{ fontWeight: "bold" }}>14.00 น.</span>
                </Typography>
                <Button
                  variant="text"
                  size="small"
                  onClick={() => setOpenTermsDialog(true)}
                  sx={{
                    fontSize: 11,
                    color: "#1976d2",
                    textTransform: "none",
                    textDecoration: "underline",
                    minWidth: "auto",
                    p: 0,
                    "&:hover": {
                      textDecoration: "underline",
                      bgcolor: "transparent",
                    },
                  }}
                >
                  อ่านรายละเอียดเพิ่มเติม
                </Button>
              </Box>
            )}

            {/* ปุ่มแก้ไข */}
            {isPending && (
              <Box
                sx={{
                  position: "fixed",
                  bottom: 90,
                  left: 20,
                  right: 20,
                  bgcolor: "#f28b82",
                  borderRadius: 3,
                  boxShadow: 3,
                  py: 1.5,
                  px: 3,
                  zIndex: 20,
                }}
              >
                <Button
                  fullWidth
                  variant="contained"
                  disableElevation
                  sx={{
                    bgcolor: "#f28b82",
                    color: "#2E3A8C",
                    fontWeight: "bold",
                    fontSize: 16,
                    borderRadius: 3,
                    py: 1.2,
                    "&:hover": {
                      bgcolor: "#e57373",
                    },
                  }}
                  onClick={handleEdit}
                >
                  แก้ไขการจอง
                </Button>
              </Box>
            )}

            {/* ติดต่อผู้ประสานงาน */}
            <Box
              sx={{
                position: "fixed",
                bottom: 20,
                left: 20,
                right: 20,
                bgcolor: "#fff",
                borderRadius: 3,
                boxShadow: 3,
                py: 2,
                px: 3,
                zIndex: 10,
                cursor: "pointer",
              }}
              onClick={() =>
                navigate(
                  `/contract/form?booking_id=${bookingId}&detail_id=${detailId}`
                )
              }
            >
              <Box sx={{ position: "relative", mb: 0.5, height: 30 }}>
                <Box
                  component="img"
                  src={iconSwap}
                  sx={{
                    position: "absolute",
                    left: 0,
                    top: "80%",
                    transform: "translateY(-50%)",
                    width: 24,
                    height: 30,
                  }}
                />
                <Typography
                  align="center"
                  fontWeight="bold"
                  sx={{ fontSize: 17, lineHeight: 1, color: "#000", pt: 3 }}
                >
                  ติดต่อผู้ประสานงาน
                </Typography>
              </Box>

              <Box sx={{ textAlign: "center", mt: 1 }}>
                <Typography fontSize={13} color="error" sx={{ lineHeight: 1 }}>
                  แก้ไข/เพิ่มเติม การจองเกินกำหนด
                </Typography>
              </Box>
            </Box>

            {/* Dialog แสดงเงื่อนไขการจอง */}
            <Dialog
              open={openTermsDialog}
              onClose={() => setOpenTermsDialog(false)}
              maxWidth="sm"
              fullWidth
              PaperProps={{
                sx: {
                  borderRadius: 3,
                  mx: 2,
                },
              }}
            >
              <DialogTitle
                sx={{
                  fontWeight: "bold",
                  fontSize: 18,
                  textAlign: "center",
                  pb: 1,
                }}
              >
                เงื่อนไขในการจองรถ
              </DialogTitle>
              <DialogContent>
                <Box sx={{ py: 1 }}>
                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 2,
                      fontWeight: "bold",
                      color: "#1976d2",
                    }}
                  >
                    ระยะเวลาการจองล่วงหน้า:
                  </Typography>
                  <Typography sx={{ fontSize: 13, mb: 1, pl: 2 }}>
                    • จองรายวัน: สูงสุด <strong>6 วัน</strong> ล่วงหน้า
                  </Typography>
                  <Typography sx={{ fontSize: 13, mb: 3, pl: 2 }}>
                    • จองรายสัปดาห์: สูงสุด <strong>13 วัน</strong> ล่วงหน้า
                  </Typography>

                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 2,
                      fontWeight: "bold",
                      color: "#1976d2",
                    }}
                  >
                    เงื่อนไขการจองตามเวลา:
                  </Typography>
                  
                  <Box
                    sx={{
                      bgcolor: "#fff3e0",
                      borderRadius: 2,
                      p: 2,
                      mb: 2,
                      border: "1px solid #ff9800",
                    }}
                  >
                    <Typography sx={{ fontSize: 13, mb: 1, fontWeight: "bold" }}>
                      📅 จองของวันนี้:
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2, mb: 1 }}>
                      • ก่อน 14:00 น. → จองได้เฉพาะรอบ <strong>16:30 น. เป็นต้นไป</strong>
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2 }}>
                      • หลัง 14:00 น. → <strong>ห้ามจองวันนี้ทั้งหมด</strong>
                    </Typography>
                  </Box>

                  <Box
                    sx={{
                      bgcolor: "#e3f2fd",
                      borderRadius: 2,
                      p: 2,
                      mb: 2,
                      border: "1px solid #1976d2",
                    }}
                  >
                    <Typography sx={{ fontSize: 13, mb: 1, fontWeight: "bold" }}>
                      📅 จองของพรุ่งนี้:
                    </Typography>
                    <Typography sx={{ fontSize: 12, pl: 2 }}>
                      • หลัง 14:00 น. ของวันนี้ → จองได้เฉพาะรอบ <strong>หลัง 16:00 น.</strong>
                      <br />
                      <span style={{ fontSize: 11, color: "#666" }}>
                        (เพราะแอดมินจะอนุมัติรอบ ≤ 16:00 น. ไปแล้ว)
                      </span>
                    </Typography>
                  </Box>

                  <Typography
                    sx={{
                      fontSize: 14,
                      mb: 1,
                      fontWeight: "bold",
                      color: "#d32f2f",
                    }}
                  >
                    ⚠️ หมายเหตุสำคัญ:
                  </Typography>
                  <Typography sx={{ fontSize: 12, pl: 2, color: "#d32f2f", mb: 1 }}>
                    • ต้องจอง <strong>ก่อน 14:00 น.</strong> ของวันที่จะใช้บริการ
                  </Typography>
                  <Typography sx={{ fontSize: 12, pl: 2, color: "#d32f2f" }}>
                    • หากเลยเวลา 14:00 น. แล้ว จะไม่สามารถจองรถสำหรับวันนั้นได้อีก
                    ต้องจองสำหรับวันถัดไปแทน
                  </Typography>
                </Box>
              </DialogContent>
              <DialogActions sx={{ px: 3, pb: 2 }}>
                <Button
                  onClick={() => setOpenTermsDialog(false)}
                  variant="contained"
                  fullWidth
                  sx={{
                    bgcolor: "#1976d2",
                    color: "#fff",
                    fontWeight: "bold",
                    borderRadius: 2,
                    py: 1,
                    "&:hover": {
                      bgcolor: "#1565c0",
                    },
                  }}
                >
                  ปิด
                </Button>
              </DialogActions>
            </Dialog>
          </>
        )}
      </AppLayout>
    </Box>
  );
};

export default BookingDetail;
