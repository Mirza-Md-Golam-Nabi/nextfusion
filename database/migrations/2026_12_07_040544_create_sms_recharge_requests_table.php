<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * স্কুলের admin যে SMS রিচার্জ request পাঠায়। পেমেন্ট নিশ্চিত হলে এখান থেকেই
     * স্কুলের সার্ভারে balance credit পাঠানো হয়।
     */
    public function up(): void
    {
        Schema::create('sms_recharge_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('school_request_id'); // স্কুলের নিজের sms_recharge_requests টেবিলের id
            $table->decimal('amount', 12, 2); // স্কুল কত টাকার রিচার্জ চেয়েছে
            $table->decimal('rate_per_sms', 10, 4)->nullable(); // request-এর সময় স্কুলের প্রতি SMS চার্জ
            $table->unsignedInteger('estimated_sms')->nullable(); // আনুমানিক কতটা SMS হবে
            $table->text('note')->nullable(); // স্কুলের admin-এর মন্তব্য
            $table->json('requested_by')->nullable(); // কে চেয়েছে: name, phone, email
            $table->timestamp('requested_at')->nullable(); // স্কুলে request তৈরির সময়
            $table->string('status', 20)->default('pending'); // pending (অপেক্ষমাণ), credited (balance যোগ হয়েছে)
            $table->decimal('credited_amount', 12, 2)->nullable(); // আসলে কত টাকা credit করা হয়েছে
            $table->timestamp('credited_at')->nullable();
            $table->foreignId('credited_by')->nullable()->constrained('users')->nullOnDelete(); // কে credit করেছে
            $table->timestamps();

            $table->unique(['school_id', 'school_request_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sms_recharge_requests');
    }
};
