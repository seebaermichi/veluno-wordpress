<?php
/**
 * Settings → Veluno.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The settings page: connect, state of the connection, default colour, disconnect.
 *
 * Connecting runs in the browser of the administrator: the plugin sends them
 * to Veluno with the website's address, a return address in this admin and a
 * one-time value; Veluno sends them back with the provider's id and that
 * value. There is no secret in this exchange: the id of a provider is public.
 */
final class Veluno_Settings {

	const PAGE = 'veluno';

	/**
	 * Hook the page and its actions.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_setting' ) );
		add_action( 'admin_post_veluno_connect', array( __CLASS__, 'start_connect' ) );
		add_action( 'admin_post_veluno_disconnect', array( __CLASS__, 'disconnect' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( VELUNO_PLUGIN_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * The address of the settings page.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'options-general.php?page=' . self::PAGE );
	}

	/**
	 * Add "Veluno" under Settings.
	 *
	 * @return void
	 */
	public static function add_page() {
		$hook = add_options_page(
			__( 'Veluno', 'veluno' ),
			__( 'Veluno', 'veluno' ),
			'manage_options',
			self::PAGE,
			array( __CLASS__, 'render' )
		);

		if ( $hook ) {
			add_action( 'load-' . $hook, array( __CLASS__, 'finish_connect' ) );
		}
	}

	/**
	 * "Settings" in the list of plugins.
	 *
	 * @param array $links The plugin's links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Settings', 'veluno' ) . '</a>' );

		return $links;
	}

	/**
	 * The default colour goes through the Settings API.
	 *
	 * @return void
	 */
	public static function register_setting() {
		register_setting(
			'veluno',
			Veluno_Connection::OPTION_COLOR,
			array(
				'type'              => 'string',
				'sanitize_callback' => array( __CLASS__, 'sanitize_color' ),
				'default'           => '',
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Keep `#RRGGBB` or nothing.
	 *
	 * @param mixed $value What the form sent.
	 * @return string
	 */
	public static function sanitize_color( $value ) {
		$value = is_string( $value ) ? trim( sanitize_text_field( $value ) ) : '';
		$color = Veluno_Connection::clean_color( $value );

		if ( '' !== $value && '' === $color ) {
			add_settings_error(
				'veluno',
				'veluno_color',
				__( 'The colour must have the form #RRGGBB, for example #C9391F. The colour was not changed.', 'veluno' )
			);

			return Veluno_Connection::color();
		}

		return $color;
	}

	/**
	 * "Connect to Veluno": remember a one-time value and send the browser to Veluno.
	 *
	 * @return void
	 */
	public static function start_connect() {
		self::authorize( 'veluno_connect' );

		$site = Veluno_Connection::site_origin();

		if ( null === $site ) {
			self::back_with( 'veluno_address', __( 'The website and its admin are served from different addresses. Veluno can only connect when both use the same address.', 'veluno' ) );
		}

		// The return address is built on the very string sent as `site`, so both read the same.
		$return = $site . Veluno_Connection::path_of(
			add_query_arg(
				array(
					'veluno_return' => '1',
					'_wpnonce'      => wp_create_nonce( 'veluno_return' ),
				),
				self::url()
			)
		);

		$target = Veluno_Connection::server() . '/verbinden/wordpress?' . http_build_query(
			array(
				'site'   => $site,
				'return' => $return,
				'state'  => Veluno_Connection::start_pending(),
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);

		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_veluno' ) );
		wp_safe_redirect( $target );
		exit;
	}

	/**
	 * Let wp_safe_redirect() go to the Veluno server.
	 *
	 * @param array $hosts The allowed hosts.
	 * @return array
	 */
	public static function allow_veluno( $hosts ) {
		$host = wp_parse_url( Veluno_Connection::server(), PHP_URL_HOST );

		if ( is_string( $host ) ) {
			$hosts[] = $host;
		}

		return $hosts;
	}

	/**
	 * The way back from Veluno: take the provider's id only when the one-time
	 * value is the one this user was sent off with.
	 *
	 * @return void
	 */
	public static function finish_connect() {
		if ( ! isset( $_GET['veluno_return'] ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'veluno' ), 403 );
		}

		check_admin_referer( 'veluno_return' );

		$state    = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$provider = isset( $_GET['anbieter'] ) ? sanitize_text_field( wp_unslash( $_GET['anbieter'] ) ) : '';

		// "Cancel" in Veluno comes back without both.
		if ( '' === $state && '' === $provider ) {
			delete_option( Veluno_Connection::OPTION_PENDING );
			wp_safe_redirect( self::url() );
			exit;
		}

		if ( ! Veluno_Connection::redeem_pending( $state ) || ! Veluno_Connection::is_id( $provider ) ) {
			self::back_with( 'veluno_state', __( 'The answer from Veluno does not belong to your last click on "Connect to Veluno", or it came too late. Nothing was changed; please connect again.', 'veluno' ) );
		}

		Veluno_Connection::connect( $provider );

		self::back_with( 'veluno_connected', __( 'This website is now connected to Veluno.', 'veluno' ), 'success' );
	}

	/**
	 * "Disconnect": remove everything the plugin has stored.
	 *
	 * @return void
	 */
	public static function disconnect() {
		self::authorize( 'veluno_disconnect' );

		Veluno_Connection::forget();

		self::back_with( 'veluno_disconnected', __( 'The connection is removed. Blocks and shortcodes show nothing until you connect again.', 'veluno' ), 'success' );
	}

	/**
	 * Only administrators, only with the form's nonce.
	 *
	 * @param string $action The nonce action.
	 * @return void
	 */
	private static function authorize( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'veluno' ), 403 );
		}

		check_admin_referer( $action );
	}

