# Stack Notes (demo)

A small **marketing-style** Laravel application built with **Inertia.js** and **Vue 3**. It showcases a fictional product site called “Stack Notes” with a welcome page, sample blog posts, contact and legal pages, and a newsletter signup flow backed by the database.

> **This is a fake / test website.** It is not a real product or service. Placeholder copy, emails, and social links are for demonstration and learning only. Do not treat any of it as official or production-ready without your own review and hardening.

## Preview

The images below are normal Markdown (not inside a code block), so they should render on GitHub and in most editor previews. Open the files directly if they do not show.

- [Home page screenshot](./docs/screenshots/homepage.png)
- [Home page (footer) screenshot](./docs/screenshots/homepage-footer.png)
- [Filament dashboard screenshot](./docs/screenshots/dashboard.png)

*Click the image to open it on GitHub (larger view / download).*

## Tech stack

- **Backend:** PHP 8.3, Laravel 13
- **Frontend:** Vue 3, TypeScript, Inertia.js v2, Vite 8, Tailwind CSS v4
- **Routing in the frontend:** [Laravel Wayfinder](https://github.com/laravel/wayfinder) (generated route helpers)
- **Tests:** Pest 4
- **Admin:** Filament v5 (panel separate from the marketing site)
- **Local environment (optional):** Laravel Sail (Docker) with MySQL 8 and **Mailpit** (SMTP capture for development)

## What’s included

- Marketing layout (header, footer) and a home page with featured content
- Sample blog index and post pages (static sample data, not a full CMS)
- Contact page (form UI only; not wired to mail by default)
- **Newsletter:** `newsletter_subscribers` in the database, double opt-in (confirmation link with expiry), welcome email after confirm, unsubscribe links in sent mail, resend-confirmation page, throttling + honeypot on public forms; `newsletter:send` command + monthly schedule for a sample issue email to confirmed subscribers
- Legal-style pages (privacy, terms, cookies)—aligned with the newsletter behavior but still **not** legal advice; replace with your own counsel-reviewed text for production
- **Filament admin panel** — see [Admin panel (Filament)](#admin-panel-filament) below. The marketing site does **not** expose sign-in, registration, or password-reset pages; those Inertia routes were removed in favor of the panel login.
- **Site-aligned Filament theme** — the admin panel is themed to match the marketing site: Stack Notes header/footer logos in the sidebar, slate + teal surface palette (sidebar / topbar / body / form sections), Tomorrow heading font, and the standard Filament dark/light toggle in the user menu (defaults to dark). The login page is also restyled into a slate-tinted card consistent with the rest of the panel.
- **SEO / OpenGraph / Twitter / JSON-LD** — see [SEO](#seo) below. Site-wide defaults, per-blog-post overrides editable in Filament, `sitemap.xml`, and `robots.txt`.
- **Blog category & tag archives** — `/blog/category/{slug}` and `/blog/tag/{slug}` list every published, indexable post in that taxonomy. Category and tag chips on the homepage and blog list link to the matching archive.
- **Pagination** — the blog index and category/tag archives paginate at `BlogPost::PUBLIC_PER_PAGE` (default 10) per page via `?page=N`. Each page is a unique, self-canonical URL with prev/next links.
- **Blog search** — the homepage and Blog index hero each render a `BlogSearchForm` that submits a GET request to `/blog?q=…` (the same URL the homepage's `WebSite` JSON-LD `SearchAction` advertises). `BlogIndexController` sanitizes `q` (trim + 100-char cap) and applies a case-insensitive `LIKE` filter across `title`, `excerpt`, and `body_markdown`. The filter is preserved across pagination links; search-result pages get a search-aware title, canonical (with `?q=`), `noindex`, a results banner with a "Clear search" link, and a query-aware empty state.
- **Homepage pillars + pinned headline** — between the hero and the Featured grid, the homepage renders a *What you'll find here* strip with three curated pillar cards (Frontend / Backend / Web) that link into the blog search (`/blog?q=…`), followed by an *Editor's pick* hero card. The card is backed by an `is_headline` Filament toggle on `BlogPost`: toggling a post on automatically unpins any other post (single-pinned invariant enforced via the model's `saving` hook). When nothing is pinned, the card falls back to the most recently published post, so the slot is never empty as long as the blog has any published content.
- **Related posts on blog show** — each post renders up to two rails below the body: **More in {Category}** (3 newest siblings) and **Tagged with {tag1, tag2}** (3 newest posts sharing at least one tag, deduped against the category rail). Either rail auto-hides when there are no matches, and the whole section is omitted for posts that are alone in their category and untagged. Excludes drafts and `noindex` posts.
- **Scroll-reveal animations** — a tiny global `v-reveal` directive (in `resources/js/directives/reveal.ts`) fades and slides content in as it scrolls into view across the marketing pages. Built on `useIntersectionObserver` from `@vueuse/core`, one-shot per element, supports `.up`/`.down`/`.left`/`.right`/`.fade` modifiers and a numeric stagger value (e.g. `v-reveal="2"` for a 160 ms delay). Honors `prefers-reduced-motion: reduce` and disables animation entirely when set.

### Admin panel (Filament)

The admin UI is **not** part of the Inertia marketing app. It lives under:

| URL | Purpose |
| --- | --- |
| `/dashboard` | Filament dashboard (after login) |
| `/dashboard/login` | Filament sign-in |

**Access control:** Only one email is allowed. Set `FILAMENT_ADMIN_EMAIL` in `.env` to that address. The `users` row you log in with must use the **same** email, or you will get **403** after authentication (`App\Models\User::canAccessPanel()`).

**Create the admin user** (after migrations), matching `FILAMENT_ADMIN_EMAIL`:

```bash
# With Sail (recommended here; PHP in the container includes ext-intl)
./vendor/bin/sail artisan make:filament-user --panel=dashboard
```

Interactive prompts are easiest. For scripts or CI you can pass `--name`, `--email`, `--password` (min. 8 characters) and `--no-interaction`.

Without Sail, use `php artisan make:filament-user` instead—your PHP install must include the **intl** extension (Filament requires it).

**Theming:** The panel uses a custom Vite theme at `resources/css/filament/admin/theme.css` aligned with the marketing site:

- **Brand logos & favicon** — `images/stack-notes-header-logo.png` in light mode, `images/stack-notes-footer-logo.png` in dark mode (set via `brandLogo()` / `darkModeBrandLogo()` in `AdminPanelProvider`). The same `favicon.ico` used by the marketing site is wired into the panel via `favicon()` so admin tabs no longer show the browser default.
- **Surface palette (glass)** — sidebar header, topbar, section cards, stat widgets, table containers, dropdown panels, and modal windows all use a translucent slate fill + `backdrop-blur` + slate ring to read as layered glass over the body. The login card gets the same treatment so it feels like a continuation of the panel rather than a vanilla Filament card.
- **Tables** — internal row, header, footer, and pagination dividers are overridden to slate (matching the surrounding ring instead of Filament's default `gray-200` / `white/10`), and the horizontal scroll bar inside `fi-ta-content-ctn` is restyled (slim, slate thumb, transparent track) so it stops looking like raw OS chrome.
- **Buttons** — solid colored buttons (Save / New / Delete) get a 1px inset white highlight + soft shadow so they sit visibly raised on top of the glass; secondary "gray" buttons (Cancel) get a slate-800 fill + slate-600 ring in dark mode so they remain readable next to a primary CTA.
- **Active-nav accent** — teal-50 / teal-700 in light, teal-900/30 / teal-300 in dark.
- **Theme mode** — defaults to dark; the standard Filament sun/moon toggle in the user menu lets users switch.
- **Navigation grouping** — all four blog resources (Posts / Categories / Tags / Images) sit under a single "Blog" sidebar group, with `modelLabel` / `pluralModelLabel` overridden so list pages and breadcrumbs read as plain "Posts" / "Categories" etc. rather than "Blog Posts".
- **Tags list** — shows each tag's linked categories as accent-colored pills (same palette as the posts table) and filters by category (multi-select, preload) or "Uncategorized"; both filters apply instantly without an Apply button.
- **Typography** — Tomorrow on Filament headings (Inter elsewhere) for continuity with the marketing site.

The theme file is listed in `vite.config.ts`; run `npm run build` (or `npm run dev`) so assets stay in sync.

**Wayfinder:** Backend route changes can require regenerating TypeScript helpers: `php artisan wayfinder:generate`.

## SEO

Site-wide SEO defaults live in `config/seo.php` (driven by `SEO_*` env keys in `.env.example`). They are shared with every Inertia page through `HandleInertiaRequests` as `seoDefaults`. Controllers can override per page via a `seo` prop built with `App\Support\Seo\SeoPayload::make([...])`.

- Every marketing page renders meta tags, OpenGraph, Twitter cards, and an optional JSON-LD block through `resources/js/components/SeoHead.vue`.
- Blog posts get per-post overrides in the Filament **SEO** section (meta title, meta description, social share image, `noindex`). Empty fields fall back to the post title and excerpt automatically.
- The homepage emits `WebSite` JSON-LD; the blog index emits `Blog` JSON-LD; each blog post emits `Article` JSON-LD with publisher, section, and tags; category and tag archives emit `CollectionPage` + `ItemList` JSON-LD with a `BreadcrumbList`.
- `GET /sitemap.xml` (route name `sitemap`) includes the home, blog index, contact, newsletter, legal pages, every **published, indexable** blog post, and every category/tag archive that has at least one such post.
- `GET /robots.txt` (route name `robots`) disallows `/dashboard*` and newsletter confirm/unsubscribe/resend paths, and points crawlers at the sitemap.

## Requirements

- PHP 8.3+ and [Composer](https://getcomposer.org/) if you run the app **without** Sail
- [Node.js](https://nodejs.org/) and npm for the frontend build
- **Or** [Docker](https://www.docker.com/) for Sail-based development (recommended if your host PHP lacks the MySQL driver)

## Getting started

### With Laravel Sail (recommended when using MySQL in Docker)

From the project root:

```bash
cp .env.example .env
composer install
./vendor/bin/sail up -d   # or: make up
./vendor/bin/sail artisan key:generate
./vendor/bin/sail npm install
make migrate              # runs sail artisan migrate — see Makefile
./vendor/bin/sail npm run dev
```

Open the URL from `APP_URL` in your `.env` (often `http://localhost`).

#### Local email with Sail (Mailpit)

Outbound mail is queued in the app. To see confirmation and other messages during development:

1. Configure **`MAIL_*`** for Mailpit (see comments in `.env.example`; the compose file exposes SMTP on `mailpit:1025`).
2. Run a queue worker, e.g. `./vendor/bin/sail artisan queue:work` (or `make artisan ARGS="queue:work"`).
3. Open the **Mailpit** web UI—typically `http://localhost:8025` unless you changed `FORWARD_MAILPIT_PORT`.

### Without Sail

Use a PHP build with **pdo_mysql** (or switch `DB_CONNECTION` to `sqlite` in `.env` for local experiments), then:

```bash
composer install
cp .env.example .env
php artisan key:generate
npm install
php artisan migrate
npm run dev
# In another terminal, if needed:
php artisan serve
```

## Scripts and Makefile

- `npm run dev` / `npm run build` — Vite frontend
- `php artisan test` — run the full test suite (uses SQLite in memory in `phpunit.xml`)
- `**make migrate**` — runs migrations **inside** Sail (avoids “could not find driver” when your host PHP has no MySQL extension)
- `make artisan ARGS="queue:work"` — process queued mail/jobs (needed locally if `QUEUE_CONNECTION` is `database` and you want emails to send)
- Run `make help` for other Sail shortcuts

**Scheduling:** the app registers a monthly `newsletter:send` task. In production you still need the OS/cron entry to run `php artisan schedule:run` every minute (see Laravel docs); Sail does not run the scheduler unless you invoke it yourself.

## Tests

```bash
php artisan test --compact
```

## Adding more README images (optional)

Put files under `docs/screenshots/`.

**Why you might “not see” an image:** anything between triple backticks (a fenced code block) is shown as **plain text**, not rendered. The example below is only source code to copy—paste it **outside** of a code block if you want a real picture.

Plain image (not clickable on GitHub):

```markdown
![alt text](docs/screenshots/homepage.png)
```

The outer `[...](url)` is the link; the inner `![...](url)` is the image.

## License

Released under the MIT License (see `composer.json`).