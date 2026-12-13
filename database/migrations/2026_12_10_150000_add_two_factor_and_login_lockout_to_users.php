<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTwoFactorAndLoginLockoutToUsers extends Migration
{
    public function up()
    {
        $columns = [];
        if (!Schema::hasColumn('users', 'two_factor_secret')) {
            $columns[] = 'two_factor_secret';
        }
        if (!Schema::hasColumn('users', 'two_factor_confirmed_at')) {
            $columns[] = 'two_factor_confirmed_at';
        }
        if (!Schema::hasColumn('users', 'two_factor_recovery_codes')) {
            $columns[] = 'two_factor_recovery_codes';
        }
        if (!Schema::hasColumn('users', 'failed_login_attempts')) {
            $columns[] = 'failed_login_attempts';
        }
        if (!Schema::hasColumn('users', 'login_failure_window_started_at')) {
            $columns[] = 'login_failure_window_started_at';
        }
        if (!Schema::hasColumn('users', 'locked_until')) {
            $columns[] = 'locked_until';
        }

        if (!$columns) {
            return;
        }

        Schema::table('users', function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) {
                if ($column === 'two_factor_secret') {
                    $table->longText($column)->nullable();
                } elseif ($column === 'two_factor_confirmed_at' || $column === 'locked_until' || $column === 'login_failure_window_started_at') {
                    $table->timestamp($column)->nullable();
                } elseif ($column === 'two_factor_recovery_codes') {
                    $table->json($column)->nullable();
                } elseif ($column === 'failed_login_attempts') {
                    $table->unsignedTinyInteger($column)->default(0);
                }
            }
        });
    }

    public function down()
    {
        $columns = array_values(array_filter([
            'two_factor_secret',
            'two_factor_confirmed_at',
            'two_factor_recovery_codes',
            'failed_login_attempts',
            'login_failure_window_started_at',
            'locked_until',
        ], function ($column) {
            return Schema::hasColumn('users', $column);
        }));

        if ($columns) {
            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
}
