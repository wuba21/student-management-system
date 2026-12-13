<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateParentPortalAndAnnouncementsTables extends Migration
{
    public function up()
    {
        Schema::create('parent_student', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('parent_user_id');
            $table->unsignedInteger('student_id');
            $table->string('relationship', 40)->default('Guardian');
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->unique(['parent_user_id', 'student_id']);
            $table->foreign('parent_user_id')->references('id')->on('users');
            $table->foreign('student_id')->references('id')->on('students');
        });

        Schema::create('announcements', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->string('title', 200);
            $table->text('body');
            $table->string('audience', 20)->default('ALL');
            $table->unsignedInteger('class_id')->nullable();
            $table->boolean('send_sms')->default(false);
            $table->unsignedInteger('sms_sent_count')->default(0);
            $table->unsignedInteger('published_by')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('class_id')->references('id')->on('i_classes');
            $table->foreign('published_by')->references('id')->on('users');
        });

        Schema::create('transfer_clearances', function (Blueprint $table) {
            $table->increments('id');
            $table->string('clearance_no', 40)->unique();
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('academic_year_id');
            $table->string('clearance_type', 20)->default('TRANSFER');
            $table->boolean('fee_cleared')->default(false);
            $table->boolean('library_cleared')->default(false);
            $table->string('reason', 300)->nullable();
            $table->string('destination_school', 200)->nullable();
            $table->date('issued_date');
            $table->unsignedInteger('issued_by')->nullable();
            $table->string('status', 20)->default('ISSUED');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('registration_id')->references('id')->on('registrations');
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('issued_by')->references('id')->on('users');
        });
    }

    public function down()
    {
        Schema::dropIfExists('transfer_clearances');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('parent_student');
    }
}
