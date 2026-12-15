import { Box, Typography, Modal, Button } from "@mui/material";
import { useState, useRef, useContext, useEffect } from "react";
import Iconedit from "../assets/icon/edit.png";
import logoBus from "../assets/icon/bus.png";
import { useNavigate } from "react-router-dom";
import { MainContext, HttpContext } from "@/context/Context";
import { getLaravelPublicBaseUrl, resolveLaravelFileUrl } from "@/utils/laravelPublicBaseUrl";

interface ProfileComponentProps {
  profileImage: string;
  showName?: boolean;
  greeting?: string;
  avatarSize?: string | number;
  containerSx?: object;
  showEdit?: boolean;
  statusColor?: string; //เช่น #44b700 หรือ #f44336
  showHistoryButton?: boolean;
  buttonSx?: object;
  centerLayout?: boolean;
  onImageChange?: (file: File) => void;
}

const ProfileComponent = ({
  profileImage,
  showName = true,
  greeting = "สวัสดี",
  avatarSize = 50,
  containerSx = {},
  showEdit = true,
  statusColor = "#44b700", // สีเขียวแบบ online
  showHistoryButton = false,
  buttonSx = {},
  centerLayout = false,
  onImageChange,
}: ProfileComponentProps) => {
  const { auth, updateAuthUser, AddAlert } = useContext(MainContext);
  const { PostForm, ErrorResponse } = useContext(HttpContext);
  const [openModal, setOpenModal] = useState(false);
  const [uploading, setUploading] = useState(false);
  const [displayImage, setDisplayImage] = useState("");
  const fileInputRef = useRef<HTMLInputElement>(null);
  const navigate = useNavigate();

  const isGuard =
    auth?.role === "security guard" ||
    auth?.role === "security_guard";

  useEffect(() => {
    if (!profileImage) {
      setDisplayImage("");
      return;
    }
    if (profileImage.startsWith("data:") || profileImage.startsWith("blob:")) {
      setDisplayImage(profileImage);
      return;
    }
    if (profileImage.startsWith("http://") || profileImage.startsWith("https://")) {
      setDisplayImage(resolveLaravelFileUrl(profileImage));
      return;
    }
    // รูปจาก Vite (dev: /src/..., build: /assets/...) — โหลดจาก origin ของแอป ไม่ใช่ API
    if (
      profileImage.startsWith("/src/") ||
      (profileImage.startsWith("/assets/") && !profileImage.includes("storage"))
    ) {
      setDisplayImage(profileImage);
      return;
    }
    const base = getLaravelPublicBaseUrl();
    if (profileImage.startsWith("/")) {
      setDisplayImage(base ? `${base}${profileImage}` : profileImage);
      return;
    }
    setDisplayImage(base ? `${base}/${profileImage}` : profileImage);
  }, [profileImage]);

  const handleOpenModal = () => setOpenModal(true);
  const handleCloseModal = () => setOpenModal(false);

  const handleFileChange = async (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    if (onImageChange) {
      onImageChange(file);
      return;
    }

    setUploading(true);
    try {
      if (isGuard) {
        const formData = new FormData();
        formData.append("profile", file);
        const res = await PostForm("profile", formData);
        const updatedUser = res?.data?.user;
        if (updatedUser?.profile && updateAuthUser) {
          const baseUrl = getLaravelPublicBaseUrl();
          const profileImageUrl = `${baseUrl}/storage/upload/profile/${updatedUser.profile}`;
          updateAuthUser({
            ...updatedUser,
            profile_image: profileImageUrl,
            profile: updatedUser.profile,
          });
          setDisplayImage(profileImageUrl);
          AddAlert?.("อัปโหลดรูปโปรไฟล์สำเร็จ", "success");
        }
      } else {
        const formData = new FormData();
        formData.append("profile", file);
        const res = await PostForm("profile", formData);
        const updatedUser = res?.data?.user;
        if (updatedUser?.profile && updateAuthUser) {
          const baseUrl = getLaravelPublicBaseUrl();
          const profileImageUrl = `${baseUrl}/storage/upload/profile/${updatedUser.profile}`;
          updateAuthUser({
            ...updatedUser,
            profile_image: profileImageUrl,
            profile: updatedUser.profile,
          });
          setDisplayImage(profileImageUrl);
          AddAlert?.("อัปโหลดรูปโปรไฟล์สำเร็จ", "success");
        }
      }
    } catch (err) {
      console.error("Upload failed", err);
      AddAlert?.(ErrorResponse(err), "error");
    } finally {
      setUploading(false);
    }
  };

  // แปลงขนาด avatarSize เป็นตัวเลข
  const numericSize =
    typeof avatarSize === "string" ? parseFloat(avatarSize) : avatarSize;

  // คำนวณขนาดของส่วนประกอบต่างๆ เป็นสัดส่วนกับ avatarSize
  const statusSize = numericSize * 0.2; // ขนาดของสถานะ
  const editIconSize = Math.max(20, numericSize * 0.25); // ขนาดของไอคอนแก้ไข (ไม่น้อยกว่า 20px)
  const editIconFontSize = editIconSize * 0.7; // ขนาดฟอนต์ของไอคอน

  // คำนวณตำแหน่งของไอคอนแก้ไข (ปรับตามขนาดของอวาตาร์)
  const editIconPosition = {
    top: numericSize < 60 ? 0 : numericSize * 0.05, // ปรับตำแหน่งบนตามขนาด
    right: numericSize < 60 ? -5 : -numericSize * 0.05, // ปรับตำแหน่งขวาตามขนาด
  };

  // คำนวณตำแหน่งของสถานะ (ปรับตามขนาดของอวาตาร์)
  const statusIconPosition = {
    top: numericSize * 0.1,
    right: numericSize * 0,
  };

  const UserName = auth?.user?.name || "สมชาย ใจดี";

  return (
    <Box
      sx={{
        display: "flex",
        flexDirection: centerLayout ? "column" : "row",
        alignItems: "center",
        gap: centerLayout ? (showName ? 2 : 0) : 4,
        mb: 4,
        width: "100%",
        px: centerLayout ? 0 : 4,
        ...containerSx,
      }}
    >
      <Box
        sx={{
          position: "relative",
          borderRadius: "50%",
          padding: 0.5,
          background: "linear-gradient(to right, #4caf50, #ffc107, #ff9800)",
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
          boxShadow: "0px 2px 4px rgba(0,0,0,0.2)",
        }}
      >
        <Box
          component="img"
          src={displayImage}
          alt="profile"
          onClick={handleOpenModal}
          sx={{
            width: avatarSize,
            height: avatarSize,
            borderRadius: "50%",
            objectFit: "cover",
            cursor: "pointer",
            border: "2px solid white",
          }}
        />

        {/* ถ้าเปิด edit icon */}
        {showEdit && (
          <Box
            sx={{
              position: "absolute",
              top: editIconPosition.top,
              right: editIconPosition.right,
              backgroundColor: "#fff",
              borderRadius: "50%",
              width: editIconSize,
              height: editIconSize,
              display: "flex",
              alignItems: "center",
              justifyContent: "center",
              cursor: "pointer",
              boxShadow: "0px 1px 3px rgba(0,0,0,0.2)",
              "&:hover": {
                backgroundColor: "#f5f5f5",
              },
              zIndex: 2,
              opacity: uploading ? 0.5 : 1,
              pointerEvents: uploading ? "none" : "auto",
            }}
            onClick={(e) => {
              e.stopPropagation();
              if (!uploading) fileInputRef.current?.click();
            }}
          >
            <Box
              component="img"
              src={Iconedit}
              alt="edit"
              sx={{
                width: editIconFontSize,
                height: editIconFontSize,
                objectFit: "contain",
              }}
            />
          </Box>
        )}

        {/* ถ้าไม่เปิด edit แต่เปิดสถานะ */}
        {!showEdit && statusColor !== "" && (
          <Box
            sx={{
              position: "absolute",
              top: statusIconPosition.top,
              right: statusIconPosition.right,
              backgroundColor: statusColor,
              border: "2px solid white",
              width: statusSize,
              height: statusSize,
              borderRadius: "50%",
              boxShadow: "0px 0px 3px rgba(0,0,0,0.2)",
              zIndex: 1,
            }}
          />
        )}

        <input
          ref={fileInputRef}
          type="file"
          accept="image/*"
          style={{ display: "none" }}
          onChange={handleFileChange}
        />
      </Box>

      <Box sx={{ flex: centerLayout ? 0 : 1 }}>
        {showName && (
          <Box sx={{ textAlign: centerLayout ? "center" : "left" }}>
            <Typography variant="caption" sx={{ color: "#555", display: centerLayout ? "block" : "inline" }}>
              {greeting}
            </Typography>
            <Typography
              variant="h6"
              sx={{ fontWeight: "bold", lineHeight: 1.2, color: "#333" }}
            >
              {UserName}
            </Typography>
          </Box>
        )}
      </Box>

      {/* ปุ่มประวัติของรถ */}
      {showHistoryButton && (
        <Button
          variant="contained"
          onClick={() => navigate("/historybooking")}
          startIcon={
            <Box
              component="img"
              src={logoBus}
              alt="history"
              sx={{
                width: 20,
                height: 20,
                ml: 1,
                filter: "brightness(0) invert(1)",
              }}
            />
          }
          sx={{
            backgroundColor: "#2E3A8C",
            color: "#fff",
            fontSize: "0.9rem",
            borderRadius: 5,
            px: 2,
            height: 36,
            textTransform: "none",
            minWidth: 0,
            mt: -5,
            mr: -5,
            ...buttonSx,
          }}
        >
          ประวัติจองรถ
        </Button>
      )}

      <Modal
        open={openModal}
        onClose={handleCloseModal}
        aria-labelledby="profile-image-modal"
        aria-describedby="full-size-profile-image"
        sx={{
          display: "flex",
          alignItems: "center",
          justifyContent: "center",
        }}
      >
        <Box
          component="img"
          src={displayImage}
          alt="profile-large"
          sx={{
            width: "50%",
            height: "50%",
            objectFit: "contain",
            cursor: "pointer",
          }}
          onClick={handleCloseModal}
        />
      </Modal>
    </Box>
  );
};

export default ProfileComponent;
