<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEthiopianCalendarTemplatesAndWorkOutsideTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('academic_calendar_events')) {
            Schema::create('academic_calendar_events', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('academic_year_id')->nullable()->index();
                $table->string('title', 200);
                $table->string('title_am', 200)->nullable();
                $table->date('event_date')->index();
                $table->date('end_date')->nullable();
                $table->string('category', 40)->default('SCHOOL_EVENT')->index();
                $table->boolean('is_holiday')->default(false);
                $table->boolean('is_ethiopian_holiday')->default(false);
                $table->text('description')->nullable();
                $table->string('status', 1)->default('1');
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedInteger('created_by')->default(0);
                $table->unsignedInteger('updated_by')->default(0);
                $table->unsignedInteger('deleted_by')->nullable();
            });
        }

        if (!Schema::hasTable('notification_templates')) {
            Schema::create('notification_templates', function (Blueprint $table) {
                $table->increments('id');
                $table->string('template_key', 60)->unique();
                $table->string('name', 150);
                $table->string('channel', 20)->default('SMS');
                $table->string('email_subject', 200)->nullable();
                $table->text('body_en');
                $table->text('body_am')->nullable();
                $table->string('preferred_language', 10)->default('en');
                $table->string('available_variables', 500)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedInteger('created_by')->default(0);
                $table->unsignedInteger('updated_by')->default(0);
                $table->unsignedInteger('deleted_by')->nullable();
            });
        }

        if (!Schema::hasTable('work_outsides')) {
            Schema::create('work_outsides', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('employee_id')->index();
                $table->date('work_date')->index();
                $table->date('end_date')->nullable();
                $table->string('duty_type', 50)->default('FIELD_WORK');
                $table->string('destination', 200);
                $table->text('purpose');
                $table->string('document', 255)->nullable();
                $table->unsignedTinyInteger('status')->default(1)->index();
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->unsignedInteger('created_by')->default(0);
                $table->unsignedInteger('updated_by')->default(0);
                $table->unsignedInteger('deleted_by')->nullable();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('work_outsides');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('academic_calendar_events');
    }
}
