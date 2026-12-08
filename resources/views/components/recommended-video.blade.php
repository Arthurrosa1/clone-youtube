@props(['video'])

<a class="video-recomendado" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
    <span class="thumbnail-wrap">
        <img src="{{ $video->thumbnailUrl() }}" alt="" class="video-recomendado-img">
        <span class="duration"><span class="sr-only">Duração: </span>{{ $video->duration }}</span>
    </span>
    <span class="title">
        <span class="video-title">{{ $video->title }}<x-new-tab-hint /></span>
        <span class="channel-name">{{ $video->channel->name }}</span>
        <span class="video-meta">{{ $video->meta }}</span>
    </span>
</a>
