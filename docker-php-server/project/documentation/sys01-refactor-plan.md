# SYS-01 refactor plan — รหัสธุรกิจ/การอ้างอิงข้ามตาราง (batch 7.x)

> สถานะ: ขั้นที่ 0 เสร็จแล้ว (25 ธ.ค. 2569) — คำสั่ง `php artisan sys:audit-references` (read-only) +
> ผลสำรวจ code โดย subagent. เอกสารนี้คือแผนขั้น 1–3 ให้ owner และทีม mobile ตรวจก่อนเริ่มแก้จริง.
> ห้ามรัน migration ใด ๆ ในไฟล์นี้กับ production โดยยังไม่ผ่าน rehearsal บนสำเนา DB.

## 1. ข้อค้นพบจากข้อมูลจริง + โค้ดจริง

### 1.1 `client_id` ชื่อกัน แต่คนละ entity (ปัญหาหลักของ TOR SYS-01)

| กลุ่มตาราง | ค่าที่เก็บจริง | ตัวอย่างหลักฐาน |
|---|---|---|
| เงิน/ปฏิบัติการ/HR: `invoice_new`, `receipts`, `incidents`, `satisfaction_assessments`, `user_time_attendances`, `attendance_report_signatures`, `credit_note_tax_invoices`, `quotations`, `client_user_assignments`, `guard_inspection_reports`, `asset_incident_reports`, `safect_stock_reports`, `patrol_operation_plan_rows` | **users.id** (บัญชีลูกค้า) | `InvoiceNewService.php:742` → `exists:users,id` |
| สาย marketing contract: `security_employment_contracts`, `personnel_requests`, `site_survey_infos`, `wage_rate_agreements`, `website_quote_requests.converted_client_id`, `client_locations`, `invoices`(เก่า) | **clients.id** (ทะเบียนลูกค้า) | `SecurityEmploymentContractService.php:224` → `exists:clients,id`; migration `2026_12_21_100501` comment `// clients.id` — *ยกเว้น `wage_rate_agreements`: migration ระบุ clients.id แต่โค้ดกลุ่มเงินเคยใช้ users.id ผสม ให้ probe ซ้ำบน DB จริงก่อนสรุป* |
| `clients.client_id` ตัวเอง | เลข running ต่อ tenant (`max+1`) ไม่ใช่ FK | `ClientController.php:487-497` |

หมายเหตุ: คอลัมน์ที่ class ไม่ตรงตารางข้างต้นให้ถือผล `sys:audit-references` บนข้อมูลจริงเป็นที่สุด

### 1.2 anchor ของพนักงาน 3 แบบใช้ปนกัน
- `*_guard_id` (schedulings, leaves, pay_rolls, attendances, withdraw_money ฯลฯ) = **users.id ของบัญชี รปภ.** — ไม่ใช่ guards.id (ยืนยันจากข้อมูล probe: join `users.id` 100%)
- `guards.guard_id` = running number ต่อ tenant (`max+1`, `GuardController.php:514-522`) ใช้สร้าง code
- `employee_code` (varchar) = ข้อความอิสระ **สร้าง 4 รูปแบบไม่ตรงกัน**:

| จุดเขียน | รูปแบบที่ได้ | ไฟล์ |
|---|---|---|
| ทะเบียนกลาง/ใบลาออก (canonical) | `formatGuardNumber(guards.guard_id)` เช่น `#GRD-005` | `PermanentEmployeeRegisterService.php:433` |
| หนี้สิน/accept_the_debts | `formatGuardNumber(users.id)` ← **id ผิดตัว** กลายเป็น `#GRD-<user id>` | `AcceptTheDebtController.php:270`, `Api/AcceptTheDebtController.php:318` |
| ใบลา | `contract_number ?? (string) users.id` (ไม่มี prefix) | `LeaveApplicantService.php:103` |
| สลิปเงินเดือน | `guardPrefix().guard_id` ไม่ zero-pad | `UserPayrollSlipViewDataService.php:105-107` |

→ code จาก `leaves`/`accept_the_debts` **join กับทะเบียนไม่ติด** — probe ใน DB demo เจอ orphan จริง
(`leaves.employee_code` 1 code / 2 แถว) และ `permanent_employee_registers.employee_code` ยังไม่มี unique

