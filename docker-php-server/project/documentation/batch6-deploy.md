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

## คืนค่าหากมีปัญหา
- catalog ทุกตัว: ล้างรายการใน General Settings → ระบบกลับ default ทันที (ไม่ต้อง rollback code)
- `git revert` เป็นราย commit: 6.1 `edacbe9`, 6.2 `c79b390`, 6.3 `4ce694e`, 6.4 `50264b2`,
  6.5 `db03412`, 6.6 `05dbc9e`, 6.7 `a1f823a`, 6.8 `ba98682`
