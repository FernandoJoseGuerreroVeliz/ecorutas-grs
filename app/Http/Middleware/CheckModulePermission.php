<?php

namespace App\Http\Middleware;

use App\Support\PermissionCatalog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckModulePermission
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        // Si el usuario fue desactivado, cerrar su sesión inmediatamente
        if (($user->estado ?? 'Activo') === 'Inactivo') {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Su cuenta se encuentra inactiva.',
                ], 403);
            }

            return redirect()->route('login');
        }

        $routeName = $request->route()?->getName();
        $required = PermissionCatalog::requiredPermissionsForRequest($routeName, $request->method());

        if (empty($required) || $user->hasAnyPermission($required)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => 'No cuenta con los permisos necesarios para realizar esta acción.',
            ], 403);
        }

        $fallbackRoute = $user->firstAccessibleRouteName();
        if ($fallbackRoute && $fallbackRoute !== $routeName) {
            return redirect()->route($fallbackRoute);
        }

        return redirect()->route('profile.show');
    }
}

