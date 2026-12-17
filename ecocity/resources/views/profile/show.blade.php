<x-layout title="Профиль" description="Личный профиль участника EcoCity: контакты, команда и мероприятия." noindex>
    <section class="page">
        <div class="container">
            <h1>Профиль</h1>

            <div class="grid grid--2">
                <div class="panel">
                    <h2>Мои данные</h2>
                    <dl class="dl">
                        <dt>Имя</dt><dd>{{ $user->name }}</dd>
                        <dt>Телефон</dt><dd>{{ $user->phone_formatted }}</dd>
                        <dt>Email</dt><dd>{{ $user->email }}</dd>
                        <dt>Дата регистрации</dt><dd>@datetime($user->created_at)</dd>
                        <dt>Команда</dt>
                        <dd>
                            @if ($team)
                                @if (Route::has('teams.show'))
                                    <a href="{{ route('teams.show', $team) }}">{{ $team->name }}</a>
                                @else
                                    {{ $team->name }}
                                @endif
                                @if ($user->isCaptainOf($team)) <span class="tag">Капитан</span> @endif
                            @elseif ($user->isAdmin())
                                Администратор не состоит в командах
                            @else
                                Не состоит в команде
                            @endif
                        </dd>
                    </dl>

                    @if ($user->volunteerApplication)
                        @php($application = $user->volunteerApplication)
                        <h3 class="section-subtitle">Предпочтения из заявки волонтёра</h3>
                        <dl class="dl">
                            <dt>Формат участия</dt><dd>{{ $application->participation_format->label() }}</dd>
                            <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                            <dt>Удобное время</dt><dd>{{ implode(', ', $application->preferredTimes()) }}</dd>
                        </dl>
                    @endif

                    <p class="btn-row section-actions">
                        <a class="btn btn--outline btn--small" href="{{ route('profile.password.edit') }}">Сменить пароль</a>
                    </p>
                </div>

                <div class="panel">
                    <h2>Редактировать данные</h2>
                    <form class="form" method="POST" action="{{ route('profile.update') }}">
                        @csrf
                        @method('PUT')
                        <x-form.input name="name" label="Имя и фамилия" :value="$user->name" required autocomplete="name" />
                        <x-form.input name="email" type="email" label="Электронная почта" :value="$user->email" required autocomplete="email" />
                        <x-form.input name="phone" type="tel" label="Номер телефона" :value="$user->phone_formatted" required autocomplete="tel" />
                        <div><button class="btn" type="submit">Сохранить</button></div>
                    </form>
                </div>
            </div>

            <div class="panel">
                <h2>Мои мероприятия</h2>

                <h3>Предстоящие</h3>
                @if ($upcoming->isEmpty())
                    <p class="muted">Вы пока не входите в состав подтверждённых регистраций на предстоящие мероприятия.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Мероприятие</th><th>Дата</th><th>Адрес</th><th>Команда</th></tr></thead>
                            <tbody>
                                @foreach ($upcoming as $participation)
                                    @php($event = $participation->registration->event)
                                    <tr>
                                        <td>
                                            @if (Route::has('events.show'))
                                                <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                                            @else
                                                {{ $event->title }}
                                            @endif
                                        </td>
                                        <td class="nowrap">@datetime($event->starts_at)</td>
                                        <td>{{ $event->address }}</td>
                                        <td>{{ $participation->registration->team->name }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <h3 class="section-subtitle">История участия</h3>
                @if ($history->isEmpty())
                    <p class="muted">Завершённых мероприятий в вашей истории пока нет.</p>
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead><tr><th>Мероприятие</th><th>Дата</th><th>Команда</th><th>Присутствие</th></tr></thead>
                            <tbody>
                                @foreach ($history as $participation)
                                    @php($event = $participation->registration->event)
                                    <tr>
                                        <td>
                                            @if (Route::has('events.show'))
                                                <a href="{{ route('events.show', $event) }}">{{ $event->title }}</a>
                                            @else
                                                {{ $event->title }}
                                            @endif
                                        </td>
                                        <td class="nowrap">@datetime($event->starts_at)</td>
                                        <td>{{ $participation->registration->team->name }}</td>
                                        <td>
                                            @if ($participation->attended === true)
                                                <span class="tag tag--open">Присутствовал</span>
                                            @elseif ($participation->attended === false)
                                                <span class="tag tag--cancelled">Отсутствовал</span>
                                            @else
                                                <span class="tag tag--draft">Не отмечено</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </section>
</x-layout>
