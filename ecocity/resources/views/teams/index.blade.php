<x-layout title="Команды" description="Волонтёрские команды EcoCity: найдите команду или создайте свою." noindex>
    @php
        $sortUrl = function (string $column) use ($filters) {
            $dir = $filters['sort'] === $column && $filters['dir'] === 'asc' ? 'desc' : 'asc';

            return route('teams.index', array_filter([...request()->except('page'), 'sort' => $column, 'dir' => $dir]));
        };
        $ariaSort = fn (string $column) => $filters['sort'] === $column ? ($filters['dir'] === 'asc' ? 'ascending' : 'descending') : 'none';
        $arrow = fn (string $column) => $filters['sort'] === $column ? ($filters['dir'] === 'asc' ? ' ↑' : ' ↓') : '';
    @endphp

    <section class="page-hero">
        <div class="container">
            <h1>Команды</h1>
            <p class="lead">Объединяйтесь с друзьями, коллегами и соседями — на мероприятия EcoCity регистрируются командами.</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="section__head">
                <p class="muted">
                    @if ($myTeam)
                        Вы состоите в команде <a href="{{ route('teams.show', $myTeam) }}">«{{ $myTeam->name }}»</a>.
                    @elseif (auth()->user()->isAdmin())
                        Администратор видит все команды.
                    @else
                        Вы пока не состоите в команде — подайте заявку или создайте свою.
                    @endif
                </p>
                @can('create', \App\Models\Team::class)
                    @unless ($myTeam)
                        <a class="btn" href="{{ route('teams.create') }}">Создать команду</a>
                    @endunless
                @endcan
            </div>

            <form class="filters" method="GET" action="{{ route('teams.index') }}" role="search" aria-label="Поиск команд">
                <x-form.input name="q" type="search" label="Название команды" :value="$filters['q']" />
                <div class="field">
                    <span class="field__label">Фильтры</span>
                    <label class="choice choice--plain">
                        <input type="checkbox" name="free" value="1" @checked($filters['free'])>
                        Есть свободные места (меньше {{ $maxTeamSize }} участников)
                    </label>
                    @if (auth()->user()->isAdmin())
                        <label class="choice choice--plain">
                            <input type="checkbox" name="disbanded" value="1" @checked($filters['disbanded'])>
                            Показывать расформированные
                        </label>
                    @endif
                </div>
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
                <div class="filters__actions">
                    <button class="btn" type="submit">Найти</button>
                    <a class="btn btn--outline" href="{{ route('teams.index') }}">Сбросить</a>
                </div>
            </form>

            @if ($teams->isEmpty())
                <p class="empty">Команды не найдены.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Список команд</caption>
                        <thead>
                            <tr>
                                <th scope="col" aria-sort="{{ $ariaSort('name') }}"><a href="{{ $sortUrl('name') }}">Название{{ $arrow('name') }}</a></th>
                                <th scope="col">Капитан</th>
                                <th scope="col" aria-sort="{{ $ariaSort('members') }}"><a href="{{ $sortUrl('members') }}">Участников{{ $arrow('members') }}</a></th>
                                <th scope="col">Мероприятий (подтверждено)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($teams as $team)
                                <tr>
                                    <td>
                                        <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                                        @if ($team->isDisbanded()) <span class="tag tag--draft">Расформирована</span> @endif
                                    </td>
                                    <td>{{ $team->captain?->name ?? '—' }}</td>
                                    <td>{{ $team->members_count }} из {{ $maxTeamSize }}</td>
                                    <td>{{ $team->confirmed_events_count }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $teams->links() }}
            @endif
        </div>
    </section>
</x-layout>
