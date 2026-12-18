<x-layout :title="'Отчёт: '.$event->title" description="Отчёт по мероприятию EcoCity." noindex>
    <section class="page">
        <div class="container">
            <h1>Отчёт: {{ $event->title }}</h1>
            <p>
                @datetime($event->starts_at) · {{ $event->status->label() }} ·
                <a href="{{ route('reports.event-csv', $event) }}">Скачать CSV</a> ·
                <a href="{{ route('reports.index') }}">Все отчёты</a>
            </p>

            <dl class="dl">
                <dt>Команд</dt><dd>{{ $totals['teams'] }}</dd>
                <dt>Участников</dt><dd>{{ $totals['participants'] }} из {{ $event->max_participants }} ({{ $totals['fill'] }} %)</dd>
                <dt>Присутствовали</dt><dd>{{ $totals['attended'] }}</dd>
            </dl>

            @forelse ($registrations as $registration)
                <h2 class="section-subtitle">{{ $registration->team->name }}</h2>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Состав команды {{ $registration->team->name }}</caption>
                        <thead><tr><th scope="col">Участник</th><th scope="col">Присутствие</th></tr></thead>
                        <tbody>
                            @foreach ($registration->members as $member)
                                <tr>
                                    <td>{{ $member->user->name }}</td>
                                    <td>{{ match ($member->attended) { true => 'Присутствовал', false => 'Отсутствовал', null => 'Не отмечено' } }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @empty
                <p class="empty">Подтверждённых регистраций нет.</p>
            @endforelse
        </div>
    </section>
</x-layout>
