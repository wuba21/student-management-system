<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class SiteVisit extends Model
{
    protected $fillable = [
        'visited_date',
        'path',
        'visitor_hash',
        'browser',
        'device_type',
        'user_agent',
    ];

    protected $casts = [
        'visited_date' => 'date',
    ];

    public static function isBot(?string $userAgent): bool
    {
        if (!$userAgent) {
            return false;
        }
        return (bool) preg_match('/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|lighthouse/i', $userAgent);
    }

    public static function detectBrowser(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        if (stripos($ua, 'Edg/') !== false || stripos($ua, 'Edge/') !== false) {
            return 'Edge';
        }
        if (stripos($ua, 'OPR/') !== false || stripos($ua, 'Opera') !== false) {
            return 'Opera';
        }
        if (stripos($ua, 'Firefox/') !== false) {
            return 'Firefox';
        }
        if (stripos($ua, 'SamsungBrowser/') !== false) {
            return 'Samsung Internet';
        }
        if (stripos($ua, 'Chrome/') !== false && stripos($ua, 'Chromium') === false) {
            return 'Chrome';
        }
        if (stripos($ua, 'Safari/') !== false && stripos($ua, 'Chrome/') === false) {
            return 'Safari';
        }
        return 'Other';
    }

    public static function detectDeviceType(?string $userAgent): string
    {
        $ua = (string) $userAgent;
        if (preg_match('/ipad|tablet|playbook|silk/i', $ua)) {
            return 'Tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android.*mobile|opera mini/i', $ua)) {
            return 'Mobile';
        }
        return 'Desktop';
    }
}
