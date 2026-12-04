<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Приводит публичные GET-запросы к одному каноническому виду, убирая дубли:
 * www → без www, http → https (в production), завершающий слэш и /index.php.
 * Редирект постоянный (301), query-строка сохраняется.
 */
class CanonicalRedirect
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodCacheable() || $this->shouldSkip($request)) {
            return $next($request);
        }

        $target = $this->canonicalUrl($request);

        if ($target !== null) {
            return redirect()->to($target, 301);
        }

        return $next($request);
    }

    private function shouldSkip(Request $request): bool
    {
        return $request->is(
            'system_portal',
            'system_portal/*',
            'livewire/*',
            'up',
            'sitemap.xml',
            'sitemap-*.xml',
            'robots.txt',
            'llms.txt',
            'llms-full.txt',
        );
    }

    private function canonicalUrl(Request $request): ?string
    {
        $changed = false;
        $host = $request->getHost();
        $scheme = $request->getScheme();
        $path = $request->getPathInfo();

        if (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
            $changed = true;
        }

        if (app()->environment('production') && ! $request->isSecure()) {
            $scheme = 'https';
            $changed = true;
        }

        if (str_contains($path, '/index.php')) {
            $path = preg_replace('#/index\.php#', '', $path) ?: '/';
            $path = $path === '' ? '/' : $path;
            $changed = true;
        }

        if ($path !== '/' && str_ends_with($path, '/')) {
            $path = rtrim($path, '/');
            $changed = true;
        }

        if (! $changed) {
            return null;
        }

        $target = $scheme.'://'.$host.$path;
        $query = $request->getQueryString();

        if ($query !== null && $query !== '') {
            $target .= '?'.$query;
        }

        return $target;
    }
}
