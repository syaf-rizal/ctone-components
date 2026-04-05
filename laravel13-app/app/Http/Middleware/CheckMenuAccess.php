<?php

namespace App\Http\Middleware;

use App\Services\Authorization\MenuAccessService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuAccess
{
    public function __construct(private readonly MenuAccessService $menuAccessService)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $path = '/'.ltrim($request->path(), '/');

        if (! $this->menuAccessService->canAccessUrl($user, $path)) {
            return redirect()
                ->route(config('menu_access.dashboard_route'))
                ->with('error', 'Anda tidak punya akses ke menu ini.');
        }

        return $next($request);
    }
}
