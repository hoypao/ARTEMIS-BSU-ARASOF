<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RedirectRetiredPracticeHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->getHost() !== 'artemis-practice.localhost') {
            return $next($request);
        }

        abort_unless(app()->isLocal() && in_array($request->getMethod(), ['GET', 'HEAD'], true), 404);

        return redirect()->away(rtrim(config('app.url'), '/') . '/admin/dashboard?section=applications');
    }
}
