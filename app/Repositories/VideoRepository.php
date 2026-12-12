<?php

namespace App\Repositories;

use App\Data\Category;
use App\Data\Channel;
use App\Data\FeaturedVideo;
use App\Data\Video;
use Illuminate\Support\Str;

/**
 * Catálogo estático de vídeos usado pelas páginas do clone.
 *
 * Os dados ficam centralizados aqui para que as views apenas
 * percorram as listas, sem repetir a marcação de cada vídeo.
 */
class VideoRepository
{
    /** @var array<string, Channel> */
    private array $channels;

    public function __construct()
    {
        // Canais reais de cada vídeo (autor no oEmbed do YouTube), com a foto baixada
        // para public/images/channels para não depender do yt3.googleusercontent.com.
        $this->channels = [
            'nba' => new Channel('NBA', 'images/channels/nba.jpg', Category::Nba, id: 'nba'),
            'nbartv' => new Channel('NBArtv', 'images/channels/nbartv.jpg', Category::Nba, id: 'nbartv'),
            'nba-brasil' => new Channel('NBA Brasil', 'images/nba.png', Category::Nba, id: 'nba-brasil'),
            'augusto-galego' => new Channel('Augusto Galego', 'images/channels/augusto-galego.jpg', Category::Programacao, id: 'augusto-galego'),
            'dexter-official' => new Channel('Dexter Official', 'images/channels/dexter-official.jpg', Category::Series, id: 'dexter-official'),
            'vzl' => new Channel('vzl', 'images/channels/vzl.jpg', Category::Series, id: 'vzl'),
            'ce-ta-ligado' => new Channel('Cê Tá Ligado?', 'images/channels/ce-ta-ligado.jpg', Category::Series, id: 'ce-ta-ligado'),
            'rotten-tomatoes-tv' => new Channel('Rotten Tomatoes TV', 'images/channels/rotten-tomatoes-tv.jpg', Category::Series, id: 'rotten-tomatoes-tv'),
            'wanderley-carlos' => new Channel('Wanderley Carlos de Carvalho', 'images/channels/wanderley-carlos.jpg', Category::Series, id: 'wanderley-carlos'),
        ];
    }

    /** Tamanho máximo aceito para o termo de busca. */
    public const MAX_QUERY_LENGTH = 100;

    /**
     * Vídeos da página inicial que correspondem à busca e à categoria.
     *
     * A busca ignora maiúsculas e acentos, procura em título, canal e resumo
     * e exige todos os termos. Sem termo e sem categoria, devolve o feed completo.
     *
     * @return list<Video>
     */
    public function search(?string $query = null, ?Category $category = null): array
    {
        $terms = self::terms($query);

        return array_values(array_filter(
            $this->homeFeed(),
            fn (Video $video) => ($category === null || $video->channel->category === $category)
                && self::matches($video, $terms),
        ));
    }

    /**
     * Texto pesquisável do vídeo (título, canal e resumo), já normalizado.
     */
    public static function searchableText(Video $video): string
    {
        return self::normalize(implode(' ', array_filter([
            $video->title,
            $video->channel->name,
            $video->summary,
        ])));
    }

    /**
     * Remove acentos, converte para minúsculas e compacta os espaços.
     */
    public static function normalize(string $text): string
    {
        $text = mb_strtolower(Str::ascii($text));

        return trim((string) preg_replace('/\s+/', ' ', $text));
    }

    /**
     * @return list<string>
     */
    private static function terms(?string $query): array
    {
        if ($query === null) {
            return [];
        }

        $query = self::normalize(mb_substr($query, 0, self::MAX_QUERY_LENGTH));

        return $query === '' ? [] : explode(' ', $query);
    }

