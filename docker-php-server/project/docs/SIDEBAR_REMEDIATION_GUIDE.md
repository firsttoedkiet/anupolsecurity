# แนวทางการแก้ไขและปรับปรุง Sidebar (`menu.blade.php`)

เอกสารนี้สรุปผลการตรวจสอบเชิงลึกของ Sidebar (`resources/views/admin/menu.blade.php`), `routes/web.php`, `routes/marketing_*.php`, `database/seeders/` และ `resources/lang/{thai,english}.json` พร้อมแนวทางแก้ไขเรียงตามลำดับความสำคัญ

---

## 1. ภาพรวมปัญหาที่พบ

1. **เมนูแสดงซ้ำซ้อนบนหน้าจอ (Exact Duplicates)**: มี **4 route** ที่ปรากฏทั้งในหมวด `เอกสาร` (ระดับบนสุด) และใน `เอกสาร > ระบบการตลาด` พร้อมกัน
2. **บั๊กสิทธิ์การมองเห็น (Permission Mismatches)**:
   * Role `Operations` และ `Patrol` ถูกซ่อนคิวสำรวจหน้างานของตัวเอง เพราะเงื่อนไขครอบนอกของ `Patrol work` ไม่รวมสิทธิ์ `manage op site survey` / `manage patrol site survey`
   * Role `security guard` เห็นหัวข้อ `บัญชี` เป็น dropdown ว่างเปล่า เพราะเงื่อนไขครอบนอกเช็ค `manage payroll` แต่ไม่มีเมนูย่อยใดใช้สิทธิ์นี้
   * Role `super admin` มีตัวแปร `$isPatrolOnlyMenu` และ `$navPendingMkWorkspace` เป็น `undefined` นอกบล็อก `@else`
3. **ความซ้ำซ้อนเชิงหน้าที่ (Legacy vs v24)**: ระบบ `marketing.v24.*` และ `operations.v24.*` ใช้ตารางฐานข้อมูลเดียวกับ `site-survey-info`, `quotation`, `security-employment-contract` และยัง redirect กลับไปใช้หน้า create/edit/index ของระบบเดิมอยู่
4. **คุณภาพโค้ดและประสิทธิภาพ**:
   * มีการยิง `COUNT(*)` query โดยตรงใน Blade ทุกครั้งที่โหลดหน้า
   * มี HTML comment `<!-- @if ... -->` ครอบ Blade directive ของ `invoice.index` (Blade ยังคง compile และประมวลผลภายใน)
   * มี `class="pc-text"` แทน `class="pc-mtext"` ใน 3 เมนู และตัวแปร logo ด้านบนไฟล์ที่ไม่ได้ใช้งาน

---

## 2. แผนการแก้ไขตามลำดับความสำคัญ (Priority Roadmap)

### Phase 1: แก้ไขบั๊กเร่งด่วนและความซ้ำซ้อนที่ผู้ใช้เห็น (Quick Wins — ความเสี่ยงต่ำ)

