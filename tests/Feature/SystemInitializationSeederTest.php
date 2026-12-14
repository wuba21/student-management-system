<?php

namespace Tests\Feature;

use App\Http\Helpers\AppHelper;
use App\Http\Controllers\Backend\MarkController;
use App\IClass;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;
use DatabaseSeeder;
use DemoAppDataSeeder;
use DemoSiteDataSeeder;
use UsersTableSeeder;
use Database\Seeders\EthiopianEducationStructureSeeder;

class SystemInitializationSeederTest extends TestCase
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
        $schema->create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->boolean('deletable')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('permissions', function (Blueprint $table) {
            $table->increments('id');
            $table->string('slug');
            $table->string('name');
            $table->string('group')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        $schema->create('roles_permissions', function (Blueprint $table) {
            $table->unsignedInteger('role_id');
            $table->unsignedInteger('permission_id');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username');
        });
        $schema->create('app_metas', function (Blueprint $table) {
            $table->increments('id');
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
        });
        $schema->create('i_classes', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('numeric_value')->nullable();
            $table->integer('order')->default(0);
            $table->string('group',20)->nullable();
            $table->boolean('have_elective_subject')->default(false);
            $table->boolean('have_selective_subject')->default(false);
            $table->unsignedInteger('max_selective_subject')->nullable();
            $table->unsignedInteger('duration')->default(1);
            $table->unsignedInteger('is_open_for_admission')->default(0);
            $table->string('status',1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
        });
        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
        });
        $schema->create('sections', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('capacity');
            $table->string('status', 1)->default('1');
            $table->softDeletes();
        });
        $schema->create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('section_id');
            $table->unsignedInteger('roll_no')->nullable();
            $table->string('status', 1)->default('1');
            $table->softDeletes();
        });
    }

    public function test_system_initialization_is_repeatable_and_does_not_create_school_records()
    {
        $this->seed(DatabaseSeeder::class);
        $firstCounts = [
            DB::table('roles')->count(),
            DB::table('permissions')->count(),
            DB::table('roles_permissions')->count(),
        ];

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstCounts, [
            DB::table('roles')->count(),
            DB::table('permissions')->count(),
            DB::table('roles_permissions')->count(),
        ]);
        $this->assertSame(8, DB::table('roles')->count());
        $registrarRoleId = DB::table('roles')->where('name', 'Registrar')->value('id');
        $this->assertNotNull($registrarRoleId);
        foreach ([
            'admissions.review_index',
            'admissions.review_decision',
            'admissions.review_document',
            'student.index',
            'student.list_by_filter',
            'student.create',
            'student.store',
        ] as $slug) {
            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');
            $this->assertTrue(DB::table('roles_permissions')
                ->where('role_id', $registrarRoleId)
                ->where('permission_id', $permissionId)
                ->exists(), "Registrar role is missing permission {$slug}.");
        }
        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('app_metas')->count());
        $this->assertSame(0, DB::table('i_classes')->count());
        $this->assertSame(0, DB::table('students')->count());

        $superAdminOnlyPermissions = [
            'user.role_index',
            'administrator.user_index',
            'administrator.user_password_reset',
            'app_log',
            'user.permission',
            'settings.institute',
            'settings.report',
            'settings.sms_gateway',
            'site.settings',
            'site.analytics',
        ];
        foreach ($superAdminOnlyPermissions as $slug) {
            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');

            $this->assertNotNull($permissionId, "Missing permission {$slug}.");
            $this->assertFalse(DB::table('roles_permissions')
                ->where('role_id', AppHelper::USER_ADMIN)
                ->where('permission_id', $permissionId)
                ->exists(), "Admin role unexpectedly has restricted permission {$slug}.");
            $this->assertFalse(DB::table('roles_permissions')
                ->whereIn('role_id', [
                    $registrarRoleId,
                    AppHelper::USER_TEACHER,
                    AppHelper::USER_STUDENT,
                    AppHelper::USER_PARENTS,
                    AppHelper::USER_ACCOUNTANT,
                    AppHelper::USER_LIBRARIAN,
                    AppHelper::USER_RECEPTIONIST,
                ])
                ->where('permission_id', $permissionId)
                ->exists(), "Non-admin role received permission {$slug}.");
        }

        $operationalPermissionId = DB::table('permissions')->where('slug', 'student.index')->value('id');
        $this->assertTrue(DB::table('roles_permissions')
            ->where('role_id', AppHelper::USER_ADMIN)
            ->where('permission_id', $operationalPermissionId)
            ->exists(), 'Admin role is missing operational user-management access.');
    }

    public function test_system_initialization_preserves_existing_records_and_custom_access()
    {
        DB::table('roles')->insert([
            'id' => 20,
            'name' => 'Custom role',
            'deletable' => true,
        ]);
        DB::table('permissions')->insert([
            'id' => 500,
            'slug' => 'custom.permission',
            'name' => 'Custom permission',
            'group' => 'Custom',
            'created_at' => now(),
        ]);
        DB::table('roles_permissions')->insert([
            'role_id' => 20,
            'permission_id' => 500,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('users')->insert(['id' => 1, 'username' => 'existing-account']);
        DB::table('app_metas')->insert([
            'id' => 1,
            'meta_key' => 'institute_settings',
            'meta_value' => 'existing-settings',
        ]);
        DB::table('i_classes')->insert(['id' => 1, 'name' => 'Existing class']);
        DB::table('students')->insert(['id' => 1, 'name' => 'Existing student']);

        $this->seed(DatabaseSeeder::class);
        $firstCounts = [
            DB::table('roles')->count(),
            DB::table('permissions')->count(),
            DB::table('roles_permissions')->count(),
        ];
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstCounts, [
            DB::table('roles')->count(),
            DB::table('permissions')->count(),
            DB::table('roles_permissions')->count(),
        ]);
        $this->assertSame('existing-account', DB::table('users')->where('id', 1)->value('username'));
        $this->assertSame('existing-settings', DB::table('app_metas')->where('id', 1)->value('meta_value'));
        $this->assertSame('Existing class', DB::table('i_classes')->where('id', 1)->value('name'));
        $this->assertSame('Existing student', DB::table('students')->where('id', 1)->value('name'));
        $this->assertTrue(DB::table('roles_permissions')
            ->where('role_id', 20)
            ->where('permission_id', 500)
            ->exists());
        $this->assertSame('Custom permission', DB::table('permissions')->where('id', 500)->value('name'));
        $this->assertSame(AppHelper::USER_ADMIN, (int) DB::table('roles')->where('name', 'Admin')->value('id'));
    }

    public function test_reseeding_revokes_legacy_superadmin_permissions_from_admin_role()
    {
        $this->seed(DatabaseSeeder::class);

        $permissionId = DB::table('permissions')->where('slug', 'settings.institute')->value('id');
        DB::table('roles_permissions')->insert([
            'role_id' => AppHelper::USER_ADMIN,
            'permission_id' => $permissionId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Cache::put('permission_role'.$permissionId, collect(['stale-admin-grant']));

        (new \PermissionTableSeeder())->run();

        $this->assertNotNull(DB::table('roles_permissions')
            ->where('role_id', AppHelper::USER_ADMIN)
            ->where('permission_id', $permissionId)
            ->whereNotNull('deleted_at')
            ->value('deleted_at'));
        $this->assertFalse(Cache::has('permission_role'.$permissionId));
    }

    public function test_initialization_clears_cached_permission_roles_when_adding_a_grant()
    {
        $this->seed(DatabaseSeeder::class);

        $permissionId = DB::table('permissions')->where('slug', 'user.dashboard')->value('id');
        DB::table('roles_permissions')
            ->where('role_id', AppHelper::USER_TEACHER)
            ->where('permission_id', $permissionId)
            ->delete();
        Cache::put('permission_role'.$permissionId, collect());

        (new \PermissionTableSeeder())->run();

        $this->assertTrue(DB::table('roles_permissions')
            ->where('role_id', AppHelper::USER_TEACHER)
            ->where('permission_id', $permissionId)
            ->whereNull('deleted_at')
            ->exists());
        $this->assertFalse(Cache::has('permission_role'.$permissionId));
    }

    public function test_default_users_and_demo_seeders_are_blocked_in_production()
    {
        config([
            'app.env' => 'production',
            'app.demo_seeders_enabled' => true,
            'app.demo_seed_database' => ':memory:',
        ]);
        $this->app['env'] = 'production';

        foreach ([new UsersTableSeeder(), new DemoAppDataSeeder(), new DemoSiteDataSeeder()] as $seeder) {
            try {
                $seeder->run();
                $this->fail('A protected seeder ran in production.');
            } catch (RuntimeException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }
        }

        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('i_classes')->count());
    }

    public function test_demo_seeders_require_explicit_enablement_and_matching_database()
    {
        config([
            'app.env' => 'local',
            'app.demo_seeders_enabled' => true,
            'app.demo_seed_database' => 'some-other-database',
        ]);
        $this->app['env'] = 'local';

        try {
            (new DemoAppDataSeeder())->run();
            $this->fail('Demo seeding ran without a matching isolated database.');
        } catch (RuntimeException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertSame(0, DB::table('i_classes')->count());
    }

    public function test_ethiopian_grade_structure_uses_grade_and_stream_order()
    {
        $this->seed(EthiopianEducationStructureSeeder::class);

        $grades = IClass::orderBy('order', 'asc')
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($class) {
                return [
                    'name' => $class->name,
                    'code' => (int) $class->numeric_value,
                    'order' => (int) $class->order,
                    'group' => $class->group,
                ];
            })
            ->all();

        $this->assertCount(6, $grades);
        $this->assertSame([92, 93, 94, 95, 96, 97], array_column($grades, 'code'));
        $this->assertSame([9, 10, 11, 11, 12, 12], array_column($grades, 'order'));
        $this->assertTrue(IClass::where('name', 'Grade 11 - Natural Science')->exists());
        $this->assertTrue(IClass::where('name', 'Grade 12 - Social Science')->exists());
    }

    public function test_superadmin_bypasses_undefined_sidebar_permissions()
    {
        $superAdmin = new \App\User();
        $superAdmin->is_super_admin = true;

        $this->assertTrue(Gate::forUser($superAdmin)->allows('missing.sidebar.permission'));
    }

    public function test_promotion_allocates_only_free_section_seats_and_unused_roll_numbers()
    {
        DB::table('sections')->insert([
            ['id' => 1, 'name' => 'A', 'class_id' => 20, 'capacity' => 2, 'status' => '1'],
            ['id' => 2, 'name' => 'B', 'class_id' => 20, 'capacity' => 3, 'status' => '1'],
        ]);
        DB::table('registrations')->insert([
            [
                'academic_year_id' => 2026,
                'class_id' => 20,
                'section_id' => 1,
                'roll_no' => 1,
                'status' => '1',
                'deleted_at' => null,
            ],
            [
                'academic_year_id' => 2026,
                'class_id' => 20,
                'section_id' => 1,
                'roll_no' => 2,
                'status' => '1',
                'deleted_at' => null,
            ],
            [
                'academic_year_id' => 2026,
                'class_id' => 20,
                'section_id' => 2,
                'roll_no' => 1,
                'status' => '1',
                'deleted_at' => null,
            ],
            [
                'academic_year_id' => 2026,
                'class_id' => 20,
                'section_id' => 2,
                'roll_no' => 2,
                'status' => '1',
                'deleted_at' => now(),
            ],
        ]);

        $controller = new MarkController();
        $getSections = new \ReflectionMethod(MarkController::class, 'getPromotionSections');
        $getSections->setAccessible(true);
        $sections = $getSections->invoke($controller, 20, 2026);

        $this->assertSame([0, 2], array_column($sections, 'remaining_capacity'));

        $allocateSection = new \ReflectionMethod(MarkController::class, 'allocatePromotionSection');
        $allocateSection->setAccessible(true);
        $sectionIndex = 0;
        $arguments = [&$sections, &$sectionIndex];
        $this->assertSame([2, 2], $allocateSection->invokeArgs($controller, $arguments));
        $this->assertSame([2, 3], $allocateSection->invokeArgs($controller, $arguments));
        $this->assertSame([0, 0], array_column($sections, 'remaining_capacity'));

        $this->expectException(RuntimeException::class);
        $allocateSection->invokeArgs($controller, $arguments);
    }

    public function test_legacy_migrations_refuse_to_replace_existing_history_tables()
    {
        $migrations = [
            [
                'file' => '2018_08_14_055151_create_i_classes_table.php',
                'class' => 'CreateIClassesTable',
                'table' => 'i_class_history',
            ],
            [
                'file' => '2018_08_14_064130_create_sections_table.php',
                'class' => 'CreateSectionsTable',
                'table' => 'section_history',
            ],
            [
                'file' => '2019_01_12_151224_create_subjects_table.php',
                'class' => 'CreateSubjectsTable',
                'table' => 'subject_history',
            ],
        ];

        foreach ($migrations as $migration) {
            Schema::connection('sqlite')->create($migration['table'], function (Blueprint $table) {
                $table->increments('id');
                $table->string('preserved_value');
            });
            DB::table($migration['table'])->insert([
                'id' => 1,
                'preserved_value' => 'keep',
            ]);

            require_once base_path('database/migrations/'.$migration['file']);
            $migrationInstance = new $migration['class']();

            try {
                $migrationInstance->up();
                $this->fail('A migration continued despite an existing history table.');
            } catch (RuntimeException $exception) {
                $this->assertNotSame('', $exception->getMessage());
            }

            $this->assertSame(
                'keep',
                DB::table($migration['table'])->where('id', 1)->value('preserved_value')
            );
        }
    }
}
