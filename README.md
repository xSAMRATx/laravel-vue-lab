# Laravel Vue Lab

Learn **Vue 3 inside a Laravel project**, the setup where Vue lives in `resources/js` and Vite builds it, one small level at a time.

- **100 levels** in 12 modules, from "what is `{{ }}`" to testing a full feature.
- **Popular packages are levels too.** Each one says what problem it solves, how to install it, and shows a small working demo.
- Every level has a **live demo** and a **"How this works"** box. The box lists the files the level runs through, in order, with real `file:line` links: a normal **click** opens that exact line in VS Code. (Ctrl+click is only for `file:line` text in the VS Code terminal; in the browser it just opens a background tab. Firefox may ask "Open Visual Studio Code?" the first time. If you Ctrl+click or middle-click anyway, the lab opens the link for you and shows a one-time tip.) You also get the demo's full source and a small **"Try it"** challenge.
- **Mark done** saves your progress in the database. The bar at the top has one cell per level.

**All 100 levels are built 🎉** (modules 1–12, including 27 package levels). Level 100 is a final project: a worked deal-wishlist feature, plus a checklist to build your own variant end to end.

- **Light / Dark / System** switch in the header (saved in your browser, no white flash on reload). The whole lab is styled with a small Tailwind v4 design system; see [Design system](#design-system-tailwind-v4) below.
- **Old Vue vs new Vue:** [docs/VUE-OLD-VS-NEW.md](docs/VUE-OLD-VS-NEW.md) compares the Options API, Vuex and Vue 2 / Nuxt 2 with today's `<script setup>`, Pinia and Vite, using the same example both ways. Level 44 shows it live.

Stack: Laravel 12 (PHP 8.2+), SQLite, Sanctum (SPA cookie login), spatie/laravel-permission, Intervention Image, spatie/laravel-medialibrary, spatie/laravel-activitylog, Laravel Reverb + Echo, maatwebsite/excel, laravel-dompdf, Laravel Pulse (optional, off on SQLite), Vue 3.5 with `<script setup>`, Vue Router 5, Pinia 4 (setup stores), axios, vue-chartjs + chart.js, vue-i18n, Tailwind CSS 4.3 and Vite 8. Tested with PHPUnit + Pest, Larastan, Vitest + Vue Test Utils and Playwright, with a ready-to-copy GitHub Actions workflow (see CI note below). No starter kit, no Inertia.

---

## Setup

You need PHP 8.2+, Composer, Node 20.19+ (22 or 24 recommended) and Git.

### Windows (Git Bash)

```bash
cd /d/SAMRAT/PROJECTS
git clone https://github.com/xSAMRATx/laravel-vue-lab.git
cd laravel-vue-lab
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm install
```

### Linux

```bash
cd ~/www
git clone https://github.com/xSAMRATx/laravel-vue-lab.git
cd laravel-vue-lab
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
npm install
```

### Run it (two terminals)

```bash
php artisan serve
npm run dev
```

Then open **http://localhost:8000**.

Or one command: `composer run dev` starts the Laravel server, a queue worker and Vite together (works on Windows too).

Deleted all the sample deals? Run `php artisan migrate:fresh --seed` to get them back. This also resets your level progress.

### Login levels (module 6): demo users

`php artisan migrate --seed` already makes them. On an older copy of the lab, run this once instead (it keeps your progress):

```bash
php artisan db:seed --class=AuthLabSeeder
```

| Email | Password | Role | May do |
|---|---|---|---|
| `admin@lab.test` | `password` | admin | everything: create, edit/delete any deal, see the user list |
| `editor@lab.test` | `password` | editor | create deals, edit/delete only their own |
| `viewer@lab.test` | `password` | viewer | look only (edit/delete their own deal) |

These passwords are for this local lab only. Open the app at **http://localhost:8000** (not 127.0.0.1:8080 or another port) so Sanctum's cookie login works; other hosts can be added with `SANCTUM_STATEFUL_DOMAINS` in `.env`.

**Level 55 (Login with GitHub / Google) is optional.** It needs your own free OAuth app keys in `.env` (`GITHUB_CLIENT_ID`, `GITHUB_CLIENT_SECRET`, `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`). The callback URL is `http://localhost:8000/auth/github/callback` (or `/google/`). Without keys, the buttons explain what to add instead of breaking.

### List levels (module 7): sample trips

Levels 56–61 use a separate, read-only `trips` table with 60 sample trips, so the small deal lists in levels 11–32 stay small. `php artisan migrate --seed` already fills it. On an older copy, run this once (safe to run again; it only refills the trips table and keeps your progress, deals and users):

```bash
php artisan db:seed --class=ListLabSeeder
```

Level 61 uses Laravel Scout's **database** driver: no search server and no `.env` change (the lab's `config/scout.php` defaults to it).

