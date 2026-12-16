<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_titles', function (Blueprint $table) {
            $table->id();
            $table->string('name_ar')->unique();
            $table->string('category', 20)->default('administrative'); // academic | administrative
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('employee_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('job_title_id')->nullable()->constrained('job_titles')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('employment_type', 20)->default('permanent'); // permanent | contract | part_time
            $table->date('hire_date')->nullable();
            $table->string('status', 20)->default('active');              // active | on_leave | suspended | ended
            $table->date('end_date')->nullable();
            $table->string('qualification')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_records');
        Schema::dropIfExists('job_titles');
    }
};
