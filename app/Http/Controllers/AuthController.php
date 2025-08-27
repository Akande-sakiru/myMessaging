<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends Controller
{

    public function register(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'email'     => 'required|string|email|max:255|unique:users,email',
            'phone'     => 'nullable|string|max:11|unique:users,phone',
            'password'  => 'required|string|min:8|confirmed',
        ]);

        $userId = Str::random(9);

        $user = User::create([
            'user_id'     => $userId,
            'full_name'   => $validated['full_name'],
            'user_type_id' => 2,
            'email'       => $validated['email'],
            'phone'       => $validated['phone'] ?? null,
            'password'    => Hash::make($validated['password']),
        ]);

        $verificationCode = rand(100000, 999999);
        $user->update([
            'email_verification_code' => $verificationCode,
            'email_verification_code_expires_at' => Carbon::now()->addMinutes(5),
        ]);

        // Send verification email
        Mail::raw("Your verification code is: $verificationCode", function ($message) use ($user) {
            $message->to($user->email)->subject('Email Verification Code');
        });

        // Create API token
        $token = $user->createToken("API TOKEN")->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'User created successfully. Please check your email for the verification code.',
            'user'    => $user,
            'authorization' => [
                'token' => $token,
                'type'  => 'bearer',
            ]
        ], 201);
    }


    public function verifyEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
            'code'  => 'required|digits:6',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found.',
            ], 404);
        }

        if ($user->email_verification_code !== $request->code) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid verification code.',
            ], 400);
        }

        if (Carbon::now()->greaterThan($user->email_verification_code_expires_at)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Verification code has expired.',
            ], 400);
        }

        $user->update([
            'email_verified_at' => Carbon::now(),
            'email_verification_code' => null,
            'email_verification_code_expires_at' => null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Email verified successfully.',
            'user'    => $user,
        ], 200);
    }

    public function resendVerificationCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found.',
            ], 404);
        }

        // Already verified
        if ($user->email_verified_at) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Email already verified.',
            ], 400);
        }

        // Rate limit: 1 minute between requests
        if ($user->email_verification_last_sent_at && Carbon::now()->diffInSeconds($user->email_verification_last_sent_at) < 60) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please wait at least 1 minute before requesting another code.',
            ], 429);
        }

        // Generate new code
        $verificationCode = rand(100000, 999999);

        $user->update([
            'email_verification_code' => $verificationCode,
            'email_verification_code_expires_at' => Carbon::now()->addMinutes(5),
            'email_verification_last_sent_at' => Carbon::now(),
        ]);

        // Send email
        Mail::raw("Your new verification code is: $verificationCode", function ($message) use ($user) {
            $message->to($user->email)->subject('Resend Email Verification Code');
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'A new verification code has been sent to your email.',
        ], 200);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        $resetCode = rand(100000, 999999);

        $user->update([
            'password_reset_code' => $resetCode,
            'password_reset_expires_at' => Carbon::now()->addMinutes(10),
        ]);

        // Send email
        Mail::raw("Your password reset code is: $resetCode", function ($message) use ($user) {
            $message->to($user->email)->subject('Password Reset Code');
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'Password reset code sent to your email.',
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email|exists:users,email',
            'code'     => 'required|digits:6',
            'password' => 'required|string|min:8|confirmed', // requires password_confirmation
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found.',
            ], 404);
        }

        // Check if code matches
        if ($user->password_reset_code !== $request->code) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid reset code.',
            ], 400);
        }

        // Check if code expired
        if (Carbon::now()->greaterThan($user->password_reset_expires_at)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Reset code has expired.',
            ], 400);
        }

        // Update password
        $user->update([
            'password' => Hash::make($request->password),
            'password_reset_code' => null,
            'password_reset_expires_at' => null,
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => 'Password has been reset successfully.',
        ], 200);
    }

    public function resendPasswordResetCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email|exists:users,email',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'status'  => 'error',
                'message' => 'User not found.',
            ], 404);
        }

        // Check if already verified
        if ($user->email_verified_at) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Email already verified, no need to resend reset code.',
            ], 400);
        }

        // Prevent abuse: check last resend time
        if ($user->password_reset_last_sent_at && Carbon::now()->diffInSeconds($user->password_reset_last_sent_at) < 60) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please wait at least 1 minute before requesting a new reset code.',
            ], 429);
        }

        // Generate new reset code
        $resetCode = rand(100000, 999999);

        $user->update([
            'password_reset_code'        => $resetCode,
            'password_reset_expires_at'  => Carbon::now()->addMinutes(10),
            'password_reset_last_sent_at' => Carbon::now(), // <-- store last send time
        ]);

        // Send email
        Mail::raw("Your new password reset code is: $resetCode", function ($message) use ($user) {
            $message->to($user->email)->subject('Resend Password Reset Code');
        });

        return response()->json([
            'status'  => 'success',
            'message' => 'A new password reset code has been sent to your email.',
        ], 200);
    }

    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Invalid email or password.',
            ], 401);
        }

        // Ensure email is verified before allowing login
        if (!$user->email_verified_at) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Please verify your email before logging in.',
            ], 403);
        }

        // Create token
        $token = $user->createToken("API TOKEN")->plainTextToken;

        return response()->json([
            'status'  => 'success',
            'message' => 'Login successful.',
            'user'    => $user,
            'authorization' => [
                'token' => $token,
                'type'  => 'bearer',
            ]
        ], 200);
    }

    public function logout(Request $request)
    {
        // Revoke the current access token
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out successfully.',
        ], 200);
    }
}
