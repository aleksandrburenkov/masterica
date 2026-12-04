<?php

namespace Tests\Feature;

use App\Models\Masterclass;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoGeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seedLegalDocuments();
    }

    public function test_llms_txt_is_served_as_markdown(): void
    {
        $response = $this->get('/llms.txt');

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/plain; charset=UTF-8')
            ->assertSee('# Арт-студия', false)
            ->assertSee('## Контакты', false)
            ->assertSee('## Ключевые страницы', false);
    }

    public function test_llms_full_txt_contains_faq_and_catalog(): void
    {
        $response = $this->get('/llms-full.txt');

        $response->assertOk()
            ->assertSee('## Частые вопросы', false)
            ->assertSee('## Мастер-классы', false)
            ->assertSee('## Онлайн-курсы', false);
    }

    public function test_home_has_site_graph_and_faq_schema(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk()
            ->assertSee('application/ld+json', false)
            ->assertSee('"LocalBusiness"', false)
            ->assertSee('"WebSite"', false)
            ->assertSee('"SearchAction"', false)
            ->assertSee('"FAQPage"', false);
    }

    public function test_masterclass_page_has_product_with_aggregate_rating(): void
    {
        $response = $this->get(route('masterclasses.show', 'basket'));

        $response->assertOk()
            ->assertSee('"AggregateRating"', false)
            ->assertSee('"Product"', false);
    }

    public function test_robots_allows_ai_crawlers(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk()
            ->assertSee('User-agent: GPTBot', false)
            ->assertSee('User-agent: PerplexityBot', false)
            ->assertSee('User-agent: ClaudeBot', false);
    }

    public function test_filtered_listing_is_noindexed_with_clean_canonical(): void
    {
        $response = $this->get(route('masterclasses.index').'?sort=price');

        $response->assertOk()
            ->assertSee('<meta name="robots" content="noindex,follow">', false)
            ->assertSee('<link rel="canonical" href="'.route('masterclasses.index').'">', false);
    }

    public function test_default_listing_is_indexable(): void
    {
        $this->get(route('masterclasses.index'))
            ->assertOk()
            ->assertSee('<meta name="robots" content="index,follow">', false);
    }

    public function test_custom_tldr_and_faq_are_rendered_for_masterclass(): void
    {
        Masterclass::where('slug', 'basket')->firstOrFail()->update([
            'tldr' => 'Уникальная выжимка для проверки GEO.',
            'faq' => [['q' => 'Тестовый вопрос?', 'a' => 'Тестовый ответ.']],
        ]);

        $this->get(route('masterclasses.show', 'basket'))
            ->assertOk()
            ->assertSee('Уникальная выжимка для проверки GEO.')
            ->assertSee('Тестовый вопрос?')
            ->assertSee('Тестовый ответ.')
            ->assertSee('"FAQPage"', false);
    }

    public function test_local_business_uses_configured_area_and_links(): void
    {
        Settings::set('studio.area_served', 'Брянск, Фокинский район');
        Settings::set('studio.yandex_maps', 'https://yandex.ru/maps/org/korni');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('"areaServed"', false)
            ->assertSee('Фокинский район', false)
            ->assertSee('https://yandex.ru/maps/org/korni', false);
    }
}
