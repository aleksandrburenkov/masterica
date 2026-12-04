@php
    use App\Support\Seo\JsonLd;
@endphp

{!! JsonLd::render(JsonLd::cachedSiteGraph()) !!}
