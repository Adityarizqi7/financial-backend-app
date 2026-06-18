<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\SigninRequest;
use App\Models\RefreshToken;
use App\Models\User;
use App\Services\ApiResponseService;
use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(RegisterRequest $register_request, AuthService $authService)
    {
        $user = User::create($register_request->validated());

        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            ...$tokens
        ], 'Pendataran Pengguna Berhasil, Silahkan Verifikasi Email Anda dengan OTP', 200);
    }

    public function signin(SigninRequest $signin_request, AuthService $authService)
    {
        $user = User::where('email', $signin_request->email)->first();

        if (!$user || !Hash::check($signin_request->password, $user->password)) {
            return ApiResponseService::error(
                'Kredensial Andal Salah',
                null,
                401
            );
        }

        $user->last_signin = now();
        $user->last_visit = now();
        $user->last_page_visited = '/signin';
        $user->save();
        
        $user->tokens()->delete();
        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            ...$tokens
        ], 'Berhasil Masuk', 200);
    }

    public function refresh(Request $request, AuthService $authService) {
        $hashed = hash('sha256', $request->refresh_token);

        $refreshToken = RefreshToken::where('token', $hashed)->first();

        if (!$refreshToken || $refreshToken->expires_at < now()) {
            return response()->json(['message' => 'Invalid refresh token'], 401);
        }

        $user = $refreshToken->user;
        $refreshToken->delete();
        $tokens = $authService->generateTokens($user);

        return ApiResponseService::success([
            ...$tokens
        ]);
    }

    public function logout(Request $request) {
        auth_user()->currentAccessToken()->delete();

        RefreshToken::where('user_id', $request->user()->id)->delete();

        return ApiResponseService::success([], 'Anda Telah Keluar', 200);
    }
}