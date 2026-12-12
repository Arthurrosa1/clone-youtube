<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Verificações estáticas da spec 07 (acessibilidade) sobre o HTML renderizado.
 * Os testes de navegador (axe, ordem de tabulação, foco visível) ficam com a suíte Playwright.
 */
class AccessibilityTest extends TestCase
{
    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return ['página inicial' => ['/'], 'página de vídeo' => ['/video']];
    }

    #[DataProvider('pages')]
    public function test_html_is_declared_as_brazilian_portuguese(string $uri): void
    {
        $this->get($uri)->assertSee('<html lang="pt-BR">', false);
    }

    public function test_locale_defaults_to_brazilian_portuguese_when_env_is_missing(): void
    {
        $config = file_get_contents(config_path('app.php'));
        $vercel = json_decode(file_get_contents(base_path('vercel.json')), true);

        $this->assertStringContainsString("env('APP_LOCALE', 'pt_BR')", $config);
        $this->assertSame('pt_BR', $vercel['env']['APP_LOCALE'] ?? null);
    }

    #[DataProvider('pages')]
    public function test_page_has_exactly_one_h1(string $uri): void
    {
        $html = $this->get($uri)->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
    }

    #[DataProvider('pages')]
    public function test_skip_link_is_first_and_targets_main(string $uri): void
    {
        $html = $this->get($uri)->getContent();
        $body = substr($html, strpos($html, '<body>'));

        $this->assertMatchesRegularExpression('/^<body>\s*<a class="skip-link" href="#conteudo">/', $body);
        $this->assertMatchesRegularExpression('/<main id="conteudo"[^>]*tabindex="-1"/', $html);
    }

    #[DataProvider('pages')]
    public function test_accessibility_stylesheet_is_loaded(string $uri): void
    {
        $this->get($uri)->assertSee(asset('css/a11y.css'), false);
    }

    public function test_heading_levels_do_not_skip_on_home(): void
    {
        $html = $this->get('/')->getContent();

        $this->assertStringNotContainsString('<h3', $html);
        $this->assertSame(
            count(app(VideoRepository::class)->homeFeed()),
            preg_match_all('/<h2[\s>]/', $html),
        );
    }

    public function test_each_video_card_has_a_single_link(): void
    {
        $html = $this->get('/')->getContent();

        preg_match_all('/<article class="video"[^>]*>(.*?)<\/article>/s', $html, $cards);

        $this->assertNotEmpty($cards[1]);

        foreach ($cards[1] as $card) {
            $this->assertSame(1, substr_count($card, '<a '), 'Cada cartão deve ter um único link.');
            $this->assertStringNotContainsString('new-tab-icon', $card, 'O título do vídeo não mostra o ícone de nova aba.');
            $this->assertStringContainsString('alt=""', $card, 'A miniatura é decorativa; o título nomeia o link.');
            $this->assertMatchesRegularExpression('/<img class="logo-canal" src="[^"]+\/images\/[^"]+" alt=""/', $card);
        }
    }

    public function test_side_menu_items_are_links_and_mark_current_page(): void
    {
        $html = $this->get('/')->getContent();

        preg_match('/<nav class="side-menu" id="side-menu"[^>]*>(.*?)<\/nav>/s', $html, $nav);

        $this->assertSame(10, substr_count($nav[1], '<a class="logo-nav"'));
        $this->assertSame(1, substr_count($nav[1], 'aria-current="page"'));
        $this->assertMatchesRegularExpression('/href="'.preg_quote(route('home'), '/').'"\s+aria-current="page"/', $nav[1]);
    }

    #[DataProvider('pages')]
    public function test_links_opening_new_tab_announce_it(string $uri): void
    {
        $html = $this->get($uri)->getContent();

        preg_match_all('/<a [^>]*target="_blank"[^>]*>(.*?)<\/a>/s', $html, $links);

        $this->assertNotEmpty($links[1]);

        foreach ($links[1] as $content) {
            $this->assertStringContainsString('<span class="sr-only">(abre em nova aba)</span>', $content);
        }
    }

    public function test_recommendation_duration_has_a_text_label(): void
    {
        $this->get('/video')->assertSee('<span class="sr-only">Duração: </span>', false);
    }
}
