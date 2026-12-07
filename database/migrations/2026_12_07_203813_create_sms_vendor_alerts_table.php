<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A school's report that an SMS provider account refused to send for an
     * account-level reason (IP not whitelisted, wrong API key, no balance...).
     * Repeats of the same problem bump the open alert instead of adding rows.
     */
    public function up(): void
    {
        Schema::create('sms_vendor_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sms_vendor_id')->nullable()->constrained()->nullOnDelete(); // কোন vendor অ্যাকাউন্টে সমস্যা (মুছে গেলে null)
            $table->string('vendor_name'); // রিপোর্টের সময় vendor-এর নাম
            $table->string('response_code', 20)->nullable(); // প্রোভাইডারের response code, যেমন: 1032
            $table->text('message'); // প্রোভাইডারের কারণ, যেমন: Your ip ... not Whitelisted
            $table->unsignedInteger('report_count')->default(1); // খোলা থাকা অবস্থায় স্কুল কতবার জানিয়েছে
            $table->timestamp('first_reported_at');
            $table->timestamp('last_reported_at');
            $table->timestamp('resolved_at')->nullable(); // null = এখনো সমাধান হয়নি
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['school_id', 'response_code', 'resolved_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_vendor_alerts');
    }
};
