<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFeeManagementTables extends Migration
{
    public function up()
    {
        Schema::create('fee_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 120);
            $table->string('code', 40)->nullable();
            $table->string('description', 500)->nullable();
            $table->boolean('is_mandatory')->default(false);
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('fee_category_id');
            $table->decimal('amount', 12, 2);
            $table->string('frequency', 20)->default('ONE_TIME');
            $table->date('due_date')->nullable();
            $table->string('description', 500)->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('class_id')->references('id')->on('i_classes');
            $table->foreign('fee_category_id')->references('id')->on('fee_categories');
        });

        Schema::create('student_fee_invoices', function (Blueprint $table) {
            $table->increments('id');
            $table->string('invoice_no', 40)->unique();
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('student_id');
            $table->unsignedInteger('academic_year_id');
            $table->unsignedInteger('class_id');
            $table->unsignedInteger('fee_category_id')->nullable();
            $table->string('title', 180);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('UNPAID')->index();
            $table->date('due_date')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('registration_id')->references('id')->on('registrations');
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('class_id')->references('id')->on('i_classes');
            $table->foreign('fee_category_id')->references('id')->on('fee_categories');
        });

        Schema::create('student_fee_payments', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('invoice_id');
            $table->string('receipt_no', 40)->unique();
            $table->decimal('amount', 12, 2);
            $table->string('payment_method', 30)->default('CASH');
            $table->string('reference_no', 100)->nullable();
            $table->date('paid_at');
            $table->unsignedInteger('received_by')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('invoice_id')->references('id')->on('student_fee_invoices');
            $table->foreign('received_by')->references('id')->on('users');
        });
    }

    public function down()
    {
        Schema::dropIfExists('student_fee_payments');
        Schema::dropIfExists('student_fee_invoices');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_categories');
    }
}
