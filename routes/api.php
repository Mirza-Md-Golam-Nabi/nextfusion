<?php

use App\Http\Controllers\SchoolReportController;
use App\Http\Controllers\SmsRechargeRequestController;
use App\Http\Middleware\VerifySchoolSignature;
use Illuminate\Support\Facades\Route;

// প্রতিটা স্কুলের সফটওয়্যার তার মোট student সংখ্যা এখানে পাঠায় (মাসে একবার, বা হাতে চালালে)
Route::post('/school-reports', SchoolReportController::class)
    ->middleware(['throttle:60,1', VerifySchoolSignature::class])
    ->name('api.school-reports.store');

// স্কুলের admin SMS রিচার্জ চাইলে স্কুলের সফটওয়্যার request-টা এখানে পাঠায় (একই request আবার এলে নতুন রেকর্ড হয় না)
Route::post('/sms-recharge-requests', SmsRechargeRequestController::class)
    ->middleware(['throttle:60,1', VerifySchoolSignature::class])
    ->name('api.sms-recharge-requests.store');
