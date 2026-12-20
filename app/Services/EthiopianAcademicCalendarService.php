<?php

namespace App\Services;

use App\AcademicCalendarEvent;
use App\AcademicYear;
use Carbon\Carbon;
use DateTimeZone;
use IntlCalendar;

class EthiopianAcademicCalendarService
{
    /**
     * Build standard Ethiopian Ministry of Education (MoE) academic milestones
     * and fixed Ethiopian public holidays converted into Gregorian dates via ICU.
     */
    public function seedStandardEventsForAcademicYear(AcademicYear $academicYear): int
    {
        $start = Carbon::parse($academicYear->start_date)->startOfDay();
        $end = Carbon::parse($academicYear->end_date)->endOfDay();

        $ethiopianYear = $this->resolveEthiopianYear($start);

        $presets = [
            // Fixed Ethiopian public & school-closed holidays (Meskerem 1 -> Sene/Hamle)
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 0, 1), // Meskerem 1
                'title' => 'Enkutatash (Ethiopian New Year)',
                'title_am' => 'እንቁጣጣሽ (አዲስ ዓመት)',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'National public holiday celebrating the Ethiopian New Year (Meskerem 1).',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 0, 5), // Meskerem 5
                'title' => 'Semester 1 Classes Begin',
                'title_am' => 'የ1ኛ ሴሚስተር ትምህርት መጀመሪያ',
                'category' => 'SEMESTER',
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'Official opening of Semester 1 classes across Grades 9-12.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 0, 17), // Meskerem 17
                'title' => 'Meskel (Finding of the True Cross)',
                'title_am' => 'መስቀል (የመስቀል በዓል)',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'National public holiday (Meskerem 17). School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 2, 20), // Hidar 20
                'title' => 'Semester 1 Mid-Exam Window',
                'title_am' => 'የ1ኛ ሴሚስተር አጋማሽ ፈተና',
                'category' => 'EXAM',
                'end_offset_days' => 4,
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'First semester mid-term assessment week.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 3, $this->gennaDay($ethiopianYear)), // Tahsas 28/29
                'title' => 'Genna (Ethiopian Christmas)',
                'title_am' => 'ገና (የልደት በዓል)',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Ethiopian Christmas public holiday. School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 4, 11), // Tir 11
                'title' => 'Timket (Ethiopian Epiphany)',
                'title_am' => 'ጥምቀት',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Ethiopian Epiphany public holiday (Tir 11). School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 4, 20), // Tir 20
                'title' => 'Semester 1 Final Examinations',
                'title_am' => 'የ1ኛ ሴሚስተር ማጠቃለያ ፈተና',
                'category' => 'EXAM',
                'end_offset_days' => 6,
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'First semester final examinations and mark entry period.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 5, 1), // Yekatit 1
                'title' => 'Semester Break & Report Card Day',
                'title_am' => 'የሴሚስተር ዕረፍት እና የውጤት ካርድ ቀን',
                'category' => 'BREAK',
                'end_offset_days' => 6,
                'is_holiday' => true,
                'is_ethiopian_holiday' => false,
                'description' => 'Mid-year semester break and parent report card review.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 5, 10), // Yekatit 10
                'title' => 'Semester 2 Classes Begin',
                'title_am' => 'የ2ኛ ሴሚስተር ትምህርት መጀመሪያ',
                'category' => 'SEMESTER',
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'Resumption of classes for Semester 2.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 5, 23), // Yekatit 23
                'title' => 'Adwa Victory Day',
                'title_am' => 'የአድዋ ድል በዓል',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Adwa Victory Day national public holiday (Yekatit 23). School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 7, 23), // Miazia 23 (May 1)
                'title' => 'International Labour Day',
                'title_am' => 'የዓለም አቀፍ የሰራተኞች ቀን',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Labour Day national public holiday. School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 7, 27), // Miazia 27 (May 5)
                'title' => 'Ethiopian Patriots Victory Day',
                'title_am' => 'የአርበኞች ድል በዓል',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Patriots Victory Day national public holiday (Miazia 27). School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 8, 20), // Ginbot 20
                'title' => 'Ginbot 20 National Holiday',
                'title_am' => 'የግንቦት 20 ብሔራዊ በዓል',
                'category' => 'PUBLIC_HOLIDAY',
                'is_holiday' => true,
                'is_ethiopian_holiday' => true,
                'description' => 'Public holiday observed on Ginbot 20. School closed.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 9, 10), // Sene 10
                'title' => 'Semester 2 Final Examinations & Grade 12 Prep',
                'title_am' => 'የ2ኛ ሴሚስተር ማጠቃለያ ፈተና',
                'category' => 'EXAM',
                'end_offset_days' => 8,
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'Second semester final exams, promotion processing, and Grade 12 national exam preparation.',
            ],
            [
                'date' => $this->ethiopianToGregorian($ethiopianYear, 9, 25), // Sene 25
                'title' => 'Annual Closing & Transcript Issue Day',
                'title_am' => 'የዓመቱ መዝጊያ እና የውጤት ማስረጃ ቀን',
                'category' => 'SEMESTER',
                'is_holiday' => false,
                'is_ethiopian_holiday' => false,
                'description' => 'Academic year closing ceremony, final report cards, and student promotion publication.',
            ],
        ];

        $inserted = 0;
        foreach ($presets as $preset) {
            if (!$preset['date']) {
                continue;
            }

            $eventDate = $preset['date']->copy()->startOfDay();
            if ($eventDate->lt($start) || $eventDate->gt($end)) {
                continue;
            }

            $endDate = null;
            if (!empty($preset['end_offset_days'])) {
                $candidateEnd = $eventDate->copy()->addDays((int) $preset['end_offset_days']);
                $endDate = $candidateEnd->gt($end) ? $end->toDateString() : $candidateEnd->toDateString();
            }

            $exists = AcademicCalendarEvent::where('academic_year_id', $academicYear->id)
                ->where('title', $preset['title'])
                ->whereDate('event_date', $eventDate->toDateString())
                ->exists();

            if ($exists) {
                continue;
            }

            AcademicCalendarEvent::create([
                'academic_year_id' => $academicYear->id,
                'title' => $preset['title'],
                'title_am' => $preset['title_am'],
                'event_date' => $eventDate->toDateString(),
                'end_date' => $endDate,
                'category' => $preset['category'],
                'is_holiday' => $preset['is_holiday'],
                'is_ethiopian_holiday' => $preset['is_ethiopian_holiday'],
                'description' => $preset['description'],
                'status' => '1',
            ]);
            $inserted++;
        }

        return $inserted;
    }

    private function resolveEthiopianYear(Carbon $start): int
    {
        if (class_exists(IntlCalendar::class)) {
            $cal = IntlCalendar::createInstance('Africa/Addis_Ababa', 'en_ET@calendar=ethiopic');
            $cal->setTime($start->getTimestamp() * 1000);
            $ecYear = (int) $cal->get(IntlCalendar::FIELD_YEAR);
            // If academic year starts on Pagume (month 12), shift to the incoming Meskerem year
            $ecMonth = (int) $cal->get(IntlCalendar::FIELD_MONTH);
            return $ecMonth >= 12 ? $ecYear + 1 : $ecYear;
        }

        return (int) $start->year - ($start->month >= 9 ? 7 : 8);
    }

    private function gennaDay(int $ethiopianYear): int
    {
        // On Ethiopian leap years (year % 4 == 3 before Pagume 6, next year % 4 == 0), Genna falls on Tahsas 28
        return ($ethiopianYear % 4 === 0) ? 28 : 29;
    }

    private function ethiopianToGregorian(int $ecYear, int $zeroBasedMonth, int $day): ?Carbon
    {
        if (!class_exists(IntlCalendar::class)) {
            return null;
        }

        $cal = IntlCalendar::createInstance('Africa/Addis_Ababa', 'en_ET@calendar=ethiopic');
        $cal->set($ecYear, $zeroBasedMonth, $day, 12, 0, 0);
        $dt = $cal->toDateTime();
        $dt->setTimezone(new DateTimeZone(config('app.timezone', 'Africa/Addis_Ababa')));

        return Carbon::instance($dt)->startOfDay();
    }
}
