@php($cookieConsentGiven = request()->cookie('cookie_consent') === 'accepted')
{{-- Баннер виден по умолчанию (работает и без JavaScript) и скрывается,
     если согласие уже сохранено. Плавное появление включает JavaScript. --}}
<div class="cookie-consent" data-cookie-consent role="region"
    aria-label="Уведомление об использовании файлов cookie" {{ $cookieConsentGiven ? 'hidden' : '' }}>
    <div class="cookie-consent__inner">
        <span class="cookie-consent__icon" aria-hidden="true">
            <x-ico name="cookie" />
        </span>

        <p class="cookie-consent__text">
            Мы используем файлы cookie, чтобы сайт работал корректно и был удобнее для вас.
            Нажимая «Принять», вы соглашаетесь на использование файлов cookie в соответствии с
            <a href="{{ route('legal.show', 'politika-cookie') }}" target="_blank" rel="noopener">Политикой
                в отношении файлов cookie</a>
            и даёте согласие на обработку персональных данных с использованием файлов cookie.
        </p>

        <div class="cookie-consent__actions">
            <button type="button" class="btn btn--sm cookie-consent__accept" data-cookie-accept>
                Принять
            </button>
        </div>
    </div>
</div>
