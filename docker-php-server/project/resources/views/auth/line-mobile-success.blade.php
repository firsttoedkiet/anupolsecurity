<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เชื่อมต่อ LINE สำเร็จ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Sarabun', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #00B900 0%, #00C300 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            padding: 40px 32px;
            text-align: center;
            max-width: 380px;
            width: 100%;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
        }
        .icon {
            width: 72px;
            height: 72px;
            background: #e8f5e9;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon svg { width: 40px; height: 40px; fill: #2e7d32; }
        h1 { font-size: 22px; color: #1b5e20; margin-bottom: 8px; font-weight: 700; }
        .name { font-size: 16px; color: #00B900; font-weight: 600; margin-bottom: 16px; }
        p { font-size: 14px; color: #666; line-height: 1.6; margin-bottom: 24px; }
        .btn {
            display: inline-block;
            background: #172554;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 32px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>
        </div>
        <h1>เชื่อมต่อ LINE สำเร็จ</h1>
        @if(!empty($displayName))
            <div class="name">{{ $displayName }}</div>
        @endif
        <p>บัญชี LINE ของคุณได้เชื่อมต่อกับระบบเรียบร้อยแล้ว<br>กรุณากลับไปที่แอปพลิเคชัน</p>
        <a href="javascript:window.close();" class="btn" onclick="window.close();">ปิดหน้านี้</a>
    </div>
</body>
</html>
