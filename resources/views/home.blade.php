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

@php
    $isFiltered = $query !== '' || $category !== null;
    $resultLabel = $resultCount === 1 ? '1 vídeo encontrado' : $resultCount.' vídeos encontrados';
@endphp

<x-layout :title="$query !== '' ? $query.' – YouTube' : 'Copia do YouTube'" stylesheet="css/home.css">
    <header class="header">
        <img src="{{ asset('images/menu.png') }}" alt="Menu" class="logo-menu">
        <a href="{{ route('home') }}" aria-label="Início do YouTube">
            <img src="{{ asset('images/youtube.png') }}" alt="YouTube" class="logo">
        </a>
        <form class="barra-pesquisa" action="{{ route('home') }}" method="get" role="search" data-video-search>
            <input type="search" name="q" value="{{ $query }}" maxlength="100" placeholder="Pesquisar"
                aria-label="Pesquisar vídeos" autocomplete="off">
            @if ($category)
                <input type="hidden" name="categoria" value="{{ $category->value }}">
            @endif
            <button type="submit" aria-label="Pesquisar">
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
            <x-filter-chips :categories="$categories" :active="$category" :query="$query" />

            <p class="search-status @unless ($isFiltered) visually-hidden @endunless" role="status"
                data-search-status>{{ $isFiltered ? $resultLabel : '' }}</p>

            <div class="video-grid">
                @foreach ($videos as $video)
                    <x-video-card :video="$video" :hidden="! in_array($video->id, $visibleIds, true)" />
                @endforeach
            </div>

            <div class="search-empty" data-search-empty @if ($resultCount > 0) hidden @endif>
                <p data-search-empty-message>{{ $query !== '' ? 'Nenhum vídeo encontrado para “'.$query.'”.' : 'Nenhum vídeo encontrado.' }}</p>
                <div class="search-empty-actions">
                    <a href="{{ route('home') }}" class="chip" data-search-clear>Limpar filtros</a>
                    <a href="https://www.youtube.com/results?search_query={{ urlencode($query) }}"
                        class="youtube-search-link" target="_blank" rel="noopener noreferrer"
                        data-youtube-search @if ($query === '') hidden @endif>
                        Pesquisar “<span data-search-term>{{ $query }}</span>” no YouTube
                    </a>
                </div>
            </div>
        </main>
    </div>

    @push('scripts')
        <script src="{{ asset('js/search.js') }}" defer></script>
    @endpush
</x-layout>
