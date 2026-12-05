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

    public function test_jsonld_is_emitted_in_head_and_not_in_body(): void
    {
        foreach ([route('home'), route('masterclasses.show', 'basket')] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $headEnd = strpos($html, '</head>');
            $this->assertNotFalse($headEnd);

            $head = substr($html, 0, $headEnd);
            $body = substr($html, $headEnd);

            $this->assertStringContainsString('application/ld+json', $head);
            $this->assertStringContainsString('"SpeakableSpecification"', $head);
            $this->assertStringNotContainsString('application/ld+json', $body);
        }

        // FAQ главной страницы (существующий блок) размещён в <head>.
        $this->get(route('home'))->assertSee('"FAQPage"', false);
    }

    public function test_public_pages_have_no_visible_ge_blocks(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('class="tldr"', false)
            ->assertDontSee('comparison-table', false);

        $this->get(route('masterclasses.show', 'basket'))
            ->assertOk()
            ->assertDontSee('class="tldr"', false)
            ->assertDontSee('comparison-table', false);
    }

    public function test_meta_tags_are_not_duplicated(): void
    {
        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<title>'));
        $this->assertSame(1, substr_count($html, 'rel="canonical"'));
        $this->assertSame(1, substr_count($html, 'name="description"'));
        $this->assertSame(1, substr_count($html, 'name="robots"'));
    }

    public function test_contacts_does_not_duplicate_local_business(): void
    {
        $html = $this->get(route('contacts'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '"LocalBusiness"'));
    }

    public function test_llms_full_contains_comparison_table_and_tldr(): void
    {
        Masterclass::where('slug', 'basket')->firstOrFail()->update([
            'tldr' => 'Выжимка для llms-full проверки.',
        ]);

        $this->get('/llms-full.txt')
            ->assertOk()
            ->assertSee('## Сравнение форматов', false)
            ->assertSee('Выжимка для llms-full проверки.', false);
    }

    public function test_canonical_redirect_normalizes_host_and_trailing_slash(): void
    {
        $this->get('http://www.masterica/kontakty/')
            ->assertStatus(301)
            ->assertRedirect('http://masterica/kontakty');
    }

    public function test_canonical_redirect_strips_index_php(): void
    {
        $this->get('http://masterica/index.php/kontakty')
            ->assertStatus(301)
            ->assertRedirect('http://masterica/kontakty');
    }

    public function test_seo_endpoints_bypass_canonical_redirect(): void
    {
        $this->get('/sitemap.xml')->assertOk();
        $this->get('/robots.txt')->assertOk();
        $this->get('/llms.txt')->assertOk();
        $this->get('/llms-full.txt')->assertOk();
    }
}
