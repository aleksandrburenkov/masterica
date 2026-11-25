<?php

use App\Models\LegalDocument;
use App\Support\LegalDocumentDefaults;
use App\Support\LegalDocuments;
use Illuminate\Database\Migrations\Migration;

/**
 * Приводит правовые документы в соответствие с 152-ФЗ, ЗоЗПП и ГК РФ
 * и добавляет отдельные согласия на публикацию отзыва, рассылку и
 * лицензионное соглашение на онлайн-курс.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (LegalDocumentDefaults::all() as $document) {
            LegalDocument::updateOrCreate(
                ['key' => $document['key']],
                $document,
            );
        }

        LegalDocuments::flush();
    }

    public function down(): void
    {
        LegalDocument::query()
            ->whereIn('key', ['review_publication', 'marketing_consent', 'course_license'])
            ->delete();

        LegalDocuments::flush();
    }
};
