<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpgradeLegacyJobsTableForDatabaseQueue extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('jobs')) {
            return;
        }

        $queueMissing = !Schema::hasColumn('jobs', 'queue');
        $payloadMissing = !Schema::hasColumn('jobs', 'payload');
        $attemptsMissing = !Schema::hasColumn('jobs', 'attempts');
        $reservedAtMissing = !Schema::hasColumn('jobs', 'reserved_at');
        $availableAtMissing = !Schema::hasColumn('jobs', 'available_at');
        $createdAtMissing = !Schema::hasColumn('jobs', 'created_at');

        Schema::table('jobs', function (Blueprint $table) use (
            $queueMissing,
            $payloadMissing,
            $attemptsMissing,
            $reservedAtMissing,
            $availableAtMissing,
            $createdAtMissing
        ) {
            if ($queueMissing) {
                $table->string('queue')->default('__legacy__')->index();
            }
            if ($payloadMissing) {
                $table->longText('payload')->nullable();
            }
            if ($attemptsMissing) {
                $table->unsignedTinyInteger('attempts')->default(0);
            }
            if ($reservedAtMissing) {
                $table->unsignedInteger('reserved_at')->nullable();
            }
            if ($availableAtMissing) {
                $table->unsignedInteger('available_at')->default(0);
            }
            if ($createdAtMissing) {
                $table->unsignedInteger('created_at')->default(0);
            }
        });

        if (!$queueMissing && $payloadMissing) {
            DB::table('jobs')->whereNull('payload')->update(['queue' => '__legacy__']);
        }
    }

    public function down()
    {
        // Keep the additive queue columns so queued data is not discarded.
    }
}
