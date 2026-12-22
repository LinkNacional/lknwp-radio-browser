<?php
/**
 * Deactivation feedback form (Plugins screen).
 *
 * Intercepts the "Deactivate" link for Radio Browser Stations, asks why the
 * user is deactivating and — only when the user clicks "Send feedback" — posts
 * the answers to the Link Nacional feedback API.
 *
 * @package    Lknwp_Radio_Browser
 * @subpackage Lknwp_Radio_Browser/admin
 */

namespace Lkn\LKNWP_Radio_Browser\Admin;

class Lknwp_Radio_Browser_Deactivation_Feedback {

	public const AJAX_ACTION   = 'lknwp_radio_browser_deactivation_feedback';
	public const MESSAGE_MAX   = 2000;
	public const API_URL       = 'https://api.linknacional.com/v2/feedback';
	public const FEEDBACK_KEY  = 'NDRjOTY0Y2Q4NWExNzg4ZmI0NmVmNzI2ZWYyYTdhZWQ=';
	public const SCRIPT_HANDLE = 'lknwp-radio-browser-deactivation';
	public const SILENT_TYPE   = 'deactivated_without_feedback';

	/**
	 * Feedback types accepted by the API (`POST /v2/feedback`).
	 *
	 * @return array<string, string>
	 */
	public function get_types() {
		return array(
			'temporary'       => __( 'I am only deactivating temporarily', 'lknwp-radio-browser' ),
			'no_need'         => __( 'I no longer need the plugin', 'lknwp-radio-browser' ),
			'problem'         => __( 'I ran into a problem', 'lknwp-radio-browser' ),
			'missing_feature' => __( 'A feature was missing', 'lknwp-radio-browser' ),
			'other'           => __( 'Other reason', 'lknwp-radio-browser' ),
			'no_opinion'      => __( 'I prefer not to say', 'lknwp-radio-browser' ),
		);
	}

	/**
	 * Enqueue the popup assets, only on the Plugins screen.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 */
	public function enqueue_assets( $hook_suffix ) {
		if ( 'plugins.php' !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style(
			self::SCRIPT_HANDLE,
			LKNWP_RADIO_BROWSER_PLUGIN_URL . 'Admin/css/lknwp-radio-browser-deactivation.css',
			array(),
			LKNWP_RADIO_BROWSER_VERSION
		);

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			LKNWP_RADIO_BROWSER_PLUGIN_URL . 'Admin/js/lknwp-radio-browser-deactivation.js',
			array(),
			LKNWP_RADIO_BROWSER_VERSION,
			true
		);

		wp_localize_script(
			self::SCRIPT_HANDLE,
			'lknwpDeactivation',
			array(
				'ajax_url'     => admin_url( 'admin-ajax.php' ),
				'action'       => self::AJAX_ACTION,
				'nonce'        => wp_create_nonce( self::AJAX_ACTION ),
				'slug'         => LKNWP_RADIO_BROWSER_PLUGIN_NAME,
				'plugin_file'  => plugin_basename( LKNWP_RADIO_BROWSER_PLUGIN_PATH . 'lknwp-radio-browser.php' ),
				'version'      => LKNWP_RADIO_BROWSER_VERSION,
				'site'         => home_url(),
				'submit_text'  => __( 'Send feedback and deactivate', 'lknwp-radio-browser' ),
				'sending_text' => __( 'Sending…', 'lknwp-radio-browser' ),
				'deactivating_text' => __( 'Deactivating…', 'lknwp-radio-browser' ),
				'error_text'   => __( 'Could not send the feedback. You can still deactivate.', 'lknwp-radio-browser' ),
			)
		);
	}

	/**
	 * Render the popup markup in the Plugins screen footer.
	 */
	public function render_popup() {
		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			return;
		}

		$lknwp_radio_data = array(
			'types'       => $this->get_types(),
			'message_max' => self::MESSAGE_MAX,
		);

		require LKNWP_RADIO_BROWSER_PLUGIN_PATH . 'Admin/partials/lknwp-radio-browser-deactivation.php';
	}

	/**
	 * Ajax handler: send the feedback to the Link Nacional API.
	 *
	 * The deactivation itself never depends on this request: the popup proceeds
	 * even when the API is unreachable.
	 */
	public function submit_ajax() {
		check_ajax_referer( self::AJAX_ACTION, 'nonce' );

		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			wp_send_json_error( array( 'message' => __( 'Insufficient permissions', 'lknwp-radio-browser' ) ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce checked above with check_ajax_referer().
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : '';
		$message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) ) : '';
		$email = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		/* "Deactivated without feedback" is not a choice in the popup: it is only
		   sent by the skip button, so it is accepted here but kept out of get_types(). */
		if ( self::SILENT_TYPE !== $type && ! array_key_exists( $type, $this->get_types() ) ) {
			wp_send_json_error( array( 'message' => __( 'Invalid reason', 'lknwp-radio-browser' ) ), 400 );
		}

		$message = trim( $message );
		if ( function_exists( 'mb_substr' ) ) {
			$message = mb_substr( $message, 0, self::MESSAGE_MAX );
		} else {
			$message = substr( $message, 0, self::MESSAGE_MAX );
		}

		if ( '' !== $email && ! is_email( $email ) ) {
			$email = '';
		}

		$payload = array(
			'slug'    => LKNWP_RADIO_BROWSER_PLUGIN_NAME,
			'type'    => $type,
			'message' => $message,
			'email'   => $email,
			'version' => LKNWP_RADIO_BROWSER_VERSION,
			'site'    => home_url(),
		);

		$response = wp_remote_post(
			self::API_URL,
			array(
				'timeout' => 5,
				'headers' => array(
					'Content-Type'      => 'application/json',
					'Accept'            => 'application/json',
					'X-LN-Feedback-Key' => self::FEEDBACK_KEY,
				),
				'body'    => wp_json_encode( $payload ),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not send the feedback', 'lknwp-radio-browser' ) ) );
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! is_array( $body ) || empty( $body['status'] ) ) {
			wp_send_json_error( array( 'message' => __( 'Could not send the feedback', 'lknwp-radio-browser' ) ) );
		}

		wp_send_json_success( array( 'message' => __( 'Thank you for the feedback', 'lknwp-radio-browser' ) ) );
	}
}
