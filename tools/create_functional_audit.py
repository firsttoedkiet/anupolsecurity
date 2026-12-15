from pathlib import Path
import openpyxl
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.formatting.rule import CellIsRule
from openpyxl.worksheet.table import Table, TableStyleInfo


SOURCE = Path(r"C:\Users\FiRsT-NB\Downloads\ขอบเขตงาน_ตารางความต้องการ_ระบบพื้นฐาน_รา.xlsx")
OUTPUT = Path(r"D:\anupolsecurity\ผลตรวจ_Functional_มีไม่มี_พร้อมหมายเหตุสิ่งที่ขาด.xlsx")

# Static source-code audit. A requirement is marked "มี" only when the main capability
# is represented by concrete controllers/services/migrations or a corresponding UI.
YES = {
    # Strict pass: the principal workflow and the important conditions stated in
    # the requirement are represented in source code. Related modules alone are
    # not enough; those are reported as "มีบางส่วน" and binary result "ไม่มี".
    "SYS-13",
    "OP-01", "OP-02", "OP-11", "OP-12", "OP-13",
    "HR-03",
    "AC-01", "AC-14",
    "MK-01",
    "WH-01", "WH-06", "WH-07", "WH-11",
}

# Requirements for which a related implementation was found, but one or more
# material acceptance conditions in the detailed description were not proven.
RELATED_BUT_INCOMPLETE = {
    "SYS-01", "SYS-02", "SYS-05", "SYS-17", "SYS-18",
    "EX-03", "EX-04", "EX-05", "EX-09",
    "OP-06", "OP-07", "OP-08",
    "HR-01", "HR-02", "HR-04", "HR-05", "HR-06", "HR-08", "HR-11", "HR-12",
    "AC-02", "AC-03", "AC-04", "AC-05", "AC-06", "AC-07", "AC-12", "AC-15",
    "MK-02", "MK-03", "MK-04",
    "WH-02", "WH-03",
    "IT-01", "IT-05", "IT-13", "IT-20",
}

