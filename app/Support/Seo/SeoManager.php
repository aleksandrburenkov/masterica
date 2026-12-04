<?php

namespace App\Support\Seo;

use Illuminate\Support\Str;

/**
 * Централизованный источник SEO-метаданных публичных страниц.
 *
 * Шаблоны продолжают объявлять метаданные секциями Blade
 * (@section('title'), @section('canonical') и т.д.); partials/seo.blade.php
 * переносит их в этот менеджер, который восполняет пробелы — значения по
 * умолчанию, нормализацию canonical, правила robots против дублей от
 * GET-параметров, теги Open Graph и Twitter — и рендерит итоговые теги <head>.
 */
class SeoManager
{
    /** Изображение по умолчанию для Open Graph (герой главной страницы). */
    private const DEFAULT_OG_IMAGE = 'images/hero-masterclass.png';

    private const DEFAULT_OG_IMAGE_WIDTH = 1119;

    private const DEFAULT_OG_IMAGE_HEIGHT = 630;

    private ?string $title = null;

    private ?string $description = null;

    private ?string $canonical = null;

    private ?string $robots = null;

    private ?string $ogType = null;

    private ?string $ogImage = null;

    private ?int $ogImageWidth = null;

    private ?int $ogImageHeight = null;

    public function title(?string $title): static
    {
        $this->title = $this->clean($title);

        return $this;
    }

    public function description(?string $description): static
    {
        $this->description = $this->clean($description);

        return $this;
    }

    public function canonical(?string $canonical): static
    {
        $this->canonical = $this->clean($canonical);

        return $this;
    }

    public function robots(?string $robots): static
    {
        $this->robots = $this->clean($robots);

        return $this;
    }

    public function ogType(?string $ogType): static
    {
        $this->ogType = $this->clean($ogType);

        return $this;
    }

    /**
     * Явный адрес картинки для превью. Когда задана, размеры не угадываются.
     */
    public function ogImage(?string $ogImage): static
    {
        $this->ogImage = $this->clean($ogImage);

        return $this;
    }

    public function render(): string
    {
        $title = $this->resolveTitle();
        $description = $this->resolveDescription();
        $canonical = $this->resolveCanonical();
        $robots = $this->resolveRobots();
        $ogType = $this->ogType ?: 'website';
        [$ogImage, $ogImageWidth, $ogImageHeight] = $this->resolveOgImage();
        $siteName = setting('studio.name', 'Корни');

        $tags = [];

        $tags[] = '<title>'.e($title).'</title>';

        if ($description !== null) {
            $tags[] = '<meta name="description" content="'.e($description).'">';
        }

        $tags[] = '<meta name="robots" content="'.e($robots).'">';
        $tags[] = '<link rel="canonical" href="'.e($canonical).'">';

        $tags[] = '<meta property="og:locale" content="ru_RU">';
        $tags[] = '<meta property="og:type" content="'.e($ogType).'">';
        $tags[] = '<meta property="og:site_name" content="'.e($siteName).'">';
        $tags[] = '<meta property="og:title" content="'.e($title).'">';

        if ($description !== null) {
            $tags[] = '<meta property="og:description" content="'.e($description).'">';
        }

        $tags[] = '<meta property="og:url" content="'.e($canonical).'">';

        if ($ogImage !== null) {
            $tags[] = '<meta property="og:image" content="'.e($ogImage).'">';

            if ($ogImageWidth !== null) {
                $tags[] = '<meta property="og:image:width" content="'.$ogImageWidth.'">';
            }

            if ($ogImageHeight !== null) {
                $tags[] = '<meta property="og:image:height" content="'.$ogImageHeight.'">';
            }
        }

        $tags[] = '<meta name="twitter:card" content="summary_large_image">';
        $tags[] = '<meta name="twitter:title" content="'.e($title).'">';

        if ($description !== null) {
            $tags[] = '<meta name="twitter:description" content="'.e($description).'">';
        }

        if ($ogImage !== null) {
            $tags[] = '<meta name="twitter:image" content="'.e($ogImage).'">';
        }

        return implode("\n    ", $tags);
    }

    private function resolveTitle(): string
    {
        if ($this->title !== null) {
            return $this->title;
        }

        return setting('studio.name', 'Корни').' — арт-студия в Брянске';
    }

    private function resolveDescription(): ?string
    {
        return $this->description ?? $this->clean(setting('studio.og_description'));
    }

    /**
     * «Грязные» GET-параметры (сортировка, фильтры, поиск, метки) создают дубли
     * одной и той же страницы. В canonical оставляем только пагинацию, а на
     * такие страницы ставим noindex,follow.
     */
    private function resolveCanonical(): string
    {
        if ($this->canonical !== null) {
            return $this->canonical;
        }

        $url = url()->current();
        $page = request()->query('page');

        if ($page !== null && (int) $page > 1) {
            return $url.'?page='.(int) $page;
        }

        return $url;
    }

    private function resolveRobots(): string
    {
        // Явный запрет индексации из шаблона всегда в приоритете.
        if ($this->robots !== null && str_contains($this->robots, 'noindex')) {
            return $this->robots;
        }

        // «Грязные» GET-параметры (сортировка, фильтры, поиск, метки) создают
        // дубли, поэтому такие страницы закрываем независимо от шаблона.
        $params = array_keys(request()->query());
        $withoutPagination = array_diff($params, ['page']);

        if ($withoutPagination !== []) {
            return 'noindex,follow';
        }

        return $this->robots ?? 'index,follow';
    }

    /**
     * @return array{0: ?string, 1: ?int, 2: ?int}
     */
    private function resolveOgImage(): array
    {
        if ($this->ogImage !== null) {
            return [$this->ogImage, $this->ogImageWidth, $this->ogImageHeight];
        }

        return [
            asset(self::DEFAULT_OG_IMAGE),
            self::DEFAULT_OG_IMAGE_WIDTH,
            self::DEFAULT_OG_IMAGE_HEIGHT,
        ];
    }

    private function clean(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = Str::squish($value);

        return $value === '' ? null : $value;
    }
}
