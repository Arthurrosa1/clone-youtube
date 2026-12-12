<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use DOMDocument;
use DOMXPath;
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

    public function test_video_player_is_a_facade_until_clicked(): void
    {
        $video = app(VideoRepository::class)->featured()->video;

        $html = new DOMDocument;
        @$html->loadHTML($this->get('/video')->assertOk()->getContent());
        $xpath = new DOMXPath($html);

        // Nenhum iframe é carregado com JS ligado; o do <noscript> é só para quem está sem JS.
        $this->assertSame(0, $xpath->query('//iframe[not(ancestor::noscript)]')->length);

        $player = $xpath->query('//*[@data-player]')->item(0);
        $this->assertSame('https://www.youtube-nocookie.com/embed/'.$video->id.'?autoplay=1', $player->getAttribute('data-embed-src'));
        $this->assertSame($video->title, $player->getAttribute('data-embed-title'));

        $button = $xpath->query('.//button[@data-player-facade]', $player)->item(0);
        $this->assertNotNull($button, 'O player precisa de um <button> de fachada.');
        $this->assertSame('button', $button->getAttribute('type'));
        $this->assertSame('Reproduzir vídeo: '.$video->title, $button->getAttribute('aria-label'));

        // A miniatura da fachada é o maior elemento acima da dobra (LCP).
        $img = $xpath->query('.//img[@data-fallbacks]', $button)->item(0);
        $this->assertSame($video->thumbnailUrl(), $img->getAttribute('src'));
        $this->assertSame('eager', $img->getAttribute('loading'));
        $this->assertSame('high', $img->getAttribute('fetchpriority'));
    }

    public function test_embed_uses_the_no_cookie_domain(): void
    {
        $this->get('/video')
            ->assertDontSee('https://www.youtube.com/embed/', false)
            ->assertSee('https://www.youtube-nocookie.com/embed/', false);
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
