<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Машинно-читаемый контент для GEO/LLM:
     * tldr — краткая выжимка страницы, faq — список «вопрос/ответ» для FAQPage.
     */
    private const TABLES = ['products', 'courses', 'masterclasses', 'content_pages'];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->text('tldr')->nullable()->after('seo_description');
                $blueprint->json('faq')->nullable()->after('tldr');
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropColumn(['tldr', 'faq']);
            });
        }
    }
};
