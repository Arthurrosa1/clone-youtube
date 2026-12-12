<?php

namespace App\Data;

final readonly class Channel
{
    /**
     * @param  string  $logo  Foto do canal no YouTube, salva em public/ (88×88, exibida a 36 px).
     */
    public function __construct(
        public string $name,
        public string $logo,
        public Category $category,
        public string $id = '',
    ) {}
}
