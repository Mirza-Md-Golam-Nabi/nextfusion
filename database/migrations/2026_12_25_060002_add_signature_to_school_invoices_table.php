<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * ইনভয়েসে কার সিগনেচার বসবে, আর তৈরির সময়ের নাম, পদবি ও ছবির কপি - যাতে
     * পরে সিগনেচার বদলালে বা মুছলেও আগের ইনভয়েস না বদলায়।
     *
     * Site settings-এর একমাত্র স্বাক্ষরকারী নতুন তালিকায় চলে যায় এবং আগের সব
     * ইনভয়েসে তাঁর নাম থেকে যায়।
     */
    public function up(): void
    {
        Schema::table('school_invoices', function (Blueprint $table) {
            $table->foreignId('invoice_signature_id')->nullable()->after('notes')->constrained()->nullOnDelete(); // বাছাই করা সিগনেচার
            $table->string('signatory_name')->nullable()->after('invoice_signature_id'); // স্বাক্ষরকারীর নামের কপি
            $table->string('signatory_designation')->nullable()->after('signatory_name'); // পদবির কপি
            $table->string('signature_image')->nullable()->after('signatory_designation'); // ছবির path-এর কপি
        });

        $name = $this->setting('invoice_signatory_name');
        $designation = $this->setting('invoice_signatory_title');

        if ($name !== null || $designation !== null) {
            $signatureId = $name === null ? null : DB::table('invoice_signatures')->insertGetId([
                'name' => $name,
                'designation' => $designation,
                'is_default' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('school_invoices')->update([
                'invoice_signature_id' => $signatureId,
                'signatory_name' => $name,
                'signatory_designation' => $designation,
            ]);
        }

        DB::table('settings')->whereIn('key', ['invoice_signatory_name', 'invoice_signatory_title'])->delete();
        Cache::forget(Setting::CACHE_KEY);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $signature = DB::table('invoice_signatures')->whereNull('deleted_at')->orderByDesc('is_default')->orderBy('id')->first();

        if ($signature !== null) {
            Setting::setMany([
                'invoice_signatory_name' => $signature->name,
                'invoice_signatory_title' => $signature->designation,
            ]);
        }

        Schema::table('school_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('invoice_signature_id');
            $table->dropColumn(['signatory_name', 'signatory_designation', 'signature_image']);
        });
    }

    private function setting(string $key): ?string
    {
        $value = json_decode((string) DB::table('settings')->where('key', $key)->value('value'), true);

        return filled($value) ? (string) $value : null;
    }
};
