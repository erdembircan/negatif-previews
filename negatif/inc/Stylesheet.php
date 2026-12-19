<?php
/**
 * The theme's main stylesheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Loads style.css on the front end, where the theme paints its ground, type and colours.
 * The editor keeps WordPress's own canvas.
 */
final class Stylesheet {

	/**
	 * The handle the stylesheet is enqueued under.
	 *
	 * @var string
	 */
	public const HANDLE = 'negatif-style';

	/**
	 * Creates the stylesheet.
	 *
	 * @param string $uri     The stylesheet's URL.
	 * @param string $version The version added to the URL, so browsers fetch the file again when it changes.
	 */
	public function __construct(
		private readonly string $uri,
		private readonly string $version
	) {}

	/**
	 * Hooks the stylesheet into WordPress.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Enqueues the stylesheet on the front end.
	 */
	public function enqueue(): void {
		wp_enqueue_style( self::HANDLE, $this->uri, array(), $this->version );
	}
}
