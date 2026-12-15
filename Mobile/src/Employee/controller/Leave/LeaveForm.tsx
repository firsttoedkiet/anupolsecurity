import LeaveFormScreen from "@/components/leave/LeaveFormScreen";
import { EMPLOYEE_LEAVE_HISTORY_PATH } from "@/constants/employeePaths";

const EmployeeLeaveForm = () => (
  <LeaveFormScreen historyPath={EMPLOYEE_LEAVE_HISTORY_PATH} showApplicantSignature />
);

export default EmployeeLeaveForm;
