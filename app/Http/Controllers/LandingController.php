<?php

namespace App\Http\Controllers;

use App\Models\Plano;

class LandingController extends Controller
{
    public function index()
    {
        try {
            $planos = Plano::where('visivel', 1)->orderBy('valor')->get();
        } catch (\Throwable $e) {
            $planos = collect();
        }

        return view('landing.index', compact('planos'));
    }
}
