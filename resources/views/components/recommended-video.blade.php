@props(['video', 'eager' => false])

<a class="video-recomendado" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
    <x-thumbnail :video="$video" :eager="$eager" class="video-recomendado-img">
        <span class="duration"><span class="sr-only">Duração: </span>{{ $video->duration }}</span>
    </x-thumbnail>
    <span class="title">
        <span class="video-title">{{ $video->title }}<x-new-tab-hint :icon="false" /></span>
        <span class="channel-name">{{ $video->channel->name }}</span>
        <span class="video-meta">{{ $video->meta }}</span>
    </span>
</a>
