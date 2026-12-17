# AGENTS.md — Zero Productions

Spanish-language marketing site for the concert producer zero-productions.com (the same
producer that is tenant #1 of the ZeroPass ticketing SaaS, a separate repo): a public site
(home, eventos, contacto) plus a small admin panel (event CRUD, images, ticket links, site
settings, site texts, contact messages, admin users). Ticket sales happen in ZeroPass — this
site only links out to them via each event's `EventLink`s.
`CLAUDE.md` imports this file; it is the single source of truth for every coding agent.

## Language

- Code, identifiers, comments, commit messages, developer-facing log/exception text and docs:
  **English, no exceptions**. When touching a line with a Spanish comment, translate it.
- UI copy: **Spanish**. The only Spanish allowed is user-facing text: UI copy in Blade views,
  validation/flash messages, auth screens (`lang/`), and mail bodies shown to users.

## Stack

| Area | Choice |
| --- | --- |
| Backend | Laravel 12, PHP 8.5 (`composer.json` requires `^8.5`) |
| Frontend | Blade + Tailwind **v3** + Alpine 3, built with Vite |
| Data | PostgreSQL in production, SQLite locally and in tests (in-memory) |
| Images | S3-compatible object storage (Garage) for new uploads; legacy rows still in the DB |
| Mail | Resend in production, `MAIL_MAILER=log` locally |
| Quality | PHPUnit 11 (not Pest), Pint |
| CI / Deploy | GitHub Actions on every push and PR → Heroku auto-deploys `main` |

Tailwind stays on v3 (`tailwind.config.js` + PostCSS). Don't apply Tailwind v4 idioms
(`@import "tailwindcss"`, `@theme`) here, even though the sibling zeropass repo uses v4.

## Commands

```bash
composer install && npm ci          # install (composer run setup also migrates and builds)
php artisan serve                   # local server, http://127.0.0.1:8000 (not a Herd site)
composer run dev                    # serve + queue listener + pail + vite watcher
php artisan test                    # full suite (~6s, SQLite in-memory)
vendor/bin/pint                     # format (pre-approved, run freely); --test to only check
npm run build                       # production assets; npm run dev for a watcher
php artisan images:move-to-storage --dry-run   # list legacy DB images not yet in object storage
```

(Kept in sync with the real scripts; update this section when they change.)

## Local development

- SQLite at `database/database.sqlite`. `php artisan db:seed` creates the admin
  (`admin@example.com` / `password`, already verified) and site settings (both
  `updateOrCreate`, safe to re-run); `EventsSeeder` plain-creates sample events, so re-running
  it duplicates them.
- Image uploads write to `config('filesystems.images_disk')`, which defaults to `s3` and needs
  `AWS_*` + `AWS_ENDPOINT` in `.env`. Without a bucket, set `IMAGES_DISK=local` locally
  (unverified). Tests fake the `s3` disk.
- Turnstile is verified **only when `services.turnstile.secret_key` is set** (skipped locally);
  contact notification mail lands in `storage/logs/laravel.log`.

## Deployment

- Heroku app `zero-productions` (zero-productions.com). Every push to `main` auto-deploys via
  the Heroku GitHub integration. Work goes through PRs; CI (`.github/workflows/ci.yml`) runs
  on every push to `main` and every PR. Whether Heroku waits for CI before deploying is
  configured outside the repo (unverified) — treat a merge to `main` as live in minutes.
- The `Procfile` `release` phase runs `php artisan migrate --force`: pending migrations run
  automatically on every deploy. There is no worker dyno — don't rely on queued jobs.
- PostgreSQL in production, SQLite locally — migrations must work on both. One migration
  (`2024_01_01_000008_change_images_data_to_text`) is pgsql-only and guarded by driver name;
  follow that pattern if unavoidable.
- The Heroku filesystem is ephemeral: nothing user-uploaded may live on local disk in prod.
  New images go to object storage (`Image::storeUpload` / `putContents`, key in
  `images.path`). Legacy images still live in the database (`images.data`, base64 text) until
  copied with `images:move-to-storage` (keeps the DB copy). Every image, new or legacy, is
  served through `/media/{image}` (`Image::contents()` picks the source).
- The `Image` model hides `data` and excludes it from default selects (`$defaultColumns` +
  the `exclude_data` global scope in `booted()`); use `withData()` only where the bytes are
  needed. Keep that discipline in any query touching images.

## Domain rules (non-negotiable)

- Models: `Event` (slug URLs `/eventos/{slug}`, cover + flyer images, gallery), `EventLink`
  (external ticket links, orderable), `Image` (kind: cover/flyer/gallery), `SiteSetting`
  (key-value site config and site texts), `ContactMessage` (with `read_at`), `User`.
- **Admin is any authenticated + verified user** — Breeze auth, no role column. Public
  registration is removed; new admins are created by an admin at `/admin/users`. That's
  deliberate for a single-admin site; don't add a role system unless asked.
- Contact form: throttled 3/min per IP (`throttle:3,1`), Turnstile as above, notification
  mail via Resend in prod to the site settings' contact email.
- SEO matters: per-page titles/descriptions/OpenGraph, canonical URLs, sitemap and schema.org
  JSON-LD — keep them when touching public views.

## Front-end

- Public pages follow the shared **ZeroPass Riff** design system
  (`hectorbenitez/koden-zero-design-system`), ported here as Tailwind tokens in
  `tailwind.config.js`, `rf-*` component CSS in `resources/css/app.css` and Blade components.
  `resources/css/riff-sync.json` records the last synced commit. New tokens or components go
  into the design-system repo first, never only here (see the `riff-design-sync` skill).
- Fonts (self-hosted via `@fontsource`): `font-display` Big Shoulders Display, `font-sans`
  Archivo, `font-mono` Space Mono. The `primary` blue palette is legacy, still used by admin.
- Alpine 3 for interactivity (loaded in `resources/js/app.js`); keep page behavior in existing
  patterns — check sibling views before inventing new ones.
- Assets build with Vite (`npm run build`); Heroku builds its own on deploy.

## Back-end

1. Validate all input explicitly; keep controllers small; business logic out of Blade.
2. Eloquent relationships with eager loading (no N+1); named routes everywhere.
3. No schema changes unless requested; schema changes always via migrations.
4. Don't edit `.env`, credentials, or Heroku config vars unless explicitly requested.

## Never run

Without explicit approval from the owner:

- `php artisan migrate:fresh`, `migrate:reset`, `migrate:refresh`, `db:wipe`, or destructive
  seeders (`db:seed` duplicates sample events; never against production).
- Anything against the production DB or app: `heroku run …`, `heroku pg:*`,
  `heroku config:set/unset`, `migrate --force`.
- `php artisan images:move-to-storage` without `--dry-run` (writes to the bucket).
- `git push` to `main`, force pushes, or merging PRs — `main` is production.

These are mirrored in `.claude/guard.json` and the koden-core guard hook (Claude only).

## Skills

Repo skills live in `.claude/skills/` (`.agents/skills` is a symlink to it, for other agents).
Activate them as soon as a task matches; don't wait until stuck.

- **`checks`** — run what CI runs (build + tests) plus Pint, before calling a change done.
- **`verify`** — drive the real app locally when the test suite isn't enough proof, or to
  reproduce a reported bug.
- **`laravel-best-practices`** — generic backend rule set; project conventions here override it.
- **`riff-design-sync`** — before restyling public pages, or to sync after the design system
  changes. Identical in this repo and zeropass.

## Testing

PHPUnit (not Pest); tests run on SQLite in-memory with the `s3` disk faked. Feature tests for
HTTP flows. Add/update tests when fixing bugs or adding behavior.

## Working style

1. Match the existing code style; smallest safe change; no unsolicited refactors or drive-by
   modernization. Don't touch unrelated files.
2. Work on a branch and open a PR to `main`; every merge to `main` must leave the site
   deployable. Commit messages follow the history: `Area: imperative description` —
   capitalized, concise (e.g. `Event page: align cover image crop to top`,
   `Fix test suite: guard pgsql-only migration`).
3. Before broad or risky changes, explain the plan first. If a requirement is ambiguous, ask
   before building.
4. Don't create or modify README/docs unless asked.
5. At the end of a task, summarize: files changed, what changed, tests/checks run.

## Definition of done

- `php artisan test` green and `vendor/bin/pint --test` clean (CI runs the tests and the asset
  build, not Pint — run Pint yourself). `npm run build` passes when front-end files changed.
- Tests added/updated for new behavior or fixed bugs; SEO tags intact on touched public views.
