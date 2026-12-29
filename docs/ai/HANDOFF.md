# บันทึกส่งต่องาน Anupol Security

เพิ่มรายการล่าสุดบนสุดเมื่อมีงานสำคัญตาม [คู่มือทีมและ AI](../../AGENTS.md) ใช้วันที่ `YYYY-MM-DD` ตามเวลาไทย เมื่อรับงานต่อให้อ่านรายการเดิมและบันทึกผลล่าสุดในรายการใหม่ ใช้ชื่อ issue หรือ PR เมื่อมี

## รายการล่าสุด

### 2026-12-30 — กันเปิดใบตรวจนับซ้ำกับสินค้าที่ยังนับค้าง

- **เหตุผล** บน Dev มีใบตรวจนับทั้งคลังซ้ำกันหลายใบ ทำให้ยืนยันรับของไม่ได้จนกว่าจะปิดทุกใบ และถ้าอนุมัติทุกใบ ผลต่างจะถูกปรับยอดซ้ำ
- **กติกา** สินค้าหนึ่งรายการอยู่ในใบตรวจนับที่ยังไม่ปิดได้ใบเดียว ใบที่พักหรือรออนุมัติก็นับว่ายังไม่ปิด ระบบบอกชื่อสินค้าและเลขที่ใบเดิม ถ้าเลือกทุกคลังแล้วมีคลังใดติด จะไม่สร้างใบใดเลย
- **จุดในโค้ด** `assertNotInOpenCount()` ใน [StockCountService](../../docker-php-server/project/app/Services/StockCountService.php) ตรวจหลังล็อกแถวสินค้า
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 205 ข้อ ไม่มี migration ขึ้น Dev รุ่น `8c42c2d3` แล้ว กดจริงบน Dev ผ่าน 8 / 8 ขั้น
- **ข้อมูลบน Dev** ยกเลิก CNT-12-0025 ถึง 0029 ที่ผู้ใช้อนุมัติแล้ว ยอดสต็อกไม่เปลี่ยน ยังมีใบเก่า CNT-12-0003 (A003) และ CNT-12-0004 (A001) ที่ไม่ได้ระงับรับ–จ่าย แต่ทำให้เปิดใบตรวจนับใหม่ของสินค้าในใบนั้นไม่ได้ รอผู้ใช้ตัดสินใจว่าจะยกเลิกหรือไม่

### 2026-12-29 — ขึ้น Dev ที่ `8028eda` และเติมงานระบบหลักที่ Dev ยังขาด

- **สถานะ** ขึ้น Dev แล้ว รัน migration 9 ไฟล์แล้ว Production ไม่ได้แตะ สำรองไฟล์เดิม 113 ไฟล์และฐานข้อมูล Dev ไว้ที่ `/root/backups/dev-pre-8028eda` (`new-files.txt` คือไฟล์ที่เพิ่มใหม่ 65 ไฟล์ ใช้ลบออกหากต้องย้อนกลับ)
- **สิ่งที่พบก่อนส่ง** Dev ไม่ตรงกับ `4104f58` ทั้งชุด งานคลังขึ้นครบ แต่งานระบบหลักบางชุดยังไม่เคยขึ้น เช่น กติกาค่าจ้างวันหยุด รายการประเภทบัญชีและวิธีชำระเงิน การบังคับ 2FA ตามบทบาท และประวัติไฟล์เอกสาร จึงส่งทุกไฟล์ที่เนื้อหาต่างจาก `8028eda` รวม 178 ไฟล์ แทนการส่งเฉพาะส่วนต่างของ commit
- **ครั้งต่อไป** เทียบ checksum ของไฟล์บน Dev กับ git ก่อนส่งทุกครั้ง ไฟล์บน Dev จำนวนหนึ่งขึ้นบรรทัดแบบ CRLF จึงต้องตัดความต่างนี้ออกก่อน `migrate:status` ไม่แสดง migration ที่ไฟล์ยังไม่ขึ้นเครื่อง ส่ง migration และรันให้ผ่านก่อนส่งโค้ด แล้วจบด้วย `view:clear` ด้วยผู้ใช้ `www-data`
- **การตรวจสอบ** checksum ตรงทั้ง 178 ไฟล์ เปิดหน้าหลักของแอปบน Dev จากภายในเครื่องด้วย 9 บทบาทใน transaction ที่ยกเลิก ไม่มีหน้าใดตอบ 500 และ `laravel.log` ไม่มีบรรทัดใหม่ ยังไม่ได้กดบันทึก อนุมัติ หรือส่ง LINE และอีเมลจริงบนหน้าจอ
- **งานต่อ** ทดสอบกดจริงบน Dev ในกล่องรออนุมัติ แดชบอร์ด ตั้งค่าทั่วไป และเงินเดือน และดูสีปุ่มนอกหน้าการตลาด เพราะ [marketing-ui.css](../../docker-php-server/project/public/css/marketing-ui.css) จำกัดสไตล์ปุ่มไว้เฉพาะหน้าการตลาดแล้ว

### 2026-12-29 — รวม feature/core-system เข้า development

- **สถานะ** push ขึ้น `origin/development` และขึ้น Dev แล้วที่ `8028eda`
- **จุดที่ชนกันและวิธีรวม** [ApprovalService](../../docker-php-server/project/app/Services/ApprovalService.php) รายการรออนุมัติตรวจสิทธิ์ตามขั้นของเอกสาร (`hasStageAuthority`) ส่วนผลการตัดสินใจล่าสุดไม่มีเอกสารให้ดูขั้น จึงตรวจสิทธิ์ของโมดูลและวงเงิน ทั้งสองทางผ่าน `resolveEligibility()` และ [เมนู](../../docker-php-server/project/resources/views/admin/menu.blade.php) ใช้เงื่อนไขกล่องรออนุมัติชุดเดียวที่รวมสิทธิ์คลัง การตลาด และผู้รับมอบ
- **การตรวจสอบ** รันเทสต์ที่ไม่ล้างฐานข้อมูลเทียบกับ development ก่อนรวม บนฐานที่รัน migration ครบ ผ่าน 459 (เดิม 382) ไม่ผ่าน 22 ข้อเดิม ไม่มีข้อที่เสียเพิ่ม ยังไม่ได้ทดสอบผ่านเบราว์เซอร์หลังรวม
- **งานต่อ** push แล้ว deploy ขึ้น Dev โดยรัน migration ของทีมคลังและ `view:clear` แล้วทดสอบกล่องรออนุมัติ เมนู และแดชบอร์ดซ้ำ

### 2026-12-29 — แก้ 5 ข้อสุดท้ายของชุดทดสอบระบบหลัก (VOID-02, LOG-02, LOG-03, UX-02, UX-11)

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้วบน branch `feature/core-system` ทดสอบผ่านเบราว์เซอร์บนสำเนาในเครื่อง commit บน branch นี้แล้ว ยังไม่ push และยังไม่ deploy ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - VOID-02, LOG-02 หน้า [รายการที่ถูกยกเลิก](../../docker-php-server/project/resources/views/void-manage/index.blade.php) และ [ประวัติการใช้งาน](../../docker-php-server/project/resources/views/usage_history/index.blade.php) แสดงวันที่ พ.ศ. พร้อมเวลา เดิมมีเฉพาะวันที่
  - LOG-03 ตัวกรองการกระทำใน [UserController](../../docker-php-server/project/app/Http/Controllers/UserController.php) เพิ่ม "ดาวน์โหลด" และ "ออกจากระบบ" ซึ่งระบบบันทึกอยู่แล้วแต่ไม่มีให้เลือก
  - UX-02 [ฟอร์มยื่นใบลา](../../docker-php-server/project/resources/views/leave/create.blade.php) เปิดเป็นหน้าต่างซ้อน จึงไม่ได้แถบคำแนะนำจาก layout หลัก ฟอร์มอื่นที่เปิดแบบเดียวกันให้ include [contextual-help](../../docker-php-server/project/resources/views/partials/contextual-help.blade.php) พร้อมส่ง `helpId` ของตัวเอง
  - UX-11 ช่วงวันที่ของรายการเบิกเงินใน [DocumentCenterRegistry](../../docker-php-server/project/app/Support/DocumentCenterRegistry.php) เป็น พ.ศ. และ `btDate()` ใน [helper](../../docker-php-server/project/app/Helper/helper.php) เปลี่ยนเฉพาะเลขปี เดิมเลื่อนวันที่ไป 543 ปี ทำให้ 29 ก.พ. แสดงเป็น 1 มี.ค.
- **ผลกระทบ** `btDate()` ใช้ทั้งระบบรวมเอกสารพิมพ์ ผลต่างจากเดิมมีเฉพาะวันที่ 29 ก.พ.
- **การตรวจสอบ** [เทสต์ใหม่ 5 กรณี](../../docker-php-server/project/tests/Feature/ListDetailDisplayTest.php) ผ่าน และไม่ผ่านบนโค้ดเดิมทั้ง 5 กรณี ชุดเดิมที่ไม่ล้างฐานข้อมูลไม่มีข้อที่เสียเพิ่ม (ไม่ผ่าน 80 ข้อเดิม) บนหน้าจอผ่านทั้ง 5 ข้อ และทดสอบกลุ่ม VOID, LOG, DOC และ UX ซ้ำไม่มีข้อเสียใหม่ ผลรวมใน `Core-System-Test-Cases.xlsx` ผ่าน 200 จาก 200 ข้อ งานหลังบ้าน 10 จาก 13 ข้อ อีก 3 ข้อทดสอบในเครื่องไม่ได้
- **พบเพิ่มและยังไม่แก้** หน้าประวัติการเข้าสู่ระบบของเจ้าของบริษัทและหน้าบันทึกการแก้ไขข้อมูลยังแสดงเฉพาะวันที่ ไม่มีเวลา
- **งานต่อ** รีวิว push แล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ รวมการส่ง LINE และอีเมลจริงซึ่งรอบนี้ใช้ระบบจำลอง

### 2026-12-29 — แก้แดชบอร์ดจัดซื้อ การตั้งค่า widget ของ HR และแจ้งเตือนโควตา LINE (DSH-09, 11, 12, 14, LINE-05)

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้วบน branch `feature/core-system` ทดสอบผ่านเบราว์เซอร์บนสำเนาในเครื่อง commit บน branch นี้แล้ว ยังไม่ push และยังไม่ deploy ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - DSH-09 หน้า [แดชบอร์ด](../../docker-php-server/project/resources/views/dashboard/index.blade.php) ไม่มีโหมด `procurement` ในรายชื่อที่แสดงส่วนของบทบาท จึงขึ้นการ์ดทั่วไป และย้ายข้อมูลไป `procurementDashboard()` ใน [HomeController](../../docker-php-server/project/app/Http/Controllers/HomeController.php) แยกการ์ดตามสถานะ กดแล้วเปิดรายการที่กรองสถานะเดียวกัน แสดงเฉพาะเอกสารที่ผู้ใช้มีสิทธิ์จัดการ และนับใบสั่งซื้อที่รอผู้บริหารอนุมัติซึ่งเดิมตกหล่น
  - DSH-11, 12, 14 `saveWidgets()` บังคับชื่อโหมดอย่างน้อย 3 ตัวอักษร ค่าของ `hr` จึงถูกบันทึกเป็น `default` ผู้ใช้ HR ที่เคยตั้งค่าไว้ต้องตั้งใหม่หนึ่งครั้ง และเพิ่มปุ่มตั้งค่าเมื่อซ่อนส่วนหัว เดิมปุ่มหายไปพร้อมส่วนหัวจนเปิดกลับไม่ได้
  - LINE-05 มีสองสาเหตุ [LineBudgetService](../../docker-php-server/project/app/Services/LineBudgetService.php) หาเจ้าของด้วย `parent_id` ของบริษัท ทั้งที่รหัสบริษัทคือ `id` ของเจ้าของ และ [UserNotificationService](../../docker-php-server/project/app/Services/Marketing/UserNotificationService.php) อ่านกล่องแจ้งเตือนของเจ้าของด้วย `parent_id` เช่นกัน
- **ผลกระทบ** เจ้าของบริษัทและผู้ดูแลแพลตฟอร์มเริ่มเห็นแจ้งเตือนในระบบทุกประเภทที่ส่งถึงตน รวมรายการเก่าที่ยังไม่อ่าน หลัง deploy ตัวเลขบนกระดิ่งของเจ้าของอาจขึ้นหลายรายการในครั้งแรก แจ้งเตือนโควตากลางส่งถึงผู้ดูแลแพลตฟอร์มเท่านั้น ไม่ส่งถึงเจ้าของทุกบริษัทเหมือนเดิม
- **การตรวจสอบ** เทสต์ใหม่ 9 กรณีผ่าน: [แดชบอร์ด](../../docker-php-server/project/tests/Feature/DashboardWidgetTest.php), [โควตา LINE](../../docker-php-server/project/tests/Feature/LineBudgetAlertTest.php) ชุดเดิมที่ไม่ล้างฐานข้อมูลไม่มีข้อที่เสียเพิ่ม (ไม่ผ่าน 80 ข้อเดิม) บนหน้าจอผ่านทั้ง 5 ข้อ และทดสอบกลุ่ม DSH, LINE และ APV ซ้ำผ่านทุกข้อ ผลรวมใน `Core-System-Test-Cases.xlsx` ผ่าน 195 จาก 200 ข้อ งานหลังบ้าน 10 จาก 13 ข้อ การส่ง LINE ใช้ระบบจำลอง
- **งานต่อ** รีวิว push แล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ และแก้อีก 5 ข้อที่ไม่ผ่าน (VOID-02, LOG-02, LOG-03, UX-02, UX-11)

### 2026-12-29 — แก้ 5 ข้อที่กระทบการใช้งานจริงในระบบหลัก (APV-03, UX-12, AUTH-12, USR-03, VOID-06)

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้วบน branch `feature/core-system` ทดสอบผ่านเบราว์เซอร์บนสำเนาในเครื่อง commit บน branch นี้แล้ว ยังไม่ push และยังไม่ deploy ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - APV-03, UX-12 เพิ่มหน้ารายละเอียด [ใบลา](../../docker-php-server/project/resources/views/leave/show.blade.php) และ [ค่าใช้จ่าย](../../docker-php-server/project/resources/views/expense/show.blade.php) เดิม `show()` ว่างเปล่า เปิดได้เฉพาะผู้ขอ ผู้มีสิทธิ์อนุมัติรวมผู้รับมอบ (`ApprovalService::canViewRecord()`) และผู้มีสิทธิ์จัดการโมดูล URL ใช้เลขที่เข้ารหัสทั้งคู่ ถ้าอ่านไม่ได้ขึ้น 404 ผ่าน `decryptIdOr404()` หน้ารายการใบลาแสดงวันที่เป็น พ.ศ.
  - AUTH-12 [SettingController](../../docker-php-server/project/app/Http/Controllers/SettingController.php) ไม่เขียน `line_user_id` จากฟอร์มบัญชีอีก เพราะฟอร์มไม่มีช่องนี้ การบันทึกจึงล้างค่าทุกครั้ง การเชื่อมและยกเลิก LINE ทำผ่าน `SocialAuthController` เท่านั้น
  - USR-03 ช่องบทบาทเริ่มที่ "เลือกบทบาท" ทั้งฟอร์มสร้างและแก้ไข ฟอร์มแก้ไขเดิมเลือกบทบาทแรกให้เองเมื่อบทบาทเดิมไม่อยู่ในรายการ
  - VOID-06 [VoidManageController](../../docker-php-server/project/app/Http/Controllers/VoidManageController.php) ใช้สิทธิ์ `delete employee contract` กับสัญญาพนักงานให้ตรงกับหน้าที่ยกเลิก ส่วนข้อตกลงอัตราค่าจ้างและบันทึกแนบท้ายสัญญา [DocumentRevisionService](../../docker-php-server/project/app/Services/Marketing/DocumentRevisionService.php) ยกเลิกผ่าน `Voidable` แทนการเปลี่ยน `status` เป็น `void` สถานะเดิมจึงกลับมาครบเมื่อกู้คืน
- **ผลกระทบกับทีมการตลาด** ข้อตกลงอัตราค่าจ้างและบันทึกแนบท้ายที่ยกเลิกหลังจากนี้ต้องกรอกเหตุผลจริง ต้องมีสิทธิ์ `manage minimum wage rate` หรือ `manage contract addendum` และย้ายไปอยู่หน้าจัดการรายการที่ถูกยกเลิก ไม่แสดงในตัวกรองสถานะ "ยกเลิก" ของหน้าเดิม เอกสารที่ยกเลิกไว้ก่อนหน้าไม่ถูกแตะและกู้คืนจากหน้านี้ไม่ได้
- **การตรวจสอบ** เทสต์ใหม่ 12 กรณีผ่าน: [เอกสารต้นทาง](../../docker-php-server/project/tests/Feature/ApprovalSourceDocumentTest.php), [ข้อมูลบัญชี](../../docker-php-server/project/tests/Feature/AccountProfileTest.php), [กลุ่มสัญญา](../../docker-php-server/project/tests/Feature/ContractGroupVoidTest.php), [บทบาท](../../docker-php-server/project/tests/Feature/UserRoleAssignmentTest.php) และแก้ [เทสต์การยกเลิกของการตลาด](../../docker-php-server/project/tests/Feature/MarketingWageAddendumAndRevisionTest.php) ให้ตรงกับวิธียกเลิกใหม่ ชุดเดิมที่ไม่ล้างฐานข้อมูลไม่มีข้อที่เสียเพิ่ม (ไม่ผ่าน 80 ข้อเดิม) บนหน้าจอผ่านทั้ง 5 ข้อ และทดสอบกลุ่ม AUTH, USR, APV, VOID, UX ซ้ำ เหลือไม่ผ่านเฉพาะข้อเดิม VOID-02, UX-02 และ UX-11 ผลรวมใน `Core-System-Test-Cases.xlsx` ผ่าน 190 จาก 200 ข้อ งานหลังบ้าน 10 จาก 13 ข้อ
- **พบเพิ่มและยังไม่แก้** ปุ่ม "ยกเลิกเอกสาร" ในหน้าสัญญาจ้าง รปภ. ที่เผยแพร่แล้วยังเปลี่ยนแค่ `status` เป็น `void` จึงกู้คืนจากหน้าจัดการไม่ได้ (การลบสัญญาฉบับร่างกู้คืนได้) ต้องให้ทีมการตลาดตัดสินใจเพราะกระทบหน้างานและใบวางบิลที่ผูกอยู่
- **งานต่อ** รีวิว push แล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ และแก้อีก 10 ข้อที่ไม่ผ่าน

### 2026-12-29 — แยกข้อมูลรายงานเหตุการณ์ ประวัติเข้าระบบ และผลการอนุมัติ (APV-12)

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้วบน branch `feature/core-system` ทดสอบผ่านเบราว์เซอร์บนสำเนาในเครื่อง commit บน branch นี้แล้ว ยังไม่ push และยังไม่ deploy ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - [DailyIncidentReportController](../../docker-php-server/project/app/Http/Controllers/DailyIncidentReportController.php) ข้อมูล รปภ. ที่ฟอร์มดึงมาเติมค้นเฉพาะในบริษัทปัจจุบัน และการสร้างหรือแก้รายงานรับเฉพาะ `guard_id` ของบริษัทนี้ เดิมใส่เลขของบริษัทอื่นแล้วได้ตำแหน่งกับหน่วยงาน และชื่อ รปภ. จะแสดงในรายงาน
  - ลบ route `logged.history.show` และ `loggedHistoryShow()` เพราะค้นจากเลข id โดยไม่ตรวจบริษัท ไม่มีลิงก์ใดเรียก และไม่มีไฟล์ view หน้านี้จึงขึ้น 500 อยู่แล้ว ข้อมูลไม่เคยแสดงออกมา หน้ารายการประวัติใช้ได้ตามเดิม
  - ช่อง "การตัดสินใจล่าสุด" ใช้ `recentDecisions()` ใน [ApprovalService](../../docker-php-server/project/app/Services/ApprovalService.php) แสดงเฉพาะรายการที่ผู้ใช้ตัดสินเอง มีผู้ตัดสินแทน หรือมีสิทธิ์อนุมัติตามโมดูล วงเงิน และการมอบหมาย เดิมทุกคนในบริษัทที่เปิด URL ตรงเห็นทั้งหมดรวมเหตุผล
- **ผลกระทบ** ผู้อนุมัติเห็นประวัติเฉพาะโมดูลและวงเงินของตน เจ้าของเห็นทั้งหมด ช่องนี้กรองจาก 300 รายการล่าสุดของบริษัท รายการที่เก่ากว่านั้นไม่แสดง
- **การตรวจสอบ** เทสต์ใหม่ 6 ข้อผ่าน: [กล่องรออนุมัติ](../../docker-php-server/project/tests/Feature/ApprovalInboxAuthorityTest.php), [รายงานเหตุการณ์](../../docker-php-server/project/tests/Feature/DailyIncidentReportIsolationTest.php), [ประวัติเข้าระบบ](../../docker-php-server/project/tests/Feature/LoggedHistoryRouteTest.php) ชุดเดิมที่ไม่ล้างฐานข้อมูลไม่มีข้อที่เสียเพิ่ม (ไม่ผ่าน 80 ข้อเดิม) บนหน้าจอทดสอบเมนูอนุมัติซ้ำทั้ง 23 ข้อ ผ่าน 22 ข้อ เหลือ APV-03 ที่ไม่ผ่านตั้งแต่รอบแรก ผลอยู่ใน APV-12, OPS-12 และ OPS-13 ของ `Core-System-Test-Cases.xlsx` ผลรวมล่าสุดผ่าน 185 จาก 200 ข้อ และงานหลังบ้านผ่าน 10 จาก 13 ข้อ
- **งานต่อ** รีวิว push แล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ

### 2026-12-29 — ปิดช่องโหว่สิทธิ์ผู้ใช้ หน้าข้อมูล รปภ. และการบังคับ 2FA กับเจ้าของบริษัท

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้วบน branch `feature/core-system` ทดสอบผ่านเบราว์เซอร์บนสำเนาในเครื่อง commit บน branch นี้แล้ว ยังไม่ push และยังไม่ deploy ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - [UserController](../../docker-php-server/project/app/Http/Controllers/UserController.php) ฟอร์มแก้ผู้ใช้ต้องมีสิทธิ์ `edit user` และการสร้างหรือแก้ผู้ใช้รับเฉพาะบทบาทที่ฟอร์มแสดง (`assignableRoles()`) เดิมส่งเลขบทบาทของบริษัทอื่น หรือบทบาท owner และ super admin เข้ามาได้
  - [GuardController](../../docker-php-server/project/app/Http/Controllers/GuardController.php) อบรม อาวุธ และวันว่างใช้เลข id ธรรมดาใน URL จึงตรวจทุกคำขอว่า รปภ. อยู่ในบริษัทนี้ (`companyGuard()`) การลบต้องเป็นรายการของ รปภ. คนนั้น และฟอร์มต้องมีสิทธิ์สร้าง
  - [TwoFaPolicy](../../docker-php-server/project/app/Support/TwoFaPolicy.php) อ่านการตั้งค่าของบริษัทผ่าน `CurrentCompany` เจ้าของจึงถูกบังคับตามที่ตั้งไว้ และหน้าตั้งค่าทั่วไปมีตัวเลือก `owner` ซึ่งเดิมไม่แสดงเพราะบทบาทนี้อยู่ใต้ผู้ดูแลแพลตฟอร์ม
  - `QrCode2FA()` ใน [helper.php](../../docker-php-server/project/app/Helper/helper.php) ใช้กุญแจเดิมจนกว่าจะเปิด 2FA สำเร็จ เดิมสุ่มใหม่ทุกครั้งที่หน้าตั้งค่าโหลด ถ้ารูปโปรไฟล์หาย คำขอรูปของผู้ที่ถูกบังคับจะถูกส่งต่อมาหน้านี้ ทำให้ QR บนจอใช้ไม่ได้และเข้าใช้งานไม่ได้
- **ผลกระทบ** บริษัทที่เคยเลือกบังคับบทบาท `owner` ไว้ เจ้าของที่ยังไม่เปิด 2FA จะถูกส่งไปหน้าตั้งค่าหลัง deploy ควรตรวจ `general_settings.twofa_required_roles` และแจ้งเจ้าของก่อน บทบาทที่ผู้ใช้ถืออยู่เดิมไม่ถูกเปลี่ยน
- **การตรวจสอบ** เทสต์ใหม่ 14 ข้อผ่าน: [บทบาท](../../docker-php-server/project/tests/Feature/UserRoleAssignmentTest.php), [รปภ.](../../docker-php-server/project/tests/Feature/GuardSubPageIsolationTest.php), [2FA ของเจ้าของ](../../docker-php-server/project/tests/Feature/TwoFaOwnerPolicyTest.php) ชุดเดิมที่ไม่ล้างฐานข้อมูลไม่มีข้อที่เสียเพิ่ม (ไม่ผ่าน 80 ข้อเดิมเท่าก่อนแก้) รอบนี้รันก่อนแก้ `QrCode2FA()` หลังจากนั้นรันซ้ำเฉพาะชุด 2FA บทบาท และ รปภ. 22 ข้อ ผ่านหมด บนหน้าจอตรวจการแทรกเลขบทบาท การเข้าข้อมูล รปภ. ข้ามบริษัท และเจ้าของตั้ง 2FA จนใช้งานต่อได้ ผลอยู่ใน SET-51, OPS-10 และ OPS-11 ของ `Core-System-Test-Cases.xlsx` ผลรวมล่าสุดผ่าน 184 จาก 200 ข้อ และงานหลังบ้านผ่าน 8 จาก 11 ข้อ
- **พบเพิ่ม** รายงานเหตุการณ์ประจำวันและหน้ารายละเอียดประวัติการเข้าสู่ระบบค้นจากเลข id โดยไม่ตรวจบริษัท แก้แล้วในรายการด้านบน
- **งานต่อ** รีวิว แล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ

### 2026-12-29 — แก้ 7 เรื่องจากผลทดสอบระบบหลัก และทดสอบซ้ำผ่าน 14 ข้อ

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้ว ทดสอบซ้ำบนสำเนาในเครื่องผ่านทั้ง 14 ข้อ commit บน branch `feature/core-system` ยังไม่ deploy ไม่มี migration ผลรวมใน เอกสาร test case (`Core-System-Test-Cases.xlsx`) เป็นผ่าน 183 จาก 199 ข้อ และงานหลังบ้านผ่าน 6 จาก 9 ข้อ ไฟล์ Excel พร้อมรูปมีขนาดราว 21 MB จึงไม่เก็บใน repo ขอไฟล์ได้จากผู้ดูแลระบบหลัก
- **เหตุผลและสิ่งที่เปลี่ยน**
  - OPS-07 เปิด แก้ และยกเลิกบัญชีข้ามบริษัทไม่ได้แล้ว (404) ผ่าน `inCurrentCompany()` ใน [User](../../docker-php-server/project/app/Models/User.php) ใช้ใน UserController, ClientController และ GuardController ผู้ดูแลระบบกลางยังเปิดได้ทุกบริษัท
  - DOC-09 ไฟล์แนบใบลารับเฉพาะ JPG, PNG, PDF ตามขนาดสูงสุดของเอกสาร กฎอยู่ที่ `attachmentRule()` ใน [LeaveService](../../docker-php-server/project/app/Services/LeaveService.php) ใช้ร่วมกันทั้งเว็บและ API ของแอป เบราว์เซอร์เตือนก่อนส่งและเก็บข้อมูลที่กรอกไว้
  - SET-22, 25, 31, 37, 40, 43 เจ้าของบริษัทเห็นรายการกลางที่ตั้งไว้ ผ่าน [CurrentCompany](../../docker-php-server/project/app/Support/CurrentCompany.php) รายการเก่าที่ใช้ประเภทซึ่งถูกลบยังแก้ไขและบันทึกได้ (`withCurrent()`)
  - UX-06 [sys-header-offset.js](../../docker-php-server/project/public/js/sys-header-offset.js) เว้นเหนือส่วนท้ายหน้าเท่าความสูงจริงของแถบบน ปุ่มท้ายหน้าจึงไม่ถูกทับ
  - EXP-12, 14, 15 เรียงเวลาเข้า/ออกและยอดรวมได้ ยอดรวมเรียงตามยอดที่แสดงซึ่งรวม VAT `applyListSearchSort()` ใน [helper.php](../../docker-php-server/project/app/Helper/helper.php) รับ closure สำหรับคอลัมน์ที่คำนวณ
  - SET-15 ค่าเปิดหรือปิดหน้างานในวันหยุดถูกบันทึกตอนแก้ข้อมูลลูกค้า และ VOID-05 ยกเลิกลูกค้ามีช่องกรอกเหตุผล
- **ผลกระทบ** API ใบลาของแอปปฏิเสธไฟล์แนบชนิดอื่นหรือไฟล์ใหญ่เกิน และรับประเภทการลาตามที่บริษัทตั้ง ไฟล์แนบเดิมไม่ถูกแตะ
- **การตรวจสอบ** เทสต์ใหม่ 18 ข้อผ่าน: [แยกบริษัท](../../docker-php-server/project/tests/Feature/CompanyAccountIsolationTest.php), [ไฟล์แนบ](../../docker-php-server/project/tests/Feature/LeaveAttachmentTest.php), [รายการกลาง](../../docker-php-server/project/tests/Feature/OwnerCatalogTest.php), [หน้างานและการยกเลิก](../../docker-php-server/project/tests/Feature/ClientSiteHolidayAndVoidTest.php), [การเรียง](../../docker-php-server/project/tests/Feature/ComputedColumnSortTest.php) ชุดเดิมที่ไม่ล้างฐานข้อมูลให้ผลเท่ากับโค้ดก่อนแก้ คือไม่ผ่าน 80 ข้อเดิมทั้งสองฝั่งและไม่มีข้อใหม่ ทดสอบข้อใกล้เคียงผ่านเบราว์เซอร์อีก 55 ข้อ ผลไม่ถอยจากรอบแรก
- **ยังไม่ได้ตรวจ** บน Dev การแนบไฟล์จากแอปจริง และอีก 16 ข้อที่ไม่ผ่านซึ่งยังไม่ได้แก้
- **พบเพิ่ม** (แก้แล้วในรายการด้านบน) `users.edit` ไม่ตรวจสิทธิ์แก้ผู้ใช้ และ `users.update` รับบทบาทของบริษัทอื่นได้, หน้าอบรม อาวุธ และวันว่างของ รปภ. ไม่ตรวจบริษัท, `TwoFaPolicy` ไม่ใช้การบังคับ 2FA กับเจ้าของบริษัท
- **งานต่อ** รีวิวแล้ว deploy ขึ้น Dev เพื่อทดสอบซ้ำ

### 2026-12-29 — ผลทดสอบระบบหลัก (SYS) ผ่านเบราว์เซอร์ครบทุกข้อ พร้อมรูปหลักฐาน

