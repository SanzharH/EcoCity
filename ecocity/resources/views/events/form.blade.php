@php
    use App\Enums\EventStatus;
    use App\Support\Dates;
    // В статусах «Регистрация закрыта», «Завершено», «Отменено» дата, время и лимит не меняются
    $locked = $event && in_array($event->status, [EventStatus::RegistrationClosed, EventStatus::Completed, EventStatus::Cancelled], true);
    $lockHint = $locked ? 'Нельзя изменить в статусе «'.$event->status->label().'»' : null;
@endphp
<x-layout :title="$event ? 'Редактирование мероприятия' : 'Новое мероприятие'" description="Создание и редактирование мероприятия EcoCity." noindex>
    <section class="page">
        <div class="container container--narrow">
            <h1>{{ $event ? 'Редактирование: '.$event->title : 'Новое мероприятие' }}</h1>
            @if ($event)
                <p class="muted">Статус: <span class="tag {{ $event->status->tagClass() }}">{{ $event->status->label() }}</span>. Статус меняется на странице мероприятия.</p>
            @else
                <p class="lead">Мероприятие создаётся в статусе «Черновик» — его видит только администратор.</p>
            @endif

            <div class="form-card">
                <form class="form" method="POST" enctype="multipart/form-data"
                      action="{{ $event ? route('events.update', $event) : route('events.store') }}">
                    @csrf
                    @if ($event)
                        @method('PUT')
                        {{-- Версия записи на момент открытия формы (оптимистическая блокировка) --}}
                        <input type="hidden" name="version" value="{{ $event->version }}">
                    @endif

                    <x-form.input name="title" label="Название" :value="$event?->title" required minlength="5" maxlength="150" />
                    <x-form.select name="direction_id" label="Направление деятельности" :options="$directions"
                        :value="$event?->direction_id" required placeholder="Выберите направление" />
                    <x-form.textarea name="description" label="Описание" :value="$event?->description" rows="8"
                        required minlength="50" maxlength="10000" hint="От 50 до 10 000 символов" />

                    <div class="form-grid">
                        <x-form.input name="starts_at" type="datetime-local" label="Начало" :value="Dates::toInput($event?->starts_at)"
                            required :hint="$lockHint" :readonly="$locked" />
                        <x-form.input name="ends_at" type="datetime-local" label="Окончание" :value="Dates::toInput($event?->ends_at)"
                            required :hint="$lockHint ?? 'Не более 12 часов после начала'" :readonly="$locked" />
                    </div>

                    <x-form.input name="address" label="Адрес места проведения" :value="$event?->address" required maxlength="255" />
                    <x-form.input name="max_participants" type="number" label="Максимальное количество участников"
                        :value="$event?->max_participants" required min="{{ config('ecocity.min_team_size') }}" max="1000"
                        :hint="$lockHint ?? 'От '.config('ecocity.min_team_size').' до 1000 человек'" :readonly="$locked" />

                    <div class="form-grid">
                        <x-form.input name="registration_starts_at" type="datetime-local" label="Начало регистрации"
                            :value="Dates::toInput($event?->registration_starts_at)" required />
                        <x-form.input name="registration_ends_at" type="datetime-local" label="Окончание регистрации"
                            :value="Dates::toInput($event?->registration_ends_at)" required hint="Не позже начала мероприятия" />
                    </div>
                    <p class="small muted">Время указывается по Астане ({{ config('ecocity.display_timezone') }}).</p>

                    @if ($event)
                        <figure>
                            <img src="{{ $event->imageUrl() }}" alt="Текущее изображение" width="400" height="225">
                            <figcaption class="small muted">{{ $event->image ? 'Текущее изображение' : 'Изображение не загружено — показывается заглушка направления' }}</figcaption>
                        </figure>
                    @endif
                    <x-form.input name="image" type="file" label="Изображение" accept="image/jpeg,image/png,image/webp"
                        hint="JPEG, PNG или WebP, до 2 МБ, не меньше 800×450 px. Будет обрезано до 16:9." />
                    @if ($event?->image)
                        <label class="choice choice--plain">
                            <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                            Удалить изображение
                        </label>
                    @endif

                    <div class="btn-row">
                        <button class="btn" type="submit">{{ $event ? 'Сохранить' : 'Создать мероприятие' }}</button>
                        <a href="{{ $event ? route('events.show', $event) : route('events.index') }}">Отмена</a>
                    </div>
                </form>
            </div>
        </div>
    </section>
</x-layout>
