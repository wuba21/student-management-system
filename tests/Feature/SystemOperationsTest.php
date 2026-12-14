<?php

namespace Tests\Feature;

use App\DatabaseBackup;
use App\Http\Helpers\AppHelper;
use App\Services\AuditLogger;
use App\Services\DatabaseBackupDeletionService;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use App\Services\TotpService;
use App\SystemAuditLog;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Tests\TestCase;

class SystemOperationsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.debug' => true,
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('phone_no', 15)->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->boolean('force_logout')->default(false);
            $table->boolean('status')->default(true);
            $table->boolean('is_super_admin')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->longText('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->json('two_factor_recovery_codes')->nullable();
            $table->unsignedBigInteger('two_factor_last_used_counter')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('login_failure_window_started_at')->nullable();
            $table->timestamp('locked_until')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->unsignedInteger('deleted_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('system_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('actor_id')->nullable()->index();
            $table->string('action')->index();
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('database_backups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('created_by')->nullable();
            $table->string('filename');
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->string('driver');
            $table->timestamps();
        });

        Schema::create('database_backup_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->unsignedSmallInteger('retention_days')->nullable();
            $table->string('format', 24)->default('zip');
            $table->timestamps();
        });
        DB::table('database_backup_settings')->insert([
            'id' => 1,
            'retention_days' => 30,
            'format' => 'zip',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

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

        Cache::put('app_settings', []);
        foreach ([
            'system_log.audit',
            'system_log.backups',
            'system_log.backups.create',
            'system_log.backups.download',
            'system_log.backups.delete',
            'system_log.backups.settings.update',
        ] as $ability) {
            Gate::define($ability, function () {
                return true;
            });
        }
    }

    public function test_audit_observer_records_actor_and_changed_fields_without_secrets()
    {
        $actor = User::create([
            'name' => 'Audit Actor',
            'username' => 'audit-actor',
            'password' => 'actor-password',
        ]);
        $this->actingAs($actor);

        $target = User::create([
            'name' => 'Before Update',
            'username' => 'audit-target',
            'password' => 'sensitive-password',
        ]);

        $created = SystemAuditLog::where('action', 'user.created')
            ->where('subject_id', (string) $target->id)
            ->firstOrFail();
        $this->assertSame($actor->id, $created->actor_id);
        $this->assertNull($created->ip_address);
        $this->assertContains('name', $created->metadata['fields']);
        $this->assertNotContains('password', $created->metadata['fields']);

        $target->name = 'After Update';
        $target->save();
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'user.updated',
            'subject_id' => (string) $target->id,
        ]);
    }

    public function test_system_log_and_backup_routes_are_superadmin_only()
    {
        config(['app.debug' => false]);
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        $this->actingAs($admin)
            ->get(route('system_log.audit'))
            ->assertForbidden()
            ->assertSeeText('Contact your system administrator if you need access.');
        $this->actingAs($admin)
            ->get(route('system_log.backups'))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('system_log.backups.create'))
            ->assertForbidden();
        DB::table('database_backups')->insert([
            'created_by' => null,
            'filename' => 'backup.sqlite',
            'path' => 'backups/backup.sqlite',
            'size' => 1,
            'driver' => 'sqlite',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->actingAs($admin)
            ->get(route('system_log.backups.download', 1))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('system_log.backups.delete', 1))
            ->assertForbidden();
        $this->actingAs($admin)
            ->post(route('system_log.backups.settings.update'), [
                'retention_days' => 60,
                'format' => 'driver_default',
            ])
            ->assertForbidden();

        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $this->markTwoFactorEnrolled($superAdmin);

        $this->actingAs($superAdmin)
            ->get(route('system_log.audit'))
            ->assertOk();
        $this->actingAs($superAdmin)
            ->get(route('system_log.backups'))
            ->assertOk();
    }

    public function test_custom_404_and_500_pages_render_with_correct_statuses()
    {
        config(['app.debug' => false]);
        Route::get('/test-error-403', function () {
            abort(403);
        });
        Route::get('/test-error-500', function () {
            abort(500);
        });

        $this->get('/test-error-403')
            ->assertForbidden()
            ->assertSeeText('Access denied');
        $this->get('/route-that-does-not-exist')
            ->assertNotFound()
            ->assertSeeText('Page not found');
        $this->get('/test-error-500')
            ->assertStatus(500)
            ->assertSeeText('Something went wrong');
    }

    public function test_log_viewer_back_link_uses_the_current_application_origin()
    {
        $request = Request::create('http://127.0.0.1:8000/logs', 'GET');
        $response = (new \App\Http\Middleware\SetLogViewerBackUrl())
            ->handle($request, function () {
                return response('ok');
            });

        $this->assertSame('ok', $response->getContent());
        $this->assertSame('http://127.0.0.1:8000', config('log-viewer.back_to_system_url'));
    }

    public function test_login_throttling_audits_failed_attempts_and_lockout()
    {
        RateLimiter::clear(\App\Http\Middleware\ThrottleLoginAttempts::keyFor(
            request()->merge(['username' => 'missing-user'])
        ));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'username' => 'missing-user',
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'));
        }

        $this->post(route('login'), [
            'username' => 'missing-user',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('error');

        $this->assertSame(5, SystemAuditLog::where('action', 'auth.login_failed')->count());
        $this->assertSame(1, SystemAuditLog::where('action', 'auth.login_locked')->count());
        $this->assertSame(
            '127.0.0.1',
            SystemAuditLog::where('action', 'auth.login_failed')->firstOrFail()->ip_address
        );
    }

    public function test_login_success_message_uses_the_assigned_role()
    {
        Cache::put('app_settings', ['academic_year' => 2026]);

        foreach ([
            [AppHelper::USER_ADMIN, 'Admin'],
            [AppHelper::USER_TEACHER, 'Teacher'],
            [AppHelper::USER_STUDENT, 'Student'],
        ] as [$roleId, $roleName]) {
            DB::table('roles')->insert([
                'id' => $roleId,
                'name' => $roleName,
                'deletable' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user = User::create([
                'name' => $roleName.' User',
                'username' => strtolower($roleName).'-login',
                'password' => Hash::make('correct-password'),
                'status' => true,
            ]);
            DB::table('user_roles')->insert([
                'user_id' => $user->id,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->post(route('login'), [
                'username' => $user->username,
                'password' => 'correct-password',
            ])
                ->assertRedirect(route('user.dashboard'))
                ->assertSessionHas('success', "Welcome to your {$roleName} dashboard.");

            $this->get(route('logout'));
        }
    }

    public function test_operational_exports_are_permission_checked_and_audited()
    {
        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;

        Gate::define('student.index', function () {
            return false;
        });
        $this->actingAs($admin)
            ->get(route('student.export.csv'))
            ->assertForbidden();
        $this->assertSame(0, SystemAuditLog::where('action', 'export.students.csv')->count());

        Gate::define('student.index', function () {
            return true;
        });
        $this->actingAs($admin)
            ->get(route('student.export.csv'))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertSame(1, SystemAuditLog::where('action', 'export.students.csv')->count());
    }

    public function test_new_accounts_must_verify_email_and_mail_notifications_are_queued()
    {
        $user = User::create([
            'name' => 'Unverified User',
            'username' => 'unverified-user',
            'email' => 'unverified@example.test',
            'password' => 'temporary-password',
        ]);

        $this->actingAs($user)
            ->get(route('user.dashboard'))
            ->assertRedirect(route('verification.notice'));
        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSeeText('Verify your email address');

        $this->assertInstanceOf(ShouldQueue::class, new ResetPassword('token'));
        $this->assertInstanceOf(ShouldQueue::class, new VerifyEmail());
    }

    public function test_legacy_accounts_keep_access_until_verification_migration_is_applied()
    {
        Route::get('/test-legacy-dashboard', function () {
            return 'dashboard available';
        })->middleware(['auth', 'verified']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });

        $legacyAdmin = new User();
        $legacyAdmin->email = 'legacy-admin@example.test';
        $legacyAdmin->is_super_admin = true;
        $legacyAdmin->force_logout = false;

        $this->actingAs($legacyAdmin)
            ->get('/test-legacy-dashboard')
            ->assertOk()
            ->assertSeeText('dashboard available');
    }

    public function test_changing_an_account_email_requires_verification_again()
    {
        $user = User::create([
            'name' => 'Verified User',
            'username' => 'verified-user',
            'email' => 'verified@example.test',
            'password' => 'temporary-password',
        ]);
        $user->email_verified_at = now();
        $user->save();
        $this->assertTrue($user->hasVerifiedEmail());

        $user->email = 'new-address@example.test';
        $user->save();

        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_superadmin_can_generate_and_download_a_sqlite_backup()
    {
        $databasePath = tempnam(sys_get_temp_dir(), 'school-backup-test-');
        $relativeBackupPath = null;
        config([
            'database.default' => 'backup_testing',
            'database.connections.backup_testing' => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
            ],
        ]);
        DB::purge('backup_testing');

        try {
            Schema::connection('backup_testing')->create('database_backups', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('created_by')->nullable();
                $table->string('filename');
                $table->string('path');
                $table->unsignedBigInteger('size');
                $table->string('driver');
                $table->timestamps();
            });
            Schema::connection('backup_testing')->create('system_audit_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('actor_id')->nullable();
                $table->string('action');
                $table->string('subject_type')->nullable();
                $table->string('subject_id')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
            Schema::connection('backup_testing')->create('database_backup_settings', function (Blueprint $table) {
                $table->unsignedTinyInteger('id')->primary();
                $table->unsignedSmallInteger('retention_days')->nullable();
                $table->string('format', 24)->default('zip');
                $table->timestamps();
            });
            DB::connection('backup_testing')->table('database_backup_settings')->insert([
                'id' => 1,
                'retention_days' => 30,
                'format' => 'zip',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $superAdmin = new User();
            $superAdmin->is_super_admin = true;
            $superAdmin->force_logout = false;
            $this->markTwoFactorEnrolled($superAdmin);
            $response = $this->actingAs($superAdmin)
                ->post(route('system_log.backups.create'));

            $response->assertRedirect(route('system_log.backups'));
            $backup = DatabaseBackup::firstOrFail();
            $relativeBackupPath = $backup->path;
            $this->assertFileExists(Storage::disk('local')->path($relativeBackupPath));
            $this->assertSame('zip', pathinfo($backup->filename, PATHINFO_EXTENSION));
            $archive = new \ZipArchive();
            $this->assertTrue($archive->open(Storage::disk('local')->path($relativeBackupPath)) === true);
            $this->assertSame(1, $archive->numFiles);
            $this->assertStringEndsWith('.sqlite', $archive->getNameIndex(0));
            $archive->close();

            $this->actingAs($superAdmin)
                ->get(route('system_log.backups.download', $backup))
                ->assertOk()
                ->assertHeader('content-disposition');
        } finally {
            if ($relativeBackupPath) {
                Storage::disk('local')->delete($relativeBackupPath);
            }
            DB::purge('backup_testing');
            if (is_file($databasePath)) {
                unlink($databasePath);
            }
        }
    }

    public function test_superadmin_can_delete_a_backup_and_the_action_is_audited()
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/test-backup.zip', 'backup-content');
        $backup = DatabaseBackup::create([
            'filename' => 'test-backup.zip',
            'path' => 'backups/test-backup.zip',
            'size' => 14,
            'driver' => 'sqlite',
        ]);

        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $this->markTwoFactorEnrolled($superAdmin);

        $this->actingAs($superAdmin)
            ->post(route('system_log.backups.delete', $backup))
            ->assertRedirect(route('system_log.backups'));

        $this->assertDatabaseMissing('database_backups', ['id' => $backup->id]);
        $this->assertFalse(Storage::disk('local')->exists('backups/test-backup.zip'));
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'database_backup.deleted',
            'subject_id' => (string) $backup->id,
        ]);
    }

    public function test_superadmin_can_update_backup_settings_and_audit_the_change()
    {
        $superAdmin = new User();
        $superAdmin->is_super_admin = true;
        $superAdmin->force_logout = false;
        $this->markTwoFactorEnrolled($superAdmin);

        $this->actingAs($superAdmin)
            ->post(route('system_log.backups.settings.update'), [
                'retention_days' => 45,
                'format' => 'driver_default',
            ])
            ->assertRedirect(route('system_log.backups'));

        $this->assertDatabaseHas('database_backup_settings', [
            'id' => 1,
            'retention_days' => 45,
            'format' => 'driver_default',
        ]);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'database_backup.settings_updated',
            'subject_id' => '1',
        ]);
    }

    public function test_backup_retention_removes_expired_files_and_records()
    {
        Storage::fake('local');
        Storage::disk('local')->put('backups/expired.zip', 'expired');
        Storage::disk('local')->put('backups/recent.zip', 'recent');
        $expired = DatabaseBackup::create([
            'filename' => 'expired.zip',
            'path' => 'backups/expired.zip',
            'size' => 7,
            'driver' => 'sqlite',
        ]);
        $expired->forceFill([
            'created_at' => now()->subDays(31),
            'updated_at' => now()->subDays(31),
        ])->save();
        $recent = DatabaseBackup::create([
            'filename' => 'recent.zip',
            'path' => 'backups/recent.zip',
            'size' => 6,
            'driver' => 'sqlite',
        ]);

        $this->artisan('backups:prune')->assertExitCode(0);

        $this->assertDatabaseMissing('database_backups', ['id' => $expired->id]);
        $this->assertDatabaseHas('database_backups', ['id' => $recent->id]);
        $this->assertFalse(Storage::disk('local')->exists('backups/expired.zip'));
        $this->assertTrue(Storage::disk('local')->exists('backups/recent.zip'));
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'database_backup.expired',
            'subject_id' => (string) $expired->id,
        ]);
    }

    public function test_authenticator_totp_matches_rfc_6238_vector()
    {
        $totp = app(TotpService::class);
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';

        $this->assertSame('287082', $totp->codeAt($secret, 1));
        $this->assertTrue($totp->verify($secret, '287082', 59));
        $this->assertFalse($totp->verify($secret, '000000', 59));
    }

    public function test_authenticator_code_cannot_be_replayed()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-replay');
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_confirmed_at = now();
        $user->save();
        $code = $totp->codeAt($secret, intdiv(time(), 30));

        $this->assertTrue($totp->verifyAndConsume($user, $code));
        $this->assertFalse($totp->verifyAndConsume($user->fresh(), $code));
    }

    public function test_superadmin_login_requires_a_valid_authenticator_code()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-login');
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_confirmed_at = now();
        $user->save();
        $code = $totp->codeAt($secret, intdiv(time(), 30));

        $loginResponse = $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'correct-password',
        ]);
        $loginResponse->assertRedirect(route('two_factor.challenge'))
            ->assertSessionHas('two_factor.pending_user_id', $user->id);

        $this->assertGuest();
        $this->get(route('two_factor.challenge'))
            ->assertOk()
            ->assertSeeText('authenticator app');

        Cache::put('app_settings', ['academic_year' => 2026]);
        $this->post(route('two_factor.challenge.verify'), ['code' => $code])
            ->assertRedirect(route('user.dashboard'))
            ->assertSessionHas('success', 'Welcome to your Super Admin dashboard.');

        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'auth.login_succeeded',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_superadmin_setup_prompt_is_once_per_session_and_can_be_completed()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-enroll');
        Route::get('/test-two-factor-required', function () {
            return 'protected';
        })->middleware(['auth', 'verified', 'twofactor']);

        $this->actingAs($user)
            ->get('/test-two-factor-required')
            ->assertRedirect(route('two_factor.settings'));

        $this->actingAs($user)
            ->get(route('two_factor.settings'))
            ->assertOk()
            ->assertSeeText('Set up an authenticator app');
        $this->get('/test-two-factor-required')
            ->assertOk()
            ->assertSeeText('protected');

        $secret = Crypt::decryptString($user->fresh()->two_factor_secret);
        $code = app(TotpService::class)->codeAt($secret, intdiv(time(), 30));
        $this->post(route('two_factor.confirm'), [
            'code' => $code,
            'setup_fingerprint' => hash('sha256', $secret),
        ])
            ->assertRedirect(route('two_factor.settings'));

        $this->assertNotNull($user->fresh()->two_factor_confirmed_at);
        $this->assertCount(8, $user->fresh()->two_factor_recovery_codes);
        $this->get('/test-two-factor-required')
            ->assertOk()
            ->assertSeeText('protected');
    }

    public function test_superadmin_setup_shows_local_qr_and_can_rotate_pending_secret()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-qr');

        $page = $this->actingAs($user)
            ->get(route('two_factor.settings'))
            ->assertOk()
            ->assertSeeText('Scan this QR code')
            ->assertSeeText('refresh this page and scan the updated QR code')
            ->assertSee('data:image/svg+xml;base64,', false);

        preg_match('/data:image\/svg\+xml;base64,([A-Za-z0-9+\/=]+)/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $this->assertStringContainsString('<svg', base64_decode($matches[1]));

        $previousSecret = Crypt::decryptString($user->fresh()->two_factor_secret);
        $this->post(route('two_factor.regenerate_setup'))
            ->assertRedirect(route('two_factor.settings'));

        $freshUser = $user->fresh();
        $this->assertNotSame($previousSecret, Crypt::decryptString($freshUser->two_factor_secret));
        $this->assertNull($freshUser->two_factor_last_used_counter);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'auth.two_factor_setup_secret_regenerated',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_stale_setup_page_is_rejected_with_refresh_instructions()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-stale-qr');
        $this->actingAs($user)->get(route('two_factor.settings'))->assertOk();

        $oldSecret = Crypt::decryptString($user->fresh()->two_factor_secret);
        $oldFingerprint = hash('sha256', $oldSecret);
        $oldCode = app(TotpService::class)->codeAt($oldSecret, intdiv(time(), 30));

        $this->post(route('two_factor.regenerate_setup'))
            ->assertRedirect(route('two_factor.settings'));

        $this->post(route('two_factor.confirm'), [
            'code' => $oldCode,
            'setup_fingerprint' => $oldFingerprint,
        ])->assertSessionHasErrors([
            'code' => 'This setup page is out of date. Refresh it and scan the current QR code before trying again.',
        ]);

        $this->assertNull($user->fresh()->two_factor_confirmed_at);
        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'auth.two_factor_setup_stale_key',
            'subject_id' => (string) $user->id,
        ]);
    }

    public function test_regular_admins_do_not_need_two_factor_but_cannot_manage_its_settings()
    {
        Route::get('/test-admin-two-factor-exempt', function () {
            return 'operational';
        })->middleware(['auth', 'verified', 'twofactor']);

        $admin = new User();
        $admin->is_super_admin = false;
        $admin->force_logout = false;
        $this->actingAs($admin)
            ->get('/test-admin-two-factor-exempt')
            ->assertOk()
            ->assertSeeText('operational');
        $this->actingAs($admin)
            ->get(route('two_factor.settings'))
            ->assertForbidden();
    }

    public function test_existing_superadmin_sessions_must_complete_two_factor_challenge()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-existing-session');
        $user->two_factor_secret = Crypt::encryptString(app(TotpService::class)->generateSecret());
        $user->two_factor_confirmed_at = now();
        $user->save();
        Route::get('/test-existing-superadmin-session', function () {
            return 'protected';
        })->middleware(['auth', 'verified', 'twofactor']);

        $response = $this->actingAs($user)->get('/test-existing-superadmin-session');
        $response->assertRedirect(route('two_factor.challenge'))
            ->assertSessionHas('two_factor.pending_user_id', $user->id);

        $this->assertGuest();
        $this->get(route('two_factor.challenge'))
            ->assertOk()
            ->assertSeeText('authenticator app');
    }

    public function test_recovery_code_is_consumed_after_superadmin_login()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-recovery');
        $totp = app(TotpService::class);
        $user->two_factor_secret = Crypt::encryptString($totp->generateSecret());
        $user->two_factor_confirmed_at = now();
        $recoveryCode = strtoupper(bin2hex(random_bytes(12)));
        $user->two_factor_recovery_codes = [hash('sha256', $recoveryCode)];
        $user->save();

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'correct-password',
        ])->assertRedirect(route('two_factor.challenge'));

        $this->post(route('two_factor.challenge.verify'), [
            'code' => implode('-', str_split($recoveryCode, 4)),
        ])->assertRedirect();

        $this->assertAuthenticatedAs($user);
        $this->assertSame([], $user->fresh()->two_factor_recovery_codes);
    }

    public function test_authenticator_challenge_is_throttled_and_locked_attempt_is_audited()
    {
        $user = $this->createTwoFactorSuperAdmin('totp-throttle');
        $totp = app(TotpService::class);
        $secret = $totp->generateSecret();
        $user->two_factor_secret = Crypt::encryptString($secret);
        $user->two_factor_confirmed_at = now();
        $user->save();
        $invalidCode = '000000';
        while ($totp->verify($secret, $invalidCode)) {
            $invalidCode = str_pad((string) (((int) $invalidCode + 1) % 1000000), 6, '0', STR_PAD_LEFT);
        }

        $this->post(route('login'), [
            'username' => $user->username,
            'password' => 'correct-password',
        ])->assertRedirect(route('two_factor.challenge'));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('two_factor.challenge.verify'), ['code' => $invalidCode])
                ->assertRedirect();
        }
        $this->post(route('two_factor.challenge.verify'), ['code' => $invalidCode])
            ->assertRedirect()
            ->assertSessionHasErrors('code');

        $this->assertDatabaseHas('system_audit_logs', [
            'action' => 'auth.two_factor_locked',
            'subject_id' => (string) $user->id,
        ]);
        $this->assertGuest();
    }

    public function test_five_failed_passwords_lock_the_account_across_ip_addresses()
    {
        $user = $this->createTwoFactorSuperAdmin('locked-account');
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'username' => $user->username,
                'password' => 'wrong-password',
            ])->assertRedirect(route('login'));
        }

        $this->assertTrue($user->fresh()->locked_until->isFuture());
        $this->assertSame(1, SystemAuditLog::where('action', 'auth.login_locked')
            ->where('subject_id', (string) $user->id)
            ->count());

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.20'])
            ->post(route('login'), [
                'username' => $user->username,
                'password' => 'correct-password',
            ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('error');
        $this->assertGuest();
    }

    public function test_password_reset_requests_are_throttled()
    {
        $forgotIp = '198.51.100.41';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $forgotIp])
                ->from(route('forgot'))
                ->post(route('forgot'), [
                    'email' => 'unknown@example.test',
                    'captcha' => 'invalid',
                ])
                ->assertRedirect(route('forgot'));
        }
        $this->withServerVariables(['REMOTE_ADDR' => $forgotIp])
            ->from(route('forgot'))
            ->post(route('forgot'), [
                'email' => 'unknown@example.test',
                'captcha' => 'invalid',
            ])
            ->assertStatus(429);

        $resetIp = '198.51.100.42';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => $resetIp])
                ->from(route('forgot'))
                ->post(route('reset', ['token' => 'invalid-token']), [
                    'token' => 'invalid-token',
                    'email' => 'unknown@example.test',
                    'password' => 'temporary-password',
                    'password_confirmation' => 'temporary-password',
                ])
                ->assertRedirect(route('forgot'));
        }
        $this->withServerVariables(['REMOTE_ADDR' => $resetIp])
            ->from(route('forgot'))
            ->post(route('reset', ['token' => 'invalid-token']), [
                'token' => 'invalid-token',
                'email' => 'unknown@example.test',
                'password' => 'temporary-password',
                'password_confirmation' => 'temporary-password',
            ])
            ->assertStatus(429);
    }

    private function createTwoFactorSuperAdmin(string $username): User
    {
        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Super Admin '.$username,
            'deletable' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::create([
            'name' => 'Two Factor Admin',
            'username' => $username,
            'email' => $username.'@example.test',
            'password' => Hash::make('correct-password'),
            'status' => true,
        ]);
        $user->is_super_admin = true;
        $user->email_verified_at = now();
        $user->save();
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function markTwoFactorEnrolled(User $user): void
    {
        $user->two_factor_secret = 'configured-for-route-test';
        $user->two_factor_confirmed_at = now();
    }
}
