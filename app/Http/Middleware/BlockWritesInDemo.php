<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Demo mode (DEMO=true): the app is read-only.
 *
 * Every request that would add, edit or delete data is refused, so visitors can
 * look around but the demo data stays the same. Signing in and out still work.
 */
class BlockWritesInDemo
{
    public const MESSAGE = 'This is a demo: adding, editing and deleting are turned off.';

    /** Routes that must keep working in demo mode. */
    private const ALLOWED = ['login', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        if (
            ! config('app.demo')
            || $request->isMethodSafe()
            || $request->is(...self::ALLOWED)
        ) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => self::MESSAGE], 403);
        }

        // An error (not a plain redirect) makes Inertia call onError, so forms
        // stay open and the till keeps its cart instead of acting as if it saved.
        return back()
            ->withErrors(['demo' => self::MESSAGE])
            ->with('error', self::MESSAGE);
    }
}
