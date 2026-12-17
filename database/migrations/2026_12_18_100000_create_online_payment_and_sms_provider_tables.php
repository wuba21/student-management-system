<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOnlinePaymentAndSmsProviderTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('fee_payment_transactions')) {
            Schema::create('fee_payment_transactions', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedInteger('invoice_id');
                $table->string('tx_ref', 80)->unique();
                $table->string('gateway', 30);
                $table->decimal('amount', 12, 2);
                $table->string('currency', 10)->default('ETB');
                $table->string('status', 20)->default('PENDING')->index();
                $table->string('gateway_reference', 120)->nullable();
                $table->string('checkout_url', 500)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedInteger('initiated_by')->nullable();
                $table->text('raw_payload')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->foreign('invoice_id')->references('id')->on('student_fee_invoices');
                $table->foreign('initiated_by')->references('id')->on('users');
            });
        }

        if (Schema::hasTable('sms_gateway_settings')) {
            Schema::table('sms_gateway_settings', function (Blueprint $table) {
                if (!Schema::hasColumn('sms_gateway_settings', 'provider')) {
                    $table->string('provider', 30)->default('twilio')->after('id');
                }
                if (!Schema::hasColumn('sms_gateway_settings', 'sender_id')) {
                    $table->string('sender_id', 60)->nullable()->after('from_number');
                }
                if (!Schema::hasColumn('sms_gateway_settings', 'api_url')) {
                    $table->string('api_url', 255)->nullable()->after('sender_id');
                }
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('fee_payment_transactions');

        if (Schema::hasTable('sms_gateway_settings')) {
            Schema::table('sms_gateway_settings', function (Blueprint $table) {
                foreach (['api_url', 'sender_id', 'provider'] as $column) {
                    if (Schema::hasColumn('sms_gateway_settings', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
}
