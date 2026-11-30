<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * A deactivated account loses an already open customer session on its next
 * request. The admin panel keeps rejecting inactive users through
 * canAccessPanel() and shows its own 403.
 */
final class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Strict false: a freshly created model may not have the DB default
        // loaded yet, and only a stored inactive flag means "deactivated".
        if ($user !== null && $user->activo === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $locale = $request->route('locale');

            if (! is_string($locale) || ! in_array($locale, ['es', 'en'], true)) {
                $locale = config('app.locale');
            }

            return redirect()->route('login', ['locale' => $locale]);
        }

        return $next($request);
    }
}
