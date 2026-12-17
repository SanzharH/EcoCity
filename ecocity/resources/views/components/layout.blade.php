@props([
    'title',
    'description',
    'canonical' => null,
    'ogImage' => null,
    'public' => false,
    'noindex' => false,
])
@php
    $fullTitle = $title === 'EcoCity' ? 'EcoCity — чистый город начинается с тебя' : $title.' — EcoCity';
    $canonicalUrl = $canonical ?? url()->current();
    $ogImageUrl = $ogImage ?? asset('images/hero.jpg');
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($noindex)
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if ($public)
        <link rel="canonical" href="{{ $canonicalUrl }}">
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="EcoCity">
        <meta property="og:locale" content="ru_RU">
        <meta property="og:title" content="{{ $fullTitle }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ $ogImageUrl }}">
        <meta property="og:url" content="{{ $canonicalUrl }}">
    @endif
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/nunito-cyrillic.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <a class="skip-link" href="#content">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container site-header__inner">
            <a class="logo" href="{{ route('home') }}" aria-label="EcoCity — на главную">
                <img src="{{ asset('logo/ecocity-emblem.svg') }}" alt="" width="44" height="44">
                <span class="logo__text">Eco<span>City</span></span>
            </a>

            <nav class="nav" id="site-menu" aria-label="Основная навигация">
                <a class="menu-close" href="#">Закрыть меню</a>
                <ul class="nav__list">
                    @foreach ($navItems as $item)
                        <li>
                            <a class="nav__link" href="{{ $item['url'] }}" @if ($item['active']) aria-current="page" @endif>
                                {{ $item['label'] }}
                                @if ($item['badge'])
                                    <span class="badge">{{ $item['badge'] }}<span class="visually-hidden"> новых</span></span>
                                @endif
                            </a>
                        </li>
                    @endforeach
                    @auth
                        <li>
                            <form class="nav__form" method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="nav__link nav__button">Выход</button>
                            </form>
                        </li>
                    @endauth
                </ul>
            </nav>
            <a class="menu-toggle" href="#site-menu">Меню</a>
        </div>
    </header>

    <main id="content" tabindex="-1">
        @if (session('status') || session('info') || session('error') || session('warning'))
            <div class="container flash-area">
                @if (session('status'))
                    <div class="alert" role="status">{{ session('status') }}</div>
                @endif
                @if (session('info'))
                    <div class="alert alert--info" role="status">{{ session('info') }}</div>
                @endif
                @if (session('warning'))
                    <div class="alert alert--warning" role="status">{{ session('warning') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert--error" role="alert">{{ session('error') }}</div>
                @endif
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <a class="footer-logo" href="{{ route('home') }}" aria-label="EcoCity — на главную">
                        <img src="{{ asset('logo/ecocity-logo-white.svg') }}" alt="" width="180" height="60">
                    </a>
                    <p class="small">Чистый город · Зелёное будущее</p>
                </div>
                <div>
                    <h2>Контакты</h2>
                    <ul class="footer-list">
                        <li><img src="{{ asset('icons/location.svg') }}" alt="">г. Астана, ул. Кенесары, 40, офис 12</li>
                        <li><img src="{{ asset('icons/phone.svg') }}" alt=""><a href="tel:+77172551234">+7 (7172) 55-12-34</a></li>
                        <li><img src="{{ asset('icons/mail.svg') }}" alt=""><a href="mailto:info@ecocity.kz">info@ecocity.kz</a></li>
                        <li><img src="{{ asset('icons/clock.svg') }}" alt="">Пн–Пт, 09:00–18:00</li>
                    </ul>
                </div>
                <div>
                    <h2>Разделы</h2>
                    <ul class="footer-list">
                        <li><a href="{{ route('home') }}">Главная</a></li>
                        @if (Route::has('about'))<li><a href="{{ route('about') }}">О компании</a></li>@endif
                        @if (Route::has('events.index'))<li><a href="{{ route('events.index') }}">Мероприятия</a></li>@endif
                        @if (Route::has('volunteer.show'))<li><a href="{{ route('volunteer.show') }}">Как стать волонтёром</a></li>@endif
                    </ul>
                </div>
                <div>
                    <h2>Мы в соцсетях</h2>
                    <ul class="footer-list">
                        <li><a href="#" rel="noopener">Instagram</a></li>
                        <li><a href="#" rel="noopener">Telegram</a></li>
                        <li><a href="#" rel="noopener">YouTube</a></li>
                    </ul>
                </div>
            </div>
            <p class="footer-bottom">© {{ now(config('ecocity.display_timezone'))->year }} EcoCity. Все права защищены.</p>
        </div>
    </footer>
</body>
</html>
