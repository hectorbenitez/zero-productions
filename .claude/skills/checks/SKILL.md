---
name: checks
description: Run Zero Productions' full verification (Pint, Vite build, PHPUnit) the way CI does. Use before calling a change done, before a commit that touches more than docs, before opening a PR, or when asked to "run the checks".
---

# Full checks

Source of truth: `.github/workflows/ci.yml` (PHP 8.5, Node 22: `composer install` →
`npm ci && npm run build` → `.env` from `.env.example` + `key:generate` → `php artisan test`).
Run from the repo root. Everything must pass; report failures with their output, never
summarize a red run as green.

```bash
vendor/bin/pint --test   # CI does NOT gate this, but the repo is Pint-formatted; fix with vendor/bin/pint
npm run build            # views use @vite, so tests need the manifest
php artisan test         # PHPUnit on SQLite
```

## What else a change needs

- A new migration: additive and backfill-safe (Heroku's release phase runs `migrate --force`
  on live data); mention it in the commit body.
- A new user-facing string: Spanish, written in the Blade view (no translation files).
- Images: new uploads go to object storage; don't add code that writes images to the database.
