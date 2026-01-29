<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class TikTokService
{
    public function getAuthUrl(): array
    {
        $state = Str::random(40);
        $codeVerifier = Str::random(128);
        $codeChallenge = strtr(rtrim(base64_encode(hash('sha256', $codeVerifier, true)), '='), '+/', '-_');

        Cache::put("tiktok_code_verifier:{$state}", $codeVerifier, now()->addMinutes(10));

        $params = http_build_query([
            'client_key' => config('tiktok.client_key'),
            'scope' => config('tiktok.scopes'),
            'response_type' => 'code',
            'redirect_uri' => config('tiktok.redirect_uri'),
            'state' => $state,
            'code_challenge' => $codeChallenge,
            'code_challenge_method' => 'S256',
        ]);

        return [
            'auth_url' => config('tiktok.auth_url') . '?' . $params,
            'state' => $state,
        ];
    }

    public function getCodeVerifier(string $state): ?string
    {
        return Cache::pull("tiktok_code_verifier:{$state}");
    }

    public function exchangeCodeForToken(string $code, string $codeVerifier): array
    {
        $response = Http::asForm()->post(config('tiktok.token_url'), [
            'client_key' => config('tiktok.client_key'),
            'client_secret' => config('tiktok.client_secret'),
            'code' => $code,
            'grant_type' => 'authorization_code',
            'redirect_uri' => config('tiktok.redirect_uri'),
            'code_verifier' => $codeVerifier,
        ]);

        $data = $response->json();

        Log::debug('TikTok token exchange response', ['status' => $response->status(), 'body' => $data]);

        if ($response->failed() || isset($data['error'])) {
            throw new \RuntimeException(
                'TikTok token exchange failed: ' . json_encode($data)
            );
        }

        return $data;
    }

    public function getUserInfo(string $accessToken): array
    {
        $fields = implode(',', [
            'open_id',
            'username',
            'display_name',
            'avatar_url',
            'avatar_large_url',
            'follower_count',
            'following_count',
            'likes_count',
            'video_count',
            'bio_description',
            'profile_deep_link',
        ]);

        $response = Http::withToken($accessToken)
            ->get(config('tiktok.user_info_url'), [
                'fields' => $fields,
            ]);

        $data = $response->json();

        Log::debug('TikTok user info response', ['status' => $response->status(), 'body' => $data]);

        if ($response->failed() || (isset($data['error']) && $data['error']['code'] !== 'ok')) {
            throw new \RuntimeException(
                'TikTok user info request failed: ' . json_encode($data['error'] ?? $data)
            );
        }

        return $data['data']['user'] ?? [];
    }
}
