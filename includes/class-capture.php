<?php
/**
 * Admin fatal capture via shutdown handler.
 *
 * @package depakar-admin-fatal-capture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Depakar_AFC_Capture
 */
class Depakar_AFC_Capture {

	/**
	 * Fatal error types we store.
	 *
	 * @var int[]
	 */
	private static $fatal_types = array(
		E_ERROR,
		E_PARSE,
		E_CORE_ERROR,
		E_COMPILE_ERROR,
		E_USER_ERROR,
	);

	/**
	 * Register shutdown capture when enabled and in admin.
	 */
	public static function boot() {
		if ( ! Depakar_AFC_Settings::is_enabled() ) {
			return;
		}

		// Admin area only (wp-admin requests).
		if ( ! is_admin() ) {
			return;
		}

		// Skip AJAX heartbeat noise; still capture other admin-ajax fatals.
		register_shutdown_function( array( __CLASS__, 'on_shutdown' ) );
	}

	/**
	 * Shutdown callback.
	 */
	public static function on_shutdown() {
		$error = error_get_last();
		if ( ! is_array( $error ) || empty( $error['type'] ) ) {
			return;
		}

		if ( ! in_array( (int) $error['type'], self::$fatal_types, true ) ) {
			return;
		}

		$settings = Depakar_AFC_Settings::get();
		$payload  = self::build_payload( $error, $settings );

		Depakar_AFC_Settings::store_payload( $payload );

		if ( ! empty( $settings['email_notify'] ) ) {
			self::maybe_email( $payload );
		}
	}

	/**
	 * Build storage payload.
	 *
	 * @param array $error    error_get_last() result.
	 * @param array $settings Plugin settings.
	 * @return array
	 */
	private static function build_payload( array $error, array $settings ) {
		$user_id    = 0;
		$user_login = '';
		$roles      = array();
		$user_email = '';

		if ( function_exists( 'wp_get_current_user' ) ) {
			$user = wp_get_current_user();
			if ( $user && $user->exists() ) {
				$user_id    = (int) $user->ID;
				$user_login = (string) $user->user_login;
				$roles      = is_array( $user->roles ) ? array_values( $user->roles ) : array();
				if ( ! empty( $settings['include_user_email'] ) && ! empty( $user->user_email ) ) {
					$user_email = (string) $user->user_email;
				}
			}
		}

		$uri = '';
		if ( ! empty( $_SERVER['REQUEST_URI'] ) ) {
			$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		}

		$payload = array(
			'time'       => gmdate( 'c' ),
			'type'       => self::type_label( (int) $error['type'] ),
			'type_code'  => (int) $error['type'],
			'message'    => isset( $error['message'] ) ? (string) $error['message'] : '',
			'file'       => isset( $error['file'] ) ? (string) $error['file'] : '',
			'line'       => isset( $error['line'] ) ? (int) $error['line'] : 0,
			'uri'        => $uri,
			'user_id'    => $user_id,
			'user_login' => $user_login,
			'roles'      => $roles,
			'memory'     => function_exists( 'memory_get_peak_usage' ) ? (int) memory_get_peak_usage( true ) : 0,
			'php'        => PHP_VERSION,
		);

		if ( $user_email !== '' ) {
			$payload['user_email'] = $user_email;
		}

		return $payload;
	}

	/**
	 * Human label for error type.
	 *
	 * @param int $type Error type constant.
	 * @return string
	 */
	private static function type_label( $type ) {
		$map = array(
			E_ERROR         => 'E_ERROR',
			E_PARSE         => 'E_PARSE',
			E_CORE_ERROR    => 'E_CORE_ERROR',
			E_COMPILE_ERROR => 'E_COMPILE_ERROR',
			E_USER_ERROR    => 'E_USER_ERROR',
		);
		return isset( $map[ $type ] ) ? $map[ $type ] : 'FATAL_' . $type;
	}

	/**
	 * Optional email to admin_email.
	 *
	 * @param array $payload Capture data.
	 */
	private static function maybe_email( array $payload ) {
		$to = get_option( 'admin_email' );
		if ( ! is_string( $to ) || $to === '' || ! is_email( $to ) ) {
			return;
		}

		$site = wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES );
		/* translators: %s: site name */
		$subject = sprintf( __( '[%s] Admin fatal captured', 'depakar-admin-fatal-capture' ), $site );

		$lines   = array();
		$lines[] = __( 'A PHP fatal was captured on wp-admin.', 'depakar-admin-fatal-capture' );
		$lines[] = '';
		$lines[] = 'Time: ' . ( isset( $payload['time'] ) ? $payload['time'] : '' );
		$lines[] = 'Type: ' . ( isset( $payload['type'] ) ? $payload['type'] : '' );
		$lines[] = 'Message: ' . ( isset( $payload['message'] ) ? $payload['message'] : '' );
		$lines[] = 'File: ' . ( isset( $payload['file'] ) ? $payload['file'] : '' );
		$lines[] = 'Line: ' . ( isset( $payload['line'] ) ? (string) $payload['line'] : '' );
		$lines[] = 'URI: ' . ( isset( $payload['uri'] ) ? $payload['uri'] : '' );
		$lines[] = 'User ID: ' . ( isset( $payload['user_id'] ) ? (string) $payload['user_id'] : '0' );
		$lines[] = 'Login: ' . ( isset( $payload['user_login'] ) ? $payload['user_login'] : '' );
		if ( ! empty( $payload['user_email'] ) ) {
			$lines[] = 'Email: ' . $payload['user_email'];
		}
		$lines[] = 'Roles: ' . ( ! empty( $payload['roles'] ) && is_array( $payload['roles'] ) ? implode( ', ', $payload['roles'] ) : '' );
		$lines[] = '';
		$lines[] = __( 'View details: Tools → Admin Fatal Capture', 'depakar-admin-fatal-capture' );

		$body = implode( "\n", $lines );

		wp_mail( $to, $subject, $body );
	}

	/**
	 * Format payload as plain text for copy box.
	 *
	 * @param array $payload Capture data.
	 * @return string
	 */
	public static function format_plain( array $payload ) {
		$roles = '';
		if ( ! empty( $payload['roles'] ) && is_array( $payload['roles'] ) ) {
			$roles = implode( ', ', $payload['roles'] );
		}

		$lines = array(
			'Time: ' . ( isset( $payload['time'] ) ? $payload['time'] : '' ),
			'Type: ' . ( isset( $payload['type'] ) ? $payload['type'] : '' ),
			'Message: ' . ( isset( $payload['message'] ) ? $payload['message'] : '' ),
			'File: ' . ( isset( $payload['file'] ) ? $payload['file'] : '' ),
			'Line: ' . ( isset( $payload['line'] ) ? (string) $payload['line'] : '' ),
			'URI: ' . ( isset( $payload['uri'] ) ? $payload['uri'] : '' ),
			'User ID: ' . ( isset( $payload['user_id'] ) ? (string) $payload['user_id'] : '0' ),
			'Login: ' . ( isset( $payload['user_login'] ) ? $payload['user_login'] : '' ),
			'Roles: ' . $roles,
			'Memory peak: ' . ( isset( $payload['memory'] ) ? size_format( (int) $payload['memory'] ) : '' ),
			'PHP: ' . ( isset( $payload['php'] ) ? $payload['php'] : '' ),
		);

		if ( ! empty( $payload['user_email'] ) ) {
			array_splice( $lines, 8, 0, array( 'Email: ' . $payload['user_email'] ) );
		}

		return implode( "\n", $lines );
	}
}
