<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ExternalDependenciesTest extends TestCase
{
    public static function pages(): array
    {
        return ['home' => ['/'], 'video' => ['/video']];
    }

    #[DataProvider('pages')]
    public function test_roboto_is_self_hosted(string $uri): void
    {
        $font = asset('fonts/roboto-latin-v51.woff2');

        $this->get($uri)
            ->assertOk()
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('fonts.gstatic.com', false)
            ->assertSee('<link rel="preload" href="'.$font.'" as="font" type="font/woff2" crossorigin>', false)
            ->assertSee("src: url('".$font."') format('woff2')", false);

        $this->assertFileExists(public_path('fonts/roboto-latin-v51.woff2'));
        $this->assertFileExists(public_path('fonts/OFL.txt'));
    }

    public function test_vercel_serves_fonts_as_static_files(): void
    {
        $config = json_decode(file_get_contents(base_path('vercel.json')), true, flags: JSON_THROW_ON_ERROR);
        $sources = array_column($config['routes'], 'src');

        $fontRoute = array_search('/fonts/(.*)', $sources, true);
        $phpFallback = array_search('/(.*)', $sources, true);

        $this->assertNotFalse($fontRoute, 'vercel.json precisa de uma rota estática para /fonts.');
        $this->assertLessThan($phpFallback, $fontRoute, 'A rota de /fonts precisa vir antes do fallback para o PHP.');
    }
}
