import { Box, Typography, Stack, Button } from "@mui/material";
import AppLayout from "@/_layout/Applayout";
import ProfileComponent from "@/_layout/ProfileComponent";
import profileImage from "../../../assets/icon/profile.png";
import { useNavigate } from "react-router-dom";
import { useContext, useEffect, useState } from "react";
import { MainContext } from "@/context/Context";
import { GUARD_HOME_PATH } from "@/constants/guardPaths";

const ContactStaff = () => {
    const navigate = useNavigate();
    const { auth, authLoading }: any = useContext(MainContext);
    const { AddAlert } = useContext(MainContext);
    const u = auth?.user ?? auth;

    const [checked, setChecked] = useState(false);

    useEffect(() => {
        if (authLoading) return;

        if (checked) return;

        if (!u?.staff_contact || !u?.staff_contact?.phone) {
            AddAlert("ไม่พบข้อมูล Staff ผู้ดูแลโรงงานของคุณ กรุณาติดต่อแอดมิน", "error");
            navigate(GUARD_HOME_PATH);
            return;
        }

        setChecked(true);
    }, [authLoading, u?.staff_contact, checked, AddAlert, navigate]);

    if (authLoading || (!checked && !u?.staff_contact)) {
        return (
            <AppLayout
                showLogo={false}
                showHeader={true}
                showBackButton={true}
                showBackgroundCircles={true}
                containerSx={{ backgroundColor: "#f9f9f9" }}
                contentSx={{ justifyContent: "center", alignItems: "center" }}
            >
                <Typography>กำลังโหลด...</Typography>
            </AppLayout>
        );
    }

    if (!u?.staff_contact || !u?.staff_contact?.phone) {
        return null;
    }

    const handleCallStaff = () => {
        const staffPhone = u?.staff_contact?.phone;
        if (staffPhone) {
            window.location.href = `tel:${staffPhone}`;
        } else {
            AddAlert("ไม่พบเบอร์โทร Staff", "error");
        }
    };

    const handleCancel = () => {
        navigate(GUARD_HOME_PATH);
    };

    return (
        <AppLayout
            showLogo={false}
            showHeader={true}
            showSetting={false}
            showLogoutButton={false}
            showBackButton={true}
            showSubmitButton={false}
            showBackgroundCircles={true}
            showHomeButton={false}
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
            {/* โปรไฟล์ */}
            <ProfileComponent
                profileImage={u?.profile_image || profileImage}
                userName={u?.name}
                showName={true}
                greeting="สวัสดี"
                containerSx={{ mt: 10, ml: 10 }}
            />

            {/* ส่วนติดต่อ Staff */}
            <Box
                sx={{
                    display: "flex",
                    flexDirection: "column",
                    alignItems: "center",
                    justifyContent: "center",
                    px: 4,
                    width: "100%",
                    mt: 4,
                }}
            >
                <Typography
                    sx={{
                        fontSize: "1.2rem",
                        color: "#6495ED",
                        mb: 2,
                        textAlign: "center",
                    }}
                >
                    คุณต้องการติดต่อ Staff ผู้ดูแล
                </Typography>
                {u?.staff_contact?.name && (
                    <Typography
                        sx={{
                            fontSize: "1.1rem",
                            color: "#333",
                            mb: 1,
                            fontWeight: "bold",
                            textAlign: "center",
                        }}
                    >
                        {u.staff_contact.name}
                    </Typography>
                )}
                {u?.staff_contact?.phone && (
                    <Typography
                        sx={{
                            fontSize: "1rem",
                            color: "#666",
                            mb: 4,
                            textAlign: "center",
                        }}
                    >
                        {u.staff_contact.phone}
                    </Typography>
                )}
                <Stack direction="row" spacing={3}>
                    <Button
                        variant="contained"
                        sx={{
                            bgcolor: "#33CC33",
                            color: "#000",
                            width: 120,
                            height: 50,
                            fontWeight: "bold",
                            "&:hover": { bgcolor: "#2DB82D" },
                        }}
                        onClick={handleCallStaff}
                    >
                        โทรเลย
                    </Button>
                    <Button
                        variant="contained"
                        sx={{
                            bgcolor: "#FFC107",
                            color: "#000",
                            width: 120,
                            height: 50,
                            fontWeight: "bold",
                            "&:hover": { bgcolor: "#FFA000" },
                        }}
                        onClick={handleCancel}
                    >
                        ยกเลิก
                    </Button>
                </Stack>
            </Box>
        </AppLayout>
    );
};

export default ContactStaff;
