@props(['items' => []])

@php
    use App\Support\Seo\JsonLd;

    $all = array_merge([['label' => 'Главная', 'url' => route('home')]], $items);
@endphp

<nav class="breadcrumbs" aria-label="Хлебные крошки">
    <ol>
        @foreach ($all as $crumb)
            <li>
                @if (!empty($crumb['url']) && !$loop->last)
                    <a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>
                @else
                    <span aria-current="page">{{ $crumb['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

@push('structured')
    {!! JsonLd::render(JsonLd::breadcrumbs($items)) !!}
@endpush
