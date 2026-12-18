<x-layout title="Уведомления" description="Уведомления EcoCity." noindex>
    <section class="page">
        <div class="container container--narrow">
            <div class="section__head">
                <h1>Уведомления</h1>
                @if (auth()->user()->unreadNotifications()->exists())
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="btn btn--outline btn--small" type="submit">Отметить все прочитанными</button>
                    </form>
                @endif
            </div>

            @forelse ($notifications as $notification)
                <div class="panel">
                    <p class="small muted">
                        @datetime($notification->created_at)
                        @if ($notification->read_at === null) <span class="tag tag--open">Новое</span> @endif
                    </p>
                    <p>{{ $notification->data['message'] ?? '' }}</p>
                    <div class="btn-row">
                        @if (! empty($notification->data['url']))
                            <a href="{{ $notification->data['url'] }}">Подробнее</a>
                        @endif
                        @if ($notification->read_at === null)
                            <form class="inline-form" method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button class="btn btn--outline btn--small" type="submit">Прочитано</button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <p class="empty">Уведомлений пока нет.</p>
            @endforelse

            {{ $notifications->links() }}
        </div>
    </section>
</x-layout>
