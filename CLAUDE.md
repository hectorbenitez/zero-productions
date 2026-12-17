@AGENTS.md

# Claude-specific notes

- Activate the repo skills listed in AGENTS.md › Skills as soon as a task matches; don't wait
  to get stuck (`checks` before calling a change done, `verify` for real-surface proof).
- Plugins: koden-core (guard hook + `.claude/guard.json`) and koden-laravel (house rules,
  `laravel-verify`). The repo's own `verify` skill and AGENTS.md override koden-laravel's
  generic guidance (e.g. this is not a Herd site; Heroku, not Coolify).
- No Laravel Boost here: there is no Boost MCP; check the installed versions in
  `composer.lock` / `package-lock.json` before relying on framework docs from memory.
