<?php

namespace App\Http\Controllers\Backend;


use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use App\AboutContent;
use App\AboutSlider;
use App\Event;
use App\SiteMeta;
use App\SiteVisit;
use App\Testimonial;
use App\Http\Helpers\AppHelper;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;



class SiteController extends Controller
{
    /**
     * Show site dashboard.
     *
     * @return Response
     */
    public function dashboard()
    {
        $subscribers = Schema::hasTable('site_metas') ? SiteMeta::where('meta_key', 'subscriber')->count() : 0;
        $photos = Schema::hasTable('site_metas') ? SiteMeta::where('meta_key', 'gallery')->count() : 0;
        $events = Schema::hasTable('events') ? Event::count() : 0;

        $totalVisitors = 0;
        $totalPageViews = 0;
        $activeUsers = 0;
        $weekLabels = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
        $thisWeekData = array_fill(0, 7, 0);
        $lastWeekData = array_fill(0, 7, 0);
        $monthLabels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $thisYearData = array_fill(0, 12, 0);
        $lastYearData = array_fill(0, 12, 0);
        $browserStats = collect();
        $topPages = collect();
        $deviceStats = collect();

        if (Schema::hasTable('site_visits')) {
            $totalPageViews = SiteVisit::count();
            $totalVisitors = SiteVisit::distinct('visitor_hash')->count('visitor_hash');
            $activeUsers = SiteVisit::where('created_at', '>=', now()->subMinutes(15))
                ->distinct('visitor_hash')
                ->count('visitor_hash');

            // This Week vs Last Week (Sun..Sat)
            $thisWeekStart = Carbon::now()->startOfWeek(Carbon::SUNDAY)->toDateString();
            $thisWeekEnd = Carbon::now()->endOfWeek(Carbon::SATURDAY)->toDateString();
            $lastWeekStart = Carbon::now()->subWeek()->startOfWeek(Carbon::SUNDAY)->toDateString();
            $lastWeekEnd = Carbon::now()->subWeek()->endOfWeek(Carbon::SATURDAY)->toDateString();

            $thisWeekCounts = SiteVisit::whereBetween('visited_date', [$thisWeekStart, $thisWeekEnd])
                ->select('visited_date', DB::raw('COUNT(*) as total'))
                ->groupBy('visited_date')
                ->pluck('total', 'visited_date');

            $lastWeekCounts = SiteVisit::whereBetween('visited_date', [$lastWeekStart, $lastWeekEnd])
                ->select('visited_date', DB::raw('COUNT(*) as total'))
                ->groupBy('visited_date')
                ->pluck('total', 'visited_date');

            for ($i = 0; $i < 7; $i++) {
                $dThis = Carbon::parse($thisWeekStart)->addDays($i)->toDateString();
                $dLast = Carbon::parse($lastWeekStart)->addDays($i)->toDateString();
                $thisWeekData[$i] = (int) ($thisWeekCounts[$dThis] ?? 0);
                $lastWeekData[$i] = (int) ($lastWeekCounts[$dLast] ?? 0);
            }

            // This Year vs Last Year (Jan..Dec)
            $thisYear = (int) now()->year;
            $lastYear = $thisYear - 1;
            $yearlyRows = SiteVisit::whereYear('visited_date', '>=', $lastYear)
                ->get(['visited_date', 'visitor_hash']);

            $yearBuckets = [
                $thisYear => array_fill(1, 12, []),
                $lastYear => array_fill(1, 12, []),
            ];
            foreach ($yearlyRows as $row) {
                $dt = Carbon::parse($row->visited_date);
                $y = (int) $dt->year;
                $m = (int) $dt->month;
                if (isset($yearBuckets[$y][$m])) {
                    $yearBuckets[$y][$m][$row->visitor_hash] = true;
                }
            }
            for ($m = 1; $m <= 12; $m++) {
                $thisYearData[$m - 1] = count($yearBuckets[$thisYear][$m]);
                $lastYearData[$m - 1] = count($yearBuckets[$lastYear][$m]);
            }

            // Top Browsers by pageview
            $browserStats = SiteVisit::select('browser', DB::raw('COUNT(*) as total'))
                ->groupBy('browser')
                ->orderByDesc('total')
                ->limit(8)
                ->get();

            // Top Pages by pageview
            $topPages = SiteVisit::select('path', DB::raw('COUNT(*) as total'))
                ->groupBy('path')
                ->orderByDesc('total')
                ->limit(6)
                ->get();

            // Device breakdown
            $deviceStats = SiteVisit::select('device_type', DB::raw('COUNT(*) as total'))
                ->groupBy('device_type')
                ->orderByDesc('total')
                ->get();
        }

        return view('backend.site.dashboard', compact(
            'subscribers',
            'photos',
            'events',
            'totalVisitors',
            'totalPageViews',
            'activeUsers',
            'weekLabels',
            'thisWeekData',
            'lastWeekData',
            'monthLabels',
            'thisYearData',
            'lastYearData',
            'browserStats',
            'topPages',
            'deviceStats'
        ));
    }

