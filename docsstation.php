<?php
/**
 * Plugin Name:       Docs Station
 * Plugin URI:        https://wordpress.org/plugins/docsstation/
 * Description:       Publish searchable documentation with categories, responsive reading pages, navigation, and a personal learning dashboard.
 * Version:           1.5.0
 * Requires at least: 5.2
 * Requires PHP:      7.4
 * Author:            DocsStation
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       docsstation
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'DOCSSTATION_VERSION', '1.5.0' );
define( 'DOCSSTATION_FILE', __FILE__ );
define( 'DOCSSTATION_DIR', plugin_dir_path( __FILE__ ) );
define( 'DOCSSTATION_URL', plugin_dir_url( __FILE__ ) );

require_once DOCSSTATION_DIR . 'includes/class-docsstation-post-types.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-frontend.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-admin.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-betterdocs-importer.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-learning.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-blocks.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-highlights.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-feedback.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-analytics.php';
require_once DOCSSTATION_DIR . 'includes/class-docsstation-privacy.php';

register_activation_hook( __FILE__, 'docsstation_activate' );
register_deactivation_hook( __FILE__, 'docsstation_deactivate' );

function docsstation_requirements_met() {
	return version_compare( PHP_VERSION, '7.4', '>=' ) && version_compare( get_bloginfo( 'version' ), '5.2', '>=' );
}

function docsstation_requirements_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	printf(
		'<div class="notice notice-error"><p>%s</p></div>',
		esc_html__( 'DocsStation requires WordPress 5.2 or higher and PHP 7.4 or higher.', 'docsstation' )
	);
}

function docsstation_activate() {
	if ( ! docsstation_requirements_met() ) {
		return;
	}
	DocsStation_Post_Types::register();
	flush_rewrite_rules();
}

function docsstation_deactivate() {
	flush_rewrite_rules();
}

function docsstation_bootstrap() {
	if ( ! docsstation_requirements_met() ) {
		add_action( 'admin_notices', 'docsstation_requirements_notice' );
		return;
	}

	DocsStation_Post_Types::register_hooks();
	DocsStation_Frontend::register_hooks();
	DocsStation_Learning::register_hooks();
	DocsStation_Blocks::register_hooks();
	DocsStation_Highlights::register_hooks();
	DocsStation_Feedback::register_hooks();
	DocsStation_Analytics::register_hooks();
	DocsStation_Privacy::register_hooks();

	if ( is_admin() ) {
		DocsStation_Admin::register_hooks();
		DocsStation_BetterDocs_Importer::register_hooks();
	}
}

add_action( 'plugins_loaded', 'docsstation_bootstrap' );
