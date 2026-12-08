@props(['video', 'eager' => false])

<a class="video-recomendado" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
    <x-thumbnail :video="$video" :eager="$eager" class="video-recomendado-img">
        <span class="duration">{{ $video->duration }}</span>
    </x-thumbnail>
    <span class="title">
        <span class="video-title">{{ $video->title }}</span>
        <span class="channel-name">{{ $video->channel->name }}</span>
        <span class="video-meta">{{ $video->meta }}</span>
    </span>
</a>