    /**
     * About section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function aboutContent(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'why_content' => 'required|min:5|max:500',
                'key_point_1_title' => 'required|min:5|max:100',
                'key_point_1_content' => 'required',
                'key_point_2_title' => 'max:100',
                'key_point_3_title' => 'max:100',
                'key_point_4_title' => 'max:100',
                'key_point_5_title' => 'max:100',
                'about_us' => 'required|min:50|max:500',
                'who_we_are' => 'required|min:100|max:1000',
                'intro_video_embed_code' => 'required',
                'video_site_link' => 'max:500',

            ]);

            $payload = $request->all();
            foreach ([
                'key_point_1_content',
                'key_point_2_content',
                'key_point_3_content',
                'key_point_4_content',
                'key_point_5_content',
                'intro_video_embed_code',
            ] as $htmlField) {
                if (array_key_exists($htmlField, $payload)) {
                    $payload[$htmlField] = \App\Services\HtmlSanitizer::clean($payload[$htmlField]);
                }
            }

            //now crate or update model
           $content = AboutContent::updateOrCreate(
                ['id' => 1],
                $payload
            );
            return redirect()->route('site.about_content')->with('success', 'Contents saved!');
        }

        //for get request
        $content = AboutContent::first();
        return view('backend.site.home.about.content', compact('content'));
    }

  /**
     * About section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function aboutContentImage(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $messages = [
                'image.max' => 'The :attribute size must be under 2MB.',
                'image.dimensions' => 'The :attribute dimensions must be minimum 570 X 380.',
            ];
            $this->validate($request, [
                'image' => 'mimes:jpeg,jpg,png|max:2048|dimensions:min_width=570,min_height=380',
            ]);

            $storagepath = $request->file('image')->store('public/about');
            $fileName = basename($storagepath);

            $data = $request->all();
            $data['image'] = $fileName;
            AboutSlider::create($data);

            return redirect()->route('site.about_content_image')->with('success', 'Image uploaded');
        }

        //for get request
        $images = AboutSlider::orderBy('order', 'asc')->get();
        if(count($images)>10){
            Session::flash('warning','Don\'t add more than 10 image for better site performance!');
        }
        return view('backend.site.home.about.image', compact('images'));
    }

    /**
     * About section content image delete
     * @return array
     */
    public function aboutContentImageDelete($id)
    {

        $image = AboutSlider::findOrFail($id);
        Storage::delete('/public/about/' . $image->image);
        $image->delete();

        return [
            'success' => true,
            'message' => 'Image deleted!'
        ];
    }

