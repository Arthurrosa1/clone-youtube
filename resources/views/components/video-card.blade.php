@props(['video', 'eager' => false, 'priority' => false, 'hidden' => false])

{{-- Um único link por cartão (no título); o ::after do link estende a área clicável ao cartão todo. --}}
<article {{ $attributes->class(['video']) }}
    data-search="{{ \App\Repositories\VideoRepository::searchableText($video) }}"
    data-category="{{ $video->channel->category->value }}"
    @if ($hidden) hidden @endif>
    <x-thumbnail :video="$video" :eager="$eager" :priority="$priority" class="thumb-video" />
    <div class="info-video">
        {{-- Decorativa: o nome do canal vem logo abaixo do título. --}}
        <img class="logo-canal" src="{{ asset($video->channel->logo) }}" alt="" width="36" height="36"
            loading="lazy" decoding="async">
        <div class="descricao-video">
            <h2>
                <a class="video-link" href="{{ $video->url() }}" target="_blank" rel="noopener noreferrer">
                    {{ $video->title }}<x-new-tab-hint :icon="false" />
                </a>
            </h2>
            <p>{{ $video->channel->name }}</p>
        </div>
    </div>
</article>
