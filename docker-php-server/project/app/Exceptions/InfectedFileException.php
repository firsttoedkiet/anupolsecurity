<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * TOR SYS-12: ไฟล์ถูกปฏิเสธจากตัวสแกนมัลแวร์ — render เอง ไม่ต้องแก้อย่าทุก controller
 */
class InfectedFileException extends RuntimeException
{
    public function render($request)
    {
        $message = __('The uploaded file was rejected by the malware scanner.');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->with('error', $message);
    }
}
