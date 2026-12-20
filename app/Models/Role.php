<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Role extends Model
{
    protected $guarded = [];
    protected $casts = ['is_admin' => 'boolean', 'is_system' => 'boolean'];

    public function userCount(): int
    {
        return DB::table('users')->where('role_id', $this->id)->count();
    }

    /** @return array<string,bool> permission => allowed */
    public function permissionMap(): array
    {
        return DB::table('role_permissions')->where('role_id', $this->id)->pluck('allowed', 'permission')->map(fn ($v) => (bool) $v)->all();
    }
}
