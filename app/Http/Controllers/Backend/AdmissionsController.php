<?php

namespace App\Http\Controllers\Backend;

use App\AppMeta;
use App\EnrollmentApplication;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\IClass;
use App\Section;
use App\Services\AdmissionsService;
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

        $onlineAdmissionsOpen = AppHelper::getAppSettings('online_admissions_open') === '1';

        return view('backend.admissions.review', compact('applications', 'classes', 'sections', 'onlineAdmissionsOpen'));
    }

    public function toggleOnlineAdmissions(Request $request)
    {
        $open = $request->boolean('open');
        AppMeta::updateOrCreate(
            ['meta_key' => 'online_admissions_open'],
            ['meta_value' => $open ? '1' : '0']
        );
        Cache::forget('app_settings');

        return redirect()->route('admissions.review_index')
            ->with('success', $open
                ? 'Online admissions portal is now OPEN for applications.'
                : 'Online admissions portal is now CLOSED.');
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
