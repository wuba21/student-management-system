<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('site_visits')) {
            Schema::create('site_visits', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->date('visited_date')->index();
                $table->string('path', 255)->default('/');
                $table->string('visitor_hash', 64)->index();
                $table->string('browser', 50)->default('Other')->index();
                $table->string('device_type', 20)->default('Desktop');
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('site_visits');
    }
};