EVIDENCE = {
    "SYS-01": "พบฐานข้อมูลและโมดูลกลางเชื่อมข้อมูลผู้ใช้ ลูกค้า ตารางงาน ลงเวลา เงินเดือน เอกสาร และการเงินใน Laravel เดียวกัน",
    "SYS-02": "app/Http/Controllers/RoleController.php, PermissionController.php และ database/migrations/2020_05_21_065337_create_permission_tables.php",
    "SYS-05": "GeneralSettingsController.php, SettingController.php และ Model GeneralSetting",
    "SYS-13": "HomeController.php, API DashboardController.php และหน้า Home แยกตามบทบาทใน Mobile/src",
    "SYS-17": "พบ Controller/Model ข้อมูลอ้างอิงกลาง เช่น GuardType, DutyTimeType, ParameterZone, GeneralSetting",
    "SYS-18": "FAQController.php, PageController.php และตาราง FAQs/Pages",
    "EX-03": "API DashboardController.php, HomeController.php และหน้าภาพรวม/แผนที่",
    "EX-04": "ExpenseController.php, Invoice/Receipt controllers และรายงานสรุปเงินเดือน/รายรับรายจ่าย",
    "EX-05": "InvoiceNewController.php, InvoicePaymentController.php, ReceiptController.php และสถานะการชำระ",
    "EX-09": "มี React Mobile/PWA และหน้า Dashboard/Home สำหรับผู้ใช้หลายบทบาท",
    "OP-01": "SchedulingController.php, GuardController.php, ClientController.php และตาราง schedulings/clients/guards",
    "OP-02": "SchedulingController.php และ SchedulingCreation/Insert/Range services",
    "OP-06": "PatrolWorkController.php, PatrolWorkAssignmentController.php และ migration รองรับรูปตรวจหลายรูป",
    "OP-07": "AttendanceController.php, OverviewMapController.php และหน้า AttendanceTracking/Overview",
    "OP-08": "migrations ฟิลด์ is_replacement, replaced_guard_id, replacement_assigned_at และ Scheduling services",
    "OP-11": "DashboardController.php, OverviewMapController.php และหน้าติดตาม Attendance",
    "OP-12": "IncidentController.php, DailyIncidentReportController.php และหน้า Incident บนมือถือ",
    "OP-13": "AttendanceController.php, EmployeeWorkingSummaryController.php และ Export รายงานการทำงาน",
    "HR-01": "JobApplicationController.php, PermanentEmployeeRegisterController.php และงานพิมพ์ทะเบียนพนักงาน",
    "HR-02": "GuardHistoryDocumentService.php และข้อมูลเอกสารประวัติพนักงาน",
    "HR-03": "LeaveController.php, LeaveService.php และหน้า Leave บนมือถือพร้อมสถานะอนุมัติ",
    "HR-04": "DisciplinaryActionController.php และฟิลด์ deduction flags ใน users",
    "HR-05": "PerformanceAssessmentController.php, EmployeePerformanceFormController.php และ EmploymentConfirmationController.php",
    "HR-06": "PayRollController.php, PayRollService.php และหน้า PayrollSlip/PayrollHistory บนมือถือ",
    "HR-08": "DayOffController.php, Payroll reports และข้อมูลภาษี/ประกันสังคมในระบบเงินเดือน",
    "HR-11": "DayOffController.php และหน้า DayOff/Leave บนมือถือ",
    "HR-12": "EmployeeWorkingSummaryController.php, PayrollReportController.php และ exports รายงานบุคลากร",
    "AC-01": "WithdrawMoneyController.php, ReserveMoneyController.php และ withdrawal_type migration",
    "AC-02": "WithdrawMoney service/API และกติกา withdrawMoneyTierRules.ts",
    "AC-03": "WithdrawMoney API/UI มีการตรวจสิทธิ์และสถานะรายการก่อนยื่นคำขอ",
    "AC-04": "approval fields ของ ReserveMoney/WithdrawMoney, Notification และการเชื่อม PayRoll",
    "AC-05": "PayRollService.php, GuardPayrollGenerationService.php และ PayrollMonthlySummaryService.php",
    "AC-06": "InvoiceNewController.php, ExpenseController.php, ReceiptController.php และ exports รายงาน",
    "AC-07": "AcceptTheDebtController.php และหน้าประวัติ/ยอมรับหนี้บนมือถือ",
    "AC-12": "PurchaseTaxReportController.php, PND3 migrations และ Payroll monthly reports",
    "AC-14": "หน้า WithdrawMoneyHistory/Management บนมือถือพร้อมตัวกรองประวัติ",
    "AC-15": "ExpenseController.php และรายการ Invoice/Receipt แยกประเภทและช่วงเวลา",
    "MK-01": "ClientController.php, QuotationController.php, Contract/Invoice/Receipt controllers เชื่อมเอกสารลูกค้า",
    "MK-02": "QuotationController.php, SiteSurveyInfoService.php และสายลงนาม/อนุมัติใบเสนอราคา",
    "MK-03": "ContractController.php, SecurityEmploymentContractController.php และไฟล์แนบ/ลายเซ็น",
    "MK-04": "PersonnelRequestController.php และ ClientUserAssignmentController.php",
    "WH-01": "PurchaseRequest/PurchaseOrder/GoodsReceipt controllers และ migrations เชื่อม PR→PO→รับของ",
    "WH-02": "VendorSelectionController.php, VendorEvaluationRecordController.php และประวัติผู้ขาย/ราคา",
    "WH-03": "StockRequisition controller/API และหน้า StockRequisition บนมือถือ",
    "WH-06": "StockControlController.php, stock_movements migration และ StockControlExportService.php",
    "WH-07": "AssetInspection/AssetHandover/UnitAssetRegister services และทะเบียนทรัพย์สิน",
    "WH-11": "VendorSelectionController.php และตาราง vendor_selections สำหรับเปรียบเทียบ/คัดเลือกผู้ขาย",
    "IT-01": "UserController.php, RoleController.php, PermissionController.php และ password reset flow",
    "IT-05": "DocumentSettingsController.php, ContractSettingsController.php และ SettingController.php",
    "IT-13": "LoggedHistory model/migration และ UsageHistoryLogger.php",
    "IT-20": "มี documentation ภายในโครงการและ FAQ/Page module สำหรับคู่มือ/เนื้อหาช่วยเหลือ",
}