### Upload levels (module 8): storage link

Levels 62–66 store files on the **public** disk (`storage/app/public`). Their URLs only open after the symlink exists, and `APP_URL` in `.env` must match the address you open the lab at:

```bash
php artisan storage:link   # once: public/storage → storage/app/public
# .env should say:  APP_URL=http://localhost:8000
```

Uploads are open to guests like levels 1–44 (it's your own PC), but size-limited and throttled, and each demo can delete what it uploaded. Level 66 photos stay attached to their deal until you delete them in the demo.

### Relationship levels (module 9): airlines and tags

Levels 67–73 add `airlines` and `tags` tables, `deals.airline_id` (nullable, so old deals survive), the `deal_tag` pivot with `is_featured`, and `deals.sort_order` for drag-to-reorder. `php artisan migrate --seed` already sets it up. On an older copy, run this once (safe to run again; it fills gaps only and keeps your progress, users and your own deals):

```bash
php artisan db:seed --class=RelationshipLabSeeder
```

Level 72 uses **vuedraggable@next** — that is the Vue 3 build; plain `npm install vuedraggable` would give you the Vue 2 version. Level 73 logs every deal create/update/delete (guest edits show causer "Guest"; log in and your name appears).

### Queue / mail / notification / real-time levels (module 10)

Levels 74–82 need two extra processes, each in its own terminal (or just use `composer run dev`, which already runs the queue worker):

```bash
php artisan queue:work    # levels 74–76: runs queued jobs and queued mail
php artisan reverb:start  # levels 80–82 (optional): the WebSocket server
```

- **Queues (74–75):** the database driver (`QUEUE_CONNECTION=database`, already in `.env.example`). Without a worker, dispatched jobs simply wait in the `jobs` table and the pages say so — start the worker and they run by themselves.
- **Mail (76):** `MAIL_MAILER=log`, so queued mail is written to `storage/logs/laravel.log` instead of being sent. No real SMTP is needed. For a local inbox UI, Mailpit works with `MAIL_MAILER=smtp`, `MAIL_HOST=127.0.0.1`, `MAIL_PORT=1025`.
- **Notifications (77–78):** stored in the `notifications` table. As a guest the demo notifies `admin@lab.test`; log in as admin to see the bell.
- **Reverb (80–82) is optional.** The config is committed and `.env.example` carries lab-only `REVERB_*` / `VITE_REVERB_*` values. On an older copy, paste that block into your `.env`, set `BROADCAST_CONNECTION=reverb`, restart `php artisan serve` + Vite, then run `php artisan reverb:start` in its own terminal (on Windows: a third Git Bash/PowerShell window, left open). Without Reverb, levels 81–82 still deliver messages by 3-second polling; only the presence "who is online" list needs the real WebSocket.

### Cache / scheduler / exports / UI levels (module 11)

Levels 83–91 need no new tables and no seed. Notes:

- **Cache (83)** uses the database cache store (`CACHE_STORE=database`, already in `.env.example`) on SQLite — no Redis needed. Saving/deleting any deal clears the cached stats automatically.
- **Rate limit (84)** limits only the demo endpoint (5/minute per IP); the rest of the lab is not throttled.
- **Scheduler (85):** `php artisan lab:deals-report` runs any time. To make the schedule fire, leave `php artisan schedule:work` running in its own terminal (learning), use one cron line on Linux (`* * * * * cd /path && php artisan schedule:run`), or Windows Task Scheduler running `php artisan schedule:run` every minute in the project folder.
- **Excel (86–87)** needs the PHP **zip** and **gd** extensions. In XAMPP's `php.ini`, make sure `extension=zip` and `extension=gd` are not commented out, then restart Apache / your terminal. Import caps: `.xlsx`/`.csv`, 1 MB, 200 rows; imported deals are tagged `imported`.
- **PDF (88)** renders a Blade view with dompdf. Bengali text needs a Bengali font registered in `config/dompdf.php` and shaping is limited — the demo PDF is English.
- **Pulse (91) is optional and OFF.** It is installed and `config/pulse.php` is committed, but its storage needs MySQL/PostgreSQL, so on SQLite its migrations are deliberately not run and `PULSE_ENABLED=false`. On a MySQL/PostgreSQL project: `php artisan vendor:publish --provider="Laravel\Pulse\PulseServiceProvider"`, `php artisan migrate`, set `PULSE_ENABLED=true`, open `/pulse` (lab-staff gate).

### Testing / final-project levels (module 12)

Levels 92–99 teach testing with this lab's own real tests as the examples; level 100 builds a deal wishlist end to end. Notes:

- **PHP tests (92–95):** `php artisan test` runs PHPUnit class tests and Pest tests together; `vendor/bin/pest` is the same suite with prettier output. Tests use in-memory SQLite (`phpunit.xml`), so your real database and progress are never touched.
- **Pest version:** Pest 3, because Pest 4 needs PHP 8.3 and the lab supports PHP 8.2 (XAMPP). Pest 3 holds PHPUnit at 11.5.56 — Composer knows about the conflict, so don't force-upgrade PHPUnit.
- **Larastan (96):** `composer analyse` runs static analysis at level 5 and passes clean. Seven package-type findings are accepted in `phpstan-baseline.neon`, each with its reason.
- **Vitest (97–98):** `npm run test:unit` tests Vue components and Pinia stores (axios mocked) in jsdom — no Laravel needed.
- **Playwright + CI (99):** `npm run test:e2e` drives a real browser; the workflow is ready in `docs/github-actions-tests.yml` — copy it to `.github/workflows/tests.yml` and push it yourself (the assistant's GitHub token has no workflow scope, so it cannot create that file; the header of the file has the exact commands). From then on GitHub Actions runs PHP tests, Larastan, Vitest, the build and Playwright (Chromium) on every push and pull request; watch it in the repo's **Actions** tab.
- **Final project (100):** the wishlist needs its table — `php artisan migrate` (one new table, `deal_favourites`; your progress, deals and users are kept). No seed needed.

**Why progress stays open:** "Mark done" (`/api/progress`) and levels 1–44 work without logging in, so nothing earlier breaks. Progress is one shared list for the whole lab (it's your own PC), not per user.

### Updating an older copy

```bash
git pull
composer install                              # new packages (…, Excel, dompdf, Pulse, Pest 95, Larastan 96)
npm install                                   # new packages (…, vue-chartjs + chart.js 89, vue-i18n 90, Vitest + Vue Test Utils 97)
php artisan migrate                           # adds the new tables (incl. media, airlines, tags, activity_log, job_runs, notifications, deal_favourites 100; module 11 adds none), keeps your progress
php artisan storage:link                      # once, for the module 8 upload URLs (also set APP_URL=http://localhost:8000 in .env)
php artisan db:seed --class=AuthLabSeeder     # the demo users and roles (safe to run again)
php artisan db:seed --class=ListLabSeeder     # the 60 trips for levels 56–61 (safe to run again)
php artisan db:seed --class=RelationshipLabSeeder  # airlines + tags for levels 67–73 (safe to run again)
```

Don't use `migrate:fresh` for an update: it wipes your progress.

### Dev tools that come installed

| Tool | Where | What it shows |
|---|---|---|
| [Flow Tracer](https://github.com/xSAMRATx/laravel-element-flow) | hold **Alt** and click any button · history at `/element-flow` | the whole flow: Vue component → axios → route → FormRequest → controller → SQL → JSON, with `file:line` for every step |
| Laravel Debugbar (level 20) | the bar at the bottom of every page | SQL queries, time, memory and route for the current request and its AJAX calls |
| Laravel Telescope (level 21) | `/telescope` | a searchable history of requests, queries, exceptions and logs |

All three are dev-only. They run only on your own PC with `APP_ENV=local` and `APP_DEBUG=true`.

---

## How a request flows (the big picture)

```
Browser opens /levels/11
  → routes/web.php            sends the ONE page: resources/views/app.blade.php
  → @vite                     loads resources/js/app.js
  → app.js                    creates Vue, adds Pinia + Vue Router + TanStack Query, mounts on <div id="app">
  → router.js                 /levels/:number → pages/LevelPage.vue
  → LevelPage.vue             shows resources/js/levels/Level11.vue
  → Level11.vue               axios.get('/api/deals')
  → routes/api.php            Route::apiResource('deals', DealController::class)
  → DealController@index      Deal::latest()->get()
  → DealResource              decides the JSON shape
  → back in Level11.vue       deals.value = response.data → the list appears
```

Every file in the project starts with a comment that says what it does and where it sits in this flow.

---

## Folder map

```
app/
  Http/Controllers/Api/
    DealController.php       CRUD for /api/deals (module 2)
    Auth/AuthController.php  register, login, logout, GET /api/user (module 6)
    OwnedDealController.php  deals with an owner + policy checks (levels 51–53)
    RoleController.php       roles table + user list (level 52)
    UploadController.php     file uploads + thumbnails (levels 62–65)
    DealMediaController.php  photos attached to a deal (level 66)
    AirlineController.php    airlines + deals, eager-loading demo, withCount (levels 67, 68, 71)
    DealTagController.php    many-to-many sync with pivot data (level 70)
    DealOrderController.php  save the drag order (level 72)
    ActivityController.php   who changed what (level 73)
    QueueLabController.php   dispatch the report job + status board (levels 74–75)
    MailLabController.php    queue the demo mail (level 76)
    NotificationLabController.php  demo notification + bell endpoints (levels 77–78)
    EventLabController.php   create deal, fire DealCreated (level 79)
    BroadcastLabController.php  LabMessage broadcast + polling fallback (levels 80–82)
    CacheLabController.php    cached deal stats, hit/miss + ms (level 83)
    RateLabController.php     the 5/minute demo endpoint (level 84)
    ConsoleLabController.php  last command run + run-it-now (level 85)
    DealFileController.php    Excel export/import + PDF (levels 86–88)
    ChartLabController.php    chart aggregates (level 89)
    PulseLabController.php    honest Pulse status (level 91)
    FavouriteController.php   deal wishlist, the final project (level 100)
  Http/Controllers/Auth/
    SocialController.php     Login with GitHub / Google (level 55)
    LevelController.php      GET /api/levels: the level list
    ProgressController.php   GET/POST/DELETE /api/progress: "Mark done"
  Http/Requests/
    StoreDealRequest.php     validation rules → 422 errors (level 14)
    UpdateDealRequest.php
    RegisterRequest.php      sign-up rules (level 46)
    LoginRequest.php         login + rate limit (level 47)
    UploadImageRequest.php   image type/size rules → 422 (level 64)
    SyncDealTagsRequest.php  tag ids + pivot rules (level 70)
    ReorderDealsRequest.php  ordered ids, no duplicates (level 72)
  Policies/
    DealPolicy.php           who may edit / delete a deal (level 51)
  Http/Resources/
    DealResource.php         the JSON shape of a deal (level 17; airline/tags nested in module 9)
    AirlineResource.php      airline + nested deals / deals_count (levels 67, 71)
    TagResource.php          tag + pivot is_featured / deals_count (levels 70, 71)
  Models/
    Deal.php                 owner user_id (51) + medialibrary photos (66) + airline/tags/activity log (module 9)
    Airline.php              hasMany deals (level 67)
    Tag.php                  belongsToMany deals through deal_tag (level 70)
    Trip.php                 the read-only list for module 7 (Scout's Searchable, a price scope)
    LevelProgress.php
    JobRun.php               one row per demo job: status + progress (levels 74–75)
    User.php                 HasRoles from spatie/laravel-permission (level 52)
    DealFavourite.php        one saved deal in the wishlist (level 100)
  Console/Commands/DealsReportCommand.php  php artisan lab:deals-report (level 85)
  Exports/DealsExport.php      Excel/CSV export shape (level 86)
  Imports/DealsImport.php      Excel/CSV import + row validation (level 87)
  Jobs/GenerateDealReport.php  your first queued job (levels 74–75)
  Mail/DealReportMail.php      queued Mailable + Markdown view (level 76)
  Notifications/DealPriceAlert.php  database notification (levels 77–78)
  Events/                      DealCreated (79), LabMessage broadcast (80–82)
  Listeners/LogDealCreated.php auto-discovered listener (level 79)
  Support/
    Levels.php               reads levels.json, finds real line numbers
    DealStats.php            cached deal aggregate + forget key (level 83)
resources/
  levels/levels.json         ⭐ ALL 100 levels: title, goal, files, challenge, package
  views/app.blade.php        the only HTML page
  views/pdf/deals.blade.php  the dompdf template (level 88)
  js/
    app.js                   frontend starting point
    bootstrap.js             axios settings
    router.js                URL → page (module 3)
    App.vue                  header + <RouterView />
    pages/                   Home.vue, LevelPage.vue, Login.vue, NotFound.vue, demo/…
    levels/                  Level01.vue … Level100.vue, one demo per level
    components/              shared pieces + demo/ child components
    components/auth/         LoginForm, DemoLogin (switch user), UserMenu (header) — module 6
    components/base/         BaseButton, BaseCard, BaseInput, BaseBadge, BaseAlert, BaseModal (module 5)
    composables/             useDeals.js (level 18), useTheme.js (dark mode, level 33), useUrlState.js (list state in the URL, level 59)
    components/lists/        TripList, PageButtons, EmptyTripsHint — module 7
    content/oldVsNew.js      the old vs new code pairs (level 44)
    stores/                  Pinia setup stores: lab, counter, deals, cart (module 4), auth + toast (module 6)
    directives/editorLink.js v-editor-link: Ctrl/middle-click on a VS Code link still works + a tip
    lib/httpErrors.js        the axios interceptor for 401 / 403 / 419 / 429 (level 54)
    lib/fileSize.js          812 B / 48.2 KB / 1.4 MB for the upload levels
    lib/echo.js              the Laravel Echo client (levels 80–82)
    lib/i18n.js              vue-i18n English/বাংলা messages (level 90)
    components/NotificationBell.vue  bell + unread badge (level 78)
    components/RealtimeLab.vue       send/listen panel, Echo + polling fallback (levels 80–82)
    types/vue-router.d.ts    typed route meta (editor help only)
  css/app.css                ⭐ the Tailwind v4 design system (tokens, dark mode, utilities, components)
docs/
  VUE-OLD-VS-NEW.md          Options API / Vuex / Vue 2 vs <script setup> / Pinia / Vite
routes/
  web.php                    every URL → app.blade.php (except /api, dev tools…)
  api.php                    JSON endpoints (public, and the auth:sanctum group)
  channels.php               private/presence channel auth callbacks (level 82)
  console.php                closure commands + the scheduler (level 85)
database/seeders/
  AuthLabSeeder.php          roles, permissions and the 3 demo users (safe to run again)
  ListLabSeeder.php          the 60 sample trips for module 7 (safe to run again)
  RelationshipLabSeeder.php  airlines, tags and deal links for module 9 (safe to run again)
tests/
  Feature/                   PHPUnit + Pest tests for every API endpoint + levels.json (levels 92-95, 100)
  Pest.php                   Pest setup (level 95)
  unit/                      Vitest: Vue components + Pinia stores (levels 97-98)
  e2e/                       Playwright browser tests (level 99)
phpstan.neon                 Larastan settings, level 5 (level 96)
phpstan-baseline.neon        accepted Larastan findings, each explained (level 96)
vitest.config.js             Vitest + jsdom settings (levels 97-98)
docs/github-actions-tests.yml  GitHub Actions CI, ready to copy to .github/workflows/tests.yml (level 99)
```

### Adding a level later

1. Edit the level's entry in `resources/levels/levels.json`: set `"built": true` and add `goal`, `flow`, `files` and `challenge`. Package levels also get a `package` with `name` and `install`.
2. Create `resources/js/levels/LevelNN.vue`. Use two digits, like `Level45.vue`.
3. For each file under `files`, give a `find` text that appears on the line you mean. The app looks up the line number itself, so it never goes out of date. `php artisan test` fails if a file or a `find` text is missing.

---

## Level map (100 levels)

| Module | Levels | Topic | Status |
|---|---|---|---|
| 1 | 1–10 | Vue basics + VueUse, Day.js | ✅ built |
| 2 | 11–21 | CRUD with the Laravel API + vee-validate/Zod, Debugbar, Telescope | ✅ built |
| 3 | 22–27 | Vue Router | ✅ built |
| 4 | 28–32 | Pinia + TanStack Query | ✅ built |
| 5 | 33–44 | Tailwind CSS v4 (dark mode, @theme, @utility, components, container queries, variants, animations) + modern Vue 3.5 and old vs new | ✅ built |
| 6 | 45–55 | Login, roles and permissions (Sanctum, policies, gates, spatie/laravel-permission, Socialite) | ✅ built |
| 7 | 56–61 | Real-world lists (pagination, search, filter, sort in the URL) + spatie/laravel-query-builder, Scout | ✅ built |
| 8 | 62–66 | File uploads and images (FormData, preview, validation) + Intervention Image, medialibrary | ✅ built |
| 9 | 67–73 | Relationships (one-to-many, many-to-many) + vuedraggable, spatie/laravel-activitylog | ✅ built |
| 10 | 74–82 | Queues, mail, notifications and real-time (Reverb) | ✅ built |
| 11 | 83–91 | Cache, scheduler, exports and UI extras | ✅ built |
| 12 | 92–100 | Testing and code quality | ✅ built |

All 12 modules are built. (The levels were renumbered when module 5 was added and a few small planned levels were merged, for example "logout" into "login", so the total stayed 100.)

### Built levels

**Module 1 · Vue basics:** 1 Your first component, `{{ }}` and `:attribute` · 2 `ref()` and `@click` · 3 `v-if`, `v-else` and `v-show` · 4 `v-for` lists · 5 `v-model` forms · 6 `computed()` · 7 `watch()` · 8 Props and emits · 9 📦 VueUse · 10 📦 Day.js

**Module 2 · CRUD with the API:** 11 GET a list with axios · 12 GET one item, and the 404 · 13 POST: create · 14 Show 422 validation errors · 15 PUT: edit · 16 DELETE · 17 API Resources · 18 A composable, `useDeals()` · 19 📦 vee-validate + Zod · 20 📦 Laravel Debugbar · 21 📦 Laravel Telescope

**Module 3 · Vue Router:** 22 RouterLink and RouterView · 23 Route params · 24 Query strings · 25 `router.push()` · 26 Navigation guards · 27 Lazy pages and the 404 route

**Module 4 · Pinia and API caching:** 28 Your first store · 29 Getters and actions · 30 A store that talks to Laravel · 31 A cart that survives reloads · 32 📦 TanStack Query

**Module 5 · Tailwind CSS v4 and modern Vue 3.5:** 33 Dark mode with `@custom-variant` and Light / Dark / System · 34 Design tokens with `@theme` · 35 Your own utilities with `@utility` · 36 `@layer components` classes vs Vue components · 37 Breakpoints and container queries · 38 State variants: hover, focus, group, peer, aria, data-*, has-* · 39 Transitions, animations and a modal · 40 Arbitrary values · 41 Extract or keep the utilities? · 42 `defineModel()` and `useId()` · 43 `useTemplateRef()` and reactive props destructure · 44 Old vs new Vue side by side

**Module 6 · Login, roles and permissions:** 45 📦 Sanctum for an SPA (CSRF cookie, `statefulApi()`) · 46 Register form with 422 errors · 47 Login and logout, with a login rate limit · 48 Who am I? `GET /api/user` · 49 Protect API routes (`auth:sanctum`) and pages (router guard, redirect back) · 50 Auth store in Pinia · 51 Policies and gates · 52 📦 spatie/laravel-permission roles · 53 Show or hide buttons by permission (the server still says 403) · 54 One axios interceptor for 401 / 403 / 419 / 429 · 55 📦 Socialite "Login with GitHub / Google" (optional, needs your keys)

**Module 7 · Real-world lists:** 56 Pagination: page buttons and "load more" · 57 Search with a debounce (and cancelling old requests) · 58 Filters and sorting with a whitelist · 59 Keep list state in the URL (reload, Back, share) · 60 📦 spatie/laravel-query-builder · 61 📦 Laravel Scout (database driver)

**Module 8 · File uploads and images:** 62 Upload a file with FormData and a progress bar · 63 Image preview before upload · 64 Validate type and size (both sides) · 65 📦 Intervention Image — resize and thumbnails · 66 📦 spatie/laravel-medialibrary — files attached to models

**Module 9 · Relationships:** 67 One-to-many: airline has many deals · 68 Eager loading with `->with()` (check with Flow Tracer) · 69 Select a parent in a form · 70 Many-to-many with pivot data: deals and tags · 71 Counts with withCount · 72 📦 vuedraggable — drag to reorder, save the order · 73 📦 spatie/laravel-activitylog — who changed what

**Module 10 · Queues, mail, notifications and real-time:** 74 Your first queued job and the queue worker (database driver) · 75 Job status in Vue · 76 Send a mail (Mailable) and queue it · 77 Database notifications · 78 Notification bell in Vue · 79 Events and listeners · 80 📦 Laravel Reverb — your own WebSocket server · 81 📦 Laravel Echo in Vue — live updates · 82 Private and presence channels: auth and who is online

**Module 11 · Cache, scheduler, exports and UI extras:** 83 Cache a slow query and clear it when data changes · 84 Rate limiting an API · 85 Artisan command + scheduler · 86 📦 Laravel Excel — export deals to Excel/CSV · 87 Import from Excel/CSV with validation · 88 📦 laravel-dompdf — download a PDF · 89 📦 vue-chartjs — a dashboard chart · 90 📦 vue-i18n — English / বাংলা · 91 📦 Laravel Pulse — app health dashboard (optional, needs MySQL/PostgreSQL)

**Module 12 · Testing and code quality:** 92 Your first PHPUnit feature test · 93 Test validation (422) and policies · 94 Fake mail, queues and notifications · 95 📦 Pest — nicer PHP tests · 96 📦 Larastan — find bugs without running code · 97 📦 Vitest + Vue Test Utils — test a Vue component · 98 Test a Pinia store and mock axios · 99 📦 Playwright — full flows in a real browser, run on GitHub Actions · 100 Final project: build a feature end to end 🎉

---

## Package map

Every package here is free and open source. They're all checked to work on **PHP 8.2 and Windows (XAMPP)**, except where a note says otherwise.

| Level | Package | Side | Solves |
|---|---|---|---|
| 9 ✅ | `@vueuse/core` | npm | ready-made composables: localStorage refs, debounce, clipboard, mouse |
| 10 ✅ | `dayjs` | npm | formatting dates, "in 3 days", date maths |
| 19 ✅ | `vee-validate` + `zod` | npm | form validation in the browser, with one schema |
| 20 ✅ | `barryvdh/laravel-debugbar` | composer (dev) | queries, timing and memory for each request |
| 21 ✅ | `laravel/telescope` | composer (dev) | a searchable history of requests, queries and errors |
| 32 ✅ | `@tanstack/vue-query` | npm | API data with caching, refetching and mutations |
| 45 ✅ | `laravel/sanctum` | composer | SPA login with cookies |
| 52 ✅ | `spatie/laravel-permission` | composer | roles and permissions |
| 55 ✅ | `laravel/socialite` | composer | "Login with Google/GitHub" (needs your own free OAuth app) |
| 60 ✅ | `spatie/laravel-query-builder` | composer | filters, sorts and includes from the URL |
| 61 ✅ | `laravel/scout` (database driver) | composer | search without an external service |
| 65 ✅ | `intervention/image` | composer | resize, crop and make thumbnails (uses GD, which is on in XAMPP) |
| 66 ✅ | `spatie/laravel-medialibrary` | composer | files and images attached to models |
| 72 ✅ | `vuedraggable@next` | npm | drag-and-drop to reorder (the `@next` tag is the Vue 3 build; plain `vuedraggable` is Vue 2) |
| 73 ✅ | `spatie/laravel-activitylog` | composer | who changed what, and when (old → new values, causer) |
| 80 ✅ | `laravel/reverb` | composer | your own WebSocket server (runs on Windows; Linux is smoother) |
| 81 ✅ | `laravel-echo` + `pusher-js` | npm | live updates in Vue |
| 86–87 ✅ | `maatwebsite/excel` | composer | Excel/CSV export and import (needs the zip and gd PHP extensions: in XAMPP's php.ini make sure `extension=zip` and `extension=gd` are not commented out) |
| 88 ✅ | `barryvdh/laravel-dompdf` | composer | PDF downloads |
| 89 ✅ | `vue-chartjs` + `chart.js` | npm | charts |
| 90 ✅ | `vue-i18n` | npm | English / বাংলা translations |
| 91 ✅ | `laravel/pulse` | composer | an app health dashboard (**optional: needs MySQL or PostgreSQL, not SQLite**) |
| 95 ✅ | `pestphp/pest` + `pestphp/pest-plugin-laravel` | composer (dev) | nicer PHP tests (Pest 3 for PHP 8.2; holds PHPUnit at 11.5.56) |
| 96 ✅ | `larastan/larastan` | composer (dev) | finds bugs without running the code (level 5, clean, 7 baselined) |
| 97 ✅ | `vitest` + `@vue/test-utils` + `jsdom` | npm (dev) | tests for Vue components and stores |
| 99 ✅ | `@playwright/test` | npm (dev) | full browser tests + GitHub Actions CI |

Left out on purpose: anything that needs `pcntl` (not on Windows PHP), Horizon (Redis only) and anything with a paid key.

---

## Design system (Tailwind v4)

Everything reusable lives in `resources/css/app.css`, in this order:

| Part | What it does | Example |
|---|---|---|
| `@custom-variant dark` | `dark:` follows the `dark` class on `<html>` (set by the header switch) | `bg-white dark:bg-slate-900` |
| `@theme` | design tokens, each one becomes utilities | `--color-brand-500` → `bg-brand-500`, `--radius-card` → `rounded-card` |
| `.dark { … }` | the dark values of the semantic colours | `bg-surface`, `text-ink`, `border-line` switch by themselves |
| `@utility` | your own utilities (they work with `hover:`, `md:`, `dark:`) | `glass`, `text-gradient`, `bg-dots`, `tap-44` |
| `@layer components` | small reusable classes, usable in Blade too | `btn btn-primary`, `card`, `input`, `badge badge-brand` |

On top of these classes sit the Vue components in `resources/js/components/base/`. Use the semantic colours (`bg-surface`, `text-muted`, `border-line`) for anything that should work in both modes.

---

## Vue + API or Inertia? How to tell

Most Laravel + Vue projects use one of two styles. Open `resources/js/app.js`:

- `createApp(App).use(router)` means **Vue + API** (this lab). Vue Router decides the pages, and Vue fetches JSON from `/api/...` with axios.
- `createInertiaApp({...})` means **Inertia**. Laravel controllers return `Inertia::render('Deals/Index', [...])`, the data arrives as props, and routes stay in `routes/web.php` (no Vue Router, no `/api` for pages).

The Laravel side (models, FormRequests, policies, queues) is the same in both.

---

## Tests

```bash
php artisan test        # PHPUnit + Pest: every API endpoint + levels.json checks
vendor/bin/pest         # the same PHP suite, Pest's runner (level 95)
composer analyse        # Larastan static analysis, level 5 (level 96)
vendor/bin/pint         # code style
npm run test:unit       # Vitest: Vue components + Pinia stores (levels 97-98)
npm run build           # needed before the browser tests
npx playwright install  # once, downloads the test browsers
npm run test:e2e        # Playwright: Chromium, Firefox and a phone screen (level 99)
```

The browser tests use their own database (`database/e2e.sqlite`), so your progress is safe. They run the same in Git Bash, Windows cmd, PowerShell and Linux.

**CI:** copy `docs/github-actions-tests.yml` to `.github/workflows/tests.yml` and push (one-time; see the file header for why and the exact commands). Then GitHub Actions runs all of the above on every push and pull request (PHP 8.2 + Node 22; Playwright on Chromium only, for speed). A green check on your commit means every layer passed on a clean machine; a red X links to the failing step's log. You can add a status badge to your fork's README from the repo's Actions tab (… → Create status badge).

## License

MIT
