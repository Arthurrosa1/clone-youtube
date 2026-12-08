@props(['id' => 'side-menu', 'drawer' => false])

@php
    $categoria = request()->query('categoria');
    $naHome = request()->routeIs('home');

    $items = [
        ['icon' => 'home.png', 'label' => 'Início', 'href' => route('home'), 'current' => $naHome && $categoria === null],
        ['icon' => 'compass.png', 'label' => 'Explorar', 'href' => '#'],
        ['icon' => 'youtube1.png', 'label' => 'Inscrições', 'href' => '#'],
        ['icon' => 'disc.png', 'label' => 'YouTube Music', 'href' => '#'],
        ['icon' => 'thumb-up.png', 'label' => 'Vídeos que gostei', 'href' => '#'],
        ['icon' => 'clock.png', 'label' => 'Assistir mais tarde', 'href' => '#'],
        ['icon' => 'down.png', 'label' => 'Download', 'href' => '#'],
        ['icon' => 'film.png', 'label' => 'Filmes', 'href' => '#'],
        ['icon' => 'book.png', 'label' => 'Aprender', 'href' => '#'],
        ['icon' => 'award.png', 'label' => 'Esportes', 'href' => route('home', ['categoria' => 'nba']), 'current' => $naHome && $categoria === 'nba'],
    ];
@endphp

@if ($drawer)
    {{-- Gaveta sobreposta: <dialog> modal cuida do foco preso e do Esc. --}}
    <dialog class="menu-drawer" id="{{ $id }}" aria-label="Menu principal" data-menu-drawer>
        <div class="menu-drawer-panel">
        <div class="menu-drawer-header">
            <button class="icon-button menu-drawer-close" type="button" aria-label="Fechar menu" data-menu-close>
                <img src="{{ asset('images/menu.png') }}" alt="">
            </button>
            <img src="{{ asset('images/youtube.png') }}" alt="YouTube" class="logo">
        </div>
        <nav class="side-menu" aria-label="Menu principal">
            <ul class="nav-list">
                @foreach ($items as $item)
                    <li>
                        <a class="logo-nav" href="{{ $item['href'] }}" @if ($item['current'] ?? false) aria-current="page" @endif>
                            <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
        </div>
    </dialog>
@else
    <nav class="side-menu" id="{{ $id }}" aria-label="Menu principal" data-menu-inline>
        <ul class="nav-list">
            @foreach ($items as $item)
                <li>
                    <a class="logo-nav" href="{{ $item['href'] }}" @if ($item['current'] ?? false) aria-current="page" @endif>
                        <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                        <span>{{ $item['label'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>
@endif
