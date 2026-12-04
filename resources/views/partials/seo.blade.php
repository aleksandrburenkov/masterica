@php
    use App\Support\Seo\SeoManager;
    use Illuminate\Support\Facades\View;

    /** @var SeoManager $seo */
    $seo = app(SeoManager::class);

    $seo->title(View::yieldContent('title') ?: null)
        ->description(View::yieldContent('meta_description') ?: null)
        ->canonical(View::yieldContent('canonical') ?: null)
        ->robots(View::yieldContent('robots') ?: null)
        ->ogType(View::yieldContent('og_type') ?: null)
        ->ogImage(View::yieldContent('og_image') ?: null);
@endphp

{!! $seo->render() !!}
