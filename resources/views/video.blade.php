@php($video = $featured->video)

<x-layout title="NBA em Quadra - YouTube" stylesheet="css/video.css">
    <x-site-header />

    <x-side-menu drawer id="menu-drawer" />

    <div class="container">
        <main id="conteudo" class="video-principal" tabindex="-1">
            {{--
                Fachada: só a miniatura e o botão de play. O iframe do YouTube (~800 KB gzip)
                é inserido por media.js no clique. Ver D3 em docs/desempenho/relatorio-dependencias.md.
            --}}
            <div class="player" data-player
                data-embed-src="{{ $video->embedUrl() }}?autoplay=1"
                data-embed-title="{{ $video->title }}">
                <button class="player-facade" type="button" data-player-facade
                    aria-label="Reproduzir vídeo: {{ $video->title }}">
                    <x-thumbnail :video="$video" eager priority />
                    <svg class="player-play-icon" viewBox="0 0 68 48" aria-hidden="true">
                        <path class="player-play-bg" d="M66.5 7.7a8.6 8.6 0 0 0-6-6C55.2.3 34 .3 34 .3s-21.2 0-26.5 1.4a8.6 8.6 0 0 0-6 6C.1 13 .1 24 .1 24s0 11 1.4 16.3a8.6 8.6 0 0 0 6 6C12.8 47.7 34 47.7 34 47.7s21.2 0 26.5-1.4a8.6 8.6 0 0 0 6-6C67.9 35 67.9 24 67.9 24s0-11-1.4-16.3Z"></path>
                        <path d="M45 24 27 14v20"></path>
                    </svg>
                </button>
                {{-- Sem JS o botão não faz nada: carrega o player direto. --}}
                <noscript>
                    <iframe
                        src="{{ $video->embedUrl() }}"
                        title="{{ $video->title }}"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allowfullscreen></iframe>
                </noscript>
                {{-- Mostrado por media.js se o player não carregar a tempo. --}}
                <a class="player-fallback" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer" hidden>
                    <x-thumbnail :video="$video" class="player-fallback-img" />
                    <span class="player-fallback-label">Assistir no YouTube<x-new-tab-hint /></span>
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
                    <button class="botao-inscrever" type="button" aria-pressed="false"
                        data-subscribe data-channel-id="{{ $video->channel->id }}"
                        data-channel-name="{{ $video->channel->name }}">Inscrever-se</button>
                </div>

                <div class="video-actions" data-video-id="{{ $video->id }}">
                    <div class="rating-group" role="group" aria-label="Avaliação do vídeo">
                        <button class="action-button like-button" type="button" aria-pressed="false"
                            data-rating="like" data-likes="{{ $featured->likesCount }}"
                            aria-label="Gostei, {{ $featured->likesExact() }} curtidas"
                            title="Gostei, {{ $featured->likesExact() }} curtidas">
                            <svg class="rating-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M7 10v11H3V10h4Zm2 11h8.3a2 2 0 0 0 2-1.6l1.3-7A2 2 0 0 0 18.6 10H14l.8-4.2a1.7 1.7 0 0 0-3.1-1.2L9 9.5V21Z"></path>
                            </svg>
                            <span class="like-count" data-like-count>{{ $featured->likesLabel() }}</span>
                        </button>
                        <span class="action-divider" aria-hidden="true"></span>
                        <button class="action-button dislike-button" type="button" aria-pressed="false"
                            data-rating="dislike" aria-label="Não gostei" title="Não gostei">
                            <svg class="rating-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M7 10v11H3V10h4Zm2 11h8.3a2 2 0 0 0 2-1.6l1.3-7A2 2 0 0 0 18.6 10H14l.8-4.2a1.7 1.7 0 0 0-3.1-1.2L9 9.5V21Z"></path>
                            </svg>
                        </button>
                    </div>
                    <button class="action-button share-button" type="button" data-share
                        data-share-url="{{ $video->url() }}" data-share-title="{{ $video->title }}">
                        <img src="{{ asset('images/share.png') }}" alt="">
                        <span>Compartilhar</span>
                    </button>
                    <button class="action-button download-button" type="button" aria-pressed="false" data-download>
                        <img src="{{ asset('images/down.png') }}" alt="">
                        <span data-download-label>Download</span>
                    </button>
                </div>
            </section>

            <dialog class="confirm-dialog" id="unsubscribe-dialog" aria-labelledby="unsubscribe-title" data-unsubscribe-dialog>
                <form method="dialog">
                    <p id="unsubscribe-title">Cancelar inscrição em {{ $video->channel->name }}?</p>
                    <div class="dialog-actions">
                        <button class="dialog-button" type="submit" value="cancel" autofocus>Voltar</button>
                        <button class="dialog-button dialog-button-primary" type="submit" value="confirm">Cancelar inscrição</button>
                    </div>
                </form>
            </dialog>

            <dialog class="confirm-dialog" id="share-dialog" aria-labelledby="share-title" data-share-dialog>
                <form method="dialog">
                    <p id="share-title">Copie o link do vídeo</p>
                    <label class="sr-only" for="share-url">Link do vídeo</label>
                    <input class="share-url" id="share-url" type="text" readonly value="{{ $video->url() }}" data-share-input>
                    <div class="dialog-actions">
                        <button class="dialog-button dialog-button-primary" type="submit" value="close">Fechar</button>
                    </div>
                </form>
            </dialog>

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
