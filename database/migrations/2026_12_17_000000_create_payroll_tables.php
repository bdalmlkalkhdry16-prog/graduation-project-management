<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** رواتب المحاضرين: سعر المحاضرة (3000–5000 تحدده العمادة لكل مدرس) × عدد محاضراته في الشهر. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_records', function (Blueprint $table) {
            $table->unsignedInteger('lecture_rate')->nullable()->after('qualification');
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('status', 20)->default('draft'); // draft | approved
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['year', 'month']);
        });

        Schema::create('payroll_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained('payroll_runs')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('lectures_auto')->default(0); // المحتسبة من جلسات المحاضرات المسجلة
            $table->unsignedInteger('lectures')->default(0);      // النهائية (قابلة للتعديل قبل الاعتماد)
            $table->unsignedInteger('rate');                      // لقطة من سعر المحاضرة وقت الاحتساب
            $table->unsignedBigInteger('amount');                 // lectures × rate
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['payroll_run_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_lines');
        Schema::dropIfExists('payroll_runs');
        Schema::table('employee_records', fn (Blueprint $t) => $t->dropColumn('lecture_rate'));
    }
};