#### 1.1 ลบเมนูซ้ำ 4 รายการออกจากหมวด `เอกสาร`
เก็บเมนูทั้ง 4 รายการไว้เฉพาะใน **`เอกสาร > ระบบการตลาด`** (ที่ [L1371–1395](file:///D:/project/Anupol%20Document/Git%20Anupol/docker-php-server/project/resources/views/admin/menu.blade.php#L1371-L1395)) และนำรายการที่ซ้ำในหมวด `เอกสาร` (ระดับบนสุด) ออก:

| เมนู | Route | ตำแหน่งที่ให้นำออก (`เอกสาร`) | ตำแหน่งที่คงไว้ (`ระบบการตลาด`) |
| :--- | :--- | :--- | :--- |
| ข้อมูลเบื้องต้นในการสำรวจสถานที่ | `site-survey-info.index` | L863–868 | L1371–1375 |
| คำขอรับบุคลากร | `personnel-request.index` | L1016–1023 | L1391–1395 |
| ใบเสนอราคา | `quotation.index` | L1098–1105 | L1376–1380 |
| สัญญาว่าจ้างรักษาความปลอดภัย | `security-employment-contract.index` | L1115–1122 | L1381–1385 |

> [!CAUTION]
> **ห้ามลบ** route, controller หรือ view ของ `site-survey-info.*`, `quotation.*`, `security-employment-contract.*` และ `personnel-request.*` ออกจาก `routes/web.php` เพราะหน้า `marketing.v24.*` (`surveyCreate`, `quotationCreate`, `contractWorkManpower`) ยัง redirect ไปใช้ route เหล่านี้อยู่ และ v24 ไม่มีหน้า index/edit/delete เป็นของตัวเอง

#### 1.2 แก้บั๊ก CSS, Comment และตัวแปรที่ไม่ได้ใช้
* แก้ `class="pc-text"` เป็น `class="pc-mtext"` ที่:
  * `Expense` (L506)
  * `Complainant` (L622)
  * `เบิกเงิน` (L676)
* เปลี่ยน `<!-- @if (Gate::check('manage invoice')) ... @endif -->` (L680–688) เป็น Blade comment `{{-- ... --}}` หรือลบทิ้ง (รวมถึงนำ `Gate::check('manage invoice')` ออกจากเงื่อนไข caption `Business Management` ที่ L161)
* ลบตัวแปรที่ query ไว้แต่ไม่ได้ใช้งานด้านบนไฟล์ (L2–7): `$admin_logo`, `$theme_mode`, `$light_logo` (เพราะ `.m-header` ใช้ `asset('upload/logo/landing_logo.png')` โดยตรง)

---

### Phase 2: แก้ไขบั๊กสิทธิ์การมองเห็น (Permission Guards)

#### 2.1 เปิดให้ `Operations` และ `Patrol` เห็นคิวสำรวจหน้างาน
* **จุดที่มีปัญหา**: เงื่อนไขครอบนอกของ `Patrol work` (L379) เช็คเฉพาะ `manage patrol work || show patrol work || create patrol work || edit patrol work` ซึ่งทั้ง `Operations` และ `Patrol` ไม่ได้รับสิทธิ์เหล่านี้
* **แนวทางแก้**: เพิ่มเงื่อนไข `Gate::check('manage op site survey') || Gate::check('manage patrol site survey')` เข้าไปใน `@if` ครอบนอกของ `Patrol work` (L379)

#### 2.2 แก้ dropdown `บัญชี` ว่างเปล่าสำหรับ `security guard`
* **จุดที่มีปัญหา**: เงื่อนไขครอบนอกของ `บัญชี` (L1430) มี `Gate::check('manage payroll')` แต่เมนูย่อยด้านใน (L1449–1508) ไม่มีรายการใดเช็ค `manage payroll` และ `'payroll-transfer.index'` (L1431) ไม่มี `<li>` ของตัวเอง
* **แนวทางแก้**: นำ `Gate::check('manage payroll')` ออกจาก `@if` ครอบนอกของ `บัญชี` (L1430) และนำ `'payroll-transfer.index'` ออกจาก array active-route (L1431) หรือเพิ่มเมนูย่อยให้ตรงกับสิทธิ์จริง

#### 2.3 กำหนดค่าเริ่มต้นให้ตัวแปรเมื่อเป็น `super admin`
* **จุดที่มีปัญหา**: `$isPatrolOnlyMenu` และ `$navPendingMkWorkspace` ถูกประกาศในบล็อก `@else` (L53–139) ทำให้เมื่อเป็น `super admin` ตัวแปรจะยังไม่ถูกกำหนดค่าเมื่อถึง L1321 และ L1331
* **แนวทางแก้**: ประกาศค่าเริ่มต้น `$isPatrolOnlyMenu = false; $navPendingMkWorkspace = 0;` ก่อนบล็อก `@if (\Auth::user()->type == 'super admin')` หรือย้ายการเตรียมตัวแปรไปไว้ใน View Composer

#### 2.4 ตรวจความสอดคล้องของ Caption Guards อื่น ๆ
* **`Business Management` (L141–185)**:
  * แก้คำสะกด `genarate payroll` (L158) เป็น `manage payroll`
  * ลบ `manage contact` / `manage note` ที่ซ้ำกัน (L144–145 กับ L174)
  * เพิ่มสิทธิ์ที่ขาดให้ตรงกับเมนูย่อยข้างใน (`manage attendance`, `show attendance missing checkin`, `show attendance late absent report`, `manage check-in location`, `check-in at location`, `manage vendor selection`, `manage unit asset register`, `approve uniform buyback`, `create stock movement`)
* **`เอกสาร` (L719–799)**: ลบ `manage purchase request` (L752) และ `manage purchase order` (L753) ที่ไม่ได้อยู่ในหมวดนี้ออก และพิจารณาเพิ่มสิทธิ์ของ `ระบบการตลาด` / `บัญชี` หรือแยกหมวด `ระบบการตลาด` และ `บัญชี` ออกมาจากใต้ caption `เอกสาร` (เพื่อให้ Role อย่าง `Marketing`, `CEO`, `Finance` เห็นหัวข้อหมวดถูกต้อง)
* **`ระบบการตลาด` (`$canShowMarketingMenu` L1321–1339)**: เพิ่ม `Gate::check('manage contract addendum')` และ `Gate::check('create invoice-new')` ให้ตรงกับเมนูย่อยด้านใน (L1419, L1424)
* **`System Settings` (L1600–1610)**: เพิ่มสิทธิ์ของ `CMS` (`manage FAQ`, `manage Page`, `manage home page`, `manage footer`, `manage auth page`) และ `Coupons` (`manage coupon`, `manage coupon history`) ให้ตรงกับเมนูย่อยด้านใน

---

### Phase 3: ปรับโครงสร้างและประสิทธิภาพ (Refactoring & UX)

#### 3.1 ย้าย Query นับ Badge และตัวแปร Sidebar ไปยัง View Composer + Cache
* สร้าง `App\View\Composers\SidebarMenuComposer` และผูกกับ `admin.menu` ใน `AppServiceProvider::boot()`
* ย้ายการนับ `$navPendingOpSurveys`, `$navPendingPatrolSurveys`, `$navPendingMkWorkspace` ไปไว้ใน Composer พร้อม `Cache::remember(..., now()->addSeconds(30))` ต่อ `(parent_id, user_id, role)` เพื่อลด SQL `COUNT(*)` ซ้ำทุกหน้า

#### 3.2 จัดกลุ่มย่อยในหมวด `เอกสาร`
หมวด `เอกสาร` ปัจจุบันมีรายการระดับบนสุดยาวมาก แนะนำให้จัดกลุ่มเป็น Submenu (`pc-hasmenu`) เพื่อลดความยาว Sidebar เช่น:
1. **ตั้งค่าและรายงาน** (วางระดับบนสุด): `ตั้งค่าเอกสาร`, `สรุปแรงทำงานพนักงาน`
2. **เอกสาร HR / บุคลากร**: ใบสมัครงาน, ทะเบียนพนักงานประจำ, ตรวจสอบประวัติ, สัญญาจ้างพนักงาน, ยืนยันว่าจ้าง, ใบกำหนดหน้าที่งาน, ประเมินผลทดลองงาน, แผนพัฒนาบุคลากร, อบรมภายนอก, ลงโทษทางวินัย, ใบส่งตัว, ใบลาออก
3. **เอกสาร ISO / คุณภาพ**: ทะเบียนรายชื่อเอกสาร, DAR, ทะเบียนความรู้/วัตถุประสงค์, แผนบริหาร, ทะเบียนความเสี่ยง/วัดระดับความเสี่ยง, ตรวจติดตามคุณภาพภายใน (ผู้ตรวจ/ตาราง/แผน/คำถาม), CAR/Log, รายชื่อผู้เข้าร่วมกิจกรรม
4. **เอกสารลูกค้าและผู้ขาย**: ข้อมูลพื้นฐานลูกค้า, แบบฟอร์ม/ประเมินความพึงพอใจ, ข้อเสนอแนะ, รายงานพบผู้ว่าจ้าง, คัดเลือกและประเมินผู้ขาย
5. **เอกสารปฏิบัติการ / ทรัพย์สิน**: แผน/บันทึกสายตรวจ, ใบรายงานตรวจ รปภ., รายงานเหตุการณ์/เหตุผิดปกติ, บุคคลภายนอก, ทะเบียน/ส่งมอบ/ตรวจ/แจ้งเหตุทรัพย์สิน, ใบเบิกพัสดุ, ตรวจเครื่องแบบ, ประวัติสอบเทียบ, ขอใช้รถส่วนกลาง

#### 3.3 เก็บตกงานคำแปลภาษา (Translation Polish)
* ใน `resources/lang/english.json`: ปรับค่า `'ภงด.3'` จาก `'Form ภงด.3'` เป็น `'Form P.N.D. 3'`
* หากเพิ่มกลุ่มเมนูใหม่ใน Phase 3.2 ให้เพิ่มคำแปลทั้งใน `resources/lang/thai.json` และ `resources/lang/english.json` ให้ครบถ้วน

---

## 3. เช็กลิสต์การลงมือทำและทดสอบ (Implementation & QA Checklist)

### Phase 1: Quick Wins (ลบเมนูซ้ำและแก้บั๊กพื้นฐาน)
- [x] นำ `site-survey-info.index` ออกจากหมวด `เอกสาร` (L863–868) โดยคงไว้ใน `ระบบการตลาด` (L1371–1375)
- [x] นำ `personnel-request.index` ออกจากหมวด `เอกสาร` (L1016–1023) โดยคงไว้ใน `ระบบการตลาด` (L1391–1395)
- [x] นำ `quotation.index` ออกจากหมวด `เอกสาร` (L1098–1105) โดยคงไว้ใน `ระบบการตลาด` (L1376–1380)
- [x] นำ `security-employment-contract.index` ออกจากหมวด `เอกสาร` (L1115–1122) โดยคงไว้ใน `ระบบการตลาด` (L1381–1385)
- [x] ตรวจสอบว่า **ไม่ได้ลบ** route/controller ของทั้ง 4 โมดูลออกจาก `routes/web.php` (เพื่อไม่ให้ v24 redirect พัง)
- [x] แก้ `class="pc-text"` เป็น `class="pc-mtext"` ที่ `Expense` (L506), `Complainant` (L622) และ `เบิกเงิน` (L676)
- [x] เปลี่ยน `<!-- @if (Gate::check('manage invoice')) ... @endif -->` (L680–688) เป็น `{{-- ... --}}` หรือลบทิ้ง พร้อมเอา `Gate::check('manage invoice')` ออกจาก caption `Business Management` (L161)
- [x] ลบตัวแปรที่ไม่ได้ใช้ด้านบน `menu.blade.php` (L2–7): `$admin_logo`, `$theme_mode`, `$light_logo`

### Phase 2: Permission Guards (แก้บั๊กสิทธิ์การมองเห็น)
- [x] เพิ่ม `Gate::check('manage op site survey') || Gate::check('manage patrol site survey')` ใน `@if` ครอบนอกของ `Patrol work` (L379)
- [x] นำ `Gate::check('manage payroll')` ออกจาก `@if` ครอบนอกของ `บัญชี` (L1430) และนำ `'payroll-transfer.index'` ออกจาก array active-route (L1431)
- [x] กำหนดค่าเริ่มต้น `$isPatrolOnlyMenu = false;` และ `$navPendingMkWorkspace = 0;` ก่อน `@if (\Auth::user()->type == 'super admin')`
- [x] แก้คำสะกด `genarate payroll` (L158) เป็น `manage payroll` และลบ `manage contact` / `manage note` ที่ซ้ำกัน (L144–145 กับ L174) ใน caption `Business Management`
- [x] เพิ่มสิทธิ์ที่ขาดใน caption `Business Management` (`manage attendance`, `show attendance missing checkin`, `show attendance late absent report`, `manage check-in location`, `check-in at location`, `manage vendor selection`, `manage unit asset register`, `approve uniform buyback`, `create stock movement`)
- [x] ลบ `manage purchase request` (L752) และ `manage purchase order` (L753) ออกจาก caption `เอกสาร` และจัดวาง caption ให้ครอบคลุม `ระบบการตลาด` / `บัญชี` อย่างถูกต้อง
- [x] เพิ่ม `Gate::check('manage contract addendum')` และ `Gate::check('create invoice-new')` ใน `$canShowMarketingMenu` (L1321–1339)
- [x] เพิ่มสิทธิ์ของ `CMS` และ `Coupons` ใน caption `System Settings` (L1600–1610)

### Phase 3: Refactoring & UX
- [x] สร้าง `App\View\Composers\SidebarMenuComposer` และลงทะเบียนกับ `admin.menu` ใน `AppServiceProvider::boot()`
- [x] ย้าย query นับ `$navPendingOpSurveys`, `$navPendingPatrolSurveys`, `$navPendingMkWorkspace` ไปไว้ใน Composer พร้อม `Cache::remember(..., 30s)`
- [x] จัดกลุ่มย่อยในหมวด `เอกสาร` เป็น Submenu (HR / บุคลากร, ISO / คุณภาพ, ลูกค้าและผู้ขาย, ปฏิบัติการ / ทรัพย์สิน)
- [x] แก้ `'ภงด.3'` ใน `resources/lang/english.json` เป็น `'Form P.N.D. 3'`
- [x] เพิ่มคำแปลของกลุ่มเมนูใหม่ใน `resources/lang/thai.json` และ `resources/lang/english.json` (หากมีการเพิ่มกลุ่ม)

### Phase 4: การตรวจสอบหลังแก้ไข (Verification & Git)
- [x] รัน `php -l` ผ่านทุกไฟล์ PHP ที่สร้าง/แก้ไข
- [x] รัน `php artisan view:cache && php artisan view:clear` ผ่านโดยไม่มี Blade error
- [x] ตรวจสอบไฟล์ภาษา JSON (`json_decode(..., JSON_THROW_ON_ERROR)`) ผ่านทั้ง `thai.json` และ `english.json`
- [x] ทดสอบล็อกอินด้วย Role `super admin`: ไม่เกิด undefined variable
- [x] ทดสอบล็อกอินด้วย Role `owner`, `manager`, `Marketing Manager`: ไม่เห็นเมนูซ้ำ 4 รายการอีก
- [x] ทดสอบล็อกอินด้วย Role `Operations` และ `Patrol`: มองเห็นคิวงานสำรวจหน้างานภายใต้ `Patrol work`
- [x] ทดสอบล็อกอินด้วย Role `security guard`: ไม่เห็น dropdown `บัญชี` ว่างเปล่า
- [x] ทดสอบช่องค้นหาเมนู (`#pc-navbar-menu-filter`) และ `restoreSidebarScroll()` บน Browser ทั้งภาษาไทยและอังกฤษ
- [x] `git diff` ตรวจทานการเปลี่ยนแปลงทั้งหมด และ `git commit` ลง branch ที่แยกไว้เรียบร้อย
