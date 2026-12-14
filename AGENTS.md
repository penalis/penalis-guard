# AGENTS.md — Penalis Guard

Repository instructions for AI agents working in this repository.

## Overview
- **Role:** Must-use WordPress plugin (`mu-plugins`) protecting core Penalis plugins from accidental deactivation in `wp-admin` and enforcing baseline XML-RPC / Application Passwords disablement.
- **Language convention:** All code, comments, tests, and documentation in this internal repository use **English**.
- **Runtime entrypoint:** `penalis-guard.php` (must stay a single-file or self-contained entrypoint symlinked directly to `wp-content/mu-plugins/penalis-guard.php` because WordPress does not recurse into `mu-plugins/` subdirectories).

## Repository Layout
- `penalis-guard.php` — MU-plugin entrypoint (`PENALIS_GUARD_VERSION`)
- `readme.txt` — WordPress header & changelog (`Stable tag`)
- `tests/run-tests.php` — Standalone PHP CLI unit tests
- `scripts/deploy-release.sh` — Atomic VPS release swap script (symlinked `mu-plugins/penalis-guard.php -> current/penalis-guard.php`)
- `.github/workflows/ci.yml` — PR/push verification (PHP syntax, unit tests, deploy script syntax, version alignment)
- `.github/workflows/release.yml` — Tag `v*` build, GitHub Release, and VPS deploy

## Verification Gates
Run before committing or tagging a release:
```bash
find . -name '*.php' -exec php -l {} +
php tests/run-tests.php
bash -n scripts/deploy-release.sh
```

## Release Checklist
1. Keep version consistent across `penalis-guard.php` (`Version:` header and `PENALIS_GUARD_VERSION`) and `readme.txt` (`Stable tag:` and `== Changelog ==`).
2. Never commit, push, or touch production unless explicitly requested.
