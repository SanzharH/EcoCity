<x-layout title="EcoCity" description="EcoCity объединяет неравнодушных жителей: уборка парков, скверов и берегов водоёмов в составе волонтёрских команд." public>
    <section class="hero">
        <div class="container hero__inner">
            <h1>Сделаем наш город чище вместе</h1>
            <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборке парков, скверов и берегов водоёмов — каждый час вашего времени делает городскую среду лучше.</p>
            <div class="hero__actions">
                @if (Route::has('register'))
                @guest
                    <a class="btn btn--accent" href="{{ route('register') }}">Стать волонтёром</a>
                @endguest
                @auth
                    <a class="btn btn--accent" href="{{ route('profile.show') }}">Мой профиль</a>
                @endauth
                @endif
            </div>
        </div>
    </section>
</x-layout>
