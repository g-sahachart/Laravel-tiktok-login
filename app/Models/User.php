<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'User',
    properties: [
        new OA\Property(property: 'id', type: 'integer', example: 1),
        new OA\Property(property: 'open_id', type: 'string', example: 'afd97af1-2345-6789-abcd-ef0123456789'),
        new OA\Property(property: 'username', type: 'string', nullable: true, example: 'example_user'),
        new OA\Property(property: 'display_name', type: 'string', nullable: true, example: 'Example User'),
        new OA\Property(property: 'avatar_url', type: 'string', nullable: true, example: 'https://p16-sign-sg.tiktokcdn.com/...'),
        new OA\Property(property: 'avatar_large_url', type: 'string', nullable: true, example: 'https://p16-sign-sg.tiktokcdn.com/...'),
        new OA\Property(property: 'follower_count', type: 'integer', example: 1500),
        new OA\Property(property: 'following_count', type: 'integer', example: 200),
        new OA\Property(property: 'likes_count', type: 'integer', example: 50000),
        new OA\Property(property: 'video_count', type: 'integer', example: 45),
        new OA\Property(property: 'bio_description', type: 'string', nullable: true, example: 'Hello world!'),
        new OA\Property(property: 'profile_deep_link', type: 'string', nullable: true, example: 'https://www.tiktok.com/@example_user'),
        new OA\Property(property: 'tiktok_token_expires_at', type: 'string', format: 'date-time', nullable: true, example: '2026-01-30T05:37:34.000000Z'),
        new OA\Property(property: 'created_at', type: 'string', format: 'date-time', example: '2026-01-29T05:37:34.000000Z'),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time', example: '2026-01-29T05:37:34.000000Z'),
    ],
)]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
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
        'tiktok_access_token',
        'tiktok_refresh_token',
        'tiktok_token_expires_at',
    ];

    protected $hidden = [
        'tiktok_access_token',
        'tiktok_refresh_token',
    ];

    protected function casts(): array
    {
        return [
            'tiktok_token_expires_at' => 'datetime',
            'follower_count' => 'integer',
            'following_count' => 'integer',
            'likes_count' => 'integer',
            'video_count' => 'integer',
        ];
    }
}
