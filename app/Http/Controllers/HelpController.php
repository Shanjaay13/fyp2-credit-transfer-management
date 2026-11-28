<?php

namespace App\Http\Controllers;

use App\Support\UserGuide;
use Illuminate\Http\Request;

class HelpController extends Controller
{
    public function index(Request $request)
    {
        $guide = UserGuide::forUser($request->user());
        return view('help.index', compact('guide'));
    }
}
