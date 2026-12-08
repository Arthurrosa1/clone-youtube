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
    <x-site-header />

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
