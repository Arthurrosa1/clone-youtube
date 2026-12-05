<?php

namespace App\Http\Controllers;

use App\Repositories\VideoRepository;
use Illuminate\Contracts\View\View;

class VideoController extends Controller
{
    public function __invoke(VideoRepository $videos): View
    {
        return view('video', [
            'featured' => $videos->featured(),
            'recommendations' => $videos->recommendations(),
        ]);
    }
}
