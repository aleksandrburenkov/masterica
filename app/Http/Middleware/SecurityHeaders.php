<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Добавляет базовые security-заголовки ко всем ответам приложения:
 * и публичный сайт, и админ-панель /system_portal.
 *
 * CSP собран как рабочий baseline: сайт использует inline-скрипты и inline-стили,
 * а карты подключаются с api-maps.yandex.ru, поэтому script-src разрешает
 * 'unsafe-inline'/'unsafe-eval', а style-src — 'unsafe-inline'. Это ограничивает
 * источники и запрещает object/base/frame, но не защищает от XSS в той мере, как
 * строгий CSP с nonce. Переход на nonce — отдельная задача.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        foreach ($this->headers($request) as $name => $value) {
            // Не перезаписываем заголовок, если его уже задал контроллер
            // (например, ReviewController для видео отдаёт свой nosniff).
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * @return array<string, string>
     */
    private function headers(Request $request): array
    {
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(self), payment=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
        ];

        // HSTS только для HTTPS. На локальном HTTP не ставим, иначе браузер
        // начнёт принудительно переводить localhost на https.
        if ($request->isSecure() || app()->environment('production')) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000';
        }

        return $headers;
    }

    private function contentSecurityPolicy(): string
    {
        $directives = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self'",
            "img-src 'self' data: blob: https://yastatic.net https://*.yandex.ru https://*.yandex.net https://*.maps.yandex.net",
            "font-src 'self' data: https://fonts.bunny.net https://yastatic.net",
            "style-src 'self' 'unsafe-inline' https://fonts.bunny.net https://yastatic.net",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://api-maps.yandex.ru https://yastatic.net https://*.yandex.ru https://*.yandex.net",
            "connect-src 'self' https://api-maps.yandex.ru https://yastatic.net https://*.yandex.ru https://*.yandex.net https://nominatim.openstreetmap.org",
            "worker-src 'self' blob:",
            "frame-src 'self' https://*.yandex.ru https://*.yandex.net",
            "media-src 'self' blob:",
        ];

        if (app()->environment('production')) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }
}
