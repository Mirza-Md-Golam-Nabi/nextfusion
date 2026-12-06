<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ইনভয়েসের জন্য স্কুলের বিলিং তথ্য — প্রতি student-এর মাসিক চার্জ আর "Bill To" ঠিকানা।
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->decimal('rate_per_student', 10, 2)->nullable()->after('sms_rate_per_sms'); // প্রতি student প্রতি মাসে চার্জ (৳) — null মানে এখনো ঠিক হয়নি
            $table->string('billing_contact_person')->nullable()->after('rate_per_student'); // ইনভয়েস যার নামে যাবে (যেমন প্রধান শিক্ষক)
            $table->string('billing_phone', 30)->nullable()->after('billing_contact_person');
            $table->string('billing_email')->nullable()->after('billing_phone');
            $table->text('billing_address')->nullable()->after('billing_email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            $table->dropColumn(['rate_per_student', 'billing_contact_person', 'billing_phone', 'billing_email', 'billing_address']);
        });
    }
};
