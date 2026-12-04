<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * الكلية مستقلة (بلا كليات فرعية): القسم لا يتبع كلية، فيصبح college_id اختياريًا
 * (جدول colleges وبياناته تبقى كما هي دون حذف).
 * وكل تخصص يحدد أنواع البرامج المسموحة: بكالوريوس و/أو دبلوم.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departments', function (Blueprint $table) {
            $table->unsignedBigInteger('college_id')->nullable()->change();
        });

        Schema::table('specializations', function (Blueprint $table) {
            $table->boolean('allows_bachelor')->default(true)->after('duration_years');
            $table->boolean('allows_diploma')->default(true)->after('allows_bachelor');
        });
    }

    public function down(): void
    {
        Schema::table('specializations', function (Blueprint $table) {
            $table->dropColumn(['allows_bachelor', 'allows_diploma']);
        });
    }
};
