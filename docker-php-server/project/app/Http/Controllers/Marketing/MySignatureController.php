<?php

namespace App\Http\Controllers\Marketing;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Marketing\ApproverSignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * แก้ได้เฉพาะลายเซ็นของผู้ที่เข้าสู่ระบบอยู่ จึงไม่รับรหัสผู้ใช้จากภายนอก
 */
class MySignatureController extends Controller
{
    public function __construct(private ApproverSignatureService $signatures)
    {
    }

    public function edit(): View
    {
        return view('user.my-signature', [
            'preview' => $this->signatures->previewDataUrl($this->owner()),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $this->owner();
        $request->validate([
            'signature_file' => 'nullable|file|mimes:png|max:512',
            'signature_mine' => 'nullable|string|max:750000',
        ]);

        if ($request->hasFile('signature_file')) {
            $binary = (string) $request->file('signature_file')->get();
        } elseif ($request->filled('signature_mine')) {
            $binary = $this->signatures->decodeDataUrl((string) $request->input('signature_mine'));
        } else {
            throw ValidationException::withMessages(['signature' => __('กรุณาวาดลายเซ็นหรือเลือกไฟล์ PNG')]);
        }

        $this->signatures->saveForUser($user, $binary);

        return redirect()->route('profile.signature.edit')->with('success', __('บันทึกลายเซ็นของคุณแล้ว'));
    }

    public function destroy(): RedirectResponse
    {
        $this->signatures->removeForUser($this->owner());

        return redirect()->route('profile.signature.edit')->with('success', __('ลบลายเซ็นของคุณแล้ว เอกสารที่อนุมัติไปก่อนหน้านี้ไม่เปลี่ยน'));
    }

    private function owner(): User
    {
        abort_if(app('impersonate')->isImpersonating(), 403, __('จัดการลายเซ็นแทนผู้อื่นไม่ได้'));

        return User::findOrFail(Auth::id());
    }
}
