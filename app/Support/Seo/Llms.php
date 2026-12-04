<?php

namespace App\Support\Seo;

use App\Models\Course;
use App\Models\Masterclass;
use App\Models\Product;
use App\Models\Review;
use App\Models\Technique;
use App\Support\LegalDocuments;
use Illuminate\Support\Facades\Cache;

/**
 * Сборка текстовых файлов для LLM: /llms.txt (краткая выжимка) и
 * /llms-full.txt (расширенная база знаний) в формате Markdown.
 *
 * Готовые документы кэшируются навсегда и сбрасываются SeoCacheObserver при
 * изменении контента, поэтому роботы ИИ-поисковиков не нагружают базу.
 */
class Llms
{
    public static function short(): string
    {
        return Cache::rememberForever(SeoCache::LLMS, fn (): string => self::buildShort());
    }

    public static function full(): string
    {
        return Cache::rememberForever(SeoCache::LLMS_FULL, fn (): string => self::buildFull());
    }

    private static function buildShort(): string
    {
        $lines = [];
        $name = setting('studio.name', 'Корни');

        $lines[] = '# Арт-студия «'.$name.'»';
        $lines[] = '';
        $lines[] = '> '.(setting('studio.og_description') ?: 'Творческие мастер-классы и авторские работы.');
        $lines[] = '';
        $lines[] = '## О студии';
        $lines[] = '- Город: '.setting('studio.city', 'Брянск');
        $lines[] = '- Адрес: '.setting('studio.address');
        $lines[] = '- Телефон: '.setting('studio.phone');
        if (setting('studio.email')) {
            $lines[] = '- Email: '.setting('studio.email');
        }
        $lines[] = '- Часы работы: '.setting('studio.hours');
        $lines[] = '';

        $lines[] = '## Услуги и товары';
        foreach (Masterclass::query()->published()->get() as $masterclass) {
            $lines[] = '- Мастер-класс «'.$masterclass->title.'» — '.money($masterclass->price_cents).' за участника: '.route('masterclasses.show', $masterclass->slug);
        }
        foreach (Course::query()->published()->get() as $course) {
            $lines[] = '- Онлайн-курс «'.$course->title.'» — '.money($course->price_cents).': '.route('courses.show', $course->slug);
        }
        $lines[] = '- Авторские работы и изделия ручной работы: '.route('shop.index');
        $lines[] = '';

        $lines[] = '## Ключевые страницы';
        foreach (self::keyPages() as $label => $url) {
            $lines[] = '- ['.$label.']('.$url.')';
        }
        $lines[] = '';

        $lines[] = '## Контакты';
        $lines[] = '- Адрес: '.setting('studio.address');
        $lines[] = '- Телефон: '.setting('studio.phone');
        if (setting('studio.latitude') && setting('studio.longitude')) {
            $lines[] = '- Координаты: '.setting('studio.latitude').', '.setting('studio.longitude');
        }
        $lines[] = '';

        $lines[] = '## Правовая информация';
        foreach (LegalDocuments::all() as $document) {
            $lines[] = '- '.$document->title.': '.route('legal.show', $document->slug);
        }

        return implode("\n", $lines)."\n";
    }

