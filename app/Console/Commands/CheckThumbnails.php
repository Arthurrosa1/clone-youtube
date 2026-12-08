<?php

namespace App\Console\Commands;

use App\Data\Video;
use App\Repositories\VideoRepository;
use Illuminate\Console\Command;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifica se as miniaturas de todos os vídeos do catálogo ainda existem no YouTube.
 *
 * Para um vídeo removido ou privado, o i.ytimg.com responde 404 (com uma imagem
 * cinza no corpo). O comando sai com código diferente de zero se algum falhar.
 */
class CheckThumbnails extends Command
{
    protected $signature = 'catalog:check-thumbnails {--timeout=10 : Tempo limite por requisição, em segundos}';

    protected $description = 'Verifica se as miniaturas dos vídeos do catálogo ainda estão disponíveis';

    public function handle(VideoRepository $repository): int
    {
        $videos = $this->uniqueVideos($repository);
        $timeout = (int) $this->option('timeout');

        $responses = Http::pool(fn (Pool $pool) => array_map(
            fn (Video $video) => $pool->as($video->id)->timeout($timeout)->head($video->thumbnailUrl()),
            $videos,
        ));

        $failures = [];

        foreach ($videos as $video) {
            $response = $responses[$video->id] ?? null;

            if (! $response instanceof Response) {
                $reason = $response instanceof Throwable ? $response->getMessage() : 'sem resposta';
                $failures[] = [$video->id, 'erro', $reason, $video->title];
            } elseif (! $response->successful()) {
                $failures[] = [$video->id, (string) $response->status(), $video->thumbnailUrl(), $video->title];
            }
        }

        if ($failures === []) {
            $this->info(count($videos).' miniaturas verificadas, todas disponíveis.');

            return self::SUCCESS;
        }

        $this->error(count($failures).' de '.count($videos).' miniaturas indisponíveis:');
        $this->table(['ID', 'Status', 'Detalhe', 'Título'], $failures);

        return self::FAILURE;
    }

    /**
     * @return list<Video>
     */
    private function uniqueVideos(VideoRepository $repository): array
    {
        $videos = [
            ...$repository->homeFeed(),
            ...$repository->recommendations(),
            $repository->featured()->video,
        ];

        $unique = [];

        foreach ($videos as $video) {
            $unique[$video->id] ??= $video;
        }

        return array_values($unique);
    }
}
