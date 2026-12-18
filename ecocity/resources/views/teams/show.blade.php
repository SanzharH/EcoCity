<x-layout :title="'Команда «'.$team->name.'»'" :description="'Волонтёрская команда «'.$team->name.'» EcoCity: состав и регистрации на мероприятия.'" noindex>
    @php($membersCount = $team->activeMemberships->count())
    <section class="page-hero">
        <div class="container">
            <h1>{{ $team->name }}</h1>
            <p>
                Капитан: <strong>{{ $team->captain?->name ?? '—' }}</strong> ·
                Участников: <strong>{{ $membersCount }} из {{ $maxTeamSize }}</strong>
                @if ($team->isDisbanded())
                    · <span class="tag tag--draft">Расформирована @datetime($team->disbanded_at)</span>
                @endif
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="grid grid--2">
                <div class="panel">
                    <h2>О команде</h2>
                    <p class="text-pre">{{ $team->description ?: 'Описание пока не добавлено.' }}</p>
                    @can('update', $team)
                        <a class="btn btn--outline btn--small" href="{{ route('teams.edit', $team) }}">Редактировать</a>
                    @endcan
                </div>

                <div class="panel">
                    <h2>Участие</h2>
                    @if ($isAdmin)
                        <p class="muted">Администратор не состоит в командах.</p>
                    @elseif ($team->isDisbanded())
                        <p class="muted">Команда расформирована.</p>
                    @elseif ($isMember)
                        @if ($isCaptain && $membersCount > 1)
                            <p>Вы — капитан команды. Чтобы покинуть команду, сначала передайте права капитана другому участнику.</p>
                        @else
                            <p>
                                @if ($isCaptain)
                                    Вы — единственный участник и капитан. Если вы покинете команду, она будет расформирована.
                                @else
                                    Вы состоите в этой команде.
                                @endif
                            </p>
                            <form method="POST" action="{{ route('teams.leave') }}">
                                @csrf
                                <button class="btn btn--danger btn--small" type="submit">Покинуть команду</button>
                            </form>
                        @endif
                    @elseif ($myTeam)
                        <p>Вы уже состоите в команде <a href="{{ route('teams.show', $myTeam) }}">«{{ $myTeam->name }}»</a>. Чтобы вступить в другую команду, сначала покиньте текущую.</p>
                    @elseif ($myRequest?->status === \App\Enums\JoinRequestStatus::Pending)
                        <p>Ваша заявка подана @datetime($myRequest->created_at) и ожидает решения капитана.</p>
                        <form method="POST" action="{{ route('join-requests.withdraw', $myRequest) }}">
                            @csrf
                            <button class="btn btn--outline btn--small" type="submit">Отозвать заявку</button>
                        </form>
                    @else
                        @if ($myRequest?->status === \App\Enums\JoinRequestStatus::Rejected)
                            <p class="alert alert--warning">
                                Ваша предыдущая заявка отклонена @datetime($myRequest->reviewed_at).
                                @if ($myRequest->review_comment) Комментарий капитана: «{{ $myRequest->review_comment }}». @endif
                            </p>
                        @endif
                        <form class="form" method="POST" action="{{ route('join-requests.store', $team) }}">
                            @csrf
                            <x-form.textarea name="message" label="Сообщение капитану" rows="3" maxlength="500" hint="Необязательно, до 500 символов" />
                            <div><button class="btn" type="submit">Подать заявку</button></div>
                        </form>
                    @endif
                </div>
            </div>

            <h2 class="section-subtitle">Участники</h2>
            <div class="table-wrap">
                <table class="table">
                    <caption class="visually-hidden">Участники команды</caption>
                    <thead>
                        <tr>
                            <th scope="col">Имя</th>
                            <th scope="col">В команде с</th>
                            @if ($isCaptain || $isAdmin) <th scope="col">Действия</th> @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($team->activeMemberships as $membership)
                            <tr>
                                <td>
                                    {{ $membership->user->name }}
                                    @if ($membership->user_id === $team->captain_id) <span class="tag">Капитан</span> @endif
                                </td>
                                <td class="nowrap">@datetime($membership->joined_at)</td>
                                @if ($isCaptain || $isAdmin)
                                    <td>
                                        @if ($membership->user_id !== $team->captain_id)
                                            <form class="inline-form" method="POST" action="{{ route('teams.members.destroy', [$team, $membership->user]) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--danger btn--small" type="submit" aria-label="Исключить {{ $membership->user->name }}">Исключить</button>
                                            </form>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">В команде нет участников.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <h2 class="section-subtitle">Регистрации на мероприятия</h2>
            @if ($registrations->isEmpty())
                <p class="empty">Команда пока не зарегистрирована ни на одно мероприятие.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Регистрации команды</caption>
                        <thead>
                            <tr>
                                <th scope="col">Мероприятие</th>
                                <th scope="col">Дата проведения</th>
                                <th scope="col">Статус регистрации</th>
                                <th scope="col">Человек</th>
                                @if ($isAdmin) <th scope="col">Состав</th> @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($registrations as $registration)
                                <tr>
                                    <td><a href="{{ url('/events/'.$registration->event_id) }}">{{ $registration->event->title }}</a></td>
                                    <td class="nowrap">@datetime($registration->event->starts_at)</td>
                                    <td><span class="tag {{ $registration->status->tagClass() }}">{{ $registration->status->label() }}</span></td>
                                    <td>{{ $registration->team_size }}</td>
                                    @if ($isAdmin)
                                        <td>{{ $registration->members->pluck('user.name')->join(', ') ?: '—' }}</td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($isCaptain)
                <h2 class="section-subtitle">Управление командой</h2>

                <div class="panel">
                    <h3>Заявки на вступление</h3>
                    @forelse ($pendingRequests as $request)
                        <div class="request">
                            <p>
                                <strong>{{ $request->user->name }}</strong>, подана @datetime($request->created_at)
                                @if ($request->message)
                                    <br><span class="text-pre">«{{ $request->message }}»</span>
                                @endif
                            </p>
                            <form class="inline-form" method="POST" action="{{ route('join-requests.approve', $request) }}">
                                @csrf
                                <button class="btn btn--small" type="submit">Одобрить</button>
                            </form>
                            <details class="details">
                                <summary class="btn btn--outline btn--small">Отклонить…</summary>
                                <form class="form" method="POST" action="{{ route('join-requests.reject', $request) }}">
                                    @csrf
                                    <x-form.input name="comment" :id="'comment-'.$request->id" label="Комментарий (необязательно)" maxlength="500" />
                                    <div><button class="btn btn--danger btn--small" type="submit">Отклонить заявку</button></div>
                                </form>
                            </details>
                        </div>
                    @empty
                        <p class="muted">Новых заявок нет.</p>
                    @endforelse
                </div>

                <div class="panel">
                    <h3>Ссылки-приглашения</h3>
                    @if (session('invite_url'))
                        <div class="alert alert--info">
                            <p><strong>Новая ссылка (показывается один раз):</strong></p>
                            <label class="visually-hidden" for="invite-url">Ссылка-приглашение</label>
                            <input class="input" id="invite-url" type="text" readonly value="{{ session('invite_url') }}">
                        </div>
                    @endif
                    <form method="POST" action="{{ route('invites.store', $team) }}">
                        @csrf
                        <p class="small muted">Ссылка действует {{ config('ecocity.invite_ttl_hours') }} ч и может быть использована до {{ config('ecocity.invite_max_uses') }} раз.</p>
                        <button class="btn btn--small" type="submit">Создать ссылку-приглашение</button>
                    </form>

                    @if ($invites->isNotEmpty())
                        <div class="table-wrap section-actions">
                            <table class="table">
                                <caption class="visually-hidden">Приглашения команды</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Создано</th>
                                        <th scope="col">Действует до</th>
                                        <th scope="col">Использований</th>
                                        <th scope="col">Статус</th>
                                        <th scope="col"><span class="visually-hidden">Действия</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($invites as $invite)
                                        <tr>
                                            <td class="nowrap">@datetime($invite->created_at)</td>
                                            <td class="nowrap">@datetime($invite->expires_at)</td>
                                            <td>{{ $invite->uses }} из {{ $invite->max_uses }}</td>
                                            <td>
                                                @if ($invite->revoked_at)
                                                    <span class="tag tag--cancelled">Отозвано</span>
                                                @elseif ($invite->expires_at->isPast())
                                                    <span class="tag tag--draft">Истекло</span>
                                                @elseif ($invite->uses >= $invite->max_uses)
                                                    <span class="tag tag--draft">Исчерпано</span>
                                                @else
                                                    <span class="tag tag--open">Действует</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if ($invite->isUsable())
                                                    <form class="inline-form" method="POST" action="{{ route('invites.revoke', $invite) }}">
                                                        @csrf
                                                        <button class="btn btn--outline btn--small" type="submit">Отозвать</button>
                                                    </form>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                @if ($membersCount > 1)
                    <div class="panel">
                        <h3>Передать права капитана</h3>
                        <form class="form" method="POST" action="{{ route('teams.captain', $team) }}">
                            @csrf
                            <x-form.select name="user_id" label="Новый капитан" required placeholder="Выберите участника"
                                :options="$team->activeMemberships->where('user_id', '!=', $team->captain_id)->mapWithKeys(fn ($m) => [$m->user_id => $m->user->name])" />
                            <x-form.input name="password" type="password" label="Ваш текущий пароль" required autocomplete="current-password" />
                            <div><button class="btn btn--outline" type="submit">Передать права капитана</button></div>
                        </form>
                    </div>
                @endif
            @endif

            @if ($isAdmin)
                <h2 class="section-subtitle">История членства</h2>
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">История членства в команде</caption>
                        <thead>
                            <tr>
                                <th scope="col">Участник</th>
                                <th scope="col">Вступил</th>
                                <th scope="col">Вышел</th>
                                <th scope="col">Причина</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($history as $membership)
                                <tr>
                                    <td>{{ $membership->user->name }}</td>
                                    <td class="nowrap">@datetime($membership->joined_at)</td>
                                    <td class="nowrap">{{ $membership->left_at ? \App\Support\Dates::format($membership->left_at) : 'состоит' }}</td>
                                    <td>{{ $membership->leave_reason?->label() ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </section>
</x-layout>
