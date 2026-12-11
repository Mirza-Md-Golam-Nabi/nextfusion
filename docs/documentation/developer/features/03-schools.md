# ৩. Schools ও Student Report - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/03-schools.md](../../user-guide/features/03-schools.md)

## সূচিপত্র

- [৩.১ কোড ফাইল](#৩১-কোড-ফাইল)
- [৩.২ Database টেবিল](#৩২-database-টেবিল)
- [৩.৩ Model helper](#৩৩-model-helper)
- [৩.৪ রিপোর্ট গ্রহণ (push)](#৩৪-রিপোর্ট-গ্রহণ-push)
- [৩.৫ রিপোর্ট আনা (pull)](#৩৫-রিপোর্ট-আনা-pull)
- [৩.৬ Admin UI](#৩৬-admin-ui)
- [৩.৭ Authorization](#৩৭-authorization)
- [৩.৮ টেস্ট](#৩৮-টেস্ট)
- [৩.৯ জানা সমস্যা ও সতর্কতা](#৩৯-জানা-সমস্যা-ও-সতর্কতা)

---

## ৩.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resource | `app/Filament/Resources/Schools/` - `SchoolResource` (slug `school-management`), `Schemas/SchoolForm`, `Tables/SchoolsTable`, `Pages/{ListSchools, CreateSchool, EditSchool}`, `RelationManagers/ReportsRelationManager`, `Widgets/MonthlyStudentsChart` |
| Actions | `Schools/Actions/{PullStudentReportAction, PushSmsRateAction, PushSmsVendorsAction, PushSmsResponseCodesAction, PushToAllSchoolsAction, RegenerateSecretAction}` |
| Widget | `app/Filament/Widgets/SchoolStatsOverview.php` |
| Services | `app/Services/School/{SchoolRequestSignature, PullSchoolStudentReportService, StoreSchoolStudentReportService}` |
| Controller / Request | `SchoolReportController`, `StoreSchoolReportRequest` |
| Middleware | `VerifySchoolSignature` |
| Command | `PullSchoolStudentReports` (`schools:pull-student-reports`) |
| Models | `School`, `SchoolStudentReport` |
| Enum | `SchoolReportSource` (push / pull) |
| Config | `config/schools.php` |
| Test | `SchoolStudentReportTest` |

## ৩.২ Database টেবিল

### `schools`

| কলাম | নোট |
|---|---|
| `name` | |
| `school_code` | unique, max 40 - স্কুলের `CENTRAL_SCHOOL_ID`; খালি থাকলে `creating`-এ `SCH-XXXXXXXX` |
| `base_url` | nullable - pull / push-এর জন্য |
| `secret` | text, `encrypted` cast, `$hidden` - স্কুলের `CENTRAL_SECRET`; খালি থাকলে `Str::random(48)` |
| `is_active` | ডিফল্ট true |
| `sms_rate_per_sms` | decimal(8,4) nullable - [SMS](05-sms.md) |
| `rate_per_student` | decimal(10,2) nullable - [Invoices](04-school-invoices.md) |
| `billing_contact_person`, `billing_phone`, `billing_email`, `billing_address` | ইনভয়েসের Bill To |

সম্পর্ক: `reports()` hasMany, `invoices()` hasMany, `latestReport()` hasOne `latestOfMany('reported_at')`।

### `school_student_reports`

| কলাম | নোট |
|---|---|
| `school_id` | cascadeOnDelete |
| `total_students` | unsigned int |
| `report_year`, `report_month` | কোন মাসের |
| `reported_at` | স্কুল কখন গুনেছে |
| `source` | `push` / `pull` |

Unique: `(school_id, report_year, report_month)` - প্রতি স্কুল প্রতি মাসে এক রেকর্ড। (আগের migration-এ unique ছিল `(school_id, reported_at)`; `add_report_month...` migration পুরনো রেকর্ড থেকে মাস বসিয়ে, একই মাসের ডুপ্লিকেটের নতুনটা রেখে বাকিগুলো মুছে unique বদলেছে।)

## ৩.৩ Model helper

| Method | কাজ |
|---|---|
| `School::generateCode()` | `SCH-` + `Str::upper(Str::random(8))`, unique না হওয়া পর্যন্ত loop |
| `School::generateSecret()` / `regenerateSecret()` | নতুন secret; পুরনোটা সাথে সাথে দুই দিকেই অচল |
| `reportFor($year, $month)` | সেই মাসের রিপোর্ট |
| `scopeActive()` | `is_active = true` |
| `scopeOverdue()` | active এবং `schools.stale_after_days` (৩৫)-এর মধ্যে কোনো রিপোর্ট নেই |
| `isStale()` | `latestReport` নেই বা `reported_at < now - 35 days` |
| `envValues()` | `CENTRAL_URL`, `CENTRAL_SCHOOL_ID`, `CENTRAL_SECRET` |
| `SchoolStudentReport::period_label` | `F Y` |

## ৩.৪ রিপোর্ট গ্রহণ (push)

`POST /api/school-reports` (`throttle:60,1`, `VerifySchoolSignature`) → `StoreSchoolReportRequest` (`school_id` string, `total_students` int ≥ 0, `reported_at` date) → `StoreSchoolStudentReportService::handle($school, $total, $reportedAt, Push)`।

`StoreSchoolStudentReportService`:

- `reported_at` central timezone-এ (`config('app.timezone')`) এনে `startOfSecond()`
- `updateOrCreate` key `(school_id, report_year, report_month)` - একই মাসে আবার এলে সংখ্যা, `reported_at`, `source` আপডেট
- Controller: নতুন হলে 201, আপডেট হলে 200; body `{message, total_students}`

স্কুলের দিকে মাসিক push হয় ১৫ তারিখে (`SendCentralStudentReport` - school-management প্রজেক্ট)।

## ৩.৫ রিপোর্ট আনা (pull)

`PullSchoolStudentReportService::handle(School)`:

1. `base_url` ফাঁকা → `RuntimeException`
2. `GET {base_url}/api/central/student-report`, header `X-Timestamp`, `X-Signature = sign(secret, timestamp, school_code)`
3. উত্তর validate: `school_id` (== school_code), `total_students` int ≥ 0, `reported_at` date; না মিললে `RuntimeException`
4. `StoreSchoolStudentReportService` দিয়ে `source = pull` সেভ

ডাকার জায়গা:

| জায়গা | আচরণ |
|---|---|
| `PullStudentReportAction` (`pullStudentReport`, "Fetch Now") | `base_url` থাকলে visible; table row (iconButton) ও Edit header |
| `ListSchools` header `pullAllStudentReports` ("Fetch All") | confirmation; active + `whereNotNull('base_url')`; ব্যর্থদের নাম `e()` করে `<br>` দিয়ে notification body-তে; কিছু ব্যর্থ হলে warning + persistent |
| `schools:pull-student-reports` | একই query; প্রতিটার ফল console-এ; ব্যর্থ থাকলে FAILURE |

`describeFailure()` বার্তা: ConnectionException → সংযোগ যায়নি; 401 → `.env` মেলান; অন্য status → "স্কুলের সার্ভার {status} উত্তর দিয়েছে।"; বাকি → exception message।

**মনে রাখুন:** pull সবসময় স্কুলের **এখনকার** সংখ্যা আনে, তাই চলতি মাসের রেকর্ড আপডেট হয়। আগের মাসের রিপোর্ট পরে আনার উপায় নেই।

## ৩.৬ Admin UI

**`SchoolForm`** - Section `School` (name, `school_code` regex `/^[A-Za-z0-9_-]+$/` unique, `base_url` url, `is_active`), `SMS` (`sms_rate_per_sms` 0-100 step 0.0001), `Billing` (`rate_per_student` 0-100000 step 0.01, contact person, phone, email, address), এবং শুধু edit-এ `.env` অংশ - তিনটা `TextEntry` (mono, `copyableState` = `KEY=value`)।

**`CreateSchool`** - `$canCreateAnother = false`, তৈরির পর Edit-এ redirect (যাতে env মান দেখা যায়)।

**`EditSchool`**:

- Header: `PullStudentReportAction`, `PushSmsRateAction`, `PushSmsVendorsAction`, `PushSmsResponseCodesAction`, `RegenerateSecretAction`, `DeleteAction`
- `afterSave()`: `sms_rate_per_sms` `wasChanged` এবং null নয় এবং `base_url` আছে → `PushSmsRateAction::push()`
- Footer widget: `MonthlyStudentsChart`

**`SchoolsTable`** - `with('latestReport')`; `report_status` state: Inactive / No report yet / Overdue / Up to date; filters `overdue` (`scopeOverdue`) ও `is_active` ternary; bulk delete।

**`ReportsRelationManager`** - read-only (create / edit / delete action নেই), `defaultSort reported_at desc`।

**`MonthlyStudentsChart`** - `ChartWidget` bar; filter = স্কুলের রিপোর্ট থাকা বছর + চলতি বছর (desc), ডিফল্ট সবচেয়ে নতুন; ১২ মাসের data, রিপোর্ট নেই → `null`; রং `#2a78d6`; legend বন্ধ।

**`RegenerateSecretAction`** - confirmation, `regenerateSecret()`, persistent warning notification (`.env` আপডেট ও `optimize:clear` চালাতে বলে)।

## ৩.৭ Authorization

আলাদা কিছু নেই - যেকোনো logged-in user সব করতে পারে। API-তে শুধু active স্কুলের signature গ্রহণ হয় (inactive → 401)।

## ৩.৮ টেস্ট

`SchoolStudentReportTest` (২৩টি) - নতুন স্কুলের code / secret; signed push সেভ; মাসে এক রেকর্ড ও আপডেট; ভিন্ন বছরের একই মাস আলাদা; signature / অন্য স্কুল / inactive / অব্যবহারযোগ্য সংখ্যা বাতিল; signed pull ও ব্যর্থতায় কিছু সেভ না হওয়া; Fetch All-এ inactive ও URL-হীন বাদ; overdue; table; guest বাধা; row Fetch; Fetch All-এর ব্যর্থ তালিকা; create ও env মান; stats; secret regenerate ও পুরনো secret বাতিল; নতুন secret দিয়ে pull; overdue stat লিংক; চার্টের ফাঁকা মাস; edit পেজে চার্ট।

## ৩.৯ জানা সমস্যা ও সতর্কতা

- `school_invoices.school_id` `restrictOnDelete` - ইনভয়েস থাকা স্কুল Delete করলে DB foreign key error (Filament-এ সুন্দর বার্তা নেই, error পেজ / exception)। UI-তে আগে থেকে আটকানো বা বার্তা দেখানো ভালো হবে।
- স্কুল মুছলে reports, `sms_recharge_requests`, `sms_vendor_alerts` cascade-এ মোছে।
- `PullStudentReportAction` inactive স্কুলেও দেখায় (`base_url` থাকলে) - pull কাজও করে, কিন্তু সেই স্কুলের push গ্রহণ হয় না।
- Timezone UTC - [০.১৬](../00-architecture.md#০১৬-জানা-সমস্যা-ও-সতর্কতা)।
