# Batch 4 deploy notes (SYS-06/08/15/19 + PDPA)

## env keys ใหม่ (ใส่ใน project/.env — ค่า default ปลอดภัยทั้งหมด)

### LINE budget (SYS-15)
| key | default | หน้าที่ |
|---|---|---|
| `LINE_MONTHLY_MESSAGE_LIMIT` | ว่าง = ไม่จำกัด | เพดานรายเดือน global (parent 0) — tenant ที่ตั้งในหน้า "โควต้าข้อความ LINE" จะทับค่านี้ |
| `LINE_BUDGET_WARN_PERCENT` | 80 | % ที่ส่ง inbox alert ระดับ warn |

### Background export / queue (SYS-06)
| key | default | หน้าที่ |
|---|---|---|
| `QUEUE_CONNECTION` | `sync` | เปลี่ยนเป็น `database` เพื่อรัน export/ย่อรูปแบบ async จริง (มีตาราง jobs แล้ว) แล้ว `docker compose up -d queue-worker` — ถ้ายังเป็น sync ระบบยังทำงานปกติ แค่รัน inline ใน request |

### ย่อรูป check-in (SYS-19)
| key | default | หน้าที่ |
|---|---|---|
| `PHOTO_MAX_WIDTH` | 1600 | ด้านยาวสุดของรูป (min 640) |
| `PHOTO_JPEG_QUALITY` | 82 | คุณภาพ JPEG/WebP (40–100) |
| `PHOTO_SKIP_UNDER_BYTES` | 307200 | ไฟล์เล็กกว่านี้ + กว้างไม่ถึง limit = ข้าม |

### Backup (SYS-08)
| key | default | หน้าที่ |
|---|---|---|
| `BACKUP_ENCRYPTION_KEY` | ว่าง = ไม่เข้ารหัส | ตั้งแล้ว backup เป็น .enc (aes-256-cbc, pbkdf2) — **เก็บแยกที่ ห้ามรวมกับไฟล์ backup ลืมkey=ไฟล์ใช้ไม่ได้** |
| `BACKUP_UPLOADS` | false | เปิดให้ tar storage/app/public ไปด้วย |
| `BACKUP_RETENTION_DAYS` | 30 | |
| `BACKUP_RCLONE_REMOTE` | ว่าง = ปิด | เช่น `offsite:anupol-backups` — ต้องมี rclone ใน container |
| `BACKUP_DIRECTORY` | `storage/backups/database` | compose mount volume `backup-data` ไว้แล้ว |

## ลำดับ deploy

1. **rotate APP_KEY ก่อน** (ถ้าทำ — ดู documentation/pii-encryption-deploy.md ห้ามสลับขั้น)
2. `git pull` code ชุดนี้บน branch `feature/core-system`
3. `docker compose up -d --build queue-worker` (service ใหม่; app จะ mount volume backup-data ครั้งแรก)
4. `docker exec -it anupolsecurity php artisan migrate --force`
   - สร้างตาราง line_budgets / line_message_logs / export_jobs / jobs + severity
   - index ตารางร้อน + ขยายคอลัมน์ PII
5. `docker exec -it anupolsecurity php artisan app:pii-encrypt --dry-run` → เทียบบัญชี then รันจริง
6. ฝึก restore: ดู documentation/backup-restore-drill.md (ทำจริงครั้งแรกตอนนี้เลย)

## ตรวจหลัง deploy

- [ ] ส่งออก attendance ปุ่ม "Export เบื้องหลัง" → มี record ในหน้า รายการส่งออก (sync = เสร็จทันที, async = รอสักครู่แล้ว refresh)
- [ ] check-in ผ่านมือถือ → รูปยังขึ้นในหน้ารายงาน (ย่อแล้ว)
- [ ] หน้า โควต้าข้อความ LINE เปิดได้, ยิง LINE เกินโควต้าแล้วblocked + inbox เด้ง severity warn/critical
- [ ] `php artisan db:backup` สร้าง .enc สำเร็จ (ถ้าตั้ง key)
