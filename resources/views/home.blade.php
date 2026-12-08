@php
    $menu = [
        ['icon' => 'home.png', 'label' => 'Início'],
        ['icon' => 'compass.png', 'label' => 'Explorar'],
        ['icon' => 'youtube1.png', 'label' => 'Inscrições'],
        ['icon' => 'disc.png', 'label' => 'YouTube Music'],
        ['icon' => 'thumb-up.png', 'label' => 'Vídeos que gostei'],
        ['icon' => 'clock.png', 'label' => 'Assistir mais tarde'],
        ['icon' => 'down.png', 'label' => 'Download'],
        ['icon' => 'film.png', 'label' => 'Filmes'],
        ['icon' => 'book.png', 'label' => 'Aprender'],
        ['icon' => 'award.png', 'label' => 'Esportes'],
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
            @foreach ($menu as $item)
                <div class="logo-nav">
                    <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                    <p>{{ $item['label'] }}</p>
                </div>
            @endforeach
        </nav>

        <main aria-label="Vídeos recomendados">
            @foreach ($videos as $video)
                {{-- As primeiras ficam acima da dobra: carregam já, e a primeira é candidata a LCP. --}}
                <x-video-card :video="$video" :eager="$loop->index < 4" :priority="$loop->first" />
            @endforeach
        </main>
    </div>
</x-layout>
