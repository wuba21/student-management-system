<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddAdmissionsAndAcademicRecords extends Migration
{
    public function up()
    {
        Schema::table('students', function (Blueprint $table) {
            $table->string('student_code', 24)->nullable()->unique();
            $table->unsignedInteger('admission_academic_year_id')->nullable();
            $table->string('lifecycle_status', 20)->default('ACTIVE')->index();
            $table->foreign('admission_academic_year_id')
                ->references('id')->on('academic_years');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->unsignedInteger('previous_year_id')->nullable();
            $table->foreign('previous_year_id')
                ->references('id')->on('academic_years');
        });

        Schema::table('registrations', function (Blueprint $table) {
            $table->string('entry_type', 20)->default('LEGACY');
        });

        Schema::create('enrollment_applications', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('student_id')->nullable();
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('previous_academic_year_id')->nullable();
            $table->unsignedInteger('previous_registration_id')->nullable();
            $table->unsignedTinyInteger('target_grade');
            $table->string('entry_type', 20);
            $table->string('status', 32)->default('PENDING_ADMIN_VERIFICATION');

            $table->string('name');
            $table->string('dob', 10);
            $table->unsignedTinyInteger('gender');
            $table->string('nationality', 50)->default('Bangladeshi');
            $table->string('email', 100)->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address', 500);

            $table->string('ministry_exam_registration_no', 64)->nullable()->unique();
            $table->string('grade8_certificate_path')->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->date('certificate_issue_date')->nullable();
            $table->string('transfer_document_path')->nullable();

            $table->boolean('is_readmission_case')->default(false);
            $table->text('readmission_reason')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->unique(['student_id', 'academic_year_id']);
            $table->index(['status', 'academic_year_id']);
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('previous_academic_year_id')->references('id')->on('academic_years');
            $table->foreign('previous_registration_id')->references('id')->on('registrations');
            $table->foreign('reviewed_by')->references('id')->on('users');
            $table->timestamps();
            $table->userstamps();
        });

        Schema::create('academic_records', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('registration_id')->unique();
            $table->unsignedInteger('academic_year_id');
            $table->unsignedTinyInteger('grade_level');
            $table->string('final_result', 16);
            $table->unsignedInteger('exam_id')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->unsignedInteger('recorded_by')->nullable();
            $table->foreign('registration_id')->references('id')->on('registrations');
            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('exam_id')->references('id')->on('exams');
            $table->foreign('recorded_by')->references('id')->on('users');
            $table->timestamps();
            $table->userstamps();
        });

        $years = DB::table('academic_years')->orderBy('start_date')->orderBy('id')->get();
        $previousYearId = null;
        foreach ($years as $year) {
            DB::table('academic_years')->where('id', $year->id)->update([
                'previous_year_id' => $previousYearId,
            ]);
            $previousYearId = $year->id;
        }

        $students = DB::table('students')->get();
        foreach ($students as $student) {
            $firstRegistration = DB::table('registrations')
                ->join('academic_years', 'academic_years.id', '=', 'registrations.academic_year_id')
                ->where('registrations.student_id', $student->id)
                ->orderBy('academic_years.start_date')
                ->first(['academic_years.id as academic_year_id', 'academic_years.start_date']);

            $year = $firstRegistration
                ? Carbon::parse($firstRegistration->start_date)->format('Y')
                : Carbon::now()->format('Y');
            $status = (string) $student->status === '1' ? 'ACTIVE' : 'INACTIVE';

            DB::table('students')->where('id', $student->id)->update([
                'student_code' => sprintf('HS-%s-%04d', $year, $student->id),
                'admission_academic_year_id' => $firstRegistration
                    ? $firstRegistration->academic_year_id
                    : null,
                'lifecycle_status' => $status,
            ]);
        }

        $previousEnrollments = DB::table('registrations as previous')
            ->join('registrations as next', 'next.old_registration_id', '=', 'previous.id')
            ->join('i_classes as previous_class', 'previous_class.id', '=', 'previous.class_id')
            ->join('i_classes as next_class', 'next_class.id', '=', 'next.class_id')
            ->whereNull('previous.deleted_at')
            ->whereNull('next.deleted_at')
            ->where('next.status', '1')
            ->whereRaw('(next_class.numeric_value = previous_class.numeric_value OR next_class.numeric_value = previous_class.numeric_value + 1)')
            ->orderByDesc('next.id')
            ->get([
                'previous.id as registration_id',
                'previous.academic_year_id',
                'previous.class_id',
                'previous_class.numeric_value as grade_level',
                'next_class.numeric_value as next_grade',
            ]);

        $recordedRegistrationIds = [];
        foreach ($previousEnrollments as $enrollment) {
            if (isset($recordedRegistrationIds[$enrollment->registration_id])) {
                continue;
            }
            $result = (int) $enrollment->next_grade === (int) $enrollment->grade_level + 1
                ? 'PROMOTED'
                : 'RETAINED';
            $publishedAt = DB::table('result_publish')
                ->where('academic_year_id', $enrollment->academic_year_id)
                ->where('class_id', $enrollment->class_id)
                ->max('publish_date');

            if (!$publishedAt) {
                continue;
            }

            DB::table('academic_records')->insert([
                'registration_id' => $enrollment->registration_id,
                'academic_year_id' => $enrollment->academic_year_id,
                'grade_level' => $enrollment->grade_level,
                'final_result' => $result,
                'published_at' => $publishedAt,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
            $recordedRegistrationIds[$enrollment->registration_id] = true;
        }
    }

    public function down()
    {
        Schema::dropIfExists('academic_records');
        Schema::dropIfExists('enrollment_applications');

        Schema::table('registrations', function (Blueprint $table) {
            $table->dropColumn('entry_type');
        });

        Schema::table('academic_years', function (Blueprint $table) {
            $table->dropForeign(['previous_year_id']);
            $table->dropColumn('previous_year_id');
        });

        Schema::table('students', function (Blueprint $table) {
            $table->dropForeign(['admission_academic_year_id']);
            $table->dropUnique(['student_code']);
            $table->dropIndex(['lifecycle_status']);
            $table->dropColumn(['student_code', 'admission_academic_year_id', 'lifecycle_status']);
        });
    }
}
