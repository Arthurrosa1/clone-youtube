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

    public function embedUrl(): string
    {
        return 'https://www.youtube.com/embed/'.$this->id;
    }

    public function thumbnailUrl(): string
    {
        return 'https://i.ytimg.com/vi/'.$this->id.'/hqdefault.jpg';
    }
}
