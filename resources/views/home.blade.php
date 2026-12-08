@php
    $isFiltered = $query !== '' || $category !== null;
    $resultLabel = $resultCount === 1 ? '1 vídeo encontrado' : $resultCount.' vídeos encontrados';
@endphp

<x-layout :title="$query !== '' ? $query.' – YouTube' : 'Copia do YouTube'" stylesheet="css/home.css">
    <x-site-header inline-menu :search-value="$query" :category="$category" />

    <x-side-menu drawer id="menu-drawer" />

    <div class="container">
        <x-side-menu id="side-menu" />

        <main id="conteudo" tabindex="-1" aria-labelledby="titulo-pagina">
            <h1 id="titulo-pagina" class="sr-only">Vídeos recomendados</h1>

            <x-filter-chips :categories="$categories" :active="$category" :query="$query" />

            <p class="search-status @unless ($isFiltered) visually-hidden @endunless" role="status"
                data-search-status>{{ $isFiltered ? $resultLabel : '' }}</p>

            <div class="video-grid">
                @foreach ($videos as $video)
                    {{-- As primeiras ficam acima da dobra: carregam já, e a primeira é candidata a LCP. --}}
                    <x-video-card :video="$video" :hidden="! in_array($video->id, $visibleIds, true)"
                        :eager="$loop->index < 4" :priority="$loop->first" />
                @endforeach
            </div>

            <div class="search-empty" data-search-empty @if ($resultCount > 0) hidden @endif>
                <p data-search-empty-message>{{ $query !== '' ? 'Nenhum vídeo encontrado para “'.$query.'”.' : 'Nenhum vídeo encontrado.' }}</p>
                <div class="search-empty-actions">
                    <a href="{{ route('home') }}" class="chip" data-search-clear>Limpar filtros</a>
                    <a href="https://www.youtube.com/results?search_query={{ urlencode($query) }}"
                        class="youtube-search-link" target="_blank" rel="noopener noreferrer"
                        data-youtube-search @if ($query === '') hidden @endif>
                        Pesquisar “<span data-search-term>{{ $query }}</span>” no YouTube<x-new-tab-hint />
                    </a>
                </div>
            </div>
        </main>
    </div>

    @push('scripts')
        <script src="{{ asset('js/search.js') }}" defer></script>
    @endpush
</x-layout>
