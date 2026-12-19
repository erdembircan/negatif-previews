<?php
/**
 * Plugin Name:       Negatif Photos
 * Description:       Photographs and series for the Negatif theme, each photograph edited as a single print in the block editor, with its camera data read from the file.
 * Version:           1.0.0
 * Requires at least: 7.1
 * Requires PHP:      8.3
 * Author:            Erdem Bircan
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       negatif-photos
 *
 * @package NegatifPhotos
 */

// Stop when the file is loaded outside WordPress.
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/autoload.php';

( new ErdemBircan\NegatifPhotos\Plugin( __FILE__ ) )->register();
