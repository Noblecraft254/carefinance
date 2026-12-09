<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Reads supplier names from the payables module's suppliers table, whatever the name column is called. */
class Suppliers
{
    public static function nameColumn(): ?string
    {
        if (! Schema::hasTable('suppliers')) {
            return null;
        }

        return collect(['name', 'supplier_name', 'sname', 'company_name'])->first(fn ($c) => Schema::hasColumn('suppliers', $c));
    }

    /** @return array<int,string> id => name */
    public static function names(array $ids = []): array
    {
        $col = self::nameColumn();
        if (! $col) {
            return [];
        }
        $q = DB::table('suppliers');
        if ($ids) {
            $q->whereIn('id', $ids);
        }

        return $q->pluck($col, 'id')->all();
    }
}
