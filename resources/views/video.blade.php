@php($video = $featured->video)

<x-layout title="NBA em Quadra - YouTube" stylesheet="css/video.css">
    <header class="header">
        <div class="header-left">
            <button class="icon-button menu-button" type="button" aria-label="Abrir menu">
                <img src="{{ asset('images/menu.png') }}" alt="">
            </button>
            <a class="brand" href="{{ route('home') }}" aria-label="YouTube">
                <img src="{{ asset('images/youtube.png') }}" alt="YouTube" class="logo">
            </a>
        </div>

        <form class="barra-pesquisa" action="https://www.youtube.com/results" method="get" role="search">
            <input type="search" name="search_query" placeholder="Pesquisar" aria-label="Pesquisar">
            <button class="search-button" type="submit" aria-label="Pesquisar no YouTube">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <circle cx="10.8" cy="10.8" r="6.3"></circle>
                    <path d="m15.5 15.5 4.2 4.2"></path>
                </svg>
            </button>
        </form>

        <div class="header-actions">
            <button class="icon-button header-action" type="button" aria-label="Criar">
                <img src="{{ asset('images/video.png') }}" alt="">
            </button>
            <button class="icon-button header-action" type="button" aria-label="Notificações">
                <img src="{{ asset('images/bell.png') }}" alt="">
            </button>
            <x-theme-toggle class="icon-button" />
            <x-profile-avatar />
        </div>
    </header>

    <div class="container">
        <main class="video-principal">
            <div class="player" data-player>
                <iframe
                    src="{{ $video->embedUrl() }}"
                    title="{{ $video->title }}"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                    referrerpolicy="strict-origin-when-cross-origin"
                    allowfullscreen></iframe>
                {{-- Mostrado por media.js se o player não carregar a tempo. --}}
                <a class="player-fallback" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer" hidden>
                    <x-thumbnail :video="$video" class="player-fallback-img" />
                    <span class="player-fallback-label">Assistir no YouTube</span>
                </a>
            </div>

            <h1>{{ $video->title }}</h1>

            <section class="canal" aria-label="Informações do canal e ações do vídeo">
                <div class="channel-info">
                    <img src="{{ asset($featured->channelLogo) }}" alt="" class="logo-canal">
                    <div class="descricao-canal">
                        <h2>{{ $video->channel->name }}</h2>
                        <p>{{ $featured->subscribers }}</p>
                    </div>
                    <button class="botao-inscrever" type="button">Inscrever-se</button>
                </div>

                <div class="video-actions">
                    <button class="action-button like-button" type="button" aria-label="Gostei">
                        <img src="{{ asset('images/thumb-up.png') }}" alt="">
                        <span>{{ $featured->likes }}</span>
                        <span class="action-divider" aria-hidden="true"></span>
                        <img src="{{ asset('images/thumb-down.png') }}" alt="" class="dislike-icon">
                    </button>
                    <button class="action-button" type="button">
                        <img src="{{ asset('images/share.png') }}" alt="">
                        <span>Compartilhar</span>
                    </button>
                    <button class="action-button download-button" type="button">
                        <img src="{{ asset('images/down.png') }}" alt="">
                        <span>Download</span>
                    </button>
                </div>
            </section>

            <section class="descricao" aria-label="Descrição do vídeo">
                <p class="video-stats">{{ $featured->views }} <span>•</span> {{ $featured->published }}</p>
                <p>{{ $featured->description }}</p>
            </section>
        </main>

        <aside class="recomendados" aria-label="Vídeos recomendados">
            <h2 class="recomendados-heading">A seguir</h2>

            @foreach ($recommendations as $recommendation)
                <x-recommended-video :video="$recommendation" :eager="$loop->index < 2" />
            @endforeach
        </aside>
    </div>
</x-layout>