    /**
     * service content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function serviceContent(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'meta_value' => 'required|min:5|max:500'

            ]);

            //now crate or update model
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'our_service_text'],
                $request->all()
            );
            return redirect()->route('site.service')->with('success', 'Contents saved!');
        }

        //for get request
        $content = SiteMeta::where('meta_key', 'our_service_text')->first();
        return view('backend.site.home.service', compact('content'));
    }


    /**
     * service content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function statisticContent(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'student' => 'required|numeric|min:1',
                'teacher' => 'required|numeric|min:1',
                'graduate' => 'required|numeric|min:1',
                'books' => 'required|numeric|min:1'

            ]);



            $values = $request->get('student').','.$request->get('teacher').','.$request->get('graduate').','.$request->get('books');



            //now crate or update model
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'statistic'],
                ['meta_value' => $values]
            );
            return redirect()->route('site.statistic')->with('success', 'Contents saved!');
        }

        //for get request
        $statistic = SiteMeta::where('meta_key', 'statistic')->first();
        $content = null;
        if($statistic){
            $content = new \stdClass();
            $data = explode(',', $statistic->meta_value);
            $content->student = $data[0];
            $content->teacher = $data[1];
            $content->graduate = $data[2];
            $content->books = $data[3];
        }

        return view('backend.site.home.statistic', compact('content'));
    }



    /**
     * testimonials  manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function testimonialIndex(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'hiddenId' => 'required|integer',

            ]);

            $test = Testimonial::findOrFail($request->get('hiddenId'));
            $test->delete();


            return redirect()->route('site.testimonial')->with('success', 'Contents deleted!');
        }

        //for get request
        $testimonials = Testimonial::all();


        return view('backend.site.home.testimonial.list', compact('testimonials'));
    }

    /**
     * testimonials  manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function testimonialCreate(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            $messages = [
                'photo.max' => 'The :attribute size must be under 2MB.',
                'photo.dimensions' => 'The :attribute dimensions must be minimum 94 X 94.',
            ];
            $this->validate($request, [
                'writer' => 'required|min:5|max:255',
                'comments' => 'required',
                'photo' => 'mimes:jpeg,jpg,png|max:2048|dimensions:min_width=94,min_height=94',


            ]);
            $data = $request->all();
            if($request->hasFile('photo')){
                $storagepath = $request->file('photo')->store('public/testimonials');
                $fileName = basename($storagepath);
                $data['avatar'] = $fileName;

            }

            Testimonial::create($data);

            return redirect()->route('site.testimonial_create')->with('success', 'Testimonial added!');
        }

        //for get request
        $testimonials = Testimonial::all();


        return view('backend.site.home.testimonial.add', compact('testimonials'));
    }

    /**
     * subscriber  manage
     * @return mixed
     */
    public function subscribe(Request $request)
    {
        //for get request
        $subscribers = SiteMeta::where('meta_key', 'subscriber')->get();
        return view('backend.site.home.subscribers', compact('subscribers'));
    }


    /**
     * About gallery content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function gallery()
    {


        //for get request
        $images = SiteMeta::where('meta_key','gallery')->paginate((int) config('app.max_record_per_page', 25));

        return view('backend.site.gallery.content', compact('images'));
    }
    /**
     * About gallery content add
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function galleryAdd(Request $request)
    {

        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $messages = [
                'image.max' => 'The :attribute size must be under 2MB.',
            ];
            $this->validate($request, [
                'image' => 'mimes:jpeg,jpg,png|max:2048',
            ]);

            $storagepath = $request->file('image')->store('public/gallery');
            $fileName = basename($storagepath);

            //now crate
            SiteMeta::create(
                [
                    'meta_key' => 'gallery',
                    'meta_value' => $fileName
                ]
            );

            return redirect()->route('site.gallery_image')->with('success', 'Image uploaded');
        }

        return view('backend.site.gallery.image');
    }

    /**
     * About gallery content image delete
     * @return array
     */
    public function galleryDelete($id)
    {

        $image = SiteMeta::findOrFail($id);
        Storage::delete('/public/gallery/' . $image->meta_value);
        $image->delete();

        return [
            'success' => true,
            'message' => 'Image deleted!'
        ];
    }


