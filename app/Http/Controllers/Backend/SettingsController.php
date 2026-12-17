<?php

namespace App\Http\Controllers\Backend;

use App\AcademicYear;
use App\Grade;
use App\Http\Helpers\AppHelper;
use App\Services\EthiopianPaymentGatewayService;
use App\Services\SmsNotificationService;
use App\SmsGatewaySetting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\AppMeta;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client as TwilioClient;

class SettingsController extends Controller
{
    public function smsGateway(Request $request)
    {
        if ($request->isMethod('post')) {
            $existingSettings = SmsGatewaySetting::find(1);
            $hasProviderCols = Schema::hasColumn('sms_gateway_settings', 'provider');
            $provider = $hasProviderCols
                ? strtolower((string) $request->input('provider', $existingSettings->provider ?? 'twilio'))
                : 'twilio';

            if (!array_key_exists($provider, SmsNotificationService::PROVIDERS)) {
                $provider = 'twilio';
            }

            $rules = [
                'provider' => 'nullable|in:twilio,afromessage,custom_http',
                'auth_token' => $existingSettings && $existingSettings->auth_token
                    ? 'nullable|string|max:255'
                    : 'required|string|max:255',
                'enabled' => 'nullable|boolean',
            ];

            if ($provider === 'twilio') {
                $rules['account_sid'] = ['required', 'string', 'regex:/^AC[a-f0-9]{32}$/i'];
                $rules['from_number'] = ['required', 'string', 'regex:/^\+[1-9][0-9]{1,14}$/'];
            } elseif ($provider === 'afromessage') {
                $rules['account_sid'] = 'nullable|string|max:34';
                $rules['from_number'] = 'nullable|string|max:16';
                $rules['sender_id'] = 'required|string|max:60';
                $rules['api_url'] = 'nullable|url|max:255';
            } else {
                $rules['account_sid'] = 'nullable|string|max:34';
                $rules['from_number'] = 'nullable|string|max:16';
                $rules['sender_id'] = 'nullable|string|max:60';
                $rules['api_url'] = 'required|url|max:255';
            }

            $validator = Validator::make($request->only([
                'provider',
                'account_sid',
                'auth_token',
                'from_number',
                'sender_id',
                'api_url',
                'enabled',
            ]), $rules);

            if ($validator->fails()) {
                return redirect()->route('settings.sms_gateway')->withErrors($validator)->withInput();
            }

            $settings = $existingSettings;
            if (!$settings) {
                $settings = new SmsGatewaySetting();
                $settings->id = 1;
            }

            $settings->account_sid = trim((string) $request->input('account_sid', '')) ?: ($provider === 'twilio' ? '' : strtoupper($provider));
            if ($request->filled('auth_token')) {
                $settings->auth_token = Crypt::encrypt($request->input('auth_token'));
            }
            $settings->from_number = trim((string) $request->input('from_number', ''));
            if ($hasProviderCols) {
                $settings->provider = $provider;
                $settings->sender_id = trim((string) $request->input('sender_id', '')) ?: null;
                $settings->api_url = trim((string) $request->input('api_url', '')) ?: null;
            }
            $settings->enabled = $request->has('enabled');
            $settings->save();

            return redirect()->route('settings.sms_gateway')->with('success', (SmsNotificationService::PROVIDERS[$provider] ?? 'SMS') . ' settings saved.');
        }

        $settings = SmsGatewaySetting::find(1);

        return view('backend.settings.sms_gateway', [
            'providers' => SmsNotificationService::PROVIDERS,
            'smsGateway' => [
                'provider' => $settings && isset($settings->provider) ? $settings->provider : 'twilio',
                'account_sid' => $settings ? $settings->account_sid : '',
                'from_number' => $settings ? $settings->from_number : '',
                'sender_id' => $settings && isset($settings->sender_id) ? $settings->sender_id : '',
                'api_url' => $settings && isset($settings->api_url) ? $settings->api_url : '',
                'enabled' => $settings ? (bool) $settings->enabled : false,
                'has_auth_token' => $settings && $settings->auth_token,
            ],
        ]);
    }