	/**
	 * Go back to the settings page and show one message there.
	 *
	 * @param string $code    A code for the message.
	 * @param string $message The message.
	 * @param string $type    `error` or `success`.
	 * @return void
	 */
	private static function back_with( $code, $message, $type = 'error' ) {
		add_settings_error( 'veluno', $code, $message, $type );
		set_transient( 'settings_errors', get_settings_errors(), 30 );

		wp_safe_redirect( add_query_arg( 'settings-updated', 'true', self::url() ) );
		exit;
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$provider = Veluno_Connection::provider();

		echo '<div class="wrap">';
		echo '<h1>' . esc_html__( 'Veluno', 'veluno' ) . '</h1>';

		if ( '' === $provider ) {
			self::render_connect();
		} else {
			self::render_connected( $provider );
		}

		echo '</div>';
	}

	/**
	 * Not connected: what happens, and the button.
	 *
	 * @return void
	 */
	private static function render_connect() {
		echo '<p>' . esc_html__( 'Show the online booking of your Veluno account on this website. Connecting takes one click: you confirm in Veluno that this website may show your booking, and come straight back here.', 'veluno' ) . '</p>';

		if ( null === Veluno_Connection::site_origin() ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'The website and its admin are served from different addresses. Veluno can only connect when both use the same address.', 'veluno' ) . '</p></div>';

			return;
		}

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="veluno_connect">';
		wp_nonce_field( 'veluno_connect' );
		submit_button( __( 'Connect to Veluno', 'veluno' ), 'primary', 'submit', true );
		echo '</form>';

		echo '<p class="description">';
		echo esc_html(
			sprintf(
				/* translators: 1: address of this website, 2: address of the Veluno server. */
				__( 'Your browser opens %2$s and passes on the address of this website (%1$s), the address of this page for the way back, and a random one-time value that protects it.', 'veluno' ),
				Veluno_Connection::site_origin(),
				Veluno_Connection::server()
			)
		);
		echo ' ';
		printf(
			/* translators: %s: link to veluno.app. */
			esc_html__( 'No Veluno account yet? Create one for free at %s.', 'veluno' ),
			'<a href="' . esc_url( Veluno_Connection::server() . '/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( (string) wp_parse_url( Veluno_Connection::server(), PHP_URL_HOST ) ) . '</a>'
		);
		echo '</p>';
	}

