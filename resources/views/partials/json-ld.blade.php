@php
    use App\Support\Seo\JsonLd;
    use Illuminate\Support\Facades\View;

    $pageTitle = View::yieldContent('title') ?: setting('studio.name', 'Корни').' — арт-студия в Брянске';
    $pageDescription = View::yieldContent('meta_description') ?: setting('studio.og_description');
@endphp

{!! JsonLd::render(JsonLd::cachedSiteGraph()) !!}
{!! JsonLd::render(JsonLd::webPage($pageTitle, $pageDescription, url()->current())) !!}
