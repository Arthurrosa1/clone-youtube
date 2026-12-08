<?php

namespace Tests\Unit;

use App\Data\Category;
use App\Data\Video;
use App\Repositories\VideoRepository;
use PHPUnit\Framework\TestCase;

class VideoRepositorySearchTest extends TestCase
{
    private VideoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new VideoRepository;
    }

    /**
     * @param  list<Video>  $videos
     * @return list<string>
     */
    private function ids(array $videos): array
    {
        return array_map(fn (Video $video) => $video->id, $videos);
    }

    public function test_without_filters_returns_the_whole_feed(): void
    {
        $this->assertSame(
            $this->ids($this->repository->homeFeed()),
            $this->ids($this->repository->search()),
        );
        $this->assertCount(12, $this->repository->search('   '));
    }

    public function test_search_matches_the_channel_name(): void
    {
        $this->assertCount(3, $this->repository->search('breaking'));
    }

    public function test_search_ignores_case(): void
    {
        $this->assertSame(
            $this->ids($this->repository->search('dexter')),
            $this->ids($this->repository->search('DeXtEr')),
        );
        $this->assertCount(3, $this->repository->search('DEXTER'));
    }

    public function test_search_ignores_accents_in_both_directions(): void
    {
        $withoutAccent = $this->ids($this->repository->search('programacao'));
        $withAccent = $this->ids($this->repository->search('Programação'));

        $this->assertNotEmpty($withoutAccent);
        $this->assertSame($withoutAccent, $withAccent);
        $this->assertContains('T5mv2i8IP9k', $withoutAccent);
    }

    public function test_search_looks_in_the_summary(): void
    {
        $this->assertSame(
            ['ELBJHlEx9hs', '-np9VLUXJyw', 'Kx5fqekjoJ8', 'Ly1o219rj5U'],
            $this->ids($this->repository->search('serie')),
        );
    }

    public function test_every_term_must_match(): void
    {
        $results = $this->repository->search('top plays');

        $this->assertNotEmpty($results);

        foreach ($results as $video) {
            $text = VideoRepository::searchableText($video);
            $this->assertStringContainsString('top', $text);
            $this->assertStringContainsString('plays', $text);
        }

        $this->assertSame([], $this->repository->search('top dexter'));
    }

    public function test_filters_by_category(): void
    {
        $this->assertCount(6, $this->repository->search(category: Category::Series));
        $this->assertCount(3, $this->repository->search(category: Category::Nba));
        $this->assertCount(3, $this->repository->search(category: Category::Programacao));
    }

    public function test_combines_query_and_category(): void
    {
        $this->assertSame(
            ['sLWrGJjJIsM', '4kUmLnTXXoI'],
            $this->ids($this->repository->search('top', Category::Nba)),
        );
        $this->assertSame([], $this->repository->search('breaking', Category::Nba));
    }

    public function test_query_is_cut_at_the_maximum_length(): void
    {
        $longQuery = 'dexter'.str_repeat(' ', VideoRepository::MAX_QUERY_LENGTH).'naoexiste';

        $this->assertCount(3, $this->repository->search($longQuery));
    }

    public function test_unknown_terms_return_nothing(): void
    {
        $this->assertSame([], $this->repository->search('xyz inexistente'));
    }

    public function test_searchable_text_is_normalized(): void
    {
        $video = $this->repository->homeFeed()[3];

        $this->assertSame(
            'como eu estudo programacao e tecnologia augusto galego programacao e carreira',
            VideoRepository::searchableText($video),
        );
    }
}
