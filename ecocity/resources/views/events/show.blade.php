@php
    use App\Enums\EventStatus;
    use App\Support\Dates;
    $minutes = (int) $event->starts_at->diffInMinutes($event->ends_at);
    $duration = intdiv($minutes, 60).' ч'.($minutes % 60 ? ' '.($minutes % 60).' мин' : '');
@endphp
<x-layout :title="$event->title" :description="\App\Support\Text::excerpt($event->description, 155)" :noindex="$event->status === EventStatus::Draft">
    <section class="page-hero">
        <div class="container">
            <p><span class="tag {{ $event->status->tagClass() }}">{{ $event->status->label() }}</span></p>
            <h1>{{ $event->title }}</h1>
            <p class="lead">{{ $event->direction->name }}</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($event->status === EventStatus::Cancelled)
                <div class="alert alert--error" role="note">
                    <strong>Мероприятие отменено.</strong> Причина: {{ $event->cancel_reason }}
                </div>
            @endif

            <div class="split">
                <div class="split__media">
                    <img src="{{ $event->imageUrl('full') }}" alt="{{ $event->title }}" width="1200" height="675">
                </div>
                <div>
                    <dl class="dl">
                        <dt>Дата и время</dt>
                        <dd>@datetime($event->starts_at) – {{ Dates::format($event->ends_at, $event->starts_at->isSameDay($event->ends_at) ? 'H:i' : null) }}</dd>
                        <dt>Продолжительность</dt><dd>{{ $duration }}</dd>
                        <dt>Место</dt><dd>{{ $event->address }}</dd>
                        <dt>Регистрация</dt><dd>@datetime($event->registration_starts_at) – @datetime($event->registration_ends_at)</dd>
                        <dt>Места</dt>
                        <dd>Занято {{ $event->occupiedSeats() }} из {{ $event->max_participants }}, свободно {{ $event->freeSeats() }}</dd>
                        <dt>Лист ожидания</dt><dd>{{ $waitlistLength }} {{ trans_choice('команда|команды|команд', $waitlistLength) }}</dd>
                    </dl>

                    <div class="panel">
                        <h2>Участие</h2>
                        @include('events.partials.participation')
                    </div>
                </div>
            </div>

            <h2 class="section-subtitle">О мероприятии</h2>
            <div class="text-pre">{{ $event->description }}</div>

            <h2 class="section-subtitle">Зарегистрированные команды</h2>
            @if ($confirmed->isEmpty())
                <p class="empty">Пока ни одна команда не подтвердила участие.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Команды с подтверждённой регистрацией</caption>
                        <thead><tr><th scope="col">Команда</th><th scope="col">Участников</th></tr></thead>
                        <tbody>
                            @foreach ($confirmed as $registration)
                                <tr>
                                    <td>{{ $registration->team->name }}</td>
                                    <td>{{ $registration->team_size }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($isAdmin)
                @include('events.partials.admin')
            @endif
        </div>
    </section>
</x-layout>
