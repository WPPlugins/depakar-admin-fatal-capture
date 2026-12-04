<?php
/**
 * Plugin bootstrap.
 *
 * @package depakar-admin-fatal-capture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Depakar_AFC_Plugin
 */
class Depakar_AFC_Plugin {

	/**
	 * Singleton.
	 *
	 * @var Depakar_AFC_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Instance.
	 *
	 * @return Depakar_AFC_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Wire hooks.
	 */
	public function init() {
		Depakar_AFC_Capture::boot();
		Depakar_AFC_Admin_Page::init();
	}
}
