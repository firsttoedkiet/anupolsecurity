<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use App\Models\User;
use App\Models\LoggedHistory;
use App\Services\PatrolWorkService;
use App\Support\BuddhistEraYearNormalizer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'login' => 'required|string',
            'password' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $loginField = $request->input('login');
        $password = $request->input('password');

        // Check if input is email or phone number
        $field = filter_var($loginField, FILTER_VALIDATE_EMAIL) ? 'email' : 'phone_number';

        // Additional sanitization for phone number
        if ($field === 'phone_number') {
            // Remove any non-numeric characters if needed, depending on how it's stored
            $loginField = preg_replace('/\D/', '', $loginField);
        }

        // Attempt login
        if (Auth::attempt([$field => $loginField, 'password' => $password], $request->remember)) {
            $user = Auth::user();

            // Check if active
            if ($user->is_active == 0) {
                Auth::logout();
                return response()->json([
                    'status' => 'error',
                    'message' => __('Your account is temporarily inactive. Please contact your administrator to reactivate your account.')
                ], 403);
            }

            // Check email verification (optional for API, but recommended)
            // if (empty($user->email_verified_at)) {
            //     Auth::logout();
            //     return response()->json(['status' => 'error', 'message' => 'Email verification required.'], 403);
            // }

            // Subscription check for owner
            if ($user->type == 'owner') {
                if ($user->subscription_expire_date != null && date('Y-m-d') > $user->subscription_expire_date) {
                    // Update subscription status logic here if needed
                    // assignSubscription(1); 
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Your subscription has expired.'
                    ], 403);
                }
            }

            // Record login history
            // userLoggedHistory(); function might need adjustment for API context or reimplementation
            // Record login history
            if (Auth::check()) {
                $serverip = $request->ip();

                // Initialize basic data
                $data = [
                    'status' => 'success',
                    'country' => '',
                    'countryCode' => '',
                    'region' => '',
                    'regionName' => '',
                    'city' => '',
                    'zip' => '',
                    'lat' => '',
                    'lon' => '',
                    'timezone' => '',
                    'isp' => '',
                    'org' => '',
                    'as' => '',
                    'query' => $serverip,
                ];

                // Try to get IP details, but don't stop if it fails
                try {
                    $ipData = @unserialize(file_get_contents('http://ip-api.com/php/' . $serverip));
                    if ($ipData && is_array($ipData) && isset($ipData['status']) && $ipData['status'] == 'success') {
                        $data = array_merge($data, $ipData);
                    }
                } catch (\Exception $e) {
                    // Ignore API failures
                }

                $userAgent = $request->header('User-Agent');
                $browser = new \WhichBrowser\Parser($userAgent);

                // Skip bot check for API or handle differently if needed, 
                // but for now let's just record it.

                $data['browser'] = $browser->browser->name ?? null;
                $data['os'] = $browser->os->name ?? null;
                $data['language'] = $request->header('Accept-Language') ? mb_substr($request->header('Accept-Language'), 0, 2) : null;

                // Use helper for device type if available, or basic check
                $data['device'] = User::getDevice($userAgent);

                $data['referrer_host'] = ''; // API typically has no referrer
                $data['referrer_path'] = '';

                $result = json_encode($data);

                $obj = new LoggedHistory();
                $obj->user_id = Auth::user()->id;
                $obj->ip = $serverip;
                $obj->date = date('Y-m-d H:i:s');
                $obj->details = $result; // Save full JSON details
                $obj->type = 'api';
                $obj->parent_id = Auth::user()->parent_id;
                $obj->save();
            }

            // Create Token
            $token = $user->createToken('auth_token')->plainTextToken;

            $user->load('guards');
            $this->appendMobileGuardFields($user);

            $userData = $user->toArray();
            $userData['role'] = $userData['type'] ?? null;
            unset($userData['type']);
            $userData['permissions'] = $user->getAllPermissions()->pluck('name')->values()->toArray();
            $userData['is_patrol_role'] = $this->userHasPatrolRole($user);

            return response()->json([
                'status' => 'success',
                'message' => 'Login successful',
                'user' => $userData,
                'token' => $token,
                'token_type' => 'Bearer',
            ], 200);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Invalid credentials'
        ], 401);
    }

    /**
     * ส่งลิงก์รีเซ็ตรหัสผ่านทางอีเมล
     * POST /api/forgot-password
     */
    public function forgotPassword(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'email' => ['required', 'email'],
            ], [
                'email.required' => 'กรุณาระบุอีเมล',
                'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            ]);

            if ($validator->fails()) {
                $firstError = $validator->errors()->first();
                return response()->json([
                    'status' => 'error',
                    'message' => $firstError,
                    'system_response' => ['message' => $firstError],
                    'errors' => $validator->errors()
                ], 422);
            }

            try {
                smtpDetail(1);
            } catch (\Throwable $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'ระบบยังไม่ได้ตั้งค่าการส่งอีเมล กรุณาติดต่อผู้ดูแลระบบ',
                    'system_response' => ['message' => 'ระบบยังไม่ได้ตั้งค่าการส่งอีเมล กรุณาติดต่อผู้ดูแลระบบ']
                ], 422);
            }

            $status = Password::sendResetLink($request->only('email'));

            if ($status == Password::RESET_LINK_SENT) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'ส่งลิงก์รีเซ็ตรหัสผ่านไปที่อีเมลของคุณแล้ว กรุณาตรวจสอบอีเมล',
                    'system_response' => ['message' => 'ส่งลิงก์รีเซ็ตรหัสผ่านไปที่อีเมลของคุณแล้ว กรุณาตรวจสอบอีเมล']
                ], 200);
            }

            $messages = [
                'passwords.user' => 'ไม่พบผู้ใช้ที่มีอีเมลนี้ในระบบ',
                'passwords.throttled' => 'กรุณารอสักครู่ก่อนลองอีกครั้ง',
            ];
            $message = $messages[$status] ?? 'เกิดข้อผิดพลาด กรุณาลองใหม่';

            return response()->json([
                'status' => 'error',
                'message' => $message,
                'system_response' => ['message' => $message]
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Forgot password email failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
            $msg = 'ไม่สามารถส่งอีเมลได้ อาจเป็นเพราะระบบอีเมลยังไม่ได้ตั้งค่า กรุณาติดต่อผู้ดูแลระบบ';
            return response()->json([
                'status' => 'error',
                'message' => $msg,
                'system_response' => ['message' => $msg]
            ], 422);
        }
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Logged out successfully'
        ], 200);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load(['guards', 'schedulings' => function ($q) {
            $q->whereDate('start_date', '<=', now())->whereDate('end_date', '>=', now())->with('clients:id,name');
        }]);
        $this->appendMobileGuardFields($user);
        $user->unsetRelation('guards');
        $user->setRelation('schedulings', collect($user->schedulings->map(function ($s) {
            return [
                'id' => $s->id,
                'start_date' => $s->start_date,
                'end_date' => $s->end_date,
                'location' => $s->location,
                'duty_time' => $s->duty_time,
                'company' => $s->clients ? $s->clients->name : null,
            ];
        })->values()->all()));

        $payload = $user->toArray();
        $payload['permissions'] = $user->getAllPermissions()->pluck('name')->values()->toArray();
        $payload['is_patrol_role'] = $this->userHasPatrolRole($user);

        return response()->json([
            'status' => 'success',
            'user' => $payload
        ], 200);
    }

    /**
     * ผู้ใช้มีบทบาทสายตรวจ (ชื่อ role ตาม config patrol.role_name) ภายใต้ tenant หรือไม่ — ใช้บนแอปมือถือ
     */
    private function userHasPatrolRole(User $user): bool
    {
        $parentId = $user->type === 'owner' ? (int) $user->id : (int) ($user->parent_id ?? 0);
        if ($parentId <= 0) {
            return false;
        }

        return app(PatrolWorkService::class)->isPatrolRoleUserForParent($parentId, (int) $user->id);
    }

    /**
     * ฟิลด์จาก guards สำหรับแอปมือถือ (รหัสพนักงาน, วันเริ่มงาน)
     */
    private function appendMobileGuardFields(User $user): void
    {
        $guard = $user->relationLoaded('guards') ? $user->guards : $user->guards()->first();

        $user->employee_code = $guard ? guardPrefix() . $guard->guard_id : null;
        $user->join_date = $this->resolveMobileJoinDate($user, $guard);
    }

    /**
     * วันเริ่มงานบนแอป: guards.join_date — ถ้าไม่มีและเป็น Patrol ใช้ users.created_at (สอดคล้อง WithdrawMoneyService)
     */
    private function resolveMobileJoinDate(User $user, $guard): ?string
    {
        $rawJoin = $guard?->join_date;
        if ($rawJoin !== null && $rawJoin !== '') {
            $ymd = $rawJoin instanceof Carbon
                ? $rawJoin->format('Y-m-d')
                : (string) $rawJoin;

            return BuddhistEraYearNormalizer::joinDateYearToGregorianDateString($ymd) ?? $ymd;
        }

        if ($this->isPatrolTypeUser($user) && $user->created_at) {
            return Carbon::parse($user->created_at)->format('Y-m-d');
        }

        return null;
    }

    /** users.type = Patrol (ไม่สนตัวพิมพ์) */
    private function isPatrolTypeUser(User $user): bool
    {
        return strcasecmp(trim((string) ($user->type ?? '')), 'Patrol') === 0;
    }

    /**
     * Update user profile (POST /api/profile)
     * Accepts: name, phone_number, profile (file)
     * Note: Using POST instead of PUT to support multipart/form-data with file uploads
     */
    public function updateProfile(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'phone_number' => 'sometimes|nullable|string|max:50',
            'profile' => 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:' . fileMaxKb('upload'),
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if ($request->filled('name')) {
            $user->name = $request->name;
        }
        if ($request->has('phone_number')) {
            $user->phone_number = $request->phone_number;
        }

        if ($request->hasFile('profile')) {
            if ($user->profile && Storage::disk('public')->exists('upload/profile/' . $user->profile)) {
                Storage::disk('public')->delete('upload/profile/' . $user->profile);
            }
            $file = $request->file('profile');
            $filename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $extension = $file->getClientOriginalExtension();
            $fileNameToStore = $filename . '_' . time() . '.' . $extension;
            $file->storeAs('upload/profile', $fileNameToStore, 'public');
            $user->profile = $fileNameToStore;
        }

        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Profile updated successfully',
            'user' => $user
        ], 200);
    }

    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'current_password.required' => 'รหัสผ่านเดิมต้องระบุ',
            'password.required' => 'รหัสผ่านใหม่ต้องระบุ',
            'password.min' => 'รหัสผ่านใหม่ต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'รหัสผ่านใหม่กับยืนยันรหัสผ่านไม่ตรงกัน',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'errors' => $validator->errors()
            ], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json([
                'status' => 'error',
                'message' => 'รหัสผ่านเดิมไม่ถูกต้อง'
            ], 422);
        }

        if (\App\Support\PhonePassword::matches($request->password, $user->phone_number)) {
            return response()->json([
                'status' => 'error',
                'errors' => ['password' => ['รหัสผ่านต้องไม่ตรงกับเบอร์โทรศัพท์']],
            ], 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Password changed successfully'
        ], 200);
    }

    /**
     * สร้าง token สำหรับเชื่อมต่อ Line จาก mobile app
     * POST /api/line/connect-token
     */
    public function lineConnectToken(Request $request)
    {
        $user = $request->user();
        $token = Str::random(64);

        // เก็บ token ใน cache 10 นาที
        Cache::put('line_mobile_connect_' . $token, $user->id, now()->addMinutes(10));

        $url = url('/auth/line/mobile-connect?token=' . $token);

        return response()->json([
            'status' => 'success',
            'url' => $url,
        ], 200);
    }

    /**
     * ยกเลิกการเชื่อมต่อ Line
     * DELETE /api/line/disconnect
     */
    public function lineDisconnect(Request $request)
    {
        $user = $request->user();
        $user->line_user_id = null;
        $user->line_display_name = null;
        $user->save();

        return response()->json([
            'status' => 'success',
            'message' => 'ยกเลิกการเชื่อมต่อ LINE สำเร็จ',
        ], 200);
    }
}
