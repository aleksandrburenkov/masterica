{{-- Скрытый AI-слой (GEO): контент из полей админки (TL;DR и FAQ) не выводится
     в видимый DOM. TL;DR уходит в JSON-LD entity (description/abstract + speakable)
     через app/Support/Seo/JsonLd.php, а FAQ — в схему FAQPage, которая печатается
     в <head> через @stack('structured'). --}}
@php
    /** @var \Illuminate\Database\Eloquent\Model|null $model */
    $model = $model ?? null;

    $faq = ($model && is_array($model->faq ?? null)) ? $model->faq : [];
@endphp

@if (!empty($faq))
    @push('structured')
        {!! \App\Support\Seo\JsonLd::render(\App\Support\Seo\JsonLd::faq($faq)) !!}
    @endpush
@endif
