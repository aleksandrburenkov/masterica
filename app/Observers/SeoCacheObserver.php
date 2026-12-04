<?php

namespace App\Observers;

use App\Support\Seo\SeoCache;

/**
 * Сбрасывает SEO-кэш при изменении публичного контента, чтобы sitemap.xml и
 * llms.txt не отдавали устаревшие данные после правок в админке.
 */
class SeoCacheObserver
{
    public function saved(): void
    {
        SeoCache::flushAll();
    }

    public function deleted(): void
    {
        SeoCache::flushAll();
    }
}
