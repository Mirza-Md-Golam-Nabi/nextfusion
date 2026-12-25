# ৬. Site Settings - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/06-settings.md](../../user-guide/features/06-settings.md)

## সূচিপত্র

- [৬.১ কোড ফাইল](#৬১-কোড-ফাইল)
- [৬.২ Database টেবিল](#৬২-database-টেবিল)
- [৬.৩ `Setting` model](#৬৩-setting-model)
- [৬.৪ Key-এর তালিকা](#৬৪-key-এর-তালিকা)
- [৬.৫ পেজ](#৬৫-পেজ)
- [৬.৬ Seeder](#৬৬-seeder)
- [৬.৭ জানা সমস্যা ও সতর্কতা](#৬৭-জানা-সমস্যা-ও-সতর্কতা)

---

## ৬.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Page | `app/Filament/Pages/Settings.php` (slug `settings`, group Settings, label "Site settings") |
| Model | `app/Models/Setting.php` |
| ব্যবহার | `HandleInertiaRequests` (`site` prop), `InvoiceIssuer`, `SchoolInvoice::nextNumber()`, `CreateMonthlyInvoiceService`, `CreateSchoolInvoice` |
| Seeder | `SiteContentSeeder::seedSettings()` |

## ৬.২ Database টেবিল

`settings`: `key` (unique), `value` (JSON, `json` cast), timestamps। Translatable মান `{"en": "...", "bn": "..."}` হিসেবে।

## ৬.৩ `Setting` model

| Method | কাজ |
|---|---|
| `allAsArray()` | সব key → value, `Cache::rememberForever('site-settings')` |
| `get($key, $default)` | cache থেকে |
| `translated($key, $locale = null)` | array হলে locale → `fallback_locale`; string হলে যেমন আছে |
| `setMany(array)` | প্রতিটা key `updateOrCreate`, তারপর cache forget |

`saved` / `deleted` event-এও cache forget।

## ৬.৪ Key-এর তালিকা

`Settings::KEYS` (পেজ থেকে বদলানো যায়):

| Key | ধরন | কোথায় ব্যবহার |
|---|---|---|
| `site_tagline` | translatable | `site.tagline` - home hero, SEO description, footer |
| `contact_email`, `contact_phone` | string | `site`, `InvoiceIssuer` |
| `whatsapp_number` | string (+ ছাড়া) | `site.whatsapp` - `wa.me/` লিংক |
| `address` | translatable | `site.address`; `InvoiceIssuer` fallback (`en`) |
| `office_hours` | translatable | contact পেজ |
| `facebook_url`, `youtube_url`, `linkedin_url` | url | `site.social` (খালি বাদ) |
| `map_embed_url` | url | contact পেজের iframe |
| `invoice_company_name` | string | `InvoiceIssuer` (fallback `site_name` → `app.name`) |
| `invoice_company_address` | text | `InvoiceIssuer` |
| `invoice_bin` | string | `InvoiceIssuer` |
| `invoice_number_prefix` | `/^[A-Za-z0-9]+$/` max 10 | `SchoolInvoice::nextNumber()` (ডিফল্ট `NF`) |
| `invoice_due_days` | int 0-120 | `CreateMonthlyInvoiceService::defaultDates()` (ডিফল্ট ১০) |
| `invoice_vat_percent` | 0-100 | মাসিক ও নতুন ইনভয়েসের `vat_percent` |
| `invoice_payment_instructions` | text | `InvoiceIssuer` |
| `invoice_default_notes` | text | মাসিক ও নতুন ইনভয়েসের `notes` |

পেজে নেই কিন্তু ব্যবহার হয়: `site_name` (seeder `NextFusion` বসায়; `site.name` ও `InvoiceIssuer`)।

## ৬.৫ পেজ

- `mount()` - `KEYS` থেকে `Setting::get()` দিয়ে fill
- Translatable ঘর: প্রতিটা `supported_locales`-এর জন্য `TextInput "{key}.{locale}"` এক Grid-এ
- `content()` - `Form` + `EmbeddedSchema('form')`, footer-এ **Save settings** (`keyBindings(['mod+s'])`)
- `save()` - `Setting::setMany($this->form->getState())`

## ৬.৬ Seeder

`SiteContentSeeder::seedSettings()` - production-এ শুধু যেসব key DB-তে নেই সেগুলো (`array_diff_key`); বাইরে সব overwrite। টেস্ট: `ProductionDatabaseSeederTest` ("keeps edited settings ... but adds missing ones")।

## ৬.৭ জানা সমস্যা ও সতর্কতা

- Cache `rememberForever` - DB-তে সরাসরি (tinker / SQL) বদলালে `php artisan cache:clear` বা `Cache::forget('site-settings')` লাগবে।
- `site_name` প্যানেল থেকে বদলানো যায় না।
- ইনভয়েসের স্বাক্ষরকারী Setting নয় - আলাদা `invoice_signatures` টেবিল ([৪.১৩](04-school-invoices.md#৪১৩-authorized-signatures))।
- ইনভয়েসের কোম্পানি তথ্য প্রিন্টের সময় পড়া হয় - বদলালে পুরনো ইনভয়েসের প্রিন্টও বদলায়।
