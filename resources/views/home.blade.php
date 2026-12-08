@php
    $noInicio = request()->routeIs('home') && ! request()->has('categoria');

    $menu = [
        ['icon' => 'home.png', 'label' => 'Início', 'href' => route('home'), 'current' => $noInicio],
        ['icon' => 'compass.png', 'label' => 'Explorar', 'href' => '#'],
        ['icon' => 'youtube1.png', 'label' => 'Inscrições', 'href' => '#'],
        ['icon' => 'disc.png', 'label' => 'YouTube Music', 'href' => '#'],
        ['icon' => 'thumb-up.png', 'label' => 'Vídeos que gostei', 'href' => '#'],
        ['icon' => 'clock.png', 'label' => 'Assistir mais tarde', 'href' => '#'],
        ['icon' => 'down.png', 'label' => 'Download', 'href' => '#'],
        ['icon' => 'film.png', 'label' => 'Filmes', 'href' => '#'],
        ['icon' => 'book.png', 'label' => 'Aprender', 'href' => '#'],
        ['icon' => 'award.png', 'label' => 'Esportes', 'href' => route('home', ['categoria' => 'nba'])],
    ];
@endphp

<x-layout title="Copia do YouTube" stylesheet="css/home.css">
    <header class="header">
        <img src="{{ asset('images/menu.png') }}" alt="Menu" class="logo-menu">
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

    <div class="container">
        <nav aria-label="Menu principal">
            <ul class="nav-list">
                @foreach ($menu as $item)
                    <li>
                        <a class="logo-nav" href="{{ $item['href'] }}" @if ($item['current'] ?? false) aria-current="page" @endif>
                            <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <main id="conteudo" tabindex="-1" aria-labelledby="titulo-pagina">
            <h1 id="titulo-pagina" class="sr-only">Vídeos recomendados</h1>

            @foreach ($videos as $video)
                <x-video-card :video="$video" />
            @endforeach
        </main>
    </div>
</x-layout>
