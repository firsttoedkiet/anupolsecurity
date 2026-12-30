import { useContext, useEffect } from "react";
import "./css/App.css";
import { ThemeProvider, createTheme } from "@mui/material";
import { Navigate, Route, Routes, useLocation } from "react-router-dom";
import { MainContext } from "./context/Context";
import Home from "./Employee/controller/Home/Home";
import Register from "./Guard/controller/Register/Register";
import VerifyOTP from "./Guard/controller/Register/Verify";
import Reservation from "./Employee/controller/Booking/Reservation";
import ChooseBus from "./Employee/controller/Booking/ChooseBus";
import SeatBooking from "./Employee/controller/Booking/SeatBooking";
import ConfirmBooking from "./Employee/controller/Booking/ConfirmBooking";
import Appeal from "./Employee/controller/Appeal/Appeal";
import ReviewDriver from "./Employee/controller/Appeal/ReviewDriver";
import DriverRatingSummary from "./Employee/controller/Appeal/DriverRatingSummary";
import AppealForm from "./Employee/controller/Appeal/Component/AppealForm";
import AppealRichMenu from "./Employee/controller/Appeal/AppealRichMenu";
import Profile from "./Employee/controller/Profile/Profile";
import EditProfile from "./Employee/controller/Profile/EditProfile";
import HistoryBooking from "./Employee/controller/History/HistoryBooking";
import HistoryRoute from "./Employee/controller/History/HistoryRoute";
import ShowReviewDriver from "./Employee/controller/Appeal/ShowReviewDriver";
import RateDriver from "./Employee/controller/Appeal/RateDriver";
import BookingEvent from "./Employee/controller/Booking/Event/FormBookingEvent";
import BookingStatus from "./Employee/controller/Booking/Event/BookingStatus";
import BookingDetail from "./Employee/controller/Booking/BookingDetail";
import FormContract from "./Employee/controller/Booking/component/FormContract";
import TaskToday from "./Guard/controller/TaskToday/TaskToday";
import TaskDetail from "./Guard/controller/TaskToday/TaskDetail";
import ProfileGuard from "./Guard/controller/Profile/Profile";
import ReadinessPage from "./Guard/controller/Readiness/Readiness";
import VehicleCheckForm from "./Guard/controller/Readiness/VehicleCheckForm";
import TaskFinish from "./Guard/controller/TaskToday/TaskFinish";
import HistoryRouteDriver from "./Guard/controller/TaskToday/HistoryRoute";
import RepairReadiness from "./Guard/controller/Readiness/RepaireReadiness";
import RepairPage from "./Guard/controller/Repair/Repair";
import MyAccount from "./Guard/controller/Account/MyAccount";
import DriverRatings from "./Guard/controller/Account/DriverRatings";
import LeaveForm from "./Guard/controller/Leave/LeaveForm";
import LeaveHistory from "./Guard/controller/Leave/LeaveHistory";
import ResignationForm from "./Guard/controller/Resignation/ResignationForm";
import ResignationHistory from "./Guard/controller/Resignation/ResignationHistory";
import ResignationDetail from "./Guard/controller/Resignation/ResignationDetail";
import DayOffForm from "./Guard/controller/day-off/DayOffForm";
import DayOffHistory from "./Guard/controller/day-off/DayOffHistory";
import RepairRequestList from "./Guard/controller/Repair/RepairList";
import LineAccess from "./Auth/LineAccess";
import LoadingPage from "./_layout/LoadingPage";
import WeeklyReservation from "./Employee/controller/Booking/WeeklyReservation";
import CheckSpot from "./Guard/controller/CheckSpot/CheckSpot";
import CheckIn from "./Guard/controller/CheckIn/CheckIn";
import EmployeeCheckIn from "./Employee/controller/CheckIn/CheckIn";
import TrackVehicle from "./Employee/controller/Track/TrackVehicle";
import TrackRentalCar from "./Employee/controller/Track/TrackRentalCar";
import RentalOrderDetail from "./Employee/controller/Booking/RentalOrderDetail";
import AccidentReportForm from "./Guard/controller/Accident/AccidentReportForm";
import DriverComplaints from "./Guard/controller/Account/DriverComplaints";
import DriverComplaintDetail from "./Guard/controller/Account/DriverComplaintDetail";
import ContactAdmin from "./Employee/controller/Contact/ContactAdmin";
import JobApplication from "./Employee/controller/JobApplication/JobApplication";
import LeaveManagement from "./Employee/controller/Leave/LeaveManagement";
import EmployeeLeaveForm from "./Employee/controller/Leave/LeaveForm";
import EmployeeLeaveHistory from "./Employee/controller/Leave/LeaveHistory";
import IncidentManagement from "./Employee/controller/Incident/IncidentManagement";
import ComplainantManagement from "./Employee/controller/Complainant/ComplainantManagement";
import EmployeeComplainantForm from "./Employee/controller/Complainant/ComplainantForm";
import GuardComplainantForm from "./Guard/controller/Complainant/ComplainantForm";
import AnnouncementManagement from "./Employee/controller/Announcement/AnnouncementManagement";
import StockRequisitionManagement from "./Employee/controller/StockRequisition/StockRequisitionHistory";
import StockRequisitionManagementDetail from "./Employee/controller/StockRequisition/StockRequisitionDetail";
import EmployeeStockScan from "./Employee/controller/StockScan/StockScan";
import PayrollManagement from "./Employee/controller/Payroll/PayrollHistory";
import PayrollManagementDetail from "./Employee/controller/Payroll/PayrollDetail";
import PayrollForm from "./Employee/controller/Payroll/PayrollForm";
import AcceptTheDebtManagement from "./Employee/controller/accept-the-debt/AcceptTheDebtHistory";
import AcceptTheDebtManagementDetail from "./Employee/controller/accept-the-debt/AcceptTheDebtDetail";
import AcceptTheDebtForm from "./Employee/controller/accept-the-debt/AcceptTheDebtForm";
import AttendanceManagement from "./Employee/controller/Attendance/AttendanceHistory";
import AttendanceTracking from "./Employee/controller/Attendance/AttendanceTracking";
import AttendanceManagementDetail from "./Employee/controller/Attendance/AttendanceDetail";
import SpotCheckTracking from "./Employee/controller/SpotCheck/SpotCheckTracking";
import SpotCheckDetail from "./Employee/controller/SpotCheck/SpotCheckDetail";
import PatrolSurveyList from "./Employee/controller/PatrolSurvey/PatrolSurveyList";
import PatrolSurveyDetail from "./Employee/controller/PatrolSurvey/PatrolSurveyDetail";
import EmergencyNumbersPage from "./Employee/controller/Emergency/EmergencyNumbers";
import ContactStaff from "./Guard/controller/Contact/ContactStaff";
import IncidentForm from "./Guard/controller/Incident/IncidentForm";
import IncidentHistory from "./Guard/controller/Incident/IncidentHistory";
import GuardComplainantManagement from "./Guard/controller/Complainant/ComplainantManagement";
import StockRequisitionHistory from "./Guard/controller/StockRequisition/StockRequisitionHistory";
import UniformReturnHistory from "./Guard/controller/UniformReturn/UniformReturnHistory";
import UniformReturnForm from "./Guard/controller/UniformReturn/UniformReturnForm";
import UniformReturnDetail from "./Guard/controller/UniformReturn/UniformReturnDetail";
import StockRequisitionForm from "./Guard/controller/StockRequisition/StockRequisitionForm";
import StockRequisitionDetail from "./Guard/controller/StockRequisition/StockRequisitionDetail";
import PayrollHistory from "./Guard/controller/Payroll/PayrollHistory";
import PayrollDetail from "./Guard/controller/Payroll/PayrollDetail";
import AcceptTheDebtHistory from "./Guard/controller/accept-the-debt/AcceptTheDebtHistory";
import AcceptTheDebtDetail from "./Guard/controller/accept-the-debt/AcceptTheDebtDetail";
import WithdrawMoneyHistory from "./Guard/controller/WithdrawMoney/WithdrawMoneyHistory";
import WithdrawMoneyForm from "./Guard/controller/WithdrawMoney/WithdrawMoneyForm";
import WithdrawMoneyManagement from "./Employee/controller/WithdrawMoney/WithdrawMoneyManagement";
import WithdrawMoneyRequestForm from "./Employee/controller/WithdrawMoney/WithdrawMoneyRequestForm";
import LoginGuard from "./Auth/LoginGuard";
import HomeGuard from "./Guard/controller/Home/Home";
import TrainingList from "./Guard/controller/Training/TrainingList";
import TrainingCourse from "./Guard/controller/Training/TrainingCourse";
import TrainingExam from "./Guard/controller/Training/TrainingExam";
import TrainingHistory from "./Guard/controller/Training/TrainingHistory";
import TrainingAttemptList from "./Guard/controller/Training/TrainingAttemptList";
import TrainingResultDetail from "./Guard/controller/Training/TrainingResultDetail";
import EmployeeTrainingList from "./Employee/controller/Training/TrainingList";
import EmployeeTrainingCourse from "./Employee/controller/Training/TrainingCourse";
import EmployeeTrainingExam from "./Employee/controller/Training/TrainingExam";
import EmployeeTrainingHistory from "./Employee/controller/Training/TrainingHistory";
import EmployeeTrainingAttemptList from "./Employee/controller/Training/TrainingAttemptList";
import EmployeeTrainingResultDetail from "./Employee/controller/Training/TrainingResultDetail";
import AnnouncementDetail from "./Guard/controller/Announcement/AnnouncementDetail";
import GuardAnnouncements from "./Guard/controller/Announcement/Announcements";
import GuardAttendanceHistory from "./Guard/controller/Attendance/AttendanceHistory";
import PatrolWorkHistory from "./Guard/controller/Patrol/PatrolWorkHistory";
import PatrolWorkHistoryDetail from "./Guard/controller/Patrol/PatrolWorkHistoryDetail";
import GuardAttendanceDetail from "./Guard/controller/Attendance/AttendanceDetail";
import HomeAdmin from "./Admin/controller/Home/Home";
import JobApplicationAdmin from "./Admin/controller/JobApplication/JobApplication";
import LeaveManagementAdmin from "./Admin/controller/Leave/LeaveManagement";
import AnnouncementManagementAdmin from "./Admin/controller/Announcement/AnnouncementManagement";
import IncidentManagementAdmin from "./Admin/controller/Incident/IncidentManagement";
import ComplainantManagementAdmin from "./Admin/controller/Complainant/ComplainantManagement";
import OpenExternalBrowserGate from "./components/OpenExternalBrowserGate";
import {
  isClientPortalRole,
  isEmployeePortalAllowedRole,
  normalizePortalRole,
} from "./Employee/employeePortalRoles";
import {
  EMPLOYEE_DAY_OFF_BASE_PATH,
  EMPLOYEE_DAY_OFF_FORM_PATH,
  EMPLOYEE_DAY_OFF_HISTORY_PATH,
  EMPLOYEE_HOME_PATH,
  EMPLOYEE_LEAVE_FORM_PATH,
  EMPLOYEE_LEAVE_HISTORY_PATH,
  EMPLOYEE_TRAINING_LIST_PATH,
} from "./constants/employeePaths";
import EmployeeDayOffForm from "./Employee/controller/day-off/DayOffForm";
import EmployeeDayOffHistory from "./Employee/controller/day-off/DayOffHistory";
import { GUARD_HOME_PATH, GUARD_PROFILE_PATH, GUARD_ATTENDANCE_HISTORY_PATH, GUARD_ANNOUNCEMENTS_PATH, GUARD_PATROL_HISTORY_PATH } from "./constants/guardPaths";
import {
  CLIENT_ATTENDANCES_PATH,
  CLIENT_HOME_PATH,
  CLIENT_INCIDENTS_PATH,
  CLIENT_INVOICES_PATH,
  CLIENT_NOTES_PATH,
  CLIENT_PROFILE_PATH,
  CLIENT_RECEIPTS_PATH,
  CLIENT_SCHEDULES_PATH,
  CLIENT_SPOT_CHECK_DETAIL_PATH,
  CLIENT_SPOT_CHECKS_PATH,
  CLIENT_OVERVIEW_PATH,
  CLIENT_OVERVIEW_GUARD_PATH,
  CLIENT_OVERVIEW_LOCATION_PATH,
} from "./constants/clientPaths";
import ClientHome from "./Client/controller/Home/Home";
import ClientProfile from "./Client/controller/Profile/Profile";
import ClientSchedules from "./Client/controller/Schedules/Schedules";
import ClientScheduleDetail from "./Client/controller/Schedules/ScheduleDetail";
import ClientInvoices from "./Client/controller/Invoices/Invoices";
import ClientInvoiceDetail from "./Client/controller/Invoices/InvoiceDetail";
import ClientReceipts from "./Client/controller/Receipts/Receipts";
import ClientReceiptDetail from "./Client/controller/Receipts/ReceiptDetail";
import ClientIncidents from "./Client/controller/Incidents/Incidents";
import ClientIncidentDetail from "./Client/controller/Incidents/IncidentDetail";
import ClientNotes from "./Client/controller/Notes/Notes";
import ClientNoteDetail from "./Client/controller/Notes/NoteDetail";
import ClientAttendances from "./Client/controller/Attendances/Attendances";
import ClientAttendanceDetail from "./Client/controller/Attendances/AttendanceDetail";
import ClientSpotChecks from "./Client/controller/SpotChecks/SpotChecks";
import ClientSpotCheckDetail from "./Client/controller/SpotChecks/SpotCheckDetail";
import ClientOverview from "./Client/controller/overview/Overview";
import ClientGuardActivity from "./Client/controller/overview/GuardActivity";
import ClientLocationOverviewDetail from "./Client/controller/overview/LocationDetail";
import { syncWebAppManifest } from "./utils/webAppManifest";

