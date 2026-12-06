<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * একটা ইনভয়েসের বিপরীতে স্কুলের প্রতিটা পেমেন্ট — আংশিক পেমেন্টও আলাদা রো।
     */
    public function up(): void
    {
        Schema::create('school_invoice_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_invoice_id')->constrained()->cascadeOnDelete();
            $table->date('paid_on');
            $table->decimal('amount', 12, 2);
            $table->string('method', 20); // cash (নগদ), bank (ব্যাংক), bkash, nagad, rocket, cheque (চেক), other (অন্যান্য)
            $table->string('reference', 100)->nullable(); // TrxID / চেক নম্বর / ব্যাংক রেফারেন্স
            $table->string('note')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete(); // কে এন্ট্রি দিয়েছে
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_invoice_payments');
    }
};
