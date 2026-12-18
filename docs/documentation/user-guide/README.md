# NextFusion - ব্যবহারকারী নির্দেশিকা

এই নির্দেশিকায় NextFusion-এর অ্যাডমিন প্যানেলের প্রতিটা ফিচার কীভাবে ব্যবহার করতে হয়, তা ধাপে ধাপে লেখা আছে। NextFusion-এর দুটো অংশ আছে:

- **পাবলিক ওয়েবসাইট** - কোম্পানির সফটওয়্যার, প্রাইসিং, ব্লগ, টিম ও যোগাযোগের পেজ। সবাই দেখতে পারে।
- **অ্যাডমিন প্যানেল** (`/admin`) - ওয়েবসাইটের লেখা ও ছবি বদলানো, সব স্কুলের হিসাব রাখা (student / teacher / staff সংখ্যা, মাসিক ইনভয়েস, পেমেন্ট), এবং স্কুলগুলোর SMS নিয়ন্ত্রণ।

এই নির্দেশিকা NextFusion-এর নিজস্ব অ্যাডমিনদের জন্য, স্কুলের জন্য নয়। স্কুলের নিজের সফটওয়্যারের নির্দেশিকা স্কুল ম্যানেজমেন্ট প্রজেক্টে আলাদা আছে।

---

## সূচিপত্র

### প্রথম অংশ - শুরু করা

| ক্রম | বিষয় | ফাইল |
|---|---|---|
| ০ | সিস্টেম পরিচিতি, লগইন, পাসওয়ার্ড, স্ক্রিনের অংশ | [00-getting-started.md](00-getting-started.md) |

### দ্বিতীয় অংশ - প্যানেল

| ক্রম | প্যানেল | কার জন্য | ফাইল |
|---|---|---|---|
| ক | অ্যাডমিন প্যানেল | NextFusion-এর অ্যাডমিন | [panels/admin-panel.md](panels/admin-panel.md) |

### তৃতীয় অংশ - ফিচার অনুযায়ী বিস্তারিত নির্দেশিকা

| ক্রম | ফিচার | মূল কাজ | ফাইল |
|---|---|---|---|
| ১ | Website Content | সফটওয়্যার, প্রাইসিং, FAQ, ডেমো, ব্লগ, টিম, ক্লায়েন্ট রিভিউ | [features/01-website-content.md](features/01-website-content.md) |
| ২ | Contact Messages | ওয়েবসাইটের যোগাযোগ ফর্মে আসা মেসেজ | [features/02-contact-messages.md](features/02-contact-messages.md) |
| ৩ | School Management | স্কুল যোগ করা, সংযোগের তথ্য, student / teacher / staff সংখ্যার রিপোর্ট | [features/03-schools.md](features/03-schools.md) |
| ৪ | School Invoices | মাসিক ইনভয়েস, অন্য বিল, পেমেন্ট, প্রিন্ট, যেকোনো ক্লায়েন্টের Custom Invoice | [features/04-school-invoices.md](features/04-school-invoices.md) |
| ৫ | SMS | প্রতি SMS চার্জ, SMS Vendor, Response Code, রিচার্জ, Vendor Alert | [features/05-sms.md](features/05-sms.md) |
| ৬ | Site Settings | যোগাযোগের তথ্য, সোশ্যাল লিংক, ইনভয়েসের তথ্য | [features/06-settings.md](features/06-settings.md) |
| ৭ | Public Website | ওয়েবসাইটের পেজ, ভাষা, যোগাযোগ ফর্ম, লাইভ ডেমো | [features/07-public-website.md](features/07-public-website.md) |
| ৮ | School FAQ | স্কুলের সফটওয়্যারে দেখানো প্রশ্ন-উত্তর, সব স্কুলে পাঠানো | [features/08-school-faq.md](features/08-school-faq.md) |

---

## এই নির্দেশিকা কীভাবে পড়বেন

- **নতুন অ্যাডমিন:** প্রথমে [00-getting-started.md](00-getting-started.md), তারপর [অ্যাডমিন প্যানেল](panels/admin-panel.md) পড়ুন।
- **ওয়েবসাইটের লেখা বদলাবেন:** [Website Content](features/01-website-content.md) ও [Site Settings](features/06-settings.md)।
- **নতুন স্কুল চালু করবেন:** [School Management](features/03-schools.md), তারপর [SMS](features/05-sms.md)।
- **মাসের বিল করবেন:** [School Invoices](features/04-school-invoices.md)।
- **স্কুল ছাড়া অন্য ক্লায়েন্টকে বিল দেবেন:** [Custom Invoices](features/04-school-invoices.md#৪১৩-custom-invoices---যেকোনো-ক্লায়েন্টের-ইনভয়েস)।
- **স্কুলের FAQ লিখবেন:** [School FAQ](features/08-school-faq.md)।

## নির্দেশিকায় ব্যবহৃত চিহ্ন

| চিহ্ন | অর্থ |
|---|---|
| **মেনু:** | বাম পাশের মেনুতে কোথায় ক্লিক করতে হবে |
| **বাটন** | স্ক্রিনে যে বাটনে ক্লিক করতে হবে, সেটি মোটা অক্ষরে লেখা |
| **সতর্কতা:** | ভুল করলে সমস্যা হতে পারে, এমন বিষয় |
| **টিপস:** | কাজ সহজ করার পরামর্শ |
| **মনে রাখুন:** | গুরুত্বপূর্ণ নিয়ম |
| `[স্ক্রিনশট: ...]` | এখানে স্ক্রিনের ছবি বসানো হবে |

## মেনু ও বাটনের নাম সম্পর্কে

অ্যাডমিন প্যানেলের মেনু ও বাটনের নাম স্ক্রিনে বেশিরভাগ ইংরেজিতে দেখায়, কিছু বাংলায়। এই নির্দেশিকায় মেনু ও বাটনের নাম স্ক্রিনে যেভাবে লেখা থাকে ঠিক সেভাবেই দেওয়া হয়েছে, যাতে খুঁজে পেতে সুবিধা হয়। যেমন - **মেনু: Software → School Invoices**।

## PDF তৈরি করা

পুরো নির্দেশিকা একটা PDF হিসেবে বানাতে প্রজেক্টের মূল ফোল্ডার থেকে চালান:

```bash
pip install markdown pypdf reportlab
python docs/documentation/build-user-guide-pdf.py
```

PDF তৈরি হবে `docs/documentation/pdf/admin-guide.pdf`-এ। Microsoft Edge বা Google Chrome ইনস্টল থাকতে হবে।