- **สถานะ** ทดสอบครบ 199 ข้อที่ commit `2feef22` บนสำเนาในเครื่อง ผ่าน 170 ไม่ผ่าน 29 ส่วนงานหลังบ้าน 9 ข้อ ผ่าน 5 ไม่ผ่าน 1 ทดสอบไม่ได้ 3 เป็นผลของรอบแรก ส่วนเอกสาร test case (`Core-System-Test-Cases.xlsx`) แสดงผลล่าสุด และยังไม่ทดสอบบน Dev
- **เหตุผลและสิ่งที่เปลี่ยน** ใช้เป็นหลักฐานว่าฟีเจอร์ของระบบหลักทำงานบนหน้าจอจริง แก้เฉพาะเอกสาร ใช้บัญชีและข้อมูลจำลองทั้งหมด
- **ข้อที่ควรแก้ก่อน** (แก้และทดสอบซ้ำแล้วในรายการด้านบน)
  - OPS-07 แยกข้อมูลระหว่างบริษัทไม่ครบ: [UserController](../../docker-php-server/project/app/Http/Controllers/UserController.php) `show`/`edit`/`update` และ [ClientController](../../docker-php-server/project/app/Http/Controllers/ClientController.php) `show`/`edit` ไม่ตรวจบริษัทของรายการ บัญชีบริษัทหนึ่งที่มีลิงก์เข้ารหัสของอีกบริษัทเปิดดูได้ และแก้ชื่อผู้ใช้ได้จริง
  - DOC-09 ใบลารับและเก็บไฟล์ `.exe` และไฟล์ 12 MB: `store` ใน [LeaveController](../../docker-php-server/project/app/Http/Controllers/LeaveController.php) ไม่ตรวจไฟล์แนบ
  - SET-22, 25, 31, 37, 40, 43 เจ้าของบริษัทเห็นรายการกลางเป็นค่าเริ่มต้น เพราะ `currentParentId()` ใน [app/Support](../../docker-php-server/project/app/Support/LeaveTypeCatalog.php) ใช้ `parent_id` ของผู้ใช้แทน `parentId()` บัญชีพนักงานเห็นถูกต้อง
  - UX-06 ส่วนท้ายหน้าทับปุ่มบันทึกของหน้าตั้งค่าทั่วไปบนมือถือ จึงบันทึกไม่ได้
  - EXP-12, 14, 15 กดเรียงเวลาเข้า/ออก รวมเงิน และจำนวนเงินสุทธิ แล้วขึ้น 500 เพราะไม่มีคอลัมน์นั้นในฐานข้อมูล
  - SET-15 ค่าปิดหน้างานในวันหยุดไม่ถูกบันทึกตอนแก้ข้อมูลลูกค้า และ VOID-05 ยกเลิกลูกค้าไม่ได้เพราะไม่มีช่องกรอกเหตุผล
- **ข้ออื่นที่ไม่ผ่าน** AUTH-12, USR-03, APV-03, APV-12, VOID-02, VOID-06, LOG-02, LOG-03, DSH-09, DSH-11, DSH-12, DSH-14, LINE-05, UX-02, UX-11, UX-12 รายละเอียดอยู่ในช่องผลจริงของแต่ละข้อ
- **การตรวจสอบ** ใช้ Playwright กดหน้าจอและเทียบค่ากับฐานข้อมูลทดสอบ LINE และอีเมลส่งเข้าระบบจำลอง EXP-08 จำลองวันหมดอายุโดยแก้วันที่ในฐานทดสอบ OPS-06 เรียก API ของแอป ไม่ได้กดจากตัวแอป สำรองและกู้คืนฐานทดสอบได้ครบ 224 ตาราง
- **ยังไม่ได้ตรวจ** OPS-05 (ไม่มี ClamAV), OPS-08 (ยังไม่ได้ดูผล CI), OPS-09 (ยังไม่มีเกณฑ์ความเร็วและข้อมูลจำนวนมาก) และการส่ง LINE/อีเมลถึงผู้รับจริง
- **งานต่อ** แก้ข้อที่ไม่ผ่านพร้อมเทสต์ แล้วทดสอบซ้ำเฉพาะข้อนั้น จากนั้น deploy ขึ้น Dev และทดสอบซ้ำข้อที่ขึ้นกับสภาพแวดล้อมจริง

### 2026-12-29 — แก้ 4 จุดที่พบตอนทดสอบการตลาดทั้งสายงานบน Dev

- **สถานะ** ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **แดชบอร์ดคลังและจัดซื้อ** บัญชีคลังที่มีสิทธิ์จัดซื้อถูกจัดเป็นฝ่ายจัดซื้อ และหน้าแดชบอร์ดไม่แสดงส่วนของฝ่ายจัดซื้อ ทั้งสองฝ่ายจึงเห็นการ์ดเป็นศูนย์ [HomeController](../../docker-php-server/project/app/Http/Controllers/HomeController.php) ให้ผู้ที่จ่ายของได้ตาม `StockRequisitionAccess::canDisburse()` เป็นฝ่ายคลังก่อน และ [dashboard](../../docker-php-server/project/resources/views/dashboard/index.blade.php) รองรับแบบ `procurement` แล้ว
- **ศูนย์งานฝ่ายปฏิบัติการ** ปุ่มตรวจและส่งร่างใบเบิกใน [op-survey-index](../../docker-php-server/project/resources/views/marketing/v24/op-survey-index.blade.php) ไม่ถูกปุ่มข้างเคียงบัง
- **ส่งผลสำรวจซ้ำจากแอปมือถือ** แอปส่งข้อความอุปกรณ์เดิมกลับมา [PatrolSiteSurveyMobileController](../../docker-php-server/project/app/Http/Controllers/Api/PatrolSiteSurveyMobileController.php) จึงตัดส่วนที่ระบบสร้างจากรายการอุปกรณ์ออกก่อนต่อใหม่ ไม่ต้อง build แอป
- **แก้ไขใบเบิกที่มีของจากหลายคลัง** [หน้าแก้ไข](../../docker-php-server/project/resources/views/stock-requisition/edit.blade.php) คงรายการเดิมไว้จนกว่าจะเปลี่ยนคลัง และการบันทึกรับรายการเดิมที่อยู่คลังอื่น ของที่เพิ่มใหม่ยังต้องอยู่ในคลังที่เลือก ช่องจำนวนกว้างขึ้นทั้งหน้าสร้างและแก้ไข
- **การตรวจสอบ** ชุดการตลาด สายตรวจ คลัง แดชบอร์ด ลายเซ็น และ Thai PDF ผ่านในเครื่อง 335 เทสต์ เทสต์ใหม่อยู่ใน [DashboardAndRequisitionFollowUpTest](../../docker-php-server/project/tests/Feature/DashboardAndRequisitionFollowUpTest.php)

### 2026-12-29 — กันออกใบสั่งซื้อซ้ำจากใบขอซื้อเดิม

- **เหตุผล** ใบขอซื้อที่รับของครบและปิดแล้วยังออกใบสั่งซื้อเต็มจำนวนได้อีก
- **กติกา** ใบสั่งซื้อที่ยังไม่ยกเลิกนับเป็นสั่งแล้ว รวมแบบร่างและใบที่ไม่อนุมัติ ใบที่ปิดนับเท่าที่รับจริง ส่วนที่ผู้ขายไม่ส่งจึงสั่งใหม่ได้ ใบแรกยังสั่งเกินจำนวนในใบขอซื้อได้เหมือนเดิม ใบถัดไปต้องไม่เกินส่วนที่เหลือ
- **จุดในโค้ด** [PurchaseRequestOrderingService](../../docker-php-server/project/app/Services/Warehouse/PurchaseRequestOrderingService.php) ใช้ตอนเลือกใบขอซื้อ เปิดฟอร์ม บันทึก และแก้ไขใบสั่งซื้อ ตอนบันทึกจะล็อกใบขอซื้อกันสองคนกดพร้อมกัน
- **ข้อจำกัด** จับคู่ด้วยรหัสสินค้า ถ้าไม่มีใช้ชื่อ ถ้าฝ่ายจัดซื้อเปลี่ยนเป็นสินค้าอื่น รายการเดิมจะยังนับว่าไม่ได้สั่ง
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 204 ข้อ ไม่มี migration ขึ้น Dev รุ่น `36fcbc66` แล้ว ทดสอบกดจริงบน Dev ผ่าน 28 / 28 ขั้น คือกันสั่งซื้อซ้ำ 13 ขั้น และรับซื้อคืนตั้งแต่เบิกจนรับเข้าคลังมือสองและจ่ายเงิน 15 ขั้น ซึ่งปิดขั้นที่ค้างจากรอบ WPF แล้ว ใช้สินค้าทดสอบใหม่ `EQ-0080` ในคลังทดสอบ เพราะใบตรวจนับ id 50 ถึง 54 ของผู้อื่นยังระงับสินค้าเดิม
- **ปรับข้อมูลบน Dev** ยกเลิก POPC-12-0025 และ GRPC-12-0029 ลดสินค้า id 69, 72, 73 และ 180 ลง 5, 20, 20 และ 20 เหลือ 23, 21, 28 และ 22 ด้วยรายการปรับยอดที่มีเหตุผลกำกับ หักยอดค่าใช้จ่ายใบสั่งซื้อวันที่ 2026-12-29 ลง 16,426.40 บาท และลบประวัติราคาผู้ขาย 4 แถวของใบนี้ สำรองไว้ที่ `/root/backups/dev-pre-fix-POPC-12-0025.sql` ใบตรวจนับ id 50 และ 53 ที่ผู้อื่นเปิดค้างยังเก็บยอดเดิม ระบบอ่านยอดใหม่ตอนส่งผลนับ

### 2026-12-29 — จำกัดผู้ยืนยันยอดหักเงินเดือน และทดสอบ WPF บนหน้าจอ Dev

- **สถานะ** ขึ้น Dev แล้วที่ `5e3e8fdf` ไม่มี migration สำรองไว้ที่ `/root/backups/dev-pre-5e3e8fdf` Production ไม่ได้แตะ
- **สิทธิ์** ยืนยันยอดหักของใบเบิกได้เฉพาะ `verify 3way match`, owner และ super admin ไม่ใช้ `manage payroll` แล้ว ดู [StockRequisitionAccess](../../docker-php-server/project/app/Services/StockRequisitionAccess.php)
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 203 ข้อ ทดสอบกดจริงบน Dev ด้วยบัญชีทดสอบ 6 บทบาท ผ่าน 51 จาก 52 ขั้น ครบ WPF-01 ถึง WPF-07 และหักเงินเดือนถูกทั้งสองลำดับ
- **ขั้นที่ค้าง** รับชุดของ URN ทดสอบล่าสุด (320 บาท) เข้าคลังมือสองไม่ได้ เพราะมีใบตรวจนับของคลังทดสอบเปิดอยู่จากบัญชีหัวหน้าคลัง ทำต่อเมื่อใบนั้นปิด
- **ข้อมูลที่แก้บน Dev แล้ว** สคริปต์ทดสอบออก POPC-12-0025 และ GRPC-12-0029 ซ้ำจาก PRPC-12-0021 ของผู้ใช้อื่น ปรับคืนแล้วตามรายการด้านบน
- **ช่องโหว่ที่พบ** ใบขอซื้อที่รับของครบและปิดแล้วยังออกใบสั่งซื้อซ้ำได้ แก้แล้วตามรายการด้านบน
- **เทียบกับ TOR** WH-05.1 ให้ระบบคิดเงินคืนครึ่งราคา แต่ WPF-04 ให้คลังกรอกเอง ผู้ใช้ยืนยันว่าเป็นความต้องการของผู้ว่าจ้าง ใบส่งมอบระบุตามนี้แล้ว
- **เอกสารส่งมอบ** อัปเดตคู่มือ ใบส่งมอบ รายงานทดสอบ เอกสารเชื่อมต่อ กรณีทดสอบ และสไลด์แล้ว ไฟล์อยู่นอก repo

### 2026-12-29 — ยืนยันรับของได้เฉพาะผู้ขอเบิก

- **สถานะ** ขึ้น Dev แล้วที่ `e37f022f` ไม่มี migration Production ไม่ได้แตะ
- **เหตุผล** เดิมทุกคนที่มี `manage stock requisition` เห็นปุ่มแนบหลักฐาน ยืนยันรับ และแจ้งของไม่ครบ ซึ่งเกือบทุกบทบาทมีสิทธิ์นี้ รวมถึงการเงิน ขัดกับ Draw.io Flow 01 ที่ให้ผู้ขอเบิกทำเอง
- **จุดในโค้ด** `canActOnReceipt()` ใน [StockRequisitionAccess](../../docker-php-server/project/app/Services/StockRequisitionAccess.php) ใช้ทั้งหน้าใบเบิก route บนเว็บ และ API มือถือ
- **ผลกระทบ** ไม่มีใครยืนยันรับแทนผู้ขอเบิกได้ รวมถึงเจ้าของระบบ ใบที่ผู้ขอเบิกเข้าใช้ระบบไม่ได้จะค้างที่ขั้นจัดส่งสินค้าแล้ว
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 203 ข้อ

### 2026-12-29 — การเงินตรวจยอดหักเงินเดือนของใบเบิก (WPF-07)

- **สถานะ** ขึ้น Dev แล้วที่ `d9cd31fb` รัน migration แล้ว สำรองไว้ที่ `/root/backups/dev-pre-d9cd31fb` Production ไม่ได้แตะ
- **กติกาที่เปลี่ยน** เดิมหักเงินเดือนทันทีเมื่อผู้เบิกยืนยันรับ ตอนนี้หักเมื่อครบทั้งการเงินตรวจยอดและผู้เบิกยืนยันรับ ทำขั้นใดก่อนก็ได้ ตาม Draw.io Flow 01 และสเปก WPF-07 ส่วนที่หักไปแล้วไม่เปลี่ยน
- **จุดในโค้ด** [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php) แจ้งการเงินหลังจ่ายของและหลังผู้เบิกยืนยันรับ รอบรับที่ `charge_date` ว่างและมียอดคือรอบที่รอการเงิน ถ้าจ่ายของเพิ่มภายหลัง การเงินต้องตรวจส่วนเพิ่มอีกครั้ง
- **หน้าจอ** หน้าใบเบิกมี[กล่องฝ่ายการเงิน](../../docker-php-server/project/resources/views/stock-requisition/partials/finance-payroll.blade.php) แยกต้นทุนต่อหน่วย (ราคาทุนตอนจ่ายของ) กับราคาที่คิดกับพนักงาน รายการใบเบิกมีตัวกรอง `status=awaiting_finance` เมนูคลังมีป้ายจำนวน และแดชบอร์ดคลังแสดงใบที่รอการเงิน ทุกจุดใช้ `StockRequisition::awaitingFinancePayroll()`
- **สิทธิ์** `StockRequisitionAccess::canVerifyPayroll()` ให้ `verify 3way match`, owner และ super admin ผู้มีสิทธิ์นี้ดูใบเบิกได้ทุกใบ แต่แก้หรือจ่ายของไม่ได้ ผู้ใช้ให้ตัด `manage payroll` ออกจากที่สเปกเขียน เพราะ HR, CEO และ รปภ. มีสิทธิ์นี้ด้วย แจ้งเตือนส่งเฉพาะผู้มี `verify 3way match`
- **ฐานข้อมูล** migration [add_payroll_verified_by](../../docker-php-server/project/database/migrations/2026_12_30_600000_add_payroll_verified_by.php) เพิ่มชื่อผู้ตรวจ ต้องรันก่อนใช้โค้ดนี้
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 202 ข้อ รวมทั้งสองลำดับ การเงินก่อนและผู้เบิกก่อน เทสต์เดิมที่ล็อกกติกาหักทันทีปรับตามกติกาใหม่แล้ว `view:cache` ผ่าน บน Dev เปิดดูคิวและกล่องการเงินด้วยบัญชีการเงินแล้ว มีใบรอตรวจ 7 ใบ ยังไม่ได้กดยืนยันจริงบน Dev
- **ทำต่อ** ฐานข้อมูลอื่นให้รัน migration ไฟล์นี้ด้วย `--path`

### 2026-12-29 — คลัง จัดซื้อ และรับซื้อคืนชุด 6 ข้อ (WPF-01 ถึง WPF-06)

- **สถานะ** ขึ้น Dev แล้วที่ `9090f783` รัน migration และสร้างแอปมือถือใหม่แล้ว สำรองไว้ที่ `/root/backups/dev-pre-9090f783` Production ไม่ได้แตะ
- **บันทึกแล้วส่งได้เลย (WPF-01)** หน้าสร้างและแก้ไขใบขอซื้อ ใบสั่งซื้อ และใบรับของมีปุ่ม "บันทึกแบบร่าง" และปุ่มบันทึกพร้อมส่ง ค่า `submit_action` เป็น `draft`, `submit` หรือ `confirm`
  - ปุ่มส่งใช้สิทธิ์แก้ไขเหมือนปุ่มส่งเดิม คนที่มีแค่สิทธิ์สร้างจะเห็นแค่ปุ่มแบบร่าง
  - PO ฉุกเฉินบันทึกเป็นแบบร่างได้แล้ว เดิมส่งขออนุมัติย้อนหลังทันที
  - ใบรับของที่ไม่ได้เซ็นจะใช้ลายเซ็นในโปรไฟล์ของคนกด ถ้าไม่มีเลย ใบจะเป็นแบบร่างพร้อมข้อความบอก และไม่ใช้ชื่อแทนตามสเปก
- **แจ้งเตือนรับของ (WPF-02)** ทุกครั้งที่ยืนยันรับของ [GoodsReceiptService](../../docker-php-server/project/app/Services/GoodsReceiptService.php) แจ้งหัวหน้าคลังและ CEO ผู้ที่ได้รับแจ้งเปิดดูและพิมพ์ใบรับของได้ แต่แก้ไขหรือยืนยันไม่ได้ หน้ารายละเอียดมีปุ่มดูตัวอย่าง
- **ใบแจ้งหนี้ผู้ขาย (WPF-03)** แนบได้ตอนสร้างหรือแก้ใบรับของ ตอนการเงินตรวจเอกสาร และตอนจัดซื้อส่งฉบับแก้ไข ไฟล์ใหม่แทนไฟล์เดิม เก็บใน disk public ที่ `warehouse/vendor_invoices`
- **ราคารับซื้อคืน (WPF-04)** คลังกรอก `refund_amount` เป็นราคารวมทุกชิ้นเอง ระบบไม่คูณ 50% แล้ว `refund_rate` ของรายการใหม่เป็นค่าว่าง ถ้าผู้อนุมัติเปลี่ยนราคา พนักงานต้องตกลงใหม่ API มือถือไม่ส่ง `refund_rate` แล้ว
- **สร้างใบตรวจนับ (WPF-05)** เลือกสินค้าด้วยช่องติ๊กที่ค้นหาได้ และเลือกทุกคลังได้ ระบบสร้างใบแยกคลังละหนึ่งใบเฉพาะคลังที่มีสินค้า และล็อกรับ–จ่ายของทุกคลังตามเวลาตัดยอด
- **หน้าใบตรวจนับ (WPF-06)** มีตัวกรอง ค้นหา แบ่งหน้า ตารางเลื่อนในกล่อง และเติมสาเหตุพร้อมกันหลายรายการ ก่อนส่งผลนับจะไม่แสดงตัวกรองผลต่าง เพื่อรักษาการนับแบบไม่เห็นยอดระบบ
- **ฐานข้อมูล** migration [add_vendor_invoice_and_free_buyback_price](../../docker-php-server/project/database/migrations/2026_12_30_500000_add_vendor_invoice_and_free_buyback_price.php) เพิ่มคอลัมน์ไฟล์ใบแจ้งหนี้ และให้ `uniform_returns.refund_rate` ว่างได้ ข้อมูลเดิมไม่เปลี่ยน
- **การตรวจสอบ** [WarehouseProcurementFixSpecTest](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseProcurementFixSpecTest.php) ผ่าน 13 ข้อ และเทสต์เดิมใน `tests/Feature/Warehouse` ผ่าน 184 ข้อ โดยแก้เทสต์รับซื้อคืนเดิมให้ส่งราคาเป็นบาท `view:cache` ผ่าน และคำแปลอังกฤษของไฟล์ที่แก้ครบ
- **ทำต่อ** ฐานข้อมูลในเครื่องที่ยังไม่มีคอลัมน์ใหม่ ให้รัน migration ไฟล์นี้ด้วย `--path`

### 2026-12-29 — ปรับสิทธิ์รับซื้อคืนชุดและใบเบิกเก่าบน Dev

- **สถานะ** ผู้ใช้อนุมัติและทำบน Dev แล้วทั้งสองเรื่อง ไม่มีการแก้โค้ด Production ไม่ได้แตะ
- **สิทธิ์** ถอน `approve uniform buyback` จาก super admin, owner, manager, Test - CEO และ Test - CEO2 ตาม Draw.io Flow 03.2 ที่ให้หัวหน้าฝ่ายคลังสินค้าอนุมัติคนเดียว ตอนนี้เหลือ Warehouse Head และ Test - Warehouse Head
- **ใบเบิกเก่า** รัน `warehouse:backfill-requisition-receipts` กับ REQ-2569-00094, 00096, 00100, 00117, 00120 และ 00122 รวม 5,000 บาท ทุกใบเป็น `deducted` วันที่คิดเงิน 2026-12-29
- **การตรวจสอบ** บัญชีหัวหน้าคลังมีสิทธิ์ บัญชีผู้บริหารไม่มีสิทธิ์ และรันคำสั่งแบบ `--dry-run` ซ้ำแล้วไม่พบใบค้าง ยังไม่ได้เปิดดูสลิปเงินเดือน
- **สำรอง** `/root/backups/dev-pre-buyback-backfill` มีตารางสิทธิ์และตารางใบเบิกก่อนแก้
- **ทำต่อ** ก่อนใช้บนระบบอื่น ต้องถอนสิทธิ์จาก Role เดิมเอง เพราะ seeder ไม่ถอนให้

### 2026-12-29 — การตลาด คลัง และแอปมือถือ 13 ข้อ (MWF-01 ถึง MWF-13)

- **สถานะ** แก้โค้ด เว็บ แอปมือถือ คำแปล และเทสต์ครบในสาขา `development` และขึ้น Dev แล้วที่ `55da4a87` รัน migration หนึ่งไฟล์และสร้างแอปมือถือใหม่แล้ว Production ไม่ได้แตะ
- **ลูกค้าและสัญญา**
  - ลูกค้าลงนามแล้ว [ClientAutoProvisionService](../../docker-php-server/project/app/Services/Marketing/ClientAutoProvisionService.php) สร้างบัญชีลูกค้า ข้อมูลลูกค้า และหน้างาน แล้วผูกกับสัญญาและลูกค้าเป้าหมาย ถ้ามีลูกค้าเดิม (รหัส อีเมล หรือชื่อตรงกัน) ใช้ของเดิม อีเมลที่ซ้ำกับบัญชีอื่นจะเว้นว่าง บัญชีใหม่ใช้รหัสผ่านสุ่ม ลูกค้าต้องขอตั้งรหัสเอง
  - บันทึกลงนามต้องแนบไฟล์ PDF, JPG หรือ PNG ไม่เกิน 10 MB เว้นแต่มีไฟล์ที่คนอัปโหลดไว้แล้ว PDF ที่ระบบสร้างเองใช้แทนไม่ได้
  - การตลาดไม่เห็นหมวด "ระบบคลัง" ใน [เมนู](../../docker-php-server/project/resources/views/admin/menu.blade.php) แต่ยังเปิดใบเบิกของตัวเองได้ จึงไม่ได้ถอนสิทธิ์จาก Role
- **ใบเบิกอุปกรณ์**
  - การตลาดกดส่งข้อมูลในหน้าสัญญา ระบบสร้างร่างจากใบสำรวจหนึ่งใบต่อสัญญา ฝ่ายปฏิบัติการตรวจและส่ง โดยเป็นผู้เบิกของใบนั้น ของที่จับคู่กับคลังไม่ได้จะแสดงให้ฝ่ายปฏิบัติการเลือกเอง
  - ลำดับอนุมัติเป็น เจ้าหน้าที่คลัง → หัวหน้าคลัง → ผู้บริหาร แต่ละคนกดได้เฉพาะขั้นของตัวเอง ใน [StockRequisitionAccess](../../docker-php-server/project/app/Services/StockRequisitionAccess.php) และ [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php) เฉพาะเจ้าหน้าที่คลังและหัวหน้าคลังจ่ายของได้
  - วงเงินที่ต้องส่งผู้บริหารตั้งในแท็บ "ตั้งค่าคลัง" ของหน้าตั้งค่า ใส่ 0 คือส่งผู้บริหารทุกใบ ค่าเริ่มต้น 5,000 บาท
  - หน้าสร้างและแก้ไขมีปุ่ม "บันทึกและส่งใบเบิก"
- **ลายเซ็น** ถ้าผู้อนุมัติไม่ได้ตั้งลายเซ็น ระบบใช้ชื่อแทนทั้งใบเบิก ใบเสนอราคา และสัญญา ในหน้าเว็บ หน้าพิมพ์ และ PDF ดู `approval()` ใน [ApproverSignatureService](../../docker-php-server/project/app/Services/Marketing/ApproverSignatureService.php) หมายเหตุอนุมัติไม่บังคับ แต่เหตุผลตอนไม่อนุมัติยังบังคับ
- **ตารางอยู่เหนือลายเซ็น** ย้ายในหน้าใบเบิก ใบรับสินค้า ใบขอซื้อ ใบสั่งซื้อ ประเมินความเสี่ยง ประเมินความพึงพอใจ แผนสายตรวจ และบันทึกสายตรวจ แบบฟอร์มใบลา ใบลาออก และใบลงโทษไม่ได้ย้าย เพราะลายเซ็นอยู่ท้ายแต่ละส่วนของแบบฟอร์ม
- **แอปมือถือ** หน้าเบิกของค้นหาของด้วยชื่อหรือรหัสได้ใน [StockItemPicker](../../Mobile/src/Guard/controller/StockRequisition/StockItemPicker.tsx) ผู้เบิกทั่วไปเห็นแค่มีของหรือของหมด (WH-03) ส่วนยอดคงเหลือเห็นเฉพาะคลัง
- **ฐานข้อมูล** migration [add_requisition_staff_check](../../docker-php-server/project/database/migrations/2026_12_30_400000_add_requisition_staff_check.php) เพิ่มคอลัมน์อย่างเดียว
- **ข้อควรระวัง**
  - ขั้นเจ้าหน้าที่คลังไม่มีใน Draw.io เพิ่มตามข้อกำหนด MWF-04
  - ใบเบิกที่ส่งไว้ก่อนหน้านี้และยังไม่อนุมัติ จะไปรอที่ขั้นเจ้าหน้าที่คลังก่อน
  - Role ที่มีสิทธิ์ `approve stock requisition` นับเป็นขั้นหัวหน้าคลัง ส่วนผู้ที่มีสิทธิ์ `executive approve stock requisition` นับเป็นขั้นผู้บริหารและจ่ายของไม่ได้
- **การตรวจสอบ** เทสต์การตลาด 14 ไฟล์ ใบสำรวจ 2 ไฟล์ Thai PDF และ `tests/Feature/Warehouse` ผ่าน เกณฑ์ใหม่อยู่ใน [MarketingWarehouseFixSpecTest](../../docker-php-server/project/tests/Feature/MarketingWarehouseFixSpecTest.php) คำแปลที่เพิ่มหรือแก้ครบสองภาษา และ build แอปมือถือผ่าน
  - หน้าจอ Dev: ลูกค้าลงนาม สร้างลูกค้า ร่างใบเบิก อนุมัติ 3 ขั้น และจ่ายของ ผ่านครบ ช่องค้นหาของในแอปเปิดได้ หน้าตั้งค่าคลังและหน้าที่ไม่มีบัญชีทดสอบบน Dev ตรวจด้วยการเปิดหน้าในฐานข้อมูลทดสอบ
  - `ListSearchSortTest` ไม่ผ่าน 6 ข้อ เพราะผู้ใช้หมายเลข 1 ในฐานข้อมูลทดสอบเป็น super admin ที่ยังไม่ยืนยันอีเมล (น่าจะเป็นสาเหตุ ยังไม่ได้พิสูจน์) และ `DocumentFileHistoryTest` ไม่ผ่านเพราะฐานข้อมูลทดสอบยังไม่มีตาราง `document_file_versions` ไฟล์ของงานนี้ไม่เกี่ยวกับสองชุดนี้
- **สำรอง** `/root/backups/dev-pre-55da4a87` มีไฟล์เดิมและฐานข้อมูล Dev
- **สิทธิ์ไฟล์แคชบน Dev** มีการรัน artisan ด้วย root เวลา 17:55 ถึง 17:57 น. ทำให้แคชเขียนไม่ได้ 2 ครั้ง คืนเจ้าของ `storage/framework/cache` เป็น `www-data` แล้ว ครั้งต่อไปให้รันด้วย `docker exec -u www-data`
- **ข้อมูลทดสอบบน Dev** สัญญา `CT-QA-MWF-175037` พร้อมลูกค้า ใบสำรวจ ใบเสนอราคา และใบเบิก REQ-2569-00134 (ตัดสต็อก 31 ชิ้น)
- **ทำต่อ** สัญญาที่ลงนามก่อนงานนี้ไม่ได้สร้างลูกค้าย้อนหลัง ถ้าต้องการต้องทำแยก

### 2026-12-29 — ขึ้น Dev งานคลังตามคำตอบเจ้าของผังทั้ง 3 รอบ และแก้ปุ่มขอปิด PO

- **สถานะ** Dev ใช้โค้ดคลังชุด `0c15004f` ถึง `603e36ae` พร้อมส่วนแก้ในรายการนี้แล้ว รัน 3 migration และสร้างแอปมือถือใหม่แล้ว Production ไม่ได้แตะ
- **แก้จากการทดสอบหน้าจอ**
  - ปุ่ม "ขอปิดใบสั่งซื้อที่รับไม่ครบ" กดแล้วไม่มีหน้าต่างสำหรับคลัง เพราะหน้าต่างยังเช็กสิทธิ์อนุมัติ PO ใน [หน้า PO](../../docker-php-server/project/resources/views/purchase-order/show.blade.php) จึงให้ใช้เงื่อนไขเดียวกับปุ่ม
  - ข้อความหลังนับตรงยังบอกว่ารอผู้ตรวจสอบระดับ 2 จึงแก้ใน [StockCountController](../../docker-php-server/project/app/Http/Controllers/StockCountController.php) เป็นจบการตรวจนับ
- **การตั้งค่าบน Dev** `docker-compose.yml` ของ Dev (ไม่อยู่ใน repo) เพิ่มคำสั่ง `warehouse:check-emergency-po` และ `warehouse:remind-stock-count` ในรอบ 07:30 น.
- **ข้อควรระวัง** หลังรัน `view:cache` บน Dev ด้วย root ต้องคืนเจ้าของไฟล์ใน `storage/framework/views` เป็น `www-data` ครั้งนี้ลืมทำ หน้าเว็บจึงขึ้น 500 ช่วงสั้น ๆ เวลาประมาณ 16:49 น. และแก้แล้ว
- **สำรอง** `/root/backups/dev-pre-603e36ae` มีไฟล์เดิม ฐานข้อมูล และไฟล์ก่อนแก้รอบสุดท้าย
- **การตรวจสอบ**
  - หน้าจอ Dev ผ่าน 64/64 ขั้น: หักเงินเดือนตามรอบรับและรายบรรทัด 12, PO ฉุกเฉินและปิด PO ถึงจ่ายเงิน 15, ตรวจนับ 20, ขายคืนผ่านแอปถึงแก้การจ่ายผิด 17
  - `tests/Feature/Warehouse` รันเต็มผ่าน 183/184 ข้อที่ไม่ผ่านคือเทสต์ใหม่ที่ผู้ใช้ทดสอบขาดสิทธิ์เปิดหน้า แก้แล้วรันเฉพาะไฟล์นั้นผ่าน 4/4
