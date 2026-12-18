{{-- Блок «Участие» на странице мероприятия: зависит от роли и состояния регистрации --}}
@php use App\Enums\EventStatus; use App\Enums\RegistrationStatus; @endphp

@if ($event->status === EventStatus::RegistrationOpen && $event->registration_starts_at->isFuture())
    <p>Регистрация начнётся @datetime($event->registration_starts_at)</p>
@elseif ($event->status === EventStatus::RegistrationOpen && ! $event->isRegistrationOpenNow())
    <p>{{ __('messages.registration_closed', ['event' => $event->title]) }}</p>
@elseif ($event->status !== EventStatus::RegistrationOpen)
    <p class="muted">Регистрация недоступна: {{ mb_strtolower($event->status->label()) }}.</p>
@endif

@guest
    @if ($event->isRegistrationOpenNow())
        <p><a href="{{ route('login') }}">Войдите</a>, чтобы зарегистрировать свою команду.</p>
    @endif
@else
    @if ($isAdmin)
        <p class="muted">Администратор управляет мероприятием в разделе ниже.</p>
    @elseif ($team === null)
        <p>Участие возможно только в составе команды. <a href="{{ route('teams.index') }}">Найдите команду</a> или создайте свою.</p>
    @else
        @if ($teamRegistration)
            <p>
                Команда «{{ $team->name }}»:
                <span class="tag {{ $teamRegistration->status->tagClass() }}">{{ $teamRegistration->status->label() }}</span>
                @if ($waitlistPosition)
                    — позиция в очереди: {{ $waitlistPosition }}
                @endif
            </p>
            @if (! $isCaptain && $teamRegistration->status === RegistrationStatus::Confirmed)
                <p>
                    @if ($teamRegistration->members->contains('user_id', $user->id))
                        Вы входите в состав регистрации.
                    @else
                        Вы не входите в состав этой регистрации.
                    @endif
                </p>
            @endif
        @elseif (! $isCaptain)
            <p>Команда «{{ $team->name }}» не зарегистрирована. Зарегистрировать команду может капитан.</p>
        @endif

        @if ($isCaptain)
            @includeIf('events.partials.captain-actions')
        @endif
    @endif
@endguest