### 1.3 บั๊กที่พบเพิ่ม (นอกขอบเขต schema แต่พบจากการสำรวจเดียวกัน)
1. **(live)** `resources/views/marketing/pipeline/show.blade.php:38` ส่ง `converted_client_id` (clients.id, raw)
   เข้า route `client.show` ที่ decrypt แล้วหา `User::find` → DecryptException/คนละลูกค้า — ต้องเปลี่ยนเป็น encrypt(users.id) ของลูกค้ารายนั้น
2. **(latent)** `MarketingWorkflowController.php:642` ส่ง `quotations.client_id` (users.id) เป็น query param `client_id`
   ให้หน้า site-survey ที่คาดหวัง clients.id — view ปัจจุบันละเลย param นี้ แต่เมื่อ wire จะเขียนผิด
3. `Leave.php:93` relation `user()` ชี้ไป Guard ทั้งที่ `guard_id` เป็น users.id — ตั้งชื่อกลับด้าน (unused แต่เป็นกับดัก)
4. `InvoicePayment.user_id` ไม่เคยถูกเขียนแต่ `ClientController.php:446` ใช้บล็อกการลบ → check ไม่เคยทำงานจริง

### 1.4 ผลสแกน DB dev จริง (27 ธ.ค. 2569 — dump `anupol_dev`, users 993 / guards 874 / 211 ตาราง)

**ต้นตอใหญ่สุดไม่ใช่ registry แต่คือ `guards.guard_id` เองที่ซ้ำ:**
- guards 874 แถว แต่ distinct `guard_id` มีเพียง **373** → **65 กลุ่มซ้ำ ครอบคลุม 566 แถว** (สูงสุด ×14,
  เกิดจาก import สร้างทีละหลายแถวในวินาทีเดียว — race แบบ max+1 ที่ TOR ชี้ เกิดจริงในข้อมูลแล้ว)
- registry ใช้ prefix `#ANP-` จาก `settings.guard_number_prefix` เดียวกับเลข guard → inherit ความซ้ำ:
  **26 กลุ่มซ้ำ (205 แถว) โดย 23 กลุ่ม map กลับ guard_id ที่ซ้ำ — 183 แถวเป็นคนละคนจริง (ชื่อ/NID ต่างกัน)**

**guard_id orphan ใน 6 ตาราง transaction (4,233 แถว — ซ่อมอัตโนมัติได้ 4,147):**
- 4,020 แถว = เก็บ `guards.id` ผิด namespace (แก้ได้ 100% ผ่าน `guards.user_id`)
- 127 แถว = เก็บเลข running (`371/372/266`) ผิดแบบ (แต่ละค่าชี้ guard เดียว — resolve ได้)
- 86 แถว = user ถูกลบจริง (ต้อง archive/จับคู่มือ)
- แยกอีกชั้น: 431 แถวที่ guard_id เป็น user จริงแต่ **ไม่ใช่ guard** (withdraw_money 238) — ต้องเช็คเจตนา

**COLLIDE (code เดียว → หลายคน):** `resignation_forms` 15/102 code (14.7%) เช่น `#ANP-037` → 7 บัญชี
| `leaves` ไม่ collision เพราะ 98.6% เป็น numeric (users.id) — แต่ 42/757 resolve ไม่เจอ + drift 12 คน
(คนเดิมแต่ code เปลี่ยน) — **ตาราง transaction ห้ามใช้ code เป็น join key เด็ดขาด ใช้ id**

## 2. เครื่องมือขั้น 0 (เสร็จแล้ว — 80716df เป็นต้นไป)
`php artisan sys:audit-references [--sample=N] [--details]` — อ่านอย่างเดียว 3 หมวด:
- **PROBE**: ทุกคอลัมน์ client_id/guard_id/employee_user_id — สุ่มค่าจริงแล้ว join กับทุกเป้าหมายที่เป็นไปได้
  รายงาน % match → ใช้ตัดสินบน DB production copy ได้เลย (ข้อมูล demo น้อยเกิน ระบบจึงตอบ "คลุมเครือ" เมื่อ id เล็ก overlap กันทุกตาราง — เป็นความซื่อสัตย์ของเครื่องมือ ไม่ใช่บั๊ก)
