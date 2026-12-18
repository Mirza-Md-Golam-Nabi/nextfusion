<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * স্কুল সফটওয়্যারের FAQ (সাধারণ প্রশ্ন-উত্তর) - এখানে লেখা হয়, সব স্কুলে পাঠানো হয়।
     */
    public function up(): void
    {
        Schema::create('school_faqs', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // বিষয়, যেমন: মার্কস এন্ট্রি, উপস্থিতি
            $table->string('question');
            $table->text('answer'); // Markdown
            $table->string('audience'); // SchoolFaqAudience - admin: শুধু admin প্যানেল, teacher: teacher প্যানেলেও
            $table->unsignedInteger('sort_order')->default(0); // ছোট সংখ্যা আগে
            $table->boolean('is_active')->default(true); // false = স্কুলে পাঠানো হয় না
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_faqs');
    }
};
