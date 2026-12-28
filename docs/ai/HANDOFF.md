# บันทึกส่งต่องาน Anupol Security

เพิ่มรายการล่าสุดบนสุดเมื่อมีงานสำคัญตาม [คู่มือทีมและ AI](../../AGENTS.md) ใช้วันที่ `YYYY-MM-DD` ตามเวลาไทย เมื่อรับงานต่อให้อ่านรายการเดิมและบันทึกผลล่าสุดในรายการใหม่ ใช้ชื่อ issue หรือ PR เมื่อมี

## รายการล่าสุด

### 2026-12-28 — แก้ไข UX/UI ระบบการตลาดและหน้าเชื่อมโยง (UX-01 ถึง UX-20)

- **สถานะ** เสร็จ (ผ่านการตรวจโค้ด ไวยากรณ์ Blade/PHP/JS/JSON และชุดทดสอบ Feature แล้ว)
- **เหตุผลและสิ่งที่เปลี่ยน** ปรับปรุงความถูกต้องของฟอร์ม ความสม่ำเสมอของภาษาไทย/วันที่ พ.ศ. และการใช้งานตาราง/แผนที่ในโมดูลการตลาดและหน้าเชื่อมโยง:
  - **UX-01** ยืนยัน [menu.blade.php](../../docker-php-server/project/resources/views/admin/menu.blade.php) และ [menu-documents.blade.php](../../docker-php-server/project/resources/views/admin/menu-documents.blade.php) บน `development` ไม่มีเมนูซ้ำสำหรับ `site-survey-info`, `quotation`, `security-employment-contract`
  - **Phase 1 (Validation, Handover, DataTables & Notifier — UX-20, UX-11, UX-02, UX-12, UX-18)** แยกการบันทึกร่าง (`submit_action=draft`, `status='draft'`) กับการส่งให้ฝ่ายปฏิบัติการ (`submit_action=submit`, บังคับ `establishment_name` และ `location` พร้อมข้อความภาษาไทย) ใน [SiteSurveyInfoService.php](../../docker-php-server/project/app/Services/SiteSurveyInfoService.php), [SiteSurveyInfoController.php](../../docker-php-server/project/app/Http/Controllers/SiteSurveyInfoController.php), [create.blade.php](../../docker-php-server/project/resources/views/site-survey-info/create.blade.php) และเพิ่ม [SiteSurveyInfoValidationTest.php](../../docker-php-server/project/tests/Feature/SiteSurveyInfoValidationTest.php); ปิดปุ่มโยกย้ายงานและนับจำนวนรายการแบบไดนามิกใน [handover/index.blade.php](../../docker-php-server/project/resources/views/marketing/handover/index.blade.php); แปล DataTables + แก้ `toastrs()` error branch ใน `docker-php-server/project/public/js/custom.js` (หมายเหตุ: โฟลเดอร์ `public/` อยู่ใน `.gitignore`), แปลหัวแจ้งเตือนใน [footer.blade.php](../../docker-php-server/project/resources/views/admin/footer.blade.php) และเพิ่มสถานะว่างภาษาไทยใน [templates/index.blade.php](../../docker-php-server/project/resources/views/marketing/templates/index.blade.php)
  - **Phase 2 (Thai i18n & Date/Time — UX-03, UX-07, UX-09, UX-16, UX-17, UX-19)** แปลป้ายสถานะ/KPI/การวางบิลของ Pipeline ใน [MarketingPipelineController.php](../../docker-php-server/project/app/Http/Controllers/Marketing/MarketingPipelineController.php), [pipeline/index.blade.php](../../docker-php-server/project/resources/views/marketing/pipeline/index.blade.php), [pipeline/show.blade.php](../../docker-php-server/project/resources/views/marketing/pipeline/show.blade.php); เปลี่ยนวันที่ใบเสนอราคาเป็น พ.ศ. ใน [quotation/index.blade.php](../../docker-php-server/project/resources/views/quotation/index.blade.php); แปลสถานะสัญญาใน [employment-contract/show.blade.php](../../docker-php-server/project/resources/views/employment-contract/show.blade.php) และ [v24/contract-show.blade.php](../../docker-php-server/project/resources/views/marketing/v24/contract-show.blade.php); เพิ่มคำแนะนำและพรีวิววันที่ไทยใน [form-fields.blade.php](../../docker-php-server/project/resources/views/site-survey-info/partials/form-fields.blade.php); เปลี่ยนเวลานัดสำรวจสายตรวจเป็น 24 ชม. + `d/m/Y H:i น.` พ.ศ. ใน [op-survey-index.blade.php](../../docker-php-server/project/resources/views/marketing/v24/op-survey-index.blade.php) และ [op-survey-show.blade.php](../../docker-php-server/project/resources/views/marketing/v24/op-survey-show.blade.php); แปลฟอร์มใบเสนอราคาใน [quotation/create.blade.php](../../docker-php-server/project/resources/views/quotation/create.blade.php), [quotation/edit.blade.php](../../docker-php-server/project/resources/views/quotation/edit.blade.php) และ [thai.json](../../docker-php-server/project/resources/lang/thai.json)
  - **Phase 3 (Tables, Layout, Avatar/Status, Map Fallback — UX-04, UX-05, UX-06, UX-08, UX-10, UX-13, UX-14, UX-15)** เพิ่ม sticky header + ตัวแบ่งหน้าใน [handoff/index.blade.php](../../docker-php-server/project/resources/views/marketing/handoff/index.blade.php) และ [contract-billing.blade.php](../../docker-php-server/project/resources/views/marketing/reports/contract-billing.blade.php); ปรับปุ่มจัดการพร้อมข้อความและ focus ring ใน [website-quote-requests/index.blade.php](../../docker-php-server/project/resources/views/website-quote-requests/index.blade.php); จัดสัดส่วนคอลัมน์และ 2-line clamp + tooltip ใน [site-survey-info/index.blade.php](../../docker-php-server/project/resources/views/site-survey-info/index.blade.php) และ [employment-contract/index.blade.php](../../docker-php-server/project/resources/views/employment-contract/index.blade.php); เพิ่ม avatar ตัวอักษรย่อเมื่อไม่มีรูปและแปลสถานะสัญญาลูกค้าใน [clients/index.blade.php](../../docker-php-server/project/resources/views/clients/index.blade.php) และ [clients/show.blade.php](../../docker-php-server/project/resources/views/clients/show.blade.php); เพิ่ม fallback กรณี Google Maps โหลดไม่ได้พร้อมรายการพิกัดที่ค้นหาได้ใน [overview-map/index.blade.php](../../docker-php-server/project/resources/views/overview-map/index.blade.php)
