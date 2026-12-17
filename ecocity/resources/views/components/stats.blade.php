<section class="section" aria-labelledby="stats-title">
    <div class="container">
        <h2 id="stats-title">{{ $heading }}</h2>
        <ul class="stats">
            <li class="stat">
                <span class="stat__value">{{ number_format($stats['volunteers'], 0, ',', ' ') }}</span>
                <span class="stat__label">{{ trans_choice('волонтёр в сообществе|волонтёра в сообществе|волонтёров в сообществе', $stats['volunteers']) }}</span>
            </li>
            <li class="stat">
                <span class="stat__value">{{ number_format($stats['teams'], 0, ',', ' ') }}</span>
                <span class="stat__label">{{ trans_choice('активная команда|активные команды|активных команд', $stats['teams']) }}</span>
            </li>
            <li class="stat">
                <span class="stat__value">{{ number_format($stats['completed_events'], 0, ',', ' ') }}</span>
                <span class="stat__label">{{ trans_choice('проведённое мероприятие|проведённых мероприятия|проведённых мероприятий', $stats['completed_events']) }}</span>
            </li>
            <li class="stat">
                <span class="stat__value">{{ number_format($stats['attended'], 0, ',', ' ') }}</span>
                <span class="stat__label">{{ trans_choice('волонтёр принял участие|волонтёра приняли участие|волонтёров приняли участие', $stats['attended']) }}</span>
            </li>
        </ul>
    </div>
</section>