- **ยังไม่ได้ทดสอบบนหน้าจอ** แจ้งหัวหน้าเมื่อของเข้า, การรับทราบคืนชุดในแอป, การ์ดตั้งค่าคลังในหน้าตั้งค่าทั่วไป, หัวหน้าเปลี่ยนการคิดเงินตอนอนุมัติ และบัญชี รปภ. ในแอป (ใช้บัญชีสายตรวจแทน)
- **ทำต่อ** รอผู้ใช้ตัดสินใจ 2 เรื่องบน Dev: ถอนสิทธิ์ `approve uniform buyback` จาก Role ที่ไม่ใช่หัวหน้าคลัง และรัน `warehouse:backfill-requisition-receipts` กับใบเบิกเก่า 6 ใบ รวม 5,000 บาท นอกจากนี้ Role `Test - CEO` ถือสิทธิ์ `approve purchase order` จึงกดขั้นหัวหน้าคลังได้ ระบบบังคับเพียงว่าต้องเป็นคนละคนกับขั้นผู้บริหาร

### 2026-12-29 — แก้ยอดหักเงินเดือน 2 จุดหลังตรวจงานคลังรอบที่ 2

- **สถานะ** แก้โค้ดและเทสต์ในเครื่องแล้ว ไม่มี migration เพิ่ม ยังไม่ push และยังไม่ขึ้น Dev
- **เหตุผลและจุดในโค้ด**
  - ใบเก่าสถานะ `deducted` ที่ไม่มี `payroll_period` กลายเป็นหัก 0 บาท ทำให้สลิปเก่าเปลี่ยน จึงกลับไปคิดตามวันที่จ่ายของใน [StockRequisitionPayrollDeductionService](../../docker-php-server/project/app/Services/StockRequisitionPayrollDeductionService.php)
  - ใบที่จ่ายบางส่วน ถ้าคลังตรวจพบว่าพนักงานได้ของมากกว่าที่แจ้ง พนักงานกดยืนยันรับส่วนเพิ่มไม่ได้ จึงให้ `isIssuedStockReceived()` ใน [StockRequisition](../../docker-php-server/project/app/Models/StockRequisition.php) นับจากรอบที่ยืนยันจริงแทน `received_qty`
- **ผลกระทบ** ใบเก่าที่จ่ายบางส่วนและเคยยืนยันรับก่อนมีรอบการรับ จะยืนยันรับได้อีกครั้งเพื่อสร้างรอบ ใบที่คิดเงินจะถูกหักตอนนั้น
- **การตรวจสอบ** `tests/Feature/Warehouse` ผ่าน 184/184 รวมเทสต์ใหม่ 2 ข้อใน [WarehousePayrollReceiptOrderTest](../../docker-php-server/project/tests/Feature/Warehouse/WarehousePayrollReceiptOrderTest.php) ยังไม่ได้ทดสอบหน้าจอ
- **ทำต่อ** รอผู้ใช้สั่ง push และขึ้น Dev

### 2026-12-29 — คลังตามคำตอบเจ้าของผัง รอบที่ 3 (ข้อ 4, 8, 15, 17, 21 + แอปมือถือขายคืนชุด)

- **สถานะ** แก้โค้ด เทสต์ เว็บ แอปมือถือ และคำแปลครบในเครื่อง (สาขา `development`) มี migration [add_warehouse_owner_answers_round3](../../docker-php-server/project/database/migrations/2026_12_30_300000_add_warehouse_owner_answers_round3.php) ยังไม่ขึ้น Dev และยังไม่ขึ้น Production
- **เหตุผล** ปิดครบทุกข้อที่เหลือตามคำตอบเจ้าของผัง 23 ข้อ (รวมครบ 16 ข้อที่ต้องแก้ทั้ง 3 รอบ)
- **จุดในโค้ด**
  - **ข้อ 4 (ปิด PO รับไม่ครบ 3 ขั้น):** ตาราง `purchase_order_close_requests` + [PurchaseOrderCloseRequest](../../docker-php-server/project/app/Models/PurchaseOrderCloseRequest.php) + [PurchaseOrderCloseService](../../docker-php-server/project/app/Services/Warehouse/PurchaseOrderCloseService.php) (คลังขอปิด → หัวหน้าคลัง → ผู้บริหาร, SoD 3 คนไม่ซ้ำ, การเงินขอปิดไม่ได้, ถ้ารับครบระหว่างรอยกเลิกคำขอปิดอัตโนมัติ, อนุมัติแล้วปิด PO และแจ้งการเงิน/ใบเบิก) · routes `purchase-order.close-request.{approve,reject,cancel}` · **หมายเหตุให้ผู้ใช้ตัดสินใจ:** ยังไม่ปรับรายการค่าใช้จ่ายเดิมที่บันทึกเต็มจำนวนตอนอนุมัติ PO
  - **ข้อ 8 (PO ฉุกเฉินแจ้งผู้บริหาร + เตือนเกินกำหนด):** `purchase_orders.emergency_requested_at` / `emergency_overdue_notified_at`, [ProcurementNotifier](../../docker-php-server/project/app/Services/Warehouse/ProcurementNotifier.php) (`emergencyOrderSubmitted`, `emergencyOrderOverdue`), [CheckEmergencyPoCommand](../../docker-php-server/project/app/Console/Commands/CheckEmergencyPoCommand.php) รันทุกวัน 08:00 (ค่าตั้งต้น 3 วัน ตั้งค่าใน General Settings ได้)
  - **ข้อ 15 (พนักงานขายคืนเองเท่านั้น + Mobile App):** ปิดทางคลังสร้างคำขอ/ตกลง/รับทราบแทนใน [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php), [UniformReturnController](../../docker-php-server/project/app/Http/Controllers/UniformReturnController.php), [WarehouseE2eController](../../docker-php-server/project/app/Http/Controllers/WarehouseE2eController.php) และหน้า Blade · เพิ่ม API 7 เส้นใน [Api/UniformReturnController](../../docker-php-server/project/app/Http/Controllers/Api/UniformReturnController.php) (`/api/uniform-return/*`) · เพิ่ม 3 หน้าในแอปมือถือ [UniformReturnHistory](../../Mobile/src/Guard/controller/UniformReturn/UniformReturnHistory.tsx), [UniformReturnForm](../../Mobile/src/Guard/controller/UniformReturn/UniformReturnForm.tsx), [UniformReturnDetail](../../Mobile/src/Guard/controller/UniformReturn/UniformReturnDetail.tsx) พร้อม route `/driver/uniform-return/*` และเมนูใน Guard Home
  - **ข้อ 17 (จ่ายผิดยอด/ผิดคน):** ตาราง `uniform_return_payout_corrections` + [UniformReturnPayoutCorrection](../../docker-php-server/project/app/Models/UniformReturnPayoutCorrection.php) + `UniformReturnService::recordPayoutCorrection()` + route `uniform-return.payout-correction` + ป้าย "ปิดแล้ว (มีการแก้ไขการจ่าย)"
  - **ข้อ 21 (เตือนตรวจนับประจำเดือน):** [WarehousePolicySettings](../../docker-php-server/project/app/Support/WarehousePolicySettings.php) (ค่าตั้งต้นวันที่ 25, เดือนที่มีวันน้อยกว่าเตือนวันสุดท้าย) + [RemindStockCountCommand](../../docker-php-server/project/app/Console/Commands/RemindStockCountCommand.php) รันทุกวัน 08:00 + การ์ดตั้งค่าใน General Settings
- **การตรวจสอบ** รัน `tests/Feature/Warehouse` บน `anupol_test` ผ่าน **182/182 tests** (รวม [WarehouseOwnerAnswersRound3Test](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseOwnerAnswersRound3Test.php) 4 tests ใหม่), `php artisan view:cache` ผ่าน, `Mobile npx tsc --noEmit` ไม่มี error ใหม่ในไฟล์ที่เพิ่ม/แก้ · ยังไม่ได้ deploy และทดสอบหน้าจอบน Dev (รอคำสั่งผู้ใช้)
- **ทำต่อ** รอผู้ใช้ยืนยันก่อน deploy ขึ้น Dev (รวมคำถามแยก 2 ข้อบน Dev: ถอนสิทธิ์ `approve uniform buyback` จาก role อื่นที่ไม่ใช่หัวหน้าคลัง และรัน `warehouse:backfill-requisition-receipts --dry-run`)

### 2026-12-29 — คลังตามคำตอบเจ้าของผัง รอบที่ 2 (เงินเดือน ข้อ 1, 2, 10)

- **สถานะ** แก้โค้ด เทสต์ และเอกสารครบในเครื่อง (สาขา `development`) มี migration [add_requisition_receipt_charges](../../docker-php-server/project/database/migrations/2026_12_30_200000_add_requisition_receipt_charges.php) ยังไม่ขึ้น Dev และยังไม่ขึ้น Production
- **เหตุผล** ปรับการหักเงินเดือนค่าเบิกอุปกรณ์ให้หักทันทีตามรอบที่พนักงานยืนยันรับโดยไม่ต้องรอการเงินกด และรองรับการเลือกคิดเงิน/ไม่คิดเงินทีละรายการในใบเดียวกัน
- **จุดในโค้ด**
  - **ตาราง & โมเดลใหม่:** `stock_requisition_receipts`, `stock_requisition_receipt_items` และ `stock_requisition_items.is_chargeable` (nullable) · [StockRequisitionReceipt](../../docker-php-server/project/app/Models/StockRequisitionReceipt.php), [StockRequisitionReceiptItem](../../docker-php-server/project/app/Models/StockRequisitionReceiptItem.php), [StockRequisition](../../docker-php-server/project/app/Models/StockRequisition.php) (`isLineChargeable()`, `syncBillingFromItems()`, สถานะ `partially_deducted` / `not_charged`)
  - **คำนวณเงินเดือน:** [StockRequisitionPayrollDeductionService](../../docker-php-server/project/app/Services/StockRequisitionPayrollDeductionService.php) คิดยอดจากรอบการรับ (รองรับ `partially_disbursed` และรวมหลายรอบในใบเดียวกันเป็นรายการเดียวในสลิป) พร้อม `resolveChargeDate()` เลื่อนวันจับคู่งวดอัตโนมัติเมื่อออกเงินเดือนแล้ว และกันไม่ให้แก้เงื่อนไขผ่อนเมื่อมีงวดที่ออกเงินเดือนแล้ว คงสูตรเดิมสำหรับใบเก่า `none` และ `deducted + payroll_period`
  - **ขั้นตอนยืนยันรับ & เลือกคิดเงินรายบรรทัด:** [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php) สร้างรอบการรับและหักทันทีใน `confirmReceipt()` และ `reportDiscrepancy()`, กันลดจำนวนต่ำกว่าที่หักไปแล้วใน `confirmDiscrepancyCheck()`, รองรับหัวหน้าคลังปรับ `is_chargeable` รายบรรทัดตอน `headApprove()` พร้อมบันทึกประวัติ · ถอด route `stock-requisition.confirm-payroll` และคิวการเงินส่วนนี้ออกจาก [WarehouseDashboardService](../../docker-php-server/project/app/Services/Warehouse/WarehouseDashboardService.php) · [Api/StockRequisitionController](../../docker-php-server/project/app/Http/Controllers/Api/StockRequisitionController.php) รองรับ `partially_disbursed` ใน `uploadReceived()`/`receive()` และกันใช้ไฟล์แนบรอบเดิมซ้ำ
  - **ใบค้างก่อนเปลี่ยนระบบ:** เพิ่มคำสั่ง `warehouse:backfill-requisition-receipts {--dry-run} {--parent_id=}` ([BackfillRequisitionReceiptsCommand](../../docker-php-server/project/app/Console/Commands/BackfillRequisitionReceiptsCommand.php)) ต้องรัน `--dry-run` บน Dev ให้ผู้ใช้อนุมัติก่อนรันจริง
- **การตรวจสอบ** รัน `tests/Feature/Warehouse` บน `anupol_test` ผ่าน **178/178 tests** (รวม [WarehouseOwnerAnswersRound2Test](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseOwnerAnswersRound2Test.php) 6 tests ใหม่) และ `php artisan view:cache` ผ่าน · อัปเดต [PAYROLL_ANALYSIS.md](../../docker-php-server/project/docs/PAYROLL_ANALYSIS.md) แล้ว · ยังไม่ได้ทดสอบหน้าจอบน Dev
- **ทำต่อ** ดำเนินการรอบที่ 3 (ข้อ 4, 8, 15, 17, 21)

### 2026-12-29 — คลังตามคำตอบเจ้าของผัง รอบที่ 1 (ข้อ 3, 6, 11, 14, 16, 18, 19, 20)

- **สถานะ** แก้โค้ด เทสต์ และคำแปลครบในเครื่อง (สาขา `development`) มี migration [add_warehouse_owner_answers_round1](../../docker-php-server/project/database/migrations/2026_12_30_100000_add_warehouse_owner_answers_round1.php) ยังไม่ขึ้น Dev และยังไม่ขึ้น Production
- **เหตุผล** ปรับกฎการทำงานของระบบคลังตามคำตอบเจ้าของผัง 23 ข้อ รอบที่ 1 (8 ข้อ)
- **จุดในโค้ด**
  - **ข้อ 3 & 14 (จ่ายเมื่อปิด PO + ติ๊กตรวจรายการ):** [FinanceThreeWayMatchService](../../docker-php-server/project/app/Services/Warehouse/FinanceThreeWayMatchService.php) บังคับ `items_checked = true` เมื่อ `matched` (เก็บ `items_checked_by/at` และล้างเมื่อ `on_hold`/`resubmitInvoice`) และบังคับ `purchaseOrder.status === 'closed'` ก่อน `recordAp()` / `confirmPayment()` · [ProcurementNotifier](../../docker-php-server/project/app/Services/Warehouse/ProcurementNotifier.php) เพิ่ม `orderClosedForPayment()` เรียกจาก `GoodsReceiptService::closeFullyReceived()` · [goods-receipt/show.blade.php](../../docker-php-server/project/resources/views/goods-receipt/show.blade.php) แสดงตารางเทียบรายการ + checkbox `items_checked` และซ่อนปุ่มตั้งหนี้/จ่ายพร้อมลิงก์ไป PO เมื่อยังไม่ปิด
  - **ข้อ 6 (เฉพาะหัวหน้าคลังอนุมัติรับซื้อคืน):** ถอด `approve uniform buyback` ออกจากรายการที่แจกให้ `super admin`/`owner`/`manager` ใน [WarehousePermissionSeeder](../../docker-php-server/project/database/seeders/WarehousePermissionSeeder.php) และ [helper.php](../../docker-php-server/project/app/Helper/helper.php) คงไว้เฉพาะ `Warehouse Head` (บน Dev ต้องถามผู้ใช้ก่อนถอนสิทธิ์เดิม)
  - **ข้อ 11 (ของเข้าครบแจ้งหัวหน้าคลัง ใช้ใบเบิกเดิม):** เพิ่ม `StockRequisitionE2eService::notifyReadyToReview()` เรียกท้าย `GoodsReceiptService::confirmReceipt()` พร้อมคอลัมน์กันแจ้งซ้ำ `stock_requisitions.stock_ready_notified_at` (ล้างเมื่อ `clearApprovals()` หรือกลับมาขาดอีก) และป้าย "ของเข้าแล้ว รอพิจารณา" บนหน้าใบเบิกและแดชบอร์ด
  - **ข้อ 16 & 18 (ส่งกลับต้องตรวจตีราคาใหม่ + แนบรูปชุดไม่บังคับ):** [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php) เปลี่ยน `resubmitBuyback()` ให้เฉพาะพนักงานเจ้าของคำขอแก้ `quantity`/`notes`/`photos` (ไม่รับราคา) → กลับเป็น `requested` ให้คลังตรวจและตีราคาใหม่และพนักงานตกลงใหม่ทุกครั้ง; เพิ่ม `uniform_returns.photo_paths` สูงสุด 5 รูป (jpg/jpeg/png/webp <= 5 MB) พร้อมลบไฟล์หาก transaction ล้มเหลว และอัปเดต [WarehouseE2eController](../../docker-php-server/project/app/Http/Controllers/WarehouseE2eController.php), [UniformReturnController](../../docker-php-server/project/app/Http/Controllers/UniformReturnController.php) และหน้า Blade ทั้ง 3 หน้า
  - **ข้อ 19 & 20 (นับตรงจบทันที + หยุดสต็อกเฉพาะสินค้าที่กำลังนับ):** [StockCountService](../../docker-php-server/project/app/Services/StockCountService.php) ให้ `recordCount()` ปิดเป็น `verified` ทันทีเมื่อครบทุกบรรทัดและ `diff_qty === 0` (`verified_by = null`, แจ้งผู้สร้างใบ) และแก้ `approveAdjustment()` ให้ปรับแบบ delta เสมอ (ปฏิเสธถ้าติดลบ) · [StockMovementService](../../docker-php-server/project/app/Services/StockMovementService.php) เปลี่ยนจากล็อกทั้งคลังเป็น `assertItemsNotFrozen()` ล็อกเฉพาะ `stock_item_id` ในใบนับสถานะ `draft`/`recount`/`rejected`
- **การตรวจสอบ** รัน `tests/Feature/Warehouse` บน `anupol_test` ผ่าน **173/173 tests** (รวม [WarehouseOwnerAnswersRound1Test](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseOwnerAnswersRound1Test.php) 7 tests ใหม่) และ `php artisan view:cache` ผ่าน · ยังไม่ได้ทดสอบหน้าจอบน Dev
- **ทำต่อ** ดำเนินการรอบที่ 2 (ข้อ 1, 2, 10 เรื่องเงินเดือน) และรอบที่ 3 (ข้อ 4, 8, 15, 17, 21) แล้วค่อยขออนุมัติขึ้น Dev

### 2026-12-29 — คลังตาม Draw.io ชุดที่สอง: ตรวจของขาด ส่งของทดแทน คืนชุด และคิวงานตามบทบาท

- **สถานะ** แก้แล้วทั้งเว็บและแอป มี migration [add_warehouse_drawio_followup_columns](../../docker-php-server/project/database/migrations/2026_12_29_200000_add_warehouse_drawio_followup_columns.php) ขึ้น Dev เท่านั้น ยังไม่ขึ้น Production
- **เหตุผล** แก้จุดที่ผัง `Flow_E2E_แผนกคลัง_อนุพล.drawio` เขียนไว้ชัดและไม่ต้องรอคำตอบจากเจ้าของผัง
- **Flow 00** คิวใบเบิกในภาพรวมคลังแสดงเฉพาะขั้นที่ผู้ใช้ต้องทำ กับใบของตัวเองที่ยังไม่จบ การเงินเห็นใบที่รอตรวจยอดหักแม้ผู้เบิกยืนยันรับแล้ว คลังเปิดใบขอซื้อจากของขาดหรือรายการเตือนแล้วแจ้งจัดซื้อ (`ProcurementNotifier::requestDrafted`)
- **Flow 01** ผู้เบิกแจ้งของขาดหรือผิดแล้ว คลังต้องตรวจและยืนยันจำนวนก่อนเลือกวิธีแก้ (`stock-requisition.check-discrepancy`) ของทดแทนไม่ตัดสต็อกทันที แต่กลับไปขั้นเตรียมของและต้องเลือกวิธีจัดส่งใหม่ ใบเก่าที่คิดยอดหักตามวันที่จ่ายไปแล้วยังตัดสต็อกทันทีเหมือนเดิมเพื่อไม่ให้คิดหักซ้ำ รปภ. และสายตรวจแก้ใบที่ไม่อนุมัติและส่งใหม่จากแอปได้ พนักงานอื่นแก้บนเว็บ (`POST /api/stock-requisition/{id}/resubmit`) ดู [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php)
- **Flow 03.2** ไม่ผ่านตรวจ ไม่ตกลง หรือไม่อนุมัติ คลังต้องบันทึกคืนชุดและพนักงานรับทราบก่อนปิดคำขอ (`item_return_status` ว่างในใบเก่า) นับไม่ตรงต้องเลือกว่าเปลี่ยนรายการหรือไม่ ถ้าไม่เปลี่ยนให้นับอีกครั้งโดยไม่กลับยอดรับเข้า การเงินเห็นผู้รับเงินกับบัญชีและต้องติ๊กว่าตรวจแล้วก่อนส่งจ่าย ดู [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php)
- **Flow 04** ส่งกลับไปแก้ใบเบิกแล้วคลังรับ–จ่ายได้จนเริ่มนับใหม่ และตัดยอดใหม่ตอนนั้น การพักด้วยเหตุอื่นยังล็อกเหมือนเดิม แจ้งผู้เกี่ยวข้องเมื่อเปิด พัก หรือยกเลิกใบนับ แสดงจำนวนที่ผู้รับยืนยัน และแยกสถานะรอบันทึกบัญชี (`StockCount::statusLabel`)
- **การตรวจสอบ** ชุดคลังผ่าน 166/166 ทดสอบหน้าจอบน Dev เฉพาะขั้นที่เปลี่ยนใน Flow 01, 03.2, 04 คิว Flow 00 และการส่งใบเบิกใหม่ในแอปผ่าน แอปตรวจชนิดข้อมูลแล้วไม่มีข้อผิดพลาดใหม่ในไฟล์ที่แก้
- **ทำต่อ** รอคำตอบเรื่องจังหวะจ่ายผู้ขาย ผู้ทำใบขอซื้อ ผู้อนุมัติรับซื้อคืน การตรวจซ้ำหลังแก้คำขอ และการจบทันทีเมื่อนับตรง แล้วทดสอบทุก Flow ผ่านหน้าจออีกครั้ง

### 2026-12-29 — SYS-01.1 ขั้นที่ ②: สแกนฐานข้อมูลบนสำเนาในเครื่อง + จัดทำใบงานให้เจ้าของตรวจรหัสพนักงาน

- **สถานะ** สแกนเสร็จและจัดทำใบงานแล้ว รอคำตอบจากฝ่ายบุคคล/เจ้าของ ยังไม่แก้โค้ด ยังไม่แตะข้อมูลจริง และไม่มี migration
- **เหตุผล** SYS-01.1 ไม่ผ่านเพราะรหัสพนักงานถูกใช้แทนตัวคนในหลายตารางจนซ้ำและหลุดอ้างอิง การซ่อมต้องแยก "ข้อมูลผิด" (ต้องให้คนตัดสิน) ออกจาก "โครงสร้างผิด" (โค้ดแก้ได้) จึงสแกนบนสำเนาก่อน แล้วส่งเฉพาะรายการที่ต้องตัดสินใจให้ออกมาตอบทีละแถว
- **สิ่งที่ทำ** ฟื้น dump สำเนา (`backups/anupol_dev-20261228-1454.sql.gz`) ลงคอนเทนเนอร์ MariaDB ชั่วคราวในเครื่อง (อ่านอย่างเดียวด้วยบัญชีสุ่มใหม่ ไม่แสดงรหัสผ่าน ไม่ใช้ไฟล์ credential เดิม) รัน `php artisan sys:audit-references --sample=30 --details` แล้ว export ข้อมูลเป็นใบงาน Excel 7 ชีท (คำแนะนำ / ทะเบียนโค้ดซ้ำ / ลาออก 1-code หลายบัญชี / ใบลาโค้ดไม่เสถียร / ใบลา orphan / อื่น orphan / สรุปตัวเลข) คอลัมน์คำตอบทาสีเหลือง — ไฟล์ใบงานมีข้อมูลส่วนบุคคล เก็บไว้ในเครื่องเท่านั้น ห้าม commit หรือส่งขึ้นที่สาธารณะ
- **ผลตรวจจริง** ทะเบียนกลางโค้ดซ้ำ 26 กลุ่ม รวม 205 แถว · เลขเดียวชี้หลายบัญชีในใบลาออก 15 เลข · คนเดียวมีหลายโค้ดในใบลา 12 คน · โค้ดในใบลาที่ไม่พบในทะเบียน 299 โค้ด 761 แถว · ลาออก/วินัย/รับหนี้ orphan อีก 80 โค้ด · แบบประเมินสะอาด (ซ้ำ 0)
- **งานต่อ** เมื่อได้คำตอบครบ: เขียนสคริปต์ซ่อม + รัน dry-run แสดง mapping บนสำเนาเดิม (คอนเทนเนอร์ `sys01-audit-db` ยังตั้งค้างไว้ ใช้ต่อได้) → ให้เจ้าของเห็นชอบ → ขั้น ④ dual-write รหัสรูปแบบ `EMP-#####` ออกอัตโนมัติ unique index แล้วค่อยเปลี่ยนจุดอ่านทั้งหมดไปผูก `user_id` แทนโค้ด → อัปเดต [แผนที่โปรเจกต์](PROJECT_MAP.md) ถ้าเปลี่ยนสูตรอ้างอ้างอิงข้ามโมดูล

### 2026-12-29 — แก้ทางเข้าเมนูและการบันทึกรายการกลาง (SYS-03, SYS-04, SYS-05, SYS-17)

- **สถานะ** แก้โค้ดและเพิ่มเทสต์แล้ว commit บน branch `feature/core-system` ยังไม่ deploy และยังไม่ทดสอบผ่านเบราว์เซอร์ ไม่มี migration
- **เหตุผลและสิ่งที่เปลี่ยน**
  - เพิ่มเมนู "จัดการรายการที่ถูกยกเลิก" ใน [menu.blade.php](../../docker-php-server/project/resources/views/admin/menu.blade.php) เดิมต้องพิมพ์ URL เอง เมนูใช้ `VoidManageController::canOpen()` ซึ่งเป็นเงื่อนไขเดียวกับการเปิดหน้า
  - ผู้รับมอบสิทธิ์อนุมัติเห็นเมนูกล่องรออนุมัติระหว่างที่การมอบหมายมีผล แม้ไม่มีสิทธิ์อนุมัติเดิม โดยใช้ [ApprovalDelegate::hasActiveFor()](../../docker-php-server/project/app/Models/ApprovalDelegate.php)
  - ลบทุกแถวของวันหยุดหรือรายการกลางแล้วบันทึกได้จริง เพราะ [ฟอร์มตั้งค่าทั่วไป](../../docker-php-server/project/resources/views/general-settings/index.blade.php) ส่งค่าว่างของแต่ละการ์ดไปด้วย
  - แถวของรายการกลางที่ถูกตัดออกมีข้อความแจ้งชื่อการ์ด จำนวน และเงื่อนไข ใน [GeneralSettingsController](../../docker-php-server/project/app/Http/Controllers/GeneralSettingsController.php)
- **ผลกระทบ** หมวด "จัดการธุรกิจ" แสดงให้ผู้ที่มีเพียงสิทธิ์อนุมัติ สิทธิ์ลบ หรือได้รับมอบหมายด้วย สิทธิ์เข้าหน้าและกฎการตัดแถวไม่เปลี่ยน ช่องที่ไม่ได้ส่งมาในคำขอยังคงค่าเดิม
- **การตรวจสอบ** เทสต์ใหม่ 13 ข้อผ่าน ([เมนู](../../docker-php-server/project/tests/Feature/SidebarMenuAccessTest.php), [การบันทึก](../../docker-php-server/project/tests/Feature/GeneralSettingsCatalogSaveTest.php)) รันทั้งชุดยกเว้น `tests/Feature/Auth` 419 ข้อ ไม่ผ่าน 8 ข้อในชุดคลังสินค้าและการตลาด ซึ่งไม่ผ่านข้อเดียวกันบน `9384c35` เพราะฐานทดสอบขาดข้อมูลตั้งต้น และข้าม 63 ข้อ
- **งานต่อ** deploy ขึ้น Dev แล้วทดสอบ VOID-01, APV-20, SET-12, SET-23 และ SET-45 ใน เอกสาร test case (`Core-System-Test-Cases.xlsx`)

### 2026-12-29 — เอกสาร test case ระบบหลัก (SYS) แบบไล่ตามเมนูจริง

- **สถานะ** สร้างเอกสารแล้ว ทุกข้อเป็น "ยังไม่ทดสอบ" ยังไม่ได้ทดสอบบนหน้าจอจริง
- **เหตุผลและสิ่งที่เปลี่ยน** ใช้ยืนยันว่าทดสอบทุกหน้าจอของระบบหลักแล้ว โดยไล่ตามเมนูและใส่เลข SYS เป็นข้อมูลอ้างอิง ดู `Core-System-Test-Cases.xlsx` มี 199 ข้อใน 11 กลุ่ม และงานหลังบ้านที่ไม่มีเมนูอีก 9 ข้อ
- **ผลกระทบ** เพิ่มเฉพาะเอกสาร ไม่เปลี่ยนโค้ด ไม่รวมขั้นตอนงานเฉพาะของการตลาด คลังสินค้า และ HR
- **การตรวจสอบ** รหัสไม่ซ้ำ ช่องที่ต้องมีข้อมูลครบ และทุก URL มีใน route ผลที่คาดหวังเขียนจากโค้ดที่ commit `9384c35`
- **งานต่อ** ทดสอบบน Dev และแนบรูป เริ่มจาก 4 จุดในชีต "วิธีใช้" ซึ่งแก้โค้ดแล้วในรายการด้านบน

