<?php
/**
 * Uninstall: remove all plugin options.
 *
 * @package depakar-admin-fatal-capture
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'depakar_afc_settings' );
delete_option( 'depakar_afc_last' );
delete_option( 'depakar_afc_history' );
