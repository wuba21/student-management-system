<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSystemAuditAndBackupsTables extends Migration
{
    public function up()
    {
        Schema::create('system_audit_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('actor_id')->nullable()->index();
            $table->string('action', 120)->index();
            $table->string('subject_type')->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });

        Schema::create('database_backups', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->string('filename');
            $table->string('path');
            $table->unsignedBigInteger('size');
            $table->string('driver', 24);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('database_backups');
        Schema::dropIfExists('system_audit_logs');
    }
}
