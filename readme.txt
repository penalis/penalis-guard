=== Penalis Guard ===
Contributors: penalis
Tags: mu-plugin, security, hardening
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 1.4.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

WordPress must-use (MU) plugin protecting core Penalis plugins from accidental wp-admin deactivation and providing baseline XML-RPC and Application Passwords hardening.

== Description ==

`penalis-guard.php` is a lightweight must-use plugin loaded early by WordPress from `wp-content/mu-plugins/penalis-guard.php`.

* Blocks `deactivate_plugin` in `wp-admin` for `penalis-platform`, `penalis-login`, `penalis-event`, `penalis-emailer`, `penalis-notes`, and `penalis-media` (while preserving WP-CLI maintenance bypass).
* Replaces the Deactivate link with a passive "Protected core plugin" badge on the Plugins screen.
* Enforces safety-net filters disabling XML-RPC (`xmlrpc_enabled`, `xmlrpc_methods`) and Application Passwords (`wp_is_application_passwords_available`) even when regular plugins are inactive.

== Changelog ==

= 1.4.0 =
* Protect penalis-media (`PENALIS_MEDIA_BASENAME`) from accidental deactivation in `wp-admin` alongside other core Penalis plugins.
* Add unit test coverage for `PENALIS_MEDIA_BASENAME` and update plugin documentation.

= 1.3.0 =
* Protect penalis-notes (PENALIS_NOTES_BASENAME) from accidental deactivation in wp-admin alongside other core Penalis plugins.
* Add unit test coverage for PENALIS_NOTES_BASENAME and align repository and CI workflow documentation.

= 1.2.0 =
* Add safety-net filters disabling XML-RPC and WordPress Application Passwords.
* Define `PENALIS_GUARD_VERSION` constant and extract into standalone Git repository with CI, tests, and atomic release deploy script.

= 1.1.0 =
* Resolve protected plugin basenames dynamically via `PENALIS_*_BASENAME` constants with default fallbacks.
