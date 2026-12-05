<?php

namespace App\Data;

final readonly class FeaturedVideo
{
    public function __construct(
        public Video $video,
        public string $channelLogo,
        public string $subscribers,
        public string $likes,
        public string $views,
        public string $published,
        public string $description,
    ) {}
}
