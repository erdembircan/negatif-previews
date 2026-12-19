<?php
/**
 * What the plugin knows of one photo.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * A photo's details as plain values, gathered from WordPress once so the code that formats them needs no WordPress.
 */
final readonly class Photo {

	/**
	 * Creates the photo's details.
	 *
	 * @param int         $id           The photo's ID.
	 * @param Series|null $series       The photo's series, if it has one.
	 * @param string      $place        Where the photograph was taken.
	 * @param int         $taken        When the picture was taken, as a Unix timestamp; 0 when unknown.
	 * @param string      $camera       The camera, from the photograph's metadata.
	 * @param string      $lens         The lens, from the photograph's metadata.
	 * @param float|null  $aperture     The f-number.
	 * @param float|null  $exposure     The shutter speed in seconds.
	 * @param int|null    $iso          The ISO speed.
	 * @param string|null $previous_url The address of the previous frame of the series.
	 * @param string|null $next_url     The address of the next frame of the series.
	 */
	public function __construct(
		public int $id,
		public ?Series $series = null,
		public string $place = '',
		public int $taken = 0,
		public string $camera = '',
		public string $lens = '',
		public ?float $aperture = null,
		public ?float $exposure = null,
		public ?int $iso = null,
		public ?string $previous_url = null,
		public ?string $next_url = null
	) {}
}