- **DUP**: code ซ้ำ tenant เดียว ทั้งทะเบียนกลางและฟอร์ม (unique จะ enforce ได้เมื่อตัวเลขนี้เป็น 0)
- **ORPHAN**: code ที่ฟอร์มใช้แต่ไม่มีในทะเบียน
Test: `tests/Feature/AuditReferenceIntegrityTest.php` (read-only guarantee + ทำงานบน DB เปล่าได้)

## 3. แผนขั้น 1–3 (แก้จริง)

### ขั้น 1 — อุดต้นตอตัวเลขก่อน (เรียงใหม่จากผล dev DB 27 ธ.ค.)
1. **ซ่อม `guards.guard_id` ก่อนสิ่งอื่น** (root cause): ออกเลขใหม่ให้ 566 แถวที่ซ้ำ (รักษาแถวเก่าที่อ้างถึงอยู่
   — renumber ตัวที่ไม่มีใคร reference) → ใส่ `unique(parent_id, guard_id)`; สลับสร้างเลขเป็น atomic
   ผ่าน `document_sequences` ที่มีอยู่แล้ว (ร่วมกันกับ MK-06) ไม่ใช่ max+1
2. Backfill `guard_id` ผิด namespace 4,020 แถวใน 6 ตาราง transaction → users.id (ผ่าน guards.user_id,
   dry-run แสดงผลก่อน commit) — แยก commit ต่อตาราง
3. registry: split 183 แถวคนละคนในกลุ่ม code เดียว (owner ยืนยันชื่อต่อกลุ่ม) + แก้ #ANP-023 ×2 (คนเดิม) →
   ใส่ `unique(parent_id, employee_code)`
4. ตั้ง prefix แยก `employee_code_prefix` (เช่น `#EMP-`) ใน settings ต่อ tenant แทนการแชร์ namespace กับเลข guard
5. แก้จุดเขียน 4 รูปแบบให้เรียก helper เดียว `EmployeeCode::forGuard()`; ฟอร์มเก่าเก็บ snapshot ข้อความเดิม
   (ไม่ backfill เนื้อหา — เป็นหลักฐานวันที่ยื่น) แต่ผูก `employee_user_id` เพิ่ม (nullable → backfill → enforce)
6. ตาราง transaction ทุกตัว: query/join ใช้ `guard_id` (users.id) เท่านั้น — ห้ามเทียบ employee_code
   (เพิ่ม guard ใน code review checklist; COLLIDE check ใน `sys:audit-references` ใช้เฝ้าต่อ)

### ขั้น 2 — แยก client anchor ให้ชัด (ต้องคุยทีม mobile 1 ครั้ง)
1. เปลี่ยนชื่อคอลัมน์ที่กำกวมผ่าน migration ที่ rename + คง view/alias เดิม: กลุ่ม A → `client_user_id`,
   กลุ่ม B → `client_record_id` (ทำทีละตาราง ทีละ commit, ทุกตัวมี down ที่ทดสอบแล้ว)
2. ใส่ FK constraint ต่อตารางหลัง backfill + orphan check ผ่าน
3. API response: ส่ง field เดิมคู่กับ field ใหม่ตลอดช่วง deprecation — mobile switch เมื่อพร้อม
4. แก้ bug ข้อ 1.3(1),(2),(4) ใน batch เดียวกับตารางที่แตะ

### ขั้น 3 — ปิดงาน
- Test ต่อตาราง: factory สร้าง client แบบ A/B → assert ชี้ถูก entity + migrate up/down บน scratch DB
- รัน `sys:audit-references` on production copy อีกรอบ → ทุกแถว "ชัด"/"0 ประเด็น" = ผ่อนผ่าน SYS-01
- บันทึกใน batch doc + อัปเดต TOR coverage เป็น SYS-01 เสร็จ

## 4. เงื่อนไขความปลอดภัย production
- ทุกขั้นเริ่มจากสำเนา DB จริง (restore จากSYS-08 backup) → ผ่านจึงขึ้น prod, deploy นอกเวลา peak check-in
- ไม่ drop คอลัมน์/ตารางใน batch เดียวกับที่เปลี่ยน reference (สองรอบเสมอ)
- ถ้า probe บนข้อมูลจริงชี้ว่า class ต่างจากตารางใน §1.1 → แก้เอกสารนี้ก่อนเริ่มขั้น 2 (ถือผล probe เป็นที่สุด)
