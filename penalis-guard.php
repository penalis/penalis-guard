<?php
/**
 * Plugin Name: Penalis Guard
 * Description: Prevents core Penalis plugins from being accidentally deactivated via wp-admin and enforces baseline XML-RPC / Application Passwords hardening.
 * Version:     1.4.0
 * Requires at least: 6.4
 * Requires PHP: 8.2
 * Author:      Penalis
 * Author URI:  https://penalis.com
 * License:     GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Penalis_Guard
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PENALIS_GUARD_VERSION', '1.4.0' );

/**
 * Resolve the list of protected plugin basenames.
 *
 * Prefers each plugin's *_BASENAME constant when active so the guard
 * continues to match even if a plugin directory uses a non-default name.
 *
 * @return string[] Plugin basenames relative to the plugins directory.
 */
function penalis_guard_target_basenames() {
	return array(
		defined( 'PENALIS_PLATFORM_BASENAME' ) ? PENALIS_PLATFORM_BASENAME : 'penalis-platform/penalis-platform.php',
		defined( 'PENALIS_LOGIN_BASENAME' ) ? PENALIS_LOGIN_BASENAME : 'penalis-login/penalis-login.php',
		defined( 'PENALIS_EVENT_BASENAME' ) ? PENALIS_EVENT_BASENAME : 'penalis-event/penalis-event.php',
		defined( 'PENALIS_EMAILER_BASENAME' ) ? PENALIS_EMAILER_BASENAME : 'penalis-emailer/penalis-emailer.php',
		defined( 'PENALIS_NOTES_BASENAME' ) ? PENALIS_NOTES_BASENAME : 'penalis-notes/penalis-notes.php',
		defined( 'PENALIS_MEDIA_BASENAME' ) ? PENALIS_MEDIA_BASENAME : 'penalis-media/penalis-media.php',
	);
}

/**
 * Check whether a plugin basename is protected by this guard.
 *
 * @param string $plugin_file Plugin basename relative to the plugins directory.
 * @return bool
 */
function penalis_guard_is_protected_plugin( $plugin_file ) {
	return in_array( $plugin_file, penalis_guard_target_basenames(), true );
}

/**
 * Block deactivation of protected Penalis plugins in wp-admin.
 *
 * Allows WP-CLI to bypass the guard for intentional server-side maintenance.
 */
add_filter(
	'map_meta_cap',
	static function ( $caps, $cap, $user_id, $args ) {
		if ( 'deactivate_plugin' !== $cap ) {
			return $caps;
		}

		// Keep WP-CLI available for emergency or scripted server maintenance.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			return $caps;
		}

		if ( isset( $args[0] ) && penalis_guard_is_protected_plugin( $args[0] ) ) {
			$caps[] = 'do_not_allow';
		}

		return $caps;
	},
	10,
	4
);

/**
 * Replace the missing Deactivate link with a passive status label in Plugins list.
 */
add_filter(
	'plugin_action_links',
	static function ( $actions, $plugin_file ) {
		if ( ! penalis_guard_is_protected_plugin( $plugin_file ) ) {
			return $actions;
		}

		if ( function_exists( 'is_plugin_active' ) && is_plugin_active( $plugin_file ) ) {
			$actions['penalis_locked'] = '<span style="color:#646970;">Protected core plugin</span>';
		}

		return $actions;
	},
	10,
	2
);

/**
 * Safety-net hardening: keep XML-RPC and Application Passwords disabled even
 * if Penalis Login is temporarily inactive.
 */
add_filter( 'xmlrpc_enabled', '__return_false', 99 );
add_filter(
	'xmlrpc_methods',
	static function () {
		return array();
	},
	99
);
add_filter( 'wp_is_application_passwords_available', '__return_false', 99 );
