<?php

namespace App\Http\Controllers;

use App\Services\Settings;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(Settings $settings): View
    {
        return view('home', [
            'registrationOpen' => $settings->registrationOpen(),
            'tripDate' => $settings->tripDate(),
            'contributionAmount' => $settings->contributionAmount(),
        ]);
    }
}
