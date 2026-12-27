<?php

namespace App\Http\Controllers;

use App\Models\Plano;

class LandingController extends Controller
{
    public function index()
    {
        try {
            $planos = Plano::where('visivel', true)->orderBy('valor')->get();
        } catch (\Throwable $e) {
            $planos = collect();
        }

        return view('landing.index', compact('planos'));
    }
}
