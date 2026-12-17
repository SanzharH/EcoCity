<x-layout title="Регистрация" description="Создайте учётную запись EcoCity, чтобы вступить в команду волонтёров и участвовать в экологических мероприятиях." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>Регистрация</h1>
            <p class="lead">Создайте учётную запись, чтобы вступить в команду или собрать свою и участвовать в экологических мероприятиях.</p>

            <div class="form-card">
                <form class="form" method="POST" action="{{ route('register.store') }}">
                    @csrf
                    <x-form.input name="name" label="Имя и фамилия" required autocomplete="name" hint="Например: Айгерим Садыкова" />
                    <x-form.input name="email" type="email" label="Электронная почта" required autocomplete="email" hint="name@example.com" />
                    <x-form.input name="phone" type="tel" label="Номер телефона" required autocomplete="tel" hint="+7 (700) 000-00-00 — можно в любом привычном формате" />
                    <x-form.input name="password" type="password" label="Пароль" required autocomplete="new-password" hint="Не менее 8 символов, минимум одна буква и одна цифра" />
                    <x-form.input name="password_confirmation" type="password" label="Подтверждение пароля" required autocomplete="new-password" />
                    <p class="small muted">Поля, отмеченные звёздочкой (<span class="required">*</span>), обязательны.</p>
                    <div class="btn-row">
                        <button class="btn" type="submit">Зарегистрироваться</button>
                        <a href="{{ route('login') }}">Уже есть учётная запись? Войти</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout>
