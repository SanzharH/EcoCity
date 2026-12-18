{{-- Действия капитана: регистрация, лист ожидания, отмена (раздел 8.1) --}}
@php use App\Enums\RegistrationStatus; @endphp
@php($active = $teamRegistration && in_array($teamRegistration->status, RegistrationStatus::active(), true))

@if ($active)
    @if (! $event->isRegistrationClosedForChanges())
        <form method="POST" action="{{ route('registrations.cancel', $teamRegistration) }}">
            @csrf
            <button class="btn btn--outline btn--small" type="submit">
                {{ $teamRegistration->status === RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}
            </button>
        </form>
    @else
        <p class="small muted">Регистрация закрыта: отменить участие может только администратор.</p>
    @endif
@elseif ($event->isRegistrationOpenNow())
    <p class="small">В команде {{ $teamSize }} {{ trans_choice('участник|участника|участников', $teamSize) }}, свободно мест: {{ $event->freeSeats() }}.</p>
    <div class="btn-row">
        <form class="inline-form" method="POST" action="{{ route('registrations.store', $event) }}">
            @csrf
            <button class="btn btn--small" type="submit">Зарегистрировать команду</button>
        </form>
        @if ($teamSize > $event->freeSeats())
            <form class="inline-form" method="POST" action="{{ route('registrations.waitlist', $event) }}">
                @csrf
                <button class="btn btn--outline btn--small" type="submit">Встать в лист ожидания</button>
            </form>
        @endif
    </div>
@endif
