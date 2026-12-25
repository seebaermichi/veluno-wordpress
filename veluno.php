<?php
/**
 * Plugin Name:       Veluno – Online-Terminbuchung
 * Description:       Shows the online booking of your Veluno account on your website: as a block or shortcode, embedded in the page or behind a button.
 * Version:           1.0.1
 * Requires at least: 6.8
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

define( 'VELUNO_VERSION', '1.0.1' );
define( 'VELUNO_PLUGIN_FILE', __FILE__ );
define( 'VELUNO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-connection.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-offers.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-embed.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-settings.php';
require_once VELUNO_PLUGIN_DIR . 'includes/class-veluno-privacy.php';

Veluno_Offers::register();
Veluno_Embed::register();
Veluno_Settings::register();
Veluno_Privacy::register();
