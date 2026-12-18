# AGENTS.md — Penalis Guard

Orientation for AI agents working in this public repository (`penalis-guard`). Follow the workspace guide for local workflow and release authorization rules.

---

## 1. Overview & Language Convention

- **Role:** Must-use WordPress plugin (`mu-plugins`) protecting core Penalis plugins from accidental deactivation in `wp-admin` and enforcing baseline XML-RPC / Application Passwords disablement.
- **Language convention:** Use **English** across all code, comments, UI status labels, tests, and documentation in this repository.
- **PHP standard:** Standalone single-file MU-plugin entrypoint (`penalis-guard.php`), PHP 8.2+ compatible, tab indentation, `array()` syntax, `penalis_guard_` function prefixing, no external Composer or Node dependencies.

---

## 2. Architecture & File Map

- `penalis-guard.php` — MU-plugin entrypoint (`PENALIS_GUARD_VERSION`) and all capability/safety-net hooks (must stay self-contained and symlinked directly to `wp-content/mu-plugins/penalis-guard.php` because WordPress does not recurse into `mu-plugins/` subdirectories)
- `readme.txt` — WordPress plugin header & changelog (`Stable tag`)
- `license.txt` — GPL-2.0-or-later license text
- `tests/run-tests.php` — Standalone PHP CLI unit tests
- `scripts/deploy-release.sh` — Atomic release deployment script (`flock` lock, downgrade guard, atomic `current` swap, health check, rollback)
- `.github/workflows/ci.yml` — PR/push verification (PHP syntax, unit tests, deploy script syntax, version alignment)
- `.github/workflows/release.yml` — Tag `v*` ZIP build, GitHub Release, and atomic deployment

---

## 3. Protection & Safety-Net Contracts

- **Protected plugin basenames (`penalis_guard_target_basenames()`):** Resolves `PENALIS_PLATFORM_BASENAME`, `PENALIS_LOGIN_BASENAME`, `PENALIS_EVENT_BASENAME`, `PENALIS_EMAILER_BASENAME`, `PENALIS_NOTES_BASENAME`, and `PENALIS_MEDIA_BASENAME` when defined, falling back to `<slug>/<slug>.php`.
- **Plugins list indicator:** Replaces the missing Deactivate action link with `<span style="color:#646970;">Protected core plugin</span>` via `plugin_action_links`.
- **Priority-99 auth safety net:** Registers `xmlrpc_enabled`, `xmlrpc_methods`, and `wp_is_application_passwords_available` at priority `99` as a defense-in-depth fail-safe behind `penalis-login`.

---

## 4. Security & Runtime Invariants

- **Maintenance bypass:** Only `WP_CLI` (`defined( 'WP_CLI' ) && WP_CLI`) bypasses the `deactivate_plugin` `map_meta_cap` block so emergency CLI maintenance continues to work.
- **Symlink compatibility:** Keep runtime code inside `penalis-guard.php` without assuming un-symlinked sibling files inside `wp-content/mu-plugins/`.
- **Public-repo hygiene:** Never write machine-specific local or production server filesystem paths in code, comments, tests, or documentation in this repository.

---

## 5. Verification Gates & Release Checklist

Run all checks from the repository root before committing or tagging a release:

```bash
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l
php tests/run-tests.php
bash -n scripts/deploy-release.sh
```

Release checklist (only when explicitly asked):
1. Keep semantic version aligned across `penalis-guard.php` (`Version:` header and `PENALIS_GUARD_VERSION`) and `readme.txt` (`Stable tag:` + `== Changelog ==`).
2. Never commit, push, or touch production unless explicitly requested.
