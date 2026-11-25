<?php

namespace Database\Seeders;

use App\Models\LegalDocument;
use App\Support\LegalDocumentDefaults;
use App\Support\LegalDocuments;
use Illuminate\Database\Seeder;

/**
 * Создаёт правовые документы для новой установки.
 *
 * Тексты можно редактировать в админ-панели, поэтому повторный запуск сидера
 * не перезаписывает существующие документы. Исправление уже сохранённых
 * текстов выполняет отдельная миграция.
 */
class LegalDocumentsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (LegalDocumentDefaults::all() as $document) {
            LegalDocument::firstOrCreate(
                ['key' => $document['key']],
                $document,
            );
        }

        LegalDocuments::flush();
    }
}
