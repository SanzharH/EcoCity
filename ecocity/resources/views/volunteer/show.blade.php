<x-layout title="Как стать волонтёром" description="Пять шагов, чтобы стать волонтёром EcoCity: подайте предварительную заявку, соберите команду и примите участие в экологическом мероприятии." public>
    <section class="page-hero">
        <div class="container">
            <h1>Как стать волонтёром</h1>
            <p class="lead">Присоединиться к сообществу EcoCity просто — достаточно пяти шагов.</p>
        </div>
    </section>

    <section class="section" aria-labelledby="steps-title">
        <div class="container split">
            <div>
                <h2 id="steps-title">Пять шагов к первому субботнику</h2>
                <ol class="steps">
                    <li><strong>Ознакомьтесь с деятельностью EcoCity</strong> — узнайте о <a href="{{ route('about') }}">наших направлениях и принципах</a>.</li>
                    <li><strong>Подайте предварительную заявку</strong> на вступление в сообщество волонтёров с помощью формы ниже@guest — или сразу <a href="{{ route('register') }}">зарегистрируйтесь на платформе</a>@endguest.</li>
                    <li><strong>Создайте команду или присоединитесь к существующей</strong> — с друзьями, коллегами или однокурсниками.</li>
                    <li><strong>Выберите подходящее мероприятие</strong> — в удобное время и в удобном районе.</li>
                    <li><strong>Примите участие в мероприятии в составе команды</strong> — инвентарь и инструктаж по безопасности мы обеспечим.</li>
                </ol>
            </div>
            <img class="split__media" src="{{ asset('images/volunteer.jpg') }}" alt="Волонтёр EcoCity в перчатках собирает мусор" width="600" height="400" loading="lazy">
        </div>
    </section>

    <section class="section section--mint" aria-labelledby="form-title">
        <div class="container container--narrow">
            <h2 id="form-title">Предварительная регистрация волонтёра</h2>

            @auth
                <div class="alert alert--info">
                    Вы уже участник сообщества EcoCity — заполнять заявку не нужно.
                    Найдите команду или создайте свою на странице <a href="{{ url('/teams') }}">«Команды»</a>.
                </div>
            @else
                <div class="form-card">
                    <form class="form" method="POST" action="{{ route('volunteer.store') }}">
                        @csrf
                        <p class="small muted">Поля, отмеченные звёздочкой (<span class="required">*</span>), обязательны.</p>

                        {{-- Поле-ловушка для ботов: скрыто от людей и вспомогательных технологий --}}
                        <div class="hp-field" aria-hidden="true">
                            <label for="f-website">Ваш сайт</label>
                            <input id="f-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                        </div>

                        <x-form.input name="full_name" label="Имя и фамилия" required autocomplete="name" hint="Например: Айгерим Садыкова" />

                        <x-form.input name="email" type="email" label="Электронная почта" required autocomplete="email" hint="name@example.com" />
                        @if ($errors->first('email') === __('messages.volunteer_user_exists'))
                            <p class="small"><a href="{{ route('login') }}">Перейти на страницу входа</a></p>
                        @endif

                        <x-form.input name="phone" type="tel" label="Номер телефона" required autocomplete="tel" hint="+7 (700) 000-00-00" />

                        @php($formatError = $errors->has('participation_format'))
                        <fieldset class="choice-group" @if ($formatError) aria-describedby="f-format-error" @endif>
                            <legend>Формат участия <span class="required" aria-hidden="true">*</span></legend>
                            <div class="choices-row">
                                @foreach ($formats as $value => $label)
                                    <label class="choice">
                                        <input type="radio" name="participation_format" value="{{ $value }}" required @checked(old('participation_format', 'individual') === $value)>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @if ($formatError)
                                <span class="field__error" id="f-format-error">{{ $errors->first('participation_format') }}</span>
                            @endif
                        </fieldset>

                        <x-form.input name="team_name" label="Название команды" maxlength="50" hint="Заполните, если участвуете в составе команды" />

                        <x-form.select name="direction_id" label="Предпочтительное направление" :options="$directions" placeholder="Выберите направление" required />

                        @php($timesError = $errors->first('preferred_times') ?: $errors->first('preferred_times.*'))
                        <fieldset class="choice-group" aria-describedby="f-times-hint{{ $timesError ? ' f-times-error' : '' }}">
                            <legend>Удобное время для участия <span class="required" aria-hidden="true">*</span></legend>
                            <span class="field__hint" id="f-times-hint">Выберите один или несколько вариантов</span>
                            <div class="choices-row">
                                @foreach ($times as $value => $label)
                                    <label class="choice">
                                        <input type="checkbox" name="preferred_times[]" value="{{ $value }}" @checked(in_array($value, (array) old('preferred_times', []), true))>
                                        {{ $label }}
                                    </label>
                                @endforeach
                            </div>
                            @if ($timesError)
                                <span class="field__error" id="f-times-error">{{ $timesError }}</span>
                            @endif
                        </fieldset>

                        <x-form.textarea name="comment" label="Комментарий" rows="4" maxlength="1000" hint="Необязательно, не более 1000 символов" />

                        @php($consentError = $errors->has('consent'))
                        <div class="field">
                            <label class="choice choice--plain">
                                <input type="checkbox" name="consent" value="1" required @checked(old('consent')) @if ($consentError) aria-invalid="true" aria-describedby="f-consent-error" @endif>
                                <span>Я согласен(на) на обработку персональных данных <span class="required" aria-hidden="true">*</span></span>
                            </label>
                            @if ($consentError)
                                <span class="field__error" id="f-consent-error">{{ $errors->first('consent') }}</span>
                            @endif
                        </div>

                        <div><button class="btn" type="submit">Отправить заявку</button></div>
                        <p class="small muted">Это предварительная заявка. После её рассмотрения координатор EcoCity свяжется с вами по электронной почте.</p>
                    </form>
                </div>
            @endauth
        </div>
    </section>
</x-layout>
