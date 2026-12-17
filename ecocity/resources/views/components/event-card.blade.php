{{-- Карточка мероприятия; $event загружен с direction и withOccupiedSeats() --}}
@props(['event', 'headingLevel' => 3])
@php
    $url = url('/events/'.$event->id);
    $free = $event->freeSeats();
@endphp
<article class="card">
    <img class="card__media" src="{{ $event->imageUrl() }}" alt="" loading="lazy" width="400" height="225">
    <div class="card__body">
        <p class="small"><span class="tag {{ $event->status->tagClass() }}">{{ $event->status->label() }}</span></p>
        <h{{ $headingLevel }} class="card__title"><a href="{{ $url }}">{{ $event->title }}</a></h{{ $headingLevel }}>
        <ul class="card__meta">
            <li><img src="{{ asset('icons/calendar.svg') }}" alt=""><span><span class="visually-hidden">Дата и время: </span>@datetime($event->starts_at)</span></li>
            <li><img src="{{ asset('icons/location.svg') }}" alt=""><span><span class="visually-hidden">Место: </span>{{ $event->address }}</span></li>
            <li><img src="{{ asset('icons/leaf.svg') }}" alt=""><span><span class="visually-hidden">Направление: </span>{{ $event->direction->name }}</span></li>
        </ul>
        <p>{{ \App\Support\Text::excerpt($event->description, 200) }}</p>
        {{ $slot }}
        <div class="card__footer">
            <span class="seats">Занято {{ $event->occupiedSeats() }}, свободно {{ $free }}</span>
            <a class="btn btn--small" href="{{ $url }}" aria-label="Подробнее: {{ $event->title }}">Подробнее</a>
        </div>
    </div>
</article>
