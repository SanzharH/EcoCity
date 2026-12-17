<x-layout title="EcoCity" description="EcoCity объединяет жителей, которые хотят видеть город чистым и зелёным: уборка парков, скверов и берегов водоёмов в составе волонтёрских команд." public>
    <section class="hero">
        <div class="container hero__inner">
            <h1>Сделаем наш город чище вместе</h1>
            <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборке парков, скверов и берегов водоёмов — каждый час вашего времени делает городскую среду лучше.</p>
            <div class="hero__actions">
                <a class="btn btn--accent" href="{{ $heroAction['url'] }}">{{ $heroAction['label'] }}</a>
                <a class="btn btn--outline" href="{{ url('/events') }}">Смотреть мероприятия</a>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="mission-title">
        <div class="container split">
            <div>
                <h2 id="mission-title">Наша миссия</h2>
                <p class="lead">Мы создаём сообщество людей, которым небезразличен их город. Наша миссия — сделать заботу об экологии повседневной привычкой каждого жителя, а участие в экоинициативах — простым и доступным.</p>
                <h3>Цели компании</h3>
                <ul class="check-list">
                    <li>Регулярно очищать от мусора парки, скверы, улицы и берега водоёмов.</li>
                    <li>Вовлекать в экологические инициативы жителей всех возрастов.</li>
                    <li>Увеличивать количество зелёных насаждений в городе.</li>
                    <li>Формировать культуру раздельного сбора отходов.</li>
                </ul>
            </div>
            <img class="split__media" src="{{ asset('images/about-team.jpg') }}" alt="Команда волонтёров EcoCity с мешками собранного мусора в парке" width="600" height="400" loading="lazy">
        </div>
    </section>

    <section class="section section--mint" aria-labelledby="benefits-title">
        <div class="container">
            <h2 id="benefits-title">Почему стоит присоединиться</h2>
            <ul class="features">
                <li class="feature">
                    <img src="{{ asset('icons/check.svg') }}" alt="">
                    <h3>Реальный результат</h3>
                    <p>Уже после первого субботника вы увидите, как меняется любимое место в городе.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/team.svg') }}" alt="">
                    <h3>Новые друзья</h3>
                    <p>Работайте в команде единомышленников и знакомьтесь с людьми, близкими вам по духу.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/clock.svg') }}" alt="">
                    <h3>Гибкий график</h3>
                    <p>Выбирайте мероприятия в будни или выходные, утром или вечером.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/heart.svg') }}" alt="">
                    <h3>Опыт и сертификаты</h3>
                    <p>Получайте сертификат волонтёра и подтверждённые волонтёрские часы.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/trash-bag.svg') }}" alt="">
                    <h3>Всё необходимое на месте</h3>
                    <p>Перчатки, мешки, инвентарь и инструктаж по безопасности мы выдаём на площадке.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/sprout.svg') }}" alt="">
                    <h3>Забота о будущем</h3>
                    <p>Вы делаете город лучше для себя, своих близких и будущих поколений.</p>
                </li>
            </ul>
        </div>
    </section>

    <section class="section" aria-labelledby="upcoming-title">
        <div class="container">
            <div class="section__head">
                <div>
                    <h2 id="upcoming-title">Ближайшие мероприятия</h2>
                    <p class="muted">Выберите мероприятие и примите участие вместе с командой EcoCity.</p>
                </div>
                <a class="btn btn--outline" href="{{ url('/events') }}">Все мероприятия</a>
            </div>

            @if ($events->isEmpty())
                <p class="empty">Ближайших мероприятий пока нет — загляните позже или посмотрите <a href="{{ url('/events') }}">все мероприятия</a>.</p>
            @else
                <div class="grid grid--3">
                    @foreach ($events as $event)
                        <x-event-card :event="$event" />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <x-stats />

    @guest
        <section class="section" aria-labelledby="cta-title">
            <div class="container">
                <div class="cta">
                    <h2 id="cta-title">Готовы изменить свой город к лучшему?</h2>
                    <p>Заполните короткую заявку, создайте команду или присоединитесь к существующей — и уже в эти выходные выходите на свой первый субботник.</p>
                    <div><a class="btn btn--accent" href="{{ url('/volunteer') }}">Подать заявку</a></div>
                </div>
            </div>
        </section>
    @endguest
</x-layout>
