<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class LoginLog extends Model
{
    public $timestamps = false;
    protected $guarded = [];
    protected $casts = ['created_at' => 'datetime'];

    public const EVENTS = [
        'login' => 'Signed in', 'logout' => 'Signed out', 'password_changed' => 'Changed password',
        'reset_link' => 'Reset link issued', 'password_reset' => 'Password reset',
        'role_changed' => 'Role changed', 'denied' => 'Access denied',
    ];

    public static function record(string $event, ?Request $r = null, $user = null, ?string $note = null): void
    {
        try {
            $r ??= request();
            $user ??= $r->user();
            static::create([
                'user_id' => $user?->id, 'email' => $user?->email, 'event' => $event,
                'ip' => $r->ip(), 'user_agent' => mb_substr((string) $r->userAgent(), 0, 255),
                'note' => $note, 'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);   // logging must never block the user
        }
    }
}
