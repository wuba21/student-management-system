<?php

namespace App\Http\Middleware;

use Closure;
use App\Http\Helpers\AppHelper;
use App\SiteVisit;
use Illuminate\Support\Facades\Schema;


class Frontend
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle($request, Closure $next)
    {
        $appSettings = AppHelper::getAppSettings();

        if (!isset($appSettings['frontend_website']) or $appSettings['frontend_website'] == 0) {
            return redirect('login');
        }

        $this->recordSiteVisit($request);

        return $next($request);
    }

    protected function recordSiteVisit($request): void
    {
        if (!$request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return;
        }

        $ua = (string) $request->userAgent();
        if (SiteVisit::isBot($ua)) {
            return;
        }

        try {
            if (!Schema::hasTable('site_visits')) {
                return;
            }
            $today = now()->toDateString();
            $visitorHash = hash('sha256', ($request->ip() ?? '') . '|' . $ua . '|' . $today . '|' . config('app.key'));
            $path = '/' . ltrim($request->path(), '/');

            SiteVisit::create([
                'visited_date' => $today,
                'path' => substr($path, 0, 255),
                'visitor_hash' => $visitorHash,
                'browser' => SiteVisit::detectBrowser($ua),
                'device_type' => SiteVisit::detectDeviceType($ua),
                'user_agent' => substr($ua, 0, 255),
            ]);
        } catch (\Throwable $e) {
            // Never block public website pages if analytics logging fails
        }
    }
}
