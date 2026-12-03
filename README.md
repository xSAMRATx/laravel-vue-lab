# Laravel Vue Lab

Learn **Vue 3 inside a Laravel project**, the setup where Vue lives in `resources/js` and Vite builds it, one small level at a time.

- **100 levels** in 11 modules, from "what is `{{ }}`" to testing a full feature.
- **Popular packages are levels too.** Each one says what problem it solves, how to install it, and shows a small working demo.
- Every level has a **live demo** and a **"How this works"** box. The box lists the files the level runs through, in order, with real `file:line` links that open in VS Code. You also get the demo's full source and a small **"Try it"** challenge.
- **Mark done** saves your progress in the database. The bar at the top has one cell per level.

**Levels 1–32 are built** (modules 1–4, including 6 package levels). The rest are planned below and show as "soon" in the app.

Stack: Laravel 12 (PHP 8.2+), SQLite, Vue 3 with `<script setup>`, Vue Router, Pinia, axios, Tailwind CSS 4 and Vite. No starter kit, no Inertia.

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
npm install
```

### Run it (two terminals)

```bash
php artisan serve
npm run dev
```

Then open **http://localhost:8000**.

Deleted all the sample deals? Run `php artisan migrate:fresh --seed` to get them back. This also resets your level progress.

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
    LevelController.php      GET /api/levels: the level list
    ProgressController.php   GET/POST/DELETE /api/progress: "Mark done"
  Http/Requests/
    StoreDealRequest.php     validation rules → 422 errors (level 14)
    UpdateDealRequest.php
  Http/Resources/
    DealResource.php         the JSON shape of a deal (level 17)
  Models/
    Deal.php
    LevelProgress.php
  Support/
    Levels.php               reads levels.json, finds real line numbers
resources/
  levels/levels.json         ⭐ ALL 100 levels: title, goal, files, challenge, package
  views/app.blade.php        the only HTML page
  js/
    app.js                   frontend starting point
    bootstrap.js             axios settings
    router.js                URL → page (module 3)
    App.vue                  header + <RouterView />
    pages/                   Home.vue, LevelPage.vue, NotFound.vue, demo/…
    levels/                  Level01.vue … Level32.vue, one demo per level
    components/              shared pieces + demo/ child components
    composables/useDeals.js  reusable API logic (level 18)
    stores/                  Pinia stores: lab, counter, deals, cart (module 4)
routes/
  web.php                    every URL → app.blade.php (except /api, dev tools…)
  api.php                    JSON endpoints
tests/
  Feature/                   PHPUnit tests for every API endpoint + levels.json
  e2e/                       Playwright browser tests
```

### Adding a level later

1. Edit the level's entry in `resources/levels/levels.json`: set `"built": true` and add `goal`, `flow`, `files` and `challenge`. Package levels also get a `package` with `name` and `install`.
2. Create `resources/js/levels/LevelNN.vue`. Use two digits, like `Level33.vue`.
3. For each file under `files`, give a `find` text that appears on the line you mean. The app looks up the line number itself, so it never goes out of date. `php artisan test` fails if a file or a `find` text is missing.

---

## Level map (100 levels)

| Module | Levels | Topic | Status |
|---|---|---|---|
| 1 | 1–10 | Vue basics + VueUse, Day.js | ✅ built |
| 2 | 11–21 | CRUD with the Laravel API + vee-validate/Zod, Debugbar, Telescope | ✅ built |
| 3 | 22–27 | Vue Router | ✅ built |
| 4 | 28–32 | Pinia + TanStack Query | ✅ built |
| 5 | 33–45 | Login, roles and permissions (Sanctum, policies) | planned |
| 6 | 46–53 | Real-world lists (pagination, search, filter, sort in the URL) | planned |
| 7 | 54–59 | File uploads and images | planned |
| 8 | 60–67 | Relationships (one-to-many, many-to-many) | planned |
| 9 | 68–79 | Queues, mail, notifications and real-time (Reverb) | planned |
| 10 | 80–89 | Cache, scheduler, exports and UI extras | planned |
| 11 | 90–100 | Testing and code quality | planned |

### Built levels

