<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>LINE - ข้อความ</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Sarabun', 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #f5f5f5 0%, #e0e0e0 100%);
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
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
        }
        .icon {
            width: 72px;
            height: 72px;
            background: #fff3e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        .icon svg { width: 40px; height: 40px; fill: #e65100; }
        h1 { font-size: 20px; color: #333; margin-bottom: 12px; font-weight: 700; }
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
            <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
        </div>
        <h1>{{ $message ?? 'เกิดข้อผิดพลาด' }}</h1>
        <p>กรุณากลับไปที่แอปพลิเคชันแล้วลองใหม่อีกครั้ง</p>
        <a href="javascript:window.close();" class="btn" onclick="window.close();">ปิดหน้านี้</a>
    </div>
</body>
</html>
