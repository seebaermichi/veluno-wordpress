<?php
/**
 * Block and shortcode.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The booking in a page: the block "Veluno Booking" and the shortcode
 * `[veluno]` print the same element, and the plugin's own loader
 * (assets/js/loader.js) turns it into the frame or the button.
 */
final class Veluno_Embed {

	const LOADER_HANDLE = 'veluno-loader';

	/**
	 * Hook block, shortcode and loader.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'init', array( __CLASS__, 'on_init' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'editor_data' ) );
	}

	/**
	 * Register the loader, the block and the shortcode.
	 *
	 * @return void
	 */
	public static function on_init() {
		wp_register_script(
			self::LOADER_HANDLE,
			plugins_url( 'assets/js/loader.js', VELUNO_PLUGIN_FILE ),
			array(),
			VELUNO_VERSION,
			array(
				'strategy'  => 'defer',
				'in_footer' => true,
			)
		);

		register_block_type(
			VELUNO_PLUGIN_DIR . 'blocks/booking',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
		wp_set_script_translations( 'veluno-booking-editor-script', 'veluno', VELUNO_PLUGIN_DIR . 'languages' );

		add_shortcode( 'veluno', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * What the editor needs besides the list of offers.
	 *
	 * @return void
	 */
	public static function editor_data() {
		wp_add_inline_script(
			'veluno-booking-editor-script',
			'window.velunoEditor = ' . wp_json_encode(
				array(
					'settingsUrl' => current_user_can( 'manage_options' ) ? admin_url( 'options-general.php?page=veluno' ) : '',
					'color'       => Veluno_Connection::color(),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Front end of the block "Veluno Booking".
	 *
	 * @param array $attributes The block's attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		return self::render(
			array(
				'offer' => isset( $attributes['offer'] ) ? $attributes['offer'] : '',
				'mode'  => isset( $attributes['mode'] ) ? $attributes['mode'] : 'frame',
				'text'  => isset( $attributes['text'] ) ? $attributes['text'] : '',
				'color' => isset( $attributes['color'] ) ? $attributes['color'] : '',
			),
			get_block_wrapper_attributes( array( 'class' => 'veluno-booking' ) )
		);
	}

	/**
	 * `[veluno angebot="…" modus="knopf" text="…" farbe="…"]`
	 *
	 * @param array|string $atts The shortcode's attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'angebot' => '',
				'modus'   => '',
				'text'    => '',
				'farbe'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'veluno'
		);

		return self::render(
			array(
				'offer' => $atts['angebot'],
				'mode'  => 'knopf' === strtolower( trim( $atts['modus'] ) ) ? 'button' : 'frame',
				'text'  => $atts['text'],
				'color' => $atts['farbe'],
			)
		);
	}

	/**
	 * The element the loader fills, for block and shortcode alike.
	 *
	 * @param array  $args       `offer` (id), `mode` (`frame` or `button`), `text`, `color`.
	 * @param string $attributes Attributes for the element, already escaped
	 *                           (get_block_wrapper_attributes()); empty for the shortcode.
	 * @return string
	 */
	public static function render( $args, $attributes = '' ) {
		$provider = Veluno_Connection::provider();

		if ( '' === $provider ) {
			if ( ! current_user_can( 'manage_options' ) ) {
				return '';
			}

			return '<p class="veluno-booking-notice">' . esc_html__( 'Veluno: this website is not connected yet. Connect it under Settings → Veluno. Only administrators see this note.', 'veluno' ) . '</p>';
		}

		$offer = isset( $args['offer'] ) && is_string( $args['offer'] ) ? trim( $args['offer'] ) : '';
		$color = Veluno_Connection::clean_color( isset( $args['color'] ) ? $args['color'] : '' );
		$text  = isset( $args['text'] ) && is_string( $args['text'] ) ? sanitize_text_field( $args['text'] ) : '';
		$mode  = isset( $args['mode'] ) && 'button' === $args['mode'] ? 'button' : 'frame';

		if ( '' === $color ) {
			$color = Veluno_Connection::color();
		}

		if ( '' === $text ) {
			$text = __( 'Book an appointment', 'veluno' );
		}

		wp_enqueue_script( self::LOADER_HANDLE );

		$html = '<div ' . ( '' !== $attributes ? $attributes : 'class="veluno-booking"' );

		$html .= ' data-veluno-server="' . esc_url( Veluno_Connection::server() ) . '"';
		$html .= ' data-veluno-anbieter="' . esc_attr( $provider ) . '"';

		if ( Veluno_Connection::is_id( $offer ) ) {
			$html .= ' data-veluno-angebot="' . esc_attr( strtolower( $offer ) ) . '"';
		}

		if ( '' !== $color ) {
			$html .= ' data-veluno-farbe="' . esc_attr( $color ) . '"';
		}

		if ( 'button' === $mode ) {
			$html .= ' data-veluno-modus="knopf"';
		}

		$html .= ' data-veluno-text="' . esc_attr( $text ) . '"';
		$html .= ' data-veluno-schliessen="' . esc_attr__( 'Close', 'veluno' ) . '"';

		return $html . '></div>';
	}
}
