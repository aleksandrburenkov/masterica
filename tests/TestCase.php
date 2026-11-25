<?php

namespace Tests;

use Database\Seeders\LegalDocumentsSeeder;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Создаёт правовые документы для тестов. Тексты задаются в
     * App\Support\LegalDocumentDefaults и синхронизируются сидером.
     */
    protected function seedLegalDocuments(): void
    {
        $this->seed(LegalDocumentsSeeder::class);
    }
}