	/**
	 * Connected: state, offers, colour, disconnect.
	 *
	 * @param string $provider The provider's id.
	 * @return void
	 */
	private static function render_connected( $provider ) {
		$offers = Veluno_Offers::get();

		echo '<h2>' . esc_html__( 'Connection', 'veluno' ) . '</h2>';

		if ( 'ok' === $offers['status'] ) {
			echo '<p>';
			echo wp_kses(
				sprintf(
					/* translators: %s: name of the provider in Veluno. */
					__( 'Connected to %s.', 'veluno' ),
					'<strong>' . esc_html( '' !== $offers['name'] ? $offers['name'] : $provider ) . '</strong>'
				),
				array( 'strong' => array() )
			);
			echo '</p>';
		} elseif ( 'unknown' === $offers['status'] ) {
			echo '<div class="notice notice-error inline"><p>' . esc_html__( 'Veluno does not know the connected provider any more. Disconnect and connect again.', 'veluno' ) . '</p></div>';
		} else {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Connected, but Veluno did not answer just now. The booking on your pages is not affected; the list of offers will be read again in a minute.', 'veluno' ) . '</p></div>';
		}

		if ( 'ok' === $offers['status'] && ! $offers['embedding'] ) {
			echo '<div class="notice notice-warning inline"><p>';
			echo esc_html__( 'Your Veluno plan does not include embedding. Until you change the plan, your pages show a button that leads to your booking page at Veluno instead of the booking itself.', 'veluno' );
			echo ' <a href="' . esc_url( Veluno_Connection::server() . '/anbieter/' . rawurlencode( $provider ) . '/tarif' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'View plans', 'veluno' ) . '</a>';
			echo '</p></div>';
		}

		if ( 'ok' === $offers['status'] ) {
			echo '<h2>' . esc_html__( 'Offers', 'veluno' ) . '</h2>';

			if ( array() === $offers['offers'] ) {
				echo '<p>' . esc_html__( 'No offer can be booked at the moment. Publish an offer in Veluno, and it appears here within a few minutes.', 'veluno' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'Add the block "Veluno Booking" to a page, or use a shortcode. Without an offer the booking starts with the choice of all offers.', 'veluno' ) . '</p>';
				echo '<table class="widefat striped" style="max-width:860px"><thead><tr>';
				echo '<th scope="col">' . esc_html__( 'Offer', 'veluno' ) . '</th>';
				echo '<th scope="col">' . esc_html__( 'Shortcode', 'veluno' ) . '</th>';
				echo '</tr></thead><tbody>';
				echo '<tr><td>' . esc_html__( 'All offers', 'veluno' ) . '</td><td><code>[veluno]</code></td></tr>';

				foreach ( $offers['offers'] as $offer ) {
					echo '<tr><td>' . esc_html( $offer['title'] ) . '</td><td><code>' . esc_html( '[veluno angebot="' . $offer['id'] . '"]' ) . '</code></td></tr>';
				}

				echo '</tbody></table>';
				echo '<p class="description">' . wp_kses(
					__( 'As a button that opens the booking over the page: <code>[veluno modus="knopf" text="Book now"]</code>. With its own colour: <code>[veluno farbe="#C9391F"]</code>.', 'veluno' ),
					array( 'code' => array() )
				) . '</p>';
			}
		}

		echo '<h2>' . esc_html__( 'Default colour', 'veluno' ) . '</h2>';
		echo '<form method="post" action="' . esc_url( admin_url( 'options.php' ) ) . '">';
		settings_fields( 'veluno' );
		echo '<p><label for="veluno_color">' . esc_html__( 'Accent colour of the booking and the button, as #RRGGBB. Leave empty for the colour of Veluno.', 'veluno' ) . '</label></p>';
		echo '<p><input type="text" id="veluno_color" name="' . esc_attr( Veluno_Connection::OPTION_COLOR ) . '" value="' . esc_attr( Veluno_Connection::color() ) . '" class="regular-text code" maxlength="7" placeholder="#C9391F" pattern="#?[0-9a-fA-F]{6}"></p>';
		submit_button( __( 'Save colour', 'veluno' ), 'secondary', 'submit', true );
		echo '</form>';

		echo '<h2>' . esc_html__( 'Disconnect', 'veluno' ) . '</h2>';
		echo '<p>' . esc_html__( 'Removes the connection and all settings of this plugin from WordPress. Blocks and shortcodes then show nothing. In Veluno this website stays on the list of allowed websites until you remove it there under "Embed".', 'veluno' ) . '</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		echo '<input type="hidden" name="action" value="veluno_disconnect">';
		wp_nonce_field( 'veluno_disconnect' );
		submit_button( __( 'Disconnect', 'veluno' ), 'delete', 'submit', true );
		echo '</form>';
	}
}
