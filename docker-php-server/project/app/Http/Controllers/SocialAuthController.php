<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class SocialAuthController extends Controller
{
    public function redirectToLine(Request $request)
    {
        if ($request->query('from') === 'prompt') {
            session()->put('line_connect_from_prompt', true);
        }
        return Socialite::buildProvider(\SocialiteProviders\Line\Provider::class, config("services.line"))->redirect();
    }

    /**
     * Mobile app เรียก URL นี้เพื่อเริ่มเชื่อมต่อ Line
     * ใช้ one-time token จาก API /api/line/connect-token
     */
    public function mobileLineConnect(Request $request)
    {
        $token = $request->query('token');
        if (!$token) {
            return response('Token ไม่ถูกต้อง', 400);
        }

        $userId = Cache::pull('line_mobile_connect_' . $token);
        if (!$userId) {
            return response('Token หมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง', 400);
        }

        $user = User::find($userId);
        if (!$user) {
            return response('ไม่พบผู้ใช้', 404);
        }

        // Login ผ่าน web session เพื่อให้ callback ของ Line ทำงานได้
        Auth::login($user);
        session()->put('line_connect_from_mobile', true);

        return Socialite::buildProvider(\SocialiteProviders\Line\Provider::class, config("services.line"))->redirect();
    }

    public function handleLineCallback()
    {
        return $this->handleCallback();
    }

    protected function handleCallback()
    {
        try {
            $socialUser = Socialite::buildProvider(\SocialiteProviders\Line\Provider::class, config("services.line"))->user();
        } catch (\Exception $e) {
            \Log::error('Line Login Error: ' . $e->getMessage());
            if (session()->pull('line_connect_from_mobile')) {
                return response()->view('auth.line-mobile-error', [
                    'message' => 'เชื่อมต่อ LINE ไม่สำเร็จ กรุณาลองใหม่อีกครั้ง',
                ]);
            }
            return redirect()->route('login')->with('error', __('Login with Line failed. Please try again.'));
        }

        $lineUserId = $socialUser->getId();
        $lineDisplayName = $socialUser->getName();

        if (Auth::check()) {
            // User is already logged in, connect the account
            $user = Auth::user();

            // Check if this Line ID is already connected to another account
            $existingUser = User::where('line_user_id', $lineUserId)->where('id', '!=', $user->id)->first();
            if ($existingUser) {
                // Store LINE data in session and redirect to confirmation page
                session()->put('line_pending_connection', [
                    'line_user_id' => $lineUserId,
                    'line_display_name' => $lineDisplayName,
                    'existing_user_id' => $existingUser->id,
                    'existing_user_name' => $existingUser->name,
                ]);
                return redirect()->route('auth.line.confirm');
            }

            $user->line_user_id = $lineUserId;
            $user->line_display_name = $lineDisplayName;
            $user->save();

            // Mobile flow: แสดงหน้าสำเร็จแทน redirect
            if (session()->pull('line_connect_from_mobile')) {
                return response()->view('auth.line-mobile-success', [
                    'displayName' => $lineDisplayName,
                ]);
            }

            if (session()->pull('line_connect_from_prompt')) {
                $url = session('line_connect_intended', route('home'));
                session()->forget('line_connect_intended');
                return redirect()->to($url)->with('success', __('Line account connected successfully.'));
            }
            return redirect()->route('setting.index')->with('success', __('Line account connected successfully.'));
        } else {
            // User is trying to login
            $user = User::where('line_user_id', $lineUserId)->first();

            if ($user) {
                Auth::login($user);
                return redirect()->intended('dashboard');
            } else {
                return redirect()->route('login')->with('error', __('This Line account is not connected to any user.'));
            }
        }
    }

    public function showLineConnectPrompt()
    {
        $user = Auth::user();
        if (!empty($user->line_user_id)) {
            return redirect()->to(session('line_connect_intended', route('home')));
        }
        return view('auth.connect-line-prompt');
    }

    public function skipLineConnect()
    {
        $url = session('line_connect_intended', route('home'));
        session()->forget('line_connect_intended');
        return redirect()->to($url);
    }

    public function showLineConfirmDuplicate()
    {
        $pendingConnection = session('line_pending_connection');
        if (!$pendingConnection) {
            if (session('line_connect_from_mobile')) {
                return response()->view('auth.line-mobile-error', [
                    'message' => 'ไม่พบข้อมูลการเชื่อมต่อ LINE ที่รอดำเนินการ',
                ]);
            }
            return redirect()->route('setting.index')->with('error', __('No pending LINE connection found.'));
        }

        // Mobile: ใช้ view แยกสำหรับ mobile
        if (session('line_connect_from_mobile')) {
            return response()->view('auth.line-mobile-confirm', compact('pendingConnection'));
        }

        return view('auth.confirm-line-duplicate', compact('pendingConnection'));
    }

    public function confirmLineConnection()
    {
        $pendingConnection = session('line_pending_connection');
        $isMobile = session('line_connect_from_mobile');

        if (!$pendingConnection) {
            if ($isMobile) {
                return response()->view('auth.line-mobile-error', [
                    'message' => 'ไม่พบข้อมูลการเชื่อมต่อ LINE ที่รอดำเนินการ',
                ]);
            }
            return redirect()->route('setting.index')->with('error', __('No pending LINE connection found.'));
        }

        $user = Auth::user();

        // ลบ LINE จากบัญชีเดิมที่เชื่อมอยู่
        $existingUser = User::find($pendingConnection['existing_user_id']);
        if ($existingUser) {
            $existingUser->line_user_id = null;
            $existingUser->line_display_name = null;
            $existingUser->save();
        }

        $user->line_user_id = $pendingConnection['line_user_id'];
        $user->line_display_name = $pendingConnection['line_display_name'];
        $user->save();

        session()->forget('line_pending_connection');

        // Mobile flow: แสดงหน้าสำเร็จ
        if (session()->pull('line_connect_from_mobile')) {
            return response()->view('auth.line-mobile-success', [
                'displayName' => $pendingConnection['line_display_name'],
            ]);
        }

        if (session()->pull('line_connect_from_prompt')) {
            $url = session('line_connect_intended', route('home'));
            session()->forget('line_connect_intended');
            return redirect()->to($url)->with('success', __('Line account connected successfully.'));
        }
        return redirect()->route('setting.index')->with('success', __('Line account connected successfully.'));
    }

    public function cancelLineConnection()
    {
        $isMobile = session('line_connect_from_mobile');
        session()->forget('line_pending_connection');

        if ($isMobile) {
            session()->forget('line_connect_from_mobile');
            return response()->view('auth.line-mobile-error', [
                'message' => 'ยกเลิกการเชื่อมต่อ LINE แล้ว',
            ]);
        }

        if (session()->has('line_connect_from_prompt')) {
            session()->forget('line_connect_from_prompt');
            return redirect()->route('auth.line.prompt')->with('error', __('LINE connection cancelled.'));
        }
        return redirect()->route('setting.index')->with('error', __('LINE connection cancelled.'));
    }

    public function disconnectLine()
    {
        $user = Auth::user();
        $user->line_user_id = null;
        $user->line_display_name = null;
        $user->save();

        return redirect()->route('setting.index')->with('success', __('Line account disconnected successfully.'));
    }
}
