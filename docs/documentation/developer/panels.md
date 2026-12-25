# ৯. Admin প্যানেলের কাঠামো - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../user-guide/panels/admin-panel.md](../user-guide/panels/admin-panel.md)

## সূচিপত্র

- [৯.১ Panel provider](#৯১-panel-provider)
- [৯.২ Navigation ম্যাপ](#৯২-navigation-ম্যাপ)
- [৯.৩ Navigation badge](#৯৩-navigation-badge)
- [৯.৪ Widget](#৯৪-widget)
- [৯.৫ Resource-এর page ধরন](#৯৫-resource-এর-page-ধরন)
- [৯.৬ টেস্ট](#৯৬-টেস্ট)

---

## ৯.১ Panel provider

`app/Providers/Filament/AdminPanelProvider.php`:

| সেটিং | মান |
|---|---|
| id / path | `admin` / `/admin` (`->default()`) |
| Auth | `->login()` শুধু - profile, password reset, registration নেই |
| Brand | `NextFusion`, primary `Color::Indigo` |
| Navigation groups (ক্রমে) | `Software`, `Content`, `Inbox`, `Settings` |
| Extra navigation item | `View website` → `route('home')` নতুন ট্যাবে, `Heroicon::OutlinedGlobeAlt`, sort 100, group নেই |
| Authenticated route | `GET invoices/{invoice}/print` → `PrintSchoolInvoiceController`, নাম `filament.admin.school-invoices.print` |
| Discovery | `Filament/Resources`, `Filament/Pages`, `Filament/Widgets` |
| Pages | `Dashboard` |

## ৯.২ Navigation ম্যাপ

| Group | Label | Class | Sort | Slug |
|---|---|---|---|---|
| Software | Software | `ProductResource` | 1 | `products` |
| Software | School Management | `SchoolResource` | 2 | `school-management` |
| Software | School Invoices | `SchoolInvoiceResource` | 3 | `school-invoices` |
| Software | SMS Vendors | `SmsVendorResource` | 3 | `sms-vendors` |
| Software | SMS Response Codes | `SmsResponseCodeResource` | 3 | `sms-response-codes` |
| Software | Custom Invoices | `CustomInvoiceResource` | 4 | `custom-invoices` |
| Software | SMS Recharge Requests | `SmsRechargeRequestResource` | 4 | `sms-recharge-requests` |
| Software | SMS Vendor Alerts | `SmsVendorAlertResource` | 5 | `sms-vendor-alerts` |
| Software | School FAQ | `SchoolFaqResource` | 6 | `school-faqs` |
| Content | Blog & Updates | `PostResource` | 1 | `posts` |
| Content | Client reviews | `TestimonialResource` | 2 | `testimonials` |
| Content | Team | `TeamMemberResource` | 3 | `team-members` |
| Inbox | Messages | `ContactMessageResource` | - | `contact-messages` |
| Settings | Site settings | `Pages\Settings` | - | `settings` |
| Settings | Authorized signatures | `InvoiceSignatureResource` | 1 | `authorized-signatures` |

তিনটা resource-এর sort 3 - একই sort-এর মধ্যে ক্রম Filament-এর নিজের নিয়মে।

## ৯.৩ Navigation badge

| Resource | Query | রং | Tooltip |
|---|---|---|---|
| `SchoolInvoiceResource` | `static::getEloquentQuery()->overdue()->count()` (শুধু স্কুলের) | danger | Overdue invoices |
| `CustomInvoiceResource` | একই, `custom()` query-তে | danger | Overdue custom invoices |
| `SmsRechargeRequestResource` | `status = pending` count | warning | Pending recharge requests |
| `SmsVendorAlertResource` | `SmsVendorAlert::open()->count()` | danger | Open SMS vendor alerts |
| `ContactMessageResource` | `ContactMessage::unread()->count()` | danger | Unread messages |

০ হলে `null` - badge লুকানো।

## ৯.৪ Widget

| Widget | কোথায় | কী দেখায় |
|---|---|---|
| `Filament\Widgets\SiteOverview` (sort 1) | Dashboard | Software (active), Unread messages (+৭ দিনে কত, লিংক Messages), Blog posts (published), Client reviews (active + গড় rating) |
| `Filament\Widgets\SchoolStatsOverview` (`$isLazy = false`) | Dashboard ও `ListSchools` header | Active Schools, Total Students (প্রতিটা active স্কুলের `latestReport`-এর যোগফল), Overdue Schools (`isStale()`, লিংক `overdue` filter) |
| `SchoolInvoices\Widgets\InvoiceStatsOverview` (`$isLazy = false`) | `ListSchoolInvoices` header | Outstanding, Overdue (লিংক filter), Collected this month (`paid_on` এই মাস), Drafts (লিংক filter) - শুধু স্কুলের ইনভয়েস |
| `CustomInvoices\Widgets\CustomInvoiceStatsOverview` | `ListCustomInvoices` header | একই চারটা, শুধু কাস্টম ইনভয়েস |
| `Schools\Widgets\MonthlyStudentsChart` (`$isLazy = false`, bar, full width) | `EditSchool` footer | বছরের ১২ মাস; রিপোর্ট না থাকলে `null` (ফাঁকা), year filter |

Dashboard-এ `->widgets([])` খালি, তাই শুধু discover হওয়া দুটো widget দেখায় (Account / Filament info widget নেই)।

## ৯.৫ Resource-এর page ধরন

| Resource | Pages | নোট |
|---|---|---|
| Product, Post, TeamMember, Testimonial, SmsVendor | List / Create / Edit | |
| School | List / Create / Edit | Create-এর পর Edit-এ redirect (`$canCreateAnother = false`) |
| SchoolInvoice, CustomInvoice | List / Create / View / Edit | Create ও Edit-এর পর View-এ redirect; কাস্টমের page-গুলো স্কুলের page extend করে |
| ContactMessage | List / View | `canCreate()` false |
| SmsResponseCode, SmsRechargeRequest, SmsVendorAlert, SchoolFaq, InvoiceSignature | `Manage*` (একটা পেজ, modal form) | Recharge ও Alert-এ form নেই - শুধু table action |

## ৯.৬ টেস্ট

`AdminPanelTest` - guest → login redirect; dashboard, settings, product, content পেজ render; মেসেজ View-এ read হওয়া।
