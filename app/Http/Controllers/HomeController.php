<?php

namespace App\Http\Controllers;

use App\Data\Category;
use App\Repositories\VideoRepository;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request, VideoRepository $videos): View
    {
        $query = $request->query('q');
        $query = is_string($query) ? trim(mb_substr($query, 0, VideoRepository::MAX_QUERY_LENGTH)) : '';

        $category = $request->query('categoria');
        $category = is_string($category) ? Category::tryFrom($category) : null;

        $results = $videos->search($query, $category);

        return view('home', [
            'videos' => $videos->homeFeed(),
            'visibleIds' => array_map(fn ($video) => $video->id, $results),
            'resultCount' => count($results),
            'query' => $query,
            'category' => $category,
            'categories' => Category::cases(),
        ]);
    }
}
