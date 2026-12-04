<?php

use App\Support\LegalDocuments;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Управляет выводом ссылки на документ в подвале сайта (блок «Правовая
 * информация»). Не влияет на доступность страницы /dokumenty/{slug} и другие
 * места вывода ссылок (формы, страница документа) — только на футер.
 *
 * Существующим документам флаг включается, чтобы поведение сайта не изменилось.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->boolean('show_in_footer')->default(true)->index()->after('is_production_ready');
        });

        DB::table('legal_documents')->update(['show_in_footer' => true]);

        // Кэш документов хранится в БД и не знает о новом столбце: без сброса
        // футер читал бы старые атрибуты и не показывал ссылки.
        LegalDocuments::flush();
    }

    public function down(): void
    {
        Schema::table('legal_documents', function (Blueprint $table) {
            $table->dropColumn('show_in_footer');
        });

        LegalDocuments::flush();
    }
};
