<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\NewsEducationService;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(NewsEducationService $content): View
    {
        return view('home', [
            'articles' => array_slice($content->items(), 0, 3),
        ]);
    }
}
