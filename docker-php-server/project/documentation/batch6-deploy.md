# Batch 6 deploy notes (SYS-05/11/12/13/17/18/20)

## Migrations (รันตามลำดับ)
1. `2026_12_25_020000_add_bank_and_document_catalogs_to_general_settings` — general_settings: banks, document_types
2. `2026_12_25_030000_add_holidays_and_min_profit_to_general_settings` — general_settings: holidays, min_profit_percent
3. `2026_12_25_031000_add_cost_per_month_to_quotation_items` — quotation_items: cost_per_month
4. `2026_12_25_040000_add_dashboard_widgets_to_users` — users: dashboard_widgets
5. `2026_12_28_100000_add_holiday_work_positions_to_general_settings` — (batch 7.3) general_settings: holiday_work_positions
6. `2026_12_28_100100_add_open_on_public_holidays_to_client_locations` — (batch 7.3) client_locations: open_on_public_holidays (default 1 = เปิด)

## หลัง deploy
- `php artisan config:clear && php artisan route:clear && php artisan view:clear`
- **CI**: ไฟล์ `.github/workflows/ci.yml` — push branch แล้วดู Actions รอบแรก; ถ้า suite เขียวให้
  เปลี่ยน `continue-on-error: true` ที่ step PHPUnit เป็นลบ (มี TODO ในไฟล์)
- **clamav (optional)**: `docker compose --profile clamav up -d` แล้วตั้งใน `project/.env`:
  `CLAMAV_ENABLED=true` (ค่าเริ่มต้น fail-open — ตั้ง `CLAMAV_FAIL_CLOSED=true` เมื่อยากได้เข้ม)
- **upload limits**: `local.ini` ลดจาก 100M → 25M/post 30M — rebuild/restart container app
  ตรวจว่าไม่มีใครอัปไฟล์ >25MB จริง (validators ใหม่ผูก `config/uploads.php` แก้ด้วย env `UPLOAD_MAX_*_KB`)
- **signed download URLs (15 นาที)**: ลิงก์ในหน้า exports / quotation / contract / template
  ต้องเปิดหน้าใหม่ก่อนกด — ลิงก์เก่าที่คัดลอกไว้จะ 403 (ตั้งใจตาม TOR)
