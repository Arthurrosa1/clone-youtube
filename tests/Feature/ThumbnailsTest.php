<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\TestCase;

class ThumbnailsTest extends TestCase
{
    public function test_fallback_chain_goes_from_medium_quality_to_local_image(): void
    {
        $video = app(VideoRepository::class)->homeFeed()[0];

        $this->assertSame([
            'https://i.ytimg.com/vi/'.$video->id.'/mqdefault.jpg',
            asset('images/thumbnail-fallback.svg'),
        ], $video->thumbnailFallbacks());

        $this->assertFileExists(public_path('images/thumbnail-fallback.svg'));
        $this->assertLessThan(2048, filesize(public_path('images/thumbnail-fallback.svg')));
    }

    public function test_home_thumbnails_reserve_space_and_load_lazily_below_the_fold(): void
    {
        $images = $this->thumbnails($this->get('/')->assertOk()->getContent());
        $videos = app(VideoRepository::class)->homeFeed();

        $this->assertCount(count($videos), $images);

        foreach ($images as $index => $img) {
            $this->assertSame('480', $img->getAttribute('width'));
            $this->assertSame('360', $img->getAttribute('height'));
            $this->assertSame('async', $img->getAttribute('decoding'));
            $this->assertSame($index < 4 ? 'eager' : 'lazy', $img->getAttribute('loading'));
            $this->assertSame($index === 0 ? 'high' : '', $img->getAttribute('fetchpriority'));
            $this->assertSame($videos[$index]->thumbnailFallbacks(), json_decode($img->getAttribute('data-fallbacks'), true));
            // Decorativa: o título do cartão já nomeia o link (spec 07).
            $this->assertSame('', $img->getAttribute('alt'));
        }
    }

    public function test_only_first_recommendations_load_eagerly(): void
    {
        $content = $this->get('/video')->assertOk()->getContent();
        $images = $this->thumbnails($content, '//aside//img[@data-fallbacks]');

        $this->assertCount(count(app(VideoRepository::class)->recommendations()), $images);

        foreach ($images as $index => $img) {
            $this->assertSame($index < 2 ? 'eager' : 'lazy', $img->getAttribute('loading'));
            $this->assertFalse($img->hasAttribute('fetchpriority'));
        }
    }

    public function test_video_page_has_player_fallback_link(): void
    {
        $featured = app(VideoRepository::class)->featured();

        $this->get('/video')
            ->assertSee('data-player', false)
            ->assertSee('class="player-fallback" href="'.$featured->video->url().'"', false)
            ->assertSee('Assistir no YouTube');
    }

    public function test_layout_loads_media_script_in_head_and_stylesheet(): void
    {
        foreach (['/', '/video'] as $url) {
            $content = $this->get($url)->getContent();
            $head = substr($content, 0, strpos($content, '</head>'));

            $this->assertStringContainsString('<script src="'.asset('js/media.js').'"></script>', $head);
            $this->assertStringContainsString(asset('css/media.css'), $head);
        }
    }

    /**
     * @return list<DOMElement>
     */
    private function thumbnails(string $html, string $query = '//img[@data-fallbacks]'): array
    {
        $document = new DOMDocument;
        @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

        return iterator_to_array((new DOMXPath($document))->query($query), false);
    }
}
