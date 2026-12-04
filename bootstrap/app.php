<?php

use App\Console\Commands\ProcessReviewVideosCommand;
use App\Exceptions\SlugMovedException;
use App\Http\Middleware\CanonicalRedirect;
use App\Http\Middleware\EnsurePageIsActive;
use App\Http\Middleware\NoStorePrivate;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withCommands([
        ProcessReviewVideosCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'no-store' => NoStorePrivate::class,
        ]);

        // Канонизация публичных URL (www, https, слэш, index.php) до прочих
        // обработчиков, чтобы редиректы уходили максимально рано.
        $middleware->append(CanonicalRedirect::class);

        // Базовая защита ответов: CSP, HSTS, X-Frame-Options и др.
        // Глобально, чтобы покрыть и сайт, и админ-панель.
        $middleware->append(SecurityHeaders::class);

        // Доверенные прокси: за прокси хостинга реальный IP приходит в
        // X-Forwarded-For. Список задаётся в TRUSTED_PROXIES (через запятую),
        // "*" доверяет всем прокси. Нужно, чтобы request()->ip() возвращал
        // реальный IP клиента, иначе лимиты брутфорса/флуда не работают.
        $trustedProxies = trim((string) env('TRUSTED_PROXIES', '*'));

        $middleware->trustProxies(
            at: $trustedProxies === '' || $trustedProxies === '*'
                ? '*'
                : array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
        );

        // Доверяем только хостам приложения (APP_URL и его поддомены) —
        // защита от подмены Host-заголовка и подстановки чужих ссылок.
        $middleware->trustHosts();

        // Флаг согласия на cookie ставится из JavaScript и не шифруется,
        // поэтому его нужно исключить из шифрования, чтобы сервер мог
        // прочитать значение и не показывать баннер повторно.
        $middleware->encryptCookies(except: [
            'cookie_consent',
        ]);

        // Неактивные страницы реестра показывают посетителю страницу
        // «на техническом обслуживании» вместо своего содержимого.
        $middleware->web(append: [
            EnsurePageIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Устаревший слаг публичной страницы: постоянный редирект на актуальный URL.
        $exceptions->render(function (SlugMovedException $e, Request $request) {
            if (! $request->isMethodSafe()) {
                return null;
            }

            return redirect()->to($e->redirectUrl, 301);
        });
    })->create();
