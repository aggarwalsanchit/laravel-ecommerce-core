<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SelectPanelSession
{
    public function handle(Request $request, Closure $next): Response
    {
        // Run before StartSession. Never accept the panel from request input.
        $panel = match (true) {
            $request->is('admin', 'admin/*') => 'admin',
            $request->is('marketplace', 'marketplace/*') => 'vendor',
            default => 'customer',
        };

        $original = config('session.cookie');
        $originalPath = config('session.path');
        config([
            'session.cookie' => $original . '_' . $panel,
            'session.path' => match ($panel) {
                'admin' => '/admin',
                'vendor' => '/marketplace',
                default => '/',
            },
        ]);

        try {
            return $next($request);
        } finally {
            config(['session.cookie' => $original, 'session.path' => $originalPath]);
        }
    }
}
