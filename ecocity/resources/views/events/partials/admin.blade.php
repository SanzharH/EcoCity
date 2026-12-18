{{-- Панель администратора на странице мероприятия --}}
@php use App\Enums\EventStatus; use App\Support\Dates; @endphp

<h2 class="section-subtitle">Управление мероприятием</h2>

<div class="grid grid--2">
    <div class="panel">
        <h3>Действия</h3>
        <div class="btn-row">
            <a class="btn btn--outline btn--small" href="{{ route('events.edit', $event) }}">Редактировать</a>
            @if ($event->status === EventStatus::Draft)
                <form class="inline-form" method="POST" action="{{ route('events.destroy', $event) }}">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--small" type="submit">Удалить черновик</button>
                </form>
            @endif
        </div>
    </div>

    <div class="panel">
        <h3>Смена статуса</h3>
        @if ($transitions === [])
            <p class="muted">Сейчас нет допустимых переходов из статуса «{{ $event->status->label() }}».</p>
        @else
            <form class="form" method="POST" action="{{ route('events.status', $event) }}">
                @csrf
                <x-form.select name="status" label="Новый статус" required placeholder="Выберите статус"
                    :options="collect($transitions)->mapWithKeys(fn ($s) => [$s->value => $s->label()])" />
                <x-form.textarea name="comment" label="Комментарий" rows="3" maxlength="1000"
                    hint="Для отмены мероприятия — обязательная причина, не менее 10 символов" />
                <div><button class="btn btn--small" type="submit">Сменить статус</button></div>
            </form>
        @endif
    </div>
</div>

<h3 class="section-subtitle">Все регистрации</h3>
@if ($allRegistrations->isEmpty())
    <p class="empty">Регистраций нет.</p>
@else
    <div class="table-wrap">
        <table class="table">
            <caption class="visually-hidden">Все регистрации на мероприятие</caption>
            <thead>
                <tr>
                    <th scope="col">Команда</th>
                    <th scope="col">Статус</th>
                    <th scope="col">Человек</th>
                    <th scope="col">Состав</th>
                    <th scope="col">Создана</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($allRegistrations as $registration)
                    <tr>
                        <td>{{ $registration->team->name }}</td>
                        <td>
                            <span class="tag {{ $registration->status->tagClass() }}">{{ $registration->status->label() }}</span>
                            @if ($registration->end_reason)
                                <br><span class="small muted">{{ $registration->end_reason }}</span>
                            @endif
                        </td>
                        <td>{{ $registration->team_size }}</td>
                        <td>{{ $registration->members->pluck('user.name')->join(', ') ?: '—' }}</td>
                        <td class="nowrap">@datetime($registration->created_at)</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif

@includeIf('events.partials.admin-registrations')

<h3 class="section-subtitle">История статусов</h3>
<div class="table-wrap">
    <table class="table">
        <caption class="visually-hidden">История смены статусов</caption>
        <thead>
            <tr>
                <th scope="col">Когда</th>
                <th scope="col">Кто</th>
                <th scope="col">Переход</th>
                <th scope="col">Комментарий</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($history as $change)
                <tr>
                    <td class="nowrap">@datetime($change->created_at)</td>
                    <td>{{ $change->changer?->name ?? 'Система' }}</td>
                    <td>{{ $change->from_status?->label() ?? '—' }} → {{ $change->to_status->label() }}</td>
                    <td>{{ $change->comment ?? '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">Статус не менялся.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
