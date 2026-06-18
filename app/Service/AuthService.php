<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Str;
use App\Models\RefreshToken;

class AuthService
{
    public function generateTokens($user)
    {
        // access token (Sanctum)
        $accessToken = $user->createToken('auth_token')->plainTextToken;

        // refresh token
        $refreshToken = Str::random(64);

        RefreshToken::create([
            'user_id' => $user->id,
            'token' => hash('sha256', $refreshToken),
            'expires_at' => Carbon::now()->addDays(7),
        ]);

        return [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
        ];
    }
}