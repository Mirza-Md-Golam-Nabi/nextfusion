# ৭. Public Website - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/07-public-website.md](../../user-guide/features/07-public-website.md)

## সূচিপত্র

- [৭.১ কোড ফাইল](#৭১-কোড-ফাইল)
- [৭.২ Shared props](#৭২-shared-props)
- [৭.৩ পেজ ও prop](#৭৩-পেজ-ও-prop)
- [৭.৪ Localization (ফ্রন্টএন্ড)](#৭৪-localization-ফ্রন্টএন্ড)
- [৭.৫ বিশেষ আচরণ](#৭৫-বিশেষ-আচরণ)
- [৭.৬ Build](#৭৬-build)
- [৭.৭ টেস্ট](#৭৭-টেস্ট)
- [৭.৮ জানা সমস্যা ও সতর্কতা](#৭৮-জানা-সমস্যা-ও-সতর্কতা)

---

## ৭.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Root view | `resources/views/app.blade.php` |
| Entry | `resources/js/app.tsx` |
| Layout | `resources/js/layouts/main-layout.tsx` (header, services dropdown, language switcher, footer, WhatsApp বাটন) |
| Pages | `resources/js/pages/{home, team, contact}.tsx`, `pages/products/{index, show}.tsx`, `pages/posts/{index, show}.tsx` |
| Components | `call-to-action`, `demo-panel`, `faq-list`, `icons`, `language-switcher`, `page-header`, `post-card`, `pricing-card`, `product-card`, `product-icon`, `section-heading`, `seo-head`, `team-card`, `testimonial-card` |
| Lib | `resources/js/lib/i18n.ts` (`useTrans()` hook - `t()`, `formatNumber`, `formatDate`; bn-এ `bn-BD` সংখ্যা), `lib/utils.ts` (`cn`) |
| Types | `resources/js/types/{index.ts, global.d.ts}` |
| Controllers | `HomeController`, `ProductController`, `PostController`, `TeamController`, `ContactController`, `LocaleController` |
| Resources | `app/Http/Resources/*` |
| Middleware | `SetLocale`, `HandleInertiaRequests` |
| Translations | `lang/bn.json`, `lang/bn/validation.php`, `lang/bn/pagination.php` |
| Tests | `PublicPagesTest`, `BlogTest`, `ContactTest`, `LocalizationTest` |

## ৭.২ Shared props

`HandleInertiaRequests::share()` (root view `app`):

| Prop | মান |
|---|---|
| `locale` | `app()->getLocale()` |
| `locales` | `[{code, label}]`, `website_locale` আগে |
| `translations` | `lang/{locale}.json` (lazy closure) |
| `site` | `name`, `tagline`, `email`, `phone`, `whatsapp`, `address`, `office_hours`, `map_embed_url`, `social` (খালি বাদ) |
| `navProducts` | active, ordered products: `slug`, `name`, `icon`, `tagline` (অনূদিত) |

Flash: `Inertia::flash('success', ...)` (contact)।

## ৭.৩ পেজ ও prop

| Inertia page | Controller | Props |
|---|---|---|
| `home` | `HomeController` | `products` (featured), `testimonials` (৬), `posts` (৩), `team` (৪) |
| `products/index` | `ProductController@index` | `products` |
| `products/show` | `ProductController@show` | `product` (features, screenshots, pricingPlans, faqs, demo), `testimonials`, `posts` (৩), `otherProducts` (৩) |
| `posts/index` | `PostController@index` | `posts` (paginated ৯, `through(PostResource)`), `categories`, `activeCategory` |
| `posts/show` | `PostController@show` | `post` (`withContent()`), `relatedPosts` (৩) |
| `team` | `TeamController` | `members` |
| `contact` | `ContactController@show` | `selectedProduct` (`?product=`) |

Query-র বিস্তারিত: [০১-website-content ১.৬](01-website-content.md#১৬-ফ্রন্টএন্ডে-কোথায়-যায়)।

## ৭.৪ Localization (ফ্রন্টএন্ড)

- Model-এর অনূদিত মান API Resource-এ `translate()` দিয়ে সার্ভারেই বর্তমান locale-এ।
- স্থায়ী UI string - `t('English key')` → `translations[key]` (bn.json), না পেলে key নিজেই (ইংরেজি)। `:placeholder` প্রতিস্থাপন সমর্থিত।
- নতুন UI string যোগ করলে `lang/bn.json`-এ বাংলা যোগ করতে হবে।
- `language-switcher` → `GET /language/{code}` (Inertia নয়, সাধারণ লিংক)।

## ৭.৫ বিশেষ আচরণ

- **Pricing card:** `price === null` → "Contact us", `0` → "Free", নইলে `৳price` + cycle (`/month`, `/year`, `one-time`); `is_popular` → "Most popular" ও আলাদা স্টাইল; বাটন **Get started** → `/contact?product=slug`।
- **Demo panel:** reset countdown = `intervalMs - (Date.now() % intervalMs)` - epoch-aligned, অর্থাৎ ডেমো সার্ভারের cron `*/N * * * *` হতে হবে (UTC epoch অনুযায়ী, তাই N ৬০-এর ভাজক হলে ঘণ্টার কাঁটার সাথে মেলে)। `demo_reset_minutes` null হলে countdown নেই।
- **Product card:** `status === 'upcoming'` → "Coming soon" ব্যাজ।
- **SEO:** `seo-head` - title, `description` (১৬০ অক্ষরে কাটা), `og:*`। Home-এ description = tagline।
- **WhatsApp:** `site.whatsapp` থাকলে ভাসমান `https://wa.me/{number}`।

## ৭.৬ Build

```bash
npm run dev     # Vite dev server
npm run build   # public/build
```

`public/build` Git-এ নেই - deploy-এ build হয় বা আপলোড করতে হয় ([০.২ক](../00-architecture.md#০২ক-production-deploy-deploysh))।

ফ্রন্টএন্ড পরিবর্তন UI-তে না দেখালে `npm run build` / `npm run dev` / `composer run dev` চালাতে হবে।

## ৭.৭ টেস্ট

| ফাইল | কী |
|---|---|
| `PublicPagesTest` | home-এ featured product / testimonial / team; services active ও sort; product details; inactive → 404; team |
| `BlogTest` | শুধু published; category filter; post দেখা; draft / scheduled লুকানো |
| `ContactTest` | preselect; সেভ; validation; বাংলা বার্তা |
| `LocalizationTest` | ভাষা বদল ও session; ডিফল্ট বাংলা; English; অজানা locale; অনূদিত কনটেন্ট ও UI string; বাংলা না থাকলে English |

## ৭.৮ জানা সমস্যা ও সতর্কতা

- SSR নেই - পেজ client-side render; SEO meta Inertia `Head` দিয়ে।
- sitemap নেই (`public/robots.txt` Laravel-এর ডিফল্ট)।
- "Why NextFusion" অংশ ও "Every demo resets automatically every 30 minutes" লেখা `home.tsx`-এ হার্ডকোড - প্রোডাক্টের আসল `demo_reset_minutes`-এর সাথে মেলে না থাকতে পারে।
