<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\LegalDocument;
use App\Models\User;
use App\Support\LegalDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LegalDocumentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->seedLegalDocuments();
    }

    /**
     * Правовые документы заводит владелец через админ-панель; в проекте их три.
     *
     * @return array<string, array{string}>
     */
    public static function requiredKeys(): array
    {
        return [
            'privacy_policy' => ['privacy_policy'],
            'public_offer' => ['public_offer'],
            'personal_data' => ['personal_data'],
            'review_publication' => ['review_publication'],
            'marketing_consent' => ['marketing_consent'],
            'course_license' => ['course_license'],
            'cookies' => ['cookies'],
        ];
    }

    #[DataProvider('requiredKeys')]
    public function test_required_document_exists_and_is_production_ready(string $key): void
    {
        $document = LegalDocument::where('key', $key)->firstOrFail();

        $this->assertTrue($document->is_production_ready);
        $this->assertNotSame('', trim((string) $document->lead));
    }

    public function test_production_texts_contain_no_placeholder_markers(): void
    {
        $forbidden = ['демонстрацион', 'заглушк', 'TODO', 'демо-текст', 'локальной версии'];

        foreach (LegalDocument::all() as $document) {
            $haystack = mb_strtolower($document->title.' '.$document->lead.' '.$document->body);
            foreach ($forbidden as $needle) {
                $this->assertStringNotContainsString(
                    mb_strtolower($needle),
                    $haystack,
                    "Документ {$document->key} содержит недопустимый фрагмент «{$needle}».",
                );
            }
        }
    }

    public function test_public_legal_pages_render_persisted_documents(): void
    {
        $this->get(route('legal.show', 'politika-konfidencialnosti'))
            ->assertOk()
            ->assertSee('Политика конфиденциальности')
            ->assertSee('152-ФЗ');
    }

    public function test_generic_document_route_renders_offer_and_payment(): void
    {
        $this->get(route('legal.show', 'offer'))
            ->assertOk()
            ->assertSee('Пользовательское соглашение');

        $this->get(route('legal.show', 'personal'))
            ->assertOk()
            ->assertSee('Публичная оферта');
    }

    public function test_forms_expose_required_consent_checkboxes_with_document_links(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('name="consent_data"', false)
            ->assertSee('required', false)
            ->assertSee('Условия обработки');

        $this->get(route('outreach.index'))
            ->assertOk()
            ->assertSee('name="consent_data"', false)
            ->assertSee('name="consent_marketing"', false)
            ->assertSee('target="_blank"', false);

        $this->get(route('contacts'))
            ->assertOk()
            ->assertSee('name="consent_data"', false)
            ->assertSee('name="consent_marketing"', false);

        $this->get(route('masterclasses.show', 'basket'))
            ->assertOk()
            ->assertSee('name="consent_data"', false)
            ->assertSee('name="consent_marketing"', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('name="consent_data"', false)
            ->assertSee('name="consent_marketing"', false);
    }

    public function test_footer_links_to_all_key_documents(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('legal.show', 'politika-konfidencialnosti'), false)
            ->assertSee(route('legal.show', 'offer'), false)
            ->assertSee(route('legal.show', 'soglasie-na-publikaciyu-otzyva'), false)
            ->assertSee(route('legal.show', 'soglasie-na-rassylku'), false)
            ->assertSee(route('legal.show', 'licenziya-na-onlajn-kurs'), false);
    }

    public function test_document_with_show_in_footer_disabled_is_hidden_from_footer_only(): void
    {
        $document = LegalDocument::where('key', 'public_offer')->firstOrFail();
        $document->update(['show_in_footer' => false]);

        $this->assertFalse($document->fresh()->show_in_footer);

        // Ссылка исчезает из блока «Правовая информация» в подвале.
        $this->get('/')
            ->assertOk()
            ->assertDontSee(route('legal.show', 'offer'), false);

        // Страница документа остаётся доступной.
        $this->get(route('legal.show', 'offer'))
            ->assertOk()
            ->assertSee('Пользовательское соглашение');

        // Другие места вывода ссылок не затрагиваются: документ по-прежнему
        // доступен из списка «Другие правовые документы» на странице другого документа.
        $this->get(route('legal.show', 'politika-konfidencialnosti'))
            ->assertOk()
            ->assertSee(route('legal.show', 'offer'), false);
    }

    public function test_cookie_consent_banner_is_rendered_with_policy_link(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-cookie-consent', false)
            ->assertSee('data-cookie-accept', false)
            ->assertSee(route('legal.show', 'politika-cookie'), false)
            ->assertSee('файлов cookie', false);
    }

    public function test_cookie_policy_page_renders(): void
    {
        $this->get(route('legal.show', 'politika-cookie'))
            ->assertOk()
            ->assertSee('Политика в отношении файлов cookie')
            ->assertSee('152-ФЗ');
    }

    public function test_forms_link_to_the_matching_consent_documents(): void
    {
        $this->get(route('reviews.index'))
            ->assertOk()
            ->assertSee(route('legal.show', 'soglasie-na-publikaciyu-otzyva'), false)
            ->assertSee(route('legal.show', 'soglasie-na-rassylku'), false);

        $this->get(route('contacts'))
            ->assertOk()
            ->assertSee(route('legal.show', 'politika-konfidencialnosti'), false)
            ->assertSee(route('legal.show', 'soglasie-na-rassylku'), false);

        $user = User::where('email', 'owner@korni.local')->firstOrFail();

        $this->actingAs($user)
            ->get(route('courses.show', 'paper-vine-basket-course'))
            ->assertOk()
            ->assertSee(route('legal.show', 'licenziya-na-onlajn-kurs'), false)
            ->assertSee(route('legal.show', 'personal'), false);
    }

    public function test_owner_can_manage_legal_documents(): void
    {
        $owner = User::where('email', 'owner@korni.local')->firstOrFail();

        $this->actingAs($owner)
            ->get('/system_portal/legal-documents')
            ->assertOk()
            ->assertSee('Политика конфиденциальности')
            ->assertSee('Политика в отношении файлов cookie');
    }

    public function test_banner_hidden_state_follows_consent_cookie(): void
    {
        $hiddenMarker = 'Уведомление об использовании файлов cookie" hidden';

        $this->get('/')
            ->assertOk()
            ->assertDontSee($hiddenMarker, false);

        // withUnencryptedCookie сохраняется для последующих запросов в тесте,
        // поэтому проверку с согласием выполняем последней.
        $this->withUnencryptedCookie('cookie_consent', 'accepted')
            ->get('/')
            ->assertOk()
            ->assertSee($hiddenMarker, false);
    }

    public function test_manager_cannot_manage_legal_documents(): void
    {
        $manager = User::where('email', 'manager@korni.local')->firstOrFail();

        $this->actingAs($manager)->get('/system_portal/legal-documents')->assertForbidden();
    }

    public function test_saving_document_flushes_cache_and_updates_public_page(): void
    {
        $document = LegalDocument::where('key', 'privacy_policy')->firstOrFail();
        $document->update(['lead' => 'Обновлённая аннотация политики конфиденциальности.']);

        $this->assertSame('Обновлённая аннотация политики конфиденциальности.', LegalDocuments::get('privacy_policy')?->lead);

        $this->get(route('legal.show', 'politika-konfidencialnosti'))
            ->assertOk()
            ->assertSee('Обновлённая аннотация политики конфиденциальности.');
    }

    public function test_documents_are_cached_as_plain_arrays_not_models(): void
    {
        LegalDocuments::flush();
        LegalDocuments::all();

        $cached = Cache::get('app.legal_documents.attributes');

        $this->assertIsArray($cached);
        $this->assertNotEmpty($cached);

        foreach ($cached as $row) {
            // Сериализация Eloquent-моделей приводила к __PHP_Incomplete_Class.
            $this->assertIsArray($row);
        }

        $this->assertContainsOnlyInstancesOf(LegalDocument::class, LegalDocuments::all());
    }

    public function test_manager_role_can_still_open_admin_panel(): void
    {
        $manager = User::where('email', 'manager@korni.local')->firstOrFail();

        $this->actingAs($manager)->get('/system_portal')->assertOk();

        $this->assertSame(UserRole::Manager, $manager->role);
    }
}