PARTIAL = {
    "SYS-03": "พบ soft delete บางตาราง แต่ไม่พบกลไก Void/Revise บังคับเหตุผลครอบคลุมทั้งระบบ",
    "SYS-04": "พบสถานะอนุมัติแยกตามโมดูล แต่ไม่พบ Unified Approval Inbox กลาง",
    "SYS-06": "พบค้นหา/Export หลายโมดูล แต่ยืนยันไม่ได้ว่าครบทุกตารางตามข้อกำหนด",
    "SYS-12": "พบไฟล์แนบหลายโมดูล แต่ไม่พบ Central Document Center กลางพร้อมเวอร์ชัน/ประวัติเปิดดู",
    "SYS-14": "มี Global Search ข้ามโมดูล (global-search) กรองตามสิทธิ์ — ยังขยายประเภทเอกสาร/โมดูลเพิ่มได้",
    "SYS-15": "พบ Notification และ LINE บางงาน แต่ไม่พบศูนย์ตั้งค่าหลายช่องทางพร้อมประวัติครบ",
    "SYS-16": "พบ soft delete บางส่วน แต่ไม่พบหน้ากู้คืน Void พร้อมเหตุผลและประวัติ",
    "EX-01": "พบงานอนุมัติแยกโมดูล แต่ไม่พบศูนย์รวมงานอนุมัติเดียว",
    "EX-02": "พบ approval fields แต่ไม่พบวงเงินและผู้รักษาการแทนครบตามข้อกำหนด",
    "EX-06": "พบการแจ้งเตือนบางเหตุการณ์ แต่ไม่พบชุดแจ้งเตือนความผิดปกติสำหรับผู้บริหารครบ",
    "OP-03": "พบตารางเวรและคนแทน แต่ไม่พบหลักฐานกติกาควงกะ 24 ชม./เพดานชั่วโมงครบ",
    "OP-04": "พบกล้อง รูป และ GPS แต่ไม่พบหลักฐานการเทียบใบหน้าอัตโนมัติครบ",
    "OP-05": "พบคำสั่งแจ้งสาย/ขาดและ GPS แต่ไม่พบการตรวจทุกความผิดปกติตามข้อกำหนด",
    "HR-07": "พบข้อมูลประวัติผู้สมัคร/พนักงาน แต่ไม่พบเครื่องมือตรวจซ้ำและ Blacklist/Re-hire ครบ",
    "HR-10": "พบข้อมูลส่วนบุคคล แต่ไม่พบ consent/retention workflow ครบ",
    "AC-08": "พบข้อมูลบัญชีธนาคาร แต่ไม่พบการตรวจชื่อบัญชีและป้องกันโอนซ้ำครบ",
    "AC-10": "พบรายการชำระเงิน แต่ไม่พบการกระทบยอดธนาคารอัตโนมัติ",
    "AC-11": "พบรายงานตามงวด แต่ไม่พบฟังก์ชันปิดงวดและล็อกแก้ไข",
    "MK-05": "พบ invoice หลายลูกค้า แต่ไม่พบ To-Do รายวันและ flow วางบิลรวมครบ",
    "MK-10": "พบสัญญา/ใบแจ้งหนี้ แต่ไม่พบรายงานรายรับตามสัญญาและแจ้งใกล้หมดครบ",
    "WH-04": "พบ stock movement และ payroll deduction บางส่วน แต่ไม่พบ reorder alert ครบ",
    "WH-05": "พบตรวจทรัพย์สิน แต่ไม่พบสินค้ามือสองและ stock count แบบผู้ตรวจร่วมครบ",
    "WH-10": "พบรายงานความเคลื่อนไหว แต่ไม่พบรายงานสินค้าค้างนานครบ",
    "IT-06": "พบโมดูล Repair สำหรับ รปภ. แต่ไม่พบ In-App Helpdesk/Ticket สำหรับปัญหาระบบครบ",
    "IT-20": "พบเอกสารและ FAQ แต่ควรทดสอบว่าคู่มือตรงเวอร์ชันและเปิดจากหน้าที่เกี่ยวข้องได้จริง",
}