    /**
     * contact us manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function contactUs(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {//
            $this->validate($request, [
                'address' => 'required|min:5|max:500',
                'phone_no' => 'required|min:5|max:500',
                'email' => 'required|email|min:5|max:500',
                'latlong' => 'required|min:5|max:500',

            ]);

            //now crate or update model
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'contact_address'],
                [ 'meta_value' => $request->get('address')]
            );
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'contact_phone'],
                [ 'meta_value' => $request->get('phone_no')]
            );
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'contact_email'],
                [ 'meta_value' => $request->get('email')]
            );
            $content = SiteMeta::updateOrCreate(
                ['meta_key' => 'contact_latlong'],
                [ 'meta_value' => $request->get('latlong')]
            );

            Cache::forget('site_metas');

            return redirect()->route('site.contact_us')->with('success', 'Information saved!');
        }

        //for get request
        $address = SiteMeta::where('meta_key', 'contact_address')->first();
        $phone = SiteMeta::where('meta_key', 'contact_phone')->first();
        $email = SiteMeta::where('meta_key', 'contact_email')->first();
        $latlong = SiteMeta::where('meta_key', 'contact_latlong')->first();
        return view('backend.site.contact_us', compact('address', 'phone', 'email', 'latlong'));
    }

    /**
     * fqa section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function faq(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $this->validate($request, [
                'question' => 'required|min:5|max:255',
                'answer' => 'required|min:5',
            ]);

            $data = [
                'q' => $request->get('question'),
                'a' => \App\Services\HtmlSanitizer::clean($request->get('answer'))
            ];
            //now crate
            SiteMeta::create(
                [
                    'meta_key' => 'faq',
                    'meta_value' => json_encode($data)
                ]
            );
            return redirect()->route('site.faq')->with('success', 'Record added!');
        }

        //for get request
        //for get request
        $faqs = SiteMeta::where('meta_key','faq')->paginate((int) config('app.max_record_per_page', 25));
        return view('backend.site.faq', compact('faqs'));
    }

    /**
     * Faq section content image delete
     * @return array
     */
    public function faqDelete($id)
    {

        $faq = SiteMeta::findOrFail($id);
        $faq->delete();

        return redirect()->route('site.faq')->with('success', 'Record Deleted!');
    }

    /**
     * timeline section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function timeline(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $this->validate($request, [
                'title' => 'required|min:5|max:255',
                'description' => 'required|min:5|max:500',
                'year' => 'required|min:4|max:4',
            ]);

            $data = [
                't' => $request->get('title'),
                'd' => $request->get('description'),
                'y' => $request->get('year')
            ];
            //now crate
            SiteMeta::create(
                [
                    'meta_key' => 'timeline',
                    'meta_value' => json_encode($data)
                ]
            );
            return redirect()->route('site.timeline')->with('success', 'Record added!');
        }

        //for get request
        $timeline = SiteMeta::where('meta_key','timeline')->get();
        return view('backend.site.timeline', compact('timeline'));
    }

    /**
     * timeline section content image delete
     * @return array
     */
    public function timelineDelete($id)
    {

        $timeline = SiteMeta::findOrFail($id);
        $timeline->delete();

        return redirect()->route('site.timeline')->with('success', 'Record Deleted!');
    }


