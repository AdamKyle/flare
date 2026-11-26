<?php

namespace App\Game\Info\WhosPlaying\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;

class WhosPlayingPageController extends Controller
{
    /**
     * Show the public Who's Playing page.
     *
     * @return View
     */
    public function index(): View
    {
        return view('game.info.whos-playing.index');
    }
}
