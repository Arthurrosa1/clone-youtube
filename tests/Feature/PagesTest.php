<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use Tests\TestCase;

class PagesTest extends TestCase
{
    public function test_home_page_lists_every_video_in_the_feed(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Copia do YouTube')
            ->assertSee('Vídeos que gostei')
            ->assertSee(asset('css/home.css'), false)
            ->assertSee(asset('css/theme.css'), false)
            ->assertSee(asset('js/theme.js'), false);

        foreach (app(VideoRepository::class)->homeFeed() as $video) {
            $response->assertSee($video->title)
                ->assertSee($video->thumbnailUrl(), false);
        }
    }

    public function test_video_page_shows_player_and_recommendations(): void
    {
        $repository = app(VideoRepository::class);
        $featured = $repository->featured();

        $response = $this->get('/video');

        $response->assertOk()
            ->assertSee($featured->video->embedUrl(), false)
            ->assertSee($featured->video->title)
            ->assertSee('NBA Brasil')
            ->assertSee('A seguir')
            ->assertSee(asset('css/video.css'), false);

        foreach ($repository->recommendations() as $video) {
            $response->assertSee($video->title)
                ->assertSee($video->duration);
        }
    }

    public function test_pages_link_back_to_home(): void
    {
        $this->get('/video')->assertSee('href="'.route('home').'"', false);
    }

    public function test_both_pages_share_the_same_header_and_base_styles(): void
    {
        $pages = ['/' => 'css/home.css', '/video' => 'css/video.css'];

        foreach ($pages as $uri => $stylesheet) {
            $html = $this->get($uri)->assertOk()->getContent();

            $base = strpos($html, asset('css/base.css'));
            $page = strpos($html, asset($stylesheet));
            $this->assertNotFalse($base, "$uri não carrega base.css");
            $this->assertLessThan($page, $base, "$uri carrega base.css depois do CSS da página");

            $this->assertSame(1, substr_count($html, 'role="search"'), "$uri deveria ter uma busca");
            $this->assertSame(1, substr_count($html, 'class="header"'), "$uri deveria ter um cabeçalho");
            $this->assertSame(1, preg_match_all('/class="[^"]*theme-toggle/', $html), "$uri deveria ter um botão de tema");
            $this->assertStringNotContainsString('flaticon', $html);
        }
    }

    public function test_legacy_static_urls_redirect_to_new_routes(): void
    {
        $this->get('/pi.html')->assertMovedPermanently()->assertRedirect('/');
        $this->get('/index.html')->assertMovedPermanently()->assertRedirect('/video');
    }
}
