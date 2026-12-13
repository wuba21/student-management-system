<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLibraryAndPayrollTables extends Migration
{
    public function up()
    {
        Schema::create('books', function (Blueprint $table) {
            $table->increments('id');
            $table->string('isbn', 40)->nullable();
            $table->string('title', 200);
            $table->string('author', 160);
            $table->string('publisher', 160)->nullable();
            $table->string('category', 80)->nullable();
            $table->string('shelf_location', 60)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('price_etb', 10, 2)->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();
        });

        Schema::create('book_stocks', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('book_id')->unique();
            $table->integer('quantity')->default(0);
            $table->timestamps();

            $table->foreign('book_id')->references('id')->on('books');
        });

        Schema::create('book_issues', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('book_id');
            $table->string('borrower_type', 20)->default('STUDENT');
            $table->unsignedInteger('student_id')->nullable();
            $table->unsignedInteger('employee_id')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->date('issue_date');
            $table->date('due_date');
            $table->date('return_date')->nullable();
            $table->decimal('fine_amount', 10, 2)->default(0);
            $table->string('status', 1)->default('0');
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('book_id')->references('id')->on('books');
            $table->foreign('student_id')->references('id')->on('students');
            $table->foreign('employee_id')->references('id')->on('employees');
        });

        Schema::create('employee_salary_structures', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('employee_id')->unique();
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('housing_allowance', 12, 2)->default(0);
            $table->decimal('transport_allowance', 12, 2)->default(0);
            $table->decimal('position_allowance', 12, 2)->default(0);
            $table->decimal('employee_pension_rate', 5, 2)->default(7.00);
            $table->decimal('employer_pension_rate', 5, 2)->default(11.00);
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_account', 80)->nullable();
            $table->string('status', 1)->default('1');
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->foreign('employee_id')->references('id')->on('employees');
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('academic_year_id')->nullable();
            $table->unsignedTinyInteger('payroll_month');
            $table->unsignedSmallInteger('payroll_year');
            $table->string('title', 160);
            $table->string('status', 20)->default('DRAFT');
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->unique(['payroll_year', 'payroll_month']);
            $table->foreign('academic_year_id')->references('id')->on('academic_years');
            $table->foreign('approved_by')->references('id')->on('users');
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('payroll_run_id');
            $table->unsignedInteger('employee_id');
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('total_allowances', 12, 2)->default(0);
            $table->decimal('gross_pay', 12, 2);
            $table->decimal('income_tax', 12, 2)->default(0);
            $table->decimal('pension_deduction', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2);
            $table->string('payment_status', 20)->default('PENDING');
            $table->date('paid_at')->nullable();
            $table->string('notes', 500)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->userstamps();

            $table->unique(['payroll_run_id', 'employee_id']);
            $table->foreign('payroll_run_id')->references('id')->on('payroll_runs');
            $table->foreign('employee_id')->references('id')->on('employees');
        });
    }

    public function down()
    {
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('employee_salary_structures');
        Schema::dropIfExists('book_issues');
        Schema::dropIfExists('book_stocks');
        Schema::dropIfExists('books');
    }
}
