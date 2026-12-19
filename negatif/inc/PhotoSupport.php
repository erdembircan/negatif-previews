<?php
/**
 * Tells the plugin that the theme presents photos itself.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Declares the theme's support for Negatif Photos, as the plugin's contract asks of a theme that has its own single photo template. The plugin then leaves a photo's content to the theme: it prints only the password form of a protected photo, and the template prints the rest.
 */
final class PhotoSupport {

	/**
	 * The feature the theme declares.
	 *
	 * @var string
	 */
	public const FEATURE = 'negatif-photos';

	/**
	 * Hooks the declaration into WordPress.
	 */
	public function register(): void {
		add_action( 'after_setup_theme', array( $this, 'declare_support' ) );
	}

	/**
	 * Declares the theme's support for the plugin's photos.
	 */
	public function declare_support(): void {
		add_theme_support( self::FEATURE );
	}
}
