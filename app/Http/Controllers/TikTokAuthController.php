<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\TikTokService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class TikTokAuthController extends Controller
{
    public function __construct(
        private TikTokService $tikTokService,
    ) {}

    #[OA\Get(
        path: '/api/tiktok/auth-url',
        summary: 'Get TikTok Authorization URL',
        description: 'Generate a TikTok OAuth 2.0 authorization URL with PKCE. The code_verifier is stored server-side in cache, keyed by state.',
        tags: ['TikTok Auth'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Authorization URL generated successfully',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(
                            property: 'auth_url',
                            type: 'string',
                            example: 'https://www.tiktok.com/v2/auth/authorize/?client_key=...&code_challenge=...&code_challenge_method=S256',
                        ),
                        new OA\Property(
                            property: 'state',
                            type: 'string',
                            example: 'DaYQGjrKcPMBPQX7odMk56EON1r42lZRN5RWJ6p6',
                        ),
                    ],
                ),
            ),
        ],
    )]
    public function authUrl(): JsonResponse
    {
        $data = $this->tikTokService->getAuthUrl();

        return response()->json($data);
    }

    public function redirect(): RedirectResponse
    {
        $data = $this->tikTokService->getAuthUrl();

        return redirect()->away($data['auth_url']);
    }

    #[OA\Get(
        path: '/api/tiktok/callback',
        summary: 'TikTok OAuth Callback',
        description: 'TikTok redirects here with code and state. Exchanges code for token, fetches user info, and returns a Sanctum API token.',
        tags: ['TikTok Auth'],
        parameters: [
            new OA\Parameter(name: 'code', in: 'query', required: true, description: 'Authorization code from TikTok', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'state', in: 'query', required: true, description: 'State parameter for PKCE code_verifier lookup', schema: new OA\Schema(type: 'string')),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Login successful',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'token', type: 'string', description: 'Sanctum Bearer token', example: '1|abc123def456...'),
                        new OA\Property(property: 'user', ref: '#/components/schemas/User'),
                    ],
                ),
            ),
            new OA\Response(
                response: 400,
                description: 'Invalid or expired state',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'Invalid or expired state parameter.'),
                    ],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'Validation error',
            ),
            new OA\Response(
                response: 500,
                description: 'TikTok API error',
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: 'message', type: 'string', example: 'TikTok token exchange failed: ...'),
                    ],
                ),
            ),
        ],
    )]
    public function callback(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'code' => 'required|string',
            'state' => 'required|string',
        ]);

        $codeVerifier = $this->tikTokService->getCodeVerifier($request->input('state'));

        if (! $codeVerifier) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Invalid or expired state parameter.'], 400);
            }
            return redirect('/')->with('error', 'Invalid or expired state. Please try again.');
        }

        $tokenData = $this->tikTokService->exchangeCodeForToken(
            $request->input('code'),
            $codeVerifier,
        );

        $accessToken = $tokenData['access_token'];
        $refreshToken = $tokenData['refresh_token'] ?? null;
        $expiresIn = $tokenData['expires_in'] ?? 86400;
        $openId = $tokenData['open_id'];

        $userInfo = $this->tikTokService->getUserInfo($accessToken);

        $user = User::updateOrCreate(
            ['open_id' => $openId],
            [
                'username' => $userInfo['username'] ?? null,
                'display_name' => $userInfo['display_name'] ?? null,
                'avatar_url' => $userInfo['avatar_url'] ?? null,
                'avatar_large_url' => $userInfo['avatar_large_url'] ?? null,
                'follower_count' => $userInfo['follower_count'] ?? 0,
                'following_count' => $userInfo['following_count'] ?? 0,
                'likes_count' => $userInfo['likes_count'] ?? 0,
                'video_count' => $userInfo['video_count'] ?? 0,
                'bio_description' => $userInfo['bio_description'] ?? null,
                'profile_deep_link' => $userInfo['profile_deep_link'] ?? null,
                'tiktok_access_token' => $accessToken,
                'tiktok_refresh_token' => $refreshToken,
                'tiktok_token_expires_at' => Carbon::now()->addSeconds($expiresIn),
            ]
        );

        $user->tokens()->delete();
        $token = $user->createToken('tiktok-auth')->plainTextToken;

        if ($request->wantsJson()) {
            return response()->json([
                'token' => $token,
                'user' => $user,
            ]);
        }

        return redirect('/dashboard?token=' . urlencode($token));
    }
}
