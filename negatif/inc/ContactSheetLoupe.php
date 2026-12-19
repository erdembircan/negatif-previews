<?php
/**
 * The script that gives the front page's contact sheets a loupe.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Loads the loupe script on the front page when it shows contact sheets, so a visitor with a mouse can look closer at a sheet, and tells it where the sheet's fonts are. The sheets work without it: it only adds a magnifier.
 */
final class ContactSheetLoupe {

	/**
	 * The handle the script module is enqueued under.
	 *
	 * @var string
	 */
	public const HANDLE = 'negatif-contact-sheet-loupe';

	/**
	 * The script's path in the theme's folder.
	 *
	 * @var string
	 */
	private const SCRIPT = 'build/contact-sheet-loupe.js';

	/**
	 * The path of the file the build wrote beside the script, with the script's version.
	 *
	 * @var string
	 */
	private const ASSET = 'build/contact-sheet-loupe.asset.php';

	/**
	 * Creates the loader.
	 *
	 * @param string    $directory  The theme's folder, with a trailing slash.
	 * @param string    $uri        The theme's URL, with a trailing slash.
	 * @param string    $version    The theme's version, used when the build has written none for the script.
	 * @param FrontPage $front_page Tells whether the front page shows contact sheets.
	 */
	public function __construct(
		private readonly string $directory,
		private readonly string $uri,
		private readonly string $version,
		private readonly FrontPage $front_page
	) {}

	/**
	 * Hooks the loader into the front end.
	 */
	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue' ) );
		add_filter( 'script_module_data_' . self::HANDLE, array( $this, 'data' ) );
	}

	/**
	 * Adds the sheet's fonts to the data the script module is given, so the loupe can paint the sheet's printed and handwritten text with them. The fonts come from the theme's own folder.
	 *
	 * @param array<mixed> $data The data the module has already.
	 * @return array<mixed> The data and the fonts.
	 */
	public function data( array $data ): array {
		$folder = $this->uri . 'assets/fonts/';
		$latin  = 'U+0000-00FF,U+0131,U+0152-0153,U+02BB-02BC,U+02C6,U+02DA,U+02DC,U+0304,U+0308,U+0329,U+2000-206F,U+20AC,U+2122,U+2191,U+2193,U+2212,U+2215,U+FEFF,U+FFFD';
		$ext    = 'U+0100-02BA,U+02BD-02C5,U+02C7-02CC,U+02CE-02D7,U+02DD-02FF,U+0304,U+0308,U+0329,U+1D00-1DBF,U+1E00-1E9F,U+1EF2-1EFF,U+2020,U+20A0-20AB,U+20AD-20C0,U+2113,U+2C60-2C7F,U+A720-A7FF';

		$data['fonts'] = array(
			array(
				'family' => 'Covered By Your Grace',
				'weight' => '400',
				'range'  => $latin,
				'url'    => $folder . 'covered-by-your-grace/covered-by-your-grace-latin-400-normal.woff2',
				'use'    => 'hand',
			),
			array(
				'family' => 'Covered By Your Grace',
				'weight' => '400',
				'range'  => $ext,
				'url'    => $folder . 'covered-by-your-grace/covered-by-your-grace-latin-ext-400-normal.woff2',
				'use'    => 'hand',
			),
			array(
				'family' => 'Barlow Condensed',
				'weight' => '700',
				'range'  => $latin,
				'url'    => $folder . 'barlow-condensed/barlow-condensed-latin-700-normal.woff2',
				'use'    => 'print',
			),
			array(
				'family' => 'Barlow Condensed',
				'weight' => '700',
				'range'  => $ext,
				'url'    => $folder . 'barlow-condensed/barlow-condensed-latin-ext-700-normal.woff2',
				'use'    => 'print',
			),
		);

		return $data;
	}

	/**
	 * Loads the script on the front page when it shows contact sheets, and nowhere else.
	 */
	public function enqueue(): void {
		$path = $this->directory . self::ASSET;

		$this->enqueue_for( is_front_page() && $this->front_page->shows_contact_sheets(), is_readable( $path ) ? include $path : null );
	}

	/**
	 * Loads the script when the page shows contact sheets.
	 *
	 * @param bool  $shows_sheets Whether the page shows contact sheets.
	 * @param mixed $asset        What the build wrote in the script's asset file, or null when there is none.
	 */
	public function enqueue_for( bool $shows_sheets, mixed $asset ): void {
		if ( ! $shows_sheets ) {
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
