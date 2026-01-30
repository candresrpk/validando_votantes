<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;

trait QueryCache
{
    public static function remember($query) {
        $key = self::generateCacheKey($query);
        return Cache::rememberForever($key,function() use ($query) {
            return $query->get();
        });
    }

    private static function generateCacheKey($query) {
        $rawSql = $query->toRawSql();
        $uniqueString = serialize($rawSql);
        return 'query_cache:' . md5($uniqueString);
    }
}
