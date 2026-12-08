@props(['video', 'eager' => false, 'priority' => false, 'alt' => ''])

{{--
    Miniatura com skeleton enquanto carrega e imagens alternativas se falhar.
    O comportamento fica em public/js/media.js; sem JS a imagem aparece normalmente.
--}}
<span class="thumbnail-wrap" data-thumbnail>
    <img src="{{ $video->thumbnailUrl() }}" alt="{{ $alt }}" width="480" height="360"
        loading="{{ $eager ? 'eager' : 'lazy' }}" decoding="async"
        @if ($priority) fetchpriority="high" @endif
        data-fallbacks="{{ json_encode($video->thumbnailFallbacks(), JSON_UNESCAPED_SLASHES) }}"
        {{ $attributes }}>
    <span class="thumbnail-fallback-title" aria-hidden="true">{{ $video->title }}</span>
    {{ $slot }}
</span>
