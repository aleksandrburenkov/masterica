<?php

use App\Console\Commands\ProcessReviewVideosCommand;
use App\Exceptions\SlugMovedException;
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

        // Базовая защита ответов: CSP, HSTS, X-Frame-Options и др.
        // Глобально, чтобы покрыть и сайт, и админ-панель.
        $middleware->append(SecurityHeaders::class);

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
