<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** يسمح لغير الطلاب فقط (موظفون وأعضاء هيئة تدريس ومديرون). */
class EnsureEmployee
{
    public function handle(Request $request, Closure $next)
    {
        abort_if(! $request->user() || $request->user()->role === 'student', 403);

        return $next($request);
    }
}