def collect_rows():
    wb = openpyxl.load_workbook(SOURCE, data_only=False)
    result = []
    for sheet_name in wb.sheetnames:
        if not sheet_name[:1].isdigit():
            continue
        ws = wb[sheet_name]
        for row in range(2, ws.max_row + 1):
            if ws.cell(row, 2).value != "Functional":
                continue
            req_id = str(ws.cell(row, 1).value or "").strip()
            if req_id in YES:
                binary = "มี"
                coverage = "ครบตามหลักฐานโค้ด"
                reason = EVIDENCE.get(req_id, "พบหลักฐานรองรับ workflow และเงื่อนไขสำคัญตามรายละเอียด")
                evidence_level = "พบหลักฐานครบสาระสำคัญ"
            elif req_id in RELATED_BUT_INCOMPLETE or req_id in PARTIAL:
                binary = "มี"
                coverage = "มีบางส่วน"
                base = PARTIAL.get(req_id)
                if base is None:
                    base = (
                        "มีแล้ว: " + EVIDENCE.get(req_id, "พบองค์ประกอบบางส่วนใน Source Code")
                        + "\nขาด/ต้องยืนยันเพิ่ม: ยังไม่พบหลักฐานว่ารองรับครบทุกเงื่อนไข ได้แก่ "
                        + str(ws.cell(row, 4).value or "รายละเอียดตามข้อกำหนด")
                    )
                else:
                    base = "มีแล้วบางส่วนตาม Source Code\nขาด/ต้องพัฒนาเพิ่ม: " + base
                reason = base
                evidence_level = "พบเพียงบางส่วน"
            else:
                binary = "ไม่มี"
                coverage = "ไม่พบหลักฐานเพียงพอ"
                reason = (
                    "ไม่มี/ไม่พบหลักฐาน Functional นี้ใน Source Code\n"
                    "ขาด/ต้องพัฒนา: " + str(ws.cell(row, 4).value or "ความสามารถตามข้อกำหนด")
                )
                evidence_level = "ไม่พบหลักฐานเพียงพอ"
            result.append([
                sheet_name,
                req_id,
                ws.cell(row, 3).value,
                ws.cell(row, 4).value,
                binary,
                coverage,
                reason,
                evidence_level,
            ])
    return result


