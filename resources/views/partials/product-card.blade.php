@props(['product'])

@php
    $variant = $product->variants->firstWhere('is_active', true) ?? $product->variants->first();
    $hasSale = $product->hasSalePrice();
    $base = (int) $product->price_cents;
    $sale = (int) $product->sale_price_cents;
    // Без акции сохраняем прежнее поведение: цена варианта, иначе базовая.
    $price = $hasSale ? $sale : ($variant?->price_cents ?? $base);
    // Актуальное наличие с учётом резервов по оформленным заказам.
    $stock = $product->available_stock ?? max(0, $product->variants->sum('stock'));
@endphp

<article class="card card--pad-0 catalog-card" data-reveal>
    <a class="catalog-card__media" href="{{ route('shop.show', $product->slug) }}">
        <img src="{{ media_url($product->image, 'images/photo-1.jpg') }}" alt="{{ $product->title }}" loading="lazy" decoding="async">
        @if ($stock <= 0)
            <span class="catalog-card__badge" style="color:#b0323e">Нет в наличии</span>
        @endif
    </a>
    <div class="catalog-card__body">
        <h3><a href="{{ route('shop.show', $product->slug) }}">{{ $product->title }}</a></h3>
        <p class="desc">{{ $product->short_description }}</p>
        <div class="catalog-card__foot">
            <div class="price">
                @if ($hasSale)
                    <s class="strike price__old">{{ money($base) }}</s>
                    <span class="price__sale">{{ money($sale) }}</span>
                @else
                    {{ money($price) }}
                @endif
            </div>
            @if ($stock > 0)
                <span class="badge badge--green">В наличии: {{ $stock }}</span>
            @else
                <span class="badge badge--gray">Под заказ не изготавливаем</span>
            @endif
        </div>
    </div>
</article>
