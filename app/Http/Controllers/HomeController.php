<?php

namespace App\Http\Controllers;

use App\Repositories\VideoRepository;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(VideoRepository $videos): View
    {
        return view('home', [
            'videos' => $videos->homeFeed(),
        ]);
    }
}