- **ผลกระทบ** หน้าจอเว็บฝั่งการตลาด, ใบสำรวจหน้างาน, ใบเสนอราคา, สัญญาว่าจ้าง, ลูกค้า, แผนที่ภาพรวม และ DataTables/Notifier ทั่วระบบ ไม่มีการแก้ migration หรือ schema ฐานข้อมูล
- **การตรวจสอบ** `php -l` ผ่านทุกไฟล์ PHP ที่แก้ (4/4), `node --check public/js/custom.js` ผ่าน, `thai.json` ผ่าน `json_decode(..., JSON_THROW_ON_ERROR)`, คอมไพล์และตรวจไวยากรณ์ Blade ผ่านครบ 22/22 ไฟล์, `php artisan test --filter=SiteSurveyInfoValidationTest` ผ่าน 3/3 และ `php artisan test --filter=MarketingPipelineAndWebLeadTest` ผ่าน 7/7 ยังไม่ได้ตรวจ visual regression บนเบราว์เซอร์จริงหลังแก้
- **งานต่อ** ตรวจหน้าจอจริงบน Dev/Browser (โดยเฉพาะ 1920px, แผนที่ fallback, และอัปโหลด `public/js/custom.js` แยกหาก deploy ผ่าน git เพราะ `public/` อยู่ใน `.gitignore`) ก่อนรวมสาขา

