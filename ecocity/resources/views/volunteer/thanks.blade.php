<x-layout title="Заявка отправлена" description="Спасибо за заявку! Координатор EcoCity рассмотрит её и свяжется с вами по электронной почте." noindex>
    <section class="section">
        <div class="container container--narrow error-page">
            <img src="{{ asset('icons/sprout.svg') }}" alt="" width="64" height="64">
            <h1>Спасибо! Заявка №{{ $applicationId }} отправлена</h1>
            <p class="lead">Координатор EcoCity рассмотрит заявку и свяжется с вами по электронной почте. Если заявку одобрят, вы получите письмо с данными для входа на платформу.</p>
            <div class="btn-row btn-row--center">
                <a class="btn" href="{{ url('/events') }}">Смотреть мероприятия</a>
                <a class="btn btn--outline" href="{{ route('home') }}">На главную</a>
            </div>
        </div>
    </section>
</x-layout>
