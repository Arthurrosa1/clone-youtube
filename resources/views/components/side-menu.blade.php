@props(['id' => 'side-menu', 'drawer' => false])

@php
    $items = [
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
            @foreach ($items as $item)
                <div class="logo-nav">
                    <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                    <p>{{ $item['label'] }}</p>
                </div>
            @endforeach
        </nav>
        </div>
    </dialog>
@else
    <nav class="side-menu" id="{{ $id }}" aria-label="Menu principal" data-menu-inline>
        @foreach ($items as $item)
            <div class="logo-nav">
                <img src="{{ asset('images/'.$item['icon']) }}" alt="" class="logo-home">
                <p>{{ $item['label'] }}</p>
            </div>
        @endforeach
    </nav>
@endif
