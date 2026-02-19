<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckKioskToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('app.kiosk_token', '');
        $provided = (string) $request->query('token', '');

        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            abort(403);
        }

        return $next($request);
    }
}
