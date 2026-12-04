<?php

use App\Models\LegalDocument;
use App\Support\LegalDocumentDefaults;
use App\Support\LegalDocuments;
use Illuminate\Database\Migrations\Migration;

/**
 * Добавляет Политику в отношении файлов cookie (Федеральный закон № 152-ФЗ),
 * чтобы правовые тексты соответствовали уведомлению о cookie на сайте.
 *
 * Документ создаётся только при отсутствии (firstOrCreate): правки владельца
 * в админ-панели не перезаписываются, а миграция остаётся обратимой.
 * Обновлённый текст Политики конфиденциальности подхватывают новые установки
 * через сидер; уже сохранённые тексты эта миграция не трогает.
 */
return new class extends Migration
{
    private const KEY = 'cookies';

    public function up(): void
    {
        $document = collect(LegalDocumentDefaults::all())
            ->firstWhere('key', self::KEY);

        if ($document !== null) {
            LegalDocument::firstOrCreate(['key' => self::KEY], $document);
        }

        LegalDocuments::flush();
    }

    public function down(): void
    {
        LegalDocument::query()
            ->where('key', self::KEY)
            ->delete();

        LegalDocuments::flush();
    }
};
