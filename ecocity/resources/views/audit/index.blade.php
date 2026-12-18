<x-layout title="Журнал аудита" description="Журнал действий пользователей EcoCity." noindex>
    <section class="page">
        <div class="container">
            <h1>Журнал аудита</h1>

            <form class="filters" method="GET" action="{{ route('audit.index') }}" aria-label="Фильтры журнала">
                <x-form.select name="user" label="Пользователь" placeholder="Все" :options="$users" :value="$filters['user'] ?? null" />
                <x-form.select name="type" label="Тип объекта" placeholder="Все" :options="$types" :value="$filters['type'] ?? null" />
                <x-form.select name="action" label="Действие" placeholder="Все" :options="$actions" :value="$filters['action'] ?? null" />
                <x-form.input name="from" type="date" label="С" :value="$filters['from'] ?? null" />
                <x-form.input name="to" type="date" label="По" :value="$filters['to'] ?? null" />
                <div class="filters__actions">
                    <button class="btn" type="submit">Показать</button>
                    <a class="btn btn--outline" href="{{ route('audit.index') }}">Сбросить</a>
                </div>
            </form>

            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Записи журнала аудита</caption>
                    <thead>
                        <tr>
                            <th scope="col">Дата и время</th>
                            <th scope="col">Пользователь</th>
                            <th scope="col">Действие</th>
                            <th scope="col">Объект</th>
                            <th scope="col">Было</th>
                            <th scope="col">Стало</th>
                            <th scope="col">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            <tr>
                                <td class="nowrap">@datetime($log->created_at)</td>
                                <td>{{ $log->user?->name ?? 'Система' }}</td>
                                <td>{{ $log->action }}</td>
                                <td>{{ $log->subject_type ? $log->subject_type.' #'.$log->subject_id : '—' }}</td>
                                <td class="small"><code>{{ $log->old_values ? json_encode($log->old_values, JSON_UNESCAPED_UNICODE) : '—' }}</code></td>
                                <td class="small"><code>{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE) : '—' }}</code></td>
                                <td>{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="muted">Записей нет.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $logs->links() }}
        </div>
    </section>
</x-layout>
