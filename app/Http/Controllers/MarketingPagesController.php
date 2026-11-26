<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class MarketingPagesController extends Controller
{
    /**
     * Show the public features page.
     *
     * @return View
     */
    public function features(): View
    {
        return view('marketing.features');
    }
}
