<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * স্কুল এখন student-এর সাথে active teacher ও staff সংখ্যাও পাঠায়। আগের মাসের রেকর্ড
     * আর পুরনো ভার্সনের স্কুলের রিপোর্টে এই সংখ্যা থাকে না, তাই কলাম দুটো nullable -
     * null মানে "জানা নেই", 0 মানে স্কুলে কেউ নেই।
     */
    public function up(): void
    {
        Schema::table('school_student_reports', function (Blueprint $table) {
            $table->unsignedInteger('total_teachers')->nullable()->after('total_students');
            $table->unsignedInteger('total_staff')->nullable()->after('total_teachers');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_student_reports', function (Blueprint $table) {
            $table->dropColumn(['total_teachers', 'total_staff']);
        });
    }
};
