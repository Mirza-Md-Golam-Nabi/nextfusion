<?php

namespace Database\Seeders;

use App\Enums\SchoolFaqAudience;
use App\Models\SchoolFaq;
use Illuminate\Database\Seeder;

class SchoolFaqSeeder extends Seeder
{
    /**
     * The starting FAQ for the School Management software. Added only while
     * there is no FAQ at all, so questions edited or deleted in the admin
     * panel never come back on a later deploy.
     */
    public function run(): void
    {
        if (SchoolFaq::query()->exists()) {
            return;
        }

        foreach (self::faqs() as $index => $faq) {
            SchoolFaq::query()->create([
                ...$faq,
                'sort_order' => $index + 1,
                'is_active' => true,
            ]);
        }
    }

    /**
     * @return list<array{category: string, question: string, answer: string, audience: SchoolFaqAudience}>
     */
    private static function faqs(): array
    {
        $teacher = SchoolFaqAudience::Teacher;
        $admin = SchoolFaqAudience::Admin;

        return [
            // লগইন ও অ্যাকাউন্ট
            [
                'category' => 'লগইন ও অ্যাকাউন্ট',
                'question' => 'পাসওয়ার্ড ভুলে গেলে কী করব?',
                'answer' => "অ্যাডমিন ও শিক্ষক ইমেইল দিয়ে নিজেই পাসওয়ার্ড রিসেট করতে পারেন:\n\n1. লগইন পেজে **Forgot password?** লিংকে ক্লিক করুন।\n2. নিজের ইমেইল লিখে **Send email** চাপুন।\n3. ইমেইলে আসা লিংকে ক্লিক করে নতুন পাসওয়ার্ড দিন।\n\nস্টাফদের ইমেইলে রিসেট লিংক যায় না - অ্যাডমিনকে জানান, তিনি প্রোফাইল থেকে পাসওয়ার্ড রিসেট করে দেবেন।",
                'audience' => $teacher,
            ],
            [
                'category' => 'লগইন ও অ্যাকাউন্ট',
                'question' => 'নিজের পাসওয়ার্ড বা ছবি কীভাবে বদলাব?',
                'answer' => "উপরে ডানে নিজের নামে ক্লিক করুন → নামের লিংকে যান। সেখান থেকে ছবি ও পাসওয়ার্ড বদলানো যায়।\n\n**মনে রাখুন:** ইমেইল নিজে বদলানো যায় না - প্রয়োজনে অ্যাডমিনকে জানান।",
                'audience' => $teacher,
            ],
            [
                'category' => 'লগইন ও অ্যাকাউন্ট',
                'question' => 'কোনো মেনু দেখতে পাচ্ছি না কেন?',
                'answer' => "প্রতিটা মেনু অনুমতি (permission) দিয়ে নিয়ন্ত্রিত। মেনু না দেখালে সাধারণত দুটো কারণ:\n\n- স্কুল আপনাকে এই কাজের অনুমতি দেয়নি।\n- কিছু মেনু শুধু **শ্রেণি শিক্ষক** দেখেন (যেমন My Class Students, Attendance Totals)।\n\nদরকার হলে অ্যাডমিনকে অনুমতি দিতে বলুন।",
                'audience' => $teacher,
            ],

            // মার্কস এন্ট্রি
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'মার্কস কীভাবে এন্ট্রি দেব?',
                'answer' => "1. **Academics → Exams** মেনুতে যান।\n2. ক্লাসের কার্ডে ক্লিক করে পরীক্ষা খুলুন।\n3. নিজের বিষয়ের সারিতে ক্লিক করুন, অথবা **Enter Marks** (পেন্সিল আইকন) চাপুন।\n4. প্রতিটা শিক্ষার্থীর CQ, MCQ ও Practical নম্বর লিখুন - Total নিজে থেকে হিসাব হয়।\n5. অনুপস্থিত শিক্ষার্থীর **Absent** টিক দিন।\n6. **Save Marks** চাপুন।\n\n**মনে রাখুন:** কেউ ০ পেলে ০ লিখুন; ঘর খালি রাখলে সেই শিক্ষার্থী \"বাকি\" থেকে যায়।",
                'audience' => $teacher,
            ],
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'Enter Marks বাটন দেখা যাচ্ছে না কেন?',
                'answer' => 'পরীক্ষাটা যে শিক্ষাবর্ষের, সেই শিক্ষাবর্ষে ক্লাসের ওই বিষয়টি আপনাকে বরাদ্দ দেওয়া হয়নি। অন্য শিক্ষকের বিষয়ে এই বাটন থাকে না। অ্যাডমিনকে জানান - তিনি **Classes → Edit → Teachers** থেকে বিষয়টি আপনাকে দেবেন।',
                'audience' => $teacher,
            ],
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'Excel ফাইল দিয়ে কীভাবে মার্কস দেব?',
                'answer' => "1. মার্কস এন্ট্রির পাতার উপরে **Download Excel** চাপুন - আপনার বিষয়ের শিক্ষার্থীদের তালিকাসহ (Roll, নাম, Section) ফাইল আসবে।\n2. ফাইলে নম্বর লিখে সেভ করুন।\n3. **Upload Excel** দিয়ে ফাইলটা তুলুন।\n\nকয়েকটা বিষয় একসাথে দিতে চাইলে পরীক্ষার পাতায় **All Subjects Excel → Download (সব বিষয়)** ব্যবহার করুন, তারপর **Upload (সব বিষয়)** দিয়ে তুলুন।\n\n**মনে রাখুন:** খালি ঘরের নম্বর বদলায় না। ফাইলে একটা ভুল থাকলেও কিছুই সেভ হয় না - ভুল ঠিক করে আবার তুলুন।",
                'audience' => $teacher,
            ],
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'Save করার আগে বিদ্যুৎ চলে গেলে লেখা নম্বর কি হারিয়ে যাবে?',
                'answer' => "না। লেখা নম্বর সাথে সাথে ব্রাউজারে খসড়া হিসেবে জমা থাকে। পরে একই ডিভাইস ও ব্রাউজারে একই পেজ খুললে উপরে হলুদ বার্তা আসবে - **খসড়া ফিরিয়ে আনুন** চেপে তারপর **Save Marks** চাপুন।\n\n**Save Marks**-এর পাশে **অসংরক্ষিত: N জন** দেখায় কতজনের নম্বর এখনো সেভ হয়নি।",
                'audience' => $teacher,
            ],
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'মার্কস আর বদলাতে পারছি না, লাল বার্তা আসছে কেন?',
                'answer' => 'রেজাল্ট প্রকাশিত হলে মার্কস লক হয়ে যায় - তখন **Save Marks** ও **Upload Excel** বাটন থাকে না। কোনো নম্বর ভুল থাকলে অ্যাডমিনকে জানান।',
                'audience' => $teacher,
            ],
            [
                'category' => 'মার্কস এন্ট্রি',
                'question' => 'নম্বর লেখার পর ঘর লাল হয়ে যাচ্ছে কেন?',
                'answer' => 'নম্বরটা সেই অংশের পূর্ণমানের বেশি। পূর্ণমান প্রতিটা কলামের মাথায় লেখা থাকে। ঠিক নম্বর লিখুন, নইলে সেভ হবে না।',
                'audience' => $teacher,
            ],

            // রেজাল্ট ও মার্কশিট
            [
                'category' => 'রেজাল্ট ও মার্কশিট',
                'question' => 'শ্রেণি শিক্ষক হিসেবে মেধাক্রম ও মার্কশিট কীভাবে তৈরি করব?',
                'answer' => "1. **Academics → Exams** থেকে নিজের ক্লাসের পরীক্ষা খুলুন।\n2. উপরে **Calculate Rankings** চাপুন, তারপর **হ্যাঁ, Calculate করো**।\n3. নিচে **Marksheets** ট্যাবে গিয়ে **Generate Marksheets** চাপুন।\n4. **Download Marksheets (PDF)** দিয়ে সবার, পাস বা ফেল করাদের মার্কশিট একসাথে নামান।\n\n**মনে রাখুন:** মার্কস বদলালে বা বিষয় মার্জ বদলালে **Calculate Rankings** আবার চাপুন।",
                'audience' => $teacher,
            ],
            [
                'category' => 'রেজাল্ট ও মার্কশিট',
                'question' => 'Tabulation Sheet বা Exam Report খালি দেখাচ্ছে কেন?',
                'answer' => 'এগুলোতে কিছু দেখাতে আগে পরীক্ষার পাতা থেকে **Calculate Rankings** চালাতে হয়। চালানোর পর আবার ট্যাবটা খুলুন।',
                'audience' => $teacher,
            ],

            // শিক্ষার্থী
            [
                'category' => 'শিক্ষার্থী',
                'question' => 'শিক্ষার্থী পাসওয়ার্ড ও Recovery PIN দুটোই ভুলে গেছে - কী করব?',
                'answer' => "আপনি শ্রেণি শিক্ষক হলে:\n\n1. **Academics → My Class Students** মেনুতে যান।\n2. Student ID বা নাম দিয়ে শিক্ষার্থী খুঁজুন।\n3. সারিতে **Reset Password** চেপে নিশ্চিত করুন।\n\nপাসওয়ার্ড `password`-এ ফিরে যাবে। শিক্ষার্থীকে লগইন করে নতুন পাসওয়ার্ড ও PIN দিয়ে নিতে বলুন। শ্রেণি শিক্ষক না হলে অ্যাডমিনকে জানান।",
                'audience' => $teacher,
            ],

            // উপস্থিতি
            [
                'category' => 'উপস্থিতি',
                'question' => 'ক্লাসের শিক্ষার্থীদের উপস্থিতি কোথায় নেব?',
                'answer' => '**Attendance → Student Attendance** মেনু থেকে। মেনুটা না দেখালে স্কুল আপনাকে উপস্থিতি নেওয়ার অনুমতি দেয়নি - অ্যাডমিনকে জানান।',
                'audience' => $teacher,
            ],
            [
                'category' => 'উপস্থিতি',
                'question' => 'নিজের উপস্থিতি কোথায় দেখব?',
                'answer' => '**Attendance → My Attendance** মেনুতে প্রতিদিনের উপস্থিতি, দেরি ও অনুপস্থিতি দেখা যায়।',
                'audience' => $teacher,
            ],

            // ছুটি ও বেতন
            [
                'category' => 'ছুটি ও বেতন',
                'question' => 'ছুটির আবেদন কীভাবে করব?',
                'answer' => "1. **Leave → Leave Applications** মেনুতে যান।\n2. **Apply for Leave** চাপুন।\n3. Leave Type, From Date, To Date ও Reason পূরণ করুন - Total Working Days নিজে থেকে হিসাব হয়।\n4. জমা দিন।\n\nতালিকায় আবেদনের অবস্থা দেখুন: **Pending**, **Approved** বা **Rejected**। আলাদা নোটিফিকেশন আসে না, তাই তালিকা দেখে নিন।",
                'audience' => $teacher,
            ],
            [
                'category' => 'ছুটি ও বেতন',
                'question' => 'ছুটির আবেদনে Leave Type খালি কেন?',
                'answer' => 'অ্যাডমিন আপনাকে এখনো কোনো ছুটির ধরন বরাদ্দ দেননি। **Leave → My Leave**-এ কত দিন ছুটি বাকি তা দেখা যায়। অ্যাডমিনকে জানান।',
                'audience' => $teacher,
            ],
            [
                'category' => 'ছুটি ও বেতন',
                'question' => 'নিজের বেতনের হিসাব কোথায় দেখব?',
                'answer' => '**Salary → My Salary** মেনুতে মোট বকেয়া (Total Due), প্রতি মাসের বেতনের ইনভয়েস আর কোন মাসে কত পেয়েছেন (Paid) দেখা যায়। বেতনের ইনভয়েস তৈরি হলে ও বেতন পরিশোধ হলে নোটিফিকেশন আসে।',
                'audience' => $teacher,
            ],

            // অ্যাডমিন: সেটআপ
            [
                'category' => 'স্কুল সেটআপ',
                'question' => 'নতুন স্কুল চালু করতে কোন কাজ আগে করব?',
                'answer' => "এই ক্রমে কাজ করুন:\n\n1. **Institute Settings** - প্রতিষ্ঠানের তথ্য, লোগো, সাপ্তাহিক ছুটি।\n2. **Roles & Permissions** - admin ও staff রোলে অনুমতি।\n3. **Attendance → Settings** - উপস্থিতির সময়।\n4. **Academic Structure** - বিষয়, গ্রুপ, ক্লাস, সেকশন।\n5. **User Profile** - শিক্ষক, স্টাফ, তারপর শিক্ষার্থী (Excel দিয়েও)।\n6. **Classes → Edit** - শ্রেণি শিক্ষক ও বিষয় শিক্ষক।\n7. **Fee & Finance** ও **Salary Management**।\n\nপুরো তালিকা ইউজার গাইডের \"নতুন স্কুল সেটআপের চেকলিস্ট\"-এ আছে।",
                'audience' => $admin,
            ],
            [
                'category' => 'স্কুল সেটআপ',
                'question' => 'শিক্ষক বা স্টাফকে কোনো মেনুর অনুমতি কীভাবে দেব?',
                'answer' => "1. **User Management → Roles & Permissions** মেনুতে যান।\n2. রোলটা (যেমন teacher বা staff) **Edit** করুন।\n3. দরকারি অনুমতিতে টিক দিয়ে সেভ করুন।\n\nযেমন শিক্ষকদের এই FAQ দেখাতে **FAQ → View Faqs** টিক দিন।",
                'audience' => $admin,
            ],

            // অ্যাডমিন: পরীক্ষা ও রেজাল্ট
            [
                'category' => 'পরীক্ষা ও রেজাল্ট',
                'question' => 'পরীক্ষা থেকে রেজাল্ট প্রকাশ পর্যন্ত ধাপগুলো কী?',
                'answer' => "1. **Academic Structure → Exams** থেকে পরীক্ষা তৈরি।\n2. **Subject Configs**-এ বিষয় ও নম্বর যাচাই।\n3. শিক্ষক বা অ্যাডমিন মার্কস এন্ট্রি দেবেন।\n4. **Calculate Rankings** চাপুন।\n5. **Tabulation Sheet** ও **Exam Report** দেখে যাচাই।\n6. **Published** চালু করে রেজাল্ট প্রকাশ।\n7. মার্কশিট তৈরি ও **Send Result** দিয়ে SMS / Push।",
                'audience' => $admin,
            ],
            [
                'category' => 'পরীক্ষা ও রেজাল্ট',
                'question' => 'কোন শিক্ষক এখনো মার্কস দেননি তা কীভাবে জানব?',
                'answer' => "- অ্যাডমিন ড্যাশবোর্ডের **মার্কস এন্ট্রি বাকি** অংশে কোন পরীক্ষার কোন বিষয়ে কতজন বাকি দেখায়।\n- পরীক্ষার **Edit → Subject Configs** ট্যাবে প্রতিটা বিষয়ের **Marks Entry** (যেমন ২০/৫০) ও **Teacher** কলাম দেখায়। শুধু বাকি বিষয় দেখতে ফিল্টারে **শুধু মার্কস বাকি থাকা বিষয়** চালু করুন।\n\nসেখান থেকে শিক্ষককে রিমাইন্ড পাঠাতে পারেন - শিক্ষক নোটিফিকেশন পান, আর **Enter Marks** চাপলে সরাসরি সেই বিষয়ের পাতা খোলে।",
                'audience' => $admin,
            ],

            // অ্যাডমিন: ফি ও হিসাব
            [
                'category' => 'ফি ও হিসাব',
                'question' => 'মাসিক ফি ইনভয়েস কি নিজে থেকে তৈরি হয়?',
                'answer' => 'হ্যাঁ, মাসের ১ তারিখে নিজে থেকে তৈরি হয়। **Fee & Finance → Fee Invoices**-এ দেখে নিন ঠিকমতো হয়েছে কিনা। এককালীন ফি (যেমন পরীক্ষার ফি) **Fee Structures → Generate Invoices → One-Time** থেকে তৈরি করুন।',
                'audience' => $admin,
            ],
            [
                'category' => 'ফি ও হিসাব',
                'question' => 'মাসের আয়-ব্যয়ের হিসাব কোথায় পাব?',
                'answer' => '**Fund Management → Account Ledger**-এ এই মাসের আয়-ব্যয় দেখায়। **Fund Management → Account Statement** থেকে মাসিক বিবরণী PDF বা Excel হিসেবে নামিয়ে রাখুন।',
                'audience' => $admin,
            ],

            // অ্যাডমিন: SMS
            [
                'category' => 'SMS',
                'question' => 'SMS ব্যালেন্স শেষ হলে কী করব?',
                'answer' => "**SMS → SMS Settings** পাতায় ব্যালেন্স দেখা যায়। রিচার্জ করতে:\n\n1. **SMS → Recharge Requests** মেনুতে যান (অথবা SMS Settings-এর **Recharge Request** বাটন)।\n2. **New Recharge Request** চেপে কত টাকার রিচার্জ চান লিখুন ও পাঠান।\n\nটাকা পরিশোধ নিশ্চিত হলে সফটওয়্যার প্রদানকারী ব্যালেন্স যোগ করে দেন।",
                'audience' => $admin,
            ],

            // অ্যাডমিন: বছর শেষ
            [
                'category' => 'বছর শেষের কাজ',
                'question' => 'শিক্ষার্থীদের পরের ক্লাসে কীভাবে তুলব?',
                'answer' => "বার্ষিক পরীক্ষার রেজাল্ট ও মেধাক্রম শেষ হলে **User Profile → Promote** মেনু থেকে ক্লাস ধরে শিক্ষার্থীদের পরের ক্লাসে তুলুন।\n\nএরপর নতুন বছরের জন্য: **Fee Structures → Copy to New Session**, **Classes → Edit → Teachers**-এ শিক্ষক বরাদ্দ, আর **Public Holidays**-এ নতুন বছরের ছুটি।",
                'audience' => $admin,
            ],
        ];
    }
}