    /**
     * @param  list<string>  $terms
     */
    private static function matches(Video $video, array $terms): bool
    {
        $text = self::searchableText($video);

        foreach ($terms as $term) {
            if (! str_contains($text, $term)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Vídeos exibidos na grade da página inicial.
     *
     * @return list<Video>
     */
    public function homeFeed(): array
    {
        return [
            $this->video('sLWrGJjJIsM', 'Top 100 Plays of the 2025-26 NBA Season', 'nba',
                summary: 'Melhores jogadas da temporada',
                thumbnailAlt: 'Melhores jogadas da temporada 2025-26 da NBA'),
            $this->video('IZjXyD0bb3o', 'Best Moments from the 2025-26 NBA Season', 'nbartv',
                summary: 'Destaques da temporada',
                thumbnailAlt: 'Melhores momentos da temporada 2025-26 da NBA'),
            $this->video('4kUmLnTXXoI', 'The Top 100 Plays of 2025!', 'nba',
                summary: 'As melhores jogadas do ano',
                thumbnailAlt: 'As 100 melhores jogadas da NBA em 2025'),
            $this->video('T5mv2i8IP9k', 'Como eu estudo programação e tecnologia', 'augusto-galego',
                summary: 'Programação e carreira',
                thumbnailAlt: 'Augusto Galego fala sobre como estuda programação e tecnologia'),
            $this->video('Ai1ePOZIM-E', 'Pedi demissão', 'augusto-galego',
                summary: 'Carreira em tecnologia',
                thumbnailAlt: 'Augusto Galego conta por que pediu demissão'),
            $this->video('QyVFkGuswl4', 'Se afaste do código o mais rápido possível', 'augusto-galego',
                summary: 'Programação e carreira',
                thumbnailAlt: 'Augusto Galego fala sobre carreira e programação'),
            $this->video('ELBJHlEx9hs', "Dexter's Smartest Moments - Super Compilation", 'dexter-official',
                summary: 'Momentos da série',
                thumbnailAlt: 'Compilado dos momentos mais inteligentes de Dexter'),
            $this->video('-np9VLUXJyw', 'Try Not to Laugh at These Dexter Moments', 'vzl',
                summary: 'Cenas da série',
                thumbnailAlt: 'Momentos engraçados da série Dexter'),
            $this->video('zwJcXbLC61w', 'When Dexter Reached His Absolute Prime', 'ce-ta-ligado',
                summary: 'Melhores momentos',
                thumbnailAlt: 'Dexter em seu melhor momento'),
            $this->video('Kx5fqekjoJ8', 'As 7 cenas mais iradas de Breaking Bad!', 'ce-ta-ligado',
                summary: 'Cenas da série',
                thumbnailAlt: 'Sete cenas marcantes da série Breaking Bad'),
            $this->video('46l2HlRQHk8', "Breaking Bad's Most Iconic Scenes", 'rotten-tomatoes-tv',
                summary: 'Momentos inesquecíveis',
                thumbnailAlt: 'Cenas mais icônicas de Breaking Bad'),
            $this->video('Ly1o219rj5U', 'Eu não estou em perigo, eu sou o perigo', 'wanderley-carlos',
                summary: 'Cena clássica da série',
                thumbnailAlt: 'Walter White diz: eu não estou em perigo, eu sou o perigo'),
        ];
    }

    /**
     * Vídeo exibido no player da página de vídeo.
     */
    public function featured(): FeaturedVideo
    {
        return new FeaturedVideo(
            video: $this->video('T9Cbtg7tldw', 'GUI SANTOS NOS WARRIORS: TODAS AS CESTAS DO BRASILEIRO NA TEMPORADA 2024-25 DA NBA', 'nba-brasil'),
            channelLogo: 'images/nba.png',
            subscribers: '1,4 mi de inscritos',
            likesCount: 2000,
            views: '90.234 visualizações',
            published: 'Estreou em 3 de jul. de 2025',
            description: 'Assista a todas as cestas do brasileiro Gui Santos na temporada 2024-25 da NBA, jogando pelo Golden '
                .'State Warriors. O ala-armador brasileiro tem se destacado com sua habilidade e versatilidade em '
                .'quadra, contribuindo significativamente para a equipe. Confira os melhores momentos e as jogadas '
                .'mais impressionantes de Gui Santos ao longo da temporada.',
        );
    }

    /**
     * Vídeos da coluna "A seguir" na página de vídeo.
     *
     * @return list<Video>
     */
    public function recommendations(): array
    {
        return [
            $this->video('sLWrGJjJIsM', 'Top 100 Plays of the 2025-26 NBA Season', 'nba',
                duration: '50:46', meta: '2,1 mi de visualizações • há 2 semanas'),
            $this->video('IZjXyD0bb3o', 'Best Moments from the 2025-26 NBA Season', 'nba',
                duration: '2:25:14', meta: '865 mil visualizações • há 1 mês'),
            $this->video('S6cSohNkms4', 'The Top Plays of the 2025-26 NBA Season | Pt. 1', 'nba',
                duration: '30:18', meta: '1,3 mi de visualizações • há 3 semanas'),
            $this->video('4kUmLnTXXoI', 'The Top 100 Plays of 2025!', 'nba',
                duration: '47:12', meta: '3,4 mi de visualizações • há 5 meses'),
            $this->video('umBzUhvS5gE', 'The Top 100 Plays of the 2024-25 NBA Season', 'nba',
                duration: '47:06', meta: '4,8 mi de visualizações • há 8 meses'),
            $this->video('qtVUbK4wX6Q', 'The Best NBA Plays of the 2026 Season', 'nba',
                duration: '30:02', meta: '920 mil visualizações • há 1 mês'),
            $this->video('JMXT7HW4_N8', "NBA's Top 100 Dunks of the Last 25 Years", 'nba',
                duration: '25:21', meta: '6,2 mi de visualizações • há 1 ano'),
            $this->video('ORfjgE6n2Pc', 'The Greatest Dunks of All Time', 'nba',
                duration: '18:32', meta: '2,7 mi de visualizações • há 2 anos'),
            $this->video('PkxE6KUlOSo', 'The Greatest Dunks of the 2026 NBA Season', 'nba',
                duration: '16:45', meta: '1,1 mi de visualizações • há 2 meses'),
            $this->video('NHhTMh0nURA', "Stephen Curry's Top 35 Career Plays", 'nba',
                duration: '12:48', meta: '1,9 mi de visualizações • há 7 meses'),
            $this->video('-9lP95Qo-I0', "LeBron James' Top 40 Career Plays", 'nba',
                duration: '14:06', meta: '3,1 mi de visualizações • há 10 meses'),
        ];
    }

    private function video(string $id, string $title, string $channel, mixed ...$details): Video
    {
        return new Video($id, $title, $this->channels[$channel], ...$details);
    }
}
