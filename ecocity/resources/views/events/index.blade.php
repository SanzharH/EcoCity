<x-layout title="Экологические мероприятия" description="Мероприятия EcoCity по уборке парков, берегов, улиц и озеленению города: даты, места и свободные места для команд.">
    <section class="page-hero">
        <div class="container">
            <h1>Экологические мероприятия</h1>
            <p class="lead">Субботники, очистка берегов, уборка улиц и озеленение. Участие — в составе команды: капитан регистрирует всю команду сразу.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @can('create', \App\Models\Event::class)
                <div class="section__head">
                    <p class="muted">Администратор видит все мероприятия, включая черновики.</p>
                    <a class="btn" href="{{ route('events.create') }}">Создать мероприятие</a>
                </div>
            @endcan

            <form class="filters" method="GET" action="{{ route('events.index') }}" role="search" aria-label="Поиск мероприятий">
                <x-form.input name="q" type="search" label="Название или адрес" :value="$filters['q']" maxlength="100" />
                <x-form.select name="direction" label="Направление" placeholder="Все направления"
                    :options="$directions->pluck('name', 'id')" :value="$filters['direction']" />
                <x-form.select name="status" label="Статус" placeholder="Все статусы"
                    :options="collect($statuses)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" :value="$filters['status']?->value" />
                <x-form.input name="from" type="date" label="Проведение с" :value="$filters['from']" />
                <x-form.input name="to" type="date" label="Проведение по" :value="$filters['to']" />
                <x-form.select name="sort" label="Сортировка"
                    :options="['date' => 'По дате проведения', 'free' => 'По числу свободных мест']" :value="$filters['sort']" />
                <div class="field">
                    <span class="field__label">Места</span>
                    <label class="choice choice--plain">
                        <input type="checkbox" name="free" value="1" @checked($filters['free'])>
                        Только со свободными местами
                    </label>
                </div>
                <div class="filters__actions">
                    <button class="btn" type="submit">Найти</button>
                    <a class="btn btn--outline" href="{{ route('events.index') }}">Сбросить</a>
                </div>
            </form>

            @if ($events->isEmpty())
                <p class="empty">Мероприятия не найдены. Попробуйте изменить условия поиска.</p>
            @else
                <p class="muted small">Найдено мероприятий: {{ $events->total() }}</p>
                <div class="grid grid--3">
                    @foreach ($events as $event)
                        <x-event-card :event="$event" heading-level="2">
                            @if ($captainTeam && ($registration = $event->registrations->first()))
                                <p class="small">
                                    Ваша команда: <span class="tag {{ $registration->status->tagClass() }}">{{ $registration->status->label() }}</span>
                                </p>
                            @endif
                        </x-event-card>
                    @endforeach
                </div>

                {{ $events->links() }}
            @endif
        </div>
    </section>
</x-layout>
