import React, { useState, useEffect, useContext } from "react";
import {
  Box,
  Typography,
  Paper,
  Stack,
  Button,
  Alert,
  CircularProgress,
  Accordion,
  AccordionSummary,
  AccordionDetails,
} from "@mui/material";
import ExpandMoreIcon from "@mui/icons-material/ExpandMore";
import AppLayout from "@/_layout/Applayout";
import profileImage from "../../../assets/icon/profile.png";
import ProfileComponent from "@/_layout/ProfileComponent";
import CheckCircleIcon from "@mui/icons-material/CheckCircle";
import ArrowForwardIcon from "@mui/icons-material/ArrowForward";
import { useNavigate, useParams, useLocation } from "react-router-dom";
import fontBus from "@/assets/icon/fontbus.png";
import insideBus from "@/assets/icon/insidebus.png";
import backBus from "@/assets/icon/backbus.png";
import inBus from "@/assets/icon/inbus.png";
import { HttpContext, MainContext } from "@/context/Context";
import { GUARD_HOME_PATH, GUARD_PROFILE_PATH } from "@/constants/guardPaths";

const ReadinessPage = () => {
  const navigate = useNavigate();
  const location = useLocation();
  const { detailId } = useParams();
  const { Get, Post, ErrorResponse } = useContext(HttpContext);
  const { auth } = useContext(MainContext);

  const [step, setStep] = useState(1);
  const [expandedSections, setExpandedSections] = useState<string[]>([]); // Track expanded accordions
  const [loading, setLoading] = useState(true);
  const [submitting, setSubmitting] = useState(false);

  const [inspectionToken, setInspectionToken] = useState<string | null>(null);

  const [driverItems, setDriverItems] = useState([]);
  const [vehicleItems, setVehicleItems] = useState([]);

  const [checkStatus, setCheckStatus] = useState({});

  const [carInfo, setCarInfo] = useState<{
    vehicleId: number | null;
    licenseNo: string;
    carType: string;
  }>({
    vehicleId: null,
    licenseNo: "",
    carType: "",
  });

  const sectionIcons = {
    ด้านหน้า: fontBus,
    ด้านข้าง: insideBus,
    ด้านหลัง: backBus,
    ด้านใน: inBus,
  };

  useEffect(() => {
    const searchParams = new URLSearchParams(location.search);
    const token = searchParams.get("token");
    if (token) {
      setInspectionToken(token);
    }

    // Also check location.state for token (when navigating from repair page)
    if (location.state?.token) {
      setInspectionToken(location.state.token);
    }

    fetchChecklistItems();

    if (location.state?.checkStatus) {
      setCheckStatus(location.state.checkStatus);
      setStep(location.state.step || 2);
    }
  }, [location.search]);

  useEffect(() => {
    // ดึงข้อมูลรถถ้ามี detailId และ (มี token หรือมี user จาก auth)
    if (detailId && (inspectionToken || auth?.user)) {
      fetchCarInfo(detailId);
    }
  }, [detailId, inspectionToken, auth?.user]);

  const fetchChecklistItems = async () => {
    try {
      setLoading(true);
      const response = await Get("driver/inspection-checklist-items");

      if (response.data.success) {
        const driverItemsFromApi = response.data.driver_items || [];
        const vehicleItemsGrouped = response.data.vehicle_items || {};

        setDriverItems(driverItemsFromApi);

        const flatVehicleItems: any[] = [];
        Object.keys(vehicleItemsGrouped).forEach((section) => {
          const itemsInSection = vehicleItemsGrouped[section] || [];
          itemsInSection.forEach((it: any) => {
            flatVehicleItems.push({
              ...it,
              section,
            });
          });
        });

        setVehicleItems(flatVehicleItems);
      } else {
        alert("ไม่สามารถโหลดรายการตรวจสอบได้ กรุณาลองใหม่อีกครั้ง");
      }
    } catch (error) {
      console.error("Error fetching checklist:", error);
      alert("ไม่สามารถโหลดรายการตรวจสอบได้ กรุณาลองใหม่อีกครั้ง");
    } finally {
      setLoading(false);
    }
  };

  // ดึงข้อมูลรถจาก detailId
  const fetchCarInfo = async (detailIdParam: string) => {
    try {
      // ส่ง token จาก query string ไปกับ API request (ถ้ามี)
      const tokenParam = inspectionToken ? `?token=${inspectionToken}` : "";
      const response = await Get(`driver/tasks/${detailIdParam}${tokenParam}`);
      if (response.data.success && response.data.data) {
        // ตรวจสอบว่ามีการตรวจสภาพแล้วหรือยัง
        if (response.data.data.has_inspection) {
          alert("คุณได้ตรวจสภาพงานนี้แล้ว ไม่สามารถตรวจซ้ำได้");
          navigate(GUARD_HOME_PATH, { replace: true });
          return;
        }

        // ดึงข้อมูลรถ
        const v = response.data.data.vehicle;
        if (v) {
          setCarInfo({
            vehicleId: v.id ?? null,
            licenseNo: v.registration_car || v.number_car || "-",
            carType: v.customer_car_number || "",
          });
        }
      }
    } catch (error) {
      console.error("Error fetching car info:", error);
    }
  };

  const groupedVehicleItems = vehicleItems.reduce((acc, item) => {
    const section = item.section || "อื่นๆ";
    if (!acc[section]) {
      acc[section] = [];
    }
    acc[section].push(item);
    return acc;
  }, {});

  const calculateSectionProgress = (section) => {
    const items = groupedVehicleItems[section] || [];
    const checked = items.filter(
      (item) => checkStatus[item.id] !== undefined
    ).length;
    return `${checked}/${items.length}`;
  };

  const isDriverCheckComplete = () => {
    return driverItems.every((item) => checkStatus[item.id] !== undefined);
  };

  const isVehicleCheckComplete = () => {
    return vehicleItems.every((item) => checkStatus[item.id] !== undefined);
  };

  const handleDriverItemStatus = (item, status) => {
    setCheckStatus((prev) => ({
      ...prev,
      [item.id]: status,
    }));
  };

  const handleVehicleItemStatus = (item, status) => {
    setCheckStatus((prev) => ({
      ...prev,
      [item.id]: status,
    }));

    // ถ้าเลือก "ไม่ผ่าน" เด้งไปหน้า Repair ทันที
    if (status === "fail") {
      navigate("/driver/readiness/repair", {
        state: {
          failedItem: item,
          checkStatus: { ...checkStatus, [item.id]: status },
          step: 2,
          detailId: detailId,
          token: inspectionToken,
          carInfo: carInfo,
        },
      });
    }
  };

  const handleNext = () => {
    if (!isDriverCheckComplete()) {
      alert("กรุณาตรวจสอบความพร้อมคนขับให้ครบทุกรายการ");
      return;
    }
    setStep(2);
  };

  const handleBackStep = () => {
    if (step > 1) {
      setStep(step - 1);
      setExpandedSections([]);
    } else {
      navigate(-1);
    }
  };

  const handleSubmitInspection = async () => {
    if (!isVehicleCheckComplete()) {
      alert("กรุณาตรวจสอบความพร้อมรถให้ครบทุกรายการ");
      return;
    }

    try {
      setSubmitting(true);

      let token = inspectionToken;
      if (!token) {
        const searchParams = new URLSearchParams(location.search);
        token = searchParams.get("token");
        if (token) {
          setInspectionToken(token);
        }
      }

      const accessToken = localStorage.getItem("accessToken");
      if (!token && !accessToken) {
        alert("กรุณาเข้าสู่ระบบใหม่ (ไม่พบ token สำหรับเรียก API)");
        return;
      }

      const inspectionResults: Record<string, string> = {};
      [...driverItems, ...vehicleItems].forEach((item: any) => {
        const status = checkStatus[item.id];
        if (status && item.id) {
          inspectionResults[item.id] = status;
        }
      });

      // ตรวจสอบว่ามีการตรวจสภาพแล้วหรือยัง (double check)
      const checkTokenParam = token ? `?token=${token}` : "";
      const checkResponse = await Get(
        `driver/tasks/${detailId}${checkTokenParam}`
      );
      if (
        checkResponse.data.success &&
        checkResponse.data.data?.has_inspection
      ) {
        alert("คุณได้ตรวจสภาพงานนี้แล้ว ไม่สามารถตรวจซ้ำได้");
        navigate(GUARD_HOME_PATH, { replace: true });
        return;
      }

      const payload: any = {
        detail_id: Number(detailId),
        inspection_results: inspectionResults,
      };
      
      // ส่ง token เฉพาะถ้ามี (ถ้ามี user จาก auth ไม่ต้องส่ง token)
      if (token) {
        payload.token = token;
      }

      const response = await Post("driver/pre-start-inspection", payload);

      if (response.data.success) {
        navigate("/driver/task", { replace: true });
      }
    } catch (error: any) {
      console.error("Error submitting inspection:", error);
      // Redirect ไปหน้า task list พร้อม token (ถ้ามี)
      const taskUrl = inspectionToken 
        ? `/driver/task?token=${encodeURIComponent(inspectionToken)}`
        : "/driver/task";
      navigate(taskUrl, { replace: true });
    } finally {
      setSubmitting(false);
    }
  };

  const handleSettingClick = () => {
    navigate(GUARD_PROFILE_PATH);
  };

  if (loading) {
    return (
      <AppLayout
        showEndOfContentSpinner={false}
      >
        <Box
          display="flex"
          justifyContent="center"
          alignItems="center"
          minHeight="50vh"
        >
          <CircularProgress />
        </Box>
      </AppLayout>
    );
  }

  return (
    <AppLayout
      showLogo={false}
      showHeader={true}
      showSetting={true}
      showBackButton={true}
      onBackClick={handleBackStep}
      showSubmitButton={false}
      showBackgroundCircles={true}
      showEndOfContentSpinner={false}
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
      {/* Profile */}
      <ProfileComponent
        profileImage={profileImage}
        userName="สมชาย ใจดี"
        showName={true}
        greeting="สวัสดี"
        containerSx={{ mt: 2, ml: 10, mb: 2 }}
      />

      {/* Main Content */}
      <Paper
        elevation={1}
        sx={{
          width: "100%",
          borderRadius: 3,
          p: 3,
          my: 3,
        }}
      >
        {/* Step 1: Driver Readiness Check */}
        {step === 1 && (
          <Box>
            <Typography
              sx={{
                fontWeight: "bold",
                mb: 2,
                textAlign: "center",
                color: "#555",
                fontSize: "1.2rem",
              }}
            >
              ตรวจสอบความพร้อมคนขับ
            </Typography>

            {driverItems.length === 0 ? (
              <Alert severity="info" sx={{ mb: 2 }}>
                ยังไม่มีรายการตรวจสอบความพร้อมคนขับ
              </Alert>
            ) : (
              <Stack spacing={2}>
                {driverItems.map((item) => (
                  <Paper
                    key={item.id}
                    elevation={0}
                    sx={{
                      p: 2,
                      border: "1px solid #e0e0e0",
                      borderRadius: 2,
                    }}
                  >
                    <Typography
                      variant="subtitle1"
                      fontWeight="bold"
                      sx={{ mb: 1 }}
                    >
                      {item.name}
                      {item.is_critical && (
                        <span style={{ color: "#f44336", marginLeft: 8 }}>
                          *
                        </span>
                      )}
                    </Typography>

                    {item.description && (
                      <Typography
                        variant="body2"
                        color="text.secondary"
                        sx={{ mb: 2 }}
                      >
                        {item.description}
                      </Typography>
                    )}

                    <Stack direction="row" spacing={2}>
                      <Button
                        variant={
                          checkStatus[item.id] === "pass"
                            ? "contained"
                            : "outlined"
                        }
                        sx={{
                          bgcolor:
                            checkStatus[item.id] === "pass"
                              ? "#4CAF50"
                              : "transparent",
                          color:
                            checkStatus[item.id] === "pass" ? "#fff" : "#000",
                          borderColor: "#000",
                          flex: 1,
                          py: 1.5,
                          "&:hover": {
                            bgcolor:
                              checkStatus[item.id] === "pass"
                                ? "#4CAF50"
                                : "#e0e0e0",
                          },
                        }}
                        onClick={() => handleDriverItemStatus(item, "pass")}
                      >
                        ผ่าน
                      </Button>
                      <Button
                        variant={
                          checkStatus[item.id] === "fail"
                            ? "contained"
                            : "outlined"
                        }
                        sx={{
                          bgcolor:
                            checkStatus[item.id] === "fail"
                              ? "#f44336"
                              : "transparent",
                          color:
                            checkStatus[item.id] === "fail" ? "#fff" : "#000",
                          borderColor: "#000",
                          flex: 1,
                          py: 1.5,
                          "&:hover": {
                            bgcolor:
                              checkStatus[item.id] === "fail"
                                ? "#f44336"
                                : "#e0e0e0",
                          },
                        }}
                        onClick={() => handleDriverItemStatus(item, "fail")}
                      >
                        ไม่ผ่าน
                      </Button>
                    </Stack>
                  </Paper>
                ))}
              </Stack>
            )}

            <Box sx={{ display: "flex", justifyContent: "center", mt: 3 }}>
              <Button
                variant="contained"
                disabled={!isDriverCheckComplete()}
                sx={{
                  bgcolor: "#FF5252",
                  color: "white",
                  fontWeight: "bold",
                  px: 4,
                  py: 1,
                  borderRadius: 5,
                  "&:hover": {
                    bgcolor: "#E53935",
                  },
                  "&:disabled": {
                    bgcolor: "#ccc",
                  },
                }}
                onClick={handleNext}
                endIcon={<ArrowForwardIcon />}
              >
                ถัดไป
              </Button>
            </Box>
          </Box>
        )}

        {/* Step 2: Vehicle Readiness Check - Accordion Style */}
        {step === 2 && (
          <Box>
            <Typography
              sx={{
                fontWeight: "bold",
                mb: 2,
                textAlign: "center",
                color: "#555",
                fontSize: "1.2rem",
              }}
            >
              ตรวจสอบความพร้อมรถ
            </Typography>

            <Box
              sx={{
                mb: 2,
                bgcolor: "#fff",
                p: 2,
                border: "1px solid #e0e0e0",
                borderRadius: 2,
              }}
            >
              <Typography variant="h6" sx={{ fontWeight: "bold" }}>
                {carInfo.licenseNo}
              </Typography>
              <Typography color="text.secondary">{carInfo.carType}</Typography>
            </Box>

            <Stack spacing={1}>
              {Object.keys(groupedVehicleItems).map((section) => (
                <Accordion
                  key={section}
                  expanded={expandedSections.includes(section)}
                  onChange={(_event, isExpanded) => {
                    if (isExpanded) {
                      setExpandedSections([...expandedSections, section]);
                    } else {
                      setExpandedSections(
                        expandedSections.filter((s) => s !== section)
                      );
                    }
                  }}
                  sx={{
                    "&:before": {
                      display: "none",
                    },
                    boxShadow: "none",
                    border: "1px solid #e0e0e0",
                    borderRadius: 2,
                    mb: 1,
                  }}
                >
                  <AccordionSummary
                    expandIcon={<ExpandMoreIcon />}
                    sx={{
                      bgcolor: expandedSections.includes(section)
                        ? "#f5f5f5"
                        : "#fafafa",
                      borderRadius: expandedSections.includes(section)
                        ? "8px 8px 0 0"
                        : "8px",
                      "&:hover": {
                        bgcolor: "#f0f0f0",
                      },
                    }}
                  >
                    <Box
                      sx={{
                        display: "flex",
                        alignItems: "center",
                        width: "100%",
                      }}
                    >
                      <Box
                        component="img"
                        src={sectionIcons[section] || fontBus}
                        alt={section}
                        sx={{ width: 40, height: 40, mr: 2 }}
                      />
                      <Box sx={{ flex: 1 }}>
                        <Typography variant="subtitle1" fontWeight="bold">
                          ตรวจสอบสภาพ{section}
                        </Typography>
                        <Typography variant="body2" color="text.secondary">
                          {groupedVehicleItems[section].length} รายการ
                        </Typography>
                      </Box>
                      <Typography
                        variant="body2"
                        color="text.secondary"
                        sx={{ ml: 2 }}
                      >
                        {calculateSectionProgress(section)}
                      </Typography>
                    </Box>
                  </AccordionSummary>
                  <AccordionDetails sx={{ pt: 2 }}>
                    <Stack spacing={2}>
                      {groupedVehicleItems[section]?.map((item) => (
                        <Paper
                          key={item.id}
                          elevation={0}
                          sx={{
                            p: 2,
                            border: "1px solid #e0e0e0",
                            borderRadius: 2,
                          }}
                        >
                          <Typography
                            variant="subtitle1"
                            fontWeight="bold"
                            sx={{ mb: 1 }}
                          >
                            {item.name}
                            {item.is_critical && (
                              <span style={{ color: "#f44336", marginLeft: 8 }}>
                                *
                              </span>
                            )}
                          </Typography>

                          {item.description && (
                            <Typography
                              variant="body2"
                              color="text.secondary"
                              sx={{ mb: 2, whiteSpace: "pre-line" }}
                            >
                              {item.description}
                            </Typography>
                          )}

                          <Stack direction="row" spacing={2}>
                            <Button
                              variant={
                                checkStatus[item.id] === "pass"
                                  ? "contained"
                                  : "outlined"
                              }
                              sx={{
                                bgcolor:
                                  checkStatus[item.id] === "pass"
                                    ? "#4CAF50"
                                    : "transparent",
                                color:
                                  checkStatus[item.id] === "pass"
                                    ? "#fff"
                                    : "#000",
                                borderColor: "#000",
                                flex: 1,
                                py: 1.5,
                                "&:hover": {
                                  bgcolor:
                                    checkStatus[item.id] === "pass"
                                      ? "#4CAF50"
                                      : "#e0e0e0",
                                },
                              }}
                              onClick={() =>
                                handleVehicleItemStatus(item, "pass")
                              }
                            >
                              ผ่าน
                            </Button>
                            <Button
                              variant={
                                checkStatus[item.id] === "fail"
                                  ? "contained"
                                  : "outlined"
                              }
                              sx={{
                                bgcolor:
                                  checkStatus[item.id] === "fail"
                                    ? "#f44336"
                                    : "transparent",
                                color:
                                  checkStatus[item.id] === "fail"
                                    ? "#fff"
                                    : "#000",
                                borderColor: "#000",
                                flex: 1,
                                py: 1.5,
                                "&:hover": {
                                  bgcolor:
                                    checkStatus[item.id] === "fail"
                                      ? "#f44336"
                                      : "#e0e0e0",
                                },
                              }}
                              onClick={() =>
                                handleVehicleItemStatus(item, "fail")
                              }
                            >
                              ไม่ผ่าน
                            </Button>
                          </Stack>
                        </Paper>
                      ))}
                    </Stack>
                  </AccordionDetails>
                </Accordion>
              ))}
            </Stack>

            {/* Submit Button */}
            {isVehicleCheckComplete() && (
              <Box sx={{ display: "flex", justifyContent: "center", mt: 3 }}>
                <Button
                  variant="contained"
                  disabled={submitting}
                  sx={{
                    bgcolor: "#4CAF50",
                    color: "white",
                    fontWeight: "bold",
                    px: 4,
                    py: 1.5,
                    borderRadius: 5,
                    "&:hover": {
                      bgcolor: "#45a049",
                    },
                  }}
                  onClick={handleSubmitInspection}
                >
                  {submitting ? "กำลังส่ง..." : "ส่งผลการตรวจสอบ"}
                </Button>
              </Box>
            )}
          </Box>
        )}
      </Paper>
    </AppLayout>
  );
};

export default ReadinessPage;