### 2026-12-29 — SYS-17.5 (ต่อ): "ประเภทสถานที่สำรวจ" และ "แหล่งที่มาลูกค้า" เป็น catalog กลาง — ทำโดย subagent, ตรวจซ้ำโดยหลักแล้ว

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` — เพิ่ม `general_settings.place_types`, `general_settings.lead_channels`)
- **เหตุผล** ต่อจาก 3 catalog แรก — สองรายการนี้ยัง hardcode: `WebsiteQuoteRequest::PLACE_TYPES` (ฟอร์ม website quote / แบบสำรวจ / client picker) และ `MarketingPipelineController::CHANNEL_LABELS_TH` (ตัวกรอง+ฟอร์ม follow-up+การแสดงผลของ pipeline)
- **จุดในโค้ด** [PlaceTypeCatalog](../../docker-php-server/project/app/Support/PlaceTypeCatalog.php) แบบ list of strings เหมือน work_days (ค่าไทยตรง ๆ ตัดว่าง/ซ้ำ/เกิน 60 สูงสุด 15) — จุดพิเศษ: เติม "อื่นๆ" sentinel กลับเสมอแม้ผู้ดูแลลบ เพราะสามฟอร์มใช้ค่านี้เป็นตัวเปิดช่องกรอกเอง · [LeadChannelCatalog](../../docker-php-server/project/app/Support/LeadChannelCatalog.php) แบบ value/label (value a-z0-9_- 2–30, สูงสุด 20, default = 8 ช่องทางเดิม) — `label()` ถอยลำดับ catalog → ชื่อไทย legacy → ค่าดิบ ทำให้ lead เก่าที่ช่องทางถูกถอดยังแสดงได้ แต่ dropdown/ตัวกรองไม่เอาค่าที่ลบกลับเข้ามาปน (จงใจ) · จุดแสดงผล 5 แห่ง (pipeline index/show ×3, clients index, ClientController) เปลี่ยนเป็น `label()`; `thaiChannelOptions()` ใช้ catalog; สอง constant เดิมทำ @deprecated เก็บไว้เป็นเอกสาร · การ์ดใหม่ 2 ใบใน general-settings (`place_types_rows` textlist / `lead_channels_rows` value+label) + blacklist `$catalogKeys`
- **การตรวจสอบ** [PlaceTypeLeadChannelCatalogTest](../../docker-php-server/project/tests/Feature/PlaceTypeLeadChannelCatalogTest.php) 12 เทสต์ 38 assertions ผ่าน (default ตรงของเดิม, บันทึก/ล้างจากหน้าจอ, แถวเสียถูกข้าม, POST JSON ตรงถูกบล็อก, "อื่นๆ" มีเสมอ, ฟอร์ม render ค่าใหม่, label fallback, cap) · regression `(Pipeline|SiteSurvey|WorkScheduleCatalog|AccountTypeCatalog|GeneralSettings|HolidayPayTest)` 30 เคสผ่านหมด · agent พิสูจน์ baseline ชุดใหญ่ `(Pipeline|SiteSurvey|Marketing|...)` 105 เคส: ล้ม 3 = ชื่อเดิมกับก่อนแก้ (stash เทียบแล้ว) · `php -l`, `migrate`, `view:cache`, สแกนอักษรแปลกผ่านหมด
- **ทำต่อ** ลิสต์ hardcode ที่เหลือของ 17.5: deal stage (ผูก workflow หลายจุด — ต้องออกแบบก่อน) และ requisition purposes/delivery (ทีมอีกสายแก้ไฟล์คลังต่อเนื่อง — รอของนิ่ง); หลัง deploy ให้เจ้าของตั้งรายการจริงบน Dev แล้วลองฟอร์มสำรวจ/ตัวกรอง pipeline ด้วยมือ

### 2026-12-29 — SYS-05.7 ค่าจ้างเมื่อทำงานในวันหยุด (ค่าแนะนำบนสลิป + ตัวคูณตั้งได้) — ทำโดย subagent, ตรวจซ้ำโดยหลักแล้ว

- **สถานะ** เสร็จบน branch `development` commit พร้อม push — เฉพาะเว็บ; ป้ายในแอปมือถือเป็นอีก repo ยังไม่ทำ (deploy ต้องรัน `php artisan migrate` — เพิ่ม `general_settings.holiday_pay_rules`)
- **เหตุผล** เจ้าของงานสรุปสูตรเมื่อ 29 ธ.ค.: ใช้ตามกฎหมายคุ้มครองแรงงานเป็นค่า default แต่**ตั้งตัวคูณเองได้ต่อบริษัท** และให้ระบบ**เสนอค่า**ลงช่องวันนักขัตฤกษ์ของสลิปโดยยังแก้ไข/ล้างก่อนอนุมัติได้ (เดิมมีแค่ช่องกรอกมือ `pay_rolls.slip_holiday_pay` ที่ต้องนั่งคำนวณเอง)
- **กติกาเงิน (ตรวจหลักฐานจากโค้ดจริง)**: วันหยุดที่ทำงาน**ถูกนับอยู่ในฐานค่าจ้างของงวดแล้ว** — ฝั่งยาม `SalaryData()` คิดจาก attendance ทุกแถวในช่วงงวด ฝั่งพนักงานคิดจากนาทีลงเวลาทุกแถว ไม่มีข้อยกเว้นวันหยุด → ช่องนี้จึงเป็น**ส่วนเพิ่ม** = วัน × ค่าจ้างรายวัน × (ตัวคูณ − 1) เช่น default 2 = จ่ายเพิ่มอีก 1 เท่า รวมเป็น 2 เท่าตามกฎหมาย ค่าจ้างรายวันใช้ฐานเดียวกับที่สลิปใช้อยู่ (ยาม = PayPerDay, พนักงาน = PayPerHour × 8 ชม.) ไม่มีการ lookup ใหม่
- **จุดในโค้ด** [HolidayPayRules](../../docker-php-server/project/app/Support/HolidayPayRules.php) ตัวคูณ 3 ค่า (รายวัน 2 / OT วันหยุด 3 / พนักงานประจำ 2) clamp 0–10 ว่าง/พัง=default · [HolidayWorkCounter](../../docker-php-server/project/app/Support/HolidayWorkCounter.php) นับวันทำงานวันหยุดรายคนต่องวด (วันหยุด tenant + มี assignment/หลักฐานลงเวลา + ไม่เป็นวันหยุดตาม HolidayPolicy + ตัดวันลาอนุมัติเต็มวัน — ข้อจำกัด documented ในคลาส) · [HolidayPaySuggestion](../../docker-php-server/project/app/Services/HolidayPaySuggestion.php) `applyIfEmpty()` เติมเฉพาะสลิป creation ใหม่ที่ช่องยัง 0 ไม่ทับค่าที่บันทึก · ผูกที่ [GuardPayrollGenerationService](../../docker-php-server/project/app/Services/GuardPayrollGenerationService.php) + [UserPayrollService](../../docker-php-server/project/app/Services/UserPayrollService.php) ก่อนคิดยอดสุทธิ · การ์ด "ค่าจ้างทำงานวันหยุด" ใน general-settings (handler + blacklisted `$catalogKeys`) · หน้าแก้สลิปทั้งสองแบบแสดงคำใบ้ "ทำงาน x วันหยุด (แนะนำ ฿Y)" คำนวณตอน GET ไม่เขียน DB
- **การตรวจสอบ** [HolidayPayTest](../../docker-php-server/project/tests/Feature/HolidayPayTest.php) 6 เทสต์ (default/clamp, บันทึก+ล้างจากหน้าจอ, POST JSON ตรงถูกบล็อก, ตัวนับนับเฉพาะวันหยุดที่ทำงานจริงตัดวันลา, pre-fill เฉพาะช่องว่างไม่ทับ, hint) · รันซ้ำโดยหลัก: ชุดใหม่+catalog ข้างเคียง 27 เคสผ่าน, regression `(Payroll|PayRoll|Slip|UserPayroll|GeneralSettings)` 13 เคสผ่าน · `php -l` + `migrate` + `view:cache` + สแกนอักษรแปลกผ่านหมด
- **ทำต่อ** ปุ่ม HR เดิม "ใช้ค่าวันหยุดจากวันทำงาน" จะถูก disable บ่อยขึ้นเพราะสลิปใหม่มีค่าเติมแล้ว — ตัดสินใจตอน QA ว่าจะเก็บปุ่มไว้ทับค่าอัตโนมัติหรือไม่; `monthly_multiplier` ยังไม่ได้ใช้ (รอสูตรเงินเดือนรายเดือน); ป้ายค่าจ้างวันหยุดในแอปมือถือ (repo แยก); ตั้งตัวคูณจริง + ทดสอบกับข้อมูลจริงบน Dev หลัง deploy
### 2026-12-29 — คลังตาม Draw.io ฉบับปัจจุบัน: แก้ขั้นตอนที่ผังระบุชัดใน Flow 01, 02, 03.2 และ 04

- **สถานะ** แก้แล้วทั้งเว็บและแอป ขึ้น Dev แล้ว มี migration [add_warehouse_drawio_gap_columns](../../docker-php-server/project/database/migrations/2026_12_29_190000_add_warehouse_drawio_gap_columns.php) ยังไม่ขึ้น Production ส่วนจุดที่ผังไม่ชัดหรือขัดกันรอคำตอบจากเจ้าของผัง
- **เหตุผล** ผังที่ใช้จริงคือ `Flow_E2E_แผนกคลัง_อนุพล.drawio` เทียบทีละกล่องแล้วยังต่างหลายจุด งานนี้แก้เฉพาะจุดที่ผังเขียนไว้ชัด จึงยังไม่ใช่การยืนยันว่าตรงผังทั้งหมด
- **Flow 01** ใบเบิกเปิดหน่วยงานใหม่จากการตลาดและ Excel ไม่คิดเงินผู้ส่ง ก่อนจ่ายต้องเลือกช่องทางจัดส่ง ผู้ขอและผู้จัดทำจ่ายของใบตนเองไม่ได้ ขั้นผู้บริหารให้ผู้บริหารเท่านั้นกดไม่อนุมัติ แจ้งของขาดแล้วเตือนทั้งคลัง ผลแจ้งกลับบอกรายการและจำนวน ถ้าการเงินเคยตรวจหักเงินเดือนไว้ต้องตรวจใหม่ จุดหลักคือ [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php) ซึ่งรับการแจ้งเตือนสต็อกต่ำมาจาก controller เพื่อให้เว็บและแอปเตือนเหมือนกัน
- **Flow 02** ใบขอซื้อต้องมีเหตุผลในการจัดซื้อ ของไม่ผ่านตรวจต้องมีเหตุผล ใบรับของติดตามของค้างส่งและของไม่ผ่านจนรับครบ คลังเปิดใบรับของทดแทนได้ ใบที่พักจ่ายต้องให้จัดซื้อส่งใบแจ้งหนี้ใหม่ก่อน การเงินจึงตรวจซ้ำได้ ดู [GoodsReceiptService](../../docker-php-server/project/app/Services/GoodsReceiptService.php) และ [FinanceThreeWayMatchService](../../docker-php-server/project/app/Services/Warehouse/FinanceThreeWayMatchService.php)
- **Flow 03.2** คำขอที่ข้อมูลไม่ครบถูกส่งกลับก่อนถึงผู้อนุมัติ ผู้แก้ราคาอนุมัติใบเดียวกันไม่ได้ ก่อนรับเข้าต้องบันทึกจำนวนที่นับได้และสภาพ การจ่ายมีสถานะ "รอยืนยันผลการจ่าย" และ "จ่ายไม่สำเร็จ" ดู [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php)
- **Flow 04** ใบตรวจนับมีเวลาตัดยอด และเริ่มระงับรับ–จ่ายตั้งแต่เวลานั้น เมื่อพบผลต่างคลังต้องแจ้งสาเหตุและจำนวนที่ขอปรับก่อนหัวหน้าคลังตรวจ ผู้สร้างใบตรวจขั้นที่ 2 ไม่ได้ ผู้อนุมัติกดไม่อนุมัติแล้วกลับไปนับใหม่ ถ้าใบเบิกผิดให้ผูกใบเบิกแล้วส่งกลับงานเบิก–จ่าย แก้แล้วต้องนับใหม่ ดู [StockCountService](../../docker-php-server/project/app/Services/StockCountService.php)
- **การตรวจสอบ** ชุดคลังผ่าน 158/158 การตลาด V24 2/2 ลายเซ็นการเงิน 10/10 เอกสารพิมพ์ 5/5 และลิงก์แดชบอร์ด 2/2 ชุดสิทธิ์การตลาด 18 ข้อและ E2E การตลาด 1 ข้อถูกข้ามเพราะฐานทดสอบไม่มีบัญชีที่ต้องใช้ แอปตรวจชนิดข้อมูลแล้วไม่พบข้อผิดพลาดในไฟล์ที่แก้ ลองหน้าจอที่เปลี่ยนบน Dev ด้วยบัญชีทดสอบแล้วทำงานครบ รวมหน้าจ่ายของในแอป ส่วนการส่งงานใบเบิกผิดกลับแบบผูกเลขใบเบิกจริง ใบรับของทดแทน และใบเบิกหน่วยงานใหม่จากการตลาด ตรวจด้วยเทสต์อัตโนมัติเท่านั้น ยังไม่ได้ทดสอบบนโทรศัพท์จริง
- **ทำต่อ** เมื่อได้คำตอบจากเจ้าของผัง ให้แก้จุดที่รอ แล้วทดสอบทุก Flow ผ่านหน้าจออีกครั้ง ใบเบิกเปิดหน่วยงานใหม่ที่สร้างก่อนรุ่นนี้ยังมีประเภทการคิดเงินเดิม ต้องให้เจ้าของงานตัดสินใจก่อนแก้ข้อมูล

### 2026-12-29 — คลัง Flow 02 ตาม Draw.io: คนทำใบรับของยืนยันรับเองได้

- **สถานะ** แก้แล้ว ไม่มี migration ยังไม่ขึ้น Production
- **เหตุผล** Draw.io ให้คลังทำใบตรวจรับ ตรวจของ และบันทึกเข้าสต็อกต่อกันในช่องเดียว กฎที่กันผู้จัดทำทำให้คลังที่มีคนเดียวรับของไม่ได้ เจ้าของงานเลือกยึด Draw.io
- **กฎ** ถอนการตรวจผู้จัดทำใน `confirm()` ของ [GoodsReceiptController](../../docker-php-server/project/app/Http/Controllers/GoodsReceiptController.php) ขั้นนี้เป็นการบันทึกผลตรวจ ไม่ใช่การอนุมัติ ยังต้องมีสิทธิ์ `edit goods receipt` และลายเซ็นผู้รับ ส่วนการห้ามอนุมัติเอกสารของตนเอง (WH-08) ในใบเบิก ใบขอซื้อ ใบสั่งซื้อ รับซื้อคืน และตรวจนับยังอยู่ครบ
- **การตรวจสอบ** ชุดคลังผ่าน 146/146 เพิ่มเทสต์รับของคนเดียว และแก้ `test_h4…` กับ `test_l3_l4…` ซึ่งล้มเพราะข้อมูลค้างในฐานทดสอบและคำในเมนู ไม่ใช่เพราะระบบ
### 2026-12-29 — SYS-02.8 บังคับ 2FA ตามตำแหน่ง (tenant ตั้งเอง) — ทำโดย subagent, ตรวจซ้ำโดยหลักแล้ว

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` — เพิ่ม `general_settings.twofa_required_roles`)
- **เหตุผล** ระบบเดิมให้พนักงานเปิด 2FA เองได้อย่างเดียว บริษัทกำหนดไม่ได้ว่าตำแหน่งใดต้องเปิดก่อนใช้งาน — TOR ต้องการบังคับตามตำแหน่ง และเจ้าของงานสั่งให้ทำล่วงหน้าไว้เลย จะได้เปิดใช้จากการตั้งค่าเมื่อบริษัทสรุปรายชื่อตำแหน่ง (ไม่ต้องแก้โค้ดเพิ่ม)
- **จุดในโค้ด** [TwoFaPolicy](../../docker-php-server/project/app/Support/TwoFaPolicy.php) เก็บรายชื่อ role เป็น JSON array ใน `general_settings.twofa_required_roles` — ว่าง/พัง/ยังไม่ตั้ง = ไม่บังคับใคร (คงพฤติกรรมเดิม 2FA สมัครใจ) · [Verify2FA](../../docker-php-server/project/app/Http/Middleware/Verify2FA.php) ผู้ใช้ที่ยังไม่มี `twofa_secret` และถือ role ถูกบังคับ จะถูกพาไปหน้าตั้งค่าพร้อมข้อความแจ้ง — เว้น path `settings`, `settings/*`, `logout`, `login/otp` กัน redirect วน · การ์ด "ความปลอดภัย: ตำแหน่งที่ต้องบังคับ 2FA" ใน general-settings เป็น checkbox ของ role บริษัท (roles.parent_id = tenant หรือ 0) + hidden empty value เพื่อให้ล้างทั้งหมดได้ · handler รับเฉพาะ array (POST JSON ตรงถูก blacklist `$catalogKeys`) · หน้า settings เปิดแท็บ 2FA ให้ผู้ที่ถูกบังคับแม้ไม่มีสิทธิ์ `manage 2FA settings` (ไม่งั้นถูกเด้งมาตั้งค่ายังไงก็ปิด loop ไม่ได้) — route `setting.index`/`setting.twofa.enable` ไม่มี permission gate เดิม ตรวจแล้วว่าผู้ใช้ทั่วไปเข้าได้
- **การตรวจสอบ** [TwoFaRequiredRoleTest](../../docker-php-server/project/tests/Feature/TwoFaRequiredRoleTest.php) 8 เทสต์ผ่าน (default ไม่บังคับ, บันทึก/ล้างจากหน้าจอ, role ถูกบังคับ→redirect ไปตั้งค่า, เข้าหน้า enroll ได้, มี secret แล้ว→ไป OTP เหมือนเดิม, ล้าง=ไม่บังคับ, POST JSON ตรงถูกบล็อก, JSON พังไม่ทำให้หน้าพัง) · regression `(TwoFa|OTP|Setting|GeneralSettings|ListSearchSort|FormReference|AccountTypeCatalog|PaymentMethodCatalog|WorkScheduleCatalog|LineAlertSeverity)` 48 เคสผ่านหมด (รันซ้ำโดยหลัก independently) · `php -l` + `migrate` + `view:cache` ผ่าน · สแกนอักษรแปลกไม่พบ
- **ทำต่อ** พิจารณาขยาย enforcement ไปฝั่ง API มือถือ (Verify2FA ผูกกลุ่ม web เท่านั้น), ตอนบริษัทส่งรายชื่อตำแหน่งจริง: เปิดหน้า general-settings ติ๊ก + ทดสอบ login ด้วยบัญชีนั้นบน Dev, แจ้งนโยบาย 2FA ทุกแผนกก่อนเปิดจริง

### 2026-12-29 — SYS-17 ต่อ 2: "วัน-เวลาทำงาน" ใบเสนอราคา/สัญญาจ้าง เป็น catalog กลาง (list of strings)

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` — เพิ่ม `general_settings.work_days`, `general_settings.work_hours`)
- **เหตุผล** ต่อจากชิ้นวิธีชำระเงิน — รายการวัน/เวลาทำงานที่ hardcode ใน helper ถูกใช้ทั้งใบเสนอราคาและสัญญาจ้าง จึงย้ายขึ้นมาแก้ไขเองได้
- **จุดในโค้ด** [WorkScheduleCatalog](../../docker-php-server/project/app/Support/WorkScheduleCatalog.php) ต่างจาก catalog อื่นเพราะเก็บเป็น **JSON list of strings** (ค่าที่เลือกถูกเขียนลงเอกสารเป็นตัวอักษรตรง ๆ ไม่มี slug → ไม่ต้อง migrate ข้อมูลเก่า และเอกสารเก่ายังแสดงค่าเดิมได้) — default = ค่าเดิมทั้งชุด, `__other__` (ตัวเลือกกรอกเอง) ระบบเติมให้อัตโนมัติ, ตัดซ้ำ/ว่าง/ยาวเกิน 60, สูงสุด 15 รายการ · `quotationWorkingDayOptions()`/`quotationWorkingHoursOptions()` ใน [helper.php](../../docker-php-server/project/app/Helper/helper.php) อ่านจาก catalog แล้ว ทุกหน้าจอ (create/edit ใบเสนอราคา + ฟอร์มสัญญาจ้าง) ใช้ค่าใหม่ทันทีโดยไม่ต้องแก้ controller · การ์ด "วัน-เวลาทำงานตั้งเอง" ใน general-settings ใช้ handler `work_days_rows`/`work_hours_rows` + blacklisted และขยาย JS `data-row-template` ให้รองรับประเภท textlist (ปุ่มเพิ่มแถวไม่ต้อง hardcode name อีกต่อไป)
- **การตรวจสอบ** [WorkScheduleCatalogTest](../../docker-php-server/project/tests/Feature/WorkScheduleCatalogTest.php) 6 เทสต์ผ่าน (default, แก้จากหน้าจอแล้วฟอร์มตาม+ล้างของเสีย, ล้าง=คืน default, JSON พังไม่ทำให้หน้าพัง, POST ตรงถูกบล็อก, cap 15) · ชุด regression `(Quotation|Contract|ThaiPdf|FormReference|PaymentMethodCatalog|WorkScheduleCatalog|ListSearchSort)` 39 เคสผ่านหมด · `php -l` + `view:cache` ผ่าน
- **ทำต่อ** ชิ้นที่เหลือตามผลสำรวจ: purposes/delivery ของใบขอเบิกอุปกรณ์ (ระวัง — ทีมอีกสายกำลังทำ Flow 01 ที่ไฟล์เดียวกัน ให้อัปเดต branch ก่อนลงมือ), deal stage/lead channel การตลาด, place types หน้าสำรวจ

### 2026-12-29 — SYS-17 ต่อ: ย้าย "วิธีชำระเงิน" จาก hardcode เป็น catalog กลาง (ชิ้นแรกของสายคลัง/การตลาด)

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` — เพิ่มคอลัมน์ `general_settings.payment_methods`)
- **เหตุผล** ข้อ 17.5 ของ TOR ยังค้าง catalog ของงานคลัง/การตลาดที่ hardcode อยู่ ผลสำรวจรายการที่ย้ายได้: วิธีชำระเงิน, จุดประสงค์/วิธีรับของใบขอเบิกอุปกรณ์, แหล่งที่มาจากตลาด/ขั้นตอนการขาย, ประเภทสถานที่สำรวจ, วัน-เวลาทำงานใบเสนอราคา — รอบนี้เริ่มชิ้นที่ใช้บ่อยสุดคือวิธีชำระเงินของใบแจ้งหนี้ (เดิม hardcode 4 ค่าภาษาอังกฤษใน `Invoice::$paymentMethod`)
- **จุดในโค้ด** [PaymentMethodCatalog](../../docker-php-server/project/app/Support/PaymentMethodCatalog.php) ตามสูตร AccountTypeCatalog ทุกอย่าง (default 4 วิธี bank/cash/upi/cheque ป้ายไทย, สูงสุด 20 แถว) แต่มีเพิ่มเติม: ค่า gateway (`Bank Transfer/Stripe/Paypal/Flutterwave/Paystack`) ที่โค้ดช่องทางออนไลน์เขียนลง `payment_type` เอง **รับได้และแสดงได้เสมอ** แม้ tenant ตั้งรายการใหม่ (`acceptedValues()` + `displayLabel()`) · การ์ด "วิธีชำระเงิน" ใน general-settings + handler `payment_methods_rows` + เพิ่มใน blacklisted `$catalogKeys` · ฟอร์มชำระเงินใบแจ้งหนี้: dropdown ใช้ catalog, validate `in:` catalog+gateway, ตารางประวัติในหน้าใบแจ้งหนี้แสดงผ่าน `displayLabel` (แก้จุดเดิมที่หา key ตรง ๆ แล้ว fatal ถ้าค่าไม่อยู่ใน array) · โมดูลอื่น (withdraw/reserve) ตรวจแล้วไม่ได้ใช้ dropdown นี้
- **การตรวจสอบ** [PaymentMethodCatalogTest](../../docker-php-server/project/tests/Feature/PaymentMethodCatalogTest.php) 7 เทสต์ผ่าน (default, แก้จากหน้าจอแล้วฟอร์มตาม, รับค่า catalog+gateway, ปฏิเสธค่าที่ไม่อยู่ในรายการ, ของเก่ายังแสดงได้, ล้าง=คืน default, POST JSON ตรงถูกบล็อก); `php -l` ครบทุกไฟล์ที่แก้; ชุด regression เอกสารการเงินคง baseline เดิม (ล้ม 3 รายการ = ของเดิมก่อนแก้ ไม่ใช่ถอยหลัง)
- **ทำต่อ** catalog ชิ้นถัดไปตามผลสำรวจ: purposes/delivery methods ของใบขอเบิกอุปกรณ์, deal stage/lead channel การตลาด, place types หน้าสำรวจ, working day/hours ใบเสนอราคา (ใช้สูตรเดียวกันหมด); **บั๊กเดิมที่เจอระหว่างเทสต์**: `invoicePaymentStore` ตรวจ `max:` ด้วยยอดที่ผ่าน `number_format` แล้ว ทำให้เลขมีจุลภาค — rule พังกลางตัวเลข เหลือ max เท่าหลักแรก (ใบหนี้ 900 → max กลายเป็น 9) ยังไม่ได้แก้ เพราะต้องดูผลกระทบต่อฟอร์มที่ใช้อยู่จริงบน Dev — ยังหาทางที่ปลอดภัยได้ตอน QA

### 2026-12-29 — คลัง Flow 01 ตาม Draw.io: เหตุผลอนุมัติ ลายเซ็นในแอป และใบส่งมอบ

- **สถานะ** แก้แล้ว ขึ้น Dev พร้อม commit นี้ทั้งเว็บและแอป มี migration [add_approval_notes_to_stock_requisitions](../../docker-php-server/project/database/migrations/2026_12_29_150000_add_approval_notes_to_stock_requisitions.php) ยังไม่ขึ้น Production
- **เหตุผล** Draw.io ให้หัวหน้าคลังบันทึกเหตุผลและลายเซ็นอิเล็กทรอนิกส์ และให้มีใบส่งมอบที่แนบใบเบิกซึ่งมีลายเซ็นผู้อนุมัติ ระบบเดิมไม่มีช่องเหตุผล ไม่มีใบส่งมอบ และแอปอนุมัติด้วยไฟล์แนบ
- **อนุมัติ** หัวหน้าคลังต้องกรอกเหตุผลและเซ็น ทั้ง[เว็บ](../../docker-php-server/project/app/Http/Controllers/WarehouseE2eController.php)และแอป ผู้บริหารกรอกเหตุผลหรือไม่ก็ได้ เก็บใน `head_approval_note` และ `executive_approval_note` ซึ่งถูกล้างพร้อมผลอนุมัติเมื่อแก้ใบ
- **แอป** [หน้าอนุมัติ](../../Mobile/src/Employee/controller/StockRequisition/StockRequisitionDetail.tsx)วาดลายเซ็นแล้วส่ง `POST /api/stock-requisition/manager/{id}/approve` ส่วน `upload-signed` เดิมชี้มาที่เดียวกัน แอปรุ่นเก่าที่ค้างในแคชจึงได้ข้อความให้เซ็นแทน ใบเก่าที่อนุมัติด้วยไฟล์แนบมีหมายเหตุในหน้าพิมพ์
- **ใบส่งมอบ** `stock-requisition/{id}/delivery-note` ใช้ได้หลังอนุมัติ พิมพ์[ใบส่งมอบ](../../docker-php-server/project/resources/views/stock-requisition/partials/delivery-note-sheet.blade.php)ต่อด้วยใบเบิก จำนวนที่ส่งมอบคือยอดจ่ายสะสม และเว้นว่างก่อนจ่าย
- **เอกสารการเงิน** ถอนข้อบังคับ CEO เซ็นก่อนอนุมัติที่เพิ่มในรายการก่อนหน้า เพราะไม่มีใน Draw.io กฎผู้เซ็นแต่ละช่อง การล็อกหลังอนุมัติ และประวัติผู้เซ็นยังใช้อยู่
- **สิทธิ์** ถอน `approve stock requisition` จากบทบาท Purchasing (id 8) บน Dev เพราะ Draw.io ให้หัวหน้าคลังอนุมัติ [WarehousePermissionSeeder](../../docker-php-server/project/database/seeders/WarehousePermissionSeeder.php) ไม่ได้ให้สิทธิ์นี้กับบทบาทนี้อยู่แล้ว บทบาท owner manager และ CEO ยังมีสิทธิ์
- **การตรวจสอบ** [WarehouseGoLiveFixTest](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseGoLiveFixTest.php) เพิ่ม 2 tests ผ่าน และยังล้ม 2 ตัวเดิม (`test_h4…`, `test_l3_l4…`) ชุดคลังอื่น FinanceSignature MarketingAccounting และ DocumentSignaturePrint ผ่าน แอป build ผ่าน
- **ทำต่อ** การจ่ายหลายรอบใช้ใบส่งมอบแบบยอดสะสม ยังไม่แยกใบต่อรอบ

### 2026-12-29 — ลายเซ็นเอกสารการเงิน: CEO เซ็นก่อนอนุมัติ

- **สถานะ** แก้แล้ว ขึ้น Dev พร้อม commit นี้ มี migration [add_signature_log_to_finance_documents](../../docker-php-server/project/database/migrations/2026_12_29_140000_add_signature_log_to_finance_documents.php) ยังไม่ขึ้น Production
- **เหตุผล** ใบแจ้งหนี้และใบเสร็จอนุมัติได้โดยไม่มีลายเซ็น คนเดียวเซ็นได้ทุกช่อง ลบลายเซ็นหลังอนุมัติได้ และฝ่ายการเงินเซ็นใบเสร็จไม่ได้เพราะต้องมีสิทธิ์แก้ไขทั้งใบ
- **กฎ** อยู่ใน [FinanceDocumentSignatureService](../../docker-php-server/project/app/Services/FinanceDocumentSignatureService.php) บัญชีประเภท CEO เท่านั้นที่เซ็นช่องผู้มีอำนาจลงนาม ช่องอื่นเซ็นได้โดยฝ่ายการเงินที่ดูเอกสารได้หรือผู้มีสิทธิ์แก้ไข หลังอนุมัติลายเซ็นที่มีเปลี่ยนไม่ได้ แต่ลงช่องว่างเพิ่มได้ เช่น ลูกค้าเซ็นรับภายหลัง
- **ก่อนอนุมัติ** `assertReadyToApprove()` ใช้กับการอนุมัติเดี่ยว อนุมัติหลายใบ การเปลี่ยนสถานะในหน้าแก้ไข และการแนบไฟล์ใบลดหนี้ซึ่งอนุมัติให้อัตโนมัติ
- **ผู้เซ็น** ชื่อและเวลาเก็บใน `signature_log` เอกสารการเงินเซ็นที่การ์ดท้ายหน้ารายละเอียด มีปุ่มลงลายเซ็นด้านบนและในหน้าพิมพ์
- **ใบขอซื้อ** [หน้าพิมพ์](../../docker-php-server/project/resources/views/purchase-request/print.blade.php) แสดงชื่อผู้เซ็น และวันที่จาก `*_signed_at` ใบเก่าไม่มีวันที่เพราะไม่เคยเก็บ
- **ใบเบิก** บัญชีทดสอบเช่น Test - Patrol2 ใช้กฎสายตรวจแล้ว โดยเทียบประเภทผ่าน [AccountType](../../docker-php-server/project/app/Support/AccountType.php)
- **การตรวจสอบ** [FinanceSignatureTest](../../docker-php-server/project/tests/Feature/FinanceSignatureTest.php) ผ่าน 10 tests ชุดคลังและการตลาดที่เกี่ยวข้องผ่าน ยกเว้น `WarehouseGoLiveFixTest` 2 ตัวเดิม
- **ทำต่อ** ยังแก้ยอดเงินหลัง CEO เซ็นได้โดยลายเซ็นไม่ถูกล้าง และเอกสารที่ค้างอนุมัติเดิมต้องรอ CEO เซ็นทุกใบ

### 2026-12-29 — สายตรวจเบิกได้เฉพาะตัวเอง และเติมตำแหน่งกับสังกัดให้

- **สถานะ** แก้แล้ว ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **สายตรวจ** ใช้กฎเดียวกับ รปภ. ใน [StockRequisitionAccess](../../docker-php-server/project/app/Services/StockRequisitionAccess.php) เห็น แก้ ลบ และเบิกได้เฉพาะใบของตัวเอง แม้บทบาท Patrol มีสิทธิ์จัดการใบเบิก รวมถึงการนำเข้า Excel และกำหนดการหักเงินเดือนเองไม่ได้
- **ตำแหน่งและสังกัด** รวมการค้นที่เคยซ้ำกันสามที่ไว้ใน [RequesterProfileService](../../docker-php-server/project/app/Services/RequesterProfileService.php) ใช้ทั้งเว็บ API มือถือ และการนำเข้า สังกัดมาจากสัญญา แล้วเวรวันนี้ แล้วเวรถัดไป ถ้าไม่มีใช้ฝ่ายตามประเภทบัญชี เพราะระบบไม่มีช่องเก็บฝ่ายของพนักงาน ประเภทที่ไม่รู้ฝ่ายปล่อยว่างให้กรอก
- **ฟอร์ม** ผู้เบิกให้ตัวเองแก้ช่องที่ระบบเติมให้ไม่ได้ และเซิร์ฟเวอร์ใช้ค่าจากระบบ หน้าแก้ไขไม่เขียนทับค่าที่บันทึกไว้แล้วเมื่อผู้ดูแลเปิดดู
- **การตรวจสอบ** [SelfServiceRequisitionTest](../../docker-php-server/project/tests/Feature/Warehouse/SelfServiceRequisitionTest.php) ผ่าน 23 tests ชุดคลังอื่นผ่าน ยกเว้น `WarehouseGoLiveFixTest` 2 ตัวเดิม

