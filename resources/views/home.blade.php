<x-layout title="Copia do YouTube" stylesheet="css/home.css">
    <header class="header">
        <button class="menu-button" type="button" aria-label="Recolher menu" aria-expanded="true"
            aria-controls="side-menu" data-menu-toggle>
            <img src="{{ asset('images/menu.png') }}" alt="">
        </button>
        <a href="{{ route('home') }}" aria-label="Início do YouTube">
            <img src="{{ asset('images/youtube.png') }}" alt="YouTube" class="logo">
        </a>
        <form class="barra-pesquisa" action="https://www.youtube.com/results" method="get" role="search">
            <input type="search" name="search_query" placeholder="Pesquisar" aria-label="Pesquisar">
            <button type="submit" aria-label="Buscar no YouTube">
                <img src="https://cdn-icons-png.flaticon.com/512/622/622669.png" alt="">
            </button>
        </form>
        <img src="{{ asset('images/video.png') }}" alt="Criar vídeo" class="logo-video">
        <img src="{{ asset('images/bell.png') }}" alt="Notificações" class="logo-notificacao">
        <x-theme-toggle />
        <x-profile-avatar />
    </header>

    <x-side-menu drawer id="menu-drawer" />

    <div class="container">
        <x-side-menu id="side-menu" />

        <main aria-label="Vídeos recomendados">
            @foreach ($videos as $video)
                <x-video-card :video="$video" />
            @endforeach
        </main>
    </div>
</x-layout>
