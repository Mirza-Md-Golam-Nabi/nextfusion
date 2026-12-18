# ৮. School FAQ - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/08-school-faq.md](../../user-guide/features/08-school-faq.md)

স্কুলের দিকের কোড: school-management প্রজেক্টের `docs/documentation/developer/features/05-communication.md` (৫.৯ক FAQ - central sync)।

## সূচিপত্র

- [৮.১ কোড ফাইল](#৮১-কোড-ফাইল)
- [৮.২ Database টেবিল](#৮২-database-টেবিল)
- [৮.৩ ডিজাইনের মূল সিদ্ধান্ত](#৮৩-ডিজাইনের-মূল-সিদ্ধান্ত)
- [৮.৪ Admin UI](#৮৪-admin-ui)
- [৮.৫ Push (auto, সব স্কুলে, এক স্কুলে)](#৮৫-push-auto-সব-স্কুলে-এক-স্কুলে)
- [৮.৬ Seeder](#৮৬-seeder)
- [৮.৭ টেস্ট](#৮৭-টেস্ট)
- [৮.৮ জানা সমস্যা ও সতর্কতা](#৮৮-জানা-সমস্যা-ও-সতর্কতা)

---

## ৮.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resource | `app/Filament/Resources/SchoolFaqs/SchoolFaqResource.php`, `Pages/ManageSchoolFaqs.php` |
| Action | `app/Filament/Resources/Schools/Actions/PushFaqsAction.php` (EditSchool header) |
| Service | `app/Services/School/PushSchoolFaqsService.php` |
| Job | `app/Jobs/PushSchoolFaqsToAllSchools.php` |
| Model / Enum | `SchoolFaq`, `App\Enums\SchoolFaqAudience` |
| Factory / Seeder | `SchoolFaqFactory` (`forAdmins()`, `inactive()`), `SchoolFaqSeeder` |
| Config | `config/schools.php` → `faqs_path` (`/api/central/faqs`) |
| Test | `tests/Feature/SchoolFaqTest.php` |

## ৮.২ Database টেবিল

### `school_faqs`

| কলাম | ধরন | নোট |
|---|---|---|
| `category` | string | স্কুলে এই নামে group হয় |
| `question` | string | |
| `answer` | text | Markdown |
| `audience` | string | `SchoolFaqAudience`: `admin` / `teacher` |
| `sort_order` | unsignedInteger, default 0 | ছোট আগে |
| `is_active` | boolean, default true | false → payload-এ যায় না |

`SchoolFaqAudience`-এর মান স্কুলের `App\Enums\FaqAudience`-এর সাথে হুবহু মিলতে হবে - স্কুল অজানা মান পেলে পুরো তালিকা 422 দিয়ে ফেরত দেয়।

## ৮.৩ ডিজাইনের মূল সিদ্ধান্ত

- **Single source of truth:** FAQ শুধু এখানে লেখা হয়; স্কুল read-only কপি রাখে (`faqs.central_id` = এখানকার `id`)।
- **সব স্কুলে একই তালিকা** - per-school FAQ নেই, তাই payload-এ school নির্ভর কিছু নেই।
- **Exact copy:** প্রতিবার পুরো তালিকা যায়; স্কুল `central_id` দিয়ে `updateOrCreate` করে, তালিকায় নেই এমন রো মুছে দেয়। মোছা ও `is_active = false` তাই একইভাবে স্কুল থেকে সরে।
- **Audience-এর অর্থ স্কুলে:** `admin` → শুধু admin প্যানেল; `teacher` → admin ও teacher দুই প্যানেলে। স্কুলের admin / super-admin সব দেখেন, teacher-এর জন্য `view_faqs` permission লাগে।
- SMS vendor / response code-এর মতো নয়, এখানে **save-এ auto push** আছে (queued job), তাই queue worker চালু থাকা জরুরি।

## ৮.৪ Admin UI

**`SchoolFaqResource`** - group `Software`, label `School FAQ`, sort 6, icon `OutlinedQuestionMarkCircle`, slug `school-faqs`, একটা `ManageSchoolFaqs` পেজ (modal form, width 2xl)।

- **Form:** `category` (`datalist` = বিদ্যমান distinct category), `question` (max 255), `answer` (`MarkdownEditor`, max 65000, toolbar: bold, italic, link, bulletList, orderedList, undo, redo), `audience` (`ToggleButtons` inline, default teacher), `sort_order` (integer min 0, default `max + 1`), `is_active` (label "Show in schools")।
- **Table:** `defaultSort('sort_order')`, page 25 / 50 / all; কলাম `#`, question (description = answer-এর strip-tags ৯০ অক্ষর), category badge, audience badge (teacher = info), `is_active` icon ("In schools")। Filter: audience, category, `is_active` ternary। Record action: Edit, Delete (icon button)। Bulk: `DeleteBulkAction->after(dispatch job)` - bulk delete model event ফায়ার করে না বলে আলাদা dispatch।
- **`ManageSchoolFaqs`** header: `PushToAllSchoolsAction::make(what: 'FAQ', ..., retryLabel: 'Send FAQ')->label('Sync to schools')`, `CreateAction`। Subheading বাংলায় auto push-এর কথা বলে।

## ৮.৫ Push (auto, সব স্কুলে, এক স্কুলে)

**Payload:** `SchoolFaq::payload()` - শুধু `is_active`, `sort_order` তারপর `id` ক্রমে `{id, category, question, answer, audience (value), sort_order}`।

**`PushSchoolFaqsService::handle(School): int`** - `POST {base_url}/api/central/faqs`, signed body `{"faqs": [...]}` ([০.৯](../00-architecture.md#০৯-central--school-সংযোগ)); উত্তর `{synced}` int না হলে `RuntimeException`; `base_url` ফাঁকা → `RuntimeException`।

`describeFailure()`: 404 → স্কুলের সফটওয়্যার পুরনো (endpoint নেই); 422 → তালিকা গ্রহণ করেনি; বাকি → `PushSchoolSmsRateService::describeFailure()` chain।

**Auto push:** `SchoolFaq::booted()` - `saved` ও `deleted`-এ `PushSchoolFaqsToAllSchools::dispatch()`।

**`PushSchoolFaqsToAllSchools`** job:

- `ShouldQueue`, `ShouldBeUniqueUntilProcessing` - queue-তে একবারে একটাই থাকে; job চলার সময় তালিকা পড়ে, তাই পরপর কয়েকটা edit এক push-এ যায়।
- constructor-এ `afterCommit()` - transaction commit-এর পরেই dispatch।
- active ও `base_url` আছে এমন স্কুলে লুপ; ব্যর্থ হলে `Log::warning` (school_id ও exception সহ) দিয়ে পরের স্কুলে যায়। Admin UI-তে কোনো notification নেই।

**হাতে push:** তালিকার **Sync to schools** (synchronous, ব্যর্থ স্কুলের তালিকা দেখায়) ও স্কুলের পেজে `PushFaqsAction` (**Send FAQ**, `base_url` থাকলে দেখায়; সফল → "{name}: {n} টি FAQ সেট হয়েছে", ব্যর্থ → "{name}-এ FAQ পাঠানো যায়নি" + `describeFailure`)।

## ৮.৬ Seeder

`SchoolFaqSeeder` - `DatabaseSeeder`-এ `SmsResponseCodeSeeder`-এর পরে। `school_faqs`-এ কোনো রো থাকলে কিছুই করে না (production-এ প্রতিটা deploy-এ নিরাপদ)। প্রায় ২৫টা বাংলা Markdown প্রশ্ন-উত্তর, দুই audience-এরই।

`DatabaseSeeder` `WithoutModelEvents` ব্যবহার করে, তাই seed করা প্রশ্ন auto push হয় না - প্রথমবার **Sync to schools** লাগে।

## ৮.৭ টেস্ট

| ফাইল | কী |
|---|---|
| `SchoolFaqTest` | seed একবারই ও দুই audience; signed body-তে শুধু active FAQ; create / edit / delete-এ job queue; job active স্কুলে push করে ও ব্যর্থ স্কুল skip করে; **Sync to schools** বাটন ও label; স্কুলের পেজে **Send FAQ**; 404 / 422 / অন্যান্য ব্যর্থতার বার্তা (dataset) |

## ৮.৮ জানা সমস্যা ও সতর্কতা

- **Queue worker বন্ধ থাকলে** auto push হয় না, কোনো সতর্কবার্তাও দেখায় না। তখন **Sync to schools** চাপতে হয়।
- Auto push-এ ব্যর্থ স্কুল শুধু log-এ থাকে, admin জানতে পারেন না।
- নতুন স্কুল যোগ হলে FAQ নিজে থেকে যায় না - পরের FAQ বদল বা **Send FAQ** পর্যন্ত স্কুলের FAQ পাতা ফাঁকা।
- সব FAQ মুছে ফেললে পরের deploy-এ seeder নমুনা প্রশ্নগুলো আবার যোগ করে (টেবিল ফাঁকা দেখে)।
- Job-এর ভেতরে সব স্কুলে লুপ synchronous - স্কুল অনেক হলে একটা job দীর্ঘ সময় চলতে পারে।
