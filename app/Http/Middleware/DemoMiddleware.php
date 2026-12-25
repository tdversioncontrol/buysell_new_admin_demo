<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\HelperService;

class DemoMiddleware {
    /**
     * Handle an incoming request.
     *
     * @param Request $request
     * @param Closure(Request): (Response|RedirectResponse) $next
     * @return RedirectResponse|JsonResponse
     */
    public function handle(Request $request, Closure $next) {
        $exclude_uri = array(
            '/user-signup',
            '/api/user-signup',
            '/logout',
            '/api/logout',
            '/api/manage-favourite',
            '/gemini/generate-description',
            '/gemini/generate-meta'
        );

        // This URI will not be accessible in Demo mode , regardless of any user
        $includeUri = array(
//            '/settings/store',
        );

        if (!config('app.demo_mode')) {
            return $next($request);
        }


        if ($request->routeIs('logout') || (in_array($request->getPathInfo(), $exclude_uri, true) && !in_array($request->getPathInfo(), $includeUri, true))) {
            return $next($request);
        }

        if (Auth::user() === null) {
            return $next($request);
        }

        // The separate full-access admin login keeps write permissions even in
        // demo mode. Only the demo admin account stays read-only for demo users.
        if (Auth::user()->hasRole('Super Admin') && ! HelperService::isDemoAdminUser(Auth::user())) {
            return $next($request);
        }

        if ($request->isMethod('get')) {
            return $next($request);
        }

        // Restrict the configured demo customer; ordinary customers retain access.
        if ((string) Auth::user()->mobile !== (string) config('app.demo_user_mobile') && Auth::user()->hasRole('User')) {
            return $next($request);
        }


        if ($request->is('api/*') || $request->ajax()) {
            return response()->json(array(
                'error'   => true,
                'message' => "This is not allowed in the Demo Version.",
                'code'    => 112
            ));
        }

        return redirect()->back()->withErrors([
            'message' => "This is not allowed in the Demo Version"
        ]);
    }
}
