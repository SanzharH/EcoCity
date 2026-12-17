<x-layout :title="'Заявка №'.$application->id" description="Карточка заявки волонтёра." noindex>
    <section class="page">
        <div class="container">
            <p><a href="{{ route('applications.index') }}">← Ко всем заявкам</a></p>
            <h1>Заявка №{{ $application->id }}: {{ $application->full_name }}</h1>

            <div class="grid grid--2">
                <div class="panel">
                    <h2>Данные заявки</h2>
                    <dl class="dl">
                        <dt>Статус</dt>
                        <dd><span class="tag {{ $application->status->tagClass() }}">{{ $application->status->label() }}</span></dd>
                        <dt>Имя и фамилия</dt><dd>{{ $application->full_name }}</dd>
                        <dt>Email</dt><dd>{{ $application->email }}</dd>
                        <dt>Телефон</dt><dd>{{ \App\Support\Phone::format($application->phone) }}</dd>
                        <dt>Формат участия</dt><dd>{{ $application->participation_format->label() }}</dd>
                        @if ($application->team_name)
                            <dt>Название команды</dt><dd>{{ $application->team_name }}</dd>
                        @endif
                        <dt>Направление</dt><dd>{{ $application->direction->name }}</dd>
                        <dt>Удобное время</dt><dd>{{ implode(', ', $application->preferredTimes()) }}</dd>
                        <dt>Комментарий</dt><dd class="text-pre">{{ $application->comment ?: '—' }}</dd>
                        <dt>Согласие на обработку данных</dt><dd>@datetime($application->consented_at)</dd>
                        <dt>Подана</dt><dd>@datetime($application->created_at)</dd>
                    </dl>
                </div>

                <div class="panel">
                    @if ($application->status === \App\Enums\VolunteerApplicationStatus::Pending)
                        <h2>Рассмотрение</h2>
                        <form method="POST" action="{{ route('applications.approve', $application) }}">
                            @csrf
                            <p>При одобрении будет создан пользователь с временным паролем из {{ config('ecocity.temporary_password_length') }} символов; пароль придёт заявителю на email.
                                @if ($application->team_name) Если активная команда «{{ $application->team_name }}» существует, от имени пользователя будет подана заявка на вступление. @endif
                            </p>
                            <button class="btn" type="submit">Одобрить заявку</button>
                        </form>

                        <hr class="divider">

                        <form class="form" method="POST" action="{{ route('applications.reject', $application) }}">
                            @csrf
                            <x-form.textarea name="reason" label="Причина отклонения" rows="4" required minlength="10" maxlength="1000"
                                hint="Не менее 10 символов. Причина будет отправлена заявителю по email." />
                            <div><button class="btn btn--danger" type="submit">Отклонить заявку</button></div>
                        </form>
                    @else
                        <h2>Результат рассмотрения</h2>
                        <dl class="dl">
                            <dt>Рассмотрел</dt><dd>{{ $application->reviewer?->name ?? '—' }}</dd>
                            <dt>Дата</dt><dd>@datetime($application->reviewed_at)</dd>
                            @if ($application->reject_reason)
                                <dt>Причина отклонения</dt><dd class="text-pre">{{ $application->reject_reason }}</dd>
                            @endif
                            @if ($application->user)
                                <dt>Учётная запись</dt><dd>{{ $application->user->name }} ({{ $application->user->email }})</dd>
                            @endif
                        </dl>
                    @endif
                </div>
            </div>
        </div>
    </section>
</x-layout>
