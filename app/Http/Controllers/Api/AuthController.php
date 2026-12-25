<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{
    private function sendOtpEmail(string $email, string $otp, string $purpose): void
    {
        Mail::raw("رمز التحقق ({$purpose}) الخاص بك هو: {$otp}\nصالح لمدة 5 دقائق.", function ($message) use ($email, $purpose) {
            $message->to($email)->subject("رمز OTP - {$purpose}");
        });
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'borrower',
            'otp_code' => $otp,
            'otp_expires_at' => $expiresAt,
            'email_verified_at' => null,
        ]);

        $this->sendOtpEmail($user->email, $otp, 'إنشاء الحساب');

        return response()->json([
            'status' => true,
            'message' => 'تم إنشاء الحساب وإرسال رمز OTP إلى البريد الإلكتروني.',
            'otp_expires_at' => $expiresAt->toDateTimeString(),
            'user' => $user,
        ], 201);
    }

    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !$user->otp_code || $user->otp_code !== $validated['otp']) {
            return response()->json([
                'status' => false,
                'message' => 'رمز التحقق (OTP) غير صحيح.',
            ], 422);
        }

        if (!$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return response()->json([
                'status' => false,
                'message' => 'انتهت صلاحية رمز التحقق (OTP).',
            ], 422);
        }

        $user->update([
            'email_verified_at' => now(),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        $token = $user->createToken('flutter-mobile-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'تم توثيق الحساب بنجاح.',
            'token' => $token,
            'token-type' => 'Bearer',
            'user' => $user->fresh(),
        ], 200);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'phone' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('phone', $validated['phone'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            return response()->json([
                'status' => false,
                'message' => 'بيانات الدخول غير صحيحة.',
            ], 401);
        }

        if (!$user->email_verified_at) {
            return response()->json([
                'status' => false,
                'message' => 'يرجى تأكيد الحساب عبر رمز OTP المرسل إلى البريد الإلكتروني أولاً.',
            ], 403);
        }

        $token = $user->createToken('flutter-mobile-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'تم تسجيل الدخول بنجاح.',
            'token' => $token,
            'token-type' => 'Bearer',
            'user' => $user,
        ], 200);
    }

    public function forgotPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
        ]);

        $user = User::where('email', $validated['email'])->first();
        $otp = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(5);

        $user->update([
            'otp_code' => $otp,
            'otp_expires_at' => $expiresAt,
        ]);

        $this->sendOtpEmail($user->email, $otp, 'نسيت كلمة السر');

        return response()->json([
            'status' => true,
            'message' => 'تم إرسال رمز التحقق إلى بريدك الإلكتروني.',
            'otp_expires_at' => $expiresAt->toDateTimeString(),
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !$user->otp_code || $user->otp_code !== $validated['otp']) {
            return response()->json([
                'status' => false,
                'message' => 'رمز التحقق غير صحيح.',
            ], 422);
        }

        if (!$user->otp_expires_at || now()->greaterThan($user->otp_expires_at)) {
            return response()->json([
                'status' => false,
                'message' => 'انتهت صلاحية رمز التحقق.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($validated['password']),
            'otp_code' => null,
            'otp_expires_at' => null,
        ]);

        $token = $user->createToken('flutter-mobile-app')->plainTextToken;

        return response()->json([
            'status' => true,
            'message' => 'تم تعديل كلمة السر بنجاح.',
            'token' => $token,
            'token-type' => 'Bearer',
            'user' => $user->fresh(),
        ], 200);
    }
    public function user(Request $request)
    {
    return response()->json([
        'status' => true,
        'user' => $request->user(),
    ], 200);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status' => true,
            'message' => 'تم تسجيل الخروج بنجاح.',
        ], 200);
    }
}