# PII Encryption — ขั้นตอน deploy (TOR SYS / PDPA)

เข้ารหัส at-rest ของเลขบัตรประชาชน/เลขผู้เสียภาษี 5 คอลัมน์:

| ตาราง | คอลัมน์ | โมเดล |
|---|---|---|
| job_applications | id_card_number | `App\Models\JobApplication` |
| guards | tax_id | `App\Models\Guard` |
| permanent_employee_registers | national_id | `App\Models\PermanentEmployeeRegister` |
| personnel_verifications | national_id | `App\Models\PersonnelVerification` |
| third_party_records | id_card | `App\Models\ThirdPartyRecord` |

## ⚠️ ลำดับที่ห้ามสลับ

1. **rotate `APP_KEY` ให้จบก่อน** (env.txt หลุดใน git history — key เดิมไม่ปลอดภัยแล้ว)
   ถ้า encrypt ด้วย key เก่าแล้วค่อย rotate = ข้อมูลกู้คืนไม่ได้
2. Deploy code ชุดนี้ (migration + cast) — migration `2026_12_24_170000` ขยายคอลัมน์เป็น varchar(512)
3. รัน backfill ทันทีหลัง deploy:
   ```bash
   php artisan app:pii-encrypt --dry-run   # นับดูก่อน
   php artisan app:pii-encrypt
   ```
   Command เป็น idempotent — รันซ้ำได้ ค่าที่เข้ารหัสแล้วจะถูกข้าม
4. ตรวจ: เปิดหน้าประวัติ/rายงานที่มีเลขบัตร → ต้องแสดงค่าปกติ (cast ถอดให้อัตโนมัติ)

ระหว่างรอ backfill ระบบยังอ่านค่า plain เก่าได้ (trait `LenientEncryptedAttributes`
คืนค่าเดิมแทน throw) แต่ **อย่าทิ้งไว้นาน** เพราะหน้า UI จะโชว์ข้อมูลไม่ตรงกันบางส่วน

## ข้อจำกัดที่ต้องรู้

- **ค้นหา/กรองด้วยเลขบัตรไม่ได้แล้ว** — SQL `WHERE col = '13 หลัก'` จะไม่ตรง
  (ผลตรวจ code เดิม: ไม่มี query แบบนี้บน 5 คอลัมน์นี้ มีแค่ LIKE บน `vendors.tax_id`
  ซึ่ง *ไม่ได้อยู่* ในกลุ่มที่ encrypt) ถ้าอนาคตต้องใช้ ให้ทำ blind index (HMAC) แยกคอลัมน์
- **ห้ามแก้ค่าผ่าน DB ตรง ๆ** — ต้องแก้ผ่าน Eloquent ไม่งั้นจะกลายเป็น plain ซ้อน
- เปลี่ยน APP_KEY ภายหลัง = ต้อง decrypt ด้วย key เดิมก่อนแล้ว encrypt ใหม่เสมอ

## การสำรอง

- dump ฐานข้อมูลหลัง encrypt แล้วมี ciphertext ปน — สำรอง key ไว้ที่ปลอดภัยแยกจาก DB
- ไฟล์ backup ควรเข้ารหัสด้วย (ดูหัวข้อ backup ใน batch 4)