### 2026-12-29 — พนักงานทุกคนเบิกอุปกรณ์ให้ตัวเองบนเว็บได้

- **สถานะ** แก้แล้ว ไม่มี migration และไม่ได้เพิ่มสิทธิ์ให้บทบาทใด ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **เหตุผล** รปภ. และ HR สร้างใบเบิกบนเว็บได้แต่ส่งไม่ได้ เพราะการส่งต้องมีสิทธิ์ `edit stock requisition` ส่วนพนักงานตำแหน่งอื่นไม่มีสิทธิ์สร้างเลย
- **กฎ** รวมใน [StockRequisitionAccess](../../docker-php-server/project/app/Services/StockRequisitionAccess.php) พนักงานทุกตำแหน่งที่ไม่ใช่ลูกค้าหรือ super admin เบิกให้ตัวเอง แก้และส่งใบร่างของตัวเองได้ และเห็นเฉพาะใบที่ตัวเองเป็นผู้เบิกหรือผู้สร้าง การเห็นใบของทุกคนยังใช้ `manage stock requisition` และการเบิกแทนคนอื่นใช้ `create` หรือ `edit stock requisition` ส่วน รปภ. เห็นเฉพาะของตัวเองเสมอ
- **หักเงินเดือน** ผู้เบิกให้ตัวเองเลือกไม่ได้ว่าจะหักหรือไม่ ระบบกำหนดจากวัตถุประสงค์เหมือน API มือถือ
- **หน้าพิมพ์และหน้ารายละเอียด** ตรวจความเป็นเจ้าของแล้ว เดิม รปภ. ที่มีลิงก์เปิดใบของคนอื่นได้
- **การตรวจสอบ** [SelfServiceRequisitionTest](../../docker-php-server/project/tests/Feature/Warehouse/SelfServiceRequisitionTest.php) ผ่าน 19 tests ชุดคลังอื่นผ่าน ยกเว้น `WarehouseGoLiveFixTest` 2 ตัวเดิม
- **ทำต่อ** แอปมือถือยังเบิกได้เฉพาะ รปภ. และสายตรวจ ถ้าจะเปิดให้ตำแหน่งอื่นต้องแก้ทั้ง `canMobileRequestStock()` และเมนูในแอป

### 2026-12-29 — ลายเซ็นผู้อนุมัติในหน้าพิมพ์ และกันลายเซ็นเปล่า

- **สถานะ** แก้แล้ว ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **หน้าพิมพ์** [ใบเบิก](../../docker-php-server/project/resources/views/stock-requisition/print.blade.php) เพิ่มช่องหัวหน้าคลังและผู้บริหารเมื่อใบนั้นผ่านขั้นดังกล่าว [ใบสั่งซื้อ](../../docker-php-server/project/resources/views/purchase-order/print.blade.php) แยกช่องหัวหน้าคลังกับผู้อนุมัติ ทั้งสองใบแสดงชื่อและวันที่อนุมัติ เดิมลายเซ็นถูกเก็บแต่ไม่ถูกพิมพ์
- **ใบลา** [หน้าพิมพ์](../../docker-php-server/project/resources/views/leave/print.blade.php) แสดงขั้น ชื่อ ผล และเวลาจาก `review_log` ผ่าน `history()` ใน [LeaveReviewService](../../docker-php-server/project/app/Services/LeaveReviewService.php) ใบที่ไม่ได้อนุมัติผ่านระบบยังใช้ช่องเซ็นบนกระดาษเดิม
- **ลายเซ็นเปล่า** แตะช่องเซ็นโดยไม่ลากเส้นเคยถูกบันทึกเป็นภาพเปล่า ตอนนี้ [ช่องเซ็น](../../docker-php-server/project/resources/views/partials/signature-pad-inline.blade.php) นับเมื่อมีเส้น และ service ลายเซ็นทุกตัวใช้ [SignaturePng](../../docker-php-server/project/app/Support/SignaturePng.php) ปฏิเสธภาพเปล่า รวมถึงภาพจาก API มือถือที่ใช้ service เดียวกัน
- **นอก Git** `public/js/custom.js` (ช่องเซ็นในหน้าต่าง popup) อยู่ในโฟลเดอร์ที่ Git ไม่เก็บ แก้บน Dev แยกแล้ว ตอนขึ้นเครื่องอื่นต้องย้าย `markDirty()` จาก `start()` ไป `move()` เอง ถ้าไม่ย้าย เซิร์ฟเวอร์ยังปฏิเสธภาพเปล่าให้
- **การตรวจสอบ** [DocumentSignaturePrintTest](../../docker-php-server/project/tests/Feature/DocumentSignaturePrintTest.php) ผ่าน 5 tests และดูหน้าพิมพ์ทั้งสามแบบใน Chrome ชุดคลัง Wave2 Wave6 Round1 และ PDF ผ่าน `WarehouseGoLiveFixTest` ล้ม 2 ตัวเดิม (`test_h4…`, `test_l3_l4…`) `HrLeaveReviewTest` และ `MarketingSignatureListAndPreviewTest` ถูกข้ามในเครื่องนี้
- **ทำต่อ** ภาพเปล่าและไฟล์ลายเซ็นที่หายใน Dev ยังไม่ได้แก้ ต้องเซ็นใหม่ และรอกำหนดว่าใครเซ็นช่องไหนได้ในใบลา ใบลาออก ใบแจ้งหนี้ ใบเสร็จ และใบลดหนี้ ซึ่งตอนนี้ผู้มีสิทธิ์แก้ไขเซ็นได้ทุกช่อง

### 2026-12-29 — หน้าแรก: เปิดใบวางบิลและใบเบิกจากรายการล่าสุดแล้ว error 500

- **สถานะ** แก้แล้ว ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **เหตุผล** [HomeController](../../docker-php-server/project/app/Http/Controllers/HomeController.php) ส่ง id ดิบไปที่ `invoice-new.show` (ฝ่ายการเงิน) และ `stock-requisition.show` (ฝ่ายคลัง) แต่หน้าปลายทางถอดรหัส id จึงขึ้น `The payload is invalid` ตอนนี้ส่ง id ที่เข้ารหัส
- **การตรวจสอบ** [DashboardListLinkTest](../../docker-php-server/project/tests/Feature/DashboardListLinkTest.php) เปิดลิงก์จากหน้าแรกของทั้งสองฝ่าย ล้มกับโค้ดเดิมและผ่านกับโค้ดใหม่
- **ทำต่อ** ลิงก์เก่าที่คัดลอกหรือบุ๊กมาร์กแบบ id ดิบยังเปิดไม่ได้ ให้เข้าจากหน้าแรกหรือหน้ารายการ
### 2026-12-29 — ไอคอนเอกสารใบเสนอราคา

- ปรับไอคอนเอกสารใน [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) ให้เป็นรูปไฟล์สีน้ำเงิน พื้นที่กด 32px คงชื่อกำกับและการเปิดแท็บใหม่
- ตรวจหน้า quotation บน Dev ว่าปุ่มแสดงไอคอนและเปิดปลายทางในแท็บใหม่ ยังไม่ได้กดเปิดเอกสารจริง

### 2026-12-29 — แนวไอคอนการตลาด

- [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) รองรับเปิดจัดการและพิมพ์ ปรับแนวไอคอนเสริมในเซลล์เดียวกัน แก้เจ้าของแคช Blade เฉพาะเมนู Dev ให้เว็บเขียนได้ ควรรัน view cache ด้วยผู้ใช้เว็บ
- เปิด 15 เส้นทางเมนูการตลาดบน Dev ที่ความกว้าง 1890px ได้ 200 ทั้งหมด ตรวจตำแหน่งและมุมมน 258 ปุ่มที่แสดง ไม่ได้ส่งคำสั่งทำรายการหรือทดสอบทุกบทบาท

### 2026-12-29 — ไอคอนอนุมัติและปฏิเสธรายแถวทุกโมดูล

- [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) รองรับปุ่มข้อความและไอคอนที่มีคำกำกับการตัดสินใจ ใช้เครื่องหมายถูกและกากบาทแทนไอคอนวงกลม คงปุ่มเดิมและสิทธิ์เดิม
- เปิด 150 เส้นทางเมนู Dev พบปุ่มอนุมัติและปฏิเสธ 526 ปุ่มใน 7 หน้า ตรวจขนาดและตำแหน่งเทียบปุ่มดูที่แสดงในแถวเดียวกัน ตรวจภาพ invoice-new โดยไม่ทำรายการ ไม่ครอบคลุมสถานะที่ไม่มีข้อมูลหรือบทบาทอื่น

### 2026-12-29 — คืนสไตล์ปุ่มบน Dev

- พบไฟล์เมนู Dev ขาด CSS และ styleTableActions จึงสำรองแล้วคืนเฉพาะส่วนที่หายจาก HR ตรวจ Blade และหน้า reserve-money ได้ไอคอนครบ 5 แบบ รัศมี 10px ไม่ได้ทำรายการเงินจริง ก่อน deploy ครั้งถัดไปตรวจว่าสาขาต้นทางรวมกฎนี้แล้ว

### 2026-12-29 — ไอคอนอนุมัติและปฏิเสธเงินสำรองจ่าย

- [สไตล์ปุ่มจัดการ](../../docker-php-server/project/resources/views/admin/menu.blade.php) ตรวจไอคอนและเส้นทางฟอร์มรายแถวของ reserve-money เท่านั้น คงปุ่มอนุมัติหลายรายการเดิม สาขา HR ยังไม่มีฟอร์มปฏิเสธที่พบใน Dev
- ตรวจ Dev ที่ 1890 และ 390px ครบ 18 ปุ่ม มีมุมมน ชื่อกำกับและตัวจัดการยืนยันเดิม ไม่ได้ส่งคำสั่งอนุมัติหรือปฏิเสธจริง

### 2026-12-29 — ปุ่มลบในหน้าตั้งค่าทั่วไป

- ขยาย [กฎไอคอน](../../docker-php-server/project/resources/views/admin/menu.blade.php) ไปยังปุ่ม catalog-remove และ leave-type-remove นอกตาราง รวมถึงแถวที่เพิ่มใหม่
- ตรวจ Dev ที่ 1890 และ 390px ครบ 28 ปุ่ม รวมธนาคาร 18 รายการ ลองเพิ่มแล้วลบเฉพาะแถวธนาคารว่างโดยไม่บันทึก

### 2026-12-29 — ตรวจปุ่มเปิดดูทั้งเมนู Dev

- เพิ่มชื่อคำสั่งเปิดดูใน [กฎไอคอนตาราง](../../docker-php-server/project/resources/views/admin/menu.blade.php) และจำกัดการแปลงคำว่า ตรวจสอบ เฉพาะลิงก์รายละเอียดใบรับของ ไม่เปลี่ยนปุ่มอนุมัติหรือเปิดจัดการ
- Playwright เปิด 150 เส้นทางในเมนู Dev ได้ HTTP 200 ทั้งหมด พบปุ่มที่เข้าเกณฑ์ใน 85 หน้า ตรวจซ้ำคลังทั้ง 4 แท็บที่ 1890 และ 390px ได้ไอคอนดูครบ 37 ลิงก์ รวมผลล่าสุด 2,218 ปุ่ม ไม่รวมหน้ารายละเอียดนอกเมนู บทบาทอื่น และการกดทำรายการจริง

### 2026-12-29 — มุมมนของปุ่มจัดการในตาราง

- ตรวจ Dev 274 ปุ่มใน 5 หน้า website-quote-request, guard, users, client และ quotation ได้รัศมี 10px ทุกปุ่ม ตรวจภาพ hover และกด Tab ที่หน้าแรก รอบนี้ไม่ได้เปิดตรวจทุกเส้นทางซ้ำ

- กำหนดรัศมี 10px บนปุ่ม data-row-action ใน [CSS กลาง](../../docker-php-server/project/resources/views/admin/menu.blade.php) ให้กรอบเมื่อชี้เมาส์หรือโฟกัสด้วยแป้นพิมพ์ใช้มุมเดียวกันทั้งปุ่มลิงก์และปุ่มฟอร์ม

### 2026-12-29 — ไอคอนจัดการในตารางเว็บ

- [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) แสดงไอคอนพร้อมชื่อสำหรับโปรแกรมอ่านหน้าจอ พื้นที่กด 32px หน้า quotation บน Dev แสดงคำสั่งเดิมจากเมนูสามจุดรวมถึงลิงก์เอกสาร
- เปิด 150 เส้นทางจากเมนู Dev ด้วย Playwright พบปุ่มที่ปรับได้ใน 83 หน้าก่อนเพิ่มกรณี quotation ตรวจหน้า website-quote-request บนจอใหญ่และมือถือ ไม่ได้กดลบหรือบันทึก และไม่ได้ตรวจทุกบทบาทหรือหน้ารายละเอียดที่ต้องใช้รหัสรายการ

### 2026-12-29 — ฟอนต์และกรอบ Select2 ในแถบค้นหา

- ปรับ [CSS กลาง](../../docker-php-server/project/resources/views/admin/menu.blade.php) ให้ช่องใช้ Sarabun 15px และป้าย 13.6px น้ำหนัก 600 ตามหน้า client ขยายกรอบ Select2 แบบเลือกหนึ่งรายการให้เต็มช่อง ปรับระยะคอลัมน์หน้า guard
- ตรวจ Dev หน้า guard ด้วย Playwright ที่ 1892, 1066 และ 390 พิกเซล เปิดและปิดตัวเลือกประเภทเจ้าหน้าที่กับหน่วยงานได้ทั้งคู่ ลูกศรอยู่ในกรอบ ตรวจภาพจอใหญ่แล้ว ยังไม่ได้ทดสอบเลือกค่าและส่งฟอร์มทุกหน้า

### 2026-12-29 — ระยะขอบฟอร์มค้นหาในการ์ดตาราง

- [CSS กลาง](../../docker-php-server/project/resources/views/admin/menu.blade.php) คืนระยะขอบสำหรับฟอร์มในการ์ดที่ธีมตัด padding ออกบนจอใหญ่ และใช้ระยะเดิมของการ์ดบนมือถือเพื่อไม่ให้ซ้อนกัน
- วัดบน Dev ที่ 1892, 768 และ 390 พิกเซล หน้า users เว้นซ้าย 25/25/20 พิกเซล เทียบ client 26/26/21 รวมเส้นขอบ ระยะจากบนฟอร์มถึงช่องเท่ากัน 41 พิกเซล ยังไม่ได้ตรวจทุกหน้า

### 2026-12-29 — ใช้ CSS ค้นหาร่วมทั้งเว็บ

- แทนกฎเฉพาะ users.index ด้วย [CSS กลาง](../../docker-php-server/project/resources/views/admin/menu.blade.php) สำหรับฟอร์ม GET ในเนื้อหาเว็บ ช่อง DataTables และแถบ .list-filter ความสูงขั้นต่ำ 45 พิกเซล มีผลกับฟอร์ม GET อื่นในเนื้อหาด้วย
- ตรวจบน Dev ด้วย Playwright ที่ 1440, 1066 และ 390 พิกเซล ในหน้าลูกค้า ผู้ใช้ เจ้าหน้าที่ PR และ PO ช่องและปุ่มที่วัดสูง 45 พิกเซลเท่ากัน จอเล็กขึ้นบรรทัดใหม่ได้ ยังไม่ได้ตรวจหน้าที่เหลือทีละหน้าและไม่ได้ส่งขึ้น Production

### 2026-12-29 — เงาแถบบนและช่องค้นหาผู้ใช้

- ปรับ [สไตล์เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) ให้แถบบนมีเงาบาง ปรับเฉพาะฟอร์ม #list-search ใน users.index ที่มีใน Dev และ development สาขา HR ยังไม่มีฟอร์มนี้
- ตรวจหน้า /users บน Dev ด้วย Playwright ที่ 1366 และ 1066 พิกเซล ขอบล่างช่องและปุ่มตรงกัน ห่างกลุ่มส่งออก 20 พิกเซล ที่ 390 พิกเซลปุ่มขึ้นบรรทัดใหม่และยังเว้น 20 พิกเซล ตรวจ Blade ผ่าน ยังไม่ได้ส่งการเปลี่ยนแปลงนี้ไป Production

### 2026-12-29 — อัปเดตเมนูเว็บ Production

- นำเฉพาะ CSS ปุ่มพับและสคริปต์จาก [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) รุ่น b5f06c6 ไปประกอบกับเมนูเดิมบน Production เพื่อรักษารายการและสิทธิ์เดิม สำรองไฟล์ก่อนเปลี่ยน ไม่ได้ส่งทั้งสาขาหรือแก้ฐานข้อมูล
- ตรวจ Blade ด้วย PHP ในคอนเทนเนอร์แล้ว ไฟล์จริงตรงกับฉบับที่ตรวจ หน้า login ผ่าน HTTPS ตอบ 200 ยังต้องตรวจพับและเลื่อนหลังเข้าสู่ระบบ Production ก่อนส่งทับไฟล์นี้ในอนาคตให้เทียบส่วนต่างบนเซิร์ฟเวอร์ก่อน

### 2026-12-29 — แก้เมนูเลื่อนไม่ถึงรายการท้าย

- [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) บังคับให้กรอบเมนูใช้ flex แม้ธีมกำหนดทับ ให้ SimpleBar เลื่อนแนวตั้งในพื้นที่ที่เหลือและแยกการเลื่อนออกจากหน้าหลัก
- ตรวจหน้า /guard บน Local และ Dev ที่ 1066 × 910 ด้วยล้อเมาส์จำลอง ทั้งตอนขยายและพับเห็นรายการสุดท้ายเหนือปุ่มล่าง หน้าหลักยังอยู่ที่ตำแหน่งเดิม รอบนี้ไม่ได้ตรวจจอมือถือ

### 2026-12-29 — พับเมนูให้เหลือไอคอน

- ปรับ [เมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) ให้จอใหญ่ยังเลือกเมนูได้เมื่อพับ ปุ่มล่างสลับความกว้าง 260 กับ 72 พิกเซล กดหมวดเพื่อขยายและเปิดรายการย่อย
- ตรวจ Local และ Dev ที่หน้า home ด้วย Playwright พบว่าเนื้อหาขยับตามแถบ เปิดหมวดย่อยได้ และที่ 390 พิกเซลปิดแล้วเปิดเมนูพร้อมฉากหลังได้อีกครั้ง ทดสอบมือถือด้วยการจำลองขนาดหน้าจอ
- Dev ปรับเฉพาะส่วนเมนูเพื่อรักษางานอื่นบนเซิร์ฟเวอร์ สถานะพับไม่บันทึกข้ามการโหลดหน้า

### 2026-12-29 — พับเมนูจากมุมล่าง

- เพิ่มปุ่มพับใน [แถบเมนูเว็บ](../../docker-php-server/project/resources/views/admin/menu.blade.php) แยกจากส่วนเลื่อน SimpleBar เพื่อให้กดได้ตลอด เปิดกลับด้วยปุ่มเดิมที่หัวเว็บ ไม่บันทึกสถานะข้ามหน้า
- ตรวจบนหน้า `/home` ทั้ง Local และ Dev ด้วย Chromium จอกว้าง 1400 พิกเซลพับจาก 260 เหลือ 0 แล้วเปิดกลับได้ จอจำลอง 390 พิกเซลปิดพร้อมฉากหลังและเปิดซ้ำได้ ยังไม่ได้ตรวจบนโทรศัพท์จริง

### 2026-12-29 — สีเมนูด้านซ้ายของเว็บ

- ปรับ [เมนูส่วนกลาง](../../docker-php-server/project/resources/views/admin/menu.blade.php) ตามภาพตัวอย่าง พื้นกรมท่า เมนูที่เลือกไล่สีน้ำเงิน เมนูย่อยเข้มขึ้น และพื้นโลโก้สีขาว ใช้กับทุกหน้าที่เรียก `admin.menu` โดยคงสิทธิ์และพฤติกรรมเมนูเดิม
- เปิดแดชบอร์ด Local หลังล็อกอินที่ `/home` และตรวจซ้ำหลังแก้สีไอคอนจากธีมเดิม ยืนยันพื้นโลโก้ขาว เมนูกรมท่า และไอคอนรายการที่เลือกเป็นสีขาวบนพื้นน้ำเงิน
- คอมไพล์ Blade ผ่าน ตรวจสีด้วย Chromium บนโครงเมนูจำลองที่โหลด CSS ของโครงการที่ความกว้าง 1366 และ 390 พิกเซล รวมถึงตรวจ hover และโฟกัสด้วย Tab บนจอใหญ่
- สำรองไฟล์เมนูเดิมบน Dev และเพิ่มเฉพาะ CSS เพื่อรักษาเมนูของสาขาอื่น ตรวจหน้า /home หลังล็อกอินที่ความกว้าง 1400 พิกเซลแล้ว พื้นกรมท่า โลโก้บนพื้นขาว รายการที่เลือกไล่สีน้ำเงิน ตัวอักษรและไอคอนสีขาว ยังไม่ได้ตรวจบนโทรศัพท์จริง

### 2026-12-28 — อัปเดตเอกสารพร้อมงานทุกครั้ง

- นำคู่มือกลางจาก development รุ่น 35b308b มาใช้บน HR และเพิ่มกติกาใน [AGENTS.md](../../AGENTS.md) ซึ่ง [CLAUDE.md](../../CLAUDE.md) อ้างถึง
- งานถัดไปให้ตรวจ Markdown ที่เกี่ยวข้องกับส่วนที่แก้ บันทึกผลจริงและสิ่งที่ค้างไว้ก่อนส่งงาน
- เปลี่ยนเฉพาะเอกสาร ไม่ได้รันทดสอบแอปพลิเคชัน

### 2026-12-29 — แจ้งเตือน: อ่านแล้วไม่หาย ปุ่มล้างแยก และสถานะอ่านแยกรายคน

- **สถานะ** แก้แล้ว ขึ้น Dev พร้อม commit นี้ มี migration `2026_12_29_130000_create_user_notification_states_table` ให้รันก่อนวางโค้ด ยังไม่ขึ้น Production
- **เหตุผล** กระดิ่งแสดงเฉพาะรายการที่ยังไม่อ่าน กด "อ่านทั้งหมด" จึงเหมือนล้าง กดเปิดรายการแล้วเลขไม่ลด และแจ้งเตือนบทบาทใช้สถานะอ่านร่วมกันทั้งบทบาท
- **กฎใหม่** เปิดรายการหรือกด ✓ นับว่าอ่าน รายการยังอยู่แต่จางลง "ล้างที่อ่านแล้ว" เอาออกจากกล่องของผู้กดเท่านั้น ไม่ลบข้อมูล กล่องแสดง 20 รายการล่าสุด หน้า `marketing.notifications.all` แสดงทั้งหมดรวมที่ล้างแล้ว
- **ข้อมูล** แจ้งเตือนรายคนยังใช้ `user_notifications.read_at` ส่วนแจ้งเตือนบทบาทเก็บใน `user_notification_states` ของแต่ละคน แถวบทบาทที่มี `read_at` จากระบบเดิมยังถือว่าอ่านแล้วสำหรับทุกคน อย่าอ่าน `read_at` ตรง ให้ใช้ `isReadBy()` หรือ [UserNotificationService](../../docker-php-server/project/app/Services/Marketing/UserNotificationService.php)
- **ผลกระทบ** ใช้กับทุกแผนกเพราะกระดิ่งอยู่ในหัวเว็บร่วม เมื่อคนหนึ่งจัดการงานแล้ว แจ้งเตือนของคนอื่นในบทบาทเดียวกันยังค้างจนกว่าเจ้าตัวจะอ่าน
- **การตรวจสอบ** [UserNotificationReadStateTest](../../docker-php-server/project/tests/Feature/UserNotificationReadStateTest.php) ผ่าน 3/3 และกดทุกปุ่มใน Chrome กับเซิร์ฟเวอร์ในเครื่องแล้ว ชุดการตลาดที่รันผ่าน `WarehouseGoLiveFixTest` ล้ม 2 จาก 51 (`test_h4`, `test_l3_l4`) เหมือนกันบนโค้ดก่อนแก้
- **ทำต่อ** แก้ 2 เทสต์คลังข้างต้น

### 2026-12-29 — การตลาด: ซ่อนปุ่มบันทึกผลสำรวจจากผู้ที่เปิดฟอร์มไม่ได้

- **สถานะ** แก้แล้ว ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **เหตุผล** กล่องงานสำรวจแสดงปุ่ม "บันทึกผลสำรวจ" และ "ดูผลที่ส่งแล้ว" ให้ฝ่ายปฏิบัติการ แต่กดแล้วได้ 403 เพราะฟอร์มเปิดได้เฉพาะสายตรวจเจ้าของงาน
- **จุดในโค้ด** ปุ่มและหน้าฟอร์มใช้กฎเดียวกันที่ `canOpenPatrolForm()` ใน [SiteSurveyInfo](../../docker-php-server/project/app/Models/SiteSurveyInfo.php) สิทธิ์เปิดฟอร์มเหมือนเดิม
- **การตรวจสอบ** [PatrolInboxButtonTest](../../docker-php-server/project/tests/Feature/PatrolInboxButtonTest.php) และเทสต์ใบสำรวจที่เกี่ยวข้องผ่าน
- **ทำต่อ** ฝ่ายปฏิบัติการดูผลสำรวจได้ที่หน้าใบสำรวจของฝ่ายปฏิบัติการ (`operations.v24.surveys.show`)

### 2026-12-29 — อนุมัติ: กล่องรออนุมัติ error 500 สำหรับผู้ใช้ที่ไม่ใช่เจ้าของบริษัท

- **สถานะ** แก้แล้ว ไม่มี migration ขึ้น Dev พร้อม commit นี้ ยังไม่ขึ้น Production
- **เหตุผล** `modules()` ใน [ApprovalService](../../docker-php-server/project/app/Services/ApprovalService.php) ไม่มีคีย์ `module` แต่การตรวจสิทธิ์ใช้คีย์นี้ owner และ super admin ข้ามการตรวจจึงไม่พบปัญหา ผู้ใช้อื่นเปิดกล่องหรือกดอนุมัติจากกล่องไม่ได้
- **ผลกระทบ** ผู้ที่มีสิทธิ์อนุมัติตามโมดูล matrix หรือการมอบหมาย เริ่มใช้กล่องรวมได้จริง โมดูลใหม่ใน `modules()` ต้องใส่คีย์ `module` ให้ตรงกับชื่อคีย์หลัก
- **การตรวจสอบ** [ApprovalInboxAuthorityTest](../../docker-php-server/project/tests/Feature/ApprovalInboxAuthorityTest.php) 4 เทสต์ ล้มกับโค้ดเดิมและผ่านกับโค้ดใหม่ ครอบคลุมสิทธิ์ matrix และการมอบหมาย ชุดการตลาดและ ThaiPdf ไม่มีเทสต์ล้ม เทสต์ HR ถูกข้ามเพราะไม่มีบัญชีทดสอบ `AuditReferenceIntegrityTest`, `HolidayPolicyTest` และ `ExampleTest` ใช้ `RefreshDatabase` เหมือนชุด Auth จึงล้าง `anupol_test` ให้สร้างฐานใหม่หลังรัน
- **ทำต่อ** ให้ผู้มีสิทธิ์อนุมัติแต่ละแผนกลองใช้กล่องบน Dev ก่อนขึ้น Production

### 2026-12-29 — การตลาด: ลายเซ็นผู้บริหารไม่ขึ้นในสัญญาที่สร้างจากใบเสนอราคา

- **สถานะ** ขึ้น Dev แล้วที่ `b16bef93` ไม่มี migration ยังไม่ขึ้น Production ไฟล์เดิมและฐานข้อมูล Dev ก่อนแก้อยู่ที่ `/root/backups/dev-pre-b16bef93`
- **เหตุผล** `createContractFromQuotation` ใส่คำว่า "ผู้มีอำนาจลงนาม" แทนชื่อผู้ลงนาม แต่ตอนผู้บริหารอนุมัติ ระบบประทับเฉพาะเมื่อชื่อว่างหรือตรงกับผู้อนุมัติ จึงไม่ประทับลายเซ็น
- **กฎใหม่** `stamp()` ใน [ApproverSignatureService](../../docker-php-server/project/app/Services/Marketing/ApproverSignatureService.php) ถือว่าคำนี้คือยังไม่ระบุชื่อ จึงประทับลายเซ็นและใส่ชื่อผู้อนุมัติแทน สัญญาที่ระบุชื่อคนอื่นยังไม่ประทับเหมือนเดิม
- **ข้อมูลบน Dev** ประทับลายเซ็นผู้บริหารย้อนหลังให้สัญญาที่อนุมัติแล้ว 9 ฉบับ (id 88–94, 96, 104) ด้วยลายเซ็นของผู้ที่อนุมัติ และเปลี่ยนชื่อผู้ลงนามเป็นชื่อผู้นั้น ไม่ได้สร้างหรือแก้ไฟล์ PDF
- **การตรวจสอบ** เทสต์ใหม่ใน [MarketingSignatureListAndPreviewTest](../../docker-php-server/project/tests/Feature/MarketingSignatureListAndPreviewTest.php) ล้มกับโค้ดเดิมและผ่านกับโค้ดใหม่ บนโค้ดล่าสุดชุดนี้ผ่าน 11 จาก 13 โดยใช้บัญชีชั่วคราวที่ rollback แล้ว ตัวที่ล้มคือเทสต์ดาวน์โหลดไฟล์แนบ (ได้ 403 เพราะ route ใช้ middleware `signed` แต่เทสต์ยังเรียกลิงก์ธรรมดา) และเทสต์ที่ไม่มีบัญชีบทบาทที่ต้องใช้ ชุด Marketing, SiteSurvey และ ThaiPdf ไม่มีเทสต์ล้ม แต่ข้าม 32 จาก 99 เพราะไม่มีบัญชี `test.*` บน Dev ส่วนลายเซ็นของหน้าพิมพ์ทั้ง 9 ฉบับมีรูปแล้ว และเปิดรูปของสัญญา 104 ผ่านเว็บได้ 200 ยังไม่ได้ล็อกอินดูหน้าจอจริง
- **ทำต่อ** ปรับเทสต์ดาวน์โหลดไฟล์แนบให้ใช้ signed URL เมื่อขึ้น Production ให้ตรวจสัญญาที่อนุมัติแล้วแต่ `contractor_signature` ว่าง เพราะโค้ดใหม่ไม่ประทับย้อนหลัง
### 2026-12-29 — SYS-01: ฟอร์มเอกสารตรวจการอ้างอิงข้ามบริษัท (ใบแจ้งหนี้/ใบเสนอราคา/ใบเสร็จรับเงิน)

