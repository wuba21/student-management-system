<?php

namespace Tests\Feature;

use App\Http\Helpers\AppHelper;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;
use DatabaseSeeder;
use DemoAppDataSeeder;
use DemoSiteDataSeeder;
use UsersTableSeeder;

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
        });
        $schema->create('students', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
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
        $this->assertSame(7, DB::table('roles')->count());
        $this->assertSame(0, DB::table('users')->count());
        $this->assertSame(0, DB::table('app_metas')->count());
        $this->assertSame(0, DB::table('i_classes')->count());
        $this->assertSame(0, DB::table('students')->count());

        $adminOnlyPermissions = [
            'user.role_index',
            'administrator.user_index',
            'administrator.user_password_reset',
        ];
        foreach ($adminOnlyPermissions as $slug) {
            $permissionId = DB::table('permissions')->where('slug', $slug)->value('id');

            $this->assertNotNull($permissionId, "Missing permission {$slug}.");
            $this->assertTrue(DB::table('roles_permissions')
                ->where('role_id', AppHelper::USER_ADMIN)
                ->where('permission_id', $permissionId)
                ->exists(), "Admin role is missing permission {$slug}.");
            $this->assertFalse(DB::table('roles_permissions')
                ->whereIn('role_id', [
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
