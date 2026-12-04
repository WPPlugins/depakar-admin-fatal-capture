<?php
/**
 * Tools → Admin Fatal Capture UI.
 *
 * @package depakar-admin-fatal-capture
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class Depakar_AFC_Admin_Page
 */
class Depakar_AFC_Admin_Page {

	const PAGE_SLUG = 'depakar-admin-fatal-capture';

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'register_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_notices', array( __CLASS__, 'active_notice' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
	}

	/**
	 * Page-only script (no inline handlers).
	 *
	 * @param string $hook Current admin page hook.
	 */
	public static function enqueue_assets( $hook ) {
		if ( 'tools_page_' . self::PAGE_SLUG !== $hook ) {
			return;
		}

		$handle = 'depakar-afc-admin';
		$src    = DEPAKAR_AFC_URL . 'assets/admin.js';
		$ver    = DEPAKAR_AFC_VERSION;

		wp_enqueue_script( $handle, $src, array(), $ver, true );
		wp_localize_script(
			$handle,
			'depakarAfcAdmin',
			array(
				'confirmClear' => __( 'Clear all captured fatals?', 'depakar-admin-fatal-capture' ),
			)
		);
	}

	/**
	 * Add Tools submenu.
	 */
	public static function register_menu() {
		add_management_page(
			__( 'Admin Fatal Capture', 'depakar-admin-fatal-capture' ),
			__( 'Admin Fatal Capture', 'depakar-admin-fatal-capture' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Handle save settings / clear history.
	 */
	public static function handle_actions() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( empty( $_POST['depakar_afc_action'] ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['depakar_afc_action'] ) );

		if ( 'save_settings' === $action ) {
			check_admin_referer( 'depakar_afc_save_settings' );
			$input = array(
				'enabled'            => isset( $_POST['depakar_afc']['enabled'] ) ? sanitize_text_field( wp_unslash( $_POST['depakar_afc']['enabled'] ) ) : '',
				'email_notify'       => isset( $_POST['depakar_afc']['email_notify'] ) ? sanitize_text_field( wp_unslash( $_POST['depakar_afc']['email_notify'] ) ) : '',
				'include_user_email' => isset( $_POST['depakar_afc']['include_user_email'] ) ? sanitize_text_field( wp_unslash( $_POST['depakar_afc']['include_user_email'] ) ) : '',
				'history_limit'      => isset( $_POST['depakar_afc']['history_limit'] ) ? absint( wp_unslash( $_POST['depakar_afc']['history_limit'] ) ) : 10,
			);
			Depakar_AFC_Settings::save( $input );
			add_settings_error(
				'depakar_afc',
				'depakar_afc_saved',
				__( 'Settings saved.', 'depakar-admin-fatal-capture' ),
				'success'
			);
			return;
		}

		if ( 'clear_history' === $action ) {
			check_admin_referer( 'depakar_afc_clear_history' );
			Depakar_AFC_Settings::clear_all();
			add_settings_error(
				'depakar_afc',
				'depakar_afc_cleared',
				__( 'Captured fatals cleared.', 'depakar-admin-fatal-capture' ),
				'success'
			);
		}
	}

	/**
	 * Large notice while capture is on.
	 */
	public static function active_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! Depakar_AFC_Settings::is_enabled() ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'tools_page_' . self::PAGE_SLUG !== $screen->id ) {
			return;
		}

		echo '<div class="notice notice-warning"><p><strong>';
		echo esc_html__( 'Fatal capture is active.', 'depakar-admin-fatal-capture' );
		echo '</strong> ';
		echo esc_html__( 'Disable it when you finish diagnosing.', 'depakar-admin-fatal-capture' );
		echo '</p></div>';
	}

