<laravel-boost-guidelines>
=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.3. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev` or `composer run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.
- Activate the `deploying-to-cloud` skill whenever deploying to Laravel Cloud, configuring Cloud environments or resources, using the Cloud CLI, or troubleshooting Cloud deployments.

=== inertia-laravel/core rules ===

# Inertia

- Inertia creates fully client-side rendered SPAs without modern SPA complexity, leveraging existing server-side patterns.
- Components live in `resources/js/Pages` (unless specified in `vite.config.js`). Use `Inertia::render()` for server-side routing instead of Blade views.
- ALWAYS use `search-docs` tool for version-specific Inertia documentation and updated code examples.
- IMPORTANT: Activate `inertia-react-development` when working with Inertia client-side patterns.

# Inertia v3

- Use all Inertia features from v1, v2, and v3. Check the documentation before making changes to ensure the correct approach.
- New v3 features: standalone HTTP requests (`useHttp` hook), optimistic updates with automatic rollback, layout props (`useLayoutProps` hook), instant visits, simplified SSR via `@inertiajs/vite` plugin, custom exception handling for error pages.
- Carried over from v2: deferred props, infinite scroll, merging props, polling, prefetching, once props, flash data.
- When using deferred props, add an empty state with a pulsing or animated skeleton.
- Axios has been removed. Use the built-in XHR client with interceptors, or install Axios separately if needed.
- `Inertia::lazy()` / `LazyProp` has been removed. Use `Inertia::optional()` instead.
- Prop types (`Inertia::optional()`, `Inertia::defer()`, `Inertia::merge()`) work inside nested arrays with dot-notation paths.
- SSR works automatically in Vite dev mode with `@inertiajs/vite` - no separate Node.js server needed during development.
- Event renames: `invalid` is now `httpException`, `exception` is now `networkError`.
- `router.cancel()` replaced by `router.cancelAll()`.
- The `future` configuration namespace has been removed - all v2 future options are now always enabled.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

=== inertia-react/core rules ===

# Inertia + React

- IMPORTANT: Activate `inertia-react-development` when working with Inertia React client-side patterns.

</laravel-boost-guidelines>

<nextfusion-guidelines>
# NextFusion - Claude Guidelines

## Project Overview

NextFusion দুটো কাজ করে: (১) কোম্পানির পাবলিক ওয়েবসাইট (Inertia + React, কনটেন্ট Filament `/admin` থেকে), (২) স্কুল ম্যানেজমেন্ট সফটওয়্যারের সব installation-এর Central app - HMAC-signed HTTP দিয়ে student count, মাসিক ইনভয়েস, SMS rate / vendor / response code / credit, recharge request ও vendor alert। স্কুলের দিকের কোড আলাদা প্রজেক্টে (`school-management`)।

বিস্তারিত: `docs/documentation/developer/README.md`।

---

## DRY - কোড ডুপ্লিকেট করা যাবে না (বাধ্যতামূলক)

**কোড কখনোই রিপিট বা ডুপ্লিকেট করা যাবে না। সবসময় DRY (Don't Repeat Yourself) প্যাটার্নে কোড লিখতে হবে।**

- নতুন কোড লেখার আগে `grep` করে দেখো একই কাজের method, Service, component বা helper আগে থেকেই আছে কিনা - থাকলে সেটাই ব্যবহার করো।
- একই logic একাধিক জায়গায় লাগলে কপি না করে এক জায়গায় রেখে (method, Service, trait, component, constant) সব জায়গা থেকে সেটা ব্যবহার করো।

---

## Documentation আপডেট (বাধ্যতামূলক)

`docs/documentation/`-এ দুই ধরনের ডকুমেন্টেশন আছে - `user-guide/` (বাংলায়, NextFusion-এর admin-দের জন্য) এবং `developer/` (কোড, টেবিল, API, service, test-এর রেফারেন্স)। **কোডে আচরণ বদলায় এমন যেকোনো পরিবর্তনের পর, user না বললেও, একই কাজের মধ্যেই সংশ্লিষ্ট ডকুমেন্টেশন আপডেট করো** - কাজ শেষ বলার আগে, এবং commit করলে কোডের সাথে একই commit-এ।

- **কখন আপডেট করবে:** নতুন feature, page, menu, action, field, setting বা resource; ব্যবহারকারী যা দেখে বা করে তার পরিবর্তন (লেবেল, ধাপ, নিয়ম, validation, ইনভয়েসের প্রিন্ট layout, ওয়েবসাইটের পেজ); নতুন / বদলানো টেবিল-কলাম, Service, route, API endpoint (স্কুল ↔ central), command, scheduled job; নতুন test ফাইল (developer doc-এর টেস্ট তালিকায়); কোনো "জানা সমস্যা" ঠিক হলে।
- **কখন লাগবে না:** শুধু refactor, performance fix, test ঠিক করা বা formatting - যেখানে আচরণ বা নাম বদলায় না।
- **কোন ফাইল:** feature অনুযায়ী `user-guide/features/NN-*.md` ও `developer/features/NN-*.md` (একই নম্বর): `01-website-content` (Product, Post, Team, Testimonial), `02-contact-messages`, `03-schools` (School, student report push / pull), `04-school-invoices`, `05-sms` (rate, vendor, response code, recharge, alert), `06-settings`, `07-public-website` (Inertia React পেজ, ভাষা)। Login, auth, deploy, env, route, API signature, localization → `developer/00-architecture.md` ও `user-guide/00-getting-started.md`। Navigation, badge, widget, dashboard → `developer/panels.md` ও `user-guide/panels/admin-panel.md`। একটা পরিবর্তন একাধিক ফাইলে থাকলে সবগুলোতেই।
- **স্কুল ↔ central API বদলালে** school-management প্রজেক্টের `docs/documentation/developer/features/06-sms.md`-এর Central API অংশও মিলিয়ে দেখো (user-কে জানাও যদি সেটা এই কাজের বাইরে থাকে)।
- **কীভাবে:** আগে `grep` করে বিদ্যমান লেখা খুঁজে বের করো - পুরনো/ভুল লাইন সংশোধন করো, ডুপ্লিকেট নতুন অংশ নয়। ফাইলের বিদ্যমান ধাঁচ মেনে চলো (বাংলা লেখা, সেকশন নম্বর, `**মনে রাখুন:**`, সূচিপত্রে লিংক)। নতুন সেকশন মাঝে ঢোকাতে হলে পুরো নম্বর বদলে না দিয়ে `৩.৬ক`-এর মতো নম্বর দাও। Em dash (—) নয়, সাধারণ হাইফেন (-) ব্যবহার করো।
- **User guide-এ** শুধু ব্যবহারকারী যা দেখে: মেনু, বাটনের হুবহু লেবেল, ধাপ, নিয়ম, সতর্কবার্তা। কোডের নাম নয়। **Developer doc-এ** class, টেবিল-কলাম, route, config, test-এর নাম।
- **PDF:** `user-guide/` বদলালে `python docs/documentation/build-user-guide-pdf.py` চালিয়ে `docs/documentation/pdf/admin-guide.pdf` আবার তৈরি করো (লাগে: `pip install markdown pypdf reportlab` ও Edge/Chrome)। চালানো না গেলে user-কে জানাও যে PDF পুরনো রয়ে গেছে।
- কাজ শেষের reply-তে এক লাইনে জানাও কোন ডক ফাইল আপডেট হয়েছে (অথবা কেন দরকার হয়নি)।

</nextfusion-guidelines>
