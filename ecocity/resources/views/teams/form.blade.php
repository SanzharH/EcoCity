<x-layout :title="$team ? 'Редактирование команды' : 'Новая команда'" description="Создание и редактирование волонтёрской команды EcoCity." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>{{ $team ? 'Редактирование команды «'.$team->name.'»' : 'Новая команда' }}</h1>
            @unless ($team)
                <p class="lead">Вы станете капитаном и первым участником команды. Пригласите остальных по ссылке или принимайте заявки.</p>
            @endunless

            <div class="form-card">
                <form class="form" method="POST" action="{{ $team ? route('teams.update', $team) : route('teams.store') }}">
                    @csrf
                    @if ($team) @method('PUT') @endif
                    <x-form.input name="name" label="Название команды" :value="$team?->name" required minlength="3" maxlength="50"
                        hint="От 3 до 50 символов; название должно быть уникальным" />
                    <x-form.textarea name="description" label="Описание" :value="$team?->description" rows="6" maxlength="2000"
                        hint="Необязательно, до 2000 символов" />
                    <div class="btn-row">
                        <button class="btn" type="submit">{{ $team ? 'Сохранить' : 'Создать команду' }}</button>
                        <a href="{{ $team ? route('teams.show', $team) : route('teams.index') }}">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout>
