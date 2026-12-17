{{-- Общий шаблон страниц ошибок: код, заголовок, пояснение и ссылка на главную --}}
<x-layout :title="$heading" :description="$text" noindex>
    <section class="container error-page">
        <p class="error-page__code" aria-hidden="true">{{ $code }}</p>
        <img src="{{ asset('icons/'.($icon ?? 'leaf').'.svg') }}" alt="">
        <h1>{{ $heading }}</h1>
        <p>{{ $text }}</p>
        <div class="btn-row btn-row--center">
            <a class="btn" href="{{ route('home') }}">На главную</a>
        </div>
    </section>
</x-layout>
