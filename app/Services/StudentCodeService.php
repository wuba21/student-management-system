<?php

namespace App\Services;

use App\AcademicYear;
use App\Student;

class StudentCodeService
{
    public function assign(Student $student, AcademicYear $academicYear)
    {
        if (!$student->student_code) {
            $student->student_code = sprintf(
                'HS-%s-%04d',
                $academicYear->start_date->format('Y'),
                $student->id
            );
        }

        if (!$student->admission_academic_year_id) {
            $student->admission_academic_year_id = $academicYear->id;
        }

        $student->lifecycle_status = 'ACTIVE';
        $student->save();

        return $student;
    }
}
