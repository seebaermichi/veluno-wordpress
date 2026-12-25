<?php
/**
 * What the plugin stores, and the addresses it builds from it.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The connection to one Veluno provider.
 *
 * The plugin stores three options and one transient, nothing else:
 * the provider's id, the default colour, the pending one-time value of
 * "Connect to Veluno", and the cached list of offers.
 */
final class Veluno_Connection {

	const OPTION_PROVIDER = 'veluno_provider';
	const OPTION_COLOR    = 'veluno_color';
	const OPTION_PENDING  = 'veluno_connect_pending';

	/**
	 * How long the one-time value of "Connect to Veluno" stays valid, in seconds.
	 */
	const PENDING_LIFETIME = 900;

	/**
	 * The Veluno server, without a slash at the end.
	 *
	 * `VELUNO_SERVER` in wp-config.php points the plugin at another
	 * installation of Veluno; it exists for development.
	 *
	 * @return string
	 */
	public static function server() {
		$server = defined( 'VELUNO_SERVER' ) && is_string( VELUNO_SERVER ) ? VELUNO_SERVER : '';

		if ( ! preg_match( '~\Ahttps?://[A-Za-z0-9.\-]+(:[0-9]{1,5})?\z~', $server ) ) {
			$server = 'https://veluno.app';
		}

		return $server;
	}

	/**
	 * The id of the connected provider; an empty string when not connected.
	 *
	 * @return string
	 */
	public static function provider() {
		$provider = get_option( self::OPTION_PROVIDER, '' );

		return self::is_id( $provider ) ? strtolower( $provider ) : '';
	}

	/**
	 * Whether `$value` has the form of a Veluno id (a UUID).
	 *
	 * @param mixed $value The value to check.
	 * @return bool
	 */
	public static function is_id( $value ) {
		return is_string( $value )
			&& 1 === preg_match( '/\A[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}\z/', $value );
	}

	/**
	 * The default accent colour as `#RRGGBB`; an empty string for Veluno's own.
	 *
	 * @return string
	 */
	public static function color() {
		return self::clean_color( get_option( self::OPTION_COLOR, '' ) );
	}

	/**
	 * A colour as `#RRGGBB` in lower case; an empty string for anything else.
	 *
	 * @param mixed $value The colour, with or without `#`.
	 * @return string
	 */
	public static function clean_color( $value ) {
		if ( ! is_string( $value ) || 1 !== preg_match( '/\A#?([0-9a-fA-F]{6})\z/', trim( $value ), $parts ) ) {
			return '';
		}

		return '#' . strtolower( $parts[1] );
	}

	/**
	 * The website as Veluno expects it: scheme and host (and port), no path,
	 * even when WordPress lives in a subfolder. Null when the admin is served
	 * from another address than the website, because then the return address
	 * could not be on the same address as the website.
	 *
	 * @return string|null
	 */
	public static function site_origin() {
		$home  = self::origin_of( home_url() );
		$admin = self::origin_of( admin_url() );

		return null !== $home && $home === $admin ? $home : null;
	}

	/**
	 * Scheme, host and port of an address, in lower case and without the
	 * default port, so that both addresses sent to Veluno read the same.
	 *
	 * @param string $url An address.
	 * @return string|null
	 */
	public static function origin_of( $url ) {
		$parts = wp_parse_url( $url );

		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return null;
		}

		$scheme = strtolower( $parts['scheme'] );

		if ( 'http' !== $scheme && 'https' !== $scheme ) {
			return null;
		}

		$origin = $scheme . '://' . strtolower( $parts['host'] );
		$port   = isset( $parts['port'] ) ? (int) $parts['port'] : 0;

		if ( $port > 0 && ! ( 'https' === $scheme && 443 === $port ) && ! ( 'http' === $scheme && 80 === $port ) ) {
			$origin .= ':' . $port;
		}

		return $origin;
	}

	/**
	 * Path and query of an address, to be put behind an origin.
	 *
	 * @param string $url An address.
	 * @return string
	 */
	public static function path_of( $url ) {
		$parts = wp_parse_url( $url );
		$path  = is_array( $parts ) && isset( $parts['path'] ) ? $parts['path'] : '/';

		if ( is_array( $parts ) && isset( $parts['query'] ) && '' !== $parts['query'] ) {
			$path .= '?' . $parts['query'];
		}

		return $path;
	}

	/**
	 * Remember a fresh one-time value for the user who starts "Connect to Veluno".
	 *
	 * @return string 32 characters from A–Z, a–z and 0–9.
	 */
	public static function start_pending() {
		$state = wp_generate_password( 32, false, false );

		update_option(
			self::OPTION_PENDING,
			array(
				'state'   => $state,
				'user'    => get_current_user_id(),
				'expires' => time() + self::PENDING_LIFETIME,
			),
			false
		);

		return $state;
	}

	/**
	 * Whether `$state` is the pending one-time value of the current user.
	 * The value is used up either way: it is good for one return.
	 *
	 * @param string $state The value Veluno handed back.
	 * @return bool
	 */
	public static function redeem_pending( $state ) {
		$pending = get_option( self::OPTION_PENDING );

		delete_option( self::OPTION_PENDING );

		return is_array( $pending )
			&& isset( $pending['state'], $pending['user'], $pending['expires'] )
			&& is_string( $pending['state'] )
			&& 1 === preg_match( '/\A[A-Za-z0-9]{1,64}\z/', $state )
			&& hash_equals( $pending['state'], $state )
			&& get_current_user_id() === (int) $pending['user']
			&& time() <= (int) $pending['expires'];
	}

	/**
	 * Store the provider this website shows.
	 *
	 * @param string $provider The provider's id.
	 * @return void
	 */
	public static function connect( $provider ) {
		update_option( self::OPTION_PROVIDER, strtolower( $provider ), true );
		Veluno_Offers::forget();
	}

	/**
	 * Remove everything the plugin has stored.
	 *
	 * @return void
	 */
	public static function forget() {
		delete_option( self::OPTION_PROVIDER );
		delete_option( self::OPTION_COLOR );
		delete_option( self::OPTION_PENDING );
		Veluno_Offers::forget();
	}
}
