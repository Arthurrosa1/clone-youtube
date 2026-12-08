<?php

namespace Tests\Unit;

use App\Data\FeaturedVideo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class FeaturedVideoTest extends TestCase
{
    /** @return array<string, array{int, string}> */
    public static function compactNumbers(): array
    {
        return [
            'abaixo de mil' => [999, '999'],
            'mil exato' => [2000, '2 mil'],
            'mil e um ainda compacto' => [2001, '2 mil'],
            'uma casa decimal' => [1500, '1,5 mil'],
            'dezenas de milhar' => [15400, '15 mil'],
            'milhões' => [1_400_000, '1,4 mi'],
            'bilhões' => [3_000_000_000, '3 bi'],
        ];
    }

    #[DataProvider('compactNumbers')]
    public function test_compact_number_matches_intl_pt_br(int $value, string $expected): void
    {
        $this->assertSame($expected, FeaturedVideo::compactNumber($value));
    }
}