**Module 1 · Vue basics:** 1 Your first component, `{{ }}` and `:attribute` · 2 `ref()` and `@click` · 3 `v-if`, `v-else` and `v-show` · 4 `v-for` lists · 5 `v-model` forms · 6 `computed()` · 7 `watch()` · 8 Props and emits · 9 📦 VueUse · 10 📦 Day.js

**Module 2 · CRUD with the API:** 11 GET a list with axios · 12 GET one item, and the 404 · 13 POST: create · 14 Show 422 validation errors · 15 PUT: edit · 16 DELETE · 17 API Resources · 18 A composable, `useDeals()` · 19 📦 vee-validate + Zod · 20 📦 Laravel Debugbar · 21 📦 Laravel Telescope

**Module 3 · Vue Router:** 22 RouterLink and RouterView · 23 Route params · 24 Query strings · 25 `router.push()` · 26 Navigation guards · 27 Lazy pages and the 404 route

**Module 4 · Pinia and API caching:** 28 Your first store · 29 Getters and actions · 30 A store that talks to Laravel · 31 A cart that survives reloads · 32 📦 TanStack Query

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
| 33 | `laravel/sanctum` | composer | SPA login with cookies |
| 42 | `spatie/laravel-permission` | composer | roles and permissions |
| 45 | `laravel/socialite` | composer | "Login with Google/GitHub" (needs your own free OAuth app) |
| 52 | `spatie/laravel-query-builder` | composer | filters, sorts and includes from the URL |
| 53 | `laravel/scout` (database driver) | composer | search without an external service |
| 58 | `intervention/image` | composer | resize, crop and make thumbnails (uses GD, which is on in XAMPP) |
| 59 | `spatie/laravel-medialibrary` | composer | files and images attached to models |
| 66 | `vuedraggable` | npm | drag-and-drop to reorder |
| 67 | `spatie/laravel-activitylog` | composer | who changed what, and when |
| 76 | `laravel/reverb` | composer | your own WebSocket server (runs on Windows; Linux is smoother) |
| 77 | `laravel-echo` + `pusher-js` | npm | live updates in Vue |
| 83–84 | `maatwebsite/excel` | composer | Excel/CSV export and import (needs the zip and gd PHP extensions: in XAMPP's php.ini make sure `extension=zip` and `extension=gd` are not commented out) |
| 85 | `barryvdh/laravel-dompdf` | composer | PDF downloads |
| 86 | `vue-chartjs` + `chart.js` | npm | charts |
| 87 | `vue-i18n` | npm | English / বাংলা translations |
| 88 | `laravel/pulse` | composer | an app health dashboard (**optional: needs MySQL or PostgreSQL, not SQLite**) |
| 93 | `pestphp/pest` | composer (dev) | nicer PHP tests |
| 94 | `larastan/larastan` | composer (dev) | finds bugs without running the code |
| 95–97 | `vitest` + `@vue/test-utils` | npm (dev) | tests for Vue components and stores |
| 98 | `@playwright/test` | npm (dev) | full browser tests (already used for this lab's own tests) |

Left out on purpose: anything that needs `pcntl` (not on Windows PHP), Horizon (Redis only) and anything with a paid key.

---

## Vue + API or Inertia? How to tell

Most Laravel + Vue projects use one of two styles. Open `resources/js/app.js`:

- `createApp(App).use(router)` means **Vue + API** (this lab). Vue Router decides the pages, and Vue fetches JSON from `/api/...` with axios.
- `createInertiaApp({...})` means **Inertia**. Laravel controllers return `Inertia::render('Deals/Index', [...])`, the data arrives as props, and routes stay in `routes/web.php` (no Vue Router, no `/api` for pages).

The Laravel side (models, FormRequests, policies, queues) is the same in both.

---

## Tests

```bash
php artisan test        # PHPUnit: every API endpoint + levels.json checks
vendor/bin/pint         # code style
npm run build           # needed before the browser tests
npx playwright install  # once, downloads the test browsers
npm run test:e2e        # Playwright: Chromium, Firefox and a phone screen
```

The browser tests use their own database (`database/e2e.sqlite`), so your progress is safe.

## License

MIT
