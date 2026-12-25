# ক. অ্যাডমিন প্যানেল - নির্দেশিকা

**কার জন্য:** NextFusion-এর অ্যাডমিন।

## সূচিপত্র

- [ক.১ লগইন](#ক১-লগইন)
- [ক.২ ড্যাশবোর্ড](#ক২-ড্যাশবোর্ড)
- [ক.৩ মেনুর পাশের সংখ্যা (Badge)](#ক৩-মেনুর-পাশের-সংখ্যা-badge)
- [ক.৪ বাম পাশের মেনু - সম্পূর্ণ তালিকা](#ক৪-বাম-পাশের-মেনু---সম্পূর্ণ-তালিকা)
- [ক.৫ নতুন স্কুল চালু করার চেকলিস্ট](#ক৫-নতুন-স্কুল-চালু-করার-চেকলিস্ট)
- [ক.৬ দৈনন্দিন কাজ](#ক৬-দৈনন্দিন-কাজ)
- [ক.৭ মাসিক কাজ](#ক৭-মাসিক-কাজ)
- [ক.৮ সিস্টেম নিজে থেকে যা করে](#ক৮-সিস্টেম-নিজে-থেকে-যা-করে)

---

## ক.১ লগইন

- **ঠিকানা:** `আপনার-ডোমেইন/admin`
- **লগইন:** ইমেইল ও পাসওয়ার্ড
- **পাসওয়ার্ড বদলানো বা ভুলে গেলে:** ডেভেলপারের সাহায্য লাগবে

বিস্তারিত: [শুরু করা](../00-getting-started.md)।

## ক.২ ড্যাশবোর্ড

লগইন করলে প্রথমে **Dashboard** খোলে। এখানে কয়েকটা সংখ্যার কার্ড থাকে:

`[স্ক্রিনশট: Dashboard - কার্ডগুলো]`

**ওয়েবসাইটের সারসংক্ষেপ**

| কার্ড | অর্থ | ক্লিক করলে |
|---|---|---|
| Software | ওয়েবসাইটে প্রকাশিত (Published) সফটওয়্যারের সংখ্যা | - |
| Unread messages | যোগাযোগ ফর্মের না-পড়া মেসেজ; নিচে লেখা থাকে গত ৭ দিনে কয়টা এসেছে। না-পড়া থাকলে লাল। | Messages পেজ |
| Blog posts | প্রকাশিত ব্লগ পোস্ট | - |
| Client reviews | ওয়েবসাইটে দেখানো রিভিউ; নিচে গড় রেটিং (★) | - |

**স্কুলের সারসংক্ষেপ**

| কার্ড | অর্থ | ক্লিক করলে |
|---|---|---|
| Active Schools | চালু (Active) স্কুলের সংখ্যা | - |
| Total Students | সব চালু স্কুলের সর্বশেষ রিপোর্ট অনুযায়ী মোট student | - |
| Overdue Schools | ৩৫ দিনের মধ্যে যেসব স্কুলের কোনো রিপোর্ট আসেনি। থাকলে লাল। | শুধু সেই স্কুলগুলোর তালিকা |

**মনে রাখুন:** **Overdue Schools**-এ সংখ্যা থাকলে বুঝবেন সেই স্কুলের সার্ভার বা তার মাসিক রিপোর্ট পাঠানোর ব্যবস্থায় সমস্যা আছে। বিস্তারিত: [School Management](../features/03-schools.md#৩৭-রিপোর্টের-অবস্থা-status-ও-overdue)।

## ক.৩ মেনুর পাশের সংখ্যা (Badge)

কিছু মেনুর পাশে রঙিন সংখ্যা দেখায়। সংখ্যা থাকা মানে সেখানে আপনার কাজ বাকি আছে।

| মেনু | রং | সংখ্যার অর্থ |
|---|---|---|
| Software → School Invoices | লাল | মেয়াদ পেরিয়ে গেছে কিন্তু পুরো টাকা আসেনি, এমন স্কুলের ইনভয়েস |
| Software → Custom Invoices | লাল | মেয়াদ পেরিয়ে গেছে কিন্তু পুরো টাকা আসেনি, এমন কাস্টম ইনভয়েস |
| Software → SMS Recharge Requests | হলুদ | Credit করা বাকি এমন রিচার্জের অনুরোধ |
| Software → SMS Vendor Alerts | লাল | সমাধান না হওয়া SMS সমস্যা |
| Inbox → Messages | লাল | না-পড়া মেসেজ |

সংখ্যার ওপর মাউস রাখলে ছোট ব্যাখ্যা দেখায়। কাজ শেষ হলে সংখ্যা নিজে থেকে চলে যায়।

## ক.৪ বাম পাশের মেনু - সম্পূর্ণ তালিকা

| গ্রুপ | মেনু | কাজ | নির্দেশিকা |
|---|---|---|---|
| - | Dashboard | সারসংক্ষেপ | [ক.২](#ক২-ড্যাশবোর্ড) |
| - | View website | পাবলিক ওয়েবসাইট নতুন ট্যাবে খোলে | [Public Website](../features/07-public-website.md) |
| Software | Software | কোম্পানির সফটওয়্যারগুলো (ওয়েবসাইটের Services) | [Website Content](../features/01-website-content.md#১২-software---সফটওয়্যার) |
| Software | School Management | স্কুল যোগ করা, student / teacher / staff সংখ্যার রিপোর্ট | [School Management](../features/03-schools.md) |
| Software | School Invoices | স্কুলের মাসিক ইনভয়েস ও পেমেন্ট | [School Invoices](../features/04-school-invoices.md) |
| Software | Custom Invoices | স্কুল ছাড়া যেকোনো ক্লায়েন্টের ইনভয়েস ও পেমেন্ট | [Custom Invoices](../features/04-school-invoices.md#৪১৩-custom-invoices---যেকোনো-ক্লায়েন্টের-ইনভয়েস) |
| Software | SMS Vendors | SMS পাঠানোর প্রতিষ্ঠানের অ্যাকাউন্ট | [SMS](../features/05-sms.md#৫৪-sms-vendors) |
| Software | SMS Response Codes | SMS প্রতিষ্ঠানের উত্তর-কোডের অর্থ | [SMS](../features/05-sms.md#৫৫-sms-response-codes) |
| Software | SMS Recharge Requests | স্কুলের SMS রিচার্জের অনুরোধ | [SMS](../features/05-sms.md#৫৬-sms-recharge-requests) |
| Software | SMS Vendor Alerts | স্কুলে SMS আটকে যাওয়ার সতর্কবার্তা | [SMS](../features/05-sms.md#৫৭-sms-vendor-alerts) |
| Software | School FAQ | স্কুলের সফটওয়্যারে দেখানো প্রশ্ন-উত্তর | [School FAQ](../features/08-school-faq.md) |
| Content | Blog & Updates | ব্লগ পোস্ট ও আপডেট | [Website Content](../features/01-website-content.md#১৩-blog--updates---ব্লগ) |
| Content | Client reviews | ক্লায়েন্টদের রিভিউ | [Website Content](../features/01-website-content.md#১৫-client-reviews---ক্লায়েন্ট-রিভিউ) |
| Content | Team | টিমের সদস্য | [Website Content](../features/01-website-content.md#১৪-team---টিমের-সদস্য) |
| Inbox | Messages | যোগাযোগ ফর্মের মেসেজ | [Contact Messages](../features/02-contact-messages.md) |
| Settings | Site settings | যোগাযোগের তথ্য, সোশ্যাল লিংক, ইনভয়েসের তথ্য | [Site Settings](../features/06-settings.md) |
| Settings | Authorized signatures | ইনভয়েসে সই করা ব্যক্তিদের সিগনেচার | [Authorized signatures](../features/04-school-invoices.md#৪১৪-authorized-signatures---সিগনেচারের-তালিকা) |

## ক.৫ নতুন স্কুল চালু করার চেকলিস্ট

একটা নতুন স্কুলে সফটওয়্যার বসানোর পর NextFusion-এর দিকে এই কাজগুলো করুন:

1. **School Management → New School** - স্কুলের নাম, ঠিকানা (School Site URL), প্রতি SMS চার্জ, প্রতি student চার্জ ও বিলিংয়ের তথ্য দিয়ে সেভ করুন। ([৩.৩](../features/03-schools.md#৩৩-নতুন-স্কুল-যোগ-করা))
2. স্কুলের পেজে **স্কুলের .env ফাইলে যা বসবে** অংশের তিনটা লাইন কপি করে স্কুলের সার্ভারে বসান (বা যিনি সার্ভার দেখেন তাকে দিন)। ([৩.৪](../features/03-schools.md#৩৪-স্কুলের-সাথে-সংযোগ-env-এর-তিনটা-লাইন))
3. স্কুলের পেজে **Fetch Now** চেপে দেখুন সংযোগ কাজ করছে কিনা। student সংখ্যা এলে সংযোগ ঠিক আছে।
4. **Send SMS Rate**, **Send SMS Vendors** ও **Send Response Codes** চাপুন, যাতে স্কুল SMS পাঠাতে পারে। ([৫.৮](../features/05-sms.md#৫৮-নতুন-স্কুলে-sms-চালু-করা))
5. **Send FAQ** চাপুন, যাতে স্কুলের FAQ পাতায় প্রশ্ন-উত্তর দেখায়। ([৮.৫](../features/08-school-faq.md#৮৫-স্কুলে-পাঠানো))
6. স্কুল SMS ব্যালেন্স চাইলে **SMS Recharge Requests**-এ অনুরোধ আসবে; টাকা পেলে **Credit** করুন।

## ক.৬ দৈনন্দিন কাজ

- **Messages**-এ লাল সংখ্যা থাকলে নতুন মেসেজ পড়ুন ও উত্তর দিন।
- **SMS Recharge Requests**-এ হলুদ সংখ্যা থাকলে পেমেন্ট মিলিয়ে **Credit** করুন।
- **SMS Vendor Alerts**-এ লাল সংখ্যা থাকলে সমস্যা দেখে ঠিক করুন, তারপর **Resolve**।
- স্কুল টাকা দিলে **School Invoices**-এ সেই ইনভয়েসে **Record payment**।

## ক.৭ মাসিক কাজ

প্রতিটা স্কুলের সফটওয়্যার মাসে একবার (মাসের ১৫ তারিখে) নিজে থেকে তার মোট student, teacher ও staff সংখ্যা পাঠায়। তারপর:

1. **School Management**-এ দেখুন কোনো স্কুল **Overdue** বা **No report yet** আছে কিনা। থাকলে **Fetch Now** চাপুন বা সেই স্কুলের সার্ভার দেখুন।
2. পরের মাসের শুরুতে **School Invoices → Generate monthly invoices** দিয়ে আগের মাসের Draft ইনভয়েস তৈরি করুন। ([৪.৩](../features/04-school-invoices.md#৪৩-এক-ক্লিকে-সব-স্কুলের-মাসিক-ইনভয়েস))
3. প্রতিটা Draft খুলে দরকার হলে অন্য বিল (SMS, হোস্টিং ইত্যাদি) যোগ করুন, তারপর **Issue invoice**।
4. **Print / PDF** দিয়ে ইনভয়েস স্কুলে পাঠান।
5. **Overdue** ইনভয়েসের টাকা আদায়ের খোঁজ নিন।

## ক.৮ সিস্টেম নিজে থেকে যা করে

| কাজ | কখন |
|---|---|
| ইনভয়েসের মোট টাকা, পরিশোধ ও অবস্থা (Unpaid / Partially paid / Paid) আবার হিসাব | প্রতিটা আইটেম বা পেমেন্ট যোগ / মোছার সাথে সাথে |
| SMS চার্জ স্কুলে পাঠানো | স্কুলের পেজে **Charge per SMS** বদলে সেভ করলে |
| স্কুলের রিপোর্ট গ্রহণ | স্কুল নিজে পাঠালে (মাসে একবার) |
| রিচার্জের অনুরোধ ও SMS Alert গ্রহণ | স্কুল পাঠালে |
| FAQ সব স্কুলে পাঠানো | **School FAQ**-এ কোনো প্রশ্ন যোগ, বদল বা মোছার এক-দুই মিনিটের মধ্যে |

**মনে রাখুন:** SMS Vendor বা Response Code বদলালে সেগুলো নিজে থেকে স্কুলে যায় না। বদলানোর পর **সব স্কুলে পাঠান** চাপতে হয়।
