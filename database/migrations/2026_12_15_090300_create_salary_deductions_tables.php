<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Deductions from pay. PAYE, pension, NHF and health insurance are set up for
 * every staff member (each can be marked Not applicable); payroll
 * administrators can add other kinds. Each staff member's setup is a
 * percentage of their monthly salary, a fixed monthly amount, or Not
 * applicable. Approved pay keeps a copy of the deductions it was approved
 * with, so a later change does not alter past payslips.
 */
return new class extends Migration
{
    /**
     * Run the migrations. Amounts are encrypted, so they are stored as text.
     */
    public function up(): void
    {
        Schema::create('deduction_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('code', 40)->nullable()->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('staff_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deduction_type_id')->constrained()->cascadeOnDelete();
            $table->string('method');
            $table->decimal('rate', 6, 3)->nullable();
            $table->text('amount')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'deduction_type_id']);
        });

        Schema::table('payroll_records', function (Blueprint $table) {
            $table->text('deductions')->nullable()->after('adjustment_note');
        });

        $now = now();
        DB::table('deduction_types')->insert([
            ['name' => 'PAYE', 'code' => 'paye', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Pension', 'code' => 'pension', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'NHF', 'code' => 'nhf', 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Health insurance', 'code' => 'health_insurance', 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payroll_records', function (Blueprint $table) {
            $table->dropColumn('deductions');
        });

        Schema::dropIfExists('staff_deductions');
        Schema::dropIfExists('deduction_types');
    }
};