    /**
     * setting section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function settings(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $messages = [
                'logo.max' => 'The :attribute size must be under 1MB.',
                'logo.dimensions' => 'The :attribute dimensions must be 82 X 72.',
                'logo2x.max' => 'The :attribute size must be under 1MB.',
                'logo2x.dimensions' => 'The :attribute dimensions must be 162 X 142.',
                'favicon.max' => 'The :attribute size must be under 1MB.',
                'favicon.dimensions' => 'The :attribute dimensions must be 32 X 32.',
            ];
            $this->validate($request, [
                'name' => 'required|min:5|max:255',
                'short_name' => 'required|min:3|max:255',
                'logo' => 'nullable|mimes:jpeg,jpg,png|max:1024|dimensions:min_width=82,min_height=72,max_width=82,max_height=72',
                'logo2x' => 'nullable|mimes:jpeg,jpg,png|max:1024|dimensions:min_width=162,min_height=142,max_width=162,max_height=142',
                'favicon' => 'nullable|mimes:png|max:512|dimensions:min_width=32,min_height=32,max_width=32,max_height=32',
                'facebook' => 'nullable|url|max:500',
                'instagram' => 'nullable|url|max:500',
                'twitter' => 'nullable|url|max:500',
                'youtube' => 'nullable|url|max:500',
            ], $messages);

            $existingMeta = SiteMeta::where('meta_key', 'settings')->first();
            $existingData = $existingMeta ? (json_decode($existingMeta->meta_value, true) ?: []) : [];
            $data = [];

            foreach (['logo', 'logo2x', 'favicon'] as $imageField) {
                if (!empty($existingData[$imageField])) {
                    $data[$imageField] = $existingData[$imageField];
                }
                if ($request->hasFile($imageField)) {
                    $storagepath = $request->file($imageField)->store('public/site');
                    $fileName = basename($storagepath);
                    if (!empty($existingData[$imageField]) && $existingData[$imageField] !== $fileName) {
                        Storage::delete('public/site/' . $existingData[$imageField]);
                    }
                    $data[$imageField] = $fileName;
                }
            }

            $data['name'] = trim((string) $request->get('name'));
            $data['short_name'] = trim((string) $request->get('short_name'));
            $data['facebook'] = trim((string) $request->get('facebook', ''));
            $data['instagram'] = trim((string) $request->get('instagram', ''));
            $data['twitter'] = trim((string) $request->get('twitter', ''));
            $data['youtube'] = trim((string) $request->get('youtube', ''));

            //now crate
            SiteMeta::updateOrCreate(
                ['meta_key' => 'settings'],
                ['meta_value' => json_encode($data)]
            );
            Cache::forget('website_settings');
            return redirect()->route('site.settings')->with('success', 'Record updated!');
        }

        //for get request
        $settings = SiteMeta::where('meta_key','settings')->first();
        $info = null;
        if($settings){
            $info = json_decode($settings->meta_value);
        }

        return view('backend.site.settings', compact('info'));
    }

    /**
     * Google Analytics section content manage
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function analytics(Request $request)
    {
        //for save on POST request
        if ($request->isMethod('post')) {
            //validate form
            $this->validate($request, [
                'ga_tracking_id' => 'required|max:255',
                'ga_report_id' => 'required|max:255',
                'ga_key_file' => 'required|file|mimetypes:text/plain',
            ]);


            $storagepath = $request->file('ga_key_file')->storeAs('secrets', 'ga_key_file.json');
            $fileName = basename($storagepath);

            //now crate
            SiteMeta::updateOrCreate(
                ['meta_key' => 'ga_key_file'],
                ['meta_value' => $fileName]
            );
            SiteMeta::updateOrCreate(
                ['meta_key' => 'ga_tracking_id'],
                ['meta_value' => $request->get('ga_tracking_id')]
            );
            SiteMeta::updateOrCreate(
                ['meta_key' => 'ga_id'],
                ['meta_value' => $request->get('ga_report_id')]
            );

            return redirect()->route('site.analytics')->with('success', 'Record updated!');
        }

        //for get request
        $info = new \stdClass();
        $info->key_file = null;
        $info->ga_id = null;
        $info->ga_tracking_id = null;

        $gaInfo = SiteMeta::where('meta_key', 'ga_key_file')->first();
        if($gaInfo){
            $info->key_file = $gaInfo->meta_value;
        }
        $gaInfo = SiteMeta::where('meta_key', 'ga_id')->first();
        if($gaInfo){
            $info->ga_id = $gaInfo->meta_value;
        }
        $gaInfo = SiteMeta::where('meta_key', 'ga_tracking_id')->first();
        if($gaInfo){
            $info->ga_tracking_id = $gaInfo->meta_value;
        }

        return view('backend.site.analytics', compact('info'));
    }


}
