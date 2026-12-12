<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RetireTestStudentSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->get('local_test_student')) {
            logout_user();

            return redirect()->route('login');
        }

        return $next($request);
    }
}
