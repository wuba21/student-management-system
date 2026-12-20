<?php

namespace App\Http\Controllers\Backend;

use App\AcademicCalendarEvent;
use App\AcademicYear;
use App\Http\Controllers\Controller;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\Services\EthiopianAcademicCalendarService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AcademicCalendarController extends Controller
{
    public function index(Request $request)
    {
        $academicYears = AcademicYear::where('status', '1')
            ->orderBy('id', 'desc')
            ->get();

        $selectedYearId = (int) $request->query('academic_year_id', AppHelper::getAcademicYear());
        if ($selectedYearId <= 0 && $academicYears->isNotEmpty()) {
            $selectedYearId = (int) $academicYears->first()->id;
        }

        $category = trim((string) $request->query('category', ''));

        $query = AcademicCalendarEvent::with('academicYear')
            ->where('status', '1')
            ->orderBy('event_date', 'asc');

        if ($selectedYearId > 0) {
            $query->where('academic_year_id', $selectedYearId);
        }
        if ($category !== '' && array_key_exists($category, AcademicCalendarEvent::CATEGORIES)) {
            $query->where('category', $category);
        }

        $events = $query->get();
        $canManage = auth()->check() && (
            auth()->user()->is_super_admin
            || auth()->user()->can('settings.academic_calendar_store')
        );

        return view('backend.settings.academic_calendar', [
            'academicYears' => $academicYears,
            'selectedYearId' => $selectedYearId,
            'selectedCategory' => $category,
            'categories' => AcademicCalendarEvent::CATEGORIES,
            'events' => $events,
            'canManage' => $canManage,
        ]);
    }

    public function store(Request $request, AuditLogger $auditLogger)
    {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
            'title' => 'required|string|min:2|max:200',
            'title_am' => 'nullable|string|max:200',
            'event_date' => 'required|string|max:20',
            'end_date' => 'nullable|string|max:20',
            'category' => 'required|in:' . implode(',', array_keys(AcademicCalendarEvent::CATEGORIES)),
            'is_holiday' => 'nullable|boolean',
            'description' => 'nullable|string|max:1000',
        ]);

        $startDate = $this->parseDate($data['event_date']);
        if (!$startDate) {
            return redirect()->back()->withErrors(['event_date' => 'Enter a valid date (DD/MM/YYYY or YYYY-MM-DD).'])->withInput();
        }

        $endDate = null;
        if (!empty($data['end_date'])) {
            $endDate = $this->parseDate($data['end_date']);
            if (!$endDate) {
                return redirect()->back()->withErrors(['end_date' => 'Enter a valid end date.'])->withInput();
            }
            if ($endDate->lt($startDate)) {
                return redirect()->back()->withErrors(['end_date' => 'End date cannot be earlier than start date.'])->withInput();
            }
        }

        $event = AcademicCalendarEvent::create([
            'academic_year_id' => (int) $data['academic_year_id'],
            'title' => trim($data['title']),
            'title_am' => trim((string) ($data['title_am'] ?? '')) ?: null,
            'event_date' => $startDate->toDateString(),
            'end_date' => $endDate ? $endDate->toDateString() : null,
            'category' => $data['category'],
            'is_holiday' => $request->boolean('is_holiday') || $data['category'] === 'PUBLIC_HOLIDAY',
            'is_ethiopian_holiday' => false,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status' => '1',
        ]);

        $auditLogger->record('academic_calendar.created', $event, [
            'academic_year_id' => $event->academic_year_id,
            'category' => $event->category,
        ]);

        return redirect()->route('settings.academic_calendar', ['academic_year_id' => $event->academic_year_id])
            ->with('success', 'Academic calendar entry added.');
    }

    public function seedEthiopian(
        Request $request,
        EthiopianAcademicCalendarService $calendarService,
        AuditLogger $auditLogger
    ) {
        $data = $request->validate([
            'academic_year_id' => 'required|integer|exists:academic_years,id',
        ]);

        $academicYear = AcademicYear::findOrFail((int) $data['academic_year_id']);
        $count = $calendarService->seedStandardEventsForAcademicYear($academicYear);

        $auditLogger->record('academic_calendar.ethiopian_seeded', $academicYear, ['inserted' => $count]);

        $message = $count > 0
            ? "Loaded {$count} Ethiopian national holidays & MoE semester milestones."
            : 'All standard Ethiopian calendar milestones are already loaded for this academic year.';

        return redirect()->route('settings.academic_calendar', ['academic_year_id' => $academicYear->id])
            ->with($count > 0 ? 'success' : 'info', $message);
    }

    public function destroy($id, AuditLogger $auditLogger)
    {
        $event = AcademicCalendarEvent::findOrFail($id);
        $yearId = $event->academic_year_id;
        $event->delete();

        $auditLogger->record('academic_calendar.deleted', $event);

        return redirect()->route('settings.academic_calendar', ['academic_year_id' => $yearId])
            ->with('success', 'Calendar event deleted.');
    }

    private function parseDate(string $value): ?Carbon
    {
        $trimmed = trim($value);
        foreach (['d/m/Y', 'Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, $trimmed)->startOfDay();
            } catch (\Throwable $e) {
                // try next format
            }
        }

        return null;
    }
}