    private static function buildFull(): string
    {
        $name = setting('studio.name', 'Корни');
        $lines = [];

        $lines[] = '# Арт-студия «'.$name.'» — расширенная база знаний';
        $lines[] = '';
        $lines[] = '> Полная информация о направлениях, мастер-классах, курсах, товарах и частых вопросах студии в '
            .setting('studio.city', 'Брянске').'.';
        $lines[] = '';

        $lines[] = '## О студии';
        $lines[] = 'Арт-студия «'.$name.'» в '.setting('studio.city', 'Брянске')
            .' проводит творческие мастер-классы для детей и взрослых, продаёт авторские изделия ручной работы и '
            .'обучает техникам на онлайн-курсах. Адрес: '.setting('studio.address')
            .'. Телефон: '.setting('studio.phone').'. Часы работы: '.setting('studio.hours').'.';
        $lines[] = '';

        $techniques = Technique::query()->active()->get();
        if ($techniques->isNotEmpty()) {
            $lines[] = '## Направления (техники)';
            foreach ($techniques as $technique) {
                $lines[] = '### '.$technique->name;
                if ($technique->description) {
                    $lines[] = $technique->description;
                }
                $lines[] = '';
            }
        }

        $masterclasses = Masterclass::query()->published()->get();
        if ($masterclasses->isNotEmpty()) {
            $lines[] = '## Мастер-классы';
            foreach ($masterclasses as $masterclass) {
                $lines[] = '### '.$masterclass->title.' — '.money($masterclass->price_cents).' за участника';
                $lines[] = '- Длительность: '.$masterclass->durationLabel();
                $lines[] = '- Возраст: '.$masterclass->ageLabel();
                $lines[] = '- Материалы: '.($masterclass->materials_included ? 'включены в стоимость' : 'не включены');
                if ($masterclass->outcome) {
                    $lines[] = '- Результат: '.$masterclass->outcome;
                }
                $lines[] = '- Страница: '.route('masterclasses.show', $masterclass->slug);
                if ($masterclass->short_description) {
                    $lines[] = '';
                    $lines[] = $masterclass->short_description;
                }
                $lines[] = '';
            }
        }

        $courses = Course::query()->published()->get();
        if ($courses->isNotEmpty()) {
            $lines[] = '## Онлайн-курсы';
            foreach ($courses as $course) {
                $lines[] = '### '.$course->title.' — '.money($course->price_cents);
                if ($course->short_description) {
                    $lines[] = $course->short_description;
                }
                if ($course->access_days) {
                    $lines[] = '- Доступ: '.$course->access_days.' дней';
                }
                $lines[] = '- Страница: '.route('courses.show', $course->slug);
                $lines[] = '';
            }
        }

        $products = Product::query()->published()->get();
        if ($products->isNotEmpty()) {
            $lines[] = '## Авторские работы (магазин)';
            foreach ($products as $product) {
                $lines[] = '- '.$product->title.' — '.money($product->minPriceCents()).': '.route('shop.show', $product->slug);
            }
            $lines[] = '';
        }

        $lines[] = '## Частые вопросы';
        foreach (self::faq() as $item) {
            $lines[] = '**Вопрос:** '.$item['q'];
            $lines[] = '**Ответ:** '.$item['a'];
            $lines[] = '';
        }

        $reviews = Review::query()->published()->get();
        if ($reviews->isNotEmpty()) {
            $lines[] = '## Отзывы';
            $average = round((float) $reviews->avg('rating'), 1);
            $lines[] = 'Средняя оценка: '.$average.' из 5 на основе '.$reviews->count().' отзывов.';
            foreach ($reviews->take(10) as $review) {
                $body = trim((string) $review->body);
                if ($body !== '') {
                    $lines[] = '- ('.$review->rating.'/5) '.$body;
                }
            }
            $lines[] = '';
        }

        $lines[] = '## Контакты';
        $lines[] = '- Адрес: '.setting('studio.address');
        $lines[] = '- Телефон: '.setting('studio.phone');
        if (setting('studio.email')) {
            $lines[] = '- Email: '.setting('studio.email');
        }
        $lines[] = '- Часы работы: '.setting('studio.hours');
        $lines[] = '';

        $lines[] = '## Правовая информация';
        foreach (LegalDocuments::all() as $document) {
            $lines[] = '- '.$document->title.': '.route('legal.show', $document->slug);
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * @return array<string, string>
     */
    private static function keyPages(): array
    {
        return array_filter([
            'Мастер-классы в Брянске' => route('masterclasses.index'),
            'Как проходят занятия' => route('how-classes-work'),
            'Выездные мастер-классы' => route('outreach.index'),
            'Онлайн-курсы' => route('courses.index'),
            'Магазин авторских работ' => route('shop.index'),
            'Отзывы' => route('reviews.index'),
            'Полезные материалы' => route('guides.index'),
            'О студии' => route('about'),
            'Контакты' => route('contacts'),
        ]);
    }

    /**
     * @return array<int, array{q: string, a: string}>
     */
    private static function faq(): array
    {
        return [
            [
                'q' => 'Какие техники доступны в студии?',
                'a' => 'Бумажная лоза, канзаши, макраме, фоамиран, бисер и синельная проволока. Полный список — в каталоге мастер-классов.',
            ],
            [
                'q' => 'Как узнать ближайшую дату и стоимость занятия?',
                'a' => 'В карточке мастер-класса указаны дата, время, ведущий, место и цена. Если дат нет — можно оставить запрос.',
            ],
            [
                'q' => 'Нужно ли приносить материалы?',
                'a' => 'Для обычного занятия материалы предоставляет студия; это указано в карточке сеанса.',
            ],
            [
                'q' => 'Можно ли заказать выездной мастер-класс?',
                'a' => 'Да, для праздника, школы, детского сада или компании доступен выездной формат. Стоимость рассчитывается на странице выездных мастер-классов.',
            ],
            [
                'q' => 'Как отменить запись?',
                'a' => 'Через личный кабинет. '.setting('rules.cancel_policy'),
            ],
        ];
    }
}
