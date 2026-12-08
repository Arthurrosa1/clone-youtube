<x-layout title="Copia do YouTube" stylesheet="css/home.css">
    <x-site-header inline-menu />

    <x-side-menu drawer id="menu-drawer" />

    <div class="container">
        <x-side-menu id="side-menu" />

        <main aria-label="Vídeos recomendados">
            @foreach ($videos as $video)
                {{-- As primeiras ficam acima da dobra: carregam já, e a primeira é candidata a LCP. --}}
                <x-video-card :video="$video" :eager="$loop->index < 4" :priority="$loop->first" />
            @endforeach
        </main>
    </div>
</x-layout>
