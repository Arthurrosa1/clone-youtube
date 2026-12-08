<?php

namespace App\Data;

final readonly class Channel
{
    public function __construct(
        public string $name,
        public string $badge,
        public string $badgeClass,
        public string $badgeLabel,
        public Category $category,
        public string $id = '',
    ) {}
}
