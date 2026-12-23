<?php
/**
 * Deactivation feedback popup.
 *
 * Pure view: data comes from LknwpRadioBrowserDeactivationFeedback.
 *
 * @var array $lknwp_radio_data Keys: types, message_max.
 *
 * @package Lknwp_Radio_Browser
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div id="lkn-radio-deactivation" class="lkn-radio-deactivation" hidden>
	<div class="lkn-radio-deact-overlay" data-close></div>
	<div class="lkn-radio-deact-dialog" role="dialog" aria-modal="true" aria-labelledby="lkn-radio-deact-title">
		<button type="button" class="lkn-radio-deact-close" data-close aria-label="<?php esc_attr_e( 'Close', 'lknwp-radio-browser' ); ?>">&times;</button>

		<h2 id="lkn-radio-deact-title"><?php esc_html_e( 'Before you go, tell us what happened', 'lknwp-radio-browser' ); ?></h2>
		<p class="lkn-radio-deact-intro"><?php esc_html_e( 'Radio Browser Stations is being deactivated. If you have a minute, tell us why — we read every answer and use it to improve the plugin.', 'lknwp-radio-browser' ); ?></p>

		<form id="lkn-radio-deact-form">
			<fieldset class="lkn-radio-deact-types">
				<legend class="screen-reader-text"><?php esc_html_e( 'Reason for deactivation', 'lknwp-radio-browser' ); ?></legend>
				<?php foreach ( $lknwp_radio_data['types'] as $lknwp_radio_type_key => $lknwp_radio_type_label ) : ?>
					<label class="lkn-radio-deact-option">
						<input type="radio" name="type" value="<?php echo esc_attr( $lknwp_radio_type_key ); ?>" <?php checked( 'no_opinion', $lknwp_radio_type_key ); ?>>
						<span><?php echo esc_html( $lknwp_radio_type_label ); ?></span>
					</label>
				<?php endforeach; ?>
			</fieldset>

			<label class="lkn-radio-deact-field">
				<span><?php esc_html_e( 'What happened? (optional)', 'lknwp-radio-browser' ); ?></span>
				<textarea name="message" rows="4" maxlength="<?php echo esc_attr( $lknwp_radio_data['message_max'] ); ?>" placeholder="<?php esc_attr_e( 'Describe the issue or what was missing…', 'lknwp-radio-browser' ); ?>"></textarea>
			</label>

			<label class="lkn-radio-deact-field">
				<span><?php esc_html_e( 'Email (optional, only if we may reach out)', 'lknwp-radio-browser' ); ?></span>
				<input type="email" name="email" maxlength="255" autocomplete="email">
			</label>

			<p class="lkn-radio-deact-note"><?php esc_html_e( 'The reason, message, email (if provided), plugin version and site URL are sent to the Link Nacional feedback API only when you click “Send feedback”.', 'lknwp-radio-browser' ); ?></p>

			<p class="lkn-radio-deact-error" id="lkn-radio-deact-error" role="alert" hidden></p>

			<div class="lkn-radio-deact-actions">
				<button type="button" class="button" id="lkn-radio-deact-cancel" data-close><?php esc_html_e( 'Cancel', 'lknwp-radio-browser' ); ?></button>
				<button type="button" class="button" id="lkn-radio-deact-skip"><?php esc_html_e( 'Deactivate without feedback', 'lknwp-radio-browser' ); ?></button>
				<button type="submit" class="button button-primary" id="lkn-radio-deact-submit"><?php esc_html_e( 'Send feedback and deactivate', 'lknwp-radio-browser' ); ?></button>
			</div>
		</form>
	</div>
</div>
