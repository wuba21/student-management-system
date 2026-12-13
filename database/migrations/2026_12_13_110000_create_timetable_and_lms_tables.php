<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTimetableAndLmsTables extends Migration
{
    public function up()
    {
        Schema::create('class_timetables', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('subject_id');
            $table->unsignedInteger('teacher_id')->nullable();
            $table->unsignedTinyInteger('day_of_week');
            $table->unsignedTinyInteger('period_number');
            $table->string('start_time', 10);
            $table->string('end_time', 10);
            $table->string('room', 50)->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('class_id')->references('id')->on('i_classes');
            $table->foreign('section_id')->references('id')->on('sections');
            $table->foreign('subject_id')->references('id')->on('subjects');
            $table->foreign('teacher_id')->references('id')->on('employees');
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id')->nullable();
            $table->unsignedInteger('subject_id');
            $table->unsignedInteger('teacher_id')->nullable();
            $table->unsignedInteger('created_by_user_id')->nullable();
            $table->string('title', 200);
            $table->text('description');
            $table->string('attachment')->nullable();
            $table->date('due_date');
            $table->decimal('max_marks', 6, 2)->default(10);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('class_id')->references('id')->on('i_classes');
            $table->foreign('section_id')->references('id')->on('sections');
            $table->foreign('subject_id')->references('id')->on('subjects');
            $table->foreign('teacher_id')->references('id')->on('employees');
            $table->foreign('created_by_user_id')->references('id')->on('users');
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('assignment_id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('student_id');
            $table->text('notes')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamp('submitted_at');
            $table->decimal('marks_obtained', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->unsignedInteger('graded_by')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->unique(['assignment_id', 'registration_id']);
            $table->foreign('assignment_id')->references('id')->on('assignments');
            $table->foreign('registration_id')->references('id')->on('registrations');
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('graded_by')->references('id')->on('users');
        });
    }

    public function down()
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('class_timetables');
    }
}
