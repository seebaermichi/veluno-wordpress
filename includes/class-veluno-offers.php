<?php
/**
 * The offers of the connected provider.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads the list of offers from Veluno, from this server, and keeps it for a
 * few minutes. Veluno answers 60 requests per minute and address; the cache
 * keeps the plugin far below that, also after a failure.
 */
final class Veluno_Offers {

	const TRANSIENT = 'veluno_offers';

	/**
	 * How long a list is kept, in seconds.
	 */
	const LIFETIME = 300;

	/**
	 * How long a failure is kept, in seconds, before Veluno is asked again.
	 */
	const FAILURE_LIFETIME = 60;

	/**
	 * Hook the REST route for the editor.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
	}

	/**
	 * `GET /wp-json/veluno/v1/offers`, for users who may edit posts.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			'veluno/v1',
			'/offers',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_response' ),
				'permission_callback' => static function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}

	/**
	 * The list as the editor reads it.
	 *
	 * @return WP_REST_Response
	 */
	public static function rest_response() {
		return rest_ensure_response( self::get() );
	}

	/**
	 * The provider's name, whether its plan includes embedding, and its offers.
	 *
	 * @return array{connected: bool, status: string, name: string, embedding: bool, offers: array<int, array{id: string, title: string}>}
	 *               `status` is `ok`, `not_connected`, `unknown` (Veluno does not know the
	 *               provider any more) or `unreachable`.
	 */
	public static function get() {
		$provider = Veluno_Connection::provider();

		if ( '' === $provider ) {
			return self::result( false, 'not_connected' );
		}

		$cached = get_transient( self::TRANSIENT );

		if ( is_array( $cached ) && isset( $cached['provider'], $cached['result'] ) && $cached['provider'] === $provider && is_array( $cached['result'] ) ) {
			return $cached['result'];
		}

		$result = self::fetch( $provider );

		set_transient(
			self::TRANSIENT,
			array(
				'provider' => $provider,
				'result'   => $result,
			),
			'ok' === $result['status'] ? self::LIFETIME : self::FAILURE_LIFETIME
		);

		return $result;
	}

	/**
	 * Drop the cached list.
	 *
	 * @return void
	 */
	public static function forget() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Ask Veluno. Fields this version does not know are ignored.
	 *
	 * @param string $provider The provider's id.
	 * @return array The result, see get().
	 */
	private static function fetch( $provider ) {
		$response = wp_remote_get(
			Veluno_Connection::server() . '/rahmen/' . rawurlencode( $provider ) . '/angebote.json',
			array(
				'timeout'     => 5,
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return self::result( true, 'unreachable' );
		}

		$code = (int) wp_remote_retrieve_response_code( $response );

		if ( 404 === $code ) {
			return self::result( true, 'unknown' );
		}

		$data = 200 === $code ? json_decode( wp_remote_retrieve_body( $response ), true ) : null;

		if ( ! is_array( $data ) ) {
			return self::result( true, 'unreachable' );
		}

		$offers = array();

		if ( isset( $data['angebote'] ) && is_array( $data['angebote'] ) ) {
			foreach ( $data['angebote'] as $offer ) {
				if ( ! is_array( $offer ) || ! isset( $offer['kennung'], $offer['titel'] ) || ! Veluno_Connection::is_id( $offer['kennung'] ) || ! is_string( $offer['titel'] ) ) {
					continue;
				}

				$offers[] = array(
					'id'    => strtolower( $offer['kennung'] ),
					'title' => sanitize_text_field( $offer['titel'] ),
				);
			}
		}

		return self::result(
			true,
			'ok',
			isset( $data['name'] ) && is_string( $data['name'] ) ? sanitize_text_field( $data['name'] ) : '',
			! isset( $data['einbinden'] ) || false !== $data['einbinden'],
			$offers
		);
	}

	/**
	 * One result in the shape get() returns.
	 *
	 * @param bool   $connected Whether a provider is connected.
	 * @param string $status    See get().
	 * @param string $name      The provider's name.
	 * @param bool   $embedding Whether the plan includes embedding.
	 * @param array  $offers    The offers.
	 * @return array
	 */
	private static function result( $connected, $status, $name = '', $embedding = true, $offers = array() ) {
		return array(
			'connected' => $connected,
			'status'    => $status,
			'name'      => $name,
			'embedding' => $embedding,
			'offers'    => $offers,
		);
	}
}
