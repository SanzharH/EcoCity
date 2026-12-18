<x-layout :title="'Приглашение в команду «'.$team->name.'»'" description="Приглашение вступить в волонтёрскую команду EcoCity." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>Приглашение в команду «{{ $team->name }}»</h1>

            <div class="panel">
                <dl class="dl">
                    <dt>Капитан</dt><dd>{{ $team->captain?->name ?? '—' }}</dd>
                    <dt>Участников</dt><dd>{{ $team->active_memberships_count }} из {{ config('ecocity.max_team_size') }}</dd>
                    <dt>Описание</dt><dd class="text-pre">{{ $team->description ?: '—' }}</dd>
                </dl>

                @guest
                    <p>Чтобы вступить в команду, войдите или зарегистрируйтесь — после этого вы вернётесь на эту страницу.</p>
                    <div class="btn-row">
                        <a class="btn" href="{{ route('login') }}">Войти</a>
                        <a class="btn btn--outline" href="{{ route('register') }}">Зарегистрироваться</a>
                    </div>
                @else
                    @if (auth()->user()->isAdmin())
                        <p class="muted">Администратор не может вступать в команды.</p>
                    @elseif (auth()->user()->currentTeam()?->id === $team->id)
                        <p>Вы уже состоите в этой команде. <a href="{{ route('teams.show', $team) }}">Перейти к команде</a></p>
                    @else
                        <form method="POST" action="{{ route('invites.accept', $token) }}">
                            @csrf
                            <button class="btn" type="submit">Вступить в команду</button>
                        </form>
                    @endif
                @endguest
            </div>
        </div>
    </section>
</x-layout>
