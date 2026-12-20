<?php

namespace App\Http\ViewComposers;
use App\Event;
use App\Http\Helpers\AppHelper;
use App\SiteMeta;
use Illuminate\Contracts\View\View;

class FrontendMasterComposer
{
    public function compose(View $view)
    {
        //get site meta values
        $metas = AppHelper::getSiteMetas();
        $institute = AppHelper::getAppSettings('institute_settings') ?? [];

        $GA_TRACKING_ID = isset($metas['ga_tracking_id']) ? $metas['ga_tracking_id'] : null;

        $siteInfo = [
            'address' => !empty($metas['contact_address']) ? $metas['contact_address'] : ($institute['address'] ?? ''),
            'phone' => !empty($metas['contact_phone']) ? $metas['contact_phone'] : ($institute['phone_no'] ?? ''),
            'email' => !empty($metas['contact_email']) ? $metas['contact_email'] : ($institute['email'] ?? 'wubante92@gmail.com'),
            'name' => !empty($institute['name']) ? $institute['name'] : 'TINISHU METTI HIGH SCHOOL',
            'short_name' => !empty($institute['short_name']) ? $institute['short_name'] : 'METTI',
            'logo' => '',
            'logo2x' => '',
            'favicon' => '',
            'facebook' => '',
            'instagram' => '',
            'twitter' => '',
            'youtube' => '',
            'website_link' => $institute['website_link'] ?? url('/'),
        ];
        $upComingEvent = AppHelper::getUpcommingEvent();
        $settings = AppHelper::getWebsiteSettings();
        $info = null;
        if($settings){
            $info = json_decode($settings->meta_value);
            if (!empty($info->name)) {
                $siteInfo['name'] = $info->name;
            }
            if (!empty($info->short_name)) {
                $siteInfo['short_name'] = $info->short_name;
            }
            $siteInfo['logo'] = $info->logo ?? null;
            $siteInfo['logo2x'] = $info->logo2x ?? null;
            $siteInfo['favicon'] = $info->favicon ?? null;
            $siteInfo['facebook'] = trim((string) ($info->facebook ?? ''));
            $siteInfo['instagram'] = trim((string) ($info->instagram ?? ''));
            $siteInfo['twitter'] = trim((string) ($info->twitter ?? ''));
            $siteInfo['youtube'] = trim((string) ($info->youtube ?? ''));
        }

        if (!empty($siteInfo['logo']) && file_exists(public_path('storage/site/' . $siteInfo['logo']))) {
            $siteInfo['logo_url'] = asset('storage/site/' . $siteInfo['logo']);
        } elseif (!empty($institute['logo']) && file_exists(public_path('storage/logo/' . $institute['logo']))) {
            $siteInfo['logo_url'] = asset('storage/logo/' . $institute['logo']);
        } else {
            $siteInfo['logo_url'] = asset('frontend/img/logo.png');
        }

        if (!empty($siteInfo['favicon']) && file_exists(public_path('storage/site/' . $siteInfo['favicon']))) {
            $siteInfo['favicon_url'] = asset('storage/site/' . $siteInfo['favicon']);
        } else {
            $siteInfo['favicon_url'] = AppHelper::instituteAsset('favicon', 'images/favicon.png');
        }


        $view->with('maintainer', 'wubante');
        $view->with('maintainer_url', 'https://github.com/wuba21/student-management-system');
        $view->with('siteInfo', $siteInfo);
        $view->with('event', $upComingEvent);
        $view->with('GA_TRACKING_ID', $GA_TRACKING_ID);
    }
}