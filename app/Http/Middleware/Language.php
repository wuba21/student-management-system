<?php

namespace App\Http\Middleware;

use App\Http\Helpers\AppHelper;
use Closure;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class Language
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request $request
     * @param  \Closure                 $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $settings = AppHelper::getAppSettings(null, true);
        $defaultLocale = $settings['language'] ?? config('app.locale');
        $locale = Session::get('user_locale', $defaultLocale);

        if (!array_key_exists($locale, AppHelper::LANGUEAGES)) {
            $locale = config('app.locale');
        }

        //set user wise locale
        App::setLocale($locale);

        return $next($request);
    }
}
