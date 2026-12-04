<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class RobotsController extends Controller
{
    /** AI-краулеры, которым явно разрешаем обход и цитирование контента. */
    private const AI_CRAWLERS = [
        'GPTBot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'PerplexityBot',
        'ClaudeBot',
        'Claude-Web',
        'Applebot-Extended',
        'Google-Extended',
    ];

    /** Технические и приватные разделы, закрытые для всех роботов. */
    private const DISALLOW = [
        '/kabinet',
        '/oformlenie',
        '/korzina',
        '/poisk',
        '/search',
        '/geokod',
        '/zayavka-na-master-klass',
        '/zapros-na-master-klass',
        '/system_portal',
        '/api',
        '/*?sort=',
        '/*?filter=',
        '/*?q=',
        '/*?utm_',
    ];

    public function index(): Response
    {
        $lines = [
            '# robots.txt арт-студии «'.setting('studio.name', 'Корни').'»',
            '',
        ];

        $lines = array_merge($lines, $this->group('*'));

        foreach (self::AI_CRAWLERS as $bot) {
            $lines = array_merge($lines, $this->group($bot));
        }

        $lines[] = 'Host: '.rtrim(route('home'), '/');
        $lines[] = 'Sitemap: '.route('sitemap');

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * @return array<int, string>
     */
    private function group(string $agent): array
    {
        $lines = ['User-agent: '.$agent];

        foreach (self::DISALLOW as $path) {
            $lines[] = 'Disallow: '.$path;
        }

        $lines[] = 'Allow: /';
        $lines[] = '';

        return $lines;
    }
}