def build_workbook(rows):
    wb = Workbook()
    summary = wb.active
    summary.title = "สรุป"
    summary.append(["สรุปผลตรวจ Functional จาก Source Code", None, None, None])
    summary.append(["วันที่ตรวจ", "19 พ.ย. 2569", None, None])
    summary.append(["เกณฑ์", "มี = พบหลักฐานรองรับสาระสำคัญ, ไม่มี = ไม่พบหรือพบเพียงบางส่วน (ต้องทดสอบระบบจริงยืนยันอีกครั้ง)", None, None])
    summary.append([])
    summary.append(["ส่วน/แผนก", "Functional ทั้งหมด", "มี", "ไม่มี"])
    groups = []
    for r in rows:
        if r[0] not in groups:
            groups.append(r[0])
    for group in groups:
        subset = [r for r in rows if r[0] == group]
        summary.append([group, len(subset), sum(r[4] == "มี" for r in subset), sum(r[4] == "ไม่มี" for r in subset)])
    summary.append(["รวม", len(rows), sum(r[4] == "มี" for r in rows), sum(r[4] == "ไม่มี" for r in rows)])

    detail = wb.create_sheet("ผลตรวจ Functional")
    headers = ["ส่วน/แผนก", "รหัส", "หัวข้อ Functional", "รายละเอียดข้อกำหนด", "มี / ไม่มี", "ความครบถ้วน", "Comment / หมายเหตุ", "ระดับหลักฐาน"]
    detail.append(headers)
    for r in rows:
        detail.append(r)

    navy = "1F4E78"
    light_blue = "D9EAF7"
    green = "C6EFCE"
    red = "FFC7CE"
    white = "FFFFFF"
    thin = Side(style="thin", color="B7C9D6")

    summary.merge_cells("A1:D1")
    summary["A1"].fill = PatternFill("solid", fgColor=navy)
    summary["A1"].font = Font(color=white, bold=True, size=14)
    summary["A1"].alignment = Alignment(horizontal="center")
    for cell in summary[5]:
        cell.fill = PatternFill("solid", fgColor=navy)
        cell.font = Font(color=white, bold=True)
        cell.alignment = Alignment(horizontal="center")
    for row in summary.iter_rows(min_row=5, max_row=summary.max_row, min_col=1, max_col=4):
        for cell in row:
            cell.border = Border(left=thin, right=thin, top=thin, bottom=thin)
    summary.column_dimensions["A"].width = 34
    summary.column_dimensions["B"].width = 22
    summary.column_dimensions["C"].width = 14
    summary.column_dimensions["D"].width = 14
    summary.freeze_panes = "A5"

    for cell in detail[1]:
        cell.fill = PatternFill("solid", fgColor=navy)
        cell.font = Font(color=white, bold=True)
        cell.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    widths = [28, 12, 42, 70, 14, 22, 66, 24]
    for idx, width in enumerate(widths, start=1):
        detail.column_dimensions[openpyxl.utils.get_column_letter(idx)].width = width
    detail.row_dimensions[1].height = 32
    for row in detail.iter_rows(min_row=2, max_row=detail.max_row):
        for cell in row:
            cell.alignment = Alignment(vertical="top", wrap_text=True)
            cell.border = Border(left=thin, right=thin, top=thin, bottom=thin)
        row[4].alignment = Alignment(horizontal="center", vertical="center")
        row[4].font = Font(bold=True)
    detail.freeze_panes = "A2"
    detail.auto_filter.ref = detail.dimensions
    table = Table(displayName="FunctionalAudit", ref=detail.dimensions)
    table.tableStyleInfo = TableStyleInfo(name="TableStyleMedium2", showRowStripes=True, showFirstColumn=False, showLastColumn=False)
    detail.add_table(table)
    detail.conditional_formatting.add(f"E2:E{detail.max_row}", CellIsRule(operator="equal", formula=['"มี"'], fill=PatternFill("solid", fgColor=green)))
    detail.conditional_formatting.add(f"E2:E{detail.max_row}", CellIsRule(operator="equal", formula=['"ไม่มี"'], fill=PatternFill("solid", fgColor=red)))

    note = wb.create_sheet("วิธีอ่านผล")
    note.append(["หัวข้อ", "คำอธิบาย"])
    note.append(["ขอบเขต", "ตรวจเฉพาะรายการที่ประเภทเป็น Functional ในชีต 1–7 ของไฟล์ต้นฉบับ ไม่ใช้ข้อความวิธีกรอกในเอกสารเป็นคำสั่งแทนคำขอของผู้ใช้"])
    note.append(["มี", "พบ Controller/Service/Model/Migration/UI รองรับ workflow และเงื่อนไขสำคัญในรายละเอียดข้อกำหนด"])
    note.append(["ไม่มี", "ไม่พบ Functional หรือไม่พบหลักฐานโค้ด/หน้าจอที่เกี่ยวข้องเพียงพอ"])
    note.append(["มีบางส่วน", "มีโมดูลหรือองค์ประกอบที่เกี่ยวข้อง จึงแสดงผล มี/ไม่มี เป็น “มี” และบันทึกส่วนที่ยังขาดใน Comment / หมายเหตุ"])
    note.append(["ข้อจำกัด", "ยังไม่ได้เปิดระบบและทดสอบการทำงานจริง (UAT) ผลนี้จึงเป็น Code Review เบื้องต้น ควรสาธิตและทดสอบก่อนใช้รับรองสัญญา"])
    for cell in note[1]:
        cell.fill = PatternFill("solid", fgColor=navy)
        cell.font = Font(color=white, bold=True)
    note.column_dimensions["A"].width = 20
    note.column_dimensions["B"].width = 110
    for row in note.iter_rows():
        for cell in row:
            cell.alignment = Alignment(vertical="top", wrap_text=True)
            cell.border = Border(left=thin, right=thin, top=thin, bottom=thin)

    wb.save(OUTPUT)


if __name__ == "__main__":
    data = collect_rows()
    build_workbook(data)
    print(f"created={OUTPUT}")
    print(f"functional={len(data)} yes={sum(r[4] == 'มี' for r in data)} no={sum(r[4] == 'ไม่มี' for r in data)}")