    public function testSmsGateway(Request $request, SmsNotificationService $smsService)
    {
        $validator = Validator::make($request->only('test_phone'), [
            'test_phone' => ['required', 'string', 'regex:/^\+[1-9][0-9]{1,14}$/'],
        ]);

        if ($validator->fails()) {
            return redirect()->route('settings.sms_gateway')->withErrors($validator);
        }

        $settings = SmsGatewaySetting::find(1);
        if (!$settings || !$settings->enabled || !$settings->auth_token) {
            return redirect()->route('settings.sms_gateway')
                ->with('error', 'Save and enable SMS gateway settings before sending a test message.');
        }

        $provider = strtolower((string) ($settings->provider ?? 'twilio'));
        if ($provider !== 'twilio') {
            $result = $smsService->send(
                $request->input('test_phone'),
                'SMS gateway test from ' . config('app.name') . '.'
            );

            return empty($result['sent'])
                ? redirect()->route('settings.sms_gateway')->with('error', 'SMS delivery failed (' . ($result['reason'] ?? 'unknown') . '). Check API token, URL, and sender settings.')
                : redirect()->route('settings.sms_gateway')->with('success', 'Test SMS sent successfully.');
        }

        if (!function_exists('curl_init')) {
            return redirect()->route('settings.sms_gateway')
                ->with('error', 'The PHP cURL extension is required to send SMS messages.');
        }

        try {
            $authToken = Crypt::decrypt($settings->auth_token);
        } catch (\Illuminate\Contracts\Encryption\DecryptException $exception) {
            Log::error('Unable to decrypt saved Twilio credentials.');

            return redirect()->route('settings.sms_gateway')
                ->with('error', 'Saved Twilio credentials cannot be decrypted. Save the Auth Token again.');
        }

        try {
            $client = new TwilioClient($settings->account_sid, $authToken);
            $client->messages->create($request->input('test_phone'), [
                'from' => $settings->from_number,
                'body' => 'SMS gateway test from ' . config('app.name') . '.',
            ]);
        } catch (TwilioException $exception) {
            Log::error('Twilio test SMS failed: ' . $exception->getMessage());

            return redirect()->route('settings.sms_gateway')
                ->with('error', 'Twilio could not send the test SMS. Check the credentials, sender number, and recipient.');
        } catch (\ErrorException $exception) {
            Log::error('Twilio test SMS transport failed: ' . $exception->getMessage());

            return redirect()->route('settings.sms_gateway')
                ->with('error', 'Twilio could not be reached. Check the server connection and try again.');
        }

        return redirect()->route('settings.sms_gateway')->with('success', 'Test SMS sent successfully.');
    }

