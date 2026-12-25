# ৪. School Invoices - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/04-school-invoices.md](../../user-guide/features/04-school-invoices.md)

## সূচিপত্র

- [৪.১ কোড ফাইল](#৪১-কোড-ফাইল)
- [৪.২ Database টেবিল](#৪২-database-টেবিল)
- [৪.৩ টাকার হিসাব (পয়সায়)](#৪৩-টাকার-হিসাব-পয়সায়)
- [৪.৪ মাসিক ইনভয়েস তৈরি](#৪৪-মাসিক-ইনভয়েস-তৈরি)
- [৪.৫ ফর্ম (নিজে তৈরি)](#৪৫-ফর্ম-নিজে-তৈরি)
- [৪.৬ Issue, Payment, Cancel](#৪৬-issue-payment-cancel)
- [৪.৭ Authorization](#৪৭-authorization)
- [৪.৮ প্রিন্ট](#৪৮-প্রিন্ট)
- [৪.৯ Table ও widget](#৪৯-table-ও-widget)
- [৪.১০ টেস্ট](#৪১০-টেস্ট)
- [৪.১১ জানা সমস্যা ও সতর্কতা](#৪১১-জানা-সমস্যা-ও-সতর্কতা)
- [৪.১২ Custom Invoices](#৪১২-custom-invoices)
- [৪.১৩ Authorized signatures](#৪১৩-authorized-signatures)

---

## ৪.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resource | `app/Filament/Resources/SchoolInvoices/` - `SchoolInvoiceResource`, `Schemas/{SchoolInvoiceForm, SchoolInvoiceInfolist}`, `Tables/SchoolInvoicesTable`, `Pages/{List, Create, View, Edit}SchoolInvoice`, `RelationManagers/PaymentsRelationManager`, `Widgets/InvoiceStatsOverview` |
| Actions | `SchoolInvoices/Actions/{GenerateMonthlyInvoicesAction, IssueInvoiceAction, RecordPaymentAction, CancelInvoiceAction, PrintInvoiceAction}` |
| Services | `app/Services/Invoice/{CreateMonthlyInvoiceService, GenerateMonthlyInvoicesService, InvoiceIssuer, AmountInWords}` |
| Controller / View | `PrintSchoolInvoiceController`, `resources/views/invoices/school-invoice.blade.php` |
| Models | `SchoolInvoice`, `SchoolInvoiceItem`, `SchoolInvoicePayment` |
| Enums | `InvoiceStatus`, `InvoiceItemType`, `PaymentMethod` |
| Custom invoice resource | `app/Filament/Resources/CustomInvoices/` - `CustomInvoiceResource` (extends `SchoolInvoiceResource`), `Schemas/CustomInvoiceForm`, `Tables/CustomInvoicesTable`, `Pages/{List, Create, View, Edit}CustomInvoice`, `Widgets/CustomInvoiceStatsOverview` - [৪.১২](#৪১২-custom-invoices) |
| Signature resource | `app/Filament/Resources/InvoiceSignatures/` - `InvoiceSignatureResource`, `Pages/ManageInvoiceSignatures`; model `InvoiceSignature` - [৪.১৩](#৪১৩-authorized-signatures) |
| Test | `SchoolInvoiceTest`, `CustomInvoiceTest`, `InvoiceSignatureTest`, `Unit/AmountInWordsTest` |

## ৪.২ Database টেবিল

### `school_invoices`

| কলাম | নোট |
|---|---|
| `school_id` | nullable, **restrictOnDelete** - null = কাস্টম ইনভয়েস (migration `2026_12_18_122554_make_school_id_nullable_on_school_invoices_table`) |
| `invoice_number` | max 30, unique, nullable - draft-এ null |
| `status` | `draft`, `unpaid`, `partially_paid`, `paid`, `cancelled` |
| `billing_year`, `billing_month` | nullable - শুধু অন্য বিলের ইনভয়েসে null |
| `period_start`, `period_end` | date, nullable - কাস্টম ইনভয়েসের billing period (migration `2026_12_18_193014_add_billing_period_dates_to_school_invoices_table`) |
| `issue_date`, `due_date` | date |
| `bill_to_name`, `bill_to_contact_person`, `bill_to_phone`, `bill_to_email`, `bill_to_address` | তৈরির সময়ের snapshot |
| `subtotal`, `discount_amount`, `vat_percent`, `vat_amount`, `total`, `amount_paid` | decimal; `subtotal` / `vat_amount` / `total` / `amount_paid` সবসময় হিসাব করা |
| `notes` | ছাপা হয় |
| `invoice_signature_id` | nullable, `invoice_signatures`, nullOnDelete - বাছাই করা সিগনেচার |
| `signatory_name`, `signatory_designation`, `signature_image` | nullable - বাছাই করা সিগনেচারের snapshot, প্রিন্টে এগুলোই ব্যবহার হয় ([৪.১৩](#৪১৩-authorized-signatures)) |
| `issued_at`, `cancelled_at`, `cancellation_reason` | |

Index: `(status, due_date)`, `(school_id, billing_year, billing_month)` (unique নয়)।

`$fillable`-এ `status`, `invoice_number`, totals, `issued_at` **নেই** - এগুলো শুধু model method দিয়ে বদলায়।

### `school_invoice_items`

`school_invoice_id` (cascade), `type` (`InvoiceItemType`: `student_fee`, `teacher_fee`, `staff_fee`, `setup`, `sms`, `hosting`, `service`, `other`; প্রথম তিনটা `headcountFees()` - মাসিক মাথাপিছু লাইন), `description`, `quantity` (decimal 10,2), `unit`, `unit_price`, `amount` (= quantity × unit_price, হিসাব করা), `sort`।

### `school_invoice_payments`

`school_invoice_id` (cascade), `paid_on`, `amount`, `method` (`PaymentMethod`), `reference` (max 100), `note`, `received_by` (users, nullOnDelete)।

## ৪.৩ টাকার হিসাব (পয়সায়)

সব হিসাব int পয়সায় - `SchoolInvoice::toPaisa()` (`round(x * 100)`) ও `fromPaisa()` (`number_format(p/100, 2, '.', '')`)।

- `lineAmountPaisa($qty, $unitPrice)` = `round(qty * toPaisa(unitPrice))`
- `calculateTotals($subtotalPaisa, $discount, $vatPercent)`:
  - `vat = round(subtotal * max(0, vat%) / 100)`
  - `subtotal_with_vat = subtotal + vat`
  - `discount = clamp(toPaisa(discount), 0, subtotal_with_vat)`
  - `total = subtotal_with_vat - discount`
  - ফেরত: `subtotal`, `vat`, `subtotal_with_vat`, `discount`, `total`
- `subtotalWithVat()` - সেভ করা `subtotal + vat_amount` (infolist ও প্রিন্টে); `vat_label` accessor - `VAT (5%)`
- `period_label` accessor - `period_start` ও `period_end` থাকলে `d M Y - d M Y`, নইলে `billing_month`/`billing_year` থেকে `F Y`, নইলে null

ফর্মের live preview (`SchoolInvoiceForm::liveTotals()`) ও সেভ একই `calculateTotals()` ব্যবহার করে।

**Model event:**

| Model | Event | কাজ |
|---|---|---|
| `SchoolInvoice` | `saving` | `applyTotals()` - DB থেকে payments-এর যোগফল নিয়ে `amount_paid`; amounts (`applyAmounts()` - items-এর যোগফল থেকে subtotal / discount / VAT / total) শুধু নতুন বা DB-তে draft থাকা ইনভয়েসে (`wasDraftBeforeThisSave()`, issue-এর save-ও এর মধ্যে) - issued / cancelled ইনভয়েসের amounts আর বদলায় না, তাই হিসাবের নিয়ম বদলালেও পাঠানো ইনভয়েস একই থাকে; draft / cancelled না হলে status: paid ≥ total → Paid, paid > 0 → PartiallyPaid, নইলে Unpaid। নতুন (`! exists`) ইনভয়েসে `discount_amount` cap করা হয় না - তখনও items সেভ হয়নি (subtotal 0), cap করলে ফর্মের ছাড় মুছে যেত; items সেভ হলে `recalculate()`-এ cap হয় |
| `SchoolInvoiceItem` | `saving` | `amount` হিসাব |
| `SchoolInvoiceItem` | `saved`, `deleted` | `SchoolInvoice::recalculate($id)` |
| `SchoolInvoicePayment` | `saved`, `deleted` | `SchoolInvoice::recalculate($id)` |

`recalculate()` DB থেকে **নতুন copy** এনে save করে - পুরনো in-memory model-এ নতুন মান থাকলে dirty না হয়ে save কিছুই লিখত না।

## ৪.৪ মাসিক ইনভয়েস তৈরি

`CreateMonthlyInvoiceService::handle(School, $year, $month, ?int $signatureId = null)` - `RuntimeException` (বাংলা বার্তা) যখন:

- `rate_per_student` null
- `hasInvoiceFor()` - সেই মাসের **cancelled নয়** এমন ইনভয়েস আছে
- `reportFor($year, $month)` null

নইলে transaction-এ: invoice (`billToFor()`, `defaultDates()` = আজ ও আজ + `invoice_due_days` (ডিফল্ট `DEFAULT_DUE_DAYS = 10`), `defaultTerms()` = `vat_percent` (Setting `invoice_vat_percent`) ও `notes` (`invoice_default_notes`), `invoice_signature_id` = `$signatureId`) + `headcountFeeItems()`-এর লাইনগুলো।

**মাথাপিছু লাইন** (`headcountFeeItems($year, $month, $report, $rate)`):

| Type | qty | unit | কখন যোগ হয় |
|---|---|---|---|
| `StudentFee` | `total_students` | `student` | সবসময় |
| `TeacherFee` | `total_teachers` | `teacher` | count > 0 হলে |
| `StaffFee` | `total_staff` | `staff` | count > 0 হলে |

- তিনটাতেই unit_price = স্কুলের `rate_per_student` - teacher / staff-এর আলাদা rate নেই।
- Teacher / staff count null (পুরনো ভার্সনের স্কুল) বা 0 হলে লাইন বাদ - student-এর বিল আটকায় না; admin চাইলে পরে হাতে যোগ করবেন।
- description `School Management Software - monthly service fee for {students|teachers|staff} (F Y)` (কোডে em dash); `sort` 0 / 1 / 2।
- `headcountFeeItem($type, ...)` একটা লাইন বানায় (count null → quantity null); `reportedHeadcounts(?$report)` type value → count (null = জানা নেই) - ফর্মও এই দুটো ব্যবহার করে।

`GenerateMonthlyInvoicesService::handle($year, $month, ?int $signatureId = null)` - সব active স্কুলে লুপ, `['created' => int, 'skipped' => list<string>]`।

`GenerateMonthlyInvoicesAction` - `SchoolInvoiceForm::monthSelect()` / `yearSelect()` (ফর্মের সাথে একই; ডিফল্ট আগের মাস, বছর পরের বছর থেকে ৩ বছর আগে); `SchoolInvoiceForm::signatureField()` (ডিফল্ট `InvoiceSignature::defaultId()`) - সব draft-এ একই সিগনেচার; skipped বার্তা `Str::limit(600)`; skipped থাকলে persistent।

## ৪.৫ ফর্ম (নিজে তৈরি)

`SchoolInvoiceForm`:

- `school_id` live → `billToFor()` দিয়ে bill_to ঘর `$set`, তারপর `syncHeadcountFeeItems()`
- `billing_month` / `billing_year` - `requiredWith` একে অপরের; live → `syncHeadcountFeeItems()`
- `syncHeadcountFeeItems()` - স্কুল + মাস + বছর থাকলে Student / Teacher / Staff fee লাইন বসায়:
  - রিপোর্ট নেই → warning, তিনটা লাইনই quantity null
  - রিপোর্ট আছে কিন্তু teacher বা staff null → warning "...-এর teacher/staff সংখ্যা পাঠায়নি", সেই লাইন quantity null (admin সংখ্যা লেখেন বা লাইন মোছেন; null থাকলে quantity required-এ সেভ আটকায়)
  - teacher / staff 0 → সেই লাইন বাদ
  - rate না থাকলে warning ও unit_price 0
  - আগের তিন ধরনের লাইন (`isHeadcountFee()`) সরিয়ে, খালি লাইন বাদ দিয়ে, নতুন লাইনগুলো সবার আগে (`Str::uuid()` key); সংখ্যা ও দাম admin বদলাতে পারেন
- `items` Repeater `->relationship()`, `orderColumn('sort')`, `minItems(1)`; `type` বদলালে `unit = defaultUnit()` (enum instance বা string দুটোই সামলায়)
- `due_date` `afterOrEqual('issue_date')`
- `signatureField()` - `invoice_signature_id` Select, দুই ফর্মে ও `GenerateMonthlyInvoicesAction`-এ ([৪.১৩](#৪১৩-authorized-signatures))
- `billingPeriodFields()` (শুধু `CustomInvoiceForm`) - `period_start` / `period_end`, `requiredWith` একে অপরের, `period_end` `afterOrEqual('period_start')`
- Summary-তে ঘরের ক্রম: `vat_percent`, `discount_amount`; preview Subtotal, VAT, Subtotal + VAT, Discount, Total payable
- `CreateSchoolInvoice::fillForm()` - `vat_percent` ও `notes` `CreateMonthlyInvoiceService::defaultTerms()` থেকে; create ও edit-এর পর View-এ redirect

## ৪.৬ Issue, Payment, Cancel

| Method / Action | শর্ত | কাজ |
|---|---|---|
| `SchoolInvoice::issue()` / `IssueInvoiceAction` | শুধু draft, কমপক্ষে একটা item (নইলে `LogicException`) | transaction-এ `nextNumber(issue_date)`, status Unpaid, `issued_at` |
| `RecordPaymentAction` | `acceptsPayments()` (Unpaid / PartiallyPaid) | amount 0.01 থেকে `balanceDue()`; `paid_on` ≤ আজ; method ডিফল্ট bKash; `received_by = auth()->id()`; তারপর `PAYMENTS_CHANGED_EVENT` dispatch |
| `PaymentsRelationManager` delete | যেকোনো সময় | recalculate, event dispatch |
| `SchoolInvoice::cancel($reason)` / `CancelInvoiceAction` | draft নয়, আগে cancelled নয়, **কোনো payment নেই** | status Cancelled, `cancelled_at`, reason; নম্বর থাকে; মাস আবার মুক্ত |

`ViewSchoolInvoice` ও `PaymentsRelationManager` দুটোই `#[On('invoice-payments-changed')]` শোনে - একই পেজের summary ও table রিফ্রেশ।

### ইনভয়েস নম্বর

`nextNumber(Carbon $issueDate)`: prefix = Setting `invoice_number_prefix` বা `NF`; series `{prefix}-{year}-`; সেই series-এর সর্বোচ্চ নম্বর `lockForUpdate()` দিয়ে পড়ে +১, ৪ ঘরে pad। Draft-এর display: `DRAFT-{id:04}` (`display_number` accessor)।

## ৪.৭ Authorization

`SchoolInvoiceResource`:

- `getEditAuthorizationResponse()` - draft না হলে `Response::deny('Issued invoices cannot be edited. Cancel it and create a new one.')`
- `getDeleteAuthorizationResponse()` - draft না হলে deny

ফলে Edit / Delete action issued ইনভয়েসে লুকানো ও URL-এ গেলেও 403।

## ৪.৮ প্রিন্ট

`PrintInvoiceAction::url()` → `Filament::getPanel('admin')->route('school-invoices.print', ...)` (panel auth middleware - guest যেতে পারে না)।

`PrintSchoolInvoiceController` - items ও payments load, `InvoiceIssuer::fromSettings()`, `AmountInWords::taka($invoice->total)`।

- `InvoiceIssuer` - name (`invoice_company_name` → `site_name` → `app.name`), address (`invoice_company_address` → `Setting::translated('address', 'en')`), phone / email (contact), website (`APP_URL` host), BIN, payment instructions। প্রিন্টের সময় পড়া হয়, তাই পুরনো ইনভয়েসেও নতুন তথ্য দেখায়।
- সিগনেচার - `InvoiceIssuer` থেকে নয়, ইনভয়েসের নিজের snapshot থেকে ([৪.১৩](#৪১৩-authorized-signatures))।
- `AmountInWords::taka()` - পয়সায় রূপান্তর, Crore / Lakh / Thousand / Hundred, `... Taka [and ... Paisa] Only`।
- Blade: Draft → `DRAFT` watermark; stamp Paid / Cancelled / Overdue; totals-এর ক্রম Subtotal → VAT → Subtotal + VAT (VAT ও discount দুটোই > 0 হলে) → Discount → Total; discount / VAT / paid row শুধু > 0; payment history; `window.print()` বাটন।

## ৪.৯ Table ও widget

- `SchoolInvoicesTable::configure($table, bool $forSchools = true)` - default sort `issue_date desc, id desc`; `display_number` সার্চ / sort `invoice_number`-এ; `balance_due` state (cancelled → 0); filters status (multiple), school, overdue। `$forSchools = false` (কাস্টম) হলে `bill_to_name`-এর label Client, Month কলাম ও school filter লুকানো।
- `InvoiceStatsOverview` - `invoices()` (ডিফল্ট `forSchools()`) ও `resource()` override করা যায়; collected-এ শুধু সেই ইনভয়েসগুলোর payment (`whereIn('school_invoice_id', ...)`)। `selectRaw('COALESCE(SUM(total - amount_paid), 0) as due, COUNT(*) as invoices')` outstanding ও overdue-তে; collected = এই মাসের `paid_on`; drafts count; Overdue ও Drafts stat-এ filter-সহ URL।
- Badge: `static::getEloquentQuery()->overdue()` (outstanding ও `due_date < today`) - তাই প্রতিটা মেনু নিজের ইনভয়েস গোনে।

## ৪.১০ টেস্ট

`SchoolInvoiceTest` - রিপোর্ট × rate থেকে draft; teacher / staff আলাদা লাইনে student rate-এ; 0 বা null teacher / staff লাইন বাদ; ফর্মে তিন লাইন বসা ও admin-এর বদলানো সংখ্যা সেভ; teacher / staff সংখ্যা না থাকলে ফাঁকা quantity ও warning; দ্বিতীয়বার / রিপোর্ট নেই / rate নেই বাতিল; cancel-এ মাস মুক্ত; অন্য বিল, subtotal-এ VAT তারপর subtotal + VAT থেকে discount, discount cap; issued ইনভয়েস আবার সেভ (payment) হলে amounts বদলায় না; issue-তেই নম্বর ও ক্রম; item ছাড়া issue নয়; আংশিক / পূর্ণ পেমেন্ট ও পেমেন্ট মুছলে ফিরে যাওয়া; প্রিন্ট guest থেকে লুকানো। `CustomInvoiceTest` - স্কুল ও মাস ছাড়া billing period-সহ draft (discount-সহ), period-এর দুই তারিখ বাধ্যতামূলক ও শেষ ≥ শুরু, প্রিন্টে Subtotal → VAT → Subtotal + VAT → Discount → Total ক্রম, client name ও item বাধ্যতামূলক, মাথাপিছু type নেই, দুই তালিকা আলাদা ও অন্য resource-এর URL-এ 404, একই নম্বর ধারা, issue-এর পর edit 403, payment ও cancel, প্রিন্টে client, billing period ও Back লিংক। `InvoiceSignatureTest` - private disk-এ ছবিসহ যোগ, ভুল ধরনের ফাইল বাতিল, একটাই default ও inactive default নয়, তালিকার টগলে default / active বদল, নতুন ইনভয়েসে default বাছাই ও অন্যটা বেছে সেভ ও প্রিন্ট, inactive / মোছা সিগনেচার না দেখানো, Generate monthly-তে সব draft-এ, সিগনেচার বদলালে বা মুছলেও ইনভয়েস একই, draft সেভ করলে হালনাগাদ, সিগনেচার বা ফাইল না থাকলে ফাঁকা দাগ, Site settings থেকে migration। `Unit/AmountInWordsTest` - লাখ-কোটি।

## ৪.১১ জানা সমস্যা ও সতর্কতা

- **নিজে তৈরি (`CreateSchoolInvoice`) একই স্কুল-মাসের duplicate আটকায় না** - শুধু `CreateMonthlyInvoiceService` `hasInvoiceFor()` দেখে। DB-তে unique নেই।
- Overpayment নেওয়ার উপায় নেই (`maxValue(balanceDue)`), credit / advance-এর ধারণা নেই।
- SMS recharge Credit করলে কোনো invoice item তৈরি হয় না - আলাদা ব্যবস্থা।
- Payment যেকোনো অবস্থায় (Paid-ও) মোছা যায়; কোনো audit log নেই।
- `InvoiceIssuer` প্রিন্টের সময় Setting পড়ে - পুরনো ইনভয়েসের কোম্পানি তথ্য snapshot নয়।
- স্কুলের রেকর্ডে `restrictOnDelete` - ইনভয়েস থাকলে স্কুল মোছা যায় না ([৩.৯](03-schools.md#৩৯-জানা-সমস্যা-ও-সতর্কতা))।

## ৪.১২ Custom Invoices

স্কুল নয় এমন ক্লায়েন্টের ইনভয়েস = `school_invoices`-এর যে সারির `school_id` **null**। আলাদা টেবিল বা model নেই - items, payments, totals, `issue()`, `cancel()`, `nextNumber()` (একই `NF-{year}-` ধারা), প্রিন্ট সব একই।

| অংশ | কাজ |
|---|---|
| `SchoolInvoice::scopeForSchools()` / `scopeCustom()` | `whereNotNull` / `whereNull('school_id')` |
| `SchoolInvoice::isCustom()` | `school_id === null` |
| `SchoolInvoiceResource::getEloquentQuery()` | `forSchools()` - কাস্টম ইনভয়েসের view / edit URL এখানে 404 |
| `CustomInvoiceResource` | `SchoolInvoiceResource`-কে extend করে - infolist, `PaymentsRelationManager`, edit / delete authorization, badge উত্তরাধিকার; `getEloquentQuery()` = `SchoolInvoice::query()->custom()`; slug `custom-invoices`, label Custom Invoices, sort 4, icon `OutlinedDocumentText` |
| `CustomInvoiceForm` | `SchoolInvoiceForm`-এর public helper দিয়ে: `dateFields()`, `billingPeriodFields()`, `billToSection()` (label Client name), `itemsSection()` (type options `InvoiceItemType::otherBillOptions()` - মাথাপিছু তিনটা বাদ), `notesAndSummary()`। `school_id` ফর্মে নেই, তাই null সেভ হয় |
| Pages | `CreateCustomInvoice` / `ViewCustomInvoice` / `EditCustomInvoice` স্কুলের page-গুলো extend করে শুধু `$resource` বদলায় (Setting-এর VAT ও notes, header actions একই); `ListCustomInvoices`-এ Generate monthly নেই |
| `CustomInvoiceStatsOverview` | `InvoiceStatsOverview`-এর `invoices()` = `custom()`, `resource()` = `CustomInvoiceResource` |
| `SchoolInvoiceInfolist` | `isCustom()` হলে label Client, `period_label`-এর label Billing period (স্কুলে Billing month); Summary-তে Subtotal, VAT, Subtotal + VAT, Discount, Total payable |
| `CancelInvoiceAction` | কাস্টম ইনভয়েসে modal বার্তায় "এই মাসের" অংশ নেই |
| প্রিন্ট | একই route `school-invoices.print`; `PrintSchoolInvoiceController` `backUrl` পাঠায় - `isCustom()` অনুযায়ী `CustomInvoiceResource` বা `SchoolInvoiceResource`-এর view |
| Factory | `SchoolInvoiceFactory::custom()` - `school_id`, `billing_year`, `billing_month` null; `issued()` state item ছাড়া ব্যর্থ হয়, তাই টেস্টে আগে item যোগ করে `issue()` |

## ৪.১৩ Authorized signatures

ইনভয়েসে সই করতে পারেন এমন ব্যক্তিদের তালিকা; প্রতিটা ইনভয়েসে (স্কুল ও কাস্টম) এর একটা বাছাই হয়।

`invoice_signatures`: `name`, `designation` (nullable), `image` (nullable, path), `is_default`, `is_active`, timestamps, `deleted_at` (soft delete)।

| অংশ | কাজ |
|---|---|
| `InvoiceSignatureResource` | group Settings, label Authorized signatures, slug `authorized-signatures`, sort 1, একটা `ManageInvoiceSignatures` পেজ (modal form); তালিকায় `is_default` ও `is_active` `ToggleColumn` (inactive হলে `is_default` টগল disabled) |
| ছবি | `IMAGE_DISK = local` (private), ফোল্ডার `invoice-signatures`; PNG / JPG / WebP, max 2 MB। Public disk-এ নয়, কারণ লিংক পেলে যে কেউ সিগনেচার কপি করতে পারত |
| `InvoiceSignature::booted()` | inactive হলে `is_default = false`; একটা default হলে বাকিগুলোর default বাদ |
| `defaultId()` | active default-এর id বা null |
| `options(?int $currentId)` | active সিগনেচার + ইনভয়েসে আগে থেকে থাকা সিগনেচার (inactive বা মোছা হলেও) |
| `SchoolInvoice` `saving` | `invoice_signature_id` dirty হলে `copySignature()` - নাম, পদবি ও ছবির path ইনভয়েসে কপি |
| `EditSchoolInvoice::beforeSave()` | draft সেভ করলে `copySignature()` আবার চলে - পরে আপলোড করা ছবি draft-এ আসে |
| `SchoolInvoice::signatureImageDataUri()` | private ছবি base64 data URI হিসেবে প্রিন্ট পেজে; ছবি বা ফাইল না থাকলে null (ফাঁকা দাগ) |
| প্রিন্ট | `signatory_name` ও `signatory_designation`; পদবি না থাকলে `Authorized Signatory` |
| Factory | `InvoiceSignatureFactory` - `default()`, `inactive()` |

**Migration:** `2026_12_25_060001_create_invoice_signatures_table` ও `2026_12_25_060002_add_signature_to_school_invoices_table`। দ্বিতীয়টা Site settings-এর পুরনো `invoice_signatory_name` / `invoice_signatory_title` থেকে একটা default সিগনেচার (ছবি ছাড়া) বানায়, আগের সব ইনভয়েসে নাম ও পদবি কপি করে, তারপর key দুটো মোছে।

**মনে রাখুন:** সিগনেচারের ছবি বদলালে বা সিগনেচার মুছলেও আগের ছবির ফাইল disk-এ থেকে যায় - পুরনো ইনভয়েসের snapshot সেই path ব্যবহার করে। তাই `storage/app/private/invoice-signatures` পরিষ্কার করবেন না, এবং backup-এ রাখুন।
