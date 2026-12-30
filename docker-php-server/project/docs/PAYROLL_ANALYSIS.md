# การวิเคราะห์ระบบ Payroll

## สรุปภาพรวมการคำนวณ Payroll

### 1. ตารางที่เกี่ยวข้อง

| ตาราง | ใช้สำหรับ |
|-------|------------|
| **`pay_rolls`** | เก็บผลลัพธ์เงินเดือนสุทธิ (net salary) |
| **`attendances`** | ชั่วโมงทำงาน, ค่าปรับสาย, เชื่อมกับ payroll |
| **`schedulings`** | ตารางเวรของยาม (guard_id, duty_time, start_date, end_date) |
| **`duty_working_times`** | เวลาเข้า–ออกตาม duty (from_time, to_time, day) |
| **`guards`** | ค่าจ้างต่อชั่วโมงเฉพาะยาม (`pay_per_hour`) |
| **`general_settings`** | อัตราค่าแรงทั่วไป (`rate_hourly`, `rate_ot`) |
| **`withdraw_money`** | รายการเบิกเงินที่อนุมัติแล้ว (หักจากเงินเดือน) |
| **`users`** | ข้อมูลยาม (ชื่อ, อีเมล, เบอร์โทร) |

---

### 2. แหล่งที่มาของการคำนวณ

#### 2.1 ชั่วโมงทำงาน (Total Hours)

- **ตาราง:** `attendances`
- **สูตร:** `TIMESTAMPDIFF(MINUTE, start_time, end_time)` (กรณี end_time ≤ start_time ถือว่าข้ามวัน)
- **ผลลัพธ์:** `total_raw_minutes` รวมทุกวันในช่วงวันที่ของ payroll

#### 2.2 ชั่วโมง OT (OT Hours)

- **ตาราง:** `attendances` + `schedulings` + `duty_working_times`
- **วิธีคิด:** นาทีที่ทำงานเกิน `to_time` ของ duty (เทียบกับ `end_time` ของ attendance)
- **เงื่อนไข:** `schedulings` ครอบคลุมวันที่ของ attendance และ `duty_working_times` ตรงกับวันในสัปดาห์และช่วงเวลาเข้า–ออก

#### 2.3 ค่าจ้างต่อชั่วโมง (Pay Per Hour)

- **ลำดับการเลือก:**
  1. `guards.pay_per_hour` (ถ้ามีและ > 0)
  2. `general_settings.rate_hourly` (ค่าเริ่มต้นของระบบ)

#### 2.4 ค่าแรงพื้นฐาน (Gross Salary)

- **สูตร:**
  ```
  totalMinutes = total_raw_minutes - (day_count × 60) - total_ot_minutes
  grossSalary = (pay_per_hour / 60) × totalMinutes
  ```
- **หมายเหตุ:** หักพักเที่ยง 60 นาทีต่อวัน และหักชั่วโมง OT ออกก่อน

#### 2.5 ค่า OT (OT Pay)

- **สูตร:** `otPay = (total_ot_minutes / 60) × rate_ot`
- **ที่มา:** `general_settings.rate_ot`

#### 2.6 ค่าปรับสาย (Late Fine)

- **ตาราง:** `attendances`
- **ที่มา:** `COALESCE(SUM(late_fine), 0)` จาก attendances ที่อยู่ใน payroll

#### 2.7 เบิกเงิน (Withdraw Deductions)

- **ตาราง:** `withdraw_money`
- **เงื่อนไข:** `guard_id` ตรงกับยาม, `withdraw_date` อยู่ในช่วง start_date–end_date ของ payroll, `status = 'Approved'`
- **ผล:** รวม `amount` ทั้งหมด

#### 2.8 ภาษีหัก ณ ที่จ่าย 3% (PND3)

- **สูตร:** `withheldTax = round(taxableBase × 3 / 100, 2)`
- **ฐานภาษี:** `taxableBase = max(0, grossSalary + otPay - totalLateFine)`

#### 2.9 เงินเดือนสุทธิ (Net Salary)

- **สูตร:**
  ```
  netSalary = max(0, grossSalary + otPay - totalLateFine - totalWithdraw - withheldTax)
  ```

---

### 3. ผลลัพธ์ที่ได้

| ข้อมูล | แหล่งที่มา |
|--------|------------|
| **index.blade.php** | `$PayRolls` จาก `pay_rolls` + `UserData` (users) + `guards.types` (guard_types) |
| **show.blade.php** | `$payroll` + `SalaryData()` + `getWithdrawDeductions()` |
| **edit.blade.php** | แก้ไข `guard_id`, `start_date`, `end_date`, `salary`, `status` โดยตรง |

---

### 4. Flow การ Generate Payroll (store)

