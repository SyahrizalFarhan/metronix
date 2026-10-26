<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
        public function appearance(): View
    {
        return view('settings.appearance.index');
    }
}
