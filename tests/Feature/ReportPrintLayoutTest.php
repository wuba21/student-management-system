<?php

namespace Tests\Feature;

use App\Http\Controllers\Backend\SettingsController;
use App\Http\Helpers\AppHelper;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ReportPrintLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $schema = Schema::connection('sqlite');

        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('user_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
        });

        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });

        $schema->create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('notifiable_type');
            $table->unsignedBigInteger('notifiable_id');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        $user = User::create([
            'name' => 'Tinishu Metti Super Admin',
            'username' => 'tms-report-test',
            'email' => 'report@school.test',
            'password' => bcrypt('secret'),
            'status' => true,
        ]);
        $user->is_super_admin = true;
        $user->save();
        Auth::login($user);
        view()->share('errors', new ViewErrorBag());
        Cache::flush();
    }

    public function test_report_master_sanitizes_dark_background_and_preserves_semantic_colors()
    {
        DB::table('app_metas')->insert([
            [
                'meta_key' => 'institute_settings',
                'meta_value' => json_encode([
                    'name' => 'TINISHU METTI HIGH SCHOOL',
                    'short_name' => 'TMHS',
                    'address' => 'Gambella, Majang Zone, Metti Town',
                    'logo' => '',
                ]),
            ],
            ['meta_key' => 'report_show_logo', 'meta_value' => '1'],
            ['meta_key' => 'report_background_color', 'meta_value' => '#000000'],
            ['meta_key' => 'report_text_color', 'meta_value' => '#ff0000'],
        ]);
        Cache::forget('app_settings');

        $headerData = (object) [
            'reportFileName' => 'Student_Monthly_Attendance',
            'reportTitle' => 'Student Monthly Attendance',
            'reportSubTitle' => 'Month: December, 2026',
        ];

        $html = view('backend.report.layouts.master', [
            'headerData' => $headerData,
            'printIt' => 0,
        ])->render();

        $this->assertStringContainsString('background-color: #ffffff !important;', $html);
        $this->assertStringNotContainsString('#000000', $html);
        $this->assertStringNotContainsString('*:before', $html);
        $this->assertStringContainsString('TINISHU METTI HIGH SCHOOL', $html);
        $this->assertStringContainsString('report-header-table', $html);
    }

    public function test_report_settings_store_defaults_to_clean_white_and_slate()
    {
        $controller = new SettingsController();
        $response = $controller->report(Request::create('/settings/report', 'POST', [
            'background_color' => '',
            'text_color' => '',
            'show_logo' => '1',
        ]));

        $this->assertSame(route('settings.report'), $response->getTargetUrl());
        $this->assertSame('#ffffff', AppHelper::getAppSettings('report_background_color'));
        $this->assertSame('#1e293b', AppHelper::getAppSettings('report_text_color'));
    }
}
