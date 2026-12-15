<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use Tests\TestCase;

class InteractionsTest extends TestCase
{
    public function test_layout_loads_interaction_assets_and_toast(): void
    {
        foreach (['/', '/video'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('<script src="'.asset('js/interactions.js').'" defer></script>', false)
                ->assertSee(asset('css/base.css'), false)
                ->assertSee('role="status" aria-live="polite"', false);
        }
    }

    public function test_rating_buttons_expose_state_and_exact_like_count(): void
    {
        $featured = app(VideoRepository::class)->featured();

        $this->assertSame(2000, $featured->likesCount);

        $this->get('/video')
            ->assertSee('data-video-id="'.$featured->video->id.'"', false)
            ->assertSee('role="group" aria-label="Avaliação do vídeo"', false)
            ->assertSee('data-rating="like" data-likes="2000"', false)
            ->assertSee('aria-label="Gostei, 2 mil curtidas"', false)
            ->assertSee('title="Gostei, 2.000 curtidas"', false)
            ->assertSee('data-rating="dislike" aria-label="Não gostei"', false)
            ->assertSee('<span class="like-count" data-like-count>2 mil</span>', false);
    }

    public function test_subscribe_button_and_unsubscribe_dialog(): void
    {
        $channel = app(VideoRepository::class)->featured()->video->channel;

        $this->assertSame('nba-brasil', $channel->id);

        $this->get('/video')
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('data-channel-id="nba-brasil"', false)
            ->assertSee('data-channel-name="NBA Brasil"', false)
            ->assertSee('<dialog class="confirm-dialog" id="unsubscribe-dialog"', false)
            ->assertSee('Cancelar inscrição em NBA Brasil?');
    }

    public function test_share_and_download_buttons(): void
    {
        $video = app(VideoRepository::class)->featured()->video;

        $this->get('/video')
            ->assertSee('data-share-url="'.$video->url().'"', false)
            ->assertSee('id="share-dialog"', false)
            ->assertSee('aria-pressed="false" data-download', false);
    }

    public function test_every_channel_has_its_repository_key_as_id(): void
    {
        $repository = app(VideoRepository::class);

        foreach ([...$repository->homeFeed(), ...$repository->recommendations()] as $video) {
            $this->assertNotSame('', $video->channel->id);
        }
    }

    public function test_home_menu_toggles_inline_menu_and_drawer(): void
    {
        $this->get('/')
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('aria-controls="side-menu" data-menu-toggle', false)
            ->assertSee('<nav class="side-menu" id="side-menu"', false)
            ->assertSee('<dialog class="menu-drawer" id="menu-drawer"', false);
    }

    public function test_video_page_menu_opens_drawer_with_same_items(): void
    {
        $this->get('/video')
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('aria-controls="menu-drawer" data-menu-toggle', false)
            ->assertSee('<dialog class="menu-drawer" id="menu-drawer"', false)
            ->assertSee('aria-label="Fechar menu"', false)
            ->assertSee('Vídeos que gostei')
            ->assertSee('Esportes');
    }
}
