<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * বিলিং পিরিয়ড - কাস্টম ইনভয়েসে কোন সময়ের বিল (যেমন সার্ভারের এক মাস বা
     * এক বছর)। স্কুল ইনভয়েসে billing_year/billing_month থাকে, এগুলো খালি থাকে।
     */
    public function up(): void
    {
        Schema::table('school_invoices', function (Blueprint $table) {
            $table->date('period_start')->nullable()->after('billing_month'); // বিলিং পিরিয়ডের শুরুর তারিখ
            $table->date('period_end')->nullable()->after('period_start'); // বিলিং পিরিয়ডের শেষ তারিখ
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('school_invoices', function (Blueprint $table) {
            $table->dropColumn(['period_start', 'period_end']);
        });
    }
};
