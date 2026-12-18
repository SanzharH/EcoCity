<x-layout title="Отчёты" description="Отчёты EcoCity." noindex>
    <section class="page">
        <div class="container">
            <h1>Отчёты</h1>

            <form class="filters" method="GET" action="{{ route('reports.index') }}" aria-label="Период отчёта">
                <x-form.input name="from" type="date" label="Проведение с" :value="$period['from']" />
                <x-form.input name="to" type="date" label="по" :value="$period['to']" />
                <div class="filters__actions"><button class="btn" type="submit">Показать</button></div>
            </form>

            <h2 class="section-subtitle">Сводка по направлениям</h2>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Сводный отчёт по направлениям</caption>
                    <thead>
                        <tr>
                            <th scope="col">Направление</th>
                            @foreach ($statuses as $status)
                                <th scope="col">{{ $status->label() }}</th>
                            @endforeach
                            <th scope="col">Команд</th>
                            <th scope="col">Участников</th>
                            <th scope="col">Заполняемость</th>
                            <th scope="col">Присутствие</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary as $row)
                            <tr>
                                <td>{{ $row->name }}</td>
                                @foreach ($statuses as $status)
                                    <td>{{ $row->statuses[$status->value] ?? 0 }}</td>
                                @endforeach
                                <td>{{ $row->teams }}</td>
                                <td>{{ $row->participants }}</td>
                                <td>{{ $row->fill === null ? '—' : $row->fill.' %' }}</td>
                                <td>{{ $row->attendance === null ? '—' : $row->attendance.' %' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <h2 class="section-subtitle">Топ-10 волонтёров</h2>
            @if ($top->isEmpty())
                <p class="empty">За период нет отмеченных посещений.</p>
            @else
                <ol>
                    @foreach ($top as $volunteer)
                        <li>{{ $volunteer->name }} — {{ $volunteer->events_count }}</li>
                    @endforeach
                </ol>
            @endif

            <h2 class="section-subtitle">Отчёт по мероприятию</h2>
            <ul>
                @foreach ($events as $event)
                    <li><a href="{{ route('reports.event', $event) }}">{{ $event->title }}</a> (@date($event->starts_at))</li>
                @endforeach
            </ul>
        </div>
    </section>
</x-layout>