- **SYS-20 พ.ศ.**: ฝั่ง web/PDF/LINE ใช้ `btDate()` ครบแล้ว และ **batch 7.2 แปลง API JSON ต่อ**
  — เฉพาะ field display (`d/m/Y`, `d/m/Y H:i` ~72 จุด ใน Api/*Controller 12 ไฟล์) เป็น พ.ศ.
  โดยคงรูป string เดิม (แอป display ตรง ๆ ไม่ต้องแก้แอป) — **field machine-readable**
  (`Y-m-d`, `_ymd`, `today`, ISO ใน raw model) **คง ค.ศ. ตาม contract เดิม** เพราะแอปอาจ
  parse/sendกลับ หรือคำนวณต่อ — ถ้าทีม mobile จะให้อันใดเป็น พ.ศ. เพิ่ม แจ้งมาเป็นราย field
- **วันหยุด (ปิดแล้วใน batch 7.3)**: owner decision 2026-12-28 — ครอบคลุมทั้งออฟฟิศ+หน้างาน,
  รปภ. ทำงานปกติที่ site "เปิดทำการวันหยุด" (toggle ใหม่ในจอ client, default เปิด = พฤติกรรมเดิม),
  site ปิด = วันหยุด, ออฟฟิศหยุดอัตโนมัติยกเว้น type ที่ติ๊กใน General Settings (คอลัมน์ใหม่
  holiday_work_positions) — logic ผูกแล้วกับ: รายงานสาย-ขาด รปภ. (web+API managerTracking),
  assignment tracking (web), flags in UserTimeAttendanceMobileService (+field is_holiday/holiday_name
  ใน response — แอปเก่า ignore ได้), LINE notify (late/absent/lineup), ป้าย 🏷 ในตารางสเวด
  (ไม่บล็อก ตามคำสั่ง) — **ขั้น 2 ค่าจ้างทำงานวันหยุด ยังรอสูตร owner** (สังเกต: HrRecord kind='holiday'
  + payrolls.slip_holiday_pay มีอยู่ก่อนแล้ว คนละ concept — ควร reconcile ตอนทำขั้น 2)
  - ⚠️ deploy: รัน migration ทั้ง 2 ตัวก่อน — ถ้าโค้ดนำหน้า migration query ไม่ crash
    (HolidayPolicy::siteSelectColumns เช็ค hasColumn) แต่ toggle จะยังไม่มีผลจนกว่าจะรัน (ตัดสินตาม type ไปก่อน)

### 6.16 — SYS-19 uptime hardening (compose + health)
- **`GET /up`** (HealthController, public ไม่มี auth): ตรวจ DB `select 1` + storageWritable →
  200 `{status:ok}` / 503 `{status:degraded}` + มี Feature test 3 เคส (ok / db-down 503 / guest)
- **healthcheck ใส่ทุก container**: app (`pgrep php-fpm master` — ต้อง rebuild image เพราะเพิ่ม
  procps), queue-worker, node-scheduler, db (`mariadb-admin ping`), nginx (**curl /up =
  ตรวจทั้งเส้น nginx→fpm→Laravel→DB**), redis (`redis-cli ping`)
- **`restart: no` → `unless-stopped`** ที่ node-scheduler (php-server) และ nginx —
  ของเดิม ตายแล้วเงียบทั้งเว็บ/ทั้ง backup
- **php-fpm tuning** (`docker-php-server/zz-app-tuning.conf` COPY เข้า image):
  `pm.max_children 40 / start 8 / spare 5–15 / max_requests 500` + เปิด `fpm-status`/`fpm-ping`
  (fastcgi เท่านั้น ไม่ใช่ HTTP) — **ปรับตาม RAM เซิร์ฟเวอร์**: 40 workers ≈ 1.6–2.4GB,
  เครื่อง <=4GB ลดเหลือ 20; วิธีดูของจริง `docker stats` ช่วง peak
- **nginx.conf**: `client_max_body_size` 100M → 30M ให้ตรง local.ini (SYS-12) — อัป >30MB จะ 413
- **Redis opt-in** (mariadb compose): `docker compose --profile redis up -d` แล้ว set
  `SESSION_DRIVER=redis CACHE_STORE=redis QUEUE_CONNECTION=redis REDIS_HOST=redis` ใน project/.env —
  ไม่เปิด 6379 ออก host, `noeviction` (กัน session/queue โดนไล่) — ถ้ายังไม่เอา Redis,
  QUEUE_CONNECTION=database ก็พอ (jobs table มีแล้วจาก 6.14, worker restart เอง)
- **⚠️ deploy step**: ต้อง `docker compose build app queue-worker` (Dockerfile เปลี่ยน — procps + fpm conf)
  ก่อน `up -d` ไม่งั้น healthcheck pgrep ไม่ทำงาน → container จะ unhealthy หลอก
- **monitoring ต่อเติม**: ให้อุปกรณ์/บริการนอกเครื่อง (Uptime Kuma, Grafana, ฯลฯ) ยิง
  `https://<host>:8001/up` เป็นระยะ — status code 503 = alert; ดูล้วนๆ บนเครื่องด้วย `docker ps`
  ( cột STATUS จะมี `(unhealthy)` )
- **เหลือตาม TOR (ยังไม่ปิด)**: load test 600 users จริง (jmeter/k6) หลังตั้ง fpm แล้ว,
  multi-instance/HA — อยู่นอกขอบเขต single-host ปัจจุบัน

### 6.15 — QA fixes หลัง 6.14 (php 8.3 + seeder + front controller)
- **`public/index.php` + `public/.htaccess` เข้า git แล้ว** (เดิมหายเพราะราก .gitignoreบล็อก
  `docker-php-server/project/public/` ทั้งโฟลเดอร์ — force-add เฉพาะไฟล์จำเป็นแบบ fonts)
  fresh clone ก่อนหน้านี้ boot ไม่ขึ้นเลย — **หลัง deploy ตรวจว่า 2 ไฟล์นี้อยู่จริง**
- **LenientEncryptedAttributes**: ตัด property `$lenientEncrypted` ออกจาก trait —
  PHP ≥ 8.3 fatal ถ้า trait/class ประกาศชื่อกันคนละค่า (5 โมเดลประกาศเองครบแล้ว)
- **Document Center (SYS-12)**: withdraw_money ผูก model ผิดตาราง (signed จริงอยู่ที่
  `withdraw_money_report_signatures` — ตาราง withdraw_money ไม่มีคอลัมน์นี้) → แก้เป็น
  `WithdrawMoneyReportSignature` + recordLabel แสดงรอบรายงาน start–end + tier
- **DefaultDataUsersTableSeeder**: แก้ typo `gaurd_name` → `guard_name` ('edit notification',
  'manage FAQ') + fallback `guard_name ?? 'web'` + firstOrCreate permission ไล่ชื่อ
  ก่อน givePermissionTo (Spatie throw PermissionDoesNotExist เมื่อชื่อไม่มีในตาราง)
  — QA จริง: `migrate:fresh --seed` ผ่านบน php83/mariadb, super admin 96 / owner 483 /
  manager 380 permissions, guard 'web' 509 รายการไม่มี typo
- **menu.blade**: ตั้งค่าเริ่มต้น `$isPatrolOnlyMenu`/`$navPending*` ก่อน branch —
  super admin ไม่เข้า `@else` แต่โค้ด chung ใต้ @endif ใช้ตัวแปร (undefined variable บน PHP 8)
- ⚠️ known side-effect: render PDF บางจอ (CSS `"Sarabun", "Angsana New"`) ทำให้ dompdf
  เขียน junk font family `sarabun", "angsana new` + metrics เข้า `public/fonts/` (ignored ทั้งหมดยกเว้น
  `installed-fonts.json` ที่ track อยู่) — ถ้า `git diff` โผล่หลังรัน suite ให้ `git checkout --` ทิ้ง

### 6.14 — dompdf v3 + suite เขียวเต็มครั้งแรก (commit 52f3a34)
- `barryvdh/laravel-dompdf` ^2.0 → **^3.1** (dompdf 3.1.6) + `config/dompdf.php` regenerate จาก
  vendor default ของ v3 (คง font_dir/font_cache = public/fonts, default_font = Sarabun) —
  **font metrics ชุด 6.10 ใช้ต่อได้ ไม่ต้อง regen** (ทดสอบ render บน 3.1.6 แล้ว)
- ⚠️ `doctrine/dbal` ถูกลด ^4.4 → **^3.9**: ของเดิมเข้าไม่ได้กับ Laravel 9 (`migrate` พัง
  signature clash) — บั๊กซ่อนตั้งแต่ commit แรกของโปรเจกต์ / อัปเดต lock พร้อม framework → 9.52.24
- composer รุ่นใหม่ **block ด้วย security advisory**: Laravel 9.x โดนปิดกั้นทั้งกรอบ —
  `composer update ...` ต้อง `--no-blocking` (หรือ policy ในโปรเจกต์ scratch) → ต้องคุย roadmap
  อัปเกรด Laravel เป็นงานแยก (ยังไม่ต้องรีบ — production ยังรันได้)
- commit โครง `storage/` (ชุด .gitignore 10 ไฟล์) + แก้ .gitignore รากที่เคยกลบทั้งโฟลเดอร์ —
  fresh clone เดิม compile blade ไม่ได้ (HTTP 500 ทุกจอ)
- สร้าง test rig ท้องถิ่น: mariadb:10.11 (`anupol-test-db`, port 13306) + image `anupol-test:php83`
  รันผ่าน env ล้วน ๆ (ไม่แตะ .env จริง) — ผลเต็ม suite: **OK 100 tests / 661 assertions**
- บั๊กเดิมที่แก้ทั้งชุด (ดู commit message): auth screens find(1)->lang, header()+die,
  Role/Permission ยังไม่ถูก seed → firstOrCreate, EnsureUserIsActive is_active=null (regression 6.11),
  XSS middleware เขียน app.timezone='', helper userLoggedHistory CLI-safe, view confirm-password
  หาย + verification.resend ลอย, User เพิ่ม HasFactory, PSR-4 ComplainantController
- ci.yml: PHP 8.1 → **8.3** (ตรง Dockerfile/lock), blade guard แก้สูตร (@forelse, @php(expr)),
  **เปิด phpunit fail-hard** (ปิด TODO SYS-11 — suite เขียวจริงแล้ว)
- `MarketingWorkflowTestUsersSeeder` ใหม่ (QA fixture 7 บทบาท) → MarketingMultiRoleE2ETest
  รันจริงผ่าน (55 assertions) — ใช้ได้ทั้งกับ suite และ manual QA บน staging
- ⚠️ หลัง deploy batch นี้: `composer install` ปกติ (install ไม่โดน advisory block) แล้วรัน
  `php artisan migrate:fresh --seed` เฉพาะระบบ test เท่านั้น — production ห้าม migrate:fresh

### 6.13 — SYS-12: ศูนย์รวมเอกสาร (Document Center v1)
- โมดูลใหม่: `documents` (route documents.index / documents.download — download เป็น signed URL)
- Registry: `app/Support/DocumentCenterRegistry.php` — v1 ครอบคลุม leave, withdraw_money,
  security_employment_contract (เพิ่มโมดูลอื่นได้โดยเติม entry: model/perm/files/dir)
- ขอบเขต: แสดงไม่เกิน 50 รายการล่าสุด/โมดูล, เฉพาะที่ user มีสิทธิ์ + parent_id เดียวกัน
- ปุ่มเมนูอยู่ใต้ Logged History (เห็นเมื่อมีสิทธิ์ใดใดใน 3 โมดูล)

### 6.12 — SYS-06 ต่อ: server-side search/sort ตารางหลัก
- helper ใหม่ `applyListSearchSort()` + partial `partials/sortable-th` + `partials/list-search-form`
- ตารางที่ได้: users, guards (sort ใน GuardRepository ผ่าน filters), purchase-request,
  purchase-order, leave (LeaveService::applyIndexSort — ฝั่ง search มี q เดิมแล้ว), attendance
- ทุกรายการเปลี่ยน paginate เป็น withQueryString() เพื่อกดหน้า 2 แล้ว search/sort ไม่หาย
- ไม่มี migration — smoke-test: คลิกหัวคอลัมน์สลับ asc/desc + พิมพ์ค้นหาแล้วผลตรงทั้งตาราง (ไม่ใช่แค่หน้า)

### 6.11 — SYS-07 ต่อ: API usage log + หน้าจอ diff (model_audits)
- middleware `LogUsageHistory` เพิ่มใน group 'api' → ทุก call จากแอปมือถือถูก log
  (route api ไร้ชื่อ → สังเคราะห์ชื่อจาก path, dedup หน้า view/search ขยายเป็น 300 วินาทีกัน spam poll)
- โมเดล User, GeneralSetting, PayRoll, ApprovalMatrixRule, StockMovement, Vendor
  ใช้ trait `AuditableChanges` (มีอยู่แล้วจาก batch 2) → ก่อน/หลังแก้ทุกฟิลด์เข้าตาราง model_audits
- หน้าจอใหม่: `logged/model-audits` (route model-audits.index/show) permission เดียวกับ logged history
  (super admin หรือ 'manage logged history') + ปุ่มลิงก์จากหน้า Usage History
- **หมายเหตุ deploy**: ถ้าใช้งาน API มานานก่อน deploy นี้ — ประวัติ api เก่าจะไม่มี (log เริ่มตอนนี้)

### 6.10 — ฟอนต์ไทย PDF (SYS-06)
- commit ฟอนต์ไว้ที่ `public/fonts/` ( Sarabun OFL ): `Sarabun-Regular.ttf/.ufm`, `Sarabun-Bold.ttf/.ufm`,
  `installed-fonts.json` — dompdf อ่านจาก `fontDir` ตาม `config/dompdf.php` ใหม่ (default_font = Sarabun)
- โฟลเดอร์ `public/` โดน gitignore ทั้งก้อน → ไฟล์ fonts ต้อง `git add -f` (แบบ angsa.ttf เดิม)
  ถ้า clone ใหม่แล้วไฟล์หาย ให้รัน script generate metrics อีกครั้ง (dompdf 2.0.8, registerFont family
  Sarabun + TH Sarabun New, fontDir=public/fonts แล้ว normalize json เป็น basename)
- **โดเมน PDF ที่ควร smoke-test หลัง deploy**: ใบเสนอราคา, ใบเสร็จ/ใบกำกับ, รายงานการตลาด,
  สัญญาจ้างอัตโนมัติ (ลงนาม) — มั่นใจแล้วว่า render ไทยปกติจาก metrics ชุดนี้ (ทดสอบด้วย dompdf 2.0.8 จริง)
- ⚠️ dompdf 2.0.8 มี security advisory (PKSA-*) — ควรอัป barryvdh/laravel-dompdf ^3 เป็นอีก batch
  แยกพร้อมรัน test suite (composer ไม่ยอมให้ install ^2 ใน lock ใหม่แล้ว)

## คืนค่าหากมีปัญหา
- catalog ทุกตัว: ล้างรายการใน General Settings → ระบบกลับ default ทันที (ไม่ต้อง rollback code)
- `git revert` เป็นราย commit: 6.1 `edacbe9`, 6.2 `c79b390`, 6.3 `4ce694e`, 6.4 `50264b2`,
  6.5 `db03412`, 6.6 `05dbc9e`, 6.7 `a1f823a`, 6.8 `ba98682`
