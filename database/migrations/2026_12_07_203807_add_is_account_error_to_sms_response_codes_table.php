<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Codes that mean the provider account itself is unusable (wrong API key,
     * IP not whitelisted, no balance...) - every SMS fails, whatever the number.
     * Already-seeded BulkSMSBD codes get the flag here, since the production
     * seeder only adds missing codes.
     */
    public function up(): void
    {
        Schema::table('sms_response_codes', function (Blueprint $table) {
            $table->boolean('is_account_error')->default(false)->after('is_success'); // true = অ্যাকাউন্ট/সেটআপের সমস্যা, সব নাম্বারেই SMS আটকাবে - admin-দের জানানো হয়
        });

        DB::table('sms_response_codes')
            ->where('driver', 'bulksmsbd')
            ->whereIn('code', ['1002', '1003', '1005', '1006', '1007', '1011', '1012', '1013', '1014', '1015', '1016', '1017', '1018', '1019', '1020', '1021', '1031', '1032'])
            ->update(['is_account_error' => true]);
    }

    public function down(): void
    {
        Schema::table('sms_response_codes', function (Blueprint $table) {
            $table->dropColumn('is_account_error');
        });
    }
};
