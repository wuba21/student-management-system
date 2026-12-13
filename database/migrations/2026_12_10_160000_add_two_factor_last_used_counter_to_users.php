<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTwoFactorLastUsedCounterToUsers extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('users', 'two_factor_last_used_counter')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('two_factor_last_used_counter')->nullable();
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('users', 'two_factor_last_used_counter')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('two_factor_last_used_counter');
            });
        }
    }
}
