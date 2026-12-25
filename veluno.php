<?php
/**
 * Plugin Name:       Veluno – Online-Terminbuchung
 * Plugin URI:        https://veluno.app/
 * Description:       Shows the online booking of your Veluno account on your website: as a block or shortcode, embedded in the page or behind a button.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      7.4
 * Author:            Veluno
 * Author URI:        https://veluno.app/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       veluno
 * Domain Path:       /languages
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VELUNO_VERSION', '1.0.0' );
define( 'VELUNO_PLUGIN_FILE', __FILE__ );
define( 'VELUNO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-connection.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-offers.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-embed.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-settings.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-privacy.php';

/**
 * Load the translation that ships with the plugin (German).
 *
 * WordPress finds translations from wordpress.org on its own, but older
 * versions (seen with 6.3 to 6.7) do not look into the plugin's own folder.
 * For locales the plugin has no file for, nothing is loaded here and WordPress goes on as usual.
 *
 * @return void
 */
function veluno_load_bundled_translation() {
	$veluno_mofile = VELUNO_PLUGIN_DIR . 'languages/veluno-' . determine_locale() . '.mo';

	if ( is_readable( $veluno_mofile ) ) {
		load_textdomain( 'veluno', $veluno_mofile );
	}
}
add_action( 'init', 'veluno_load_bundled_translation', 1 );

Veluno_Offers::register();
Veluno_Embed::register();
Veluno_Settings::register();
Veluno_Privacy::register();
