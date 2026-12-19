<?php
/**
 * Negatif's functions and definitions.
 *
 * @package Negatif
 */

// The theme's classes, loaded when first used.
require_once get_template_directory() . '/inc/autoload.php';

$negatif_version = wp_get_theme( get_template() )->get( 'Version' );

( new ErdemBircan\Negatif\Stylesheet(
	get_template_directory_uri() . '/style.css',
	is_string( $negatif_version ) ? $negatif_version : ''
) )->register();

( new ErdemBircan\Negatif\PhotoNavigation(
	get_template_directory() . '/',
	get_template_directory_uri() . '/',
	is_string( $negatif_version ) ? $negatif_version : ''
) )->register();

( new ErdemBircan\Negatif\PhotoSupport() )->register();

( new ErdemBircan\Negatif\PrintRatio() )->register();

$negatif_sheets     = new ErdemBircan\Negatif\SheetSource();
$negatif_front_page = new ErdemBircan\Negatif\FrontPage( $negatif_sheets );

$negatif_front_page->register();

( new ErdemBircan\Negatif\ContactSheetGrid( $negatif_sheets ) )->register();

( new ErdemBircan\Negatif\ContactSheetLoupe(
	get_template_directory() . '/',
	get_template_directory_uri() . '/',
	is_string( $negatif_version ) ? $negatif_version : '',
	$negatif_front_page
) )->register();
