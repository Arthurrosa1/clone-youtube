<?php

namespace App\Data;

final readonly class Video
{
    public function __construct(
        public string $id,
        public string $title,
        public Channel $channel,
        public ?string $summary = null,
        public ?string $thumbnailAlt = null,
        public ?string $duration = null,
        public ?string $meta = null,
    ) {}

    public function url(): string
    {
        return 'https://www.youtube.com/watch?v='.$this->id;
    }

    /**
     * Domínio sem cookies: o YouTube só grava cookies depois que o vídeo toca.
     */
    public function embedUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$this->id;
    }

    public function thumbnailUrl(): string
    {
        return 'https://i.ytimg.com/vi/'.$this->id.'/hqdefault.jpg';
    }

    /**
     * Imagens tentadas, em ordem, se a miniatura principal falhar
     * (erro de rede ou o placeholder cinza de 120×90 que o YouTube
     * devolve para vídeos removidos). A última é sempre local.
     *
     * @return list<string>
     */
    public function thumbnailFallbacks(): array
    {
        return [
            'https://i.ytimg.com/vi/'.$this->id.'/mqdefault.jpg',
            asset('images/thumbnail-fallback.svg'),
        ];
    }
}
