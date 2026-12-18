# Penalis Guard

WordPress must-use (`mu-plugins`) safety-net plugin for the Penalis ecosystem.

## Responsibilities

1. **Core Plugin Deactivation Protection (`wp-admin`):**
   - Blocks `deactivate_plugin` capability checks via `map_meta_cap` for:
     - `penalis-platform/penalis-platform.php` (`PENALIS_PLATFORM_BASENAME`)
     - `penalis-login/penalis-login.php` (`PENALIS_LOGIN_BASENAME`)
     - `penalis-event/penalis-event.php` (`PENALIS_EVENT_BASENAME`)
     - `penalis-emailer/penalis-emailer.php` (`PENALIS_EMAILER_BASENAME`)
     - `penalis-notes/penalis-notes.php` (`PENALIS_NOTES_BASENAME`)
     - `penalis-media/penalis-media.php` (`PENALIS_MEDIA_BASENAME`)
   - Replaces the Deactivate link in **Plugins** with a passive `Protected core plugin` indicator.
   - Allows `WP_CLI` to bypass the guard for scripted/emergency server maintenance.
2. **Baseline Auth Surface Safety Net:**
   - Keeps XML-RPC (`xmlrpc_enabled`, `xmlrpc_methods`) and Application Passwords (`wp_is_application_passwords_available`) disabled at priority `99`, acting as a fail-safe even if `penalis-login` is temporarily inactive.

## Requirements

- WordPress 6.4 or higher
- PHP 8.2 or higher
- No external Composer or Node runtime dependencies

## Installation & Why File Symlink?

WordPress only auto-loads top-level `.php` files inside `wp-content/mu-plugins/` and ignores subdirectories. To preserve atomic directory releases (`<site-base>/releases/penalis-guard/current/`) without copying files manually on production, WordPress loads `penalis-guard.php` via a **file symlink**:

- **Local:**
  ```bash
  ln -sfn <repo-dir>/penalis-guard.php \
    <wp-root>/wp-content/mu-plugins/penalis-guard.php
  ```
- **Production (one-time bootstrap on VPS):**
  ```bash
  sudo -u <deploy-user> mkdir -p <site-base>/releases/penalis-guard/1.2.0
  # Seed initial release files into 1.2.0, then:
  sudo -u <deploy-user> ln -sfn <site-base>/releases/penalis-guard/1.2.0 \
    <site-base>/releases/penalis-guard/current
  sudo ln -sfn <site-base>/releases/penalis-guard/current/penalis-guard.php \
    <site-base>/public/wp-content/mu-plugins/penalis-guard.php
  ```

Once bootstrapped, pushing an annotated version tag (`vX.Y.Z`) builds a release ZIP, creates a GitHub Release, and runs `scripts/deploy-release.sh` over SSH with `flock`, downgrade protection, atomic `current` swap, health check, and automatic rollback.

## Development & Quality Checks

```bash
# PHP syntax lint across shipped & test PHP files
find . -name '*.php' -not -path './.git/*' -print0 | xargs -0 -n1 php -l

# Standalone PHP CLI unit tests
php tests/run-tests.php

# Validate VPS deploy script syntax
bash -n scripts/deploy-release.sh
```

## Documentation

- [**Agent & Developer Orientation**](AGENTS.md) — architecture, protected basename contracts, security invariants, and verification gates.
- [**Changelog**](readme.txt) — release history in WordPress `readme.txt` format.

## License

GPL v2 or later. See [license.txt](./license.txt) for details.
