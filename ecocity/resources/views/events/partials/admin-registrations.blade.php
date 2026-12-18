{{-- Исключение команд и отметка присутствия (администратор) --}}
@php use App\Enums\EventStatus; use App\Enums\RegistrationStatus; @endphp
@php($active = $allRegistrations->filter(fn ($r) => in_array($r->status, RegistrationStatus::active(), true)))

@if ($active->isNotEmpty() && ! $event->status->isFinal())
    <div class="panel">
        <h3>Исключить команду из мероприятия</h3>
        @foreach ($active as $registration)
            <details class="details">
                <summary class="btn btn--outline btn--small">{{ $registration->team->name }} ({{ mb_strtolower($registration->status->label()) }})…</summary>
                <form class="form" method="POST" action="{{ route('registrations.remove', $registration) }}">
                    @csrf
                    <x-form.textarea name="reason" :id="'reason-'.$registration->id" label="Причина исключения" rows="2"
                        required minlength="10" maxlength="1000" />
                    <div><button class="btn btn--danger btn--small" type="submit">Исключить команду</button></div>
                </form>
            </details>
        @endforeach
    </div>
@endif

@if ($event->status === EventStatus::Completed)
    @php($confirmedRegs = $allRegistrations->where('status', RegistrationStatus::Confirmed))
    <h3 class="section-subtitle">Отметка присутствия</h3>
    @if ($confirmedRegs->isEmpty())
        <p class="empty">На мероприятии не было подтверждённых команд.</p>
    @else
        @unless ($attendanceEditable)
            <p class="muted">Срок изменения отметок ({{ config('ecocity.attendance_edit_days') }} дней после окончания) истёк — доступен только просмотр.</p>
        @endunless
        <form class="form" method="POST" action="{{ route('registrations.attendance', $event) }}">
            @csrf
            @foreach ($confirmedRegs as $registration)
                <fieldset class="panel">
                    <legend><strong>{{ $registration->team->name }}</strong></legend>
                    @foreach ($registration->members as $member)
                        <label class="choice choice--plain">
                            <input type="checkbox" name="attended[]" value="{{ $member->id }}"
                                @checked($member->attended) @disabled(! $attendanceEditable)>
                            {{ $member->user->name }}
                            @if ($member->attended === null) <span class="small muted">(не отмечено)</span> @endif
                        </label>
                    @endforeach
                </fieldset>
            @endforeach
            @if ($attendanceEditable)
                <div><button class="btn" type="submit">Сохранить отметки</button></div>
            @endif
        </form>
    @endif
@endif