- **สถานะ** โค้ด+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production — ไม่มี migration
- **เหตุผล** ช่องว่างจริงที่ตรวจพบ: ฟอร์มรับ id ของลูกค้า/ไซต์/เอกสารมาแบบไม่กรองว่าเป็นของบริษัทตัวเอง — คนรู้ id บริษัทอื่น (แม้ encrypt แล้ว) แทรกอ้างอิงข้าม tenant ได้ และ `destroy` ของใบแจ้งหนี้เดิมลบรายการย่อย/การชำระเงินของ tenant อื่นทิ้งก่อนเช็คความเป็นเจ้าของ
- **จุดในโค้ด** [InvoiceController](../../docker-php-server/project/app/Http/Controllers/InvoiceController.php): helper ใหม่ `validatedInvoiceForm` ผูกกับ store+update — ลูกค้าต้องอยู่ในรายชื่อ Client ของบริษัทนี้ (ไม่พบ = เด้งกลับพร้อมข้อความบอกช่อง "ลูกค้า") และ site ที่เลือกต้องเป็นของลูกค้ารายนั้นจริง · ทุกจุด `Invoice::`/`InvoicePayment::` ที่รับ id จาก URL ถูกเติม `where('parent_id', parentId())` (show/edit/update/destroy/ช่องชำระเงิน invoicePaymentCreate-Store-Destroy) · destroy แก้ลำดับใหม่: ไม่เจอเอกสารของบริษัทตัวเอง → ไม่ลบ invoice_items/InvoicePayment ก่อน · [QuotationController](../../docker-php-server/project/app/Http/Controllers/QuotationController.php): lookup ลูกค้ากรอง `type=client` + parent (ข้ามบริษัท → client_id=0 ไม่ผูก), ทุก findOrFail ของ Quotation scope parent แล้ว · [ReceiptService](../../docker-php-server/project/app/Services/ReceiptService.php) `validateStore`: `client_id`/`invoice_new_id`/`groups.*.invoice_new_id` เปลี่ยนจาก exists เปล่า ๆ เป็น `Rule::exists(...)->where('parent_id', ...)` (update เรียก validateStore เดียวกันจึงได้ผลตาม) — ฟอร์มเงินมัดจำตรวจแล้วว่าถูกต้องอยู่เดิม
- **การตรวจสอบ** [FormReferenceValidationTest](../../docker-php-server/project/tests/Feature/FormReferenceValidationTest.php) 7 เทสต์ผ่าน (ปฏิเสธลูกค้าข้ามบริษัทโดยไม่บันทึก, ปฏิเสธไซต์ที่ไม่ใช่ของลูกค้า, ของตัวเองบันทึกได้ตามเดิม, เปิด/แก้/ลบข้ามบริษัทไม่สำเร็จและข้อมูลเดิมครบ, ใบเสร็จรับเงินปฏิเสธ reference ข้ามบริษัททีละช่อง, ของตัวเองยังผ่าน, ใบเสนอราคาไม่ผูกลูกค้าข้ามบริษัท); `php -l` + `view:cache` ผ่าน; รันชุด `(ThaiPdf|Marketing|Invoice|Quotation|Receipt|FormReference)` 110 เคส — ล้มเหลว 3 รายการตรงกับ baseline ก่อนแก้เป๊ะ (MarketingAccounting 2 + MarketingV24Workflow 1 เป็นปัญหาเดิมของ seeder/ลำดับเทสต์ ไม่ใช่ถอยหลัง)
- **ทำต่อ** โมดูลอื่นที่รับ id ผ่านฟอร์ม (งานคลัง/การตลาดระหว่างควบรวม) ใช้สูตรเดียวกันตอนตรวจรอบ QA บน Dev และเพิ่มเคสนี้ในแผน UAT ของ owner

### 2026-12-29 — SYS-17: เพิ่ม catalog "ประเภทบัญชี" ใช้จริงในฟอร์มค่าใช้จ่าย (+กัน cross-tenant ที่ expense)

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (`php artisan migrate` — เพิ่ม `general_settings.account_types` และ `expenses.account_type`)
- **เหตุผล** รายการตัวอย่างใน TOR SYS-17 เหลือ "ประเภทบัญชี" รายการเดียวที่ยังไม่มีหน้าจอจัดการ (ธนาคาร/ประเภทลา/ประเภทเอกสาร/จังหวัดมีแล้ว — ตามที่ทดสอบผ่าน SYS-17.1) จึงทำให้ครบตามเกณฑ์ข้อ 1
- **จุดในโค้ด** [AccountTypeCatalog](../../docker-php-server/project/app/Support/AccountTypeCatalog.php) ทำตามแบบ LeaveTypeCatalog ทุกอย่าง (default 5 ชนิด, value a-z0-9_- 2–30, สูงสุด 20 แถว, ค่าพัง/ว่าง = คืน default) · การ์ด "ประเภทบัญชี (Account Types)" ในหน้า general-settings ใช้ handler `account_types_rows` เดิมของ [GeneralSettingsController](../../docker-php-server/project/app/Http/Controllers/GeneralSettingsController.php) และเพิ่มคอลัมน์ JSON ทั้งสองตัว (account_types, line_alert_levels) เข้า blacklist กัน POST ตรงลง DB · ฟอร์ม create/edit ของค่าใช้จ่ายมี dropdown ประเภทบัญชี และ validate `in:` ค่า catalog ของ tenant นั้น · ตาราง expenses แสดง label ปัจจุบัน — ค่าที่ถูกลบไปแล้วยังแสดงเป็น value เดิมไม่พัง
- **security ที่แก้ไปด้วย** `edit`/`update` ใน [ExpenseController](../../docker-php-server/project/app/Http/Controllers/ExpenseController.php) เดิมหา record ด้วย id ที่ decrypt แล้ว**ไม่กรอง parent_id** (รู้ id ของ tenant อื่นก็แก้ข้ามบริษัทได้ — `destroy` กรองอยู่แล้ว) แก้เป็น scope ทุกจุดแล้วมีเทสต์ record ต่าง parent ทำไม่ได้ (404)
- **การตรวจสอบ** [AccountTypeCatalogTest](../../docker-php-server/project/tests/Feature/AccountTypeCatalogTest.php) 6 เทสต์ผ่าน (default, แก้จากหน้าจอแล้วฟอร์มใช้ค่าใหม่ทันที, ปฏิเสธค่าไม่อยู่ใน catalog, ลบแล้วยังแสดงของเก่า, ล้าง=คืน default, POST JSON ตรงถูกบล็อก); `php -l` + `view:cache` ผ่าน
- **ทำต่อ** catalog แผนกอื่นที่ยัง hardcode (ตาม SYS-17.5 — งานคลัง/การตลาดอยู่ระหว่างควบรวมสายพัฒนา), เจ้าของตรวจบน Dev หลัง deploy

### 2026-12-29 — SYS-08: ส่งออกพิกัดจุดตรวจสายตรวจเป็นไฟล์แยก นำเข้ากลับได้ตรง (round-trip)

- **สถานะ** โค้ด+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production ไม่มี migration — ส่วนสำรองอัตโนมัติรายวัน/30 วัน/RPO-RTO เป็นงานโครงสร้างบนเซิร์ฟเวอร์ (อยู่ในแผนขั้น deploy แยก)
- **เหตุผล** เกณฑ์ SYS-08 ต้องการฟังก์ชันส่งออก/นำเข้าข้อมูลสำรองของพิกัดจุดตรวจแยกต่างหาก จากของเดิมมีเพียง "นำเข้า + เทมเพลต" จึงเติมฝั่งส่งออกให้ครบรอบ
- **จุดในโค้ด** [CheckInLocationExport](../../docker-php-server/project/app/Exports/CheckInLocationExport.php) เขียนไฟล์ xlsx ด้วยหัวคอลัมน์เดียวกับเทมเพลตนำเข้าทุกตัว (ชื่อ/คำอธิบาย/ละติจูด/ลองจิจูด/รัศมี/สถานะ/ลำดับ/อีเมลมอบหมาย-ผู้รับผิดชอบ-หัวหน้าชุด-รองหัวหน้าชุด) · `export` ใน [CheckInLocationController](../../docker-php-server/project/app/Http/Controllers/CheckInLocationController.php) scope ตาม tenant ปัจจุบัน + สิทธิ์ `manage check-in location` เดิม · route ใหม่ `check-in-location.export` + ปุ่ม "ส่งออกพิกัดจุดตรวจ" ในหน้าจุดตรวจ
- **ผลกระทบต่อข้อมูล** พิกัดเขียนเป็นทศนิยม 8 ตำแหน่ง (ตรงกับ cast ของคอลัมน์) สถานะแปลงเป็นคำ 'ใช้งาน/ไม่ใช้งาน' ที่ import parser รับได้ — ไฟล์ที่ส่งออกจึง import ผ่าน [CheckInLocationImportService](../../docker-php-server/project/app/Services/CheckInLocationImportService.php) กลับเข้า tenant อื่นได้ทันที (การจับคู่อื่น ๆ ใช้ email เช่นเดิม)
- **การตรวจสอบ** [CheckInLocationExportImportTest](../../docker-php-server/project/tests/Feature/CheckInLocationExportImportTest.php): ไฟล์ที่ส่งออก import เข้า parent ใหม่ได้ created_count=1 และค่า lat/lng/radius/sort/is_active/instruction ตรงต้นฉบับทุกฟิลด์, ผู้ใช้ไม่มีสิทธิ์ถูกปฏิเสธ — ผ่าน 2 เทสต์; ชุด patrol/spot-check/document/line ที่เกี่ยวข้อง 23 เทสต์ไม่ถอยหลัง; view:cache ผ่าน
- **ทำต่อ** บนเซิร์ฟเวอร์: ตั้ง cron สำรอง DB+storage แยกพื้นที่เข้ารหัส ≥30 วัน (ยังไม่มีในโค้ด — เป็นงาน deploy), ทดสอบกู้คืนจริง 1 ครั้งก่อนส่งมอบตามเกณฑ์ข้อ 2

### 2026-12-29 — SYS-12: ศูนย์เอกสารเก็บประวัติเวอร์ชันไฟล์และประวัติการเข้าถึงรายไฟล์

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` — เพิ่ม 2 ตาราง)
- **เหตุผล** เกณฑ์ SYS-12 ข้อ "เก็บเวอร์ชันและประวัติการเข้าถึง" ยังขาด — เดิมศูนย์เอกสารรวมไฟล์และให้ดาวน์โหลดผ่านลิงก์หมดอายุแล้ว แต่ไฟล์ที่ถูกแทนที่ด้วยการอัปโหลดใหม่จะหายไป และไม่มีบันทึกว่าใครดาวน์โหลดไฟล์ใดเมื่อไหร่
- **สิ่งที่เพิ่ม** ตาราง `document_file_versions` (สำเนาเวอร์ชันเก่า + ผู้แทนที่ + เวลา) และ `document_access_logs` (ผู้ใช้/ไฟล์/เวลา/IP) · [DocumentFileHistory](../../docker-php-server/project/app/Support/DocumentFileHistory.php) ผูก hook บน `saved` event ของโมเดลในทะเบียน [DocumentCenterRegistry](../../docker-php-server/project/app/Support/DocumentCenterRegistry.php) — เมื่อคอลัมน์ไฟล์ถูกเปลี่ยนจะสำเนาไฟล์เดิมไป `storage/app/public/document-versions/{โมดูล}/{record}/{คอลัมน์}/` (อยู่ในดิสก์ public จึงรวมในชุดสำรองข้อมูลเดิม) และบันทึกแถวเวอร์ชัน · ทุกการดาวน์โหลดจากศูนย์เอกสารผ่าน [DocumentCenterController](../../docker-php-server/project/app/Http/Controllers/DocumentCenterController.php) จะถูก log · หน้าใหม่ signed route `documents.history` แสดงประวัติเวอร์ชัน + ประวัติการเข้าถึง และ `documents.version-download` สำหรับดึงไฟล์เก่ากลับ (ตรวจสิทธิ์ per-module เช่นเดิม) ปุ่ม "ประวัติ" เพิ่มในตารางหน้าศูนย์เอกสาร
- **ข้อจำกัดที่ยอมรับ** ไฟล์ที่ค้างในทะเบียนปัจจุบันมี 3 โมดูล (ใบลา / ใบเบิกเงินลงนาม / สัญญาจ้าง) — โมดูลอื่นจะเข้าระบบเองเมื่อเพิ่มในทะเบียน · ถ้า controller ต้นทางลบไฟล์เก่าทิ้งก่อนบันทึก จะเก็บได้เฉพาะ record โดยไม่มีสำเนา (หน้าจอแสดง "ไม่เก็บสำเนา")
- **กับดักที่เจอ** การ register listener บน model event ผูกกับ event dispatcher ของแอปแต่ละ-instance — ใช้ flag "เคย register แล้ว" แบบ static ทำให้ listener หายในแอปถัดไป (เทสต์ล้มเป็นหย่อม) แก้เป็นจำ instance ของ dispatcher แทน
- **การตรวจสอบ** [DocumentFileHistoryTest](../../docker-php-server/project/tests/Feature/DocumentFileHistoryTest.php) 7 เทสต์ผ่าน (แทนที่ไฟล์→มีสำเนา+content ตรง, อัปโหลดครั้งแรก→ไม่มีเวอร์ชัน, ดาวน์โหลด→มี log, หน้าประวัติ, ลิงก์ไม่ signed→403, ข้าม tenant→ถูกปฏิเสธ, ดาวน์โหลดเวอร์ชัน) และรันชุด document/leave/line 46 เคสไม่ถอยหลัง; เพิ่มคำแปลไทย 10 คีย์ใน thai.json
- **ทำต่อ** ตัดสินใจนโยบายเก็บรักษา (เช่น จำนวนเวอร์ชันสูงสุดต่อไฟล์และอายุคงไว้) ตอน QA บน Dev, ผูก UI นี้กับหน้ารายละเอียดเอกสารของรายโมดูลถ้าต้องการ

### 2026-12-29 — SYS-15: ตั้งระดับขั้นต่ำของ LINE แจ้งเตือนต่อประเภทงานได้

- **สถานะ** โค้ด+migration+เทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production (deploy ต้องรัน `php artisan migrate` ก่อน เพราะเพิ่มคอลัมน์ใหม่)
- **เหตุผล** เกณฑ์ SYS-15 ให้แยกระดับความสำคัญของผู้รับได้ ไม่ใช่จำกัดแค่โควตารายเดือนที่ทำไว้ก่อน ข้อความสำคัญจริง (เช่น เหตุฉุกเฉิน) เคยจมอยู่ในข้อความย่อย — รอบนี้ตั้งขั้นต่ำต่อประเภทงานได้
- **การออกแบบ** [LineAlertLevels](../../docker-php-server/project/app/Support/LineAlertLevels.php) กำหนด 7 หมวดงานพร้อมระดับของข้อความ (เหตุฉุกเฉิน=สูง / มาสาย-ขาดงาน, ใบลารออนุมัติ, งานรออนุมัติ=ปานกลาง / วันหยุด, ใบสมัครงาน, เตือนตารางงาน=ต่ำ) ค่าขั้นต่ำราย tenant เก็บใน `general_settings.line_alert_levels` (JSON, migration `2026_12_29_130000`) ค่ากลางระบบ (parent 0) ใช้เป็นฐาน แล้ว tenant ทับรายหมวด
- **จุดในโค้ด** กรองที่ปลายทางส่ง [LineMessagingService](../../docker-php-server/project/app/Services/LineMessagingService.php) ทั้งสามฟังก์ชัน — ต่ำกว่าขั้นจะไม่เรียก API ของ LINE และบันทึก `blocked=true` ลง `line_message_logs` เป็นหลักฐาน (source ลงท้าย `หมวด:below-minimum`) เห็นในการ์ด "รายการที่ถูกหยุดส่งล่าสุด" ของหน้า line-budget จุดที่ส่งถูกติดหมวด: Incident (web+api), JobApplication (web+api), คำสั่ง cron มาสาย/ขาดงาน, วันหยุด, เตือนตารางงาน, ใบลารออนุมัติ — ส่วน**ข้อความส่วนตัวถึงเจ้าของเรื่อง** (ผลอนุมัติใบลา, การมอบกะ) และหมวดที่ไม่รู้จัก**ไม่ถูกกรอง**เพื่อให้ข่าวสารสำคัญถึงตัวเสมอ หน้าจอตั้งค่าอยู่ที่การ์ดใหม่ในหน้า line-budget (`POST line-budget/alert-levels`, super admin ตั้งค่ากลางทั้งระบบได้)
- **การตรวจสอบ** `php -l` ผ่านทุกไฟล์, `view:cache` ผ่าน, เพิ่ม [LineAlertSeverityTest](../../docker-php-server/project/tests/Feature/LineAlertSeverityTest.php) 7 เทสต์ผ่านหมด (ต่ำกว่าขั้น=ไม่ส่ง+มี log, ผ่านขั้น=ส่งปกติ, ไม่ติดหมวด=ส่งเสมอ, บันทึกค่าและปฏิเสธค่าเกินขอบเขต, หน้าจอแสดงตาราง) และรันชุดที่เกี่ยวข้อง (incident/leave/line/pdf) 36 เคสไม่ถอยหลัง
- **ทำต่อ** migrate บน Dev แล้วลองส่งจริงกับ OA, ขยายรายการหมวดเมื่อมีข้อความประเภทอื่นเพิ่ม, ผูกหน้าจอ General Settings ถ้าต้องการรวมกับที่ตั้งอื่น

### 2026-12-29 — SYS-06: ติดค้นหาและเรียงลำดับฝั่งเซิร์ฟเวอร์ให้รายการหลักที่เหลือ 4 ตาราง

- **สถานะ** โค้ดและเทสต์เสร็จบน branch `development` ยังไม่ขึ้น Dev/Production ไม่มี migration
- **เหตุผล** เกณฑ์ SYS-06 ให้ค้นหาและเรียงลำดับได้ทั้งข้อมูล ไม่ใช่เฉพาะแถวในหน้าที่แสดงอยู่ งานชุดก่อนติดไว้หลายตาราง รอบนี้เพิ่มตารางหลักที่เหลือ: ใบวางบิล (invoice) ใบเสนอราคา (quotation) ศูนย์ยกเลิก (void-manage) และเงินสำรองจ่าย (reserve-money) ใช้ `applyListSearchSort` ใน [helper.php](../../docker-php-server/project/app/Helper/helper.php) ร่วมกับ partial `list-search-form` และ `sortable-th` เช่นเดียวกับตารางที่ทำไว้ก่อน
- **จุดในโค้ด** [InvoiceController](../../docker-php-server/project/app/Http/Controllers/InvoiceController.php) ค้นเลขที่/หมายเหตุ/ชื่อลูกค้า เรียง id เลขที่ วันวางบิล วันครบกำหนด · [QuotationController](../../docker-php-server/project/app/Http/Controllers/QuotationController.php) หน้านี้มีการค้นหาด้วย `q` อยู่แล้วจึงเพิ่มเฉพาะการเรียงฝั่งเซิร์ฟเวอร์ · [VoidManageController](../../docker-php-server/project/app/Http/Controllers/VoidManageController.php) ตรวจด้วย Schema ว่าตารางของโมดูลนั้นมีคอลัมน์ชื่อใด แล้วให้ค้นและเรียงตามคอลัมน์นั้น · [ReserveMoneyController](../../docker-php-server/project/app/Http/Controllers/ReserveMoneyController.php) ส่ง Request ต่อถึง [ReserveMoneyRepository](../../docker-php-server/project/app/Repositories/ReserveMoneyRepository.php) ค้นชื่อผู้ขอ เลขบัญชี ชื่อบัญชี
- **บั๊กที่เจอจากเทสต์** VoidManageController เคยส่งรายการคอลัมน์เป็น list เข้า `applyListSearchSort` ทำให้ชื่อคอลัมน์กลายเป็น `0`,`1`,`2` ใน SQL แก้เป็น map คอลัมน์=>true แล้วมีเทสต์คุม
- **การตรวจสอบ** เพิ่ม [ListSearchSortTest](../../docker-php-server/project/tests/Feature/ListSearchSortTest.php) 6 เทสต์ผ่านหมด (คัดครบทุกหน้า, เรียง asc/desc, คอลัมน์ต้องห้ามไม่หลุดลง SQL, ค้นหาในศูนย์ยกเลิก) และแก้ [ThaiPdfDocumentsTest](../../docker-php-server/project/tests/Feature/ThaiPdfDocumentsTest.php) ที่รันเดี่ยวแล้วล้ม 302 — เพราะ `pdf()` เริ่มตรวจสิทธิ์ตั้งแต่ `bd94722b` แต่ฐานข้อมูลทดสอบเปล่าไม่มีสิทธิ์นั้น (เครื่องจริงได้จาก seeder) จึงเพิ่มสิทธิ์เฉพาะในเทสต์ ผ่าน 7/7; ชุดเทสต์เป้าหมาย 110 เคส เหลือล้มเหลว 2 รายการตรงกับของเดิมบน branch ก่อนแก้ (กลุ่ม seeding/order ของ MarketingAccountingControlsAndAutofillTest) ไม่ใช่ถอยหลัง
- **ทำต่อ** ตารางยาวที่เหลือ (ลูกค้า สัญญา ใบเสร็จ ใบเบิกเงิน) ยังไม่เข้ารูปแบบเดียวกัน, ขึ้น Dev แล้วลองด้วยข้อมูลจริง (ฐานใหญ่อาจต้องดู index), อย่าลืม `view:clear` หลัง sync ตามกับดักที่บันทึกไว้

### 2026-12-29 — deploy: ขึ้น Dev (port 8080) ที่โค้ด merge `2a5f17c` ทั้งเว็บและแอปมือถือ

- **สถานะ** Dev รันโค้ด merge แล้ว (โค้ดใน `/root/anupolsecurity-dev/docker-php-server/project` เป็น bind-mount เข้า container `anupolsecurity-dev` ตรง ๆ) push `development` ขึ้น GitHub ที่ `2a5f17c` แล้ว ยังไม่ขึ้น Production
- **วิธีทำ** backup `files.tar.gz` ที่ `/root/backups/dev-pre-2a5f17c/` → `rsync -az --delete` ยกเว้น `.env`, `storage/` (52G ข้อมูลจริงบน dev), `public/storage`, `node_modules/` → sync ต้นทาง `Mobile/` แล้ว `docker compose build mobile-dev && up -d` เมื่อ 09:34 ไม่ต้อง restart PHP (opcache `validate_timestamps=On`) ไม่ต้อง migrate (ตาราง `migrations` บน `anupol_dev` ครบทุกไฟล์แล้ว)
- **จุดที่ต่างจากเดิม** dev เคยแก้ `composer.json/lock` เองบนเครื่อง (vendor เป็น dompdf v2.0.8) การ sync นี้ทำให้ตรงกับ repo: dompdf v3.1.6 พร้อม `bootstrap/cache/packages.php,services.php` ที่ตรงกับ vendor — ถ้า PDF เพี้ยนจากเดิมให้เทียบกับ backup
- **กับดักที่เจอ** rsync แบบคง mtime (mtime ไฟล์ใหม่แต่เก่ากว่า view cache ที่ compile ตอน QA ของรอบก่อน) ทำให้ Laravel เสิร์ฟ view เก่า — owner เปิด General Settings แล้วไม่เห็น UI วันหยุด แก้ด้วย `docker exec anupolsecurity-dev php artisan view:clear` (29 ธ.ค. 11:1x) **ทุกครั้งที่ sync ไฟล์ขึ้น dev ต้อง view:clear ต่อท้ายเสมอ**
- **การตรวจสอบ** `/` → 302 ไป login, `/login` → 200, `/mobile/` → 200, `RoleController` มีทั้ง middleware remote และ guard ท้องถิ่น, log ไม่มี error ใหม่ (มี 1 บรรทัดเก่า 28 ธ.ค. เรื่องคอลัมน์ `url`)
- **ทำต่อ** owner ทดสอบ SYS-05/holiday และงานคลังบน Dev ด้วยบัญชีจริง, ยังไม่ได้ login ทดสอบจริง, แล้วค่อยพิจารณา Production

### 2026-12-29 — merge: รวม origin/development (คลัง/การตลาด/สิทธิ์ 40 commit) เข้า branch ท้องถิ่น (SYS batch 26 commit)

- **สถานะ** merge แล้วที่ `2a5f17c` push ขึ้น GitHub และ deploy ขึ้น Dev แล้ว (ดูรายการข้างบน)
- **เหตุผล** ทั้งสองฝั่งแก้เรื่องเดียวกันคู่ขนานกัน: การออกเลขเอกสารซ้ำและการกั้นสิทธิ์หน้า role/permission (TOR SYS-02/WH-08) จึงมี conflict 8 ไฟล์ ต้องเลือกแนวทางเดียว
- **ที่ model 4 ตัว** ([GoodsReceipt](../../docker-php-server/project/app/Models/GoodsReceipt.php), [PurchaseOrder](../../docker-php-server/project/app/Models/PurchaseOrder.php), [PurchaseRequest](../../docker-php-server/project/app/Models/PurchaseRequest.php), [StockRequisition](../../docker-php-server/project/app/Models/StockRequisition.php)) ใช้ Concerns `HasRunningNumber` ของฝั่ง remote (อ่าน max + retry เมื่อชน unique) แทน transaction-in-generator ของท้องถิ่น แต่คง trait `AuditableChanges, Voidable` ของ SYS-07 ไว้ด้วยกันทั้งสาม trait
- **RoleController / PermissionController** ใช้ middleware ตรวจสิทธิ์ของฝั่ง remote เป็นด่านเดียว (เทสต์ remote ต้อง assertSessionHas('error') ไม่ใช่ 403) ตัด `abort_unless` ท้องถิ่นที่รันไม่ได้หลัง middleware และตัด escalation-abort ใน store เพราะ `syncPermissions(grantable...)` กรองให้แล้ว คง guards ของท้องถิ่น 2 จุด: ห้ามลบ role ที่มีผู้ใช้, ตรวจ `Auth::check()` กัน null ใน middleware permission
- **API ใบเบิก** ([Api/StockRequisitionController](../../docker-php-server/project/app/Http/Controllers/Api/StockRequisitionController.php)) ใช้ flag `can_approve`/`can_disburse`/`$canActOnReceipt` ของ remote รวมกับวันที่ พ.ศ. ผ่าน `btDate` ของ SYS-20 (ไม่มีเทสต์ใดตรึงรูปแบบวันที่เป็น ค.ศ.)
- **PurchaseOrderController.confirmReceived** ใช้ flow ของ remote ที่ส่งไปออกใบรับของเพื่อบันทึกผลตรวจก่อน (WH-08 กันผู้จัดทำยืนยันเองย้ายไปอยู่ที่ GoodsReceiptController แล้ว) โค้ด confirm ตรงของท้องถิ่นจึงตาย
- **lang json** สะอาด duplicate keys 14 จุดจาก merge (english.json 13, thai.json 1) โดยคงค่าตัวสุดท้ายตามพฤติกรรม `json_decode`
- **การตรวจสอบ** `php -l` ผ่านทั้ง 8 ไฟล์, เทสต์เทียบรายชุดกับ worktree ของ `origin/development` ใน container เดียวกัน: ชุดคลังให้ผล fail เท่ากันทุกตัว (เป็นปัญหา environment ที่บันทึกไว้แล้ว — Auth suite ทำลาย `anupol_test` กลางคัน และรันต้องเติม `-e APP_ENV=testing` เพราะ container ตั้ง APP_ENV=local ทับ phpunit.xml), เทสต์ฝั่งท้องถิ่น (Audit/Holiday/Wave2/Round1/MobileFlow01/wh08-role) เขียวหมด
- **ทำต่อ** รัน `tests/create-test-database.php` ก่อนรัน full suite ครั้งถัดไป (push และ deploy สำเร็จแล้วตามรายการข้างบน)

### 2026-12-29 — สิทธิ์: เซิร์ฟเวอร์ตรวจสิทธิ์จัดการบทบาททุกคำขอ และทดสอบสแกน QR

- **สถานะ** ขึ้น Dev แล้วที่ `bd94722b` ไม่มี migration ยังไม่ขึ้น Production ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-bd94722b`
- **เหตุผล** หน้า `/role` และ `/permission` ซ่อนเฉพาะปุ่ม ผู้ใช้ที่ล็อกอินแล้วทุกคนส่งคำขอตรงเพื่อเพิ่มสิทธิ์ได้ ช่องโหว่นี้มีมาตั้งแต่โค้ดชุดแรก รุ่นที่ยังไม่มี commit นี้จึงมีความเสี่ยงเดียวกัน
- **กฎใหม่** [RoleController](../../docker-php-server/project/app/Http/Controllers/RoleController.php) ตรวจ `create role`, `edit role`, `delete role` มอบได้เฉพาะสิทธิ์ในบทบาทของผู้แก้ไข คงสิทธิ์ที่ผู้แก้ไขมองไม่เห็นไว้ และแก้ได้เฉพาะบทบาทของบริษัทตนเอง [PermissionController](../../docker-php-server/project/app/Http/Controllers/PermissionController.php) ใช้ได้เฉพาะ `super admin`
- **ผลกระทบ** ใช้กับทุกแผนก ไม่ใช่เฉพาะคลัง ผู้ที่เคยแก้บทบาทโดยไม่มีสิทธิ์ข้างต้นจะแก้ไม่ได้แล้ว
- **การตรวจสอบ** เทสต์คลังผ่าน 118/118 เปิดหน้าจอบน Dev เพิ่ม 16 ขั้น (รวม 307/307) ทั้ง 6 บทบาทถูกปฏิเสธ การสแกนใช้กล้องจำลองและรูป 20 ภาพ
- **ทำต่อ** ติดตั้งบน Production และลองสแกนด้วยโทรศัพท์จริงบนเว็บที่เป็น https เพราะ Dev เป็น http เบราว์เซอร์จึงไม่ให้ใช้กล้อง

### 2026-12-29 — คลัง: ของไม่พอต้องจัดซื้อก่อนอนุมัติ และทดสอบแบบเปิดหน้าจอครบทุก Flow

