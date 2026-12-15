from pathlib import Path
import importlib.util
import sys
import openpyxl
from openpyxl import Workbook
from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
from openpyxl.formatting.rule import CellIsRule
from openpyxl.worksheet.table import Table, TableStyleInfo

ROOT = Path(r"D:\anupolsecurity")
SOURCE = Path(r"C:\Users\FiRsT-NB\Downloads\ขอบเขตงาน_ตารางความต้องการ_ระบบพื้นฐาน_รา.xlsx")
SOURCE_SHEET = sys.argv[1] if len(sys.argv) > 1 else "1.1_แผนกบริหาร"
SHEET_TITLE = sys.argv[2] if len(sys.argv) > 2 else "แผนกบริหาร"
OUTPUT_NAME = sys.argv[3] if len(sys.argv) > 3 else "ผลตรวจ_แผนกบริหาร.xlsx"
TABLE_NAME = sys.argv[4] if len(sys.argv) > 4 else "ExecutiveAudit"
OUTPUT = ROOT / OUTPUT_NAME

spec = importlib.util.spec_from_file_location("audit", ROOT / "tools" / "create_functional_audit.py")
audit = importlib.util.module_from_spec(spec)
spec.loader.exec_module(audit)


def result(req_id, detail):
    if req_id in audit.YES:
        return "มี", "มีครบตามหลักฐาน Source Code ที่ตรวจพบ"
    if req_id in audit.RELATED_BUT_INCOMPLETE or req_id in audit.PARTIAL:
        specific = audit.PARTIAL.get(req_id)
        if specific:
            return "ไม่มี", "มีแล้วบางส่วนตาม Source Code\nขาด/ต้องพัฒนาเพิ่ม: " + specific
        evidence = audit.EVIDENCE.get(req_id, "พบโมดูลหรือองค์ประกอบที่เกี่ยวข้องใน Source Code")
        return "ไม่มี", (
            "มีแล้ว: " + evidence
            + "\nขาด/ต้องยืนยันเพิ่ม: ยังไม่พบหลักฐานว่ารองรับครบทุกเงื่อนไขตามรายละเอียด ได้แก่ "
            + str(detail or "รายละเอียด Functional ที่ระบุ")
        )
    return "ไม่มี", "ขาด/ต้องพัฒนา Functional นี้ทั้งหมด: " + str(detail or "รายละเอียดตามข้อกำหนด")


src = openpyxl.load_workbook(SOURCE, data_only=False)[SOURCE_SHEET]
wb = Workbook()
ws = wb.active
ws.title = SHEET_TITLE
ws.append([
    "รหัส", "ประเภทความต้องการ", "หัวข้อฟังก์ชัน / ความสามารถระบบ",
    "รายละเอียดสิ่งที่ระบบพื้นฐานต้องทำได้ (System Capability)",
    "มี / ไม่มี\n(ผู้พัฒนาระบุ)", "Comment / หมายเหตุ",
])

for r in range(2, src.max_row + 1):
    req_id, req_type, title, detail = [src.cell(r, c).value for c in range(1, 5)]
    if not req_id:
        continue
    if req_type == "Functional":
        status, comment = result(str(req_id), detail)
    else:
        status, comment = "", "Non-Functional — อยู่นอกขอบเขตการตรวจ Functional ครั้งนี้"
    ws.append([req_id, req_type, title, detail, status, comment])

navy, white, green, red, gray = "1F4E78", "FFFFFF", "C6EFCE", "FFC7CE", "E7E6E6"
thin = Side(style="thin", color="AAB7C4")
for cell in ws[1]:
    cell.fill = PatternFill("solid", fgColor=navy)
    cell.font = Font(color=white, bold=True)
    cell.alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    cell.border = Border(left=thin, right=thin, top=thin, bottom=thin)
for idx, width in enumerate([14, 22, 48, 90, 18, 90], 1):
    ws.column_dimensions[openpyxl.utils.get_column_letter(idx)].width = width
for row in ws.iter_rows(min_row=2):
    for cell in row:
        cell.alignment = Alignment(vertical="top", wrap_text=True)
        cell.border = Border(left=thin, right=thin, top=thin, bottom=thin)
    row[0].font = Font(bold=True)
    row[1].alignment = Alignment(horizontal="center", vertical="top", wrap_text=True)
    row[4].alignment = Alignment(horizontal="center", vertical="center", wrap_text=True)
    row[4].font = Font(bold=True)
    if row[1].value == "Non-Functional":
        for cell in row:
            cell.fill = PatternFill("solid", fgColor=gray)
ws.freeze_panes = "A2"
ws.row_dimensions[1].height = 36
table = Table(displayName=TABLE_NAME, ref=ws.dimensions)
table.tableStyleInfo = TableStyleInfo(name="TableStyleMedium2", showRowStripes=True)
ws.add_table(table)
ws.conditional_formatting.add(f"E2:E{ws.max_row}", CellIsRule(operator="equal", formula=['"มี"'], fill=PatternFill("solid", fgColor=green)))
ws.conditional_formatting.add(f"E2:E{ws.max_row}", CellIsRule(operator="equal", formula=['"ไม่มี"'], fill=PatternFill("solid", fgColor=red)))
wb.save(OUTPUT)
print(f"created={OUTPUT}")
print(f"rows={ws.max_row - 1}")
