<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->first_login == 1) {
            return redirect()->route('firstLogin');
        }

        return $next($request);
    }
}