<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use RuntimeException;

class Setting extends Model
{
    protected $guarded = [];

    public function account() { return $this->belongsTo(Account::class); }

    /** Return the account id mapped to a settings key, or fail loudly so nothing posts to the wrong place. */
    public static function account_id(string $key): int
    {
        $id = static::where('key', $key)->value('account_id');
        if (! $id) {
            throw new RuntimeException("Settings: no account mapped for '{$key}'. Set it under Settings > Control accounts.");
        }
        return (int) $id;
    }
}
