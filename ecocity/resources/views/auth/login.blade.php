<x-layout title="Вход" description="Вход в личный кабинет EcoCity для волонтёров, капитанов команд и администраторов." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>Вход</h1>
            <p class="lead">Войдите, чтобы управлять командой и регистрироваться на мероприятия.</p>

            <div class="form-card">
                <form class="form" method="POST" action="{{ route('login.store') }}">
                    @csrf
                    <x-form.input name="email" type="email" label="Электронная почта" required autocomplete="username" autofocus />
                    <x-form.input name="password" type="password" label="Пароль" required autocomplete="current-password" />
                    <label class="choice choice--plain">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        Запомнить меня
                    </label>
                    <div class="btn-row">
                        <button class="btn" type="submit">Войти</button>
                        <a href="{{ route('register') }}">Нет учётной записи? Зарегистрироваться</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout>
