import ComplainantManagementBase from "@/Employee/controller/Complainant/ComplainantManagement";
import { GUARD_HOME_PATH } from "@/constants/guardPaths";

const GuardComplainantManagement = () => (
  <ComplainantManagementBase
    homePath={GUARD_HOME_PATH}
    formPath="/driver/complainant/form"
    portal="guard"
  />
);

export default GuardComplainantManagement;
