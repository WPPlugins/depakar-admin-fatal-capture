<?php
/**
 * Settings / options helpers.
 *
 * @package depakar-admin-fatal-capture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Depakar_AFC_Settings
 */
class Depakar_AFC_Settings {

	const OPTION_SETTINGS = 'depakar_afc_settings';
	const OPTION_LAST     = 'depakar_afc_last';
	const OPTION_HISTORY  = 'depakar_afc_history';

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'            => 0,
			'email_notify'       => 0,
			'include_user_email' => 0,
			'history_limit'      => 10,
		);
	}

	/**
	 * Get settings with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$stored = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), $stored );
	}

	/**
	 * Whether capture is enabled.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$settings = self::get();
		return ! empty( $settings['enabled'] );
	}

	/**
	 * Sanitize and save settings from form input.
	 *
	 * @param array $input Raw input.
	 * @return array Saved settings.
	 */
	public static function save( $input ) {
		$defaults = self::defaults();
		$clean    = array(
			'enabled'            => empty( $input['enabled'] ) ? 0 : 1,
			'email_notify'       => empty( $input['email_notify'] ) ? 0 : 1,
			'include_user_email' => empty( $input['include_user_email'] ) ? 0 : 1,
			'history_limit'      => isset( $input['history_limit'] ) ? (int) $input['history_limit'] : $defaults['history_limit'],
		);

		if ( $clean['history_limit'] < 1 ) {
			$clean['history_limit'] = 1;
		}
		if ( $clean['history_limit'] > 25 ) {
			$clean['history_limit'] = 25;
		}

		update_option( self::OPTION_SETTINGS, $clean, false );

		// Trim history if limit was reduced.
		$history = self::get_history();
		if ( count( $history ) > $clean['history_limit'] ) {
			$history = array_slice( $history, 0, $clean['history_limit'] );
			update_option( self::OPTION_HISTORY, $history, false );
		}

		return $clean;
	}

	/**
	 * Last fatal payload.
	 *
	 * @return array|null
	 */
	public static function get_last() {
		$last = get_option( self::OPTION_LAST, null );
		return is_array( $last ) ? $last : null;
	}

	/**
	 * History list.
	 *
	 * @return array
	 */
	public static function get_history() {
		$history = get_option( self::OPTION_HISTORY, array() );
		return is_array( $history ) ? $history : array();
	}

	/**
	 * Persist a fatal payload.
	 *
	 * @param array $payload Capture data.
	 */
	public static function store_payload( array $payload ) {
		$settings = self::get();
		$limit    = isset( $settings['history_limit'] ) ? (int) $settings['history_limit'] : 10;
		if ( $limit < 1 ) {
			$limit = 1;
		}
		if ( $limit > 25 ) {
			$limit = 25;
		}

		update_option( self::OPTION_LAST, $payload, false );

		$history = self::get_history();
		array_unshift( $history, $payload );
		$history = array_slice( $history, 0, $limit );
		update_option( self::OPTION_HISTORY, $history, false );
	}

	/**
	 * Clear last + history.
	 */
	public static function clear_all() {
		delete_option( self::OPTION_LAST );
		delete_option( self::OPTION_HISTORY );
	}
}
