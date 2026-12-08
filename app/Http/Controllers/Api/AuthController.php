<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AuthApi\ForgotPasswordRequest;
use App\Http\Requests\AuthApi\LoginRequesst;
use App\Http\Requests\AuthApi\RegisterRequesst;
use App\Http\Requests\AuthApi\resendOtpRequesst;
use App\Http\Requests\AuthApi\ResetPasswordRequest;
use App\Http\Requests\AuthApi\UpdateProfileRequest;
use App\Http\Requests\AuthApi\VerifyOtpRequesst;
use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use PharIo\Manifest\Email;

class AuthController extends Controller
{
    private function sendOtp(User $user, string $purpose)
    {
        $code = (string) random_int(100000, 999999);
        $user->update([
            'otp_code' => $code,
            'otp_purpose' => $purpose,
            'otp_expires_at' => now()->addMinutes(10),
        ]);
        Mail::to($user->email)->send(new OtpMail($code, $purpose));
    }

    private function formatUser(User $user)
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'email_verified_at' => $user->email_verified_at,
            'roles' => $user->getRoleNames()->values(),
        ];
    }

    public function register(RegisterRequesst $request)
    {
        $data = $request->validated();
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),

        ]);

        $user->assignRole('borrower');

        $this->sendOtp($user, 'register');
        $token = $user->createToken('flutter-auth')->plainTextToken;


        return response()->json([
            'message' => 'Account created. OTP code sent to your email.',
            'token'=>$token,
            'email' => $user->email,
            'purpose' => "register"
        ], 201);
    }

    public function verifyOtp(VerifyOtpRequesst $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->firstOrFail();
        if (
            ! $user->otp_code ||
            $user->otp_code !== $data['otp_code'] ||
            $user->otp_purpose !== $data['purpose'] ||
            ! $user->otp_expires_at ||
            now()->greaterThan($user->otp_expires_at)
        ) {
            return response()->json([
                'message' => 'Invalid or expired OTP code.',
            ], 422);
        }

        if ($data['purpose'] === 'register') {
            $user->update([
                'email_verified_at' => now(),
                'otp_code' => null,
                'otp_purpose' => null,
                'otp_expires_at' => null,
            ]);

            $token = $user->createToken('flutter_auth')->plainTextToken;

            return response()->json([
                'message' => 'Email verified successfully.',
                'token' => $token,
                'user' => $this->formatUser($user),
            ]);
        }

        return response()->json([
            'message' => 'OTP verified. You can now set a new password.',
            'email' => $user->email,
            'verified' => true,
        ]);
    }

    public function resendOtp(resendOtpRequesst $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->firstOrFail();
        $this->sendOtp($user, $data['purpose']);
        return response()->json([
            'message' => 'A new OTP code has been sent to your email.'
        ]);
    }

    public function login(LoginRequesst $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            return response()->json([
                'message' => 'Invalid email or password.',
            ], 401);
        }

        if (! $user->email_verified_at) {
            $this->sendOtp($user, 'register');

            return response()->json([
                'message' => 'Email not verified. A new OTP code has been sent.',
                'requires_verification' => true,
                'email' => $user->email,
                'purpose' => 'register',
            ], 403);
        }

        $token = $user->createToken('flutter-auth')->plainTextToken;

        return response()->json([
            'message' => 'Logged in successfully.',
            'token' => $token,
            'user' => $this->formatUser($user),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $data = $request->validated();

        $user = User::where('email', $data['email'])->firstOrFail();
        $this->sendOtp($user, 'reset_password');

        return response()->json([
            'message' => 'OTP code sent to your email for password reset.',
            'email' => $user->email,
            'purpose' => 'reset_password',
        ]);
    }

    public function resetPassword(ResetPasswordRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->firstOrFail();

        if (
            ! $user->otp_code ||
            $user->otp_code !== $data['otp_code'] ||
            $user->otp_purpose !== 'reset_password' ||
            ! $user->otp_expires_at ||
            now()->greaterThan($user->otp_expires_at)
        ) {
            return response()->json([
                'message' => 'Invalid or expired OTP code.',
            ], 422);
        }

        $user->update([
            'password' => Hash::make($data['password']),
            'email_verified_at' => $user->email_verified_at ?? now(),
            'otp_code' => null,
            'otp_purpose' => null,
            'otp_expires_at' => null,
        ]);

        $user->tokens()->delete();

        return response()->json([
            'message' => 'Password reset successfully.',
        ]);
    }

    public function profile(Request $request)
    {
        return response()->json([
            'user' => $this->formatUser($request->user()),
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request)
    {
        $user = $request->user();
        $user->update($request->validated());
        return response()->json([
            'message' => 'Profile updated successfully.',
            'user' => $this->formatUser($user->fresh()),
        ]);
    }

    public function logout(Request $request){
        $request->user()->currentAccessToken()->delete();
        return response()->json([
            'message' => 'Logged out successfully.',
        ]);
    }
}
