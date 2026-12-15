import LeaveHistoryScreen from "@/components/leave/LeaveHistoryScreen";
import { EMPLOYEE_LEAVE_FORM_PATH } from "@/constants/employeePaths";

const EmployeeLeaveHistory = () => (
  <LeaveHistoryScreen formPath={EMPLOYEE_LEAVE_FORM_PATH} />
);

export default EmployeeLeaveHistory;
