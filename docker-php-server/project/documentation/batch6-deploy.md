# Batch 6 deploy notes (SYS-05/11/12/13/17/18/20)

## Migrations (รันตามลำดับ)
1. `2026_12_25_020000_add_bank_and_document_catalogs_to_general_settings` — general_settings: banks, document_types
2. `2026_12_25_030000_add_holidays_and_min_profit_to_general_settings` — general_settings: holidays, min_profit_percent
3. `2026_12_25_031000_add_cost_per_month_to_quotation_items` — quotation_items: cost_per_month
4. `2026_12_25_040000_add_dashboard_widgets_to_users` — users: dashboard_widgets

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
- **SYS-20 พ.ศ.**: ฝั่ง web/PDF/LINE ใช้ `btDate()` ครบแล้ว — **ยังไม่ได้แก้ API JSON**
  (Api/*Controller ~130 จุด) เพราะเป็น contract กับแอปมือถือ ต้องตกลงทีม mobile ก่อน
- **วันหยุด**: catalog + จอตั้งค่าแล้ว แต่ logic ผู้ใช้ (ใครได้หยุดจริง — ออฟฟิต/รปภ.)
  รอ owner decision ตามที่ flag ไว้ใน HelpRegistry/code comment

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
