<?php
/** Protect a legacy installation that uses the same tables. */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
if ( is_file( WP_PLUGIN_DIR . '/esalat-kala/esalat-kala.php' ) ) {
	return;
}
require_once __DIR__ . '/includes/class-installer.php';
AK_Installer::uninstall();
