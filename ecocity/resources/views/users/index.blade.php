<x-layout title="Пользователи" description="Пользователи платформы EcoCity: поиск, фильтры и экспорт." noindex>
    @php
        // Ссылка сортировки по столбцу: повторный клик меняет направление
        $sortUrl = function (string $column) use ($filters) {
            $dir = $filters['sort'] === $column && $filters['dir'] === 'asc' ? 'desc' : 'asc';

            return route('users.index', array_filter([...request()->except('page'), 'sort' => $column, 'dir' => $dir]));
        };
        $ariaSort = fn (string $column) => $filters['sort'] === $column ? ($filters['dir'] === 'asc' ? 'ascending' : 'descending') : 'none';
        $arrow = fn (string $column) => $filters['sort'] === $column ? ($filters['dir'] === 'asc' ? ' ↑' : ' ↓') : '';
    @endphp

    <section class="page">
        <div class="container">
            <div class="section__head">
                <h1>Пользователи</h1>
                <a class="btn btn--outline" href="{{ route('users.export', request()->except('page')) }}">Экспорт в CSV</a>
            </div>

            <form class="filters" method="GET" action="{{ route('users.index') }}" role="search" aria-label="Поиск и фильтры пользователей">
                <x-form.input name="q" type="search" label="Имя, email или телефон" :value="$filters['q']" hint="Телефон — в любом формате" />
                <x-form.select name="team" label="Команда" :value="$filters['team']" placeholder="Все"
                    :options="['with' => 'В команде', 'without' => 'Без команды']" />
                <x-form.select name="state" label="Статус" :value="$filters['state']" placeholder="Все"
                    :options="['active' => 'Активен', 'blocked' => 'Заблокирован']" />
                <input type="hidden" name="sort" value="{{ $filters['sort'] }}">
                <input type="hidden" name="dir" value="{{ $filters['dir'] }}">
                <div class="filters__actions">
                    <button class="btn" type="submit">Найти</button>
                    <a class="btn btn--outline" href="{{ route('users.index') }}">Сбросить</a>
                </div>
            </form>

            @if ($users->isEmpty())
                <p class="empty">Пользователи не найдены.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Пользователи платформы</caption>
                        <thead>
                            <tr>
                                <th scope="col" aria-sort="{{ $ariaSort('name') }}"><a href="{{ $sortUrl('name') }}">Имя{{ $arrow('name') }}</a></th>
                                <th scope="col">Телефон</th>
                                <th scope="col">Email</th>
                                <th scope="col">Команда</th>
                                <th scope="col">Статус</th>
                                <th scope="col" aria-sort="{{ $ariaSort('created_at') }}"><a href="{{ $sortUrl('created_at') }}">Дата регистрации{{ $arrow('created_at') }}</a></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                @php($team = $user->activeMembership?->team)
                                <tr>
                                    <td>
                                        {{ $user->name }}
                                        @if ($user->isAdmin()) <span class="tag tag--blue">Администратор</span> @endif
                                    </td>
                                    <td class="nowrap">{{ $user->phone_formatted }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        @if ($team)
                                            {{ $team->name }}
                                            @if ($team->captain_id === $user->id) <span class="tag">Капитан</span> @endif
                                        @else
                                            <span class="muted">—</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if ($user->is_blocked)
                                            <span class="tag tag--cancelled">Заблокирован</span>
                                        @else
                                            <span class="tag tag--open">Активен</span>
                                        @endif
                                    </td>
                                    <td class="nowrap">@datetime($user->created_at)</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $users->links() }}
            @endif
        </div>
    </section>
</x-layout>