- **สถานะ** ขึ้น Dev แล้วที่โค้ด `523d4a4c` ไม่มี migration และไม่ต้อง build แอปมือถือ ยังไม่ขึ้น Production ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-107bdf2a` และ `/root/backups/dev-pre-523d4a4c`
- **เหตุผล** เดินตาม Draw.io ผ่าน Chrome แบบสลับบัญชีจริง แล้วพบว่าหัวหน้าคลังอนุมัติใบเบิกได้แม้ของไม่พอ และผู้เบิกเห็นยอดคงเหลือในข้อความเตือน ซึ่งผิด WH-03.3
- **อนุมัติใบเบิก** `headApprove` ใน [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php) ไม่ให้ผ่านเมื่อของไม่พอ เว้นแต่ใบเบิกตั้ง `allow_partial_issue` หน้าใบเบิกแสดงรายการที่ขาดเฉพาะผู้ที่ดูแลสต็อก อนุมัติ หรือจัดซื้อ
- **API** `submit` ใน [Api/StockRequisitionController](../../docker-php-server/project/app/Http/Controllers/Api/StockRequisitionController.php) ส่ง `available_qty` และ `shortage_qty` เฉพาะผู้มีสิทธิ์ `manage stock` แอปหรือระบบที่เรียกต้องรับได้เมื่อไม่มีสองช่องนี้
- **สิทธิ์บน Dev** บทบาททดสอบของหัวหน้าคลังขาด `approve uniform buyback` จึงเพิ่มให้ตรงกับบทบาทจริงใน seeder เป็นการแก้ข้อมูลบน Dev ไม่ได้อยู่ในโค้ด
- **การตรวจสอบ** เทสต์คลังผ่าน 117/117 และทดสอบแบบเปิดหน้าจอบน Dev ผ่าน 291/291 ขั้น ครบ Flow 00–04 รวมจ่ายบางส่วน PO ฉุกเฉิน คืนอุปกรณ์ และสิทธิ์
- **ทำต่อ** ติดตั้งบน Production, ตั้งยอดขั้นต่ำของสินค้า, เปิดตัวรันงานตามเวลา และทดสอบสแกนด้วยโทรศัพท์จริง

### 2026-12-29 — คลัง: ปรับให้ตรง Draw.io ทุกกล่องก่อนส่งมอบ

- **สถานะ** ขึ้น Dev แล้วเมื่อ 2026-12-29 ไม่มี migration และไม่ต้อง build แอปมือถือ ยังไม่ขึ้น Production ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-05d8d2cb`
- **เหตุผล** ตรวจ Flow 01–05 ของ Draw.io ทีละกล่อง พบการแจ้งเตือนขาดเกือบทุกขั้น คิวงานบนภาพรวมไม่ครบ และกฎบางข้อไม่ตรงภาพ
- **แจ้งเตือน** ทุกขั้นที่ภาพเขียนว่าแจ้งส่งเข้ากระดิ่งของผู้ที่ต้องทำต่อ `sendToPermissions()` ใน [WarehouseNotifier](../../docker-php-server/project/app/Services/Warehouse/WarehouseNotifier.php) หาผู้รับจากสิทธิ์และไม่ส่งให้ผู้กดเอง ใบขอซื้อและใบสั่งซื้อรวมไว้ที่ [ProcurementNotifier](../../docker-php-server/project/app/Services/Warehouse/ProcurementNotifier.php)
- **ใบขอซื้อ** หัวหน้าคลังลงลายเซ็นคนเดียวก็อนุมัติ ช่องผู้จัดทำและผู้ตรวจสอบไม่บังคับ ไม่อนุมัติใบขอซื้อหรือใบสั่งซื้อต้องมีเหตุผล นำใบขอซื้อกลับไปแก้จะล้างลายเซ็นเดิม และอนุมัติเอกสารแบบร่างไม่ได้
- **ใบสั่งซื้อ** `store` ใน [PurchaseOrderController](../../docker-php-server/project/app/Http/Controllers/PurchaseOrderController.php) รับเฉพาะใบที่อ้างใบขอซื้อที่อนุมัติแล้ว
- **ใบเบิก** แจ้งของผิดหรือขาดต้องกรอกจำนวนที่ได้รับถูกต้อง ต้นทุนในกำไรนับของทดแทนด้วย จัดซื้อเปิดใบขอซื้อจากใบเบิกที่ของไม่พอได้ รับของบางส่วนก็แจ้งผู้เบิก
- **รับซื้อคืน** พนักงานส่งคำขอเองที่ `uniform-return/request` สถานะ `approval_status = requested` คลังตรวจสภาพต่อด้วย `submitBuybackRequest` บนใบเดิม และตรวจชุดของตัวเองไม่ได้ ดู [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php) พนักงานที่ใช้แต่แอปยังต้องให้คลังทำแทน
- **ตรวจนับ** สร้างใบจากหน้าเว็บแล้วระงับรับ–จ่ายของคลังนั้นเสมอ
- **ภาพรวม** [WarehouseDashboardService](../../docker-php-server/project/app/Services/Warehouse/WarehouseDashboardService.php) เพิ่มใบขอซื้อที่รอออกใบสั่งซื้อ เอกสารที่ถูกส่งกลับ และใบนับที่รอการเงินบันทึกบัญชี
- **งานที่ไม่มีใน Draw.io แต่ต้องมีตามเกณฑ์ตรวจรับ** PO ฉุกเฉิน (WH-01.2) และการคืนหรือย้ายอุปกรณ์ (WH-07.2) เปิดใช้เป็นค่าเริ่มต้น ปิดได้ด้วย `WAREHOUSE_EMERGENCY_PO_ENABLED` และ `WAREHOUSE_ASSET_TRANSFER_ENABLED` ใน [config/warehouse.php](../../docker-php-server/project/config/warehouse.php) รายการที่ค้างอยู่ทำต่อจนจบได้ ฟอร์มใบสั่งซื้อที่เปิดโดยไม่มีใบขอซื้อเป็น PO ฉุกเฉินเสมอ
- **งานตามเวลา** เตือนของใกล้หมดใช้ `warehouse:check-low-stock` ทุกวัน 07:30 เซิร์ฟเวอร์ต้องมีตัวรัน `php artisan schedule:run` ทุกนาที และสินค้าต้องตั้งยอดขั้นต่ำมากกว่า 0
- **งานตามเวลาบน Dev** เพิ่ม service `warehouse-scheduler-dev` ใน `docker-compose.yml` ของ Dev รันเฉพาะ `warehouse:check-low-stock` ไม่เปิดงานอื่น
- **การตรวจสอบ** เทสต์คลังผ่าน 115/115 และกดผ่าน Chrome บน Dev ด้วย 6 บทบาทครบ Flow 01–04 การแจ้งเตือนถึงผู้รับทุกขั้น ชุดอื่นใช้ยืนยันงานนี้ไม่ได้ เพราะ `tests/Feature/Auth` หยุดที่ความเข้ากันของ Doctrine DBAL และล้าง `anupol_test` ก่อนหยุด ให้สร้างฐานใหม่ด้วย [create-test-database.php](../../docker-php-server/project/tests/create-test-database.php) หลังรันชุดนั้น
- **ทำต่อ** ทีมคลังกำหนดยอดขั้นต่ำของสินค้า และผู้ดูแล Production ตั้งตัวรันงานตามเวลา

### 2026-12-29 — คลัง: ไม่อนุมัติ PO ฉุกเฉินย้อนหลังได้

- **สถานะ** ขึ้น Dev แล้วเมื่อ 2026-12-29 ที่โค้ด `0c5a62fd` ไม่มี migration และไม่ต้อง build แอปมือถือ ยังไม่ขึ้น Production ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-b6778f7a`
- **เหตุผล** เดิมผู้อนุมัติ PO ฉุกเฉินทำได้เพียงอนุมัติหรือปล่อยค้าง
- **กฎใหม่** [PurchaseOrderController](../../docker-php-server/project/app/Http/Controllers/PurchaseOrderController.php) `reject` รับสถานะ `emergency_pending_approval` ใช้สิทธิ์ `approve emergency purchase order` ต้องระบุเหตุผล ผู้สร้างทำเองไม่ได้ และแจ้งเตือนผู้สร้าง การอนุมัติและไม่อนุมัติล็อกแถว PO จึงสำเร็จได้ผลเดียว
- **หลังไม่อนุมัติ** ถ้ายังไม่มีใบรับของ แก้ไขหรือยกเลิกได้ ถ้ามีใบรับของแล้วแก้รายการไม่ได้แต่ส่งขออนุมัติใหม่ได้ ดู `revisePurchaseOrder` ใน [WarehouseE2eController](../../docker-php-server/project/app/Http/Controllers/WarehouseE2eController.php) ทั้งสองทางกลับไปรออนุมัติย้อนหลัง ไม่เข้าการอนุมัติสองชั้นของ PO ปกติ
- **ผลกระทบ** ของที่รับแล้วยังอยู่ในสต็อก ตั้งหนี้หรือจ่ายเงินไม่ได้จนกว่าจะอนุมัติ ระบบยังไม่มีขั้นตอนคืนของผู้ขายสำหรับกรณีนี้
- **การตรวจสอบ** เทสต์คลังผ่าน 107/107 และกดผ่าน Chrome บน Dev ทั้งก่อนและหลังรับของ รวมบทบาทที่ไม่เห็นปุ่มและการตั้งหนี้ที่ถูกบล็อก (`POPC-12-0005`, `POPC-12-0006`)

### 2026-12-29 — คลัง: แอปมือถือใช้สิทธิ์ใบเบิกชุดเดียวกับเว็บ

- **สถานะ** ขึ้น Dev แล้วเมื่อ 2026-12-29 ที่โค้ด `4265fa21` ไม่มี migration แต่ต้อง build แอปมือถือ ยังไม่ขึ้น Production ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-4265fa21` image มือถือเดิมติด tag `pre-4265fa21`
- **กฎใหม่** [API StockRequisitionController](../../docker-php-server/project/app/Http/Controllers/Api/StockRequisitionController.php) เลิกตรวจ `users.type` เป็น `owner` หรือ `manager` การดูรายการและยืนยันรับแทนใช้ `manage stock requisition` ส่วน รปภ. ทำได้เฉพาะใบของตนเอง การอนุมัติและจ่ายของใช้สิทธิ์เดิม
- **ผลกระทบ** บัญชี `manager` ที่ไม่มี `manage stock requisition` จะดูใบเบิกในแอปไม่ได้ ซึ่งตรงกับเว็บ
- **หน้าจอ** API ส่ง `can_approve` และ `can_disburse` ให้ [StockRequisitionDetail](../../Mobile/src/Employee/controller/StockRequisition/StockRequisitionDetail.tsx) ใช้แสดงปุ่ม และ `can_confirm_receipt` เป็น `false` สำหรับผู้จ่าย เพิ่ม `warehouse head` ใน [employeePortalRoles](../../Mobile/src/Employee/employeePortalRoles.ts) เพื่อให้หัวหน้าคลังเข้าแอปได้
- **ยังไม่มีในแอป** การอนุมัติชั้นผู้บริหารและการไม่อนุมัติ ต้องทำบนเว็บ และ OP ขอเบิกในแอปไม่ได้ เพราะเปิดเฉพาะ รปภ. และสายตรวจ
- **การตรวจสอบ** เทสต์คลังผ่าน 105/105 และกดผ่าน Chrome ที่จอขนาดโทรศัพท์บน Dev ตั้งแต่หัวหน้าคลังอนุมัติ คลังจ่าย จน OP ยืนยันรับใบ `REQ-2569-00094` คนที่ไม่มีสิทธิ์ไม่เห็นปุ่มและเรียก API ตรงได้ 403
- **ทดสอบเพิ่มบน Dev** สายตรวจขอเบิก ขอเกินสต็อก แจ้งของขาด และยืนยันรับในแอปผ่านครบ คลังกดจ่ายพร้อมกันสองเครื่องจ่ายครั้งเดียว ส่งใบเบิกพร้อมกันได้เลขไม่ซ้ำ และคืนอุปกรณ์เข้าคลังผ่านเบราว์เซอร์ได้ทั้งกรณีตรงและชำรุด
- **บน Dev** ยกเลิกใบนับทดสอบ `CNT-12-0001` และ `CNT-12-0002` ที่ระงับคลังแล้ว และเปลี่ยนรหัสบัญชีทดสอบ `test.*` ทั้ง 10 บัญชี
- **ทำต่อ** ผู้ดูแล Production ตรวจข้อมูลเดิมด้วยชุด SQL อ่านอย่างเดียวที่อยู่กับเอกสารคลัง และทดสอบบนโทรศัพท์จริงรวมกล้องสแกน QR

### 2026-12-29 — คลัง: เลขเอกสารไม่ซ้ำ บัญชีส่วนต่างตรวจนับ ข้อความสองภาษา และฐานข้อมูลทดสอบแยก

- **สถานะ** ขึ้น Dev แล้วเมื่อ 2026-12-29 ที่โค้ด `548d7160` ยังไม่ขึ้น Production ซึ่งต้องรัน migration ใหม่ 2 ตัวและ build แอปมือถือ ของเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-548d7160` image มือถือเดิมติด tag `pre-548d7160`
- **เลขเอกสาร** [2026_12_29_110000](../../docker-php-server/project/database/migrations/2026_12_29_110000_add_unique_running_numbers.php) เพิ่ม unique index ถ้าพบเลขซ้ำจะหยุดและแสดงรายการก่อนแก้ตาราง [HasRunningNumber](../../docker-php-server/project/app/Models/Concerns/HasRunningNumber.php) ออกเลขถัดไปแล้วบันทึกใหม่เมื่อเลขชนกัน
- **ตรวจนับ** [2026_12_29_120000](../../docker-php-server/project/database/migrations/2026_12_29_120000_add_variance_value_to_stock_counts.php) เพิ่มล็อต ราคาต่อหน่วย มูลค่าส่วนต่าง และเลขอ้างอิงบัญชี มูลค่าคิดตอนอนุมัติปรับยอดจากจำนวนที่เปลี่ยนจริง × ราคาทุน การเงินบันทึกเลขอ้างอิงที่ `stock-count.accounting` ผ่าน [StockCountService](../../docker-php-server/project/app/Services/StockCountService.php) ล็อตเป็นข้อความที่ผู้นับกรอก ระบบยังไม่แยกสต็อกตามล็อต
- **ภาษา** ข้อความจาก service และสถานะในหน้าคลังแปลได้แล้ว API ใบเบิกและบาร์โค้ดอ่านภาษาจาก header `X-App-Lang` (`th` หรือ `en`) ผ่าน [SetApiLocale](../../docker-php-server/project/app/Http/Middleware/SetApiLocale.php) เฉพาะกลุ่ม route ของคลัง
- **ความเป็นส่วนตัว** ผู้ที่มีเพียงสิทธิ์ใบเบิกเห็นรายการรับซื้อคืนเฉพาะของตนเอง เดิมเห็นราคาและข้อมูลจ่ายเงินของทุกคน ฟอร์มประเมินเปิดได้เฉพาะผู้มี `manage stock` ดู [UniformReturnController](../../docker-php-server/project/app/Http/Controllers/UniformReturnController.php) และภาพรวมคลังของ รปภ. แสดงเฉพาะใบเบิกของตนเอง ดู [WarehouseDashboardService](../../docker-php-server/project/app/Services/Warehouse/WarehouseDashboardService.php)
- **ฐานข้อมูลทดสอบ** [phpunit.xml](../../docker-php-server/project/phpunit.xml) ใช้ `anupol_test` แทน `anupol` เพราะ `tests/Feature/Auth` ใช้ `RefreshDatabase` ซึ่งล้างทั้งฐาน สร้างด้วย [create-test-database.php](../../docker-php-server/project/tests/create-test-database.php) แล้วรัน `php artisan migrate` โดยตั้ง `DB_DATABASE=anupol_test` ถ้ารันเทสต์ Auth ต้องสร้างใหม่
- **การตรวจสอบ** เทสต์คลังผ่าน 103/103 แอปมือถือ build ผ่าน และกดผ่าน Chrome ทั้งในเครื่องและบน Dev ด้วย 6 บทบาทครบ Flow 01–04 รวมการลองทำนอกสิทธิ์และ PO ฉุกเฉิน การสลับภาษาทดสอบในเครื่อง เอกสารทดสอบบน Dev อยู่ในคลัง `E2E-2912` เทสต์ `ExampleTest` ยังไม่ผ่านเพราะหน้าแรก redirect ซึ่งเป็นอยู่ก่อนงานนี้
- **มือถือที่ยังใช้ไม่ได้** `managerList` ใน [API StockRequisitionController](../../docker-php-server/project/app/Http/Controllers/Api/StockRequisitionController.php) รับเฉพาะ `owner` และ `manager` OP และคลังจึงเห็นเมนูแต่ได้ 403 เป็นอยู่ก่อนงานนี้ แก้แล้วในรายการด้านบน
- **ข้อมูลในเครื่อง** ฐาน `anupol` ของผู้พัฒนามีเลขใบเบิกซ้ำหนึ่งคู่ จึงเปลี่ยนเลขใบหลังก่อนรัน migration เครื่องอื่นอาจพบแบบเดียวกัน
- **ทำต่อ** ตรวจเลขซ้ำและใบเดิมบน Production ก่อนขึ้น ทดสอบบนโทรศัพท์จริง และเปลี่ยนรหัสบัญชีทดสอบบน Dev

### 2026-12-29 — คลัง: แก้กฎคลังก่อน Go-Live (อนุมัติใหม่ รับของตาม PO ตรวจนับ ของไม่ครบ และสิทธิ์)

- **สถานะ** ขึ้น Dev แล้วเมื่อ 2026-12-29 ที่โค้ด `9d742640` ยังไม่ขึ้น Production ไฟล์ ฐานข้อมูล และ asset มือถือเดิมบน Dev อยู่ที่ `/root/backups/dev-pre-9d742640` image มือถือเดิมติด tag `pre-9d742640`
- **ใบเบิก** แก้ใบที่อนุมัติแล้วจะกลับไป `submitted` และล้างผลอนุมัติ อนุมัติทั้ง 2 ชั้นต้องลงลายเซ็นและเป็นคนละคน จ่ายบางส่วนต้องเปิด `allow_partial_issue` และการยืนยันรับรอบแรกไม่ปิดใบ ปุ่มจ่ายทดแทนตัดสต็อกจริง ปุ่มขอซื้อของที่ขาดสร้าง PR และคืนยอดค้างจ่าย ดู [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php)
- **จำนวนที่คิดเงิน** เปลี่ยนเป็น `disbursed_qty − shortage_qty` ใน [StockRequisition](../../docker-php-server/project/app/Models/StockRequisition.php)
- **รับของ** [GoodsReceiptService](../../docker-php-server/project/app/Services/GoodsReceiptService.php) ล็อก PO แล้วตรวจยอดคงเหลือทุกครั้ง `received_quantity` หมายถึงของที่ผ่านตรวจเท่านั้น รวมเคลมและพักตรวจแล้วต้องไม่เกิน PO ปุ่มรับของในหน้า PO พาไปหน้าใบรับของแทนการรับเข้าทันที PO ฉุกเฉินปิดหรือจ่ายเงินไม่ได้จนกว่าจะอนุมัติ และการจ่ายเงินต้องแนบหลักฐาน
- **ตรวจนับ** ยอดระบบอ่านใหม่ตอนบันทึกผลนับ `verify()` ไม่ปรับยอดอีกแล้ว เลือกนับเฉพาะรายการได้ และยกเลิกใบได้ (สถานะ `cancelled`)
- **สต็อก** หน้าแก้ไขสินค้าเปลี่ยนจำนวนไม่ได้ และย้ายคลังไม่ได้ถ้ายังมีของ ต้องใช้การโอน
- **รับซื้อคืน** พนักงานกดตกลงเอง หรือผู้อื่นที่ไม่ใช่ผู้ประเมินราคากดแทนพร้อมหลักฐาน เปลี่ยนอัตราหรือจำนวนแล้วต้องตกลงใหม่
- **แจ้งเตือน** งานคลังส่งเข้ากระดิ่งผ่าน [WarehouseNotifier](../../docker-php-server/project/app/Services/Warehouse/WarehouseNotifier.php) เพราะตาราง `notifications` ไม่มีคอลัมน์ผู้รับ
- **เลขเอกสาร** 6 model ใช้ [HasRunningNumber](../../docker-php-server/project/app/Models/Concerns/HasRunningNumber.php) (เลขสูงสุด + 1) ยังไม่มี unique index
- **ตอนขึ้น Production** (บน Dev ทำครบแล้ว) รัน migration [2026_12_29_100000](../../docker-php-server/project/database/migrations/2026_12_29_100000_add_uniform_return_consent_and_paid_amount.php) (เพิ่ม 3 คอลัมน์ใน `uniform_returns`) รัน `WarehousePermissionSeeder` ซึ่งเพิ่มสิทธิ์ให้ Finance, Purchasing, Operations, CEO และ Warehouse Head โดยไม่ถอนสิทธิ์เดิม และ build แอปมือถือ ในเครื่องรันเฉพาะ migration นี้แล้ว
- **การตรวจสอบ** เทสต์คลังผ่าน 98/98 ด้วย PHP 8.2 รวม [WarehouseGoLiveFixTest](../../docker-php-server/project/tests/Feature/Warehouse/WarehouseGoLiveFixTest.php) ชุด HR, Marketing, Patrol และ SiteSurvey ผ่าน 97 ข้าม 31 แอปมือถือ build ผ่าน บน Dev ส่งคำสั่งด้วยบัญชีทดสอบ 6 บทบาทผ่านเส้นทางหลักของ Flow 01–04 แล้ว rollback ผลสิทธิ์และการบล็อกตรงตามกฎ ยังไม่ได้กดผ่านเบราว์เซอร์และมือถือ
- **ข้อมูลเดิมบน Dev** ไม่พบรับเกิน PO เลขซ้ำ หรือใบที่เสี่ยงหักซ้ำ ใบนับ `CNT-12-0001` และ `CNT-12-0002` ยังระงับคลังอยู่
- **ทำต่อ** ตรวจข้อมูลเดิมบน Production ก่อนขึ้น กดทดสอบบนเบราว์เซอร์และมือถือ แล้วจึงเพิ่ม unique index ของเลขเอกสาร มูลค่าส่วนต่างและล็อตของการตรวจนับรอเจ้าของงานตัดสิน

### 2026-12-29 — คลัง: หักเงินเดือนเมื่อการเงินตรวจและผู้เบิกยืนยันรับครบ และเลิกหักกลบค่าชุด

- **สถานะ** ขึ้น Dev พร้อมรายการด้านบนที่โค้ด `9d742640` ไม่มี migration
- **ใบเบิก** การเงินตรวจยอดแล้วใบไม่ปิด สถานะเป็น `deducted` เมื่อการเงินเลือกเดือนแล้วและผู้เบิกยืนยันรับแล้ว ทำขั้นใดก่อนก็ได้ ถ้ามีเรื่องของไม่ครบค้างอยู่ การเงินตรวจยอดไม่ได้ ดู [StockRequisitionE2eService](../../docker-php-server/project/app/Services/StockRequisitionE2eService.php)
- **เงินเดือน** [StockRequisitionPayrollDeductionService](../../docker-php-server/project/app/Services/StockRequisitionPayrollDeductionService.php) หักเฉพาะใบ `deducted` ตาม `payroll_period` (`YYYY-MM`) และจำนวนที่ได้รับจริง ถ้าจ่ายเดือนละสองงวดจะหักในงวดที่มีวันที่ 25 มีผลกับเงินเดือนพนักงาน รปภ. และรายงานกำไรขาดทุน
- **ใบเดิม** สถานะ `none` ยังคิดตามวันที่จ่ายของเหมือนเดิม และส่งเข้าขั้นตอนการเงินไม่ได้ เพื่อกันหักซ้ำ
- **รับซื้อคืนชุด** ลบ route `uniform-return.apply-credit` พนักงานรับเงินผ่านการเงินทางเดียว รายการเดิมที่มี `credit_applied_to_payroll` จ่ายได้เมื่อระบุรายละเอียด ดู [UniformReturnService](../../docker-php-server/project/app/Services/UniformReturnService.php)
- **ต้องตรวจก่อนขึ้น Dev และ Production** สลิปคำนวณยอดใหม่ทุกครั้งที่เปิด ใบ `pending_deduction` ที่เคยอยู่ในสลิปจะหายจากสลิปนั้นและอาจถูกหักซ้ำเมื่อการเงินตรวจ ส่วนใบ `deducted` เดิมจะย้ายไปอยู่เดือนตาม `payroll_period` ให้ไล่ตรวจสองกลุ่มนี้กับงวดที่จ่ายเงินไปแล้ว
- **การตรวจสอบ** เทสต์คลังผ่านในเครื่อง 67 เทสต์ ด้วย PHP 8.2 รวม [WarehousePayrollReceiptOrderTest](../../docker-php-server/project/tests/Feature/Warehouse/WarehousePayrollReceiptOrderTest.php) ยังไม่ได้ทดสอบผ่านเบราว์เซอร์
- **ทำต่อ** ดูรายการ "แก้กฎคลังก่อน Go-Live" ด้านบน

### 2026-12-28 — หน้าเว็บงานสำรวจของสายตรวจบนโทรศัพท์

- **สถานะ** ไม่มี migration ขึ้น Dev ในรอบเดียวกับ commit นี้ ยังไม่ขึ้น Production
- **หัวข้อหน้า** เส้นทางเมนูที่ยาวเคยบีบหัวข้อเป็นหลายบรรทัด [marketing-ui.css](../../docker-php-server/project/public/css/marketing-ui.css) จึงให้เส้นทางเมนูลงบรรทัดใหม่เมื่อจอแคบกว่า 768px มีผลกับทุกหน้าที่ใช้ `.mkt-page`
- **ป้ายสถานะ** ใน [รายการงานสำรวจ](../../docker-php-server/project/resources/views/marketing/workflow/patrol-inbox.blade.php) ป้ายลงบรรทัดใหม่เมื่อที่ไม่พอ จึงไม่ล้นขอบการ์ด
- **การตรวจสอบ** ชุด Marketing, Patrol, SiteSurvey, ThaiPdf และ Client ผ่านในเครื่อง และวัดการแสดงผลที่จอ 320, 360, 390, 768 และ 1440px

### 2026-12-28 — แจ้งเตือนไม่ซ้ำ ใบเสนอราคาจบหน้าเดียว ชื่อขั้นตอนในประวัติ และขึ้นแอปมือถือบน Dev

- **สถานะ** ไม่มี migration ยังไม่ขึ้น Production
- **แจ้งเตือน** ขั้นตอนการตลาดส่งตามชื่อบทบาทจริงเท่านั้น บัญชีทดสอบได้รับผ่าน `users.type` จึงไม่ต้องส่งชื่อ `Test - …` ซ้ำอีก ถ้าผู้สร้างเอกสารอยู่ในบทบาทที่ได้รับแล้ว ให้ส่งบทบาทนั้นเป็นอาร์กิวเมนต์สุดท้ายของ `notifyUser()` ใน [MarketingWorkflowLogService](../../docker-php-server/project/app/Services/Marketing/MarketingWorkflowLogService.php) เพื่อไม่ให้ได้สองรายการ
- **PDF ใบเสนอราคา** [document-pdf](../../docker-php-server/project/resources/views/quotation/document-pdf.blade.php) ลดระยะขอบและช่องว่าง และกำหนดความกว้างคอลัมน์ที่ช่องข้อมูลเพราะ dompdf ไม่อ่านจาก `<col>` ทำให้ 5 รายการทั่วไปพร้อมหมายเหตุ 5 บรรทัดจบในหน้าเดียว (ชื่อตำแหน่งที่ยาวสองบรรทัดได้ 3 รายการ) ถ้ายาวกว่านั้นหมายเหตุท้ายเอกสารจะย้ายไปหน้าใหม่ทั้งชุด
- **ประวัติการดำเนินงาน** [workflow-timeline](../../docker-php-server/project/resources/views/marketing/partials/workflow-timeline.blade.php) มีชื่อครบทุกขั้นตอน เทสต์จะล้มเมื่อเพิ่มขั้นตอนใหม่โดยไม่ใส่ชื่อ
- **หน้าจอ** ฟอร์มและรายละเอียดลูกค้ามีคำแปลอังกฤษครบ ตารางลูกค้าเป้าหมายพอดีจอ 1440px หน้าเข้าสู่ระบบไม่เรียก `backend-font.js` เมื่อไม่มีไฟล์
- **แอปมือถือ** การแก้ป้ายสถานะใน `11028adc` ยังไม่เคยขึ้น Dev จนถึงรอบนี้ และรายการงานสำรวจยังกว้างเกินจอเมื่อที่อยู่ยาว จึงให้ [รายการ](../../Mobile/src/Employee/controller/PatrolSurvey/PatrolSurveyList.tsx) และ [รายละเอียด](../../Mobile/src/Employee/controller/PatrolSurvey/PatrolSurveyDetail.tsx) กว้างเท่าพื้นที่จอ
- **วิธีขึ้นแอปมือถือบน Dev** ใน `/root/anupolsecurity-dev` รัน `docker compose up -d --no-deps --build mobile-dev` แล้วคัดลอก `/usr/share/nginx/html/assets/` จาก container `anupol-mobile-dev` ไปไว้ใน `docker-php-server/project/public/mobile/assets/` เพราะ nginx ของ Dev อ่านไฟล์ assets จากที่นั่น ถ้าไม่คัดลอกแอปจะขึ้นหน้าว่าง Production ต้อง build แอปมือถือเช่นกัน และต้องตรวจการตั้งค่า nginx ของ Production ก่อนว่าอ่าน assets จากที่ใด
- **การตรวจสอบ** ชุด Marketing, SiteSurvey, PatrolSiteSurvey และ ThaiPdf ผ่านในเครื่อง 98 เทสต์ ขึ้น Dev แล้วเมื่อ 2026-12-28 และทดสอบบนเบราว์เซอร์จริงผ่านทั้ง workflow ตั้งแต่ใบสำรวจถึงการเงินสร้างใบวางบิลแบบชุด รวมหน้าสำรวจบนมือถือที่จอ 360px ลบข้อมูลทดสอบแล้ว

### 2026-12-28 — วงเงินรับผิดใน PDF สัญญา ล็อกสัญญาหลังอนุมัติรอบใหม่ สิทธิ์พิมพ์ของสายตรวจ เมนู HR และคำแปลที่ค้าง

- **สถานะ** ขึ้น Dev แล้วที่โค้ด `48d3a325` และทดสอบซ้ำบนเว็บผ่านทั้ง 4 จุด ไม่มี migration ยังไม่ขึ้น Production ไฟล์เดิมบน Dev อยู่ที่ `/root/backups/dev-pre-48d3a325`
- **ที่มา** ทดสอบทั้งสายงานบน Dev ด้วย 8 บทบาทแล้วพบ 4 จุด
- **วงเงินรับผิดข้อ 3.7** เดิมพิมพ์ 50,000 บาทตายตัว ตอนนี้ใช้ค่าที่บันทึกในสัญญาผ่าน `liabilityCapText()` ใน [SecurityEmploymentContract](../../docker-php-server/project/app/Models/SecurityEmploymentContract.php) ค่า 0 ใช้ 50,000 ตามแบบมาตรฐาน **ก่อนขึ้น Production** ให้ตรวจสัญญาที่ `liability_cap_amount` ไม่ใช่ 50,000 เพราะหน้าพิมพ์จะแสดงตามค่านั้น ไฟล์ PDF ที่สร้างไว้แล้วไม่เปลี่ยนจนกว่าจะบันทึกหรืออนุมัติใหม่
- **ลูกค้าขอแก้ไขสัญญา** เมื่อส่งตรวจใหม่ `customer_sign_status` กลับเป็น `pending` ใน [MarketingWorkflowController](../../docker-php-server/project/app/Http/Controllers/Marketing/MarketingWorkflowController.php) และ `isApprovalLocked()` ล็อกทุกสัญญาที่ผู้บริหารอนุมัติแล้ว สัญญาเดิมที่ค้าง `approved` กับ `revision_requested` จะล็อกด้วย ถ้าต้องแก้ให้บันทึกว่าลูกค้าขอแก้ไขอีกครั้ง
- **สิทธิ์** สายตรวจพิมพ์ใบสำรวจที่มอบหมายให้ตัวเองได้ ใบอื่นยังต้องมี `manage site survey info` เมนูตารางงานแสดงเฉพาะผู้มี `manage scheduling` ตรงกับสิทธิ์ของหน้า HR จึงไม่เห็นเมนูนี้
- **คำแปล** ปุ่มและข้อความของ DataTables มาจาก `dataTableTexts` ใน [footer](../../docker-php-server/project/resources/views/admin/footer.blade.php) ลิงก์ท้ายหน้าแปลจากชื่อหน้าในฐานข้อมูล
- **ต้องอัปโหลดเอง** `public/js/custom.js` ถูก `.gitignore` ตัดออก จึงไม่มากับ git ถ้าไม่อัปโหลด ปุ่ม DataTables จะเป็นภาษาไทยเหมือนเดิมแต่ใช้งานได้
- **การตรวจสอบ** ชุด Marketing, SiteSurvey, PatrolSiteSurvey และ ThaiPdf ผ่านในเครื่อง 93 เทสต์ เทสต์ใหม่ 4 เทสต์อยู่ใน [MarketingWorkflowRoleGuardTest](../../docker-php-server/project/tests/Feature/MarketingWorkflowRoleGuardTest.php)

### 2026-12-28 — เก็บงานละเอียด 5 จุด (เลขที่สัญญา, Modal ใบวางบิลชุด, PDF ใบวางบิล, ฟอร์มลูกค้า, ป้ายสถานะมือถือ)

- **สถานะ** แก้ครบ 5 จุดแล้วและขึ้น Dev (`http://45.136.237.141:8080`) ไม่มี migration ยังไม่ขึ้น Production
- **เลขที่สัญญา (`document_sequences`)** [SecurityEmploymentContract::generateContractNo](../../docker-php-server/project/app/Models/SecurityEmploymentContract.php) ตรวจเลขลำดับสูงสุดที่มีอยู่จริงในปี พ.ศ. นั้นก่อนออกเลขถัดไป และปรับ `document_sequences.last_number` ให้ทันเสมอเพื่อไม่ให้ชนเลขเดิมหรือตกไปออกเลขสุ่ม พร้อม sync ตัวนับบน Dev แล้ว
- **แก้ตามหลัง** รอบแรก (`11028adc`) อ้างคอลัมน์ `period` ซึ่งไม่มีในตาราง คอลัมน์จริงชื่อ `period_key` ทำให้สร้างสัญญาได้ error 500 ทุกครั้งและเทสต์ล้ม 5 จาก 89 แก้ชื่อคอลัมน์แล้ว ชุด Marketing, SiteSurvey, PatrolSiteSurvey และ ThaiPdf ผ่าน 89 เทสต์ ให้รันชุดนี้ก่อนขึ้น Dev ทุกครั้งที่แตะการออกเลข
- **ยืนยันก่อนออกใบวางบิลชุด** [batch-create](../../docker-php-server/project/resources/views/invoice-new/batch-create.blade.php) เพิ่ม [confirm-submit-modal](../../docker-php-server/project/resources/views/marketing/partials/confirm-submit-modal.blade.php) แสดงจำนวนสัญญาและยอดรวมสุทธิก่อนกดสร้างใบวางบิล
- **PDF ใบวางบิลบรรทัดเดี่ยว** [billing-pdf](../../docker-php-server/project/resources/views/layouts/billing-pdf.blade.php) แสดงจำนวน ราคาต่อหน่วย และจำนวนเงินสำหรับรายการที่ไม่มีรายการย่อย (`children->isEmpty()`)
- **ฟอร์มลูกค้า 2 ภาษา** [clients/create](../../docker-php-server/project/resources/views/clients/create.blade.php) และ [clients/edit](../../docker-php-server/project/resources/views/clients/edit.blade.php) แปลตัวเลือก `Pending` / `Runing` / `Completed` เป็นไทย/อังกฤษตามภาษาที่ใช้งานโดยคงค่า DB เดิม
- **ป้ายสถานะมือถือสายตรวจ** [PatrolSurveyList](../../Mobile/src/Employee/controller/PatrolSurvey/PatrolSurveyList.tsx) และ [PatrolSurveyDetail](../../Mobile/src/Employee/controller/PatrolSurvey/PatrolSurveyDetail.tsx) เพิ่ม `flexWrap: "wrap"` และ `maxWidth: "100%"` ให้ `Chip` สถานะตัดบรรทัดได้ไม่ล้นขอบจอ

