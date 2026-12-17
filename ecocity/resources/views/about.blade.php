<x-layout title="О компании" description="EcoCity организует экологические мероприятия по уборке парков, скверов, улиц и берегов водоёмов, объединяет волонтёров в команды и озеленяет город." public>
    <section class="page-hero">
        <div class="container">
            <h1>О компании EcoCity</h1>
            <p class="lead">Чистый город начинается с тебя.</p>
        </div>
    </section>

    <section class="section" aria-labelledby="company-title">
        <div class="container split">
            <div>
                <h2 id="company-title">Кто мы</h2>
                <p>EcoCity — компания, которая организует экологические мероприятия по уборке городских территорий, парков, скверов и берегов рек и озёр. Мы набираем волонтёров, запускаем экоинициативы и помогаем волонтёрам объединяться в команды.</p>
                <p>Мы работаем вместе с городскими службами, школами, университетами и бизнесом. Каждое мероприятие готовим заранее: согласовываем территорию, обеспечиваем участников инвентарём и организуем вывоз собранных отходов.</p>
                <p><strong>Миссия:</strong> сделать заботу о городской среде привычкой каждого жителя.</p>
            </div>
            <img class="split__media" src="{{ asset('images/about-team.jpg') }}" alt="Волонтёры EcoCity после уборки парка" width="600" height="400" loading="lazy">
        </div>
    </section>

    <section class="section section--mint" aria-labelledby="principles-title">
        <div class="container">
            <h2 id="principles-title">Наши принципы</h2>
            <ul class="features">
                <li class="feature">
                    <img src="{{ asset('icons/hand-heart.svg') }}" alt="">
                    <h3>Открытость</h3>
                    <p>Участвовать в наших мероприятиях может любой человек от 14 лет.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/check.svg') }}" alt="">
                    <h3>Безопасность</h3>
                    <p>Каждое мероприятие начинается с инструктажа, все участники получают средства защиты.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/recycle.svg') }}" alt="">
                    <h3>Ответственность</h3>
                    <p>Мы сортируем собранные отходы и передаём их на переработку.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/team.svg') }}" alt="">
                    <h3>Командная работа</h3>
                    <p>Вместе мы добиваемся большего, чем поодиночке.</p>
                </li>
                <li class="feature">
                    <img src="{{ asset('icons/tree.svg') }}" alt="">
                    <h3>Уважение к природе</h3>
                    <p>Бережно относимся к растениям, животным и водоёмам.</p>
                </li>
            </ul>
        </div>
    </section>

    <section class="section" aria-labelledby="directions-title">
        <div class="container">
            <h2 id="directions-title">Направления деятельности</h2>
            <div class="grid grid--4">
                @foreach ($directions as $direction)
                    <article class="card">
                        <img class="card__media" src="{{ $direction->placeholderUrl() }}" alt="" loading="lazy" width="400" height="225">
                        <div class="card__body">
                            <h3 class="card__title">{{ $direction->name }}</h3>
                            <p>{{ $direction->description }}</p>
                            <div class="card__footer">
                                <span class="seats">{{ $direction->published_events_count }} {{ trans_choice('мероприятие|мероприятия|мероприятий', $direction->published_events_count) }}</span>
                                <a class="btn btn--small btn--outline" href="{{ url('/events').'?'.http_build_query(['direction' => $direction->id]) }}" aria-label="Мероприятия направления «{{ $direction->name }}»">Смотреть</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section section--mint" aria-labelledby="why-title">
        <div class="container split">
            <img class="split__media" src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёр собирает мусор на берегу реки" width="600" height="400" loading="lazy">
            <div>
                <h2 id="why-title">Почему волонтёрство важно</h2>
                <p>Волонтёры — сердце EcoCity. Городские службы не всегда успевают поддерживать порядок на каждой территории, а участие жителей помогает быстро решать проблемы загрязнения.</p>
                <p>Кроме того, человек, который однажды убирал мусор в парке, уже никогда не бросит его там сам — так волонтёрство меняет отношение людей к своему городу.</p>
                <p><strong>Планы на 2027 год:</strong> провести 200 мероприятий, очистить 30 км береговой линии и высадить 5 000 деревьев.</p>
            </div>
        </div>
    </section>

    <x-stats heading="Наш вклад в город" />
</x-layout>
