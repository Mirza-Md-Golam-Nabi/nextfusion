# ৫. SMS - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/05-sms.md](../../user-guide/features/05-sms.md)

স্কুলের দিকের কোড: school-management প্রজেক্টের `docs/documentation/developer/features/06-sms.md` (Central API অংশ)।

## সূচিপত্র

- [৫.১ কোড ফাইল](#৫১-কোড-ফাইল)
- [৫.২ Database টেবিল](#৫২-database-টেবিল)
- [৫.৩ ডিজাইনের মূল সিদ্ধান্ত](#৫৩-ডিজাইনের-মূল-সিদ্ধান্ত)
- [৫.৪ Rate push](#৫৪-rate-push)
- [৫.৫ Vendor push](#৫৫-vendor-push)
- [৫.৬ Response code push](#৫৬-response-code-push)
- [৫.৭ "সব স্কুলে পাঠান"](#৫৭-সব-স্কুলে-পাঠান)
- [৫.৮ Recharge request](#৫৮-recharge-request)
- [৫.৯ Vendor alert](#৫৯-vendor-alert)
- [৫.১০ টেস্ট](#৫১০-টেস্ট)
- [৫.১১ জানা সমস্যা ও সতর্কতা](#৫১১-জানা-সমস্যা-ও-সতর্কতা)

---

## ৫.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resources | `app/Filament/Resources/{SmsVendors, SmsResponseCodes, SmsRechargeRequests, SmsVendorAlerts}/` |
| Actions | `SmsRechargeRequests/Actions/CreditSmsBalanceAction`, `Schools/Actions/{PushSmsRateAction, PushSmsVendorsAction, PushSmsResponseCodesAction, PushToSchoolAction, PushToAllSchoolsAction}` |
| Services (`app/Services/School/`) | `SchoolClient`, `PushSchoolSmsRateService`, `PushSchoolSmsVendorsService`, `PushSchoolSmsResponseCodesService`, `PushSchoolSmsCreditService`, `StoreSmsRechargeRequestService`, `StoreSmsVendorAlertService`, `SchoolSecretBox` |
| Controllers / Requests | `SmsRechargeRequestController` + `StoreSmsRechargeRequestRequest`, `SmsVendorAlertController` + `StoreSmsVendorAlertRequest` |
| Models | `SmsVendor`, `SmsResponseCode`, `SmsRechargeRequest`, `SmsVendorAlert` (+ `School.sms_rate_per_sms`) |
| Enums | `SmsVendorDriver` (শুধু `bulksmsbd`), `SmsRechargeRequestStatus` (pending / credited) |
| Seeder | `SmsResponseCodeSeeder` |
| Tests | `SchoolSmsRateTest`, `SmsVendorTest`, `SmsResponseCodeTest`, `SmsRechargeRequestTest`, `SmsVendorAlertTest` |

## ৫.২ Database টেবিল

| টেবিল | কলাম | নোট |
|---|---|---|
| `schools.sms_rate_per_sms` | decimal(8,4) nullable | null = ঠিক হয়নি |
| `sms_vendors` | `name`, `driver`, `api_key` (text, `encrypted`, `$hidden`), `sender_id` (max 20), `priority` (ছোট আগে), `is_active` | |
| `sms_response_codes` | `driver`, `code` (max 20), `message`, `is_success`, `is_account_error` | unique `(driver, code)` |
| `sms_recharge_requests` | `school_id` (cascade), `school_request_id` (স্কুলের নিজের id), `amount`, `rate_per_sms`, `estimated_sms`, `note`, `requested_by` (JSON name / phone / email), `requested_at`, `status`, `credited_amount`, `credited_at`, `credited_by` (users, nullOnDelete) | unique `(school_id, school_request_id)` |
| `sms_vendor_alerts` | `school_id` (cascade), `sms_vendor_id` (nullOnDelete), `vendor_name`, `response_code`, `message`, `report_count`, `first_reported_at`, `last_reported_at`, `resolved_at` (null = open), `resolved_by` | index `(school_id, response_code, resolved_at)` |

## ৫.৩ ডিজাইনের মূল সিদ্ধান্ত

- Vendor account NextFusion-এর; স্কুলের প্রিপেইড balance স্কুলের নিজের DB-তে। Central কখনো স্কুলের balance রাখে না - শুধু credit-এর উত্তরে আসা balance notification-এ দেখায়।
- Rate, vendor, response code শুধু central থেকে সেট হয়; স্কুলের admin বদলাতে পারে না।
- Rate save-এ auto push; vendor ও code **auto push হয় না** - admin-কে "সব স্কুলে পাঠান" চাপতে হয়।
- Push = full replace (স্কুল তার টেবিল হুবহু payload-এর মতো করে)।
- Credit idempotent - `reference = "central-recharge-{id}"`।

## ৫.৪ Rate push

`PushSchoolSmsRateService::handle(School)` - `base_url` ও rate না থাকলে `RuntimeException`; body `{"rate_per_sms": float}`; উত্তরের `rate_per_sms` numeric হতে হবে; ফেরত দেয় applied rate।

- `EditSchool::afterSave()` - `wasChanged('sms_rate_per_sms')` ও non-null ও `base_url` → `PushSmsRateAction::push()`। ব্যর্থ হলে rate DB-তে থাকে, persistent danger notification।
- `PushSmsRateAction` ("Send SMS Rate") - visible যখন `base_url` ও rate আছে।

## ৫.৫ Vendor push

`SmsVendor::payloadFor(School)` - priority, id ক্রমে সব vendor (inactive-সহ): `{id, name, driver, api_key, sender_id, priority, is_active}`। `api_key` = `SchoolSecretBox::seal($school, $plainKey)`:

```
key = hash_hmac('sha256', 'sms-vendor-api-key', school.secret, binary: true)
sealed = (new Encrypter(key, 'aes-256-gcm'))->encryptString(apiKey)
```

স্কুল নিজের `CENTRAL_SECRET` দিয়ে একই key বানিয়ে খোলে। `id` স্কুলের দিকে `vendor_central_id` হিসেবে থাকে - alert-এ ফেরত আসে।

`PushSchoolSmsVendorsService` → `{"vendors": [...]}`; উত্তর `synced` int। 422 → "স্কুলের সফটওয়্যার পুরনো (প্রোভাইডার চেনে না), অথবা CENTRAL_SECRET মেলেনি বলে API key খোলা যায়নি।"

`SmsVendorForm` - `api_key` `password()`, `formatStateUsing(null)` (কখনো দেখায় না), `dehydrated(filled)` (edit-এ খালি = পুরনো থাকে), create-এ required; `priority` 1-99।

## ৫.৬ Response code push

`SmsResponseCode::payload()` - driver, code ক্রমে `{driver, code (string), message, is_success, is_account_error}`। `PushSchoolSmsResponseCodesService` → `{"codes": [...]}`; উত্তর `synced` int; 422 → "স্কুলের সফটওয়্যার পুরনো, নতুন প্রোভাইডার চেনে না।"

Resource:

- Form: `code` unique per driver (`modifyRuleUsing` - `Get('driver')` enum instance বা string দুটোই সামলায়)
- Table default sort: `driver`, `LENGTH(code)`, `code` - সংখ্যার ক্রম (202 আগে 1001)
- Pagination 25 / 50 / all

Seeder: BulkSMSBD-এর ২০টি কোড; success শুধু `202`; `ACCOUNT_ERROR_CODES` = `1001` ও `202` ছাড়া সব। Production-এ `firstOrCreate`, বাইরে `updateOrCreate`। `add_is_account_error...` migration বিদ্যমান DB-তে একই কোডগুলো flag করেছে।

## ৫.৭ "সব স্কুলে পাঠান"

`PushToAllSchoolsAction::make(what, warning, push, describeFailure, retryLabel)` - generic action, `ListSmsVendors` ও `ManageSmsResponseCodes` header-এ। `School::reachable()` স্কুলে লুপ; সব সফল → success; নইলে persistent danger, body-তে প্রতিটা ব্যর্থ স্কুল ও retry বাটনের নাম।

Per-school retry: `PushSmsVendorsAction`, `PushSmsResponseCodesAction` (EditSchool header, `base_url` থাকলে)। সব "এক স্কুলে পাঠান" বাটন `PushToSchoolAction::make()` (বাটন) ও `PushToSchoolAction::push($school, $what, $service)` (পাঠানো ও notification) দিয়ে তৈরি।

## ৫.৮ Recharge request

**গ্রহণ:** `POST /api/sms-recharge-requests` (signed) → `StoreSmsRechargeRequestRequest`: `request_id` int ≥ 1, `amount` 1 - 10,000,000, `rate_per_sms`, `estimated_sms`, `note` max 1000, `requested_by.{name, phone, email}`, `requested_at` → `StoreSmsRechargeRequestService` - `firstOrCreate((school_id, school_request_id))`, `requested_at` central timezone-এ (না থাকলে now)। উত্তর `{message, id, status}`, 201 / 200।

**Credit:** `CreditSmsBalanceAction` (pending-এ visible; amount ডিফল্ট চাওয়া টাকা, 1 - `SmsRechargeRequest::MAX_AMOUNT` = 10,000,000) → `PushSchoolSmsCreditService::handle($request, $amount, $user)`:

1. school fresh load (list query শুধু `id, name` load করে)
2. `POST {base_url}/api/central/sms-credit`, body `{amount, reference: "central-recharge-{id}", recharge_request_id: school_request_id, note: "SMS recharge"}`
3. উত্তরের `balance` numeric না হলে `RuntimeException`
4. সফল হলে তবেই status Credited, `credited_amount`, `credited_at`, `credited_by`

ব্যর্থ হলে request pending থাকে; retry নিরাপদ (একই reference → স্কুল দ্বিতীয়বার যোগ করে না)। 422 → "হয়তো স্কুলে এই request আর নেই, অথবা টাকার পরিমাণ সীমার বাইরে।"

## ৫.৯ Vendor alert

**গ্রহণ:** `POST /api/sms-vendor-alerts` (signed) → `StoreSmsVendorAlertRequest`: `vendor_central_id` nullable int, `vendor_name` required, `response_code` nullable max 20, `message` required max 1000, `occurred_at` → `StoreSmsVendorAlertService`:

- `vendor_central_id` এখানে থাকলে `sms_vendor_id` link (না থাকলে null)
- একই `school_id` + `vendor_name` + `response_code`-এর **open** alert থাকলে: `report_count + 1`, `last_reported_at`, `message` আপডেট (vendor id না এলে আগেরটা থাকে)
- নইলে নতুন alert (`first_reported_at = last_reported_at`)
- উত্তর `{message, id, report_count}`, 201 / 200

**Admin:** `TernaryFilter open` ডিফল্ট true (শুধু open); **Resolve** action → `resolved_at`, `resolved_by`। Resolve-এর পর একই সমস্যা এলে নতুন alert।

স্কুল কখন পাঠায়: response code-এর `is_account_error = true` হলে (স্কুলের দিকে throttle আছে - `vendor_problem_alert_minutes`)।

## ৫.১০ টেস্ট

| ফাইল | কী |
|---|---|
| `SchoolSmsRateTest` | signed body, save-এ push, অপরিবর্তিত হলে push নয়, ব্যর্থতায় rate থাকা, validation, resend, বাটন লুকানো |
| `SmsVendorTest` | encrypted key কখনো দেখায় না, per-school seal, push-to-all ব্যর্থ তালিকা, resend, 422 বার্তা |
| `SmsResponseCodeTest` | seed (শুধু 202 success), account error flag, duplicate, push, push-to-all, resend, 422 |
| `SmsRechargeRequestTest` | signed সেভ, resend-এ duplicate নয়, signature / inactive / invalid, list ও badge, credit signed body ও Credited, ব্যর্থতায় pending |
| `SmsVendorAlertTest` | সেভ ও vendor link, repeat count, নতুন code বা resolve-এর পর নতুন alert, signature / অজানা স্কুল, open filter ও resolve |

## ৫.১১ জানা সমস্যা ও সতর্কতা

- Vendor / code বদলের পর auto push নেই - ভুলে গেলে স্কুল পুরনো তালিকায় চলে।
- Push-to-all synchronous - অনেক স্কুলে timeout-এর ঝুঁকি।
- Credit উল্টানোর (debit / refund) কোনো UI নেই।
- নতুন recharge request বা alert-এর কোনো মেইল / push notification নেই - শুধু navigation badge।
- `SmsVendorDriver`-এ নতুন provider যোগ করলে স্কুলের সফটওয়্যারেও একই driver লাগবে, নইলে push-এ 422।
