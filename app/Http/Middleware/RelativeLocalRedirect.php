<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RelativeLocalRedirect
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (app()->environment('local') && $response->headers->has('Location')) {
            $location = (string) $response->headers->get('Location');
            $relative = preg_replace('#^https?://localhost(:\d+)?#i', '', $location);
            if ($relative !== $location) {
                $response->headers->set('Location', $relative ?: '/');
            }
        }

        return $response;
    }
}
