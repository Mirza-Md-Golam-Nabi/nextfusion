# NextFusion - Developer Reference

This folder is the technical companion to [`../user-guide/`](../user-guide/README.md). The user guide is written for NextFusion's admins and is meant to be exported as PDF. This part is for developers: architecture, code locations, database tables, the central ↔ school API, business rules and gotchas.

Written in Bengali, with code identifiers in English.

NextFusion দুটো জিনিস একসাথে:

1. **কোম্পানির পাবলিক ওয়েবসাইট** - Inertia + React, কনটেন্ট Filament থেকে
2. **Central app** - স্কুল ম্যানেজমেন্ট সফটওয়্যারের প্রতিটা installation (আলাদা সার্ভার, আলাদা DB) এর সাথে HMAC-signed HTTP দিয়ে কথা বলে: student count, মাসিক ইনভয়েস, SMS rate / vendor / response code / credit, FAQ, recharge request ও vendor alert

স্কুলের দিকের কোড আলাদা প্রজেক্টে (`school-management`)। সেখানকার `docs/documentation/developer/features/06-sms.md`-এর **Central API** অংশ এই প্রজেক্টের [০.৯](00-architecture.md#০৯-central--school-সংযোগ) অংশের অন্য পিঠ।

---

## সূচিপত্র

| ক্রম | বিষয় | ফাইল |
|---|---|---|
| ০ | আর্কিটেকচার, সেটআপ, deploy, রাউট, Central ↔ School API, localization, টেস্ট | [00-architecture.md](00-architecture.md) |
| ১ | Website Content (Product, Post, Team, Testimonial) | [features/01-website-content.md](features/01-website-content.md) |
| ২ | Contact Messages | [features/02-contact-messages.md](features/02-contact-messages.md) |
| ৩ | Schools ও Student Report (push / pull) | [features/03-schools.md](features/03-schools.md) |
| ৪ | School Invoices, Custom Invoices ও Payment | [features/04-school-invoices.md](features/04-school-invoices.md) |
| ৫ | SMS (rate, vendor, response code, recharge, alert) | [features/05-sms.md](features/05-sms.md) |
| ৬ | Site Settings (`settings` টেবিল) | [features/06-settings.md](features/06-settings.md) |
| ৭ | Public Website (Inertia React) | [features/07-public-website.md](features/07-public-website.md) |
| ৮ | School FAQ (সব স্কুলে push, queued job) | [features/08-school-faq.md](features/08-school-faq.md) |
| ৯ | Admin প্যানেলের কাঠামো (navigation, widget, badge) | [panels.md](panels.md) |

## প্রতিটা ফিচার ফাইলের কাঠামো

1. সংশ্লিষ্ট কোড ফাইল (Resource, Page, Action, Service, Model, Controller, Request, Test)
2. Database টেবিল ও সম্পর্ক
3. Authorization
4. Business rule ও হিসাবের নিয়ম
5. API / স্বয়ংক্রিয় কাজ
6. টেস্ট
7. জানা সমস্যা ও সতর্কতা

## ডকুমেন্টেশন আপডেটের নিয়ম

কোডে আচরণ বদলালে একই কাজের মধ্যে `user-guide/` ও `developer/`-এর সংশ্লিষ্ট ফাইল আপডেট করতে হবে। নিয়মের বিস্তারিত প্রজেক্টের `CLAUDE.md`-এ আছে।
