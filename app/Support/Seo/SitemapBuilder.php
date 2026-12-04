<?php

namespace App\Support\Seo;

use App\Models\ContentPage;
use App\Models\Course;
use App\Models\Masterclass;
use App\Models\Product;
use App\Support\LegalDocuments;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/**
 * Сборка sitemap.xml: статические разделы и опубликованный контент.
 *
 * Тяжёлая выборка кэшируется целиком, XML рендерится из готового массива.
 * Если URL больше PART_SIZE, отдаётся sitemap index со ссылками на части
 * (/sitemap-{n}.xml), как рекомендуют Яндекс и Google.
 */
class SitemapBuilder
{
    public const PART_SIZE = 10000;

    /**
     * @return array<int, array{loc: string, changefreq: string, priority: string, lastmod: string}>
     */
    public function urls(): array
    {
        return Cache::rememberForever(SeoCache::SITEMAP_URLS, fn (): array => $this->buildUrls());
    }

    public function isIndex(): bool
    {
        return count($this->urls()) > self::PART_SIZE;
    }

    public function xml(): string
    {
        if (! $this->isIndex()) {
            return $this->renderUrlset($this->urls());
        }

        return $this->renderIndex();
    }

    public function part(int $part): ?string
    {
        $chunks = array_chunk($this->urls(), self::PART_SIZE);

        if ($part < 1 || ! isset($chunks[$part - 1])) {
            return null;
        }

        return $this->renderUrlset($chunks[$part - 1]);
    }

    public function partCount(): int
    {
        return max(1, (int) ceil(count($this->urls()) / self::PART_SIZE));
    }

    /**
     * @return array<int, array{loc: string, changefreq: string, priority: string, lastmod: string}>
     */
    private function buildUrls(): array
    {
        $contentLastmod = $this->contentLastmod();
        $urls = [];

        $static = [
            'home' => ['priority' => '1.0', 'freq' => 'daily'],
            'about' => ['priority' => '0.8', 'freq' => 'monthly'],
            'how-classes-work' => ['priority' => '0.7', 'freq' => 'monthly'],
            'masterclasses.index' => ['priority' => '0.9', 'freq' => 'weekly'],
            'masterclasses.bryansk' => ['priority' => '0.8', 'freq' => 'weekly'],
            'outreach.index' => ['priority' => '0.7', 'freq' => 'monthly'],
            'shop.index' => ['priority' => '0.8', 'freq' => 'weekly'],
            'courses.index' => ['priority' => '0.8', 'freq' => 'weekly'],
            'reviews.index' => ['priority' => '0.6', 'freq' => 'weekly'],
            'guides.index' => ['priority' => '0.6', 'freq' => 'monthly'],
            'contacts' => ['priority' => '0.7', 'freq' => 'monthly'],
        ];

        foreach ($static as $name => $meta) {
            if (! Route::has($name)) {
                continue;
            }

            $urls[] = [
                'loc' => route($name),
                'changefreq' => $meta['freq'],
                'priority' => $meta['priority'],
                'lastmod' => $contentLastmod,
            ];
        }

        foreach (Masterclass::query()->published()->get() as $item) {
            $urls[] = [
                'loc' => route('masterclasses.show', $item->slug),
                'changefreq' => 'weekly',
                'priority' => '0.7',
                'lastmod' => $item->updated_at?->toDateString() ?? $contentLastmod,
            ];
        }

        foreach (Product::query()->published()->get() as $item) {
            $urls[] = [
                'loc' => route('shop.show', $item->slug),
                'changefreq' => 'weekly',
                'priority' => '0.6',
                'lastmod' => $item->updated_at?->toDateString() ?? $contentLastmod,
            ];
        }

        foreach (Course::query()->published()->get() as $item) {
            $urls[] = [
                'loc' => route('courses.show', $item->slug),
                'changefreq' => 'monthly',
                'priority' => '0.7',
                'lastmod' => $item->updated_at?->toDateString() ?? $contentLastmod,
            ];
        }

        foreach (ContentPage::query()->published()->active()->get() as $item) {
            $urls[] = [
                'loc' => route('guides.show', $item->slug),
                'changefreq' => 'monthly',
                'priority' => '0.5',
                'lastmod' => $item->updated_at?->toDateString() ?? $contentLastmod,
            ];
        }

        foreach (LegalDocuments::all() as $document) {
            $urls[] = [
                'loc' => route('legal.show', $document->slug),
                'changefreq' => 'yearly',
                'priority' => '0.3',
                'lastmod' => $document->updated_at?->toDateString() ?? $contentLastmod,
            ];
        }

        return $urls;
    }

    /**
     * Дата последнего изменения контента — для статических страниц, у которых
     * нет собственной метки времени.
     */
    private function contentLastmod(): string
    {
        $latest = collect([
            Masterclass::query()->max('updated_at'),
            Product::query()->max('updated_at'),
            Course::query()->max('updated_at'),
            ContentPage::query()->max('updated_at'),
        ])
            ->filter()
            ->map(fn ($value): Carbon => Carbon::parse($value))
            ->max();

        return ($latest ?? now())->toDateString();
    }

    /**
     * @param  array<int, array{loc: string, changefreq: string, priority: string, lastmod: string}>  $urls
     */
    private function renderUrlset(array $urls): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as $url) {
            $xml .= '  <url>'."\n";
            $xml .= '    <loc>'.e($url['loc']).'</loc>'."\n";
            $xml .= '    <lastmod>'.e($url['lastmod']).'</lastmod>'."\n";
            $xml .= '    <changefreq>'.e($url['changefreq']).'</changefreq>'."\n";
            $xml .= '    <priority>'.e($url['priority']).'</priority>'."\n";
            $xml .= '  </url>'."\n";
        }

        $xml .= '</urlset>';

        return $xml;
    }

    private function renderIndex(): string
    {
        $lastmod = $this->contentLastmod();

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        for ($part = 1; $part <= $this->partCount(); $part++) {
            $xml .= '  <sitemap>'."\n";
            $xml .= '    <loc>'.e(route('sitemap.part', $part)).'</loc>'."\n";
            $xml .= '    <lastmod>'.e($lastmod).'</lastmod>'."\n";
            $xml .= '  </sitemap>'."\n";
        }

        $xml .= '</sitemapindex>';

        return $xml;
    }
}