    public function paymentGateways(Request $request, EthiopianPaymentGatewayService $gatewayService)
    {
        if ($request->isMethod('post')) {
            $request->validate([
                'chapa_secret_key' => 'nullable|string|max:255',
                'chapa_webhook_secret' => 'nullable|string|max:255',
                'chapa_base_url' => 'nullable|url|max:255',
                'telebirr_app_id' => 'nullable|string|max:120',
                'telebirr_short_code' => 'nullable|string|max:60',
                'telebirr_app_key' => 'nullable|string|max:255',
                'telebirr_webhook_secret' => 'nullable|string|max:255',
                'telebirr_base_url' => 'nullable|url|max:255',
            ]);

            $existing = AppHelper::getAppSettings('payment_gateway_settings');
            if (!is_array($existing)) {
                $existing = [];
            }

            $payload = [
                'chapa_enabled' => $request->has('chapa_enabled'),
                'chapa_base_url' => trim((string) $request->input('chapa_base_url', 'https://api.chapa.co/v1')) ?: 'https://api.chapa.co/v1',
                'chapa_secret_key' => $request->filled('chapa_secret_key')
                    ? Crypt::encrypt($request->input('chapa_secret_key'))
                    : ($existing['chapa_secret_key'] ?? null),
                'chapa_webhook_secret' => $request->filled('chapa_webhook_secret')
                    ? Crypt::encrypt($request->input('chapa_webhook_secret'))
                    : ($existing['chapa_webhook_secret'] ?? null),
                'telebirr_enabled' => $request->has('telebirr_enabled'),
                'telebirr_app_id' => trim((string) $request->input('telebirr_app_id', '')),
                'telebirr_short_code' => trim((string) $request->input('telebirr_short_code', '')),
                'telebirr_base_url' => trim((string) $request->input('telebirr_base_url', 'https://app.ethiomobilemoney.et:2121')) ?: 'https://app.ethiomobilemoney.et:2121',
                'telebirr_app_key' => $request->filled('telebirr_app_key')
                    ? Crypt::encrypt($request->input('telebirr_app_key'))
                    : ($existing['telebirr_app_key'] ?? null),
                'telebirr_webhook_secret' => $request->filled('telebirr_webhook_secret')
                    ? Crypt::encrypt($request->input('telebirr_webhook_secret'))
                    : ($existing['telebirr_webhook_secret'] ?? null),
            ];

            AppMeta::updateOrCreate(
                ['meta_key' => 'payment_gateway_settings'],
                ['meta_value' => json_encode($payload)]
            );
            Cache::forget('app_settings');

            return redirect()->route('settings.payment_gateways')->with('success', 'Online payment gateway settings saved.');
        }

        return view('backend.settings.payment_gateways', [
            'gatewayConfig' => $gatewayService->getConfig(),
            'configuredGateways' => $gatewayService->configuredGateways(),
        ]);
    }

