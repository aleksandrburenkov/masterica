<?php

namespace App\Support\Seo;

use Illuminate\Support\Facades\Cache;

/**
 * Ключи кэша SEO-слоя и их сброс.
 *
 * Тяжёлые выборки (sitemap) и собранные текстовые файлы (llms.txt) кэшируются
 * навсегда, потому что инвалидируются явно — через SeoCacheObserver при
 * изменении моделей и через настройки/команды. Так сайт не пересчитывает
 * sitemap на каждый запрос робота.
 */
class SeoCache
{
    public const SITEMAP_URLS = 'seo.sitemap.urls';

    public const GRAPH = 'seo.jsonld.graph';

    public const LLMS = 'seo.llms.txt';

    public const LLMS_FULL = 'seo.llms-full.txt';

    public static function flushSitemap(): void
    {
        Cache::forget(self::SITEMAP_URLS);
    }

    public static function flushLlms(): void
    {
        Cache::forget(self::LLMS);
        Cache::forget(self::LLMS_FULL);
    }

    public static function flushGraph(): void
    {
        Cache::forget(self::GRAPH);
    }

    public static function flushAll(): void
    {
        self::flushSitemap();
        self::flushLlms();
        self::flushGraph();
    }
}
