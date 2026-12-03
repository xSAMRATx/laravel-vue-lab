# Laravel Vue Lab

Learn **Vue 3 inside a Laravel project**, the setup where Vue lives in `resources/js` and Vite builds it, one small level at a time.

- **100 levels** in 12 modules, from "what is `{{ }}`" to testing a full feature.
- **Popular packages are levels too.** Each one says what problem it solves, how to install it, and shows a small working demo.
- Every level has a **live demo** and a **"How this works"** box. The box lists the files the level runs through, in order, with real `file:line` links that open in VS Code. You also get the demo's full source and a small **"Try it"** challenge.
- **Mark done** saves your progress in the database. The bar at the top has one cell per level.

**Levels 1–44 are built** (modules 1–5, including 6 package levels). The rest are planned below and show as "soon" in the app.

- **Light / Dark / System** switch in the header (saved in your browser, no white flash on reload). The whole lab is styled with a small Tailwind v4 design system; see [Design system](#design-system-tailwind-v4) below.
- **Old Vue vs new Vue:** [docs/VUE-OLD-VS-NEW.md](docs/VUE-OLD-VS-NEW.md) compares the Options API, Vuex and Vue 2 / Nuxt 2 with today's `<script setup>`, Pinia and Vite, using the same example both ways. Level 44 shows it live.

Stack: Laravel 12 (PHP 8.2+), SQLite, Vue 3.5 with `<script setup>`, Vue Router 5, Pinia 4 (setup stores), axios, Tailwind CSS 4.3 and Vite 8. No starter kit, no Inertia.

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
    levels/                  Level01.vue … Level44.vue, one demo per level
    components/              shared pieces + demo/ child components
    components/base/         BaseButton, BaseCard, BaseInput, BaseBadge, BaseAlert, BaseModal (module 5)
    composables/             useDeals.js (level 18), useTheme.js (dark mode, level 33)
    content/oldVsNew.js      the old vs new code pairs (level 44)
    stores/                  Pinia setup stores: lab, counter, deals, cart (module 4)
    types/vue-router.d.ts    typed route meta (editor help only)
  css/app.css                ⭐ the Tailwind v4 design system (tokens, dark mode, utilities, components)
docs/
  VUE-OLD-VS-NEW.md          Options API / Vuex / Vue 2 vs <script setup> / Pinia / Vite
routes/
  web.php                    every URL → app.blade.php (except /api, dev tools…)
  api.php                    JSON endpoints
tests/
  Feature/                   PHPUnit tests for every API endpoint + levels.json
  e2e/                       Playwright browser tests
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
| 6 | 45–55 | Login, roles and permissions (Sanctum, policies) | planned |
| 7 | 56–61 | Real-world lists (pagination, search, filter, sort in the URL) | planned |
| 8 | 62–66 | File uploads and images | planned |
| 9 | 67–73 | Relationships (one-to-many, many-to-many) | planned |
| 10 | 74–82 | Queues, mail, notifications and real-time (Reverb) | planned |
| 11 | 83–91 | Cache, scheduler, exports and UI extras | planned |
| 12 | 92–100 | Testing and code quality | planned |

The planned levels were renumbered when module 5 was added. A few small planned levels were merged (for example "logout" into "login"), so the total is still 100.

### Built levels

**Module 1 · Vue basics:** 1 Your first component, `{{ }}` and `:attribute` · 2 `ref()` and `@click` · 3 `v-if`, `v-else` and `v-show` · 4 `v-for` lists · 5 `v-model` forms · 6 `computed()` · 7 `watch()` · 8 Props and emits · 9 📦 VueUse · 10 📦 Day.js

**Module 2 · CRUD with the API:** 11 GET a list with axios · 12 GET one item, and the 404 · 13 POST: create · 14 Show 422 validation errors · 15 PUT: edit · 16 DELETE · 17 API Resources · 18 A composable, `useDeals()` · 19 📦 vee-validate + Zod · 20 📦 Laravel Debugbar · 21 📦 Laravel Telescope

**Module 3 · Vue Router:** 22 RouterLink and RouterView · 23 Route params · 24 Query strings · 25 `router.push()` · 26 Navigation guards · 27 Lazy pages and the 404 route

**Module 4 · Pinia and API caching:** 28 Your first store · 29 Getters and actions · 30 A store that talks to Laravel · 31 A cart that survives reloads · 32 📦 TanStack Query

**Module 5 · Tailwind CSS v4 and modern Vue 3.5:** 33 Dark mode with `@custom-variant` and Light / Dark / System · 34 Design tokens with `@theme` · 35 Your own utilities with `@utility` · 36 `@layer components` classes vs Vue components · 37 Breakpoints and container queries · 38 State variants: hover, focus, group, peer, aria, data-*, has-* · 39 Transitions, animations and a modal · 40 Arbitrary values · 41 Extract or keep the utilities? · 42 `defineModel()` and `useId()` · 43 `useTemplateRef()` and reactive props destructure · 44 Old vs new Vue side by side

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
| 45 | `laravel/sanctum` | composer | SPA login with cookies |
| 52 | `spatie/laravel-permission` | composer | roles and permissions |
| 55 | `laravel/socialite` | composer | "Login with Google/GitHub" (needs your own free OAuth app) |
| 60 | `spatie/laravel-query-builder` | composer | filters, sorts and includes from the URL |
| 61 | `laravel/scout` (database driver) | composer | search without an external service |
| 65 | `intervention/image` | composer | resize, crop and make thumbnails (uses GD, which is on in XAMPP) |
| 66 | `spatie/laravel-medialibrary` | composer | files and images attached to models |
| 72 | `vuedraggable` | npm | drag-and-drop to reorder |
| 73 | `spatie/laravel-activitylog` | composer | who changed what, and when |
| 80 | `laravel/reverb` | composer | your own WebSocket server (runs on Windows; Linux is smoother) |
| 81 | `laravel-echo` + `pusher-js` | npm | live updates in Vue |
| 86–87 | `maatwebsite/excel` | composer | Excel/CSV export and import (needs the zip and gd PHP extensions: in XAMPP's php.ini make sure `extension=zip` and `extension=gd` are not commented out) |
| 88 | `barryvdh/laravel-dompdf` | composer | PDF downloads |
| 89 | `vue-chartjs` + `chart.js` | npm | charts |
| 90 | `vue-i18n` | npm | English / বাংলা translations |
| 91 | `laravel/pulse` | composer | an app health dashboard (**optional: needs MySQL or PostgreSQL, not SQLite**) |
| 95 | `pestphp/pest` | composer (dev) | nicer PHP tests |
| 96 | `larastan/larastan` | composer (dev) | finds bugs without running the code |
| 97 | `vitest` + `@vue/test-utils` | npm (dev) | tests for Vue components and stores |
| 99 | `@playwright/test` | npm (dev) | full browser tests (already used for this lab's own tests) |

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
php artisan test        # PHPUnit: every API endpoint + levels.json checks
vendor/bin/pint         # code style
npm run build           # needed before the browser tests
npx playwright install  # once, downloads the test browsers
npm run test:e2e        # Playwright: Chromium, Firefox and a phone screen
```

The browser tests use their own database (`database/e2e.sqlite`), so your progress is safe.

## License

MIT
