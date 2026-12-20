<?php

namespace App\Http\Controllers\Frontend;

use App\ClassProfile;
use App\Event;
use App\Http\Controllers\Controller;
use App\SiteMeta;
use App\Slider;
use App\AboutContent;
use App\AboutSlider;
use App\TeacherProfile;
use App\Testimonial;
use Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;



class HomeController extends Controller
{
    public function home()
    {

        $sliders = Slider::orderBy('order','asc')->get()->take(10);

        $aboutContent = AboutContent::first();
        $aboutImages = AboutSlider::orderBy('order', 'asc')->get()->take(10);
        $ourService = SiteMeta::where('meta_key', 'our_service_text')->first();
        //for get request
        $statisticContent = SiteMeta::where('meta_key', 'statistic')->first();
        $statistic = null;
        if($statisticContent){
            $statistic = new \stdClass();
            $data = explode(',', $statisticContent->meta_value);
            $statistic->student = $data[0];
            $statistic->teacher = $data[1];
            $statistic->graduate = $data[2];
            $statistic->books = $data[3];
        }
        $testimonials = Testimonial::orderBy('order','asc')->get();


        return view('frontend.home', compact(
            'sliders',
            'aboutContent',
            'aboutImages',
            'ourService',
            'statistic',
            'testimonials'
        ));
    }

    /**
     * subscriber  manage
     * @return mixed
     */
    public function subscribe(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            $response = [
                'success' => false,
                'message' => 'Emails is invalid!'
            ];

            return $response;
        }

        $subscriber = SiteMeta::create([
            'meta_key' => 'subscriber',
            'meta_value' => $request->get('email')
            ]);
        $response = [
            'success' => true,
            'message' => 'Thank your for subscribing us.'
        ];

        return $response;


    }

    /* subscriber  manage
     * @return mixed
     */
    public function classProfile()
    {

        $profiles = ClassProfile::all();

        return view('frontend.class', compact('profiles'));

    }
    /* subscriber  manage
     * @return mixed
     */
    public function classDetails($name)
    {

        $profile = ClassProfile::where('slug',$name)->first();

        if (! $profile) {
            abort(404);
        }

        return view('frontend.class_details', compact('profile'));

    }

    /* Teacher  manage
     * @return mixed
     */
    public function teacherProfile()
    {

        $profiles = TeacherProfile::paginate((int) config('app.max_record_per_page_front', 10));

        return view('frontend.teacher', compact('profiles'));

    }

    /* Event  manage
     * @return mixed
     */
    public function event()
    {

        $events = Event::paginate((int) config('app.max_record_per_page_front', 10));

        return view('frontend.event', compact('events'));

    }
    /* Event  manage
     * @return mixed
     */
    public function eventDetails($slug)
    {

        $event = Event::where('slug',$slug)->first();
        if(!$event){
            abort(404);
        }

        return view('frontend.event_details', compact('event'));

    }
    /* Gallery
     * @return mixed
     */
    public function gallery()
    {
        //for get request
        $images = SiteMeta::where('meta_key','gallery')->paginate((int) config('app.max_record_per_page_front', 10));
        return view('frontend.gallery', compact('images'));

    }

    /* Contact Us
     * @return mixed
     */
    public function contactUs(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//

            $validator = Validator::make($request->all(), [
                'email' => 'required|email',
                'name' => 'required|min:2|max:255',
                'message' => 'required|min:5|max:500',
            ]);

            if ($validator->fails()) {
                $response = [
                    'info' => 'error',
                    'message' => 'Input is invalid! Check it again!'
                ];

                return response()->json($response);
            }

            //now send mail
            $institute = \Illuminate\Support\Facades\Schema::hasTable('app_metas')
                ? (\App\Http\Helpers\AppHelper::getAppSettings('institute_settings') ?? [])
                : [];
            $contactEmail = \Illuminate\Support\Facades\Schema::hasTable('site_metas')
                ? trim((string) SiteMeta::where('meta_key', 'contact_email')->value('meta_value'))
                : '';
            $instituteEmail = trim((string) ($institute['email'] ?? ''));
            $configEmail = trim((string) config('app.mail_receiver', 'wubante92@gmail.com'));

            $receiverEmail = collect([$contactEmail, $instituteEmail, $configEmail, 'wubante92@gmail.com'])
                ->first(function ($candidate) {
                    return $candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL);
                });

            $senderEmail = trim((string) $request->get('email'));
            $senderName = trim((string) $request->get('name'));
            $subjectText = trim((string) $request->get('subject', ''));
            if ($subjectText === '') {
                $subjectText = 'Contact Message';
            }

            $data = [
                'from' => $senderEmail,
                'name' => $senderName,
                'to' => $receiverEmail,
                'subject' => "[{$senderName}] {$subjectText}",
                'body' => (string) $request->get('message'),
            ];

            try {
                Mail::raw($data['body'], function ($message) use ($data) {
                    $message->to($data['to'])
                        ->replyTo($data['from'], $data['name'])
                        ->subject($data['subject']);
                });
            } catch (\Throwable $e) {
                report($e);

                return response()->json([
                    'info' => 'error',
                    'message' => 'Failed to send email right now. Please try again later.',
                ]);
            }

            $response = [
                'info' => 'success',
                'message' => 'Mail delivered to receiver. Will contact you soon.'
            ];

            return response()->json($response);


        }
        //for get request
        $institute = \App\Http\Helpers\AppHelper::getAppSettings('institute_settings') ?? [];
        $address = SiteMeta::where('meta_key', 'contact_address')->first();
        if (!$address && !empty($institute['address'])) {
            $address = (object) ['meta_value' => $institute['address']];
        }
        $phone = SiteMeta::where('meta_key', 'contact_phone')->first();
        if (!$phone && !empty($institute['phone_no'])) {
            $phone = (object) ['meta_value' => $institute['phone_no']];
        }
        $email = SiteMeta::where('meta_key', 'contact_email')->first();
        if (!$email && !empty($institute['email'])) {
            $email = (object) ['meta_value' => $institute['email']];
        }
        $latlong = SiteMeta::where('meta_key', 'contact_latlong')->first();
        return view('frontend.contact_us', compact('address', 'phone', 'email', 'latlong'));

    }

    /* FAQ
     * @return mixed
     */
    public function faq()
    {

        $faqs = SiteMeta::where('meta_key','faq')->get();
        return view('frontend.faq', compact('faqs'));

    }
    /* Timeline
     * @return mixed
     */
    public function timeline()
    {

        $timeline = SiteMeta::where('meta_key','timeline')->orderBy('id','desc')->get();
        return view('frontend.timeline', compact('timeline'));

    }
}
