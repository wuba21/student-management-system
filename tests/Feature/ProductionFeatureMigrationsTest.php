<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductionFeatureMigrationsTest extends TestCase
{
    public function test_new_migrations_add_required_tables_and_preserve_existing_users()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('email')->nullable();
            $table->timestamps();
        });
        DB::table('users')->insert([
            'email' => 'existing@example.test',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        require_once database_path('migrations/2026_12_10_100000_add_email_verification_to_users.php');
        require_once database_path('migrations/2026_12_10_090000_create_system_audit_and_backups_tables.php');
        require_once database_path('migrations/2026_12_10_110000_create_database_queue_tables.php');
        require_once database_path('migrations/2026_12_10_130000_create_laravel_queue_jobs_table.php');
        require_once database_path('migrations/2026_12_10_150000_add_two_factor_and_login_lockout_to_users.php');
        require_once database_path('migrations/2026_12_10_160000_add_two_factor_last_used_counter_to_users.php');

        (new \AddEmailVerificationToUsers())->up();
        (new \CreateSystemAuditAndBackupsTables())->up();
        (new \CreateDatabaseQueueTables())->up();
        (new \CreateLaravelQueueJobsTable())->up();
        (new \AddTwoFactorAndLoginLockoutToUsers())->up();
        (new \AddTwoFactorLastUsedCounterToUsers())->up();

        $existingUser = DB::table('users')->where('email', 'existing@example.test')->first();
        $this->assertNotNull($existingUser->email_verified_at);
        $this->assertSame(1, DB::table('users')->count());
        $this->assertTrue(Schema::hasColumn('users', 'two_factor_secret'));
        $this->assertTrue(Schema::hasColumn('users', 'two_factor_recovery_codes'));
        $this->assertTrue(Schema::hasColumn('users', 'two_factor_last_used_counter'));
        $this->assertTrue(Schema::hasColumn('users', 'locked_until'));
        $this->assertTrue(Schema::hasTable('system_audit_logs'));
        $this->assertTrue(Schema::hasTable('database_backups'));
        $this->assertTrue(Schema::hasTable('jobs'));
        $this->assertTrue(Schema::hasTable('laravel_jobs'));
        $this->assertSame('laravel_jobs', config('queue.connections.database.table'));
        $this->assertTrue(Schema::hasTable('failed_jobs'));
    }

    public function test_queue_migration_preserves_preexisting_jobs_table_and_data()
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('existing_payload');
        });
        DB::table('jobs')->insert(['existing_payload' => 'keep-this-job']);

        require_once database_path('migrations/2026_12_10_110000_create_database_queue_tables.php');
        $migration = new \CreateDatabaseQueueTables();
        $migration->up();
        $migration->down();

        $this->assertTrue(Schema::hasColumn('jobs', 'existing_payload'));
        $this->assertSame('keep-this-job', DB::table('jobs')->value('existing_payload'));
    }

    public function test_legacy_jobs_table_is_upgraded_without_losing_existing_data()
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('existing_payload');
        });
        DB::table('jobs')->insert(['existing_payload' => 'keep-this-job']);

        require_once database_path('migrations/2026_12_10_120000_upgrade_legacy_jobs_table_for_database_queue.php');
        (new \UpgradeLegacyJobsTableForDatabaseQueue())->up();

        $legacyJob = DB::table('jobs')->first();
        $this->assertSame('keep-this-job', $legacyJob->existing_payload);
        $this->assertSame('__legacy__', $legacyJob->queue);
        $this->assertTrue(Schema::hasColumn('jobs', 'payload'));
        $this->assertTrue(Schema::hasColumn('jobs', 'attempts'));
        $this->assertTrue(Schema::hasColumn('jobs', 'reserved_at'));
        $this->assertTrue(Schema::hasColumn('jobs', 'available_at'));
        $this->assertTrue(Schema::hasColumn('jobs', 'created_at'));
    }
}
