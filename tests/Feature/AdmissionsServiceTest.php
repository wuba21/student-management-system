<?php

namespace Tests\Feature;

use App\AcademicYear;
use App\AcademicRecord;
use App\Http\Helpers\AppHelper;
use App\Registration;
use App\Services\AdmissionsService;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class AdmissionsServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'admissions.transfer_certificate_validity_days' => 60,
        ]);
        DB::purge('sqlite');
        Cache::put('app_settings', ['academic_year' => 2], 60);
        Storage::fake('local');

        Schema::create('academic_years', function (Blueprint $table) {
            $table->increments('id');
            $table->string('title');
            $table->date('start_date');
            $table->date('end_date');
            $table->boolean('is_open_for_admission')->default(false);
            $table->string('status', 1)->default('1');
            $table->unsignedInteger('previous_year_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('name');
            $table->string('dob', 10);
            $table->unsignedTinyInteger('gender');
            $table->string('nationality', 50)->nullable();
            $table->string('email', 100)->nullable();
            $table->string('phone_no')->nullable();
            $table->string('permanent_address', 500);
            $table->string('photo')->nullable();
            $table->string('status', 1)->default('1');
            $table->string('student_code', 24)->nullable();
            $table->unsignedInteger('admission_academic_year_id')->nullable();
            $table->string('lifecycle_status', 20)->default('ACTIVE');
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('numeric_value');
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('capacity');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('teacher_id')->default(1);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->string('regi_no');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('academic_year_id');
            $table->integer('roll_no')->nullable();
            $table->string('shift')->nullable();
            $table->string('card_no')->nullable();
            $table->string('board_regi_no')->nullable();
            $table->string('house')->nullable();
            $table->string('status', 1)->default('1');
            $table->string('is_promoted', 1)->default('0');
            $table->unsignedInteger('old_registration_id')->nullable();
            $table->string('entry_type', 20)->default('LEGACY');
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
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
            $table->string('ministry_exam_registration_no', 64)->nullable();
            $table->string('grade8_certificate_path')->nullable();
            $table->string('previous_school', 150)->nullable();
            $table->date('certificate_issue_date')->nullable();
            $table->string('transfer_document_path')->nullable();
            $table->boolean('is_readmission_case')->default(false);
            $table->text('readmission_reason')->nullable();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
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
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('class_id');
            $table->integer('type');
            $table->string('status', 1);
            $table->integer('order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('student_subjects', function (Blueprint $table) {
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('subject_id');
            $table->tinyInteger('subject_type');
        });

        DB::table('academic_years')->insert([
            ['id' => 1, 'title' => '2025-2026', 'start_date' => '2025-09-01', 'end_date' => '2026-06-30', 'status' => '1', 'previous_year_id' => null],
            ['id' => 2, 'title' => '2026-2027', 'start_date' => '2026-09-01', 'end_date' => '2027-06-30', 'status' => '1', 'previous_year_id' => 1],
        ]);
        DB::table('i_classes')->insert([
            ['id' => 9, 'name' => 'Grade 9', 'numeric_value' => 9, 'status' => '1'],
            ['id' => 10, 'name' => 'Grade 10', 'numeric_value' => 10, 'status' => '1'],
        ]);
        DB::table('sections')->insert([
            ['id' => 1, 'name' => 'A', 'capacity' => 30, 'class_id' => 9, 'status' => '1'],
            ['id' => 2, 'name' => 'A', 'capacity' => 30, 'class_id' => 10, 'status' => '1'],
        ]);
    }

    protected function tearDown(): void
    {
        foreach ([
            'student_subjects',
            'subjects',
            'academic_records',
            'enrollment_applications',
            'registrations',
            'sections',
            'i_classes',
            'students',
            'academic_years',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Cache::forget('app_settings');

        parent::tearDown();
    }

    public function test_grade_9_form_redirects_to_admissions_when_no_active_academic_year_exists()
    {
        DB::table('academic_years')->update(['status' => '0']);

        $this->get(route('admissions.grade9_form'))
            ->assertRedirect(route('admissions.index'))
            ->assertSessionHas(
                'warning',
                'There is no active academic year. Please contact the Registrar.'
            );
    }

    public function test_transfer_form_redirects_to_admissions_when_no_active_academic_year_exists()
    {
        DB::table('academic_years')->update(['status' => '0']);

        $this->get(route('admissions.transfer_form'))
            ->assertRedirect(route('admissions.index'))
            ->assertSessionHas(
                'warning',
                'There is no active academic year. Please contact the Registrar.'
            );
    }

    public function test_continuing_form_redirects_to_admissions_when_no_active_academic_year_exists()
    {
        DB::table('academic_years')->update(['status' => '0']);
        DB::table('students')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'Continuing Student',
            'dob' => '2010-01-01',
            'gender' => 1,
            'permanent_address' => 'School address',
        ]);
        $user = new User();
        $user->id = 1;
        $user->is_super_admin = true;
        $user->force_logout = false;

        $this->actingAs($user)
            ->get(route('admissions.continuing_form'))
            ->assertRedirect(route('admissions.index'))
            ->assertSessionHas(
                'warning',
                'There is no active academic year. Please contact the Registrar.'
            );
    }

    public function test_continuing_student_must_have_next_grade_published_result()
    {
        $this->createActiveStudentWithPriorResult('PROMOTED', 9);

        $application = (new AdmissionsService())->submitContinuation(
            $this->studentUser(),
            ['target_grade' => 10]
        );

        $this->assertSame('PENDING_REGISTRAR_PLACEMENT', $application->status);
        $this->assertSame(1, (int) $application->student_id);
        $this->assertSame(1, (int) $application->previous_registration_id);
        $this->assertSame(1, DB::table('students')->count());
    }

    public function test_continuing_student_cannot_skip_a_grade()
    {
        $this->createActiveStudentWithPriorResult('PROMOTED', 9);

        try {
            (new AdmissionsService())->submitContinuation(
                $this->studentUser(),
                ['target_grade' => 11]
            );
            $this->fail('A skipped grade should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Students can only advance to the next grade from Grades 9 through 11.',
                $exception->errors()['target_grade'][0]
            );
        }
    }

    public function test_continuing_student_requires_a_published_passing_result()
    {
        $this->createActiveStudentWithPriorResult('RETAINED', 9);

        try {
            (new AdmissionsService())->submitContinuation(
                $this->studentUser(),
                ['target_grade' => 10]
            );
            $this->fail('A retained student should not be automatically promoted.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'Promotion requires a published PASSED or PROMOTED final result.',
                $exception->errors()['final_result'][0]
            );
        }
    }

    public function test_grade_9_application_requires_official_exam_number_or_certificate()
    {
        try {
            (new AdmissionsService())->submitGrade9([
                'name' => 'New Student',
                'dob' => '2010-01-01',
                'gender' => 1,
                'nationality' => 'Bangladeshi',
                'permanent_address' => 'School address',
            ]);
            $this->fail('A Grade 9 application without official evidence should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'A Grade 8 Ministry exam number or pass certificate is required.',
                $exception->errors()['grade8_certificate'][0]
            );
        }
    }

    public function test_grade_9_applications_prevent_duplicate_student_identity()
    {
        $service = new AdmissionsService();
        $application = [
            'name' => 'New Student',
            'dob' => '2010-01-01',
            'gender' => 1,
            'nationality' => 'Bangladeshi',
            'email' => 'first@example.test',
            'phone_no' => '555-0100',
            'permanent_address' => 'School address',
            'ministry_exam_registration_no' => 'MINISTRY-100',
        ];
        $service->submitGrade9($application);

        $application['email'] = 'another@example.test';
        $application['ministry_exam_registration_no'] = 'MINISTRY-101';
        try {
            $service->submitGrade9($application);
            $this->fail('A duplicate identity should be rejected even with a different email.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'An application for this student already exists for the current academic year.',
                $exception->errors()['name'][0]
            );
        }
    }

    public function test_transfer_application_rejects_a_certificate_outside_the_validity_window()
    {
        $oldDate = Carbon::today()->subDays(61)->toDateString();

        try {
            (new AdmissionsService())->submitTransfer([
                'previous_academic_year_id' => 1,
                'certificate_issue_date' => $oldDate,
                'target_grade' => 10,
                'name' => 'Transfer Student',
                'dob' => '2010-01-01',
                'gender' => 1,
                'nationality' => 'Bangladeshi',
                'permanent_address' => 'School address',
                'previous_school' => 'Previous School',
            ], UploadedFile::fake()->create('transfer.pdf', 5, 'application/pdf'));
            $this->fail('An expired certificate should be rejected.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The transfer certificate is older than the allowed validity window.',
                $exception->errors()['certificate_issue_date'][0]
            );
        }
    }

    public function test_transfer_application_rejects_a_non_previous_academic_year()
    {
        try {
            (new AdmissionsService())->submitTransfer([
                'previous_academic_year_id' => 2,
                'certificate_issue_date' => Carbon::today()->toDateString(),
                'target_grade' => 10,
                'name' => 'Transfer Student',
                'dob' => '2010-01-01',
                'gender' => 1,
                'nationality' => 'Bangladeshi',
                'permanent_address' => 'School address',
                'previous_school' => 'Previous School',
            ], UploadedFile::fake()->create('transfer.pdf', 5, 'application/pdf'));
            $this->fail('The current academic year cannot be submitted as the previous year.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'The previous academic year must be the year immediately before the current active year.',
                $exception->errors()['previous_academic_year_id'][0]
            );
        }
    }

    public function test_registrar_approval_creates_enrollment_and_student_code_without_a_user_account()
    {
        DB::table('enrollment_applications')->insert([
            'id' => 1,
            'academic_year_id' => 2,
            'target_grade' => 9,
            'entry_type' => 'GRADE_9_NEW',
            'status' => 'PENDING_ADMIN_VERIFICATION',
            'name' => 'New Student',
            'dob' => '2010-01-01',
            'gender' => 1,
            'nationality' => 'Bangladeshi',
            'permanent_address' => 'School address',
            'ministry_exam_registration_no' => 'MINISTRY-12345',
        ]);
        $reviewer = $this->studentUser();

        $application = (new AdmissionsService())->review(1, $reviewer, [
            'decision' => 'approve',
            'class_id' => 9,
            'section_id' => 1,
            'review_note' => 'Evidence checked.',
        ]);

        $this->assertSame('APPROVED', $application->status);
        $this->assertSame('HS-2026-0001', $application->student->student_code);
        $this->assertNull($application->student->user_id);
        $this->assertSame(1, Registration::where('student_id', $application->student_id)->count());
        $this->assertSame('GRADE_9_NEW', Registration::where('student_id', $application->student_id)->first()->entry_type);
    }

    private function createActiveStudentWithPriorResult($finalResult, $grade)
    {
        DB::table('students')->insert([
            'id' => 1,
            'user_id' => 1,
            'name' => 'Existing Student',
            'dob' => '2010-01-01',
            'gender' => 1,
            'nationality' => 'Bangladeshi',
            'permanent_address' => 'School address',
            'status' => '1',
            'student_code' => 'HS-2025-0001',
            'lifecycle_status' => 'ACTIVE',
        ]);
        DB::table('registrations')->insert([
            'id' => 1,
            'regi_no' => '259001',
            'student_id' => 1,
            'class_id' => 9,
            'section_id' => 1,
            'academic_year_id' => 1,
            'status' => '1',
        ]);
        DB::table('academic_records')->insert([
            'registration_id' => 1,
            'academic_year_id' => 1,
            'grade_level' => $grade,
            'final_result' => $finalResult,
            'published_at' => Carbon::now(),
        ]);
    }

    private function studentUser()
    {
        $user = new User();
        $user->id = 1;
        return $user;
    }
}