### 2026-12-28 — รวม HR 4b7e248 หลังอัปเดต development d276160

- **ผลกระทบ** เพิ่มโควตาลาเว็บและมือถือ รายงาน CSV ประวัติการค้นหา และการทักท้วงสลิปผ่านเว็บ การยืนยันยอดยังไม่เปลี่ยนสถานะจ่าย
- **จุดตรวจ** ดู [LeaveLimits](../../docker-php-server/project/app/Services/LeaveLimits.php) และ [HrSlipController](../../docker-php-server/project/app/Http/Controllers/HrSlipController.php) ระบบที่ยังไม่มีตารางใหม่ต้องรัน migration กลุ่ม 2026_12_26_010000 ถึง 010300 ก่อนเปิดใช้
- **ผลตรวจ** ก่อนรวมสาขา ชุด HR ผ่าน 35 กรณี 439 จุดตรวจบนฐานจำลอง หลังรวมตรวจไวยากรณ์ routes/web.php ผ่าน
- **งานต่อ** ตรวจเกณฑ์รายข้อบน Dev ต่อ โดยเฉพาะอัตราค่าจ้าง สิทธิ์ และการส่งต่อฝ่ายการเงิน

### 2026-12-28 — สำรวจโปรเจกต์และตั้งเอกสารกลาง

- **สถานะ** เสร็จสำหรับงานเอกสาร สำรวจซอร์สจาก `development` ใน repo GitHub ที่ commit `e5281c5`
- **เหตุผลและสิ่งที่เปลี่ยน** ให้ทีมส่งต่องานระหว่างเครื่องมือ AI ได้ผ่าน [คู่มือกลาง](../../AGENTS.md) และใช้ [แผนที่โปรเจกต์](PROJECT_MAP.md) หาฟีเจอร์ จุดเข้าโค้ด และฟังก์ชันที่ใช้ร่วมกัน
- **ผลกระทบ** การเปลี่ยนแปลงอยู่ในเอกสาร Markdown การทำงานของระบบอ้างอิงจาก route, controller, service, หน้าเว็บ และไฟล์ตั้งค่างานตามเวลาในซอร์ส รวมถึงกระบวนงานคลัง การตลาด และ HR ที่พบใน repo นี้
- **การตรวจสอบ** ตรวจลิงก์ภายในและ `git diff --check` ไล่ซอร์สของการเบิกของจาก Mobile ถึงขั้นอนุมัติ การตรวจเอกสารรับสินค้าก่อนจ่าย และการแจ้งเตือนติดตามลูกค้าตามเวลา ยังไม่ได้รันแอป ชุดทดสอบ หรือ build สำหรับงานเอกสารนี้
- **งานต่อ** เริ่มเพิ่มรายการเมื่อมีการเปลี่ยนแปลงสำคัญครั้งถัดไป

## แม่แบบรายการ

```markdown
### YYYY-MM-DD — ชื่องาน

- **สถานะ** เสร็จ / กำลังทำ / ติดปัญหา
- **เหตุผลและสิ่งที่เปลี่ยน** พฤติกรรมหรือการตัดสินใจ พร้อมลิงก์ไปยังโค้ด
- **ผลกระทบ** บทบาท หน้าจอ API ข้อมูล งานตามเวลา หรือขั้นตอน deploy ที่เกี่ยวข้อง
- **การตรวจสอบ** คำสั่งหรือกรณีที่ตรวจ ผลจริง และส่วนที่ยังไม่ได้ตรวจ
- **งานต่อ** จุดเริ่มทำต่อ ข้อค้าง และ issue หรือ PR ถ้ามี
```
