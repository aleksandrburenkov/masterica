<?php

namespace App\Support\Seo;

use App\Models\ContentPage;
use App\Models\Course;
use App\Models\Masterclass;
use App\Models\Product;
use App\Models\Review;
use App\Models\Technique;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Единый генератор микроразметки Schema.org (JSON-LD).
 *
 * Каждый метод возвращает массив-схему, а render() оборачивает его в тег
 * <script>. Сущности связываются через @id (#organization, #website,
 * #localbusiness), поэтому поисковые системы и LLM видят их как один связанный
 * граф, а не как разрозненные блоки.
 */
class JsonLd
{
    public static function render(array $data): string
    {
        return '<script type="application/ld+json">'
            .json_encode(self::withoutNulls($data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            .'</script>';
    }

    /**
     * Speakable-разметка: указывает ассистентам, какие фрагменты страницы
     * зачитывать вслух. Селекторы привязаны к существующей вёрстке — заголовку
     * h1 и вводному абзацу (.lead / .lead-muted), без новых HTML-блоков.
     */
    public static function speakable(): array
    {
        return [
            '@type' => 'SpeakableSpecification',
            'cssSelector' => ['h1', '.lead', '.lead-muted'],
        ];
    }

    /**
     * Узел WebPage страницы: связывает страницу с сайтом и локальной
     * сущностью и несёт speakable. Печатается в <head> для каждой страницы.
     */
    public static function webPage(string $name, ?string $description = null, ?string $url = null): array
    {
        $url ??= self::home();

        return self::withoutNulls([
            '@context' => 'https://schema.org',
            '@type' => 'WebPage',
            '@id' => $url.'#webpage',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'inLanguage' => 'ru-RU',
            'isPartOf' => ['@id' => self::home().'#website'],
            'about' => ['@id' => self::home().'#localbusiness'],
            'speakable' => self::speakable(),
        ]);
    }

    /**
     * Связка Organization + WebSite + LocalBusiness для всех страниц.
     */
    public static function siteGraph(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                self::organization(),
                self::website(),
                self::localBusiness(),
            ],
        ];
    }

    /**
     * Сайтовый граф одинаков для всех страниц, поэтому кэшируется навсегда и
     * сбрасывается SeoCacheObserver при изменении контента/настроек.
     */
    public static function cachedSiteGraph(): array
    {
        return Cache::rememberForever(SeoCache::GRAPH, fn (): array => self::siteGraph());
    }

    public static function organization(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => self::home().'#organization',
            'name' => setting('studio.name', 'Корни'),
            'url' => self::home(),
            'logo' => asset('images/logo.png'),
            'description' => setting('studio.og_description'),
            'email' => setting('studio.email'),
            'telephone' => setting('studio.phone'),
            'address' => self::postalAddress(),
            'sameAs' => self::sameAs(),
            'contactPoint' => self::contactPoint(),
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::home().'#website',
            'url' => self::home(),
            'name' => setting('studio.name', 'Корни'),
            'inLanguage' => 'ru-RU',
            'publisher' => ['@id' => self::home().'#organization'],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('search').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ];
    }

    /**
     * Локальная сущность студии: адрес, координаты, график, районы, товары и
     * услуги. Тип — LocalBusiness + EducationalOrganization (студия обучает),
     * чтобы охватить и офлайн-точку, и образовательные услуги.
     */
    public static function localBusiness(): array
    {
        $schema = [
            '@type' => ['LocalBusiness', 'EducationalOrganization', 'Store'],
            '@id' => self::home().'#localbusiness',
            'name' => setting('studio.name', 'Корни'),
            'url' => self::home(),
            'image' => asset('images/hero-masterclass.png'),
            'description' => setting('studio.og_description'),
            'telephone' => setting('studio.phone'),
            'email' => setting('studio.email'),
            'priceRange' => setting('studio.price_range', '₽₽'),
            'currenciesAccepted' => 'RUB',
            'address' => self::postalAddress(),
            'geo' => self::geo(),
            'openingHours' => setting('studio.hours'),
            'openingHoursSpecification' => self::openingHoursSpecification(),
            'areaServed' => self::areaServed(),
            'sameAs' => self::sameAs(),
            'parentOrganization' => ['@id' => self::home().'#organization'],
            'knowsAbout' => self::techniqueNames(),
            'makesOffer' => self::offers(),
        ];

        return $schema;
    }

    /**
     * @param  array<int, array{label: string, url?: ?string}>  $items
     */
    public static function breadcrumbs(array $items): array
    {
        $all = array_merge([['label' => 'Главная', 'url' => self::home()]], $items);

        $list = [];
        foreach (array_values($all) as $index => $crumb) {
            $list[] = self::withoutNulls([
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['label'],
                'item' => $crumb['url'] ?? null,
            ]);
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $list,
        ];
    }

    /**
     * @param  array<int, array{q: string, a: string}>  $items
     */
    public static function faq(array $items): array
    {
        $questions = [];

        foreach ($items as $item) {
            $questions[] = [
                '@type' => 'Question',
                'name' => $item['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['a'],
                ],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $questions,
        ];
    }

    /**
     * @param  array<int, array{name: string, text: string}>  $steps
     */
    public static function howTo(string $name, string $description, array $steps): array
    {
        $list = [];

        foreach ($steps as $index => $step) {
            $list[] = [
                '@type' => 'HowToStep',
                'position' => $index + 1,
                'name' => $step['name'],
                'text' => $step['text'],
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $name,
            'description' => $description,
            'step' => $list,
        ];
    }

    public static function product(Product $product): array
    {
        $image = media_url($product->image, 'images/photo-1.jpg');

        return self::withoutNulls([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->title,
            'description' => $product->short_description,
            'abstract' => $product->tldr,
            'image' => $image,
            'sku' => $product->sku,
            'brand' => [
                '@type' => 'Brand',
                'name' => setting('studio.name', 'Корни'),
            ],
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) ($product->minPriceCents() / 100),
                'priceCurrency' => $product->currency,
                'availability' => max(0, $product->totalStock()) > 0
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'url' => route('shop.show', $product->slug),
                'seller' => ['@id' => self::home().'#organization'],
            ],
            'speakable' => self::speakable(),
        ]);
    }

    public static function article(ContentPage $page): array
    {
        return self::withoutNulls([
            '@context' => 'https://schema.org',
            '@type' => 'Article',
            'headline' => $page->title,
            'description' => $page->excerpt,
            'abstract' => $page->tldr,
            'image' => $page->image ? media_url($page->image) : null,
            'datePublished' => $page->published_at?->toIso8601String(),
            'author' => ['@id' => self::home().'#organization'],
            'publisher' => ['@id' => self::home().'#organization'],
            'mainEntityOfPage' => route('guides.show', $page->slug),
            'speakable' => self::speakable(),
        ]);
    }

    public static function course(Course $course): array
    {
        return self::withoutNulls([
            '@context' => 'https://schema.org',
            '@type' => 'Course',
            'name' => $course->title,
            'description' => $course->short_description ?: $course->description,
            'abstract' => $course->tldr,
            'image' => media_url($course->image, 'images/hero-masterclass.png'),
            'provider' => ['@id' => self::home().'#organization'],
            'inLanguage' => 'ru-RU',
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) ($course->price_cents / 100),
                'priceCurrency' => $course->currency,
                'category' => 'Онлайн-курс',
                'url' => route('courses.show', $course->slug),
            ],
            'speakable' => self::speakable(),
        ]);
    }

    /**
     * Мастер-класс описываем как Product с предложением и агрегированным
     * рейтингом из одобренных отзывов. $abstract — выжимка (TL;DR): берётся из
     * поля модели или из переданного шаблоном краткого описания.
     *
     * @param  Collection<int, Review>  $reviews
     */
    public static function masterclass(Masterclass $masterclass, Collection $reviews, ?string $abstract = null): array
    {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $masterclass->title,
            'description' => $masterclass->short_description,
            'abstract' => $abstract ?: $masterclass->tldr,
            'image' => media_url($masterclass->image, 'images/hero-masterclass.png'),
            'category' => 'Мастер-класс',
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) ($masterclass->price_cents / 100),
                'priceCurrency' => $masterclass->currency,
                'availability' => 'https://schema.org/InStock',
                'url' => route('masterclasses.show', $masterclass->slug),
                'seller' => ['@id' => self::home().'#organization'],
            ],
            'speakable' => self::speakable(),
        ];

        $rating = self::aggregateRating($reviews->pluck('rating'));

        if ($rating !== null) {
            $schema['aggregateRating'] = $rating;
        }

        return self::withoutNulls($schema);
    }

    /**
     * @param  iterable<int, int|string|null>  $ratings
     */
    public static function aggregateRating(iterable $ratings): ?array
    {
        $values = collect($ratings)
            ->filter(fn ($value) => $value !== null && $value !== '')
            ->map(fn ($value) => (float) $value);

        if ($values->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => round($values->avg(), 1),
            'reviewCount' => $values->count(),
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    /**
     * @return array<int, string>
     */
    private static function techniqueNames(): array
    {
        return Technique::query()
            ->active()
            ->pluck('name')
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function offers(): array
    {
        return Masterclass::query()
            ->published()
            ->get()
            ->map(fn (Masterclass $masterclass): array => self::withoutNulls([
                '@type' => 'Offer',
                'name' => $masterclass->title,
                'price' => (string) ($masterclass->price_cents / 100),
                'priceCurrency' => $masterclass->currency,
                'url' => route('masterclasses.show', $masterclass->slug),
            ]))
            ->all();
    }

    private static function postalAddress(): array
    {
        return self::withoutNulls([
            '@type' => 'PostalAddress',
            'streetAddress' => setting('studio.address'),
            'addressLocality' => setting('studio.city'),
            'addressRegion' => setting('studio.region', 'Брянская область'),
            'addressCountry' => 'RU',
        ]);
    }

    private static function geo(): ?array
    {
        $latitude = setting('studio.latitude');
        $longitude = setting('studio.longitude');

        if (! $latitude || ! $longitude) {
            return null;
        }

        return [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    private static function contactPoint(): ?array
    {
        if (! setting('studio.phone') && ! setting('studio.email')) {
            return null;
        }

        return self::withoutNulls([
            '@type' => 'ContactPoint',
            'telephone' => setting('studio.phone'),
            'email' => setting('studio.email'),
            'contactType' => 'customer service',
            'areaServed' => 'RU',
            'availableLanguage' => 'Russian',
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function openingHoursSpecification(): array
    {
        $raw = setting('studio.opening_hours');

        if (! $raw) {
            return [];
        }

        $specs = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $parts = array_map('trim', explode('|', $line));

            if (count($parts) < 3) {
                continue;
            }

            $days = array_values(array_filter(array_map('trim', explode(',', $parts[0]))));

            $specs[] = self::withoutNulls([
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => array_map(fn (string $day): string => 'https://schema.org/'.$day, $days),
                'opens' => $parts[1],
                'closes' => $parts[2],
            ]);
        }

        return $specs;
    }

    /**
     * @return array<int, string>
     */
    private static function sameAs(): array
    {
        $links = [];

        foreach (['studio.yandex_maps', 'studio.2gis', 'studio.vk', 'studio.telegram', 'studio.same_as'] as $key) {
            $value = setting($key);

            if (! $value) {
                continue;
            }

            foreach (preg_split('/[\r\n,]+/', $value) ?: [] as $link) {
                $link = trim($link);
                if ($link !== '') {
                    $links[] = $link;
                }
            }
        }

        return array_values(array_unique($links));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private static function areaServed(): array
    {
        $raw = setting('studio.area_served');
        $cities = $raw
            ? array_filter(array_map('trim', preg_split('/[\r\n,]+/', $raw) ?: []))
            : array_filter([setting('studio.city')]);

        return array_values(array_map(
            fn (string $city): array => ['@type' => 'City', 'name' => $city],
            $cities,
        ));
    }

    private static function home(): string
    {
        return rtrim(route('home'), '/');
    }

    /**
     * Рекурсивно убирает null и пустые строки/массивы, чтобы в разметке не
     * оставалось «пустых» полей.
     */
    private static function withoutNulls(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::withoutNulls($value);

                if ($value === []) {
                    continue;
                }
            } elseif ($value === null || $value === '') {
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }
}