### 2026-12-28 — ปุ่มยืนยันที่มองไม่เห็น ตารางอุปกรณ์สายตรวจ เทสต์สัญญาที่ถูกตีกลับ และคู่มือการตลาด v25.1

- **สถานะ** แก้หน้าจอขึ้น Dev แล้วที่โค้ด `3ebcbda3` ไม่มี migration ยังไม่ขึ้น Production
- **ปุ่ม** ปุ่มส่งตรวจและอนุมัติเป็นตัวอักษรขาวบนพื้นขาว เพราะ CSS ของธีมจับแอตทริบิวต์ `data-action` แก้ด้วยกฎ `.mkt-page .btn[data-action]` ใน `marketing-ui.css` ปุ่มใหม่ที่ใช้ `data-action` ต้องอยู่ใน `.mkt-page`
- **ตารางอุปกรณ์** ช่องจำนวนใน [ฟอร์มสำรวจของสายตรวจ](../../docker-php-server/project/resources/views/marketing/v24/patrol-survey-form.blade.php) เคยถูกบัง ตอนนี้เห็นครบ
- **เทสต์** [MarketingWorkflowRoleGuardTest](../../docker-php-server/project/tests/Feature/MarketingWorkflowRoleGuardTest.php) เพิ่มกรณีผู้บริหารส่งสัญญากลับ การตลาดแก้ และต้องผ่านหัวหน้าการตลาดอีกครั้ง (CMK-21, 22) ชุด Marketing, SiteSurvey, PatrolSiteSurvey และ ThaiPdf ผ่านในเครื่อง 89 เทสต์
- **คู่มือ** คู่มือผู้ใช้ เอกสาร E2E และ UAT v25 ปรับตาม CMK-01 ถึง CMK-25 พร้อมภาพใหม่จาก Dev 96 ภาพ และ PDF อยู่ในโฟลเดอร์เอกสารการตลาดนอก repo ชุดเดิมอยู่ใน `_archive` ของโฟลเดอร์นั้น
- **ข้อมูลตัวอย่างบน Dev** เหลือเอกสารตัวอย่าง 2 ชุดของ "บริษัท ตัวอย่างคู่มือ จำกัด" และลายเซ็นตัวอย่างของบัญชีทดสอบหัวหน้าการตลาดกับผู้บริหาร
- **พบแต่ยังไม่ได้แก้** เลขที่สัญญาบน Dev ออกเป็นเลขสุ่มเพราะตัวนับใน `document_sequences` ตามหลังเลขที่มีอยู่ ให้ตรวจตัวนับก่อนขึ้น Production หน้าออกใบวางบิลหลายรายการไม่มีหน้าต่างยืนยัน PDF ใบวางบิลไม่แสดงจำนวนและราคาในบรรทัดที่ไม่มีรายการย่อย ฟอร์มลูกค้ายังมีคำอังกฤษ เช่น `Pending` และหน้างานสายตรวจบนมือถือมีป้ายสถานะล้นขอบ

### 2026-12-28 — PDF ภาษาไทยทุกใบใช้ตัวสร้างเดียวกัน และเพิ่ม intl ใน Docker image

- **สถานะ** ขึ้น Dev แล้วที่โค้ด `2d0fd87a` ไม่มี migration ยังไม่ขึ้น Production ไฟล์เดิมบน Dev อยู่ที่ `/root/backups/dev-pre-ef30f007`
- **ผลบน Dev** ดาวน์โหลด PDF ใบเสนอราคา ใบวางบิล ใบเสร็จ รายงาน 2 ฉบับ และใบตกลงอัตราค่าจ้างได้ 200 ทุกใบ แก้ข้อความล้นขอบใน PDF สัญญาจ้างพนักงานที่พบระหว่างตรวจแล้ว
- **ตัวสร้าง PDF** รายงานสัญญากับการวางบิล สัญญาใกล้หมดอายุ ใบตกลงอัตราค่าจ้าง ใบวางบิล ใบเสร็จ สัญญาจ้างพนักงาน และใบกำหนดหน้าที่งาน เปลี่ยนมาใช้ `ThaiPdfService::fromView()` ใน [ThaiPdfService](../../docker-php-server/project/app/Services/ThaiPdfService.php) ไม่มีโค้ดใน `app` ที่เรียก `Pdf::loadView` ตรงแล้ว
- **ใบวางบิลและใบเสร็จ** เดิม PDF ใช้หน้าพิมพ์ที่มีเมนูและสคริปต์ของเว็บติดมาด้วย ตอนนี้ใช้ `document-pdf` ของแต่ละโมดูลที่ต่อจาก [billing-pdf](../../docker-php-server/project/resources/views/layouts/billing-pdf.blade.php) หน้าพิมพ์บนเว็บไม่เปลี่ยน ถ้าแก้รูปแบบเอกสารต้องแก้ทั้งหน้าพิมพ์และ PDF เลขที่ที่มี `/` เปลี่ยนเป็น `-` ในชื่อไฟล์
- **ฟอนต์** [print-style](../../docker-php-server/project/resources/views/marketing/partials/print-style.blade.php) เลือก `Anupol Thai` เมื่อเป็น PDF และรับ `landscape` สำหรับรายงานแนวนอน โฟลเดอร์ฟอนต์สำรองใช้ได้แม้ `storage/fonts` เดิมเขียนไม่ได้แต่มีรายการฟอนต์ค้างอยู่
- **Docker** เพิ่ม `libicu-dev` และ `intl` ใน [Dockerfile หลัก](../../docker-php-server/Dockerfile) และ [docker-php](../../docker-php/Dockerfile) build ชุดหลักในเครื่องผ่านและตัดคำไทยได้ถูกต้อง ชุด `docker-php` ยังไม่ได้ build
- **ต้อง rebuild image บน Dev และ Production เมื่อ deploy รอบถัดไป** ด้วย `docker compose build` แล้ว `up -d` ในโฟลเดอร์ของเครื่องนั้น การอัปโหลดไฟล์อย่างเดียวไม่ได้ `intl` ระหว่างนี้ PDF ใช้การตัดบรรทัดแบบสำรอง โฟลเดอร์ compose ชื่อเดียวกันจะได้ชื่อ image เดียวกัน ให้ตรวจชื่อ project และ image ก่อน build เพื่อไม่ให้ทับของอีกเครื่อง
- **การตรวจสอบ** ชุด Marketing, SiteSurvey, PatrolSiteSurvey และ [ThaiPdfDocumentsTest](../../docker-php-server/project/tests/Feature/ThaiPdfDocumentsTest.php) ผ่าน 88 เทสต์ เทสต์ใหม่สร้าง PDF ทุกใบโดยเริ่มจากไม่มี `storage/fonts` และล้มถ้ามีโค้ดเรียก dompdf ตรง เปิดดู PDF ที่ได้แล้ว
- **ข้อจำกัด** PDF สัญญาจ้างพนักงานและใบกำหนดหน้าที่งานที่สร้างไว้ก่อนหน้ายังเป็นไฟล์เดิมจนกว่าจะบันทึกใหม่ `ContractUserAutoSignedPdfService` ยังลบไฟล์ที่คนอัปโหลดเองเมื่อสร้าง PDF ใหม่ ต่างจากสัญญาว่าจ้างที่กันไว้แล้ว

### 2026-12-28 — จำนวนคนในบันทึกแนบท้าย PDF ใบเสนอราคาและสัญญาภาษาไทย และคำแปลส่วนการตลาด

- **สถานะ** ขึ้น Dev แล้วที่โค้ด `e48037fd` ยังไม่ขึ้น Production ไม่มี migration
- **ก่อนขึ้นเครื่องอื่น** ต้องติดตั้งไลบรารีตาม `composer.lock` ด้วย Dev เคยไม่มี `barryvdh/laravel-dompdf` ใน `vendor` ดาวน์โหลด PDF จึงได้ 500 ตอนนี้ติดตั้งแล้ว ของเดิมทั้งโค้ด ฐานข้อมูล และ `vendor` อยู่ที่ `/root/backups/dev-pre-e48037fd` บน Dev ให้ตรวจ Production เรื่องเดียวกันก่อนขึ้น
- **จำนวนคน** ฟอร์มแก้ไขสัญญาเก็บจำนวนคนใน `items` และตั้ง `head_count`/`guard_count` เป็น 0 [ContractAddendumController](../../docker-php-server/project/app/Http/Controllers/Marketing/ContractAddendumController.php) จึงใช้ `contractedHeadcount()` แทน บันทึกแนบท้ายเดิมที่เก็บเป็น 0 ไว้แล้วไม่ได้แก้ย้อนหลัง
- **PDF เดิมใช้งานไม่ได้** ภาษาไทยเป็นกล่องเพราะฟอนต์ไม่มีตัวไทย ข้อความยาวล้นขอบ และ `@php(...)` ที่อยู่ไฟล์เดียวกับ `@endphp` ทำให้โค้ด Blade หลุดออกมาในช่องลายเซ็น
- **ตัวสร้าง PDF** ใช้ `ThaiPdfService::fromView()` ใน [ThaiPdfService](../../docker-php-server/project/app/Services/ThaiPdfService.php) กับเอกสารไทยทุกใบ คู่กับ `font-family: "Anupol Thai"` คลาสนี้ลงทะเบียน `public/fonts/angsa.ttf` แทรกจุดตัดคำ ยกวรรณยุกต์ที่ซ้อนสระบน และสร้าง `storage/fonts` เองเมื่อไม่มี ถ้าเขียนไม่ได้จะใช้โฟลเดอร์ชั่วคราวของเครื่อง
- **ลายเซ็นใน PDF สัญญา** [MarketingWorkflowController](../../docker-php-server/project/app/Http/Controllers/Marketing/MarketingWorkflowController.php) สร้าง PDF ใหม่ทุกครั้งที่ประทับหรือล้างลายเซ็น เดิมสร้างเฉพาะตอนบันทึกฟอร์ม และระบบไม่เขียนทับไฟล์ที่คนอัปโหลดเอง (ชื่อไม่ขึ้นต้นด้วย `auto-sec-`)
- **คำแปล** เติมคีย์ที่ขาดใน `thai.json` และ `english.json` ของส่วนการตลาด `clients/index` และ `invoice-new/batch-create` จาก 66 เหลือ 0 รวมชื่อสถานะ บทบาท และช่องทางที่แปลจากค่าในระบบ เนื้อสัญญาแสดงภาษาไทยเสมอแม้ผู้ใช้เลือกภาษาอังกฤษ
- **การตรวจสอบ** ชุด Marketing, SiteSurvey และ PatrolSiteSurvey ผ่านในเครื่อง 82 เทสต์ เทสต์ใหม่ใน [MarketingWageAddendumAndRevisionTest](../../docker-php-server/project/tests/Feature/MarketingWageAddendumAndRevisionTest.php) ล้มเมื่อใช้โค้ดเดิม เปิดดู PDF ใบเสนอราคาและสัญญาที่มีลายเซ็นครบทุกหน้าแล้ว และเทสต์ PDF ผ่านเมื่อไม่มี `storage/fonts`
- **ข้อจำกัด** คัดลอกหรือค้นข้อความใน PDF แล้ววรรณยุกต์บนสระบนจะหายไป หัวข้อไม่เป็นตัวหนาเพราะมีไฟล์ฟอนต์น้ำหนักเดียว บันทึกแนบท้ายฉบับถัดไปยังไม่นับจำนวนจากฉบับก่อนที่อนุมัติแล้ว
- **ผลบน Dev** อนุมัติเอกสารทดสอบผ่านเว็บด้วยบัญชีหัวหน้าการตลาดและผู้บริหาร แล้วดาวน์โหลดใบเสนอราคาและสัญญาได้ 200 เปิดดูครบทุกหน้า ภาษาไทยและลายเซ็นขึ้นถูกต้อง ลบเอกสารทดสอบแล้ว PHP บน Dev ไม่มีส่วนเสริม `intl` จึงตัดบรรทัดหน้าสระนำแทนการตัดตามคำ บางบรรทัดสั้นหรือตัดกลางวลี
- **งานต่อ** PDF สัญญาที่สร้างไว้ก่อนหน้าจะยังเป็นไฟล์เดิมจนกว่าจะบันทึกหรืออนุมัติใหม่

### 2026-12-28 — กันบทบาทและสถานะทุกคำสั่งในขั้นตอนการตลาด ผูกใบสำรวจใหม่กับใบเสนอราคาเดิม และหน้าต่างยืนยัน

- **เหตุผล** ตรวจเทียบแผนผังงานแล้วพบว่าหลายคำสั่งรับได้ทุกบทบาท เช่น สายตรวจอนุมัติผลสำรวจของตัวเอง และส่งมอบงานได้ตั้งแต่สัญญายังเป็นร่าง
- **บทบาท** `isMarketingStaff()` และ `isOperationsStaff()` ใน [MarketingWorkflowLogService](../../docker-php-server/project/app/Services/Marketing/MarketingWorkflowLogService.php) เป็นจุดเดียวที่ตัดสินว่าใครทำได้ ทั้งในหน้าจอและ [MarketingWorkflowController](../../docker-php-server/project/app/Http/Controllers/Marketing/MarketingWorkflowController.php) บทบาทผิดได้ 403 `manager` นับเป็นฝ่ายปฏิบัติการ เจ้าของระบบทำได้ทุกคำสั่ง การส่งตรวจ บันทึกผลลูกค้า สร้างสัญญาจากใบเสนอราคา และบันทึกการลงนามเป็นของฝ่ายการตลาดเท่านั้น
- **สถานะ** ตรวจผลสำรวจได้หลังสายตรวจส่งผล เปลี่ยนผลตอบรับลูกค้าไม่ได้เมื่อมีสัญญาที่ยังใช้งาน วางบิล ขอกำลังพล และเบิกอุปกรณ์ได้หลังลูกค้าลงนาม กฎนี้ใช้กับ `site-survey-info.accept-schedule`, `submit-result` และใบขอกำลังพลที่ผูกสัญญาด้วย
- **สำรวจใหม่** ฟอร์มสำรวจรับ `quotation_id` เฉพาะใบเสนอราคาที่ `needs_resurvey` เมื่อฝ่ายปฏิบัติการอนุมัติผล ใบเสนอราคาเดิมจะเปลี่ยนไปอ้างอิงใบสำรวจใหม่ ถ้ายังแก้ไขได้และไม่มีสัญญา
- **หน้าต่างยืนยัน** include [confirm-submit-modal](../../docker-php-server/project/resources/views/marketing/partials/confirm-submit-modal.blade.php) แล้วใส่ `data-confirm-title`, `-desc`, `-label`, `-class` ที่แท็ก form
- **การตรวจสอบ** [MarketingWorkflowRoleGuardTest](../../docker-php-server/project/tests/Feature/MarketingWorkflowRoleGuardTest.php) ยิงทุกคำสั่งข้างต้นด้วย 8 บทบาท ชุด Marketing, SiteSurvey และ PatrolSiteSurvey ผ่านในเครื่อง และลองหน้าต่างยืนยันบนเบราว์เซอร์แล้วที่หน้ามอบหมายสายตรวจและใบเบิกอุปกรณ์ ไม่มี migration
- **งานต่อ** ขึ้น Production ตามรอบถัดไปเมื่อได้รับอนุมัติ

### 2026-12-28 — กันบัญชีลูกค้าออกจากหน้าภายในของฝ่ายการตลาดและฝ่ายปฏิบัติการ

- **เหตุผล** บัญชีลูกค้าใช้ `parent_id` เดียวกับบริษัท จึงเปิดเอกสารของลูกค้ารายอื่น ข้อตกลงค่าแรง บันทึกแนบท้าย และรายชื่อลูกค้าได้จากลิงก์
- **สิ่งที่เปลี่ยน** middleware `staff` ([StaffOnly](../../docker-php-server/project/app/Http/Middleware/StaffOnly.php)) ตอบ 403 ให้บัญชีลูกค้าใน route กลุ่ม `marketing/*` และ `operations/*` ยกเว้น `marketing/notifications` route ใหม่ในกลุ่มนี้ต้องใส่ `staff` ด้วย เทสต์จะล้มถ้าลืม
- **การตรวจสอบ** ไล่เปิดทุกหน้า GET ในกลุ่มด้วยบัญชีลูกค้าในเครื่อง และชุด Marketing, SiteSurvey, PatrolSiteSurvey ผ่าน ไม่มี migration
- **งานต่อ** ขึ้น Production ตามรอบถัดไปเมื่อได้รับอนุมัติ

### 2026-12-28 — ปิดการเผยแพร่สัญญาจากฟอร์ม และซ่อนราคาจากฝ่ายที่ไม่เกี่ยวข้อง

- **สถานะ** ทดสอบในเครื่องแล้ว ไม่มี migration
- **การเผยแพร่** ผู้ใช้ตัดสินให้เผยแพร่ได้หลังผู้บริหารอนุมัติและลูกค้าลงนามเท่านั้น [SecurityEmploymentContractController](../../docker-php-server/project/app/Http/Controllers/SecurityEmploymentContractController.php) ปฏิเสธสถานะเผยแพร่จากฟอร์มสร้างและแก้ไขตาม `canBePublished()` สัญญาใหม่จึงเป็นร่างเสมอและไม่สร้างใบวางบิลอัตโนมัติ การเงินออกใบจากหน้าออกใบวางบิล สัญญาเดิมที่เผยแพร่แล้วแก้ไขได้ตามปกติ
- **ราคา** `canViewDocumentPrices()` ใน [User](../../docker-php-server/project/app/Models/User.php) กำหนดผู้เห็นราคาในหน้าใบเสนอราคาและสัญญาของการตลาด HR คลัง และสายตรวจเห็นข้อมูลอื่นแต่ไม่เห็นราคา การเงินยังเห็นเพื่อวางบิล ฝ่ายปฏิบัติการยังเห็นเพราะมีสิทธิ์ดูสัญญา
- **การตรวจสอบ** ชุด Marketing, SiteSurvey และ PatrolSiteSurvey ผ่านในเครื่อง รวมกรณีใหม่ใน [MarketingSignatureListAndPreviewTest](../../docker-php-server/project/tests/Feature/MarketingSignatureListAndPreviewTest.php)
- **งานต่อ** ทำต่อแล้วในรายการด้านบน

### 2026-12-28 — ลายเซ็นผู้อนุมัติ รายการใบเสนอราคา ตัวอย่างเอกสารอ้างอิง (CMK-10, 11, 13) และปิดช่องว่างการเผยแพร่สัญญา

- **สถานะ** เสร็จ ขึ้น Dev แล้วที่ commit `5de0519a` ยังไม่ขึ้น Production
- **Deploy** รัน migration เพิ่มคอลัมน์ [2026_12_28_200000](../../docker-php-server/project/database/migrations/2026_12_28_200000_add_e_signature_and_quotation_creator.php) (`users.e_signature_path`, `quotations.created_by`) แล้วล้าง cache บน Dev รันครบแล้ว โฟลเดอร์ Dev ไม่ใช่ git repo จึงส่งเฉพาะไฟล์ที่เปลี่ยนหลังเทียบกับประวัติ git สำรองฐานข้อมูลและไฟล์เดิมไว้ใน `/root/backups/dev-pre-5de0519a`
- **ลายเซ็น** [ApproverSignatureService](../../docker-php-server/project/app/Services/Marketing/ApproverSignatureService.php) เก็บลายเซ็นประจำตัวบน disk `local` และคัดลอกลงเอกสารเมื่อเจ้าของกดอนุมัติ ล้างออกเมื่อส่งกลับแก้หรือออกฉบับแก้ไข สัญญาประทับเฉพาะเมื่อชื่อผู้ลงนามว่างหรือตรงกับผู้อนุมัติ คนอื่นแก้ช่องลายเซ็นผู้อนุมัติได้ 403 ผู้ใช้จัดการได้ที่ `profile/signature` ขณะสวมสิทธิ์ผู้อื่นใช้ไม่ได้
- **ลำดับอนุมัติ** อนุมัติหรือส่งกลับได้เฉพาะเอกสารที่รอขั้นของตน ส่งสัญญาให้ลูกค้าและบันทึกการลงนามได้หลังผู้บริหารอนุมัติ และ `confirmAndOpenSite` ต้องอนุมัติและลงนามแล้ว (`canOpenSite()`)
- **รายการใบเสนอราคา** [quotation/index](../../docker-php-server/project/resources/views/quotation/index.blade.php) ค้นหา กรองวันที่ และแบ่งหน้าที่เซิร์ฟเวอร์ กลุ่มสถานะใช้ `listStatusKey()` ใน [Quotation](../../docker-php-server/project/app/Models/Quotation.php) ใบเก่าไม่มีผู้สร้าง จึงแสดงผู้ส่งตรวจคนแรกหรือ `-`
- **ตัวอย่างเอกสาร** ใส่ `data-ref-preview` ที่ลิงก์และ include [reference-preview-modal](../../docker-php-server/project/resources/views/marketing/partials/reference-preview-modal.blade.php) ข้อมูลมาจาก [ReferencePreviewController](../../docker-php-server/project/app/Http/Controllers/Marketing/ReferencePreviewController.php)
- **การตรวจสอบ** ชุด Marketing, SiteSurvey และ PatrolSiteSurvey ผ่านในเครื่อง รวม [MarketingSignatureListAndPreviewTest](../../docker-php-server/project/tests/Feature/MarketingSignatureListAndPreviewTest.php) เปิดหน้าหลักครบ 8 บทบาท และดูรายการ ตัวอย่างเอกสาร กับหน้าลายเซ็นบนเบราว์เซอร์ภาษาไทยแล้ว บน Dev เปิดหน้าที่แก้ด้วยบัญชีทดสอบ 8 บทบาทได้ผลตามสิทธิ์และไม่มี error ใหม่ใน log ยังไม่ได้ดูหน้าจอภาษาอังกฤษและ PDF ที่ประทับลายเซ็น
- **งานต่อ** ทำต่อแล้วในรายการด้านบน

### 2026-12-28 — ปิดช่องว่างกฎอนุมัติการตลาด (CMK-07, 18, 19, 20) และล็อกสัญญาที่อนุมัติแล้ว

- **สถานะ** เสร็จและขึ้น Dev แล้วพร้อม commit `5de0519a` ไม่มี migration
- **ใบเสนอราคา** ใน [MarketingWorkflowController](../../docker-php-server/project/app/Http/Controllers/Marketing/MarketingWorkflowController.php) เปิดฉบับแก้ไขได้เมื่อบันทึกว่าลูกค้าไม่ยอมรับแล้วเท่านั้น บันทึกผลลูกค้าได้หลังผู้บริหารอนุมัติ และสร้างสัญญาได้หลังบันทึกว่าลูกค้ายอมรับ
- **สิทธิ์** ผู้บริหารที่สร้าง แก้ คัดลอก หรือต่ออายุสัญญา และผู้ที่ไม่ใช่สายตรวจที่ได้รับมอบหมาย จะได้ 403 การสร้างสัญญาจากใบเสนอราคาต้องมีสิทธิ์ `create security employment contract` หรือ `manage marketing workspace`
- **สำรวจบนมือถือ** [PatrolSiteSurveyMobileController](../../docker-php-server/project/app/Http/Controllers/Api/PatrolSiteSurveyMobileController.php) ใช้กฎเดียวกับเว็บ OP ดูได้แต่รับงานหรือส่งผลแทนไม่ได้ และ `can_accept` เป็นจริงเฉพาะสายตรวจเจ้าของงาน `site-survey-info.submit-result` ใช้กฎนี้เมื่อมีการมอบหมายสายตรวจแล้ว
- **ล็อกสัญญา** `isApprovalLocked()` ใน [SecurityEmploymentContract](../../docker-php-server/project/app/Models/SecurityEmploymentContract.php) ห้ามแก้และลบเมื่อผู้บริหารอนุมัติแล้ว ปลดเมื่อลูกค้าขอแก้ก่อนลงนาม หลังลงนามใช้บันทึกแนบท้าย สัญญาเดิมที่ไม่เคยผ่านขั้นตอนอนุมัติยังแก้ได้
- **บั๊กที่แก้ร่วม** สัญญาที่คัดลอกหรือต่ออายุเคยรับสถานะอนุมัติและลงนามจากฉบับเดิม ตอนนี้เริ่มเป็นร่างใหม่ การอนุมัติที่ไม่ส่งช่องหมายเหตุ และการสร้างสัญญาจากรายการที่ไม่มีเวลาทำงาน ไม่เกิด error 500 แล้ว
- **การตรวจสอบ** ปรับเทสต์เดิมให้เดินผ่านหัวหน้าฝ่ายการตลาดและสายตรวจตามกฎปัจจุบัน และเพิ่มกรณีของกฎข้างต้น ชุด Marketing, SiteSurvey และ PatrolSiteSurvey ผ่านทั้งหมดในเครื่อง ยังไม่ได้ตรวจบนเบราว์เซอร์ การส่งออก PDF ต้องมีโฟลเดอร์ `storage/fonts` ที่เขียนได้
- **งานต่อ** ทำต่อแล้วในรายการด้านบน

### 2026-12-28 — หน้าออกใบวางบิลแสดงงานที่การตลาดส่งมา และแยกสถานะส่งข้อมูลกับออกใบแล้ว

- **สถานะ** เสร็จและขึ้น Dev แล้วพร้อม commit `5de0519a`
- **เหตุผล** ปุ่มส่งข้อมูลให้ฝ่ายการเงินบันทึกประวัติและแจ้งเตือนเท่านั้น ไม่ได้สร้างใบวางบิล แต่หน้าสัญญาทำให้เข้าใจว่าออกใบแล้ว และหน้าออกใบเรียงสัญญาที่ลูกค้าไม่มีวันวางบิลไว้ท้ายสุด
- **สิ่งที่เปลี่ยน** [InvoiceNewController](../../docker-php-server/project/app/Http/Controllers/InvoiceNewController.php) รับ `?contract={id}` เพื่อเลือกสัญญาไว้ให้ (ไม่เลือกให้ถ้าเคยออกใบแล้ว) และดันสัญญาที่ส่งมาแต่ยังไม่มีใบขึ้นบน [batch-create](../../docker-php-server/project/resources/views/invoice-new/batch-create.blade.php) มีป้าย ค้นหา ตัวกรอง ใบล่าสุด และจำนวนคนแยกตำแหน่ง ส่วน [contract-show](../../docker-php-server/project/resources/views/marketing/v24/contract-show.blade.php) แยกสถานะรอออกใบกับออกใบแล้ว
- **จำนวนคน** ใช้ `contractedHeadcount()` ใน [SecurityEmploymentContract](../../docker-php-server/project/app/Models/SecurityEmploymentContract.php) เป็นจำนวนตามสัญญารวมทุกตำแหน่ง ส่วน `guard_headcount` ในใบสำรวจเป็นตัวเลขแนะนำก่อนเสนอราคา หน้าสัญญาจะเตือนเมื่อไม่ตรงกัน
- **ผลกระทบ** การเงินยังเป็นผู้กดออกใบเอง ไม่มี migration แจ้งเตือนเก่ายังเป็นลิงก์แบบเดิม
- **การตรวจสอบ** เทสต์ใหม่ 5 กรณีใน [MarketingAccountingControlsAndAutofillTest](../../docker-php-server/project/tests/Feature/MarketingAccountingControlsAndAutofillTest.php) ผ่าน และตรวจหน้าออกใบบนเบราว์เซอร์ในเครื่องแล้ว
- **ใบขอกำลังพล** ผู้ใช้ตัดสินให้ใช้จำนวนตามสัญญาแทนใบสำรวจ ทั้งฟอร์มที่เติมอัตโนมัติใน [PersonnelRequestController](../../docker-php-server/project/app/Http/Controllers/PersonnelRequestController.php) และ `handoffPrToHr` ใช้ `requiredHeadcount()` กับ `requiredShiftInfo()` กะสรุปจากสัญญาเมื่อจำนวนไม่ตรงใบสำรวจ และแยกตำแหน่งไว้ในวัตถุประสงค์ ใบที่สร้างไปแล้วไม่ถูกแก้ย้อนหลัง
- **งานต่อ** ทำต่อแล้วในรายการด้านบน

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
