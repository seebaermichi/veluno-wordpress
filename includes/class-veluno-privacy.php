<?php
/**
 * Suggested text for the privacy policy.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds a suggestion to Settings → Privacy → Policy guide.
 */
final class Veluno_Privacy {

	/**
	 * Hook the suggestion.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_init', array( __CLASS__, 'add_content' ) );
	}

	/**
	 * The suggested text.
	 *
	 * @return void
	 */
	public static function add_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$content  = '<p class="privacy-policy-tutorial">' . esc_html__( 'This plugin shows the online booking of Veluno on your pages in a frame that is loaded from veluno.app. Tell your visitors about it; the following text is a suggestion that you should check and adapt.', 'veluno' ) . '</p>';
		$content .= '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'veluno' ) . '</strong> ';
		$content .= esc_html__( 'For booking appointments online we use the service Veluno (https://veluno.app). The booking is shown in a frame that your browser loads from veluno.app as soon as it comes near the visible part of the page; where we show a button instead, the frame is loaded only after you click the button. When the frame is loaded, Veluno receives your IP address, the address of our website and technical data of your browser. No cookie is set while you choose an offer, a day and a time. Only when you go on to enter your details does Veluno set a cookie that is technically necessary for the booking form. The details you enter (such as name, email address and what you book) are processed by Veluno on our behalf in order to make and manage your booking. Further information: https://veluno.app/data-protection', 'veluno' );
		$content .= '</p>';

		wp_add_privacy_policy_content( __( 'Veluno', 'veluno' ), wp_kses_post( wpautop( $content, false ) ) );
	}
}
