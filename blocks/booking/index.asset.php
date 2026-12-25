<?php
/**
 * Dependencies of index.js. The script is written by hand, without a build step.
 *
 * @package Veluno
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	'dependencies' => array( 'wp-api-fetch', 'wp-block-editor', 'wp-blocks', 'wp-components', 'wp-element', 'wp-i18n' ),
	'version'      => '1.0.1',
);
