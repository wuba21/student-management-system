<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SuperAdminAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->boolean('deletable')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('user_roles', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('role_id');
            $table->timestamps();
            $table->softDeletes();
        });

        foreach ([
            'user.role_destroy',
            'administrator.user_index',
            'settings.institute',
            'site.settings',
        ] as $ability) {
            Gate::define($ability, function () {
                return true;
            });
        }
        Gate::define('rbac.test.operational', function ($user) {
            return !$user->is_super_admin;
        });

        Route::get('/rbac-test/operational', function () {
            return 'operational access';
        })->middleware(['auth', 'permission:rbac.test.operational']);
    }

    public function test_admin_is_forbidden_from_role_management_even_with_permission()
    {
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        $this->actingAs($admin)
            ->post('/role')
            ->assertForbidden();
    }

    public function test_admin_is_forbidden_from_system_users_and_settings_even_with_permission()
    {
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        $this->actingAs($admin)
            ->get('/administrator/user')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/settings/institute')
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/site/settings')
            ->assertForbidden();
    }

    public function test_superadmin_reaches_role_management()
    {
        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $superAdmin->two_factor_secret = 'configured-for-route-test';
        $superAdmin->two_factor_confirmed_at = now();

        $this->from('/')->actingAs($superAdmin)
            ->post('/role')
            ->assertRedirect('/')
            ->assertSessionHasErrors('hiddenId');
    }

    public function test_superadmin_can_open_admin_account_creation()
    {
        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $superAdmin->two_factor_secret = 'configured-for-route-test';
        $superAdmin->two_factor_confirmed_at = now();
        Cache::put('roles', collect());

        $this->actingAs($superAdmin)
            ->get('/administrator/user/create')
            ->assertOk()
            ->assertSee('name="is_super_admin"', false);
    }

    public function test_admin_can_access_operational_routes()
    {
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        $this->actingAs($admin)
            ->get('/rbac-test/operational')
            ->assertOk()
            ->assertSeeText('operational access');
    }

    public function test_admin_sidebar_hides_superadmin_controls_even_with_legacy_permissions()
    {
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        foreach ([
            'administrator.academic_year',
            'administrator.user_index',
            'administrator.user_password_reset',
            'app_log',
            'system_log.audit',
            'system_log.backups',
            'settings.institute',
            'settings.report',
            'settings.sms_gateway',
            'site.settings',
            'site.analytics',
            'user.role_index',
        ] as $ability) {
            Gate::define($ability, function () {
                return true;
            });
        }

        Cache::put('roles', collect());
        $this->actingAs($admin);
        $html = view('backend.partial.leftsidebar', ['frontend_website' => true])->render();

        $this->assertStringNotContainsString('System Admin', $html);
        $this->assertStringNotContainsString('User Role', $html);
        $this->assertStringNotContainsString('Institute Settings', $html);
        $this->assertStringNotContainsString('SMS Gateway', $html);
        $this->assertStringNotContainsString('Application Log', $html);
        $this->assertStringNotContainsString('System Log', $html);
        $this->assertStringNotContainsString('Two-factor authentication', $html);
        $this->assertStringNotContainsString('site/settings', $html);
        $this->assertStringNotContainsString('site/analytics', $html);
        $this->assertStringContainsString('academic_year', $html);
    }

    public function test_privileged_routes_require_superadmin_middleware()
    {
        foreach ([
            'administrator.user_index',
            'administrator.user_create',
            'administrator.user_store',
            'administrator.user_edit',
            'administrator.user_update',
            'administrator.user_destroy',
            'administrator.user_status',
            'administrator.user_password_reset',
            'user.role_index',
            'user.role_create',
            'user.role_store',
            'user.role_update',
            'user.role_destroy',
            'user.permission',
            'settings.institute',
            'settings.report',
            'settings.sms_gateway',
            'settings.sms_gateway_test',
            'site.settings',
            'site.analytics',
        ] as $routeName) {
            $route = Route::getRoutes()->getByName($routeName);

            $this->assertNotNull($route, "Missing route {$routeName}.");
            $this->assertContains('superadmin', $route->gatherMiddleware(), "Route {$routeName} is not superadmin-only.");
        }

        $routes = Route::getRoutes()->getRoutes();
        foreach (['make-link/{code}', 'cache-clear/{code}', 'create-triggers/{code}'] as $uri) {
            $route = collect($routes)->first(function ($candidate) use ($uri) {
                return $candidate->uri() === $uri;
            });

            $this->assertNotNull($route, "Missing route {$uri}.");
            $this->assertContains('superadmin', $route->gatherMiddleware(), "Route {$uri} is not superadmin-only.");
        }

        $this->assertContains('superadmin', config('log-viewer.middleware'));
        $this->assertContains('superadmin', config('log-viewer.api_middleware'));
    }

    public function test_system_log_menu_is_visible_only_to_superadmins()
    {
        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $superAdmin->two_factor_secret = 'configured-for-route-test';
        $superAdmin->two_factor_confirmed_at = now();

        Cache::put('roles', collect());
        $this->actingAs($superAdmin);
        $html = view('backend.partial.leftsidebar', ['frontend_website' => true])->render();

        $this->assertStringContainsString('System Log', $html);
        $this->assertStringContainsString('Two-factor authentication', $html);
        $this->assertLessThan(
            strpos($html, 'Two-factor authentication'),
            strpos($html, 'System Log')
        );
        $this->assertStringContainsString('Activity / Audit Logs', $html);
        $this->assertStringContainsString('Database Backups', $html);
    }
}
