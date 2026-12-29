<?php

namespace App\Exceptions;

use DomainException;
use Illuminate\Http\Request;

class MissingAuthorizedSignatureException extends DomainException
{
    public function __construct()
    {
        parent::__construct(__('ยังอนุมัติไม่ได้ ต้องให้ CEO ลงลายเซ็นช่องผู้มีอำนาจลงนามก่อน'));
    }

    public function report(): bool
    {
        return true;
    }

    public function render(Request $request)
    {
        if ($request->ajax() || $request->expectsJson()) {
            return response()->json(['status' => 'error', 'message' => $this->getMessage()], 422);
        }

        return redirect()->back()->with('error', $this->getMessage())->withInput($request->except('attachment'));
    }
}