function App() {
  const { auth, authLoading, darkMode }: any = useContext(MainContext);
  const location = useLocation();

  useEffect(() => {
    syncWebAppManifest(window.location.pathname);
  }, [location.pathname]);

  const theme = createTheme({
    spacing: 4,
    palette: {
      mode: darkMode ? "dark" : "light",
      primary: {
        main: "rgb(23 37 84 / 1)",
        contrastText: "#fff",
      },
    },
    typography: {
      fontFamily: "Sarabun, sans-serif",
    },
    components: {
      MuiOutlinedInput: {
        styleOverrides: {
          root: {
            backgroundColor: darkMode ? undefined : "#fff",
          },
        },
      },
    },
  });

  // ฟังก์ชันช่วยในการจัดการ redirect
  // const getDefaultRedirect = () => {
  //   if (auth.status) {
  //     // ถ้า login แล้ว
  //     if (auth.role === "driver") {
  //       return "/driver/home";
  //     } else if (auth.role === "Employee" || auth.role === "Employee-admin" || auth.role === "employee") {
  //       return "/home";
  //     }
  //   }
  //   // ถ้ายังไม่ login - redirect ตาม path ปัจจุบัน
  //   const currentPath = location.pathname;
  //   if (currentPath.startsWith("/driver")) {
  //     return "/driver"; // StartDriver page
  //   }
  //   return "/start"; // Start page
  // };


  return (
    <ThemeProvider theme={theme}>
      <OpenExternalBrowserGate>
        {authLoading ? (
          <LoadingPage />
        ) : (
      <Routes>
        {/* Line Access Route - อนุญาตให้เข้าได้เสมอ */}
        <Route path="/line/:token" element={<LineAccess />} />

        {/* พนักงานเช็คตำแหน่งรถ จาก rich menu */}
        <Route path="/track/:detailId" element={<TrackVehicle />} />
        <Route path="/track-rental/:orderId" element={<TrackRentalCar />} />

        {/* Public Routes */}
        {/* ลิงก์เดิม: ทุกบทบาทใช้หน้าเข้าสู่ระบบเดียวกัน */}
        <Route path="/mobile/login" element={<Navigate to={`/mobile/guard/login${location.search}`} replace />} />
        <Route path="/mobile/guard/login" element={<LoginGuard />} />
        <Route path="/mobile/guard/register" element={<Register />} />

        <Route path="/driver/home" element={<Navigate to={GUARD_HOME_PATH} replace />} />
        <Route path="/driver/profile" element={<Navigate to={GUARD_PROFILE_PATH} replace />} />

        <Route path="/driver/readiness/:detailId" element={<ReadinessPage />} />
        <Route path="/driver/readiness/repair" element={<RepairReadiness />} />

        {/* Root redirect */}
        {/* <Route path="/" element={<Navigate to={getDefaultRedirect()} replace />} /> */}

        {/* Super Admin Routes */}
        {auth.status && auth.role === "super admin" && (
          <>
            <Route path="/admin/home" element={<HomeAdmin />} />
            <Route path="/admin/job-application" element={<JobApplicationAdmin />} />
            <Route path="/admin/leave-management" element={<LeaveManagementAdmin />} />
            <Route path="/admin/announcement-management" element={<AnnouncementManagementAdmin />} />
            <Route path="/admin/incident-management" element={<IncidentManagementAdmin />} />
            <Route path="/admin/complainant-management" element={<ComplainantManagementAdmin />} />
          </>
        )}

        {/* Client portal (ลูกค้า) */}
        {auth.status && isClientPortalRole(auth.role) && (
          <>
            <Route path={CLIENT_HOME_PATH} element={<ClientHome />} />
            <Route path={CLIENT_PROFILE_PATH} element={<ClientProfile />} />
            <Route path={CLIENT_SCHEDULES_PATH} element={<ClientSchedules />} />
            <Route path={`${CLIENT_SCHEDULES_PATH}/:id`} element={<ClientScheduleDetail />} />
            <Route path={CLIENT_INVOICES_PATH} element={<ClientInvoices />} />
            <Route path={`${CLIENT_INVOICES_PATH}/:id`} element={<ClientInvoiceDetail />} />
            <Route path={CLIENT_RECEIPTS_PATH} element={<ClientReceipts />} />
            <Route path={`${CLIENT_RECEIPTS_PATH}/:id`} element={<ClientReceiptDetail />} />
            <Route path={CLIENT_INCIDENTS_PATH} element={<ClientIncidents />} />
            <Route path={`${CLIENT_INCIDENTS_PATH}/:id`} element={<ClientIncidentDetail />} />
            <Route path={CLIENT_NOTES_PATH} element={<ClientNotes />} />
            <Route path={`${CLIENT_NOTES_PATH}/:id`} element={<ClientNoteDetail />} />
            <Route path={CLIENT_ATTENDANCES_PATH} element={<ClientAttendances />} />
            <Route path={`${CLIENT_ATTENDANCES_PATH}/:id`} element={<ClientAttendanceDetail />} />
            <Route path={CLIENT_SPOT_CHECKS_PATH} element={<ClientSpotChecks />} />
            <Route path={CLIENT_SPOT_CHECK_DETAIL_PATH} element={<ClientSpotCheckDetail />} />
            <Route path={CLIENT_OVERVIEW_PATH} element={<ClientOverview />} />
            <Route path={`${CLIENT_OVERVIEW_GUARD_PATH}/:guardId`} element={<ClientGuardActivity />} />
            <Route
              path={`${CLIENT_OVERVIEW_LOCATION_PATH}/:clientLocationId`}
              element={<ClientLocationOverviewDetail />}
            />
          </>
        )}

        {/* Employee/Employee Routes — ไม่รวมสายตรวจ (ใช้แอปรปภ.) */}
        {auth.status &&
          isEmployeePortalAllowedRole(auth.role) &&
          normalizePortalRole(auth.role) !== "patrol" &&
          !auth.user?.is_patrol_role && (
          <>
            <Route path={EMPLOYEE_HOME_PATH} element={<Home />} />
            <Route path="/choosebus" element={<ChooseBus />} />
            {/* <Route path="/reservation" element={<Reservation />} /> */}
            <Route path="/reservation/:routeId" element={<Reservation />} />
            <Route path="/reservation/edit/:bookingId" element={<Reservation />} />
            <Route path="/reservation/weekly/:routeId" element={<WeeklyReservation />} />
            <Route path="/confirmbooking/:routeId" element={<ConfirmBooking />} />
            <Route path="/confirmbooking/edit/:bookingId" element={<ConfirmBooking />} />
            <Route path="/appeal/:busId" element={<Appeal />} />
            <Route path="/appeal/review/history/:busId" element={<ReviewDriver />} />
            <Route path="/appeal/review/form" element={<AppealForm />} />
            <Route path="/appeal/richmenu" element={<AppealRichMenu />} />
            <Route path="/appeal/review/show/:id" element={<ShowReviewDriver />} />
            <Route path="/appeal/rate/:busId" element={<RateDriver />} />
            <Route path="/appeal/review/rating-summary/:id" element={<DriverRatingSummary />} />
            <Route path="/profile" element={<Profile />} />
            <Route path="/profile/edit" element={<EditProfile />} />
            <Route path="/historybooking" element={<HistoryBooking />} />
            <Route path="/historyroute" element={<HistoryRoute />} />
            <Route path="/booking/detail/:bookingId" element={<BookingDetail />} />
            <Route path="/rental-order/detail/:orderId" element={<RentalOrderDetail />} />
            <Route path="/contract/form" element={<FormContract />} />
            <Route path="/booking/event/form" element={<BookingEvent />} />
            <Route path="/booking/event/status" element={<BookingStatus />} />
            <Route path="/contact-admin" element={<ContactAdmin />} />
            <Route path="/emergency" element={<EmergencyNumbersPage />} />
            <Route path="/job-application" element={<JobApplication />} />
            <Route path="/leave-management" element={<LeaveManagement />} />
            <Route path={EMPLOYEE_LEAVE_HISTORY_PATH} element={<EmployeeLeaveHistory />} />
            <Route path={EMPLOYEE_LEAVE_FORM_PATH} element={<EmployeeLeaveForm />} />
            <Route path="/incident-management" element={<IncidentManagement />} />
            <Route path="/complainant-management" element={<ComplainantManagement />} />
            <Route path="/complainant-management/form" element={<EmployeeComplainantForm />} />
            <Route path="/announcement-management" element={<AnnouncementManagement />} />
            <Route path="/announcement/:id" element={<AnnouncementDetail />} />
            <Route path="/stock-requisition-management" element={<StockRequisitionManagement />} />
            <Route path="/stock-requisition-management/:id" element={<StockRequisitionManagementDetail />} />
            <Route path="/stock-scan" element={<EmployeeStockScan />} />
            <Route path="/payroll-management" element={<PayrollManagement />} />
            <Route path="/payroll-management/create" element={<PayrollForm />} />
            <Route path="/payroll-management/:id" element={<PayrollManagementDetail />} />
            <Route path="/accept-the-debt-management" element={<AcceptTheDebtManagement />} />
            <Route path="/accept-the-debt-management/create" element={<AcceptTheDebtForm />} />
            <Route path="/accept-the-debt-management/:id/edit" element={<AcceptTheDebtForm />} />
            <Route path="/accept-the-debt-management/:id" element={<AcceptTheDebtManagementDetail />} />
            <Route path="/attendance-management" element={<AttendanceManagement />} />
            <Route path="/attendance-tracking" element={<AttendanceTracking />} />
            <Route path="/attendance-management/:id" element={<AttendanceManagementDetail />} />
            <Route path="/spot-check-tracking" element={<SpotCheckTracking />} />
            <Route path="/spot-check-tracking/detail" element={<SpotCheckDetail />} />
            <Route path="/patrol-surveys" element={<PatrolSurveyList />} />
            <Route path="/patrol-surveys/:id" element={<PatrolSurveyDetail />} />
            <Route path="/withdraw-money-management" element={<WithdrawMoneyManagement />} />
            <Route path="/withdraw-money-management/form" element={<WithdrawMoneyRequestForm />} />
            <Route path="/check-in" element={<EmployeeCheckIn />} />
            <Route path={`${EMPLOYEE_TRAINING_LIST_PATH}/history`} element={<EmployeeTrainingHistory />} />
            <Route
              path={`${EMPLOYEE_TRAINING_LIST_PATH}/:courseId/attempts`}
              element={<EmployeeTrainingAttemptList />}
            />
            <Route
              path={`${EMPLOYEE_TRAINING_LIST_PATH}/:courseId/result/:attemptId`}
              element={<EmployeeTrainingResultDetail />}
            />
            <Route
              path={`${EMPLOYEE_TRAINING_LIST_PATH}/:courseId/exam/:attemptId`}
              element={<EmployeeTrainingExam />}
            />
            <Route path={EMPLOYEE_TRAINING_LIST_PATH} element={<EmployeeTrainingList />} />
            <Route path={`${EMPLOYEE_TRAINING_LIST_PATH}/:courseId`} element={<EmployeeTrainingCourse />} />
            <Route path={EMPLOYEE_DAY_OFF_HISTORY_PATH} element={<EmployeeDayOffHistory />} />
            <Route path={EMPLOYEE_DAY_OFF_FORM_PATH} element={<EmployeeDayOffForm />} />
            <Route path={`${EMPLOYEE_DAY_OFF_BASE_PATH}/edit/:id`} element={<EmployeeDayOffForm />} />
          </>
        )}

        {/* Driver / Security Guard Routes — รวมสายตรวจ (Patrol) */}
        {auth.status &&
          (auth.role === "security guard" ||
            auth.role === "security_guard" ||
            normalizePortalRole(auth.role) === "patrol" ||
            auth.user?.is_patrol_role === true) && (
          <>
            <Route path="/mobile/guard/home" element={<HomeGuard />} />
            <Route path={GUARD_ANNOUNCEMENTS_PATH} element={<GuardAnnouncements />} />
            <Route path="/mobile/guard/announcement/:id" element={<AnnouncementDetail />} />
            <Route path={GUARD_ATTENDANCE_HISTORY_PATH} element={<GuardAttendanceHistory />} />
            <Route path={`${GUARD_ATTENDANCE_HISTORY_PATH}/:id`} element={<GuardAttendanceDetail />} />
            <Route path={GUARD_PATROL_HISTORY_PATH} element={<PatrolWorkHistory />} />
            <Route path={`${GUARD_PATROL_HISTORY_PATH}/:date`} element={<PatrolWorkHistoryDetail />} />
            <Route path="/patrol-surveys" element={<PatrolSurveyList />} />
            <Route path="/patrol-surveys/:id" element={<PatrolSurveyDetail />} />
            <Route path="/driver/task" element={<TaskToday />} />
            <Route path="/driver/task-detail/:detailId" element={<TaskDetail />} />
            <Route path="/driver/task/finished" element={<TaskFinish />} />
            <Route path="/driver/task/history/:routeId" element={<HistoryRouteDriver />} />
            <Route path="/mobile/guard/profile" element={<ProfileGuard />} />
            <Route path="/mobile/guard/profile/edit" element={<EditProfile />} />
            <Route path="/driver/readiness/vehiclecheckform" element={<VehicleCheckForm />} />
            <Route path="/driver/repair" element={<RepairPage />} />
            <Route path="/driver/repair/list" element={<RepairRequestList />} />
            <Route path="/driver/myaccount" element={<MyAccount />} />
            <Route path="/driver/ratings" element={<DriverRatings />} />
            <Route path="/driver/complaints" element={<DriverComplaints />} />
            <Route path="/driver/complaints/:id" element={<DriverComplaintDetail />} />
            <Route path="/driver/leave/history" element={<LeaveHistory />} />
            <Route path="/driver/leave/form" element={<LeaveForm />} />
            <Route path="/driver/resignation/history" element={<ResignationHistory />} />
            <Route path="/driver/resignation/form" element={<ResignationForm />} />
            <Route path="/driver/resignation/:id" element={<ResignationDetail />} />
            <Route path="/driver/day-off/history" element={<DayOffHistory />} />
            <Route path="/driver/day-off/form" element={<DayOffForm />} />
            <Route path="/driver/day-off/edit/:id" element={<DayOffForm />} />
            <Route path="/driver/stock-requisition/history" element={<StockRequisitionHistory />} />
            <Route path="/driver/stock-requisition/form" element={<StockRequisitionForm />} />
            <Route path="/driver/stock-requisition/edit/:id" element={<StockRequisitionForm />} />
            <Route path="/driver/stock-requisition/:id" element={<StockRequisitionDetail />} />
            <Route path="/driver/uniform-return/history" element={<UniformReturnHistory />} />
            <Route path="/driver/uniform-return/form" element={<UniformReturnForm />} />
            <Route path="/driver/uniform-return/edit/:id" element={<UniformReturnForm />} />
            <Route path="/driver/uniform-return/:id" element={<UniformReturnDetail />} />
            <Route path="/driver/payroll/history" element={<PayrollHistory />} />
            <Route path="/driver/payroll/:id" element={<PayrollDetail />} />
            <Route path="/driver/accept-the-debt/history" element={<AcceptTheDebtHistory />} />
            <Route path="/driver/accept-the-debt/:id" element={<AcceptTheDebtDetail />} />
            <Route path="/driver/withdraw-money/history" element={<WithdrawMoneyHistory />} />
            <Route path="/driver/withdraw-money/form" element={<WithdrawMoneyForm />} />
            <Route path="/driver/incident/form" element={<IncidentForm />} />
            <Route path="/driver/incident/history" element={<IncidentHistory />} />
            <Route path="/driver/complainant" element={<GuardComplainantManagement />} />
            <Route path="/driver/complainant/form" element={<GuardComplainantForm />} />
            <Route path="/driver/accident/report" element={<AccidentReportForm />} />
            <Route path="/driver/contact-staff" element={<ContactStaff />} />
            <Route path="/driver/check-spot" element={<CheckSpot />} />
            <Route path="/driver/check-in" element={<CheckIn />} />
            <Route path="/driver/training/history" element={<TrainingHistory />} />
            <Route path="/driver/training/:courseId/attempts" element={<TrainingAttemptList />} />
            <Route path="/driver/training/:courseId/result/:attemptId" element={<TrainingResultDetail />} />
            <Route path="/driver/training/:courseId/exam/:attemptId" element={<TrainingExam />} />
            <Route path="/driver/training" element={<TrainingList />} />
            <Route path="/driver/training/:courseId" element={<TrainingCourse />} />
          </>
        )}

        {/* Fallback route */}
        {/* <Route path="*" element={<Navigate to={getDefaultRedirect()} replace />} /> */}
        <Route path="*" element={<Navigate to="/mobile/guard/login" replace />} />
      </Routes>
        )}
      </OpenExternalBrowserGate>
    </ThemeProvider>
  );
}

export default App;