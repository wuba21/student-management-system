<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateDatabaseBackupSettingsTable extends Migration
{
    public function up()
    {
        if (Schema::hasTable('database_backup_settings')) {
            return;
        }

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
    }

    public function down()
    {
        Schema::dropIfExists('database_backup_settings');
    }
}
