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

    public function test_legacy_static_urls_redirect_to_new_routes(): void
    {
        $this->get('/pi.html')->assertMovedPermanently()->assertRedirect('/');
        $this->get('/index.html')->assertMovedPermanently()->assertRedirect('/video');
    }
}
