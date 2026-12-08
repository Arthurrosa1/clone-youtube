@props(['video', 'hidden' => false])

<article {{ $attributes->class(['video']) }}
    data-search="{{ \App\Repositories\VideoRepository::searchableText($video) }}"
    data-category="{{ $video->channel->category->value }}"
    @if ($hidden) hidden @endif>
    <a href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
        <img src="{{ $video->thumbnailUrl() }}" alt="{{ $video->thumbnailAlt }}" class="thumb-video">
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