1. เลือกยามจาก `guards` (ตาม guard type หรือรายบุคคล)
2. ดึง attendances ที่ `generate_payroll = 0` ในช่วงวันที่ที่เลือก
3. คำนวณ OT จาก `attendances` + `schedulings` + `duty_working_times`
4. คำนวณ gross salary, OT pay, late fine, withdraw, tax
5. คำนวณ net salary และบันทึกลง `pay_rolls`
6. อัปเดต attendances ที่เกี่ยวข้องให้ `generate_payroll = pay_roll.id`

---

### 5. สรุป Flow ข้อมูล

```
attendances (ชั่วโมง, late_fine)
    ↓
schedulings + duty_working_times (OT minutes)
    ↓
guards.pay_per_hour หรือ general_settings.rate_hourly
general_settings.rate_ot
    ↓
grossSalary + otPay - lateFine - withdraw - tax = netSalary
    ↓
pay_rolls.salary
```

---

### 6. ประเภทการจ่ายเงิน (Payroll Types)

บริษัทมีการจ่ายเงิน 2 ประเภทที่ดำเนินการแยกกัน:

| ประเภท | ความถี่ | แหล่งข้อมูล | หมายเหตุ |
|--------|---------|-------------|----------|
| **เงินเบิก** | รายวัน / รายสัปดาห์ / รายเดือน | `withdraw_money` | พนักงานใหม่ 7 วัน: 200 บาท/วัน, ยังไม่ถึง 2 เดือน: 500 บาท (จันทร์-พฤหัส สัปดาห์ละ 2 ครั้ง), 2 เดือนขึ้นไป: 1,000 บาท (วันที่ 7, 22) |
| **เงินเดือน** | รายเดือน | `pay_rolls` | คำนวณจาก attendance, OT, หัก late fine, withdraw, tax |

**Flow การทำงาน:**
- ทำ Payroll ตามการเบิกเงิน → จ่ายเงินเบิกที่อนุมัติแล้ว (จาก `withdraw_money`)
- ทำ Payroll เงินเดือน → Generate จาก attendance → บันทึกลง `pay_rolls` (เงินเดือนสุทธิหลังหักเบิกแล้ว)

**รายงานโอนเงิน (เอกสาร Payroll):**
- ยอดโอนต่อคน = `pay_rolls.salary` + `SUM(withdraw_money.amount)` ในช่วงเดียวกัน
- รวมเงินเดือนสุทธิ + เงินเบิกที่อนุมัติแล้ว = ยอดรวมที่โอนเข้าบัญชีพนักงาน

---

### 7. โครงสร้างไฟล์ที่เกี่ยวข้อง

| ไฟล์ | บทบาท |
|------|--------|
| `app/Http/Controllers/PayRollController.php` | ควบคุมการ Generate และ CRUD |
| `app/Http/Controllers/PayrollReportController.php` | รายงานโอนเงินรูปแบบธนาคาร |
| `app/Models/PayRoll.php` | `SalaryData()`, `getWithdrawDeductions()` |
| `app/Services/PayrollReportService.php` | ดึงข้อมูลรายงาน (เงินเดือน + เงินเบิก) |
| `app/Services/Pnd3Service.php` | อัตราภาษี 3% (WITHHOLDING_RATE) |
| `app/Services/WithdrawMoneyService.php` | กฎการเบิกเงิน (รายวัน/สัปดาห์/เดือน) |
| `resources/views/payroll/index.blade.php` | รายการ payroll |
| `resources/views/payroll/show.blade.php` | ใบ slip |
| `resources/views/payroll/edit.blade.php` | แก้ไข payroll |
| `resources/views/payroll-report/documents.blade.php` | รายงานโอนเงินรูปแบบ TMB |


---

## การส่งออก (อัปเดต 2026-12-31)

ส่งออกเงินเดือนต้องเลือกเดือนหรือพนักงาน และส่งออกประกันสังคมต้องเลือกปีหรือพนักงาน เพราะระบบคำนวณใหม่ทีละใบ ถ้าไม่กรองจะเกินเวลาที่เซิร์ฟเวอร์กำหนด วิธีคำนวณยอดไม่เปลี่ยน

## การหักค่าเบิกอุปกรณ์/เครื่องแบบ (อัปเดต 2026-12-30 — WPF-07 และ Feedback #27)

**งวดหักตามเพดาน (ยอดที่การเงินยืนยันหลังอัปเกรด)**

