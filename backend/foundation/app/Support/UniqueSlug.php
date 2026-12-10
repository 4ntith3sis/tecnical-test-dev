<?php

namespace App\Support;

use Illuminate\Database\QueryException;
use Illuminate\Support\Str;

trait UniqueSlug
{
    protected static function makeUniqueSlug(string $name, string $table, ?string $ignoreId = null): string
    {
        $base = Str::slug($name);
        $base = $base !== '' ? $base : 'item';
        $candidate = $base;
        $suffix = 2;

        while (static::slugExists($candidate, $table, $ignoreId)) {
            $candidate = $base.'-'.$suffix++;
        }

        return $candidate;
    }

    protected static function slugExists(string $slug, string $table, ?string $ignoreId): bool
    {
        $query = \Illuminate\Support\Facades\DB::table($table)->where('slug', $slug);
        if ($ignoreId !== null) {
            $query->where('id', '!=', $ignoreId);
        }

        return $query->exists();
    }

}
