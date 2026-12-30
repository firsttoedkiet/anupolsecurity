{{-- ใช้แทนหน้า error มาตรฐานของ Laravel ทุกรหัส ห้ามเรียกฐานข้อมูลหรือ settings() เพราะหน้านี้ต้องแสดงได้ตอนระบบมีปัญหา --}}
@php
    $code = (int) trim($__env->yieldContent('code'));
    [$title, $hint] = [
        401 => ['กรุณาเข้าสู่ระบบ', 'เข้าสู่ระบบอีกครั้งเพื่อใช้งานต่อ'],
        403 => ['คุณไม่มีสิทธิ์เปิดหน้านี้', 'ถ้าต้องใช้หน้านี้ โปรดติดต่อผู้ดูแลระบบ'],
        404 => ['ไม่พบหน้าที่ต้องการ', 'ลิงก์อาจไม่ถูกต้อง หรือข้อมูลถูกลบไปแล้ว โปรดเปิดจากเมนูหรือหน้ารายการ'],
        419 => ['หน้านี้หมดเวลาใช้งาน', 'กลับไปหน้าก่อนหน้า รีเฟรช แล้วทำรายการอีกครั้ง'],
        429 => ['มีการเรียกใช้งานถี่เกินไป', 'รอประมาณ 1 นาที แล้วลองใหม่'],
        503 => ['ระบบกำลังปิดปรับปรุง', 'โปรดลองใหม่อีกครั้งในภายหลัง'],
    ][$code] ?? ['ระบบขัดข้องชั่วคราว', 'โปรดลองใหม่อีกครั้ง ถ้ายังพบปัญหา แจ้งผู้ดูแลระบบพร้อมเวลาที่พบ'];
    $detail = $code === 403 && isset($exception) ? trim($exception->getMessage()) : '';
    $detail = preg_match('/\p{Thai}/u', $detail) ? $detail : $hint;
@endphp
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    <style>
        body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 24px; box-sizing: border-box; background: #f1f5f9; color: #0f2036; font-family: Sarabun, "Noto Sans Thai", "Leelawadee UI", Tahoma, sans-serif; line-height: 1.6; }
        main { width: 100%; max-width: 460px; box-sizing: border-box; padding: 36px 28px; background: #fff; border: 1px solid #dbe3ec; border-radius: 12px; text-align: center; }
        .code { margin: 0; font-size: 15px; color: #526175; }
        h1 { margin: 4px 0 8px; font-size: 24px; line-height: 1.35; }
        .hint { margin: 0 0 24px; font-size: 16px; color: #3f4d60; }
        a { display: inline-block; min-height: 44px; box-sizing: border-box; margin: 4px; padding: 9px 20px; border: 1px solid #1d7a68; border-radius: 8px; font-size: 16px; text-decoration: none; color: #1d7a68; }
        a.main { background: #1d7a68; color: #fff; }
        a:focus-visible { outline: 3px solid #7cc9ba; outline-offset: 2px; }
    </style>
</head>
<body>
    <main>
        <p class="code">รหัส {{ $code ?: 500 }}</p>
        <h1>{{ $title }}</h1>
        <p class="hint">{{ $detail }}</p>
        <a href="javascript:history.back()">ย้อนกลับ</a>
        <a class="main" href="{{ url('/') }}">หน้าหลัก</a>
    </main>
</body>
</html>
