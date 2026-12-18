<x-mail-layout>
    <p>Здравствуйте, {{ $name }}!</p>
    <p>Мероприятие «{{ $eventTitle }}» ({{ $eventDate }}) отменено.</p>
    <p><strong>Причина:</strong></p>
    <p style="background:#fdecea;padding:12px 16px;border-radius:8px;white-space:pre-line;">{{ $reason }}</p>
    <p>Другие мероприятия: <a href="{{ url('/events') }}">{{ url('/events') }}</a>.</p>
    <p>С уважением,<br>Команда EcoCity</p>
</x-mail-layout>
