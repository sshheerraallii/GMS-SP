<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;

/**
 * V9-P1: picks the shell for this request.
 *
 * When the signed-in user is on the new look, resources/views-v2 is put in
 * FRONT of resources/views in the view finder. Any view that exists in
 * views-v2 wins; everything else falls through to the existing view,
 * unchanged. That is what lets screens be rebuilt one at a time instead of
 * all at once.
 *
 * On classic nothing is touched at all, so the existing look cannot be
 * affected by this feature.
 */
class ApplyUiTheme
{
    public const CLASSIC = 'classic';
    public const V2      = 'v2';

    public function handle(Request $request, Closure $next)
    {
        $theme = self::CLASSIC;

        $user = $request->user();

        if ($user && ($user->ui_theme ?? self::CLASSIC) === self::V2) {
            $theme = self::V2;

            if (!is_dir(resource_path('views-v2'))) {
                $theme = self::CLASSIC; // folder missing: fail back to the old look
            }
        }

        /*
         * The view finder is a singleton and caches which file each view name
         * resolved to. Prepending a path would leak into later requests
         * wherever the container is reused, and a name resolved once would
         * keep its old file. So set the full path list for this request and
         * drop the resolution cache, every time, both themes.
         */
        $finder = View::getFinder();
        $base   = array_values((array) config('view.paths', [resource_path('views')]));
        $paths  = $theme === self::V2 ? array_merge([resource_path('views-v2')], $base) : $base;

        if (method_exists($finder, 'setPaths')) {
            $finder->setPaths($paths);
        }
        $finder->flush();

        View::share('uiTheme', $theme);

        return $next($request);
    }
}
