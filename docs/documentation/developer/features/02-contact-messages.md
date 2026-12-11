# ২. Contact Messages - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/02-contact-messages.md](../../user-guide/features/02-contact-messages.md)

## সূচিপত্র

- [২.১ কোড ফাইল](#২১-কোড-ফাইল)
- [২.২ Database টেবিল](#২২-database-টেবিল)
- [২.৩ ওয়েবসাইট থেকে সেভ](#২৩-ওয়েবসাইট-থেকে-সেভ)
- [২.৪ Admin প্যানেল](#২৪-admin-প্যানেল)
- [২.৫ টেস্ট](#২৫-টেস্ট)
- [২.৬ জানা সমস্যা ও সতর্কতা](#২৬-জানা-সমস্যা-ও-সতর্কতা)

---

## ২.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resource | `app/Filament/Resources/ContactMessages/` - `ContactMessageResource`, `Pages/{ListContactMessages, ViewContactMessage}`, `Schemas/ContactMessageInfolist`, `Tables/ContactMessagesTable` |
| Controller | `app/Http/Controllers/ContactController.php` (`show`, `store`) |
| Request | `app/Http/Requests/StoreContactMessageRequest.php` |
| Model | `ContactMessage` |
| ফ্রন্টএন্ড | `resources/js/pages/contact.tsx` |
| Test | `ContactTest`, `AdminPanelTest` |

## ২.২ Database টেবিল

`contact_messages`: `product_id` (nullOnDelete), `name`, `email`, `phone`, `subject`, `message` (text), `read_at` (null = না-পড়া), timestamps।

`ContactMessage`: `unread()` scope, `markAsRead()` (শুধু `read_at` null হলে আপডেট), `product()` belongsTo।

## ২.৩ ওয়েবসাইট থেকে সেভ

- `GET /contact?product=slug` → `selectedProduct` prop দিয়ে ফর্মে preselect।
- `POST /contact` - `throttle:5,1`।
- Validation (`StoreContactMessageRequest`): `name` required max 255; `email` required email; `phone` nullable max 30; `product` nullable, `exists:products,slug` যেখানে `is_active = true`; `subject` nullable max 255; `message` required min 10 max 5000। `attributes()` - `__()` দিয়ে অনূদিত ঘরের নাম, তাই বাংলা ওয়েবসাইটে বাংলা বার্তা।
- `product` slug → `product_id`।
- সফল হলে `Inertia::flash('success', __('Thank you! ...'))` ও `to_route('contact')`।

কোনো মেইল / notification পাঠানো হয় না।

## ২.৪ Admin প্যানেল

- `canCreate()` → `false`; pages শুধু index ও view।
- `ViewContactMessage::mount()` → `markAsRead()`।
- Header action **Reply by email** - `mailto:` লিংক, subject `Re: {subject}` (subject না থাকলে `Re: Your message to NextFusion`)।
- Table: না-পড়া সারিতে `recordClasses('font-semibold')`; `read_at` IconColumn (envelope / envelope-open); `TernaryFilter read_at` (nullable) ও product filter; row action **Mark unread** (`read_at = null`); bulk **Mark as read** (`each->markAsRead()`) ও delete।
- Infolist: message `nl2br(e())` → HTML; product নাম `translate('name', 'en')`।
- Navigation badge: unread count।

## ২.৫ টেস্ট

| টেস্ট | কী |
|---|---|
| `ContactTest` | preselect, product-সহ সেভ, validation, বাংলা validation বার্তা |
| `AdminPanelTest` | মেসেজ খুললে read হওয়া |

## ২.৬ জানা সমস্যা ও সতর্কতা

- নতুন মেসেজের কোনো notification নেই - admin-কে নিজে প্যানেল দেখতে হয়।
- স্প্যাম সুরক্ষা শুধু rate limit (প্রতি IP মিনিটে ৫); captcha / honeypot নেই।
