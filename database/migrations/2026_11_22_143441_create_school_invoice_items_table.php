<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ইনভয়েসের প্রতিটা লাইন — student ফি, অথবা অন্য যেকোনো বিল (setup, SMS, hosting…)।
     */
    public function up(): void
    {
        Schema::create('school_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // student_fee (student ফি), setup (সেটআপ), sms (SMS), hosting (হোস্টিং/ডোমেইন), service (সার্ভিস/কাস্টমাইজেশন), other (অন্যান্য)
            $table->string('description');
            $table->decimal('quantity', 10, 2); // student_fee-তে student সংখ্যা
            $table->string('unit', 20)->nullable(); // যেমন: student, SMS, মাস
            $table->decimal('unit_price', 12, 2);
            $table->decimal('amount', 12, 2); // quantity × unit_price
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_invoice_items');
    }
};
