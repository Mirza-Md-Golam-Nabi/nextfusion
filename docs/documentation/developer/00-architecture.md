# ০. আর্কিটেকচার ও ভিত্তি

## সূচিপত্র

- [০.১ Tech stack](#০১-tech-stack)
- [০.২ লোকাল সেটআপ](#০২-লোকাল-সেটআপ)
  - [০.২ক Production deploy (`deploy.sh`)](#০২ক-production-deploy-deploysh)
- [০.৩ Environment variable](#০৩-environment-variable)
- [০.৪ ফোল্ডার কাঠামো](#০৪-ফোল্ডার-কাঠামো)
- [০.৫ Filament প্যানেল](#০৫-filament-প্যানেল)
- [০.৬ অথেন্টিকেশন](#০৬-অথেন্টিকেশন)
- [০.৭ Web রাউট](#০৭-web-রাউট)
- [০.৮ API রাউট](#০৮-api-রাউট)
- [০.৯ Central ↔ School সংযোগ](#০৯-central--school-সংযোগ)
- [০.১০ Queue, Scheduler ও Command](#০১০-queue-scheduler-ও-command)
- [০.১১ Localization](#০১১-localization)
- [০.১২ ফ্রন্টএন্ড (Inertia)](#০১২-ফ্রন্টএন্ড-inertia)
- [০.১৩ ফাইল আপলোড](#০১৩-ফাইল-আপলোড)
- [০.১৪ কোডিং নিয়ম](#০১৪-কোডিং-নিয়ম)
- [০.১৫ টেস্ট](#০১৫-টেস্ট)
- [০.১৬ জানা সমস্যা ও সতর্কতা](#০১৬-জানা-সমস্যা-ও-সতর্কতা)

---

## ০.১ Tech stack

| অংশ | প্যাকেজ / ভার্সন |
|---|---|
| ভাষা | PHP 8.3 |
| Framework | Laravel 13 |
| Admin UI | Filament 5 (Livewire 4, Alpine, Tailwind) - `/admin` |
| পাবলিক ওয়েবসাইট | Inertia 3 (`inertiajs/inertia-laravel` + `@inertiajs/react`), React 19, TypeScript, Tailwind 4, Vite 8 |
| টেস্ট | Pest 4 (PHPUnit 12) |
| কোড স্টাইল | Laravel Pint |
| Queue | database driver (`QUEUE_CONNECTION=database`) - এখন কোনো job queue-তে যায় না |
| Timezone | `config/app.php`-এ `UTC` ([০.১৬](#০১৬-জানা-সমস্যা-ও-সতর্কতা) দেখুন) |

Role / permission প্যাকেজ নেই, activity log নেই, PDF লাইব্রেরি নেই (ইনভয়েস HTML প্রিন্ট)।

## ০.২ লোকাল সেটআপ

```bash
composer run setup          # install, .env, key, migrate, npm install, npm run build
php artisan db:seed         # admin, products, site content, SMS response codes
php artisan storage:link    # আপলোড করা ছবির জন্য
composer run dev            # serve + queue:listen + vite একসাথে
```

- ওয়েবসাইট: `http://localhost:8000`
- Admin: `http://localhost:8000/admin` - `admin@nextfusion.com` / `password`

`DatabaseSeeder` (`WithoutModelEvents`) যে ক্রমে চলে:

1. `seedAdmin()` - `admin@nextfusion.com` / `password` (`firstOrCreate`)। Production-এ **কোনো user থাকলে কিছুই করে না**।
2. `ProductSeeder` - চারটা product (school-management, question-bank, e-commerce, prize-bond) features / pricing / FAQ সহ, `updateOrCreate` by slug। Production-এ কোনো product থাকলে skip।
3. `SiteContentSeeder` - settings (`site_name`, tagline, contact, address, office hours, social), team (টেবিল খালি হলে), testimonials (খালি হলে), posts (`updateOrCreate` by slug; production-এ কোনো post থাকলে skip)। Production-এ settings শুধু যেগুলো নেই সেগুলো যোগ হয়।
4. `SmsResponseCodeSeeder` - BulkSMSBD-এর কোড; production-এ `firstOrCreate` (শুধু নেই এমন কোড), বাইরে `updateOrCreate`।

**মনে রাখুন:** seeder যাচাই করতে `php artisan db:seed` চালান, `migrate:fresh` নয়।

### ০.২ক Production deploy (`deploy.sh`)

cPanel সার্ভারে প্রজেক্ট ফোল্ডারে `bash deploy.sh`। PHP binary `/opt/cpanel/ea-php83/root/usr/bin/php`, branch `dev`।

ক্রম: `git pull` → (না থাকলে) `composer.phar` ডাউনলোড → `composer install --no-dev` (artisan down-এর **আগে**, যাতে vendor না মেলায় deadlock না হয়) → `npm ci` (npm থাকলে; না থাকলে `public/build/manifest.json` থাকা বাধ্যতামূলক) → প্রথমবার `.env` তৈরি → `.htaccess` (root → `public/`) → `storage:link` → `artisan down` → `npm run build` → `migrate --force` → `db:seed --force` → `optimize:clear` + `filament:optimize-clear` → `optimize` + `filament:optimize` → `queue:restart` → `artisan up`।

- প্রথম deploy-এ `.env` না থাকলে `APP_URL` (ডিফল্ট `https://<ফোল্ডারের নাম>`), `DB_DATABASE`, `DB_USERNAME` (ডিফল্ট `nextfusi_mirza`), `DB_PASSWORD` জিজ্ঞেস করে। মাঝপথে থামলে `trap` অর্ধেক `.env` মুছে দেয়, ফলে পরের run আবার জিজ্ঞেস করে।
- **প্রতিটা deploy-এ** `php artisan db:seed --force` চলে। তাই প্রতিটা seeder বারবার চালানো নিরাপদ হতে হবে - শুধু যা নেই তা যোগ, admin প্যানেলে বদলানো মান কখনো overwrite নয়। Production আচরণ `app()->isProduction()` দিয়ে seeder-এর ভেতরেই। টেস্ট: `ProductionDatabaseSeederTest`।
- `public/build` Git-এ নেই। সার্ভারে npm না থাকলে লোকালে `npm run build` করে `public/build` আপলোড করতে হয়।
- প্রথম deploy শেষে admin পাসওয়ার্ড বদলানোর সতর্কবার্তা দেখায় (কিন্তু প্যানেলে পাসওয়ার্ড বদলানোর UI নেই - [০.৬](#০৬-অথেন্টিকেশন))।

README.md-তে Nginx / Supervisor / cron সহ সাধারণ VPS deploy-এর নির্দেশনাও আছে।

## ০.৩ Environment variable

| Key | কাজ |
|---|---|
| `APP_NAME` | `NextFusion` - `Setting site_name` না থাকলে নাম |
| `APP_URL` | **আসল domain হতে হবে।** স্কুলের `.env`-এর `CENTRAL_URL` এখান থেকে আসে (`School::envValues()`), আপলোড করা ছবির URL-ও (`Storage::disk('public')->url()`), আর ইনভয়েসের website (`InvoiceIssuer`) |
| `APP_LOCALE` / `APP_FALLBACK_LOCALE` | `en` - admin ও fallback ভাষা |
| `APP_WEBSITE_LOCALE` | `bn` - পাবলিক ওয়েবসাইটের ডিফল্ট ভাষা (`config('app.website_locale')`) |
| `SCHOOL_SIGNATURE_TOLERANCE_SECONDS` | ডিফল্ট ৩০০ - স্কুলের signed request কত পুরনো হলে বাতিল |
| `SCHOOL_REPORT_STALE_AFTER_DAYS` | ডিফল্ট ৩৫ - এত দিনে রিপোর্ট না এলে স্কুল Overdue |
| `QUEUE_CONNECTION` | `database` - FAQ auto push-এর জন্য worker চালু থাকতে হবে ([০.১০](#০১০-queue-scheduler-ও-command)) |
| `MAIL_*` | এখন কোনো মেইল পাঠানো হয় না |

`config/schools.php`-এ বাকি মান: স্কুলের endpoint path (`pull_path`, `sms_rate_path`, `sms_response_codes_path`, `sms_vendors_path`, `sms_credit_path`, `faqs_path`), `pull_connect_timeout_seconds` (১০), `pull_timeout_seconds` (২০)।

## ০.৪ ফোল্ডার কাঠামো

| ফোল্ডার | কী আছে |
|---|---|
| `app/Console/Commands/` | `PullSchoolStudentReports` |
| `app/Enums/` | `BillingCycle`, `InvoiceItemType`, `InvoiceStatus`, `PaymentMethod`, `PostCategory`, `ProductStatus`, `SchoolFaqAudience`, `SchoolReportSource`, `SmsRechargeRequestStatus`, `SmsVendorDriver` |
| `app/Filament/Resources/` | `Products`, `Posts`, `TeamMembers`, `Testimonials`, `ContactMessages`, `Schools`, `SchoolInvoices`, `CustomInvoices`, `SmsVendors`, `SmsResponseCodes`, `SmsRechargeRequests`, `SmsVendorAlerts`, `SchoolFaqs`, `InvoiceSignatures` - প্রতিটায় `Schemas/`, `Tables/`, `Pages/`, দরকারে `Actions/`, `RelationManagers/`, `Widgets/` |
| `app/Filament/Pages/` | `Settings` |
| `app/Jobs/` | `PushSchoolFaqsToAllSchools` ([০.১০](#০১০-queue-scheduler-ও-command)) |
| `app/Filament/Widgets/` | `SiteOverview`, `SchoolStatsOverview` |
| `app/Filament/Support/` | `LocalizedFields` (en/bn ট্যাব ও translatable কলাম) |
| `app/Http/Controllers/` | পাবলিক পেজ, API (স্কুল থেকে আসা), `PrintSchoolInvoiceController` |
| `app/Http/Middleware/` | `SetLocale`, `HandleInertiaRequests`, `VerifySchoolSignature` |
| `app/Http/Requests/` | `StoreContactMessageRequest`, `StoreSchoolReportRequest`, `StoreSmsRechargeRequestRequest`, `StoreSmsVendorAlertRequest` |
| `app/Http/Resources/` | Inertia-র জন্য API Resource (`ProductCardResource`, `ProductResource`, `PostResource`, `TeamMemberResource`, `TestimonialResource`, `Concerns/ResolvesMediaUrls`) |
| `app/Models/` | Model ও `Concerns/` - `HasTranslations`, `HasActiveScope` (`active()`), `HasOrderedScope` (`ordered()` - sort_order, id) |
| `app/Services/Invoice/` | `CreateMonthlyInvoiceService`, `GenerateMonthlyInvoicesService`, `InvoiceIssuer`, `AmountInWords` |
| `app/Services/School/` | Signature, pull / push / store service ([০.৯](#০৯-central--school-সংযোগ)) |
| `resources/js/` | Inertia React পেজ, layout, component |
| `resources/views/` | `app.blade.php` (Inertia root), `invoices/school-invoice.blade.php` |
| `lang/` | `bn.json` (ওয়েবসাইটের UI string), `bn/validation.php`, `bn/pagination.php` |

**মনে রাখুন:** এই প্রজেক্টে `app/Actions/` ফোল্ডার নেই। Business logic `app/Services/`-এ, Filament action-গুলো `app/Filament/Resources/*/Actions/`-এ static `make()` সহ class হিসেবে।

## ০.৫ Filament প্যানেল

একটাই প্যানেল: `AdminPanelProvider` - id `admin`, path `/admin`, `->login()`, brand `NextFusion`, primary `Color::Indigo`। Resource / Page / Widget auto-discover। বিস্তারিত: [panels.md](panels.md)।

## ০.৬ অথেন্টিকেশন

- `User implements FilamentUser`, `canAccessPanel()` সবসময় `true` - পাবলিক রেজিস্ট্রেশন নেই, তাই প্রতিটা user-ই admin।
- Role / permission নেই। কোনো Policy নেই; resource-লেভেলের সীমা `get*AuthorizationResponse()` override দিয়ে (যেমন `SchoolInvoiceResource`)।
- প্যানেলে `->profile()`, `->passwordReset()`, `->registration()` **নেই**। পাসওয়ার্ড বদলানো বা নতুন admin যোগ শুধু tinker / DB দিয়ে।
- API route-এ user auth নেই; স্কুল যাচাই হয় HMAC signature দিয়ে ([০.৯](#০৯-central--school-সংযোগ))।

## ০.৭ Web রাউট

`routes/web.php` (web middleware-এ `SetLocale` ও `HandleInertiaRequests` append করা - `bootstrap/app.php`):

| Method | URI | নাম | Controller |
|---|---|---|---|
| GET | `/` | `home` | `HomeController` |
| GET | `/services` | `products.index` | `ProductController@index` |
| GET | `/services/{product:slug}` | `products.show` | `ProductController@show` |
| GET | `/team` | `team` | `TeamController` |
| GET | `/blog` | `posts.index` | `PostController@index` |
| GET | `/blog/{post:slug}` | `posts.show` | `PostController@show` |
| GET | `/contact` | `contact` | `ContactController@show` |
| POST | `/contact` | `contact.store` | `ContactController@store` (`throttle:5,1`) |
| GET | `/language/{locale}` | `locale.switch` | `LocaleController` |
| GET | `/admin/invoices/{invoice}/print` | `filament.admin.school-invoices.print` | `PrintSchoolInvoiceController` (প্যানেলের `authenticatedRoutes`) |
| GET | `/up` | - | health check |

`Product` ও `Post`-এর `getRouteKeyName()` = `slug`।

## ০.৮ API রাউট

`routes/api.php` - স্কুলের সফটওয়্যার এগুলোতে **পাঠায়**। সবগুলোতে `throttle:60,1` ও `VerifySchoolSignature`।

| Method | URI | নাম | Controller → Service | উত্তর |
|---|---|---|---|---|
| POST | `/api/school-reports` | `api.school-reports.store` | `SchoolReportController` → `StoreSchoolStudentReportService` | 201 নতুন / 200 একই মাস আপডেট |
| POST | `/api/sms-recharge-requests` | `api.sms-recharge-requests.store` | `SmsRechargeRequestController` → `StoreSmsRechargeRequestService` | 201 / 200 (একই request আবার) |
| POST | `/api/sms-vendor-alerts` | `api.sms-vendor-alerts.store` | `SmsVendorAlertController` → `StoreSmsVendorAlertService` | 201 নতুন / 200 খোলা alert-এর count বাড়ল |

`bootstrap/app.php`-এ `shouldRenderJsonWhen(api/* বা expectsJson)` - API-র সব error JSON।

## ০.৯ Central ↔ School সংযোগ

### Signature

`App\Services\School\SchoolRequestSignature`:

```
signature = hash_hmac('sha256', "{timestamp}.{payload}", school.secret)
```

- `verify()` - timestamp ফাঁকা / অ-সংখ্যা হলে false; `|now - timestamp| > schools.signature_tolerance_seconds` (৩০০) হলে false (replay ঠেকাতে); তারপর `hash_equals`।
- `School.secret` - `Str::random(48)`, `encrypted` cast, `$hidden`।
- `School.school_code` - ডিফল্ট `SCH-` + ৮টা বড় হাতের random অক্ষর (`generateCode()`), unique।

### স্কুল → Central (`VerifySchoolSignature` middleware)

Header: `X-School-Id` (school_code), `X-Timestamp`, `X-Signature` (raw body-র ওপর)।

1. `X-School-Id` দিয়ে **active** স্কুল খোঁজে
2. body-র signature যাচাই
3. JSON body-র `school_id` == header-এর school_code
4. যেকোনোটা ব্যর্থ → `401 {"message": "Unauthenticated school."}`
5. সফল → `$request->attributes->set('school', $school)`, controller সেখান থেকে নেয়

### Central → স্কুল (`app/Services/School/Push*`, `Pull*`)

সব request যায় `App\Services\School\SchoolClient` দিয়ে (`get()`, `post()`, পুরো তালিকার জন্য `postList()`) - নতুন কিছু পাঠাতেও এটাই ব্যবহার করুন। সব request-এ `X-Timestamp` ও `X-Signature`, `acceptJson()`, connect timeout ১০s, timeout ২০s, `->throw()`। URL = `rtrim(school.base_url, '/') . config path`।

| Service | Method + স্কুলের path | Signed payload | স্কুলের সফল উত্তর |
|---|---|---|---|
| `PullSchoolStudentReportService` | `GET /api/central/student-report` | `school_code` (body নেই) | `{school_id, total_students, total_teachers?, total_staff?, reported_at}` (teacher / staff পুরনো ভার্সনের স্কুলে আসে না) |
| `PushSchoolSmsRateService` | `POST /api/central/sms-rate` | JSON body `{rate_per_sms}` | `{rate_per_sms}` (numeric) |
| `PushSchoolSmsResponseCodesService` | `POST /api/central/sms-response-codes` | `{codes: SmsResponseCode::payload()}` | `{synced}` (int) |
| `PushSchoolSmsVendorsService` | `POST /api/central/sms-vendors` | `{vendors: SmsVendor::payloadFor($school)}` | `{synced}` (int) |
| `PushSchoolSmsCreditService` | `POST /api/central/sms-credit` | `{amount, reference, recharge_request_id, note}` | `{balance}` (numeric) |
| `PushSchoolFaqsService` | `POST /api/central/faqs` | `{faqs: SchoolFaq::payload()}` | `{synced}` (int) |

উত্তর প্রত্যাশিত shape-এর না হলে `RuntimeException('স্কুলের উত্তরটা প্রত্যাশিত মতো নয়।')`। `base_url` ফাঁকা হলে `RuntimeException('এই স্কুলের Base URL দেওয়া নেই।')`।

**Error বার্তা:** প্রতিটা service-এর static `describeFailure(Throwable)` admin-কে দেখানোর মতো বাংলা বার্তা দেয়, একটা আরেকটার ওপর chain করা:

```
PushSchoolSmsCreditService / ResponseCodes / Vendors / Faqs (422 নিজস্ব বার্তা; Faqs-এ 404-ও)
        └─► PushSchoolSmsRateService (403 = signature মেলেনি)
                └─► PullSchoolStudentReportService (ConnectionException, 401, অন্য status, default = message)
```

স্কুল pull-এ signature না মিললে **401**, push endpoint-এ **403** দেয় - তাই দুটো আলাদা বার্তা।

### স্কুলের `.env`

`School::envValues()` - `CENTRAL_URL` (`config('app.url')`), `CENTRAL_SCHOOL_ID`, `CENTRAL_SECRET`। স্কুলের পেজে copyable দেখায়।

## ০.১০ Queue, Scheduler ও Command

- **Scheduler-এ কিছু নেই** (`routes/console.php`-এ শুধু ডিফল্ট `inspire`)। README cron দিতে বলে, কিন্তু এখন দরকার নেই।
- **একটাই Job:** `PushSchoolFaqsToAllSchools` - `SchoolFaq` save / delete হলে dispatch হয়, সব active স্কুলে FAQ পাঠায় ([features/08-school-faq.md](features/08-school-faq.md#৮৫-push-auto-সব-স্কুলে-এক-স্কুলে))। `QUEUE_CONNECTION=database`, তাই সার্ভারে `queue:work` চালু রাখতে হবে (README-এর Supervisor অংশ); deploy.sh শেষে `queue:restart` চালায়।
- কোনো Notification / Mail নেই। বাকি সব HTTP call request-এর ভেতরেই synchronous চলে (Fetch All / সব স্কুলে পাঠান / Sync to schools লুপ করে)।
- Command: `php artisan schools:pull-student-reports` - সব active + base_url আছে এমন স্কুল থেকে pull; ব্যর্থ থাকলে exit code FAILURE। **Schedule করা নেই** - হাতে বা ভবিষ্যতে scheduler-এ।

## ০.১১ Localization

- `config('app.supported_locales')` = `['en' => 'English', 'bn' => 'বাংলা']`; `website_locale` = `bn`; `fallback_locale` = `en`।
- `SetLocale` middleware - session key `locale` থেকে, না থাকলে `website_locale`। শুধু supported locale হলে `app()->setLocale()`। `LocaleController` (`/language/{locale}`) session-এ রাখে, অজানা locale → 404, তারপর `back()`।
- Admin প্যানেল `APP_LOCALE` (`en`)-এ চলে; Filament-এর অনেক label / helper text হার্ডকোড বাংলা।
- **Translatable কলাম:** `HasTranslations` trait - `$translatable` attribute-গুলো JSON (`{"en": "...", "bn": "..."}`), `initializeHasTranslations()` array cast বসায়। `translate($attr, $locale = null)` → চাওয়া locale → fallback (`en`) → প্রথম non-empty মান।
- **Setting:** `Setting::translated($key, $locale)` একইভাবে।
- **UI string:** `lang/bn.json`; `HandleInertiaRequests::share()` বর্তমান locale-এর JSON `translations` prop হিসেবে পাঠায়; React-এ `resources/js/lib/i18n.ts`-এর `t()`। Validation বার্তা `lang/bn/validation.php`।
- **Filament ফর্ম:** `LocalizedFields::tabs(fn ($locale, $isRequired) => [...])` - প্রতিটা supported locale-এ একটা Tab, শুধু fallback locale-এ `required`। `LocalizedFields::column($attr, $label)` - fallback locale দেখায়, নিচে `bn`, সব locale-এ `->like` সার্চ। Repeater-এর ভেতরে (`features`, `faqs`, `pricingPlans`, `screenshots`) `title.en` / `title.bn` আলাদা ঘর।

## ০.১২ ফ্রন্টএন্ড (Inertia)

`HandleInertiaRequests::share()` প্রতিটা পেজে দেয়: `locale`, `locales` (website_locale আগে), `translations`, `site` (Setting থেকে name, tagline, email, phone, whatsapp, address, office_hours, map_embed_url, social), `navProducts` (active, ordered)। বিস্তারিত: [features/07-public-website.md](features/07-public-website.md)।

## ০.১৩ ফাইল আপলোড

সব `FileUpload` / `RichEditor` attachment `disk('public')`, `visibility('public')`:

| Directory | কী |
|---|---|
| `products/logos`, `products/covers`, `products/screenshots`, `products/attachments` | Product |
| `posts`, `posts/attachments` | Post |
| `team` | TeamMember |
| `testimonials` | Testimonial |

`ResolvesMediaUrls` concern Inertia resource-এ path → public URL বানায়। `storage:link` ও সঠিক `APP_URL` দরকার।

## ০.১৪ কোডিং নিয়ম

- Business logic `app/Services/`-এ; Filament action class-গুলো শুধু service ডেকে notification দেখায়।
- টাকার হিসাব সবসময় **পয়সায় (int)** - `SchoolInvoice::toPaisa()` / `fromPaisa()`।
- স্কুলের সাথে প্রতিটা নতুন endpoint: path `config/schools.php`-এ, signature `SchoolRequestSignature`-এ, admin বার্তা `describeFailure()` chain-এ।
- Seeder বারবার চালানো নিরাপদ ([০.২ক](#০২ক-production-deploy-deploysh))।
- Filament 5: authorization `get*AuthorizationResponse()` override; namespace নিয়ম `CLAUDE.md`-এ।

## ০.১৫ টেস্ট

`php artisan test --compact` - Feature ও Unit, Pest 4।

| ফাইল | কী যাচাই করে |
|---|---|
| `AdminPanelTest` | guest redirect, dashboard / settings / product / content পেজ render, মেসেজ খুললে read |
| `PublicPagesTest` | home, services (active + sort), product details, inactive → 404, team |
| `BlogTest` | শুধু published, category filter, post দেখা, draft / scheduled লুকানো |
| `ContactTest` | product preselect, মেসেজ সেভ, validation, বাংলা validation বার্তা |
| `LocalizationTest` | ভাষা বদল ও session, ডিফল্ট বাংলা, অজানা locale, অনুবাদ ও fallback |
| `ProductionDatabaseSeederTest` | প্রথম deploy-এ seed, পরের deploy-এ admin / product / post / setting / code overwrite না হওয়া |
| `SchoolStudentReportTest` | school code / secret, push / pull, মাসে এক রেকর্ড, signature, inactive, overdue, Fetch / Fetch All, env মান, secret regenerate, stats, চার্ট |
| `SchoolInvoiceTest` | মাসিক draft, duplicate / রিপোর্ট নেই / rate নেই, cancel-এ মাস মুক্ত, discount / VAT, নম্বর, item ছাড়া issue নয়, পেমেন্ট ও status, প্রিন্ট guest থেকে লুকানো |
| `CustomInvoiceTest` | স্কুল ছাড়া draft, client name / item বাধ্যতামূলক, দুই তালিকা আলাদা, একই নম্বর ধারা, payment / cancel, প্রিন্টের Back লিংক |
| `InvoiceSignatureTest` | সিগনেচার যোগ (private ছবি), একটাই default, দুই ফর্মে ও Generate monthly-তে বাছাই, ইনভয়েসে snapshot, প্রিন্ট, Site settings থেকে migration |
| `SchoolSmsRateTest` | rate push signature, save-এ push, অপরিবর্তিত হলে না, ব্যর্থতায় বার্তা, validation, resend বাটন |
| `SmsResponseCodeTest` | seed, account error flag, duplicate, push ও push-to-all, resend, 422 বার্তা |
| `SmsVendorTest` | encrypted key, per-school seal, push-to-all, resend, 422 বার্তা |
| `SmsRechargeRequestTest` | signed request সেভ, resend-এ duplicate নয়, signature / inactive / invalid, list ও badge, credit ও ব্যর্থতা |
| `SmsVendorAlertTest` | alert সেভ ও vendor link, repeat count, নতুন code / resolve-এর পর নতুন, signature, open filter ও resolve |
| `SchoolFaqTest` | seed একবারই, signed payload-এ শুধু active, save / delete-এ job queue, job-এ ব্যর্থ স্কুল skip, Sync to schools ও Send FAQ, ব্যর্থতার বার্তা |
| `Unit/AmountInWordsTest` | লাখ-কোটি পদ্ধতিতে কথায় টাকা |

## ০.১৬ জানা সমস্যা ও সতর্কতা

- **Timezone `UTC`।** `StoreSchoolStudentReportService` মাস ঠিক করে `config('app.timezone')`-এ, ইনভয়েসের `today()`, overdue, "Collected this month" সবই UTC-তে। স্কুল ১৫ তারিখে পাঠায় বলে মাসের সীমায় সমস্যা হয় না, কিন্তু বাংলাদেশ সময় রাত ১২টা থেকে সকাল ৬টার মধ্যে তারিখ এক দিন পিছিয়ে থাকে। `Asia/Dhaka`-তে নিলে আগের রেকর্ডের মাস যাচাই করতে হবে।
- **পাসওয়ার্ড বদলানোর UI নেই** (`->profile()` নেই)। deploy.sh ও README পাসওয়ার্ড বদলাতে বলে, কিন্তু কাজটা tinker দিয়ে করতে হয়।
- **`schools:pull-student-reports` schedule করা নেই।**
- স্কুলের সাথে সব HTTP call synchronous - স্কুল অনেক হলে **Fetch All** / **সব স্কুলে পাঠান** PHP timeout-এ পড়তে পারে (প্রতি স্কুলে সর্বোচ্চ ৩০s)।
- নতুন মেসেজ বা রিচার্জ request এলে কোনো মেইল / notification যায় না।
