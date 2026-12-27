<?php

namespace App\Http\Controllers;

use App\Models\Plano;

class LandingController extends Controller
{
    public function index()
    {
        $planos = Plano::where('visivel', 1)->orderBy('valor')->get();
        return view('landing.index', compact('planos'));
    }
}
