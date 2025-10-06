<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Tymon\JWTAuth\Facades\JWTAuth;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Mail;
use App\Mail\VerificationCodeMail;
use App\Mail\ResetCodeMail;
use Illuminate\Support\Str;
use Carbon\Carbon;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed'
        ]);

        $user = User::create([
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->profile()->create([
            'name' => $request->name
        ]);

        $code = (string) random_int(100000, 999999);
        $user->verification_code = $code;
        $user->verification_expires_at = Carbon::now()->addMinutes(10);
        $user->save();

        Mail::to($user->email)->send(new VerificationCodeMail($code));

        return response()->json([
            'message' => 'Registered successfully. A verification code has been emailed to you.'
        ], 201);
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|max:10',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'Invalid email or code.'], 422);
        }

        if (!$user->verification_code || !$user->verification_expires_at) {
            return response()->json(['message' => 'No verification code found.'], 422);
        }

        if (Carbon::now()->greaterThan($user->verification_expires_at)) {
            return response()->json(['message' => 'Verification code expired.'], 422);
        }

        if (hash_equals($user->verification_code, $request->code) === false) {
            return response()->json(['message' => 'Invalid verification code.'], 422);
        }

        $user->email_verified_at = Carbon::now();
        $user->verification_code = null;
        $user->verification_expires_at = null;
        $user->save();

        $token = JWTAuth::fromUser($user);

        return response()->json([
            'message' => 'Email verified successfully.',
            'token' => $token,
        ]);
    }

    public function resendCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'User not found.'], 404);
        }

        if ($user->email_verified_at) {
            return response()->json(['message' => 'Email already verified.'], 422);
        }

        // Simple throttle: only allow resend every 60 seconds
        if ($user->verification_expires_at && now()->lt($user->verification_expires_at->subMinutes(9))) {
            return response()->json(['message' => 'Please wait before requesting a new code.'], 429);
        }

        $code = (string) random_int(100000, 999999);
        $user->verification_code = $code;
        $user->verification_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::to($user->email)->send(new VerificationCodeMail($code));

        return response()->json(['message' => 'A new verification code has been sent.']);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['message' => 'If the email exists, a reset code has been sent.']);
        }

        $code = (string) random_int(100000, 999999);
        $user->reset_code = $code;
        $user->reset_expires_at = now()->addMinutes(10);
        $user->save();

        Mail::to($user->email)->send(new ResetCodeMail($code));

        return response()->json(['message' => 'If the email exists, a reset code has been sent.']);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|max:10',
            'password' => 'required|string|min:6',
        ]);

        $user = User::where('email', $request->email)->first();
        if (!$user || !$user->reset_code || !$user->reset_expires_at) {
            return response()->json(['message' => 'Invalid email or code.'], 422);
        }

        if (now()->greaterThan($user->reset_expires_at)) {
            return response()->json(['message' => 'Reset code expired.'], 422);
        }

        if (!hash_equals($user->reset_code, $request->code)) {
            return response()->json(['message' => 'Invalid reset code.'], 422);
        }

        $user->password = Hash::make($request->password);
        $user->reset_code = null;
        $user->reset_expires_at = null;
        $user->save();

        // Generate a new token for the user after password reset
        $token = JWTAuth::fromUser($user);

        return response()->json([
            'message' => 'Password updated successfully.',
            'token' => $token
        ]);
    }


    public function login(Request $request)
    {
        $credentials = $request->only('email', 'password');

        if (!$token = JWTAuth::attempt($credentials)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $user = auth()->user();
        if (!$user->email_verified_at) {
            return response()->json([
                'message' => 'Email not verified. Please verify your email to continue.'
            ], 403);
        }

        return response()->json(['token' => $token]);
    }

    public function refresh(Request $request)
    {
        try {
            // Try to get token from Authorization header first
            $token = JWTAuth::getToken();
            
            // If no token in header, try to get from request body
            if (!$token && $request->has('token')) {
                $token = $request->token;
            }
            
            if (!$token) {
                return response()->json([
                    'success' => false,
                    'message' => 'Token is required.',
                    'error' => 'Token Error',
                    'code' => 'token_error'
                ], 401);
            }
            
            // Set the token for JWT to use
            JWTAuth::setToken($token);
            
            // Refresh the token
            $newToken = JWTAuth::refresh();
            
            return response()->json([
                'success' => true,
                'token' => $newToken
            ]);
            
        } catch (\Tymon\JWTAuth\Exceptions\TokenExpiredException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token has expired.',
                'error' => 'Token Expired',
                'code' => 'token_expired'
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\TokenInvalidException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token is invalid.',
                'error' => 'Invalid Token',
                'code' => 'token_invalid'
            ], 401);
        } catch (\Tymon\JWTAuth\Exceptions\JWTException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Token could not be parsed.',
                'error' => 'Token Error',
                'code' => 'token_error'
            ], 401);
        }
    }
}
