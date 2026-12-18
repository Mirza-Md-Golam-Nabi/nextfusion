<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * কাস্টম ইনভয়েস - স্কুল ছাড়া যেকোনো ক্লায়েন্টের বিল। school_id খালি থাকলে
     * সেটা কাস্টম ইনভয়েস; নম্বরের ধারা, পেমেন্ট ও প্রিন্ট স্কুল ইনভয়েসের মতোই।
     */
    public function up(): void
    {
        Schema::table('school_invoices', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->change(); // null = কাস্টম ইনভয়েস (স্কুল নয় এমন ক্লায়েন্ট)
        });
    }

    /**
     * Reverse the migrations. Custom invoices have no school, so they must be
     * removed before the column can be required again.
     */
    public function down(): void
    {
        Schema::table('school_invoices', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable(false)->change();
        });
    }
};
