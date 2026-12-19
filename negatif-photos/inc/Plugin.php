<?php
/**
 * The plugin's entry point.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the plugin's parts and hooks each of them into WordPress.
 */
final class Plugin {

	/**
	 * Creates the plugin.
	 *
	 * @param string $file The path of the plugin's main file.
	 */
	public function __construct(
		private readonly string $file
	) {}

	/**
	 * Hooks every part of the plugin into WordPress.
	 */
	public function register(): void {
		$types = new ContentTypes();

		register_activation_hook( $this->file, array( $types, 'activate' ) );
		register_deactivation_hook( $this->file, array( $types, 'deactivate' ) );

		foreach ( $this->parts( $types ) as $part ) {
			$part->register();
		}
	}

	/**
	 * Builds the parts of the plugin, each with what it works with.
	 *
	 * @param ContentTypes $types The photo post type, series and places, which the activation hooks also use.
	 * @return list<ContactSheets|ContentTypes|EditorAssets|EditorSettings|ImageMetadata|PhotoBindings|PhotoBlock|PhotographAlt|PhotoPrivacy|PhotoSync|PhotoTemplate|PlaceAccess|PublishGuard|SeriesNumbers> The parts.
	 */
	private function parts( ContentTypes $types ): array {
		$clock  = new SystemClock();
		$dates  = new PostDates( $clock );
		$series = new SeriesPhotos( $dates );
		$facts  = new PhotoFacts( $series, $dates );
		$values = new BindingValues( new SleeveFormat() );
		$counts = new SeriesNumbers();

		return array(
			$types,
			new EditorSettings(),
			new PhotoTemplate(),
			new EditorAssets( plugin_dir_path( $this->file ), $this->file ),
			new ImageMetadata( new WpFilesystemImageFiles(), new ExifReader() ),
			new PhotoSync( $dates ),
			new PhotographAlt(),
			new PhotoPrivacy(),
			new PlaceAccess(),
			new PhotoBindings( $facts, $values ),
			new PhotoBlock( plugin_dir_path( $this->file ), $facts, $values ),
			new PublishGuard(),
			$counts,
			new ContactSheets( $series, $dates, $clock, $counts ),
		);
	}
}
