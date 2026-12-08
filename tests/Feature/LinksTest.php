<?php

namespace Tests\Feature;

use App\Data\Video;
use App\Repositories\VideoRepository;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Tests\TestCase;

class LinksTest extends TestCase
{
    private function xpath(string $uri): DOMXPath
    {
        $html = $this->get($uri)->assertOk()->getContent();

        $document = new DOMDocument;
        libxml_use_internal_errors(true);
        $document->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        return new DOMXPath($document);
    }

    /**
     * @return list<Video>
     */
    private function allVideos(): array
    {
        $repository = app(VideoRepository::class);

        return [
            ...$repository->homeFeed(),
            $repository->featured()->video,
            ...$repository->recommendations(),
        ];
    }

    public function test_external_video_links_open_safely_in_a_new_tab(): void
    {
        $selectors = [
            '/' => "//article[contains(@class, 'video')]//a",
            '/video' => "//a[contains(@class, 'video-recomendado')]",
        ];

        foreach ($selectors as $uri => $query) {
            $links = $this->xpath($uri)->query($query);

            $this->assertGreaterThan(0, $links->length, "Nenhum link de vídeo encontrado em {$uri}.");

            /** @var DOMElement $link */
            foreach ($links as $link) {
                $href = $link->getAttribute('href');
                $rel = preg_split('/\s+/', $link->getAttribute('rel'));

                $this->assertSame('_blank', $link->getAttribute('target'), "{$href} deveria abrir em nova aba.");
                $this->assertContains('noopener', $rel, "{$href} sem rel=noopener.");
                $this->assertContains('noreferrer', $rel, "{$href} sem rel=noreferrer.");
            }
        }
    }

    public function test_video_ids_are_valid_and_urls_use_https(): void
    {
        foreach ($this->allVideos() as $video) {
            $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{11}$/', $video->id, "ID inválido: {$video->id}");

            foreach ([$video->url(), $video->embedUrl(), $video->thumbnailUrl()] as $url) {
                $this->assertStringStartsWith('https://', $url);
                $this->assertStringContainsString($video->id, $url);
            }
        }
    }

    public function test_video_lists_have_no_duplicate_ids(): void
    {
        $repository = app(VideoRepository::class);

        foreach (['homeFeed' => $repository->homeFeed(), 'recommendations' => $repository->recommendations()] as $list => $videos) {
            $ids = array_map(fn (Video $video) => $video->id, $videos);

            $this->assertSame(
                array_values(array_unique($ids)),
                $ids,
                "IDs repetidos em {$list}: ".implode(', ', array_diff_assoc($ids, array_unique($ids))),
            );
        }
    }

    public function test_local_images_referenced_by_views_exist(): void
    {
        $prefix = asset('images/');
        $checked = 0;

        foreach (['/', '/video'] as $uri) {
            foreach ($this->xpath($uri)->query('//img[@src]') as $image) {
                $src = $image->getAttribute('src');

                if (! str_starts_with($src, $prefix)) {
                    continue;
                }

                $path = public_path('images/'.substr($src, strlen($prefix)));
                $this->assertFileExists($path, "Imagem referenciada em {$uri} não existe: {$src}");
                $checked++;
            }
        }

        $this->assertGreaterThan(0, $checked, 'Nenhuma imagem local encontrada nas páginas.');
    }

    public function test_pages_declare_portuguese_language(): void
    {
        $this->markTestSkipped('Depende da spec 07 (R1): hoje o locale padrão é "en" quando APP_LOCALE não está definida.');

        foreach (['/', '/video'] as $uri) {
            $this->get($uri)->assertSee('<html lang="pt-BR">', false);
        }
    }
}
