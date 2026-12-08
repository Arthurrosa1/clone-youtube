<?php

namespace App\Data;

final readonly class FeaturedVideo
{
    public function __construct(
        public Video $video,
        public string $channelLogo,
        public string $subscribers,
        public int $likesCount,
        public string $views,
        public string $published,
        public string $description,
    ) {}

    /**
     * Total de curtidas em formato compacto, como o
     * Intl.NumberFormat('pt-BR', { notation: 'compact' }) usado no navegador.
     */
    public function likesLabel(): string
    {
        return self::compactNumber($this->likesCount);
    }

    /** Total exato de curtidas, ex.: "2.000". */
    public function likesExact(): string
    {
        return number_format($this->likesCount, 0, ',', '.');
    }

    public static function compactNumber(int $value): string
    {
        $units = [1_000_000_000 => 'bi', 1_000_000 => 'mi', 1_000 => 'mil'];

        foreach ($units as $size => $suffix) {
            if (abs($value) >= $size) {
                $scaled = $value / $size;
                $rounded = abs($scaled) < 10 ? round($scaled, 1) : round($scaled);

                return str_replace('.', ',', (string) $rounded).' '.$suffix;
            }
        }

        return (string) $value;
    }
}
