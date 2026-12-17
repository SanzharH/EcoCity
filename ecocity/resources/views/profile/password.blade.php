<x-layout title="Смена пароля" description="Смена пароля учётной записи EcoCity." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>Смена пароля</h1>

            @if (auth()->user()->must_change_password)
                <div class="alert alert--warning">
                    Вы вошли с временным паролем из письма. Чтобы продолжить работу с платформой, задайте собственный пароль.
                </div>
            @endif

            <div class="form-card">
                <form class="form" method="POST" action="{{ route('profile.password.update') }}">
                    @csrf
                    @method('PUT')
                    <x-form.input name="current_password" type="password" label="Текущий пароль" required autocomplete="current-password" />
                    <x-form.input name="password" type="password" label="Новый пароль" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
                    <x-form.input name="password_confirmation" type="password" label="Повторите новый пароль" required autocomplete="new-password" />
                    <p class="small muted">После смены пароля все другие сеансы входа будут завершены.</p>
                    <div class="btn-row">
                        <button class="btn" type="submit">Сменить пароль</button>
                        @unless (auth()->user()->must_change_password)
                            <a href="{{ route('profile.show') }}">Отмена</a>
                        @endunless
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout>
