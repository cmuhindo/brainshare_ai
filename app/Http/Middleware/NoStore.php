<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Stops the Back button showing one student's pages to the next person on a shared computer. */
class NoStore
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