    /**
     * institute setting section content manage
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function institute(Request $request)
    {


        //for save on POST request
        if ($request->isMethod('post')) {

            //validate form
            $messages = [
                'logo.max' => 'The :attribute size must be under 1MB.',
                'logo_small.max' => 'The :attribute size must be under 512kb.',
                'logo.dimensions' => 'The :attribute dimensions max be 230 X 50.',
                'logo_small.dimensions' => 'The :attribute dimensions max be 50 X 50.',
                'favicon.max' => 'The :attribute size must be under 512kb.',
                'favicon.dimensions' => 'The :attribute dimensions must be 32 X 32.',
            ];

            $rules = [
                'name' => 'required|min:5|max:255',
                'short_name' => 'required|min:3|max:255',
                'logo' => 'mimes:jpeg,jpg,png|max:1024|dimensions:max_width=230,max_height=50',
                'logo_small' => 'mimes:jpeg,jpg,png|max:512|dimensions:max_width=50,max_height=50',
                'favicon' => 'mimes:png|max:512|dimensions:min_width=32,min_height=32,max_width=32,max_height=32',
                'establish' => 'min:4|max:255',
                'website_link' => 'max:255',
                'email' => 'nullable|email|max:255',
                'phone_no' => 'required|min:8|max:255',
                'address' => 'required|max:500',
//                'language' => 'required|min:2',
                'board_name' => 'nullable|max:255',
                'weekends' => 'required|array',
                'morning_start' => 'required|max:8|min:7',
                'morning_end' => 'required|max:8|min:7',
                'day_start' => 'required|max:8|min:7',
                'day_end' => 'required|max:8|min:7',
                'evening_start' => 'required|max:8|min:7',
                'evening_end' => 'required|max:8|min:7',
                'institute_type' => 'required|integer',
                'result_default_grade_id' => 'required|integer',
                'START_DAY_OF_WEEK' => 'required|integer',
                'END_DAY_OF_WEEK' => 'required|integer',

            ];

            if(AppHelper::getInstituteCategory() != 'college') {
                $rules[ 'academic_year'] ='required|integer';
            }
            $this->validate($request, $rules, $messages);

            if($request->get('START_DAY_OF_WEEK') == $request->get('END_DAY_OF_WEEK')){
                return redirect()->back()->with('error','Start and End day of week can\'t be same')->withInput();
            }


            $imageFields = [
                'logo' => 'oldLogo',
                'logo_small' => 'oldLogoSmall',
                'favicon' => 'oldFavicon',
            ];
            foreach ($imageFields as $field => $oldField) {
                $oldFile = trim((string) $request->get($oldField, ''));
                if ($request->hasFile($field)) {
                    $storagepath = $request->file($field)->store('public/logo');
                    $data[$field] = basename($storagepath);

                    // If file changes then delete old one.
                    if ($oldFile !== '') {
                        Storage::delete('public/logo/' . $oldFile);
                    }
                } elseif ($oldFile !== '') {
                    $data[$field] = $oldFile;
                }
            }


            $data['name'] = $request->get('name');
            $data['short_name'] = $request->get('short_name');
            $data['establish'] = $request->get('establish');
            $data['website_link'] = $request->get('website_link');
            $data['email'] = $request->get('email');
            $data['phone_no'] = $request->get('phone_no');
            $data['address'] = $request->get('address');

            //now crate
            AppMeta::updateOrCreate(
                ['meta_key' => 'institute_settings'],
                ['meta_value' => json_encode($data)]
            );


            if(AppHelper::getInstituteCategory() != 'college') {
                AppMeta::updateOrCreate(
                    ['meta_key' => 'academic_year'],
                    ['meta_value' => $request->get('academic_year', 0)]
                );
            }

            AppMeta::updateOrCreate(
                ['meta_key' => 'frontend_website'],
                ['meta_value' => $request->has('frontend_website') ? 1 : 0]
            );
            AppMeta::updateOrCreate(
                ['meta_key' => 'language'],
                ['meta_value' => $request->get('language', 'en')]
            );
            AppMeta::updateOrCreate(
                ['meta_key' => 'disable_language'],
                ['meta_value' => $request->has('disable_language') ? 1 : 0]
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'institute_type'],
                ['meta_value' => $request->get('institute_type', 1)]
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'board_name'],
                ['meta_value' => $request->get('board_name', '')]
            );

            $shiftData = [
                'Morning' => [
                    'start' => strtolower($request->get('morning_start','12:00 am')),
                    'end' => strtolower($request->get('morning_end','12:00 am')),
                ],
                'Day' => [
                    'start' => strtolower($request->get('day_start','12:00 am')),
                    'end' => strtolower($request->get('day_end','12:00 am')),
                ],
                'Evening' => [
                    'start' => strtolower($request->get('evening_start','12:00 am')),
                    'end' => strtolower($request->get('evening_end','12:00 am')),
                ]
            ];

            AppMeta::updateOrCreate(
                ['meta_key' => 'shift_data'],
                ['meta_value' => json_encode($shiftData)]
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'weekends'],
                ['meta_value' => json_encode($request->get('weekends',[]))]
            );
            AppMeta::updateOrCreate(
                ['meta_key' => 'week_start_day'],
                ['meta_value' => trim($request->get('START_DAY_OF_WEEK'))]
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'week_end_day'],
                ['meta_value' => trim($request->get('END_DAY_OF_WEEK'))]
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'result_default_grade_id'],
                ['meta_value' => $request->get('result_default_grade_id', 0)]
            );


            Cache::forget('app_settings');
            //invalid dashboard cache
            Cache::forget('studentCount');
            Cache::forget('student_count_by_class');
            Cache::forget('student_count_by_section');
            Cache::put('default_academic_year', $request->get('academic_year', 0));

            //now notify the admins about this record
            $msg = "Institute settings updated by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            return redirect()->route('settings.institute')->with('success', 'Setting updated!');
        }

        //for get request
        $settings = AppMeta::where('meta_key', 'institute_settings')->select('meta_key','meta_value')->first();
        $info = null;
        if($settings) {
            $info = json_decode($settings->meta_value);
        }


        $settings = AppMeta::select('meta_key','meta_value')->get();

        $metas = [];
        foreach ($settings as $setting){
            $metas[$setting->meta_key] = $setting->meta_value;
        }


        //if its college then no need to setup up default academic year
        $academic_years = [];
        $academic_year = 0;
        if(AppHelper::getInstituteCategory() != 'college') {
            $academic_years = AcademicYear::where('status', '1')->orderBy('id', 'desc')->pluck('title', 'id');
            $academic_year = isset($metas['academic_year']) ? $metas['academic_year'] : 0;
        }

        $frontend_website = isset($metas['frontend_website']) ? $metas['frontend_website'] : 0;
        $language = isset($metas['language']) ? $metas['language'] : 'en';
        $disable_language = isset($metas['disable_language']) ? $metas['disable_language'] : 1;
        $institute_type = isset($metas['institute_type']) ? $metas['institute_type'] : 1;

        $weekends = isset($metas['weekends']) ? json_decode($metas['weekends'], true) : [-1];
        //format shifting data
        if(isset($metas['shift_data'])) {
            $shiftData = json_decode($metas['shift_data'], true);
            $formatedShiftData = [];
            foreach ($shiftData as $shift => $times){
                $formatedShiftData[$shift] = [
                    'start' => Carbon::parse($times['start'])->format('h:i a'),
                    'end' => Carbon::parse($times['end'])->format('h:i a')
                ];
            }

            $metas['shift_data'] = $formatedShiftData;
        }


        //result settings
        $grades = Grade::pluck('name', 'id')->prepend('None',0);
        $grade_id = $metas['result_default_grade_id'] ?? 0;

        $START_DAY_OF_WEEK  = $metas['week_start_day'] ?? null;
        $END_DAY_OF_WEEK  = $metas['week_end_day'] ?? null;


        return view(
            'backend.settings.institute', compact(
                'info',
                'academic_years',
                'academic_year',
                'weekends',
                'grades',
                'grade_id',
                'frontend_website',
                'disable_language',
                'institute_type',
                'language',
                'metas',
                'START_DAY_OF_WEEK',
                'END_DAY_OF_WEEK'
            )
        );
    }

    /**
     * report settings  manage
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function report(Request $request)
    {

        //for save on POST request
        if ($request->isMethod('post')) {

            //validate form
            $messages = [
                'ms_log.max' => 'Logo must be under 512kb.',
                'ms_log.dimensions' => 'Logo size must be 150x110.',
                'ms_watermark.max' => 'Watermark must be under 1mb.',
                'ms_watermark.dimensions' => 'Watermark size must be 649x918.',
                'ms_title.max' => 'Institute name must be under 512kb.',
                'ms_title.dimensions' => 'Institute name size must be 428x92.',
            ];
            $rules = [
                'background_color' => 'nullable|max:255',
                'text_color' => 'nullable|max:255'

            ];
            $this->validate($request, $rules, $messages);


            //now crate
            if($request->has('show_logo')){
                AppMeta::updateOrCreate(
                    ['meta_key' => 'report_show_logo'],
                    ['meta_value' => 1]
                );
            }
            else{
                AppMeta::updateOrCreate(
                    ['meta_key' => 'report_show_logo'],
                    ['meta_value' => 0]
                );
            }

            AppMeta::updateOrCreate(
                ['meta_key' => 'report_background_color'],
                ['meta_value' => $request->get('background_color') ?: '#ffffff']
            );

            AppMeta::updateOrCreate(
                ['meta_key' => 'report_text_color'],
                ['meta_value' => $request->get('text_color') ?: '#1e293b']
            );

            Cache::forget('app_settings');

            //now notify the admins about this record
            $msg = "Report settings updated by ".auth()->user()->name;
            $nothing = AppHelper::sendNotificationToAdmins('info', $msg);
            // Notification end

            return redirect()->route('settings.report')->with('success', 'Report setting updated!');
        }

        //for get request
        $settings = AppMeta::where('meta_key', 'like', '%report_%')->select('meta_key','meta_value')->get();
        $metas = [];
        foreach ($settings as $setting){
            $metas[$setting->meta_key] = $setting->meta_value;
        }

        $show_logo  = $metas['report_show_logo'] ?? 0;

        return view('backend.settings.report', compact('metas','show_logo'));
    }


}
