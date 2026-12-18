@php
    // Собственные сообщения приложения (на русском, например о недействительном приглашении)
    // показываем; технические сообщения фреймворка («No query results…») — нет.
    $message = isset($exception) ? $exception->getMessage() : '';
    $custom = $message !== '' && preg_match('/\p{Cyrillic}/u', $message) === 1;
@endphp
@include('errors.page', [
    'code' => 404,
    'icon' => 'trash-bag',
    'heading' => $custom ? 'Приглашение недоступно' : 'Страница не найдена',
    'text' => $custom ? $message : 'Такой страницы нет: возможно, ссылка устарела или адрес набран с ошибкой. Попробуйте начать с главной страницы.',
])
