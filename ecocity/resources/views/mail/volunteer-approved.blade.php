<x-mail-layout>
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Ваша заявка волонтёра одобрена — добро пожаловать в сообщество EcoCity!</p>
    <p>Для входа на платформу используйте данные:</p>
    <p style="background:#eaf6ec;padding:12px 16px;border-radius:8px;">
        Адрес для входа: <a href="{{ url('/login') }}">{{ url('/login') }}</a><br>
        Email: <strong>{{ $email }}</strong><br>
        Временный пароль: <strong style="font-family:monospace;font-size:18px;">{{ $temporaryPassword }}</strong>
    </p>
    <p>При первом входе система попросит сменить временный пароль на собственный.</p>
    <p>До встречи на субботнике!<br>Команда EcoCity</p>
</x-mail-layout>
