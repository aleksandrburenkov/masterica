@php
    /** @var \Illuminate\Database\Eloquent\Model|null $model */
    $model = $model ?? null;

    $tldr = $model ? trim((string) ($model->tldr ?? '')) : '';
    if ($tldr === '') {
        $tldr = trim((string) ($fallbackTldr ?? ''));
    }

    $faq = ($model && is_array($model->faq ?? null)) ? $model->faq : [];
@endphp

@if ($tldr !== '')
    <x-tldr title="Кратко">
        {!! nl2br(e($tldr)) !!}
    </x-tldr>
@endif

@if (!empty($faq))
    <section class="section section--tight">
        <div class="container" style="max-width:900px">
            <div class="section-head"><h2>Частые вопросы</h2></div>
            <x-faq :items="$faq" />
        </div>
    </section>
@endif
