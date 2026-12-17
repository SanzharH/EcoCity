<x-mail-layout>
    <p>Здравствуйте, {{ $name }}!</p>
    <p>К сожалению, ваша заявка волонтёра №{{ $applicationId }} отклонена.</p>
    <p><strong>Причина:</strong></p>
    <p style="background:#fdecea;padding:12px 16px;border-radius:8px;white-space:pre-line;">{{ $reason }}</p>
    <p>Вы можете зарегистрироваться на платформе самостоятельно: <a href="{{ url('/register') }}">{{ url('/register') }}</a>.</p>
    <p>С уважением,<br>Команда EcoCity</p>
</x-mail-layout>
