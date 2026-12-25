<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ইনভয়েসে সই করতে পারেন এমন ব্যক্তিরা। ইনভয়েস তৈরির সময় এর মধ্যে একজনকে
     * বাছাই করা হয়।
     */
    public function up(): void
    {
        Schema::create('invoice_signatures', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // স্বাক্ষরকারীর নাম
            $table->string('designation')->nullable(); // পদবি
            $table->string('image')->nullable(); // সিগনেচারের ছবি (private disk-এর path)
            $table->boolean('is_default')->default(false); // নতুন ইনভয়েসে আগে থেকে বাছাই থাকে
            $table->boolean('is_active')->default(true); // বন্ধ হলে নতুন ইনভয়েসে বাছাই করা যায় না
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoice_signatures');
    }
};
