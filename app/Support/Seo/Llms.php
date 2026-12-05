<?php

namespace App\Support\Seo;

use App\Models\ContentPage;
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
        $lines[] = 'Арт-студия «'.$name.'» в '.setting('studio.city', 'Брянске').' проводит мастер-классы по бумажной '
            .'лозе, канзаши, макраме и другим техникам для детей и взрослых — в студии и на выезде. Есть онлайн-курсы '
            .'и магазин авторских работ. Полная база знаний: '.route('llms.full');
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
        $city = setting('studio.city', 'Брянске');
        $lines = [];

        $lines[] = '# Арт-студия «'.$name.'» — расширенная база знаний';
        $lines[] = '';
        $lines[] = '> Полная информация о направлениях, мастер-классах, курсах, товарах и частых вопросах студии в '
            .$city.'.';
        $lines[] = '';

        $lines[] = '## Кратко о студии (TL;DR)';
        $lines[] = 'Арт-студия «'.$name.'» в '.$city.' проводит мастер-классы по бумажной лозе, канзаши, макраме, '
            .'фоамирану и другим техникам — для детей и взрослых, в студии и на выезде. Авторские работы можно '
            .'купить в магазине, а техники освоить на онлайн-курсах.';
        $lines[] = '- Форматы: очный мастер-класс в студии, выездной мастер-класс, онлайн-курс, готовые авторские работы.';
        $lines[] = '- Для кого: дети и взрослые, группы от 4 до 60 человек.';
        $lines[] = '- Адрес: '.setting('studio.address').'. Телефон: '.setting('studio.phone').'.';
        $lines[] = '';

        $lines[] = '## О студии';
        $lines[] = 'Арт-студия «'.$name.'» в '.$city
            .' проводит творческие мастер-классы для детей и взрослых, продаёт авторские изделия ручной работы и '
            .'обучает техникам на онлайн-курсах. Адрес: '.setting('studio.address')
            .'. Телефон: '.setting('studio.phone').'. Часы работы: '.setting('studio.hours').'.';
        $lines[] = '';

        $lines[] = '## Сравнение форматов';
        $lines = array_merge($lines, self::comparisonTable());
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
                if ($masterclass->tldr) {
                    $lines[] = '- Кратко (TL;DR): '.$masterclass->tldr;
                }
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
                if ($course->tldr) {
                    $lines[] = '- Кратко (TL;DR): '.$course->tldr;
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
                if ($product->tldr) {
                    $lines[] = '  Кратко (TL;DR): '.$product->tldr;
                }
            }
            $lines[] = '';
        }

        $contentPages = ContentPage::query()->published()->active()->get();
        if ($contentPages->isNotEmpty()) {
            $lines[] = '## Полезные материалы';
            foreach ($contentPages as $page) {
                $summary = $page->tldr ?: $page->excerpt;
                $lines[] = '- '.$page->title.($summary ? ': '.$summary : '').' — '.route('guides.show', $page->slug);
            }
            $lines[] = '';
        }

        $lines[] = '## Частые вопросы';
        foreach (self::faq() as $item) {
            $lines[] = '**Вопрос:** '.$item['q'];
            $lines[] = '**Ответ:** '.$item['a'];
            $lines[] = '';
        }

        $entityFaqs = self::entityFaqs();
        if ($entityFaqs !== []) {
            $lines[] = '### Вопросы по конкретным разделам';
            $lines[] = '';
            foreach ($entityFaqs as $item) {
                $lines[] = '**Вопрос ('.$item['source'].'):** '.$item['q'];
                $lines[] = '**Ответ:** '.$item['a'];
                $lines[] = '';
            }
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
     * Сравнительная таблица форматов занятий в Markdown — LLM и «быстрые
     * ответы» забирают её для прямых цитат.
     *
     * @return array<int, string>
     */
    private static function comparisonTable(): array
    {
        return [
            '| Формат | Что это | Для кого | Как записаться | Страница |',
            '| --- | --- | --- | --- | --- |',
            '| Очный мастер-класс в Брянске | Групповое занятие в студии по адресу '.setting('studio.address').' | Дети и взрослые, небольшие группы | Выбрать дату и оформить запись онлайн | '.route('masterclasses.index').' |',
            '| Выездной мастер-класс | Занятие по месту заказчика: праздник, школа, детский сад, компания | Группы от 4 до 60 человек | Рассчитать стоимость и оставить запрос | '.route('outreach.index').' |',
            '| Онлайн-курс | Записанные уроки по техникам с доступом на срок | Самостоятельное обучение в своём темпе | Получить доступ на странице курса | '.route('courses.index').' |',
            '| Готовые авторские работы | Изделия ручной работы из магазина | Подарок или декор интерьера | Добавить в корзину и оформить заказ | '.route('shop.index').' |',
        ];
    }

    /**
     * FAQ из полей админки карточек мастер-классов, курсов, товаров и
     * материалов — дополняет сайтовый FAQ в /llms-full.txt.
     *
     * @return array<int, array{q: string, a: string, source: string}>
     */
    private static function entityFaqs(): array
    {
        $items = [];

        $groups = [
            Masterclass::query()->published()->get(),
            Course::query()->published()->get(),
            Product::query()->published()->get(),
            ContentPage::query()->published()->active()->get(),
        ];

        foreach ($groups as $group) {
            foreach ($group as $model) {
                foreach ((array) ($model->faq ?? []) as $qa) {
                    $question = trim((string) ($qa['q'] ?? ''));
                    $answer = trim((string) ($qa['a'] ?? ''));

                    if ($question === '' || $answer === '') {
                        continue;
                    }

                    $items[] = ['q' => $question, 'a' => $answer, 'source' => (string) $model->title];
                }
            }
        }

        return $items;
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
