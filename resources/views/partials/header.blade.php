@php
    $navItems = [
        ['label' => 'О нас', 'route' => 'about'],
        ['label' => 'Как проходят занятия', 'route' => 'how-classes-work'],
        ['label' => 'Мастер-классы', 'route' => 'masterclasses.index'],
        ['label' => 'Курсы', 'route' => 'courses.index'],
        ['label' => 'Магазин', 'route' => 'shop.index'],
        ['label' => 'Отзывы', 'route' => 'reviews.index'],
        ['label' => 'Контакты', 'route' => 'contacts'],
    ];

    $userShortName = null;
    if (auth()->check()) {
        $parts = preg_split('/\s+/u', trim((string) auth()->user()->name), -1, PREG_SPLIT_NO_EMPTY);
        $parts = $parts ?: [];
        $count = count($parts);
        if ($count === 1) {
            $userShortName = mb_substr($parts[0], 0, 1);
        } elseif ($count === 2) {
            $isPatronymic = (bool) preg_match('/(ович|евич|ич|овна|евна|ична|инична)$/iu', $parts[1]);
            $userShortName = $isPatronymic
                ? mb_substr($parts[0], 0, 1) . '.' . mb_substr($parts[1], 0, 1) . '.'
                : $parts[0] . ' ' . mb_substr($parts[1], 0, 1);
        } elseif ($count >= 3) {
            $userShortName = $parts[0] . ' ' . mb_substr($parts[2], 0, 1);
        }
    }
@endphp
<header class="site-header" data-header>
    <div class="container">
        <div class="header-top">
            <a class="brand" href="{{ route('home') }}" aria-label="{{ setting('studio.name', 'Корни') }} — на главную">
                <img src="{{ asset('images/logo.png') }}" width="142" height="121" decoding="async"
                    alt="Логотип арт-студии «{{ setting('studio.name', 'Корни') }}»">
                {{-- <span class="brand__text">
                    <span class="brand__studio">Арт-студия</span>
                    <span class="brand__name">{{ setting('studio.name', 'Корни') }}</span>
                </span> --}}
            </a>

            <div class="header-actions">
                <a class="header-phone" href="tel:{{ preg_replace('/[^0-9+]/', '', setting('studio.phone', '')) }}">
                    {{ setting('studio.phone', '+7 (906) 698-31-06') }}
                </a>
                <a class="btn btn--sm" href="{{ route('masterclasses.index') }}#catalog">Записаться на занятие</a>
            </div>
        </div>

        <div class="header-nav">
            <nav id="site-nav" class="nav-links" aria-label="Основная навигация"
                data-label-desktop="Основная навигация"
                data-label-mobile="Мобильная навигация"
                data-label-open="Мобильное меню">
                @foreach ($navItems as $item)
                    @if (Route::has($item['route']))
                        <a href="{{ route($item['route']) }}" @class(['is-active' => request()->routeIs($item['route'] . '*')])>{{ $item['label'] }}</a>
                    @endif
                @endforeach

                <div class="nav-links__extra">
                    @auth
                        <a href="{{ route('account.dashboard') }}">Личный кабинет</a>
                        <a href="{{ route('account.profile') }}">Профиль</a>
                    @else
                        <a href="{{ route('login') }}">Войти</a>
                        <a href="{{ route('register') }}">Создать аккаунт</a>
                    @endauth
                </div>
            </nav>

            <div class="header-user">
                <div class="search-wrap" data-search>
                    <form class="search-form" action="{{ route('search') }}" method="get" role="search">
                        <label class="sr-only" for="site-search">Поиск по сайту</label>
                        <input id="site-search" class="input" type="search" name="q"
                            value="{{ request('q') }}" placeholder="Занятия, курсы, товары…">
                        <button type="submit" aria-label="Искать"><x-ico name="search" /></button>
                    </form>
                    <button type="button" class="icon-btn search-toggle" data-search-toggle aria-expanded="false"
                        aria-label="Открыть поиск">
                        <span class="search-toggle__search"><x-ico name="search" /></span>
                        <span class="search-toggle__close"><x-ico name="close" /></span>
                    </button>
                </div>

                @auth
                    <a class="account-link account-link--named" href="{{ route('account.dashboard') }}" title="Личный кабинет">
                        <x-ico name="user" />
                        <span class="account-link__full">{{ auth()->user()->name }}</span>
                        <span class="account-link__short">{{ $userShortName }}</span>
                    </a>
                @else
                    <a class="account-link" href="{{ route('login') }}">
                        <x-ico name="user" />
                        <span class="account-link__full">Личный кабинет</span>
                    </a>
                @endauth

                @include('partials.cart-widget')

                <button type="button" class="burger" data-burger aria-controls="site-nav" aria-label="Открыть меню" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </div>
</header>
<div class="menu-backdrop" data-menu-backdrop aria-hidden="true"></div>
