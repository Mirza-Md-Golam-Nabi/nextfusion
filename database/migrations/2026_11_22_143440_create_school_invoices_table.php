<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * স্কুলকে পাঠানো অফিশিয়াল ইনভয়েস। নম্বর শুধু Issue করার সময় বসে, যাতে নম্বরের
     * ধারায় কোনো ফাঁক না থাকে। Issue করার পর ইনভয়েস আর বদলানো যায় না — ভুল হলে Cancel।
     */
    public function up(): void
    {
        Schema::create('school_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('school_id')->constrained()->restrictOnDelete(); // ইনভয়েস থাকা স্কুল মোছা যাবে না
            $table->string('invoice_number', 30)->nullable()->unique(); // যেমন NF-2026-0001 — draft-এ null
            $table->string('status', 20)->default('draft'); // draft (খসড়া), unpaid (বকেয়া), partially_paid (আংশিক), paid (পরিশোধিত), cancelled (বাতিল)
            $table->unsignedSmallInteger('billing_year')->nullable(); // কোন মাসের বিল — শুধু অন্য বিলের ইনভয়েসে null
            $table->unsignedTinyInteger('billing_month')->nullable(); // 1–12
            $table->date('issue_date');
            $table->date('due_date');

            // Bill To — ইনভয়েস তৈরির সময়ের তথ্য, পরে স্কুলের নাম বদলালেও ইনভয়েস বদলাবে না
            $table->string('bill_to_name');
            $table->string('bill_to_contact_person')->nullable();
            $table->string('bill_to_phone', 30)->nullable();
            $table->string('bill_to_email')->nullable();
            $table->text('bill_to_address')->nullable();

            $table->decimal('subtotal', 12, 2)->default(0); // সব আইটেমের যোগফল
            $table->decimal('discount_amount', 12, 2)->default(0); // ছাড় (৳)
            $table->decimal('vat_percent', 5, 2)->default(0); // VAT (%) — ছাড়ের পরের অংকে
            $table->decimal('vat_amount', 12, 2)->default(0);
            $table->decimal('total', 12, 2)->default(0); // মোট প্রদেয়
            $table->decimal('amount_paid', 12, 2)->default(0); // এ পর্যন্ত পরিশোধ

            $table->text('notes')->nullable(); // ইনভয়েসে ছাপা হবে
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['status', 'due_date']);
            $table->index(['school_id', 'billing_year', 'billing_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('school_invoices');
    }
};
