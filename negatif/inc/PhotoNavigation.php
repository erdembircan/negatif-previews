<?php
/**
 * The script that steps through a series from a photo's page.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Loads the photo navigation script on a photo's page, so a visitor can step to the next and previous frames of its series by click, key or swipe. The page works without it: the arrows are links.
 */
final class PhotoNavigation {

	/**
	 * The handle the script module is enqueued under.
	 *
	 * @var string
	 */
	public const HANDLE = 'negatif-photo-navigation';

	/**
	 * The post type of a photo, which the plugin registers.
	 *
	 * @var string
	 */
	private const POST_TYPE = 'negatif_photo';

	/**
	 * The script's path in the theme's folder.
	 *
	 * @var string
	 */
	private const SCRIPT = 'build/photo-navigation.js';

	/**
	 * The path of the file the build wrote beside the script, with the script's version.
	 *
	 * @var string
	 */
	private const ASSET = 'build/photo-navigation.asset.php';

	/**
	 * Creates the loader.
	 *
	 * @param string $directory The theme's folder, with a trailing slash.
	 * @param string $uri       The theme's URL, with a trailing slash.
	 * @param string $version   The theme's version, used when the build has written none for the script.
	 */
	public function __construct(
		private readonly string $directory,
		private readonly string $uri,
		private readonly string $version
	) {}

	/**
	 * Hooks the loader into the front end.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	/**
	 * Loads the script on a photo's page, and nowhere else.
	 */
	public function enqueue(): void {
		$path = $this->directory . self::ASSET;

		$this->enqueue_for( is_singular( self::POST_TYPE ), is_readable( $path ) ? include $path : null );
	}

	/**
	 * Loads the script when the page is a photo's.
	 *
	 * @param bool  $is_photo Whether the page shows one photo.
	 * @param mixed $asset    What the build wrote in the script's asset file, or null when there is none.
	 */
	public function enqueue_for( bool $is_photo, mixed $asset ): void {
		if ( ! $is_photo ) {
			return;
		}

		wp_enqueue_script_module(
			self::HANDLE,
			$this->uri . self::SCRIPT,
			array(),
			$this->version_of( $asset )
		);
	}

	/**
	 * Picks the version the script is requested with.
	 *
	 * @param mixed $asset What the build wrote in the script's asset file.
	 * @return string The build's version when it wrote one, else the theme's.
	 */
	private function version_of( mixed $asset ): string {
		if ( is_array( $asset ) && isset( $asset['version'] ) && is_string( $asset['version'] ) && '' !== $asset['version'] ) {
			return $asset['version'];
		}

		return $this->version;
	}
}
