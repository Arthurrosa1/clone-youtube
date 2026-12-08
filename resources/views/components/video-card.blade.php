@props(['video'])

{{-- Um único link por cartão (no título); o ::after do link estende a área clicável ao cartão todo. --}}
<article class="video">
    <div class="thumbnail-wrap">
        <img src="{{ $video->thumbnailUrl() }}" alt="" class="thumb-video">
    </div>
    <div class="info-video">
        <span class="logo-canal channel-badge {{ $video->channel->badgeClass }}"
            aria-hidden="true">{{ $video->channel->badge }}</span>
        <div class="descricao-video">
            <h2>
                <a class="video-link" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
                    {{ $video->title }}<x-new-tab-hint />
                </a>
            </h2>
            <p>{{ $video->channel->name }}</p>
            <p>{{ $video->summary }}</p>
        </div>
    </div>
</article>
