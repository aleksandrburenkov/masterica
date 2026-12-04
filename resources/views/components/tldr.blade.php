{{-- Краткая выжимка (TL;DR): блок, который LLM и «быстрые ответы» чаще всего
     забирают в цитату. Обёрнут в <section> с заголовком и доступной ролью. --}}
@props(['title' => 'Кратко', 'heading' => 'h2'])

<section class="tldr" aria-labelledby="tldr-title">
    <div class="tldr__inner">
        <{{ $heading }} id="tldr-title" class="tldr__title">{{ $title }}</{{ $heading }}>
        <div class="tldr__body">
            {{ $slot }}
        </div>
    </div>
</section>
