<?php
/**
 * Start-up: loads the modules, translations and the activation routine.
 * Kept apart from the main file so that a second copy (free and Pro both
 * installed) never declares the same functions twice.
 *
 * @package IacloudGeo
 */

defined( 'ABSPATH' ) || exit;

/**
 * Starts the plugin.
 */
function iacaiv_boot() {
	IACAIV_Bots::init();
	IACAIV_Inspector::init();
	IACAIV_Business::init();
	IACAIV_Questions::init();
	IACAIV_Visits::init();
	IACAIV_Metabox::init();
	IACAIV_Admin::init();
}
add_action( 'plugins_loaded', 'iacaiv_boot' );

/**
 * Loads the bundled translations (English and Spanish ship with the plugin).
 */
function iacaiv_load_textdomain() {
	// Translations from translate.wordpress.org load on their own; this is the
	// fallback for the files bundled in /languages.
	$mofile = IACAIV_DIR . 'languages/iacloud-geo-' . determine_locale() . '.mo';
	if ( ! is_textdomain_loaded( 'iacloud-geo' ) && is_readable( $mofile ) ) {
		load_textdomain( 'iacloud-geo', $mofile );
	}
}
add_action( 'init', 'iacaiv_load_textdomain' );

/**
 * On activation: creates the visits table.
 */
function iacaiv_activate() {
	IACAIV_Visits::install();
}
register_activation_hook( IACAIV_FILE, 'iacaiv_activate' );

/**
 * Cleans up everything when the plugin is deleted (Freemius "after_uninstall",
 * because Freemius does not allow an uninstall.php file).
 */
function iacaiv_uninstall_cleanup() {
	global $wpdb;
	foreach ( array( 'iacaiv_settings', 'iacaiv_answers', 'iacaiv_home_inspection', 'iacaiv_db_version', 'iacaiv_crawl_db_version', 'iacaiv_ip_lists' ) as $option ) {
		delete_option( $option );
	}
	delete_post_meta_by_key( '_iacaiv_inspection' );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Own tables, removed on uninstall.
	$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}iacaiv_visits, {$wpdb->prefix}iacaiv_crawls" );
}
iacaiv_fs()->add_action( 'after_uninstall', 'iacaiv_uninstall_cleanup' );
