<?php

namespace Tests\Feature;

use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HomeSearchTest extends TestCase
{
    /**
     * Quantidade de cartões visíveis (sem o atributo hidden) na resposta.
     */
    private function visibleCards(TestResponse $response): int
    {
        preg_match_all('/<article class="video"[^>]*>/', $response->getContent(), $matches);

        return count(array_filter($matches[0], fn (string $tag) => ! preg_match('/\shidden[\s>]/', $tag)));
    }

    public function test_home_without_filters_shows_every_video_and_no_counter(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<title>Copia do YouTube</title>', false)
            ->assertSee('data-search-status></p>', false);

        $this->assertMatchesRegularExpression('/data-category=""\s+aria-current="true"\s*>Tudo</', $response->getContent());

        $this->assertSame(12, $this->visibleCards($response));
    }

    public function test_search_query_filters_the_feed(): void
    {
        $response = $this->get('/?q=breaking');

        $response->assertOk()
            ->assertSee('3 vídeos encontrados')
            ->assertSee('value="breaking"', false)
            ->assertSee('<title>breaking – YouTube</title>', false);

        $this->assertSame(3, $this->visibleCards($response));
    }

    public function test_search_ignores_accents(): void
    {
        $response = $this->get('/?q=programacao');

        $this->assertSame(2, $this->visibleCards($response));
        $response->assertSee('2 vídeos encontrados');
    }

    public function test_singular_counter(): void
    {
        $this->get('/?q=demissao')->assertSee('1 vídeo encontrado');
    }

    public function test_category_filter(): void
    {
        $response = $this->get('/?categoria=series');

        $response->assertOk()
            ->assertSee('6 vídeos encontrados');

        $this->assertMatchesRegularExpression('/data-category="series"\s+aria-current="true"\s*>Séries</u', $response->getContent());
        $this->assertSame(1, substr_count($response->getContent(), 'aria-current="true"'));

        $this->assertSame(6, $this->visibleCards($response));
    }

    public function test_query_and_category_are_combined(): void
    {
        $response = $this->get('/?q=top&categoria=nba');

        $this->assertSame(2, $this->visibleCards($response));
        $response->assertSee('name="categoria" value="nba"', false);
    }

    public function test_chips_keep_the_current_query(): void
    {
        $this->get('/?q=top')
            ->assertSee('href="'.e(route('home', ['q' => 'top', 'categoria' => 'nba'])).'"', false)
            ->assertSee('href="'.route('home', ['q' => 'top']).'"', false);
    }

    public function test_invalid_category_is_ignored(): void
    {
        $response = $this->get('/?categoria=inexistente');

        $response->assertOk();
        $this->assertSame(12, $this->visibleCards($response));
    }

    public function test_array_parameters_do_not_break_the_page(): void
    {
        $response = $this->get('/?q[]=a&categoria[]=nba');

        $response->assertOk();
        $this->assertSame(12, $this->visibleCards($response));
    }

    public function test_query_is_limited_to_100_characters(): void
    {
        $response = $this->get('/?q='.str_repeat('a', 150));

        $response->assertOk()
            ->assertSee('value="'.str_repeat('a', 100).'"', false)
            ->assertDontSee(str_repeat('a', 101));
    }

    public function test_empty_state_offers_clear_and_youtube_search(): void
    {
        $response = $this->get('/?q=naoexiste');

        $response->assertOk()
            ->assertSee('0 vídeos encontrados')
            ->assertSee('Nenhum vídeo encontrado para “naoexiste”.')
            ->assertSee('Limpar filtros')
            ->assertSee('https://www.youtube.com/results?search_query=naoexiste', false)
            ->assertDontSee('data-search-empty hidden', false);

        $this->assertSame(0, $this->visibleCards($response));
    }

    public function test_empty_state_is_hidden_when_there_are_results(): void
    {
        $this->assertMatchesRegularExpression('/data-search-empty\s+hidden/', $this->get('/?q=dexter')->getContent());
    }

    public function test_query_is_escaped(): void
    {
        $this->get('/?q='.urlencode('<script>alert(1)</script>'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_cards_expose_search_data_for_the_client(): void
    {
        $this->get('/')
            ->assertSee('data-search="as 7 cenas mais iradas de breaking bad! breaking bad cenas da serie"', false)
            ->assertSee('data-category="series"', false)
            ->assertSee(asset('js/search.js'), false);
    }

    public function test_search_forms_point_to_the_home_page(): void
    {
        $action = 'action="'.route('home').'"';

        $this->get('/')->assertSee($action, false)->assertSee('name="q"', false)
            ->assertDontSee('search_query" placeholder', false);
        $this->get('/video')->assertSee($action, false)->assertSee('name="q"', false)
            ->assertDontSee(asset('js/search.js'), false);
    }
}
