<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ยืนยันการเชื่อมต่อ LINE</title>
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
            padding: 32px 24px;
            text-align: center;
            max-width: 400px;
            width: 100%;
            box-shadow: 0 8px 32px rgba(0,0,0,0.12);
        }
        .icon {
            width: 64px;
            height: 64px;
            background: #fff3e0;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 16px;
        }
        .icon svg { width: 36px; height: 36px; fill: #e65100; }
        h1 { font-size: 20px; color: #e65100; margin-bottom: 16px; font-weight: 700; }
        .alert {
            background: #e3f2fd;
            border: 1px solid #90caf9;
            border-radius: 10px;
            padding: 14px 16px;
            text-align: left;
            margin-bottom: 16px;
        }
        .alert-title { font-size: 14px; font-weight: 700; color: #1565c0; margin-bottom: 6px; }
        .alert-text { font-size: 13px; color: #1976d2; line-height: 1.5; }
        .badge {
            display: inline-block;
            background: #1565c0;
            color: #fff;
            padding: 2px 10px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }
        .desc { font-size: 13px; color: #666; line-height: 1.6; margin-bottom: 20px; text-align: left; }
        .btn-group { display: flex; flex-direction: column; gap: 10px; }
        .btn {
            display: block;
            width: 100%;
            border: none;
            border-radius: 10px;
            padding: 14px 20px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
        }
        .btn-confirm { background: #00B900; color: #fff; }
        .btn-confirm:hover { background: #009900; }
        .btn-cancel { background: #f5f5f5; color: #666; border: 1px solid #ddd; }
        .btn-cancel:hover { background: #eee; }
        form { display: contents; }
    </style>
</head>
<body>
    <div class="card">
        <div class="icon">
            <svg viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
        </div>
        <h1>LINE เชื่อมต่อกับบัญชีอื่นอยู่</h1>

        <div class="alert">
            <div class="alert-title">บัญชี LINE นี้เชื่อมต่อกับ:</div>
            <div class="alert-text">
                <span class="badge">{{ $pendingConnection['existing_user_name'] ?? 'ไม่ทราบ' }}</span>
            </div>
        </div>

        <div class="desc">
            หากคุณดำเนินการต่อ บัญชี LINE นี้จะถูกย้ายมาเชื่อมต่อกับบัญชีของคุณแทน
            และบัญชีเดิมจะถูกยกเลิกการเชื่อมต่อ LINE
        </div>

        <div class="btn-group">
            <form action="{{ route('auth.line.confirm.submit') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-confirm">ยืนยัน เชื่อมต่อกับบัญชีของฉัน</button>
            </form>
            <form action="{{ route('auth.line.cancel') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-cancel">ยกเลิก</button>
            </form>
        </div>
    </div>
</body>
</html>
