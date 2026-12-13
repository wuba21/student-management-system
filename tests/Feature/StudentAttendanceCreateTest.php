<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\StudentAttendanceController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentAttendanceCreateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('status')->default(true);
            $table->unsignedInteger('order')->default(0);
            $table->softDeletes();
        });

        Cache::put('app_settings', []);
    }

    public function test_student_attendance_create_page_has_empty_sections_on_initial_load()
    {
        $response = (new StudentAttendanceController())->create(
            Request::create('/student-attendance/create', 'GET')
        );

        $this->assertSame([], $response->getData()['sections']);
    }
}
