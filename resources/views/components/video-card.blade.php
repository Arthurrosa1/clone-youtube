@props(['video', 'eager' => false, 'priority' => false])

<article class="video">
    <a href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
        <x-thumbnail :video="$video" :eager="$eager" :priority="$priority" :alt="$video->thumbnailAlt"
            class="thumb-video" />
    </a>
    <div class="info-video">
        <span class="logo-canal channel-badge {{ $video->channel->badgeClass }}"
            aria-label="{{ $video->channel->badgeLabel }}">{{ $video->channel->badge }}</span>
        <div class="descricao-video">
            <h3>{{ $video->title }}</h3>
            <p>{{ $video->channel->name }}</p>
            <p>{{ $video->summary }}</p>
        </div>
    </div>
</article>
