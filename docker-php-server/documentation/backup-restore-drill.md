# ฝึก restore backup (TOR SYS-08) — ทำทุกไตรมาส

> backup ที่ nobody เคย restore = backup ที่ยังไม่มีจริง — กำหนดผู้รับผิดชอบ + จดวันที่ทุกครั้ง

## สิ่งที่ต้องมีในมือก่อนเริ่ม

1. ไฟล์ backup ล่าสุด (จาก volume `backup-data:/var/www/html/storage/backups`)
   - ฐานข้อมูล: `*_Y-m-d_H-i-s.sql.gz` หรือ `.sql.gz.enc` (ถ้าตั้ง BACKUP_ENCRYPTION_KEY)
   - ไฟล์อัปโหลด: `uploads_*.tar.gz[.enc]` (ถ้าเปิด BACKUP_UPLOADS)
2. `BACKUP_ENCRYPTION_KEY` (เก็บคนละที่กับไฟล์ backup)
3. DB ว่างสำหรับทดสอบ — **ห้ามชี้เข้า production เด็ดขาด**

## ขั้นตอนใน container app

```bash
# 1) คัดลอกไฟล์เข้า container
docker cp <ไฟล์.sql.gz.enc> anupolsecurity:/tmp/backup.enc

# 2) ถอดรหัส (ถ้า .enc) แล้ว unzip เข้า mysql
docker exec -it anupolsecurity sh -c \
  'openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 -pass env:BACKUP_ENCRYPTION_KEY -in /tmp/backup.enc | gunzip | \
   mysql -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -p"$DB_PASSWORD" <DB ทดสอบ>'

# แบบไม่เข้ารหัส:
#   gunzip -c <ไฟล์>.sql.gz | mysql -h ... <DB ทดสอบ>

# 3) ตรวจความครบ
docker exec -it anupolsecurity php artisan tinker --execute="
  echo 'users='.DB::table('users')->count();
  echo ' attendances='.DB::table('attendances')->count();
  echo ' leaves='.DB::table('leaves')->count();"

# 4) ฟื้นไฟล์อัปโหลด
docker cp <uploads_*.tar.gz.enc> anupolsecurity:/tmp/uploads.enc
docker exec -it anupolsecurity sh -c \
  'mkdir -p storage/app/public && openssl enc -d -aes-256-cbc -pbkdf2 -iter 100000 \
   -pass env:BACKUP_ENCRYPTION_KEY -in /tmp/uploads.enc | tar -xzf - -C storage/app/public'

# 5) เปิดหน้าระบบจริงบน DB ทดสอบ — คลิกหน้ารายงาน/รูป checkpoint ดูว่าข้อมูล/ภาพขึ้นครบ
```

## บันทึกผลทุกครั้งที่ฝึก

| ช่อง | ใส่ |
|---|---|
| วันที่ / ผู้ฝึก | |
| ใช้เวลา restore ทั้งหมด | นาที |
| backup file (ชื่อ+ขนาด) | |
| แถวสำคัญเทียบก่อน-หลัง | users / guards / attendances |
| รูป/ไฟล์ที่สุ่มตรวจ | เปิดได้ / ไม่ได้ |
| ปัญหาที่เจอ + วิธีแก้ | |

## เช็คลมประจำปี

- [ ] ไฟล์ backup เก่าสุดใน volume ยังอ่านได้ (retention 30 วันทำงาน)
- [ ] node-scheduler ยิง `/api/internal/database-backup` สำเร็จเมื่อตี 2 (ดู log)
- [ ] มีสำเนา offsite (BACKUP_RCLONE_REMOTE) และ key ของมันเก็บแยกที่
- [ ] PII ใน dump เป็น ciphertext แล้ว (หลังรัน app:pii-encrypt — ดู documentation/pii-encryption-deploy.md)
