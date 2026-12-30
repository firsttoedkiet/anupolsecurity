import { useContext } from "react";
import { Box, Chip } from "@mui/material";
import { SupervisedUserCircle } from "@mui/icons-material";
import { MainContext } from "@/context/Context";
import { useWarehouseLang } from "@/utils/warehouseI18n";
import { activeDelegations } from "@/utils/roleDelegation";

/** แถบใต้หัวแอป บอกว่ากำลังใช้บทบาทแทนใคร และหมดเวลาเมื่อไร */
export default function ActiveDelegationChip() {
  const { auth } = useContext(MainContext)!;
  const { t, lang } = useWarehouseLang();
  const delegations = activeDelegations(auth);
  if (delegations.length === 0) return null;

  return (
    <Box sx={{ px: 2, py: 0.75, display: "flex", flexDirection: "column", gap: 0.5, alignItems: "flex-start", zIndex: 1 }}>
      {delegations.map((d) => (
        <Chip
          key={d.id}
          size="small"
          color="warning"
          variant="outlined"
          icon={<SupervisedUserCircle />}
          label={`${t("แทน", "Acting for")} ${d.delegator_name} (${d.role_name}) ${t("ถึง", "until")} ${new Date(d.ends_at).toLocaleString(lang === "en" ? "en-GB" : "th-TH", { dateStyle: "short", timeStyle: "short" })}`}
          sx={{ maxWidth: "100%" }}
        />
      ))}
    </Box>
  );
}
