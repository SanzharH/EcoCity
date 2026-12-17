<x-layout title="Заявки волонтёров" description="Рассмотрение предварительных заявок волонтёров EcoCity." noindex>
    <section class="page">
        <div class="container">
            <h1>Заявки волонтёров</h1>

            <form class="filters" method="GET" action="{{ route('applications.index') }}" role="search" aria-label="Фильтры заявок">
                <x-form.select name="status" label="Статус" :value="$status"
                    :options="['pending' => 'На рассмотрении', 'approved' => 'Одобрена', 'rejected' => 'Отклонена', 'all' => 'Все заявки']" />
                <x-form.input name="q" type="search" label="Поиск по имени или email" :value="$search" />
                <div class="filters__actions">
                    <button class="btn" type="submit">Применить</button>
                    <a class="btn btn--outline" href="{{ route('applications.index') }}">Сбросить</a>
                </div>
            </form>

            @if ($applications->isEmpty())
                <p class="empty">Заявок по заданным условиям нет.</p>
            @else
                <div class="table-wrap">
                    <table class="table">
                        <caption class="visually-hidden">Заявки волонтёров, старые — первыми</caption>
                        <thead>
                            <tr>
                                <th scope="col">№</th>
                                <th scope="col">Имя и фамилия</th>
                                <th scope="col">Email</th>
                                <th scope="col">Формат участия</th>
                                <th scope="col">Направление</th>
                                <th scope="col">Подана</th>
                                <th scope="col">Статус</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($applications as $application)
                                <tr>
                                    <td>{{ $application->id }}</td>
                                    <td><a href="{{ route('applications.show', $application) }}">{{ $application->full_name }}</a></td>
                                    <td>{{ $application->email }}</td>
                                    <td>
                                        {{ $application->participation_format->label() }}
                                        @if ($application->team_name)
                                            <br><span class="small muted">«{{ $application->team_name }}»</span>
                                        @endif
                                    </td>
                                    <td>{{ $application->direction->name }}</td>
                                    <td class="nowrap">@datetime($application->created_at)</td>
                                    <td><span class="tag {{ $application->status->tagClass() }}">{{ $application->status->label() }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{ $applications->links() }}
            @endif
        </div>
    </section>
</x-layout>
