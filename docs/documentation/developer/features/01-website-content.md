# ১. Website Content - Developer Reference

ব্যবহারকারী নির্দেশিকা: [../../user-guide/features/01-website-content.md](../../user-guide/features/01-website-content.md)

## সূচিপত্র

- [১.১ কোড ফাইল](#১১-কোড-ফাইল)
- [১.২ Database টেবিল](#১২-database-টেবিল)
- [১.৩ Scope ও helper](#১৩-scope-ও-helper)
- [১.৪ Filament ফর্মের নিয়ম](#১৪-filament-ফর্মের-নিয়ম)
- [১.৫ Table](#১৫-table)
- [১.৬ ফ্রন্টএন্ডে কোথায় যায়](#১৬-ফ্রন্টএন্ডে-কোথায়-যায়)
- [১.৭ Seeder](#১৭-seeder)
- [১.৮ টেস্ট](#১৮-টেস্ট)
- [১.৯ জানা সমস্যা ও সতর্কতা](#১৯-জানা-সমস্যা-ও-সতর্কতা)

---

## ১.১ কোড ফাইল

| অংশ | ফাইল |
|---|---|
| Resources | `app/Filament/Resources/{Products, Posts, TeamMembers, Testimonials}/` - প্রতিটায় `Schemas/*Form`, `Tables/*Table`, `Pages/` |
| Support | `app/Filament/Support/LocalizedFields.php` |
| Models | `Product`, `ProductFeature`, `ProductScreenshot`, `PricingPlan`, `ProductFaq`, `Post`, `TeamMember`, `Testimonial`, `Concerns/HasTranslations` |
| Enums | `ProductStatus` (live / upcoming), `BillingCycle` (monthly / yearly / one_time), `PostCategory` (news / update / release / tutorial) |
| Seeders | `ProductSeeder`, `SiteContentSeeder` |
| Factories | প্রতিটা model-এর factory |

## ১.২ Database টেবিল

JSON কলাম = translatable (`{"en": "...", "bn": "..."}`)।

| টেবিল | কলাম | সম্পর্ক |
|---|---|---|
| `products` | `name`*, `slug` (unique), `tagline`*, `short_description`*, `description`*, `icon` (emoji), `logo`, `cover_image`, `status`, `demo_url`, `demo_credentials` (JSON list `{role, username, password}`), `demo_reset_minutes` (ডিফল্ট ৩০, nullable), `is_featured`, `is_active`, `sort_order` | hasMany features, screenshots, pricingPlans, faqs (সব `orderBy sort_order`), testimonials, posts, contactMessages |
| `product_features` | `product_id` (cascade), `icon`, `title`*, `description`*, `sort_order` | |
| `product_screenshots` | `product_id` (cascade), `image`, `caption`*, `sort_order` | |
| `pricing_plans` | `product_id` (cascade), `name`*, `price` (decimal 12,2, nullable), `billing_cycle`, `features`* (প্রতি locale-এ list), `is_popular`, `sort_order` | |
| `product_faqs` | `product_id` (cascade), `question`*, `answer`*, `sort_order` | |
| `posts` | `product_id` (nullOnDelete), `title`*, `slug` (unique), `category`, `excerpt`*, `content`* (HTML), `cover_image`, `published_at` (index, nullable) | belongsTo product |
| `team_members` | `name`*, `designation`*, `bio`*, `photo`, `email`, `facebook_url`, `linkedin_url`, `github_url`, `is_active`, `sort_order` | |
| `testimonials` | `product_id` (nullOnDelete), `client_name`*, `client_designation`*, `organization`*, `photo`, `content`*, `rating` (১-৫, ডিফল্ট ৫), `is_active`, `sort_order` | belongsTo product |

`*` = translatable।

## ১.৩ Scope ও helper

| Model | Scope / method |
|---|---|
| `Product` | `active()`, `ordered()` (sort_order, id), route key `slug` |
| `Post` | `published()` (`published_at` not null ও `<= now()`), `isPublished()`, route key `slug` |
| `TeamMember`, `Testimonial` | `active()`, `ordered()` |
| সব translatable model | `translate($attribute, $locale = null)` |

Scope-গুলো `#[Scope]` attribute দিয়ে protected method (Laravel 12+ ধরন)।

## ১.৪ Filament ফর্মের নিয়ম

- **Translatable ঘর:** `LocalizedFields::tabs()` - প্রতিটা locale-এ Tab; `required` শুধু fallback (`en`)। Repeater-এর ভেতরে `title.en` / `title.bn` সরাসরি।
- **Slug auto-fill:** Product `name.en` ও Post `title.en` `live(onBlur)` - শুধু `create` operation-এ `Str::slug()` দিয়ে `slug` সেট করে; edit-এ slug বদলায় না।
- **Slug validation:** `required`, `alphaDash`, `unique(ignoreRecord)`।
- **ProductForm** - `Tabs` (`persistTabInQueryString`): General, Media, Features, Pricing, FAQ, Live demo। Repeater-গুলো `->relationship()`, `->orderColumn('sort_order')`, `->defaultItems(0)`। `demo_credentials` relationship ছাড়া Repeater (JSON কলামে)।
- **Pricing:** `price` খালি → ফ্রন্টএন্ডে "Contact us", `0` → "Free"। `features.en` / `features.bn` - `TagsInput`।
- **PostForm** - `published_at` ডিফল্ট `now()`; খালি = draft, ভবিষ্যৎ = scheduled। `RichEditor` attachment `posts/attachments`।
- **Record title:** Product / Post / TeamMember / Testimonial-এ `getRecordTitle()` override করে `translate(..., 'en')`।

## ১.৫ Table

| Table | বিশেষ |
|---|---|
| `ProductsTable` | `reorderable('sort_order')`; logo না থাকলে `icon` emoji দিয়ে inline SVG `defaultImageUrl`; `is_active` `ToggleColumn`; View action → `route('products.show')` (inactive হলেও দেখায় - সেখানে 404) |
| `PostsTable` | Status badge state: Draft / Scheduled d M Y / d M Y; filter `drafts`; View action শুধু `isPublished()` |
| `TeamMembersTable`, `TestimonialsTable` | `reorderable('sort_order')`, `is_active` `ToggleColumn` |

`LocalizedFields::column()` - fallback locale দেখায়, `description`-এ `bn`, সব locale-এ JSON path `like` সার্চ (`name->en`, `name->bn`)।

## ১.৬ ফ্রন্টএন্ডে কোথায় যায়

| Controller | Query |
|---|---|
| `HomeController` | products: `active()->where('is_featured', true)->ordered()`; testimonials: `active()->ordered()->limit(6)`; posts: `published()->latest('published_at')->limit(3)`; team: `active()->ordered()->limit(4)` |
| `ProductController@index` | `active()->ordered()` |
| `ProductController@show` | `abort_unless($product->is_active, 404)`; features, screenshots, pricingPlans, faqs; product-এর active testimonials; product-এর published posts (৩); অন্য active products (৩) |
| `PostController@index` | `published()`, `?category=` (`PostCategory::tryFrom`), `paginate(9)->withQueryString()` |
| `PostController@show` | `abort_unless($post->isPublished(), 404)`; related = অন্য published (৩) |
| `TeamController` | `active()->ordered()` |
| `HandleInertiaRequests` | `navProducts` = `active()->ordered()` |

Resource: `ProductCardResource`, `ProductResource`, `PostResource` (`withContent()` শুধু show-এ), `TeamMemberResource`, `TestimonialResource` - সবাই বর্তমান locale-এ `translate()` ও `ResolvesMediaUrls`।

## ১.৭ Seeder

- `ProductSeeder` - production-এ কোনো product থাকলে পুরো skip। নইলে slug দিয়ে `updateOrCreate`, তারপর features / plans / faqs আগেরগুলো মুছে নতুন করে তৈরি (screenshots-এ হাত দেয় না)। তাই non-production-এ `db:seed` চালালে প্যানেলে বদলানো features / plans / faqs হারায়।
- `SiteContentSeeder` - team ও testimonials শুধু টেবিল খালি হলে; posts slug দিয়ে `updateOrCreate`, production-এ কোনো post থাকলে skip।

## ১.৮ টেস্ট

`PublicPagesTest`, `BlogTest`, `LocalizationTest`, `AdminPanelTest`, `ProductionDatabaseSeederTest`।

## ১.৯ জানা সমস্যা ও সতর্কতা

- Product মুছলে features / screenshots / plans / faqs DB cascade-এ মোছে, কিন্তু **আপলোড করা ছবির ফাইল ডিস্কে থেকে যায়** (কোনো cleanup নেই)। একইভাবে ছবি বদলালে পুরনো ফাইল থাকে।
- `demo_credentials`-এর password plain JSON-এ রাখা ও পাবলিক পেজে দেখানো হয় - ইচ্ছাকৃত, শুধু ডেমোর জন্য।
- `ProductsTable`-এর View action inactive product-এও দেখায়, ক্লিক করলে 404।
