<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;

/**
 * Переиспользуемые поля машинно-читаемого контента (GEO/LLM):
 * краткая выжимка TL;DR и структурированный FAQ.
 */
class SeoContentFields
{
    public static function tldr(): Textarea
    {
        return Textarea::make('tldr')
            ->label('Краткая выжимка (TL;DR)')
            ->rows(3)
            ->helperText('Короткий ответ на вопрос «что это». Не выводится на странице: уходит в JSON-LD (description/abstract + speakable), /llms-full.txt и Markdown-ответы для ИИ.')
            ->columnSpanFull();
    }

    public static function faq(): Repeater
    {
        return Repeater::make('faq')
            ->label('Частые вопросы (FAQ)')
            ->schema([
                TextInput::make('q')->label('Вопрос')->required()->maxLength(255),
                Textarea::make('a')->label('Ответ')->rows(3)->required(),
            ])
            ->addActionLabel('Добавить вопрос')
            ->defaultItems(0)
            ->reorderable()
            ->collapsible()
            ->itemLabel(fn (array $state): ?string => $state['q'] ?? null)
            ->helperText('Не выводятся на странице: размещаются в микроразметке FAQPage в <head> и в /llms-full.txt.')
            ->columnSpanFull();
    }
}
