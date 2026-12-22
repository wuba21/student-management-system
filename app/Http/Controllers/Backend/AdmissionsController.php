<?php

namespace App\Http\Controllers\Backend;

use App\AppMeta;
use App\EnrollmentApplication;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Section;
use App\Services\AdmissionsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class AdmissionsController extends Controller
{
    protected $admissions;

    public function __construct(AdmissionsService $admissions)
    {
        $this->admissions = $admissions;
    }

    public function reviewIndex()
    {
        $applications = EnrollmentApplication::with(['student', 'academicYear'])
            ->whereIn('status', ['PENDING_ADMIN_VERIFICATION', 'PENDING_REGISTRAR_PLACEMENT'])
            ->orderBy('created_at')
            ->paginate(25);
        $classes = IClass::where('status', AppHelper::ACTIVE)
            ->whereBetween('numeric_value', [9, 12])
            ->orderBy('numeric_value')
            ->get();
        $sections = Section::where('status', AppHelper::ACTIVE)
            ->with('class')
            ->orderBy('class_id')
            ->orderBy('name')
            ->get();

        $admissionStartDate = AppHelper::getAppSettings('online_admissions_start_date');
        $admissionEndDate = AppHelper::getAppSettings('online_admissions_end_date');
        $admissionWindowStatus = $this->resolveAdmissionWindowStatus($admissionStartDate, $admissionEndDate);

        return view('backend.admissions.review', compact(
            'applications',
            'classes',
            'sections',
            'admissionStartDate',
            'admissionEndDate',
            'admissionWindowStatus'
        ));
    }

    public function toggleOnlineAdmissions(Request $request)
    {
        if ($request->input('action') === 'clear') {
            AppMeta::updateOrCreate(['meta_key' => 'online_admissions_start_date'], ['meta_value' => '']);
            AppMeta::updateOrCreate(['meta_key' => 'online_admissions_end_date'], ['meta_value' => '']);
            Cache::forget('app_settings');

            return redirect()->route('admissions.review_index')
                ->with('success', 'Online admissions schedule cleared. Portal is now CLOSED.');
        }

        $data = $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        AppMeta::updateOrCreate(
            ['meta_key' => 'online_admissions_start_date'],
            ['meta_value' => $data['start_date']]
        );
        AppMeta::updateOrCreate(
            ['meta_key' => 'online_admissions_end_date'],
            ['meta_value' => $data['end_date']]
        );
        Cache::forget('app_settings');

        return redirect()->route('admissions.review_index')
            ->with('success', "Online admissions scheduled from {$data['start_date']} to {$data['end_date']}.");
    }

    private function resolveAdmissionWindowStatus(?string $startDate, ?string $endDate): string
    {
        if (empty($startDate) || empty($endDate)) {
            return 'CLOSED';
        }

        $today = Carbon::today(config('app.timezone', 'Africa/Addis_Ababa'));
        $start = Carbon::parse($startDate, config('app.timezone', 'Africa/Addis_Ababa'))->startOfDay();
        $end = Carbon::parse($endDate, config('app.timezone', 'Africa/Addis_Ababa'))->endOfDay();

        if ($today->lt($start)) {
            return 'SCHEDULED';
        }
        if ($today->gt($end)) {
            return 'CLOSED';
        }

        return 'OPEN';
    }

    public function reviewDecision(Request $request, $id)
    {
        $data = $request->validate([
            'decision' => 'required|in:approve,reject',
            'class_id' => 'required_if:decision,approve|nullable|integer|exists:i_classes,id',
            'section_id' => 'required_if:decision,approve|nullable|integer|exists:sections,id',
            'roll_no' => 'nullable|integer|min:1',
            'review_note' => 'required_if:decision,reject|nullable|string|max:2000',
        ]);

        $this->admissions->review($id, auth()->user(), $data);

        return redirect()->route('admissions.review_index')
            ->with('success', $data['decision'] === 'approve'
                ? 'Application approved and enrollment created.'
                : 'Application rejected.');
    }

    public function document($id)
    {
        $application = EnrollmentApplication::findOrFail($id);
        return $this->admissions->applicationDocument($application);
    }
}
