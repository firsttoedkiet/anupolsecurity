# ข้อมูล Guard Users สำหรับการ Login

## วิธีการ Login

1. ไปที่หน้า Login: `/login` หรือ `http://your-domain.com/login`
2. ใช้ **Email** และ **Password** ด้านล่างเพื่อเข้าสู่ระบบ

## Guard Users ที่สร้างจาก Seeder

### Guard User 1
- **ชื่อ**: สมชาย ใจดี
- **Email**: `somchai.guard1@example.com`
- **Password**: `123456`
- **เบอร์โทร**: 0812345678
- **Role**: security guard

### Guard User 2
- **ชื่อ**: สมหญิง รักงาน
- **Email**: `somying.guard2@example.com`
- **Password**: `123456`
- **เบอร์โทร**: 0823456789
- **Role**: security guard

### Guard User 3
- **ชื่อ**: วิชัย ปลอดภัย
- **Email**: `wichai.guard3@example.com`
- **Password**: `123456`
- **เบอร์โทร**: 0834567890
- **Role**: security guard

### Guard User 4
- **ชื่อ**: ประเสริฐ มั่นคง
- **Email**: `prasert.guard4@example.com`
- **Password**: `123456`
- **เบอร์โทร**: 0845678901
- **Role**: security guard

### Guard User 5
- **ชื่อ**: สุดา ระวังภัย
- **Email**: `suda.guard5@example.com`
- **Password**: `123456`
- **เบอร์โทร**: 0856789012
- **Role**: security guard

## หมายเหตุ

- Password ทั้งหมดคือ: `123456`
- Guard users ทั้งหมดมี `email_verified_at` ถูกตั้งค่าแล้ว จึงสามารถ login ได้ทันที
- Guard users ทั้งหมดมี `is_active = 1` (ถ้าไม่ได้ระบุ)
- Guard users จะมี role "security guard" ที่ถูก assign แล้ว

## ตัวอย่างการ Login

```
URL: http://your-domain.com/login
Email: somchai.guard1@example.com
Password: 123456
```

## Users ใน Role อื่นๆ

### Manager Users
- `manager1@example.com` - Password: `123456`
- `manager2@example.com` - Password: `123456`
- `manager3@example.com` - Password: `123456`
- `manager4@example.com` - Password: `123456`

### Client Users
- `client1@example.com` - Password: `123456`
- `client2@example.com` - Password: `123456`
- `client3@example.com` - Password: `123456`
- `client4@example.com` - Password: `123456`
- `client5@example.com` - Password: `123456`

### Owner Users (ถ้าเป็น Super Admin)
- `owner2@example.com` - Password: `123456`
- `owner3@example.com` - Password: `123456`

