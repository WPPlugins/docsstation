<?php
/**
 * DocsStation uninstall handler.
 *
 * Content and user data are intentionally retained. Data deletion can be
 * added later as an explicit, documented administrator setting.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'docsstation_settings' );
delete_option( 'docsstation_search_terms' );
delete_option( 'docsstation_link_check' );
