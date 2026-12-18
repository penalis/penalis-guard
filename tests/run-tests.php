<?php
/**
 * Standalone PHP unit tests for Penalis Guard.
 *
 * Run via: `php tests/run-tests.php`
 *
 * @package Penalis_Guard
 */

define( 'ABSPATH', __DIR__ . '/../' );

$GLOBALS['penalis_guard_test_filters'] = array();
$GLOBALS['penalis_guard_test_active']  = array( 'penalis-platform/penalis-platform.php' );

if ( ! function_exists( '__return_false' ) ) {
	function __return_false() {
		return false;
	}
}

if ( ! function_exists( 'add_filter' ) ) {
	function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
		$GLOBALS['penalis_guard_test_filters'][ $hook ][ $priority ][] = $callback;
		return true;
	}
}

if ( ! function_exists( 'is_plugin_active' ) ) {
	function is_plugin_active( $plugin_file ) {
		return in_array( $plugin_file, $GLOBALS['penalis_guard_test_active'], true );
	}
}

require_once __DIR__ . '/../penalis-guard.php';

$passed = 0;
$failed = 0;

function assert_true( $condition, $message ) {
	global $passed, $failed;
	if ( $condition ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$message}\n" );
	}
}

function assert_same( $expected, $actual, $message ) {
	if ( $expected === $actual ) {
		assert_true( true, $message );
		return;
	}

	assert_true(
		false,
		sprintf( '%s (expected %s, got %s)', $message, var_export( $expected, true ), var_export( $actual, true ) )
	);
}

// 1. Default basenames before constants are defined.
assert_same(
	array(
		'penalis-platform/penalis-platform.php',
		'penalis-login/penalis-login.php',
		'penalis-event/penalis-event.php',
		'penalis-emailer/penalis-emailer.php',
		'penalis-notes/penalis-notes.php',
		'penalis-media/penalis-media.php',
	),
	penalis_guard_target_basenames(),
	'Uses default plugin basenames when *_BASENAME constants are not defined'
);

// 2. Respects *_BASENAME constants when defined.
define( 'PENALIS_EMAILER_BASENAME', 'custom-emailer/penalis-emailer.php' );
assert_true( penalis_guard_is_protected_plugin( 'custom-emailer/penalis-emailer.php' ), 'Matches custom PENALIS_EMAILER_BASENAME constant' );
define( 'PENALIS_NOTES_BASENAME', 'custom-notes/penalis-notes.php' );
assert_true( penalis_guard_is_protected_plugin( 'custom-notes/penalis-notes.php' ), 'Matches custom PENALIS_NOTES_BASENAME constant' );
define( 'PENALIS_MEDIA_BASENAME', 'custom-media/penalis-media.php' );
assert_true( penalis_guard_is_protected_plugin( 'custom-media/penalis-media.php' ), 'Matches custom PENALIS_MEDIA_BASENAME constant' );
assert_true( ! penalis_guard_is_protected_plugin( 'hello-dolly/hello.php' ), 'Does not match unrelated plugins' );

// 3. map_meta_cap blocks deactivate_plugin for protected plugins.
$map_cb = $GLOBALS['penalis_guard_test_filters']['map_meta_cap'][10][0];
assert_same(
	array( 'activate_plugins', 'do_not_allow' ),
	$map_cb( array( 'activate_plugins' ), 'deactivate_plugin', 1, array( 'penalis-platform/penalis-platform.php' ) ),
	'Appends do_not_allow when deactivating a protected plugin'
);
assert_same(
	array( 'activate_plugins' ),
	$map_cb( array( 'activate_plugins' ), 'deactivate_plugin', 1, array( 'hello-dolly/hello.php' ) ),
	'Leaves unrelated plugin deactivation untouched'
);
assert_same(
	array( 'edit_posts' ),
	$map_cb( array( 'edit_posts' ), 'edit_post', 1, array( 'penalis-platform/penalis-platform.php' ) ),
	'Leaves unrelated capabilities untouched'
);

// 4. plugin_action_links injects protected label when active.
$links_cb = $GLOBALS['penalis_guard_test_filters']['plugin_action_links'][10][0];
$actions  = $links_cb( array( 'settings' => '<a>Settings</a>' ), 'penalis-platform/penalis-platform.php' );
assert_true( isset( $actions['penalis_locked'] ), 'Adds Protected core plugin label for active protected plugin' );
$other_actions = $links_cb( array( 'deactivate' => '<a>Deactivate</a>' ), 'hello-dolly/hello.php' );
assert_true( ! isset( $other_actions['penalis_locked'] ), 'Does not modify links for unrelated plugin' );

// 5. XML-RPC & Application Passwords safety-net filters.
assert_true( isset( $GLOBALS['penalis_guard_test_filters']['xmlrpc_enabled'][99] ), 'Registers xmlrpc_enabled filter' );
assert_true( isset( $GLOBALS['penalis_guard_test_filters']['xmlrpc_methods'][99] ), 'Registers xmlrpc_methods filter' );
assert_true( isset( $GLOBALS['penalis_guard_test_filters']['wp_is_application_passwords_available'][99] ), 'Registers wp_is_application_passwords_available filter' );
$xmlrpc_enabled_cb = $GLOBALS['penalis_guard_test_filters']['xmlrpc_enabled'][99][0];
$xmlrpc_methods_cb = $GLOBALS['penalis_guard_test_filters']['xmlrpc_methods'][99][0];
$app_pw_cb         = $GLOBALS['penalis_guard_test_filters']['wp_is_application_passwords_available'][99][0];
assert_same( false, $xmlrpc_enabled_cb( true ), 'xmlrpc_enabled returns false' );
assert_same( array(), $xmlrpc_methods_cb( array( 'demo.sayHello' => 'cb' ) ), 'xmlrpc_methods returns empty array' );
assert_same( false, $app_pw_cb( true ), 'wp_is_application_passwords_available returns false' );

echo sprintf( "Penalis Guard tests: %d passed, %d failed\n", $passed, $failed );
exit( $failed > 0 ? 1 : 0 );