	/**
	 * Render Tools page.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings = Depakar_AFC_Settings::get();
		$last     = Depakar_AFC_Settings::get_last();
		$history  = Depakar_AFC_Settings::get_history();

		settings_errors( 'depakar_afc' );
		?>
		<div class="wrap">
			<h1><?php echo esc_html__( 'Admin Fatal Capture', 'depakar-admin-fatal-capture' ); ?></h1>

			<div class="card" style="max-width:720px;padding:12px 16px;margin-top:16px;">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'Settings', 'depakar-admin-fatal-capture' ); ?></h2>
				<form method="post" action="">
					<?php wp_nonce_field( 'depakar_afc_save_settings' ); ?>
					<input type="hidden" name="depakar_afc_action" value="save_settings" />
					<table class="form-table" role="presentation">
						<tr>
							<th scope="row"><?php echo esc_html__( 'Enable capture', 'depakar-admin-fatal-capture' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="depakar_afc[enabled]" value="1" <?php checked( ! empty( $settings['enabled'] ) ); ?> />
									<?php echo esc_html__( 'Capture PHP fatals on wp-admin requests', 'depakar-admin-fatal-capture' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Email notify', 'depakar-admin-fatal-capture' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="depakar_afc[email_notify]" value="1" <?php checked( ! empty( $settings['email_notify'] ) ); ?> />
									<?php
									printf(
										/* translators: %s: admin email */
										esc_html__( 'Send an email to %s when a fatal is captured', 'depakar-admin-fatal-capture' ),
										esc_html( (string) get_option( 'admin_email' ) )
									);
									?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><?php echo esc_html__( 'Include user email', 'depakar-admin-fatal-capture' ); ?></th>
							<td>
								<label>
									<input type="checkbox" name="depakar_afc[include_user_email]" value="1" <?php checked( ! empty( $settings['include_user_email'] ) ); ?> />
									<?php echo esc_html__( 'Store the logged-in user email in the capture (off by default)', 'depakar-admin-fatal-capture' ); ?>
								</label>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="depakar_afc_history_limit"><?php echo esc_html__( 'History limit', 'depakar-admin-fatal-capture' ); ?></label></th>
							<td>
								<input type="number" min="1" max="25" id="depakar_afc_history_limit" name="depakar_afc[history_limit]" value="<?php echo esc_attr( (string) (int) $settings['history_limit'] ); ?>" class="small-text" />
								<p class="description"><?php echo esc_html__( 'Number of recent fatals to keep (1–25).', 'depakar-admin-fatal-capture' ); ?></p>
							</td>
						</tr>
					</table>
					<?php submit_button( __( 'Save settings', 'depakar-admin-fatal-capture' ) ); ?>
				</form>
			</div>

			<div class="card" style="max-width:960px;padding:12px 16px;margin-top:16px;">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'Last fatal', 'depakar-admin-fatal-capture' ); ?></h2>
				<?php if ( ! $last ) : ?>
					<p><?php echo esc_html__( 'No fatal captured yet.', 'depakar-admin-fatal-capture' ); ?></p>
				<?php else : ?>
					<?php self::render_payload_table( $last ); ?>
					<p>
						<label for="depakar_afc_copy"><strong><?php echo esc_html__( 'Copy details', 'depakar-admin-fatal-capture' ); ?></strong></label>
					</p>
					<textarea id="depakar_afc_copy" class="large-text code" rows="12" readonly><?php echo esc_textarea( Depakar_AFC_Capture::format_plain( $last ) ); ?></textarea>
					<p class="description"><?php echo esc_html__( 'Click the box to select all, then copy.', 'depakar-admin-fatal-capture' ); ?></p>
				<?php endif; ?>
			</div>

			<div class="card" style="max-width:960px;padding:12px 16px;margin-top:16px;">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'Recent history', 'depakar-admin-fatal-capture' ); ?></h2>
				<?php if ( empty( $history ) ) : ?>
					<p><?php echo esc_html__( 'History is empty.', 'depakar-admin-fatal-capture' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php echo esc_html__( 'Time', 'depakar-admin-fatal-capture' ); ?></th>
								<th><?php echo esc_html__( 'Type', 'depakar-admin-fatal-capture' ); ?></th>
								<th><?php echo esc_html__( 'Message', 'depakar-admin-fatal-capture' ); ?></th>
								<th><?php echo esc_html__( 'File', 'depakar-admin-fatal-capture' ); ?></th>
								<th><?php echo esc_html__( 'Line', 'depakar-admin-fatal-capture' ); ?></th>
								<th><?php echo esc_html__( 'User', 'depakar-admin-fatal-capture' ); ?></th>
							</tr>
						</thead>
						<tbody>
						<?php foreach ( $history as $row ) : ?>
							<tr>
								<td><?php echo esc_html( isset( $row['time'] ) ? $row['time'] : '' ); ?></td>
								<td><?php echo esc_html( isset( $row['type'] ) ? $row['type'] : '' ); ?></td>
								<td><?php echo esc_html( isset( $row['message'] ) ? self::truncate( $row['message'], 120 ) : '' ); ?></td>
								<td><code><?php echo esc_html( isset( $row['file'] ) ? self::short_path( $row['file'] ) : '' ); ?></code></td>
								<td><?php echo esc_html( isset( $row['line'] ) ? (string) (int) $row['line'] : '' ); ?></td>
								<td><?php echo esc_html( self::user_label( $row ) ); ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>

				<form id="depakar_afc_clear_form" method="post" action="" style="margin-top:12px;">
					<?php wp_nonce_field( 'depakar_afc_clear_history' ); ?>
					<input type="hidden" name="depakar_afc_action" value="clear_history" />
					<?php submit_button( __( 'Clear history', 'depakar-admin-fatal-capture' ), 'delete', 'submit', false ); ?>
				</form>
			</div>

			<div class="card" style="max-width:720px;padding:12px 16px;margin-top:16px;">
				<h2 style="margin-top:0;"><?php echo esc_html__( 'How to use', 'depakar-admin-fatal-capture' ); ?></h2>
				<ol>
					<li><?php echo esc_html__( 'Enable capture above and save.', 'depakar-admin-fatal-capture' ); ?></li>
					<li><?php echo esc_html__( 'Reproduce the critical error (for example with the affected user role).', 'depakar-admin-fatal-capture' ); ?></li>
					<li><?php echo esc_html__( 'As an Administrator, refresh this page and read the last fatal.', 'depakar-admin-fatal-capture' ); ?></li>
					<li><?php echo esc_html__( 'Disable capture when finished.', 'depakar-admin-fatal-capture' ); ?></li>
				</ol>
			</div>
		</div>
		<?php
	}

	/**
	 * Detail table for one payload.
	 *
	 * @param array $payload Capture data.
	 */
	private static function render_payload_table( array $payload ) {
		$rows = array(
			__( 'Time', 'depakar-admin-fatal-capture' )    => isset( $payload['time'] ) ? $payload['time'] : '',
			__( 'Type', 'depakar-admin-fatal-capture' )    => isset( $payload['type'] ) ? $payload['type'] : '',
			__( 'Message', 'depakar-admin-fatal-capture' ) => isset( $payload['message'] ) ? $payload['message'] : '',
			__( 'File', 'depakar-admin-fatal-capture' )    => isset( $payload['file'] ) ? $payload['file'] : '',
			__( 'Line', 'depakar-admin-fatal-capture' )    => isset( $payload['line'] ) ? (string) (int) $payload['line'] : '',
			__( 'URI', 'depakar-admin-fatal-capture' )     => isset( $payload['uri'] ) ? $payload['uri'] : '',
			__( 'User ID', 'depakar-admin-fatal-capture' ) => isset( $payload['user_id'] ) ? (string) (int) $payload['user_id'] : '0',
			__( 'Login', 'depakar-admin-fatal-capture' )   => isset( $payload['user_login'] ) ? $payload['user_login'] : '',
			__( 'Roles', 'depakar-admin-fatal-capture' )   => ( ! empty( $payload['roles'] ) && is_array( $payload['roles'] ) ) ? implode( ', ', $payload['roles'] ) : '',
			__( 'Memory', 'depakar-admin-fatal-capture' )  => isset( $payload['memory'] ) ? size_format( (int) $payload['memory'] ) : '',
			__( 'PHP', 'depakar-admin-fatal-capture' )     => isset( $payload['php'] ) ? $payload['php'] : '',
		);

		if ( ! empty( $payload['user_email'] ) ) {
			$rows = array_merge(
				array_slice( $rows, 0, 8, true ),
				array( __( 'Email', 'depakar-admin-fatal-capture' ) => $payload['user_email'] ),
				array_slice( $rows, 8, null, true )
			);
		}

		echo '<table class="widefat striped"><tbody>';
		foreach ( $rows as $label => $value ) {
			echo '<tr><th style="width:140px;">' . esc_html( $label ) . '</th><td>';
			if ( __( 'File', 'depakar-admin-fatal-capture' ) === $label || __( 'Message', 'depakar-admin-fatal-capture' ) === $label ) {
				echo '<code style="white-space:pre-wrap;word-break:break-all;">' . esc_html( (string) $value ) . '</code>';
			} else {
				echo esc_html( (string) $value );
			}
			echo '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/**
	 * Truncate string.
	 *
	 * @param string $text   Text.
	 * @param int    $length Max length.
	 * @return string
	 */
	private static function truncate( $text, $length ) {
		$text = (string) $text;
		if ( strlen( $text ) <= $length ) {
			return $text;
		}
		return substr( $text, 0, $length - 1 ) . '…';
	}

	/**
	 * Shorten path for table display.
	 *
	 * @param string $path File path.
	 * @return string
	 */
	private static function short_path( $path ) {
		$path = (string) $path;
		$root = defined( 'ABSPATH' ) ? wp_normalize_path( ABSPATH ) : '';
		$norm = wp_normalize_path( $path );
		if ( $root && 0 === strpos( $norm, $root ) ) {
			return substr( $norm, strlen( $root ) );
		}
		return $path;
	}

	/**
	 * Compact user column.
	 *
	 * @param array $row History row.
	 * @return string
	 */
	private static function user_label( array $row ) {
		$login = isset( $row['user_login'] ) ? $row['user_login'] : '';
		$id    = isset( $row['user_id'] ) ? (int) $row['user_id'] : 0;
		if ( $login === '' && ! $id ) {
			return '-';
		}
		$label = $login !== '' ? $login : ( '#' . $id );
		if ( ! empty( $row['roles'] ) && is_array( $row['roles'] ) ) {
			$label .= ' (' . implode( ', ', $row['roles'] ) . ')';
		}
		return $label;
	}
}