- เมื่อครบทั้งการเงินตรวจและพนักงานยืนยันรับ ระบบสร้างงวดใน `stock_requisition_deduction_schedules` ผ่าน `StockRequisitionDeductionCapService` ไม่เกิน 500 บาทต่อสัปดาห์ (จันทร์ถึงอาทิตย์) และ 1,000 บาทต่อเดือน
- เพดานต่อเดือนตรวจทั้งเดือนปฏิทินและรอบ 26 ถึง 25 จึงไม่เกินไม่ว่าบริษัทใช้รอบใด นับรวมทุกใบเบิกของพนักงานคนเดียวกัน แก้เพดานในตั้งค่าคลัง งวดที่จัดแล้วไม่เปลี่ยน
- ตัวอย่าง 1,500 บาท เริ่ม 1 ต.ค. 2026 หัก 500 ในวันที่ 1 ต.ค. 5 ต.ค. และ 1 พ.ย. สลิปเดือนตุลาคมหัก 1,000 และพฤศจิกายนหัก 500
- สลิปหักงวดที่ `scheduled_date` อยู่ในช่วงของสลิป แล้วบันทึก `payroll_id` เพื่อไม่ให้สลิปอื่นที่ช่วงซ้อนกันหักซ้ำ เมื่อลบสลิป งวดกลับเป็นรอหัก
- รอบรับที่มีงวดแล้วเปลี่ยนเงื่อนไขผ่อนแบบเดิมไม่ได้ รอบที่ไม่มีงวดใช้สูตรเดิมด้านล่างและไม่นับในเพดาน
- ใบที่ชำระเงินสดและใบอุปกรณ์หน้างานไม่ถูกหักเงินเดือน
- พนักงานยื่นลาออกและมียอดค้าง ระบบแจ้ง HR และการเงิน ไม่รวบหักในงวดสุดท้าย เมื่อรับเงินสดครบพร้อมใบเสร็จหรือหนังสือข้อตกลง งวดที่เหลือเป็น `settled_cash`

**กติกาที่ใช้ร่วมกันและสูตรเดิม**


- **จังหวะการหัก:** หักเงินเดือนเมื่อครบ **ทั้งการเงินตรวจยอดและเลือกรอบเงินเดือนแล้ว และพนักงานยืนยันรับแล้ว** ทำขั้นใดก่อนก็ได้ (แทนกติกาเดิมที่หักทันทีเมื่อยืนยันรับ) คิดตามจำนวนที่ยืนยันรับต่อรอบ
- **รอบที่รอการเงิน:** รอบรับที่มียอดแต่ `charge_date` ว่าง ยังไม่ถูกนำไปหักในสลิป เมื่อการเงินยืนยัน ระบบจึงเติม `charge_date` รอบที่หักไปแล้วก่อนเปลี่ยนกติกามี `charge_date` อยู่แล้วจึงไม่เปลี่ยน
- **จ่ายของเพิ่ม:** ถ้าคลังจ่ายของเพิ่มหลังการเงินตรวจแล้ว ส่วนที่จ่ายเพิ่มต้องให้การเงินตรวจอีกครั้ง (`payroll_notified_at` ถูกล้าง) ส่วนรอบที่หักแล้วคงเดิม
- **โครงสร้างข้อมูล:** เก็บยอดหักแยกต่อรอบใน `stock_requisition_receipts` และ `stock_requisition_receipt_items` และกำหนดคิดเงิน/ไม่คิดเงินรายรายการใน `stock_requisition_items.is_chargeable` (ค่าว่าง = ใช้ค่าของทั้งใบสำหรับใบเก่า)
- **การจับคู่งวด (`charge_date`):** ใช้วันที่ยืนยันรับตามเวลา `Asia/Bangkok` ถ้าการเงินเลือกเดือนหลังเดือนที่รับ ใช้วันที่ 25 ของเดือนที่เลือก หากมี `PayRoll` ของพนักงาน (`guard_id`, `parent_id`) ที่ครอบคลุมวันนั้นออกไปแล้ว ระบบจะเลื่อนเป็น `end_date + 1 วัน` จนพ้นงวดที่ออกแล้ว เพื่อไม่ให้สลิปเก่าเปลี่ยนแปลง
- **การผ่อนชำระ:** งวดที่ `k` คำนวณจาก `charge_date->addMonthsNoOverflow(k)` และแบ่งเศษตาม `installmentSliceAmount()` แก้ไขเงื่อนไขผ่อนภายหลังได้เฉพาะเมื่อยังไม่มีงวดใดออกเงินเดือนแล้ว
- **ความเข้ากันได้กับใบเก่า:** ใบเก่าที่สถานะ `none` (คิดตามวันที่จ่ายของ) และใบ `deducted` ที่มี `payroll_period` โดยไม่มีรอบการรับ ยังใช้สูตรเดิมทุกประการ ใบ `deducted` ที่ไม่มีทั้งงวดและรอบการรับคิดตามวันที่จ่ายของเหมือนเดิม ใบค้างที่ `completed` + `pending_deduction` ใช้คำสั่ง `php artisan warehouse:backfill-requisition-receipts --dry-run` ตรวจสอบก่อนรันจริง
