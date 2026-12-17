<?php

namespace App\Http\ViewComposers;
use App\Http\Helpers\AppHelper;
use Illuminate\Contracts\View\View;

class ReportMasterComposer
{
    public function compose(View $view)
    {

        // get app settings
        $instituteSettings = AppHelper::getAppSettings('institute_settings');
        $instituteName = '';
        $instituteAddress = '';
        $logo = '';
        if($instituteSettings) {
            $instituteName = $instituteSettings['name'] ??  '';
            $instituteAddress = $instituteSettings['address'] ??  '';
            $logo = $instituteSettings['logo'] ??  '';
        }

        $backgroundColor = $this->normalizeLightColor(
            (string) AppHelper::getAppSettings('report_background_color'),
            '#ffffff',
            true
        );
        $textColor = $this->normalizeLightColor(
            (string) AppHelper::getAppSettings('report_text_color'),
            '#1e293b',
            false
        );

        $view->with('maintainer', 'wubante');
        $view->with('maintainer_url', 'https://github.com/wuba21/student-management-system');
        $view->with('majorVersion', '3');
        $view->with('minorVersion', '0');
        $view->with('patchVersion', '1');
        $view->with('suffixVersion', 'ce');
        $view->with('instituteName', $instituteName);
        $view->with('instituteAddress', $instituteAddress);
        $view->with('logo', $logo);
        $view->with('showLogo', AppHelper::getAppSettings('report_show_logo'));
        $view->with('background_color', $backgroundColor);
        $view->with('text_color', $textColor);

    }

    private function normalizeLightColor(string $value, string $default, bool $requireLight): string
    {
        $hex = trim($value);
        if (!preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $hex)) {
            return $default;
        }

        if (strlen($hex) === 4) {
            $hex = '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3];
        }

        $r = hexdec(substr($hex, 1, 2));
        $g = hexdec(substr($hex, 3, 2));
        $b = hexdec(substr($hex, 5, 2));
        $luminance = (0.2126 * $r) + (0.7152 * $g) + (0.0722 * $b);

        if ($requireLight && $luminance < 180) {
            return $default;
        }

        if (!$requireLight && $luminance > 200) {
            return $default;
        }

        return strtolower($hex);
    }
}