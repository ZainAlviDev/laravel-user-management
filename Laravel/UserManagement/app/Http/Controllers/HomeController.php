<?php

namespace App\Http\Controllers;

use App\Services\AccountOverviewService;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HomeController extends Controller
{
    public function __invoke(Request $request, AccountOverviewService $overview): View
    {
        return view('home', $overview->forUser($request->user()));
    }
}
