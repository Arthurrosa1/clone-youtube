<?php

namespace Tests\Feature;

use App\Repositories\VideoRepository;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckThumbnailsCommandTest extends TestCase
{
    public function test_succeeds_when_every_thumbnail_is_available(): void
    {
        Http::fake(['i.ytimg.com/*' => Http::response('', 200)]);

        $this->artisan('catalog:check-thumbnails')
            ->expectsOutputToContain('todas disponíveis')
            ->assertSuccessful();

        Http::assertSentCount($this->uniqueIdCount());
        Http::assertSent(fn (Request $request) => $request->method() === 'HEAD');
    }

    public function test_fails_and_lists_missing_thumbnails(): void
    {
        $missing = app(VideoRepository::class)->homeFeed()[0];

        Http::fake([
            $missing->thumbnailUrl() => Http::response('', 404),
            'i.ytimg.com/*' => Http::response('', 200),
        ]);

        $this->artisan('catalog:check-thumbnails')
            ->expectsOutputToContain('1 de '.$this->uniqueIdCount().' miniaturas indisponíveis')
            ->expectsOutputToContain($missing->id)
            ->assertFailed();
    }

    public function test_fails_when_the_thumbnail_host_is_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('Connection timed out'));

        $this->artisan('catalog:check-thumbnails')
            ->expectsOutputToContain('Connection timed out')
            ->assertFailed();
    }

    private function uniqueIdCount(): int
    {
        $repository = app(VideoRepository::class);

        return collect([...$repository->homeFeed(), ...$repository->recommendations(), $repository->featured()->video])
            ->pluck('id')
            ->unique()
            ->count();
    }
}
