<?php
/**
 * The camera data read from a photograph.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * What a photograph's file says about how it was taken. Anything the file doesn't say is null.
 */
final readonly class Exif {

	/**
	 * Creates the camera data.
	 *
	 * @param string|null $make         The camera maker.
	 * @param string|null $model        The camera model.
	 * @param string|null $lens         The lens model.
	 * @param float|null  $aperture     The f-number.
	 * @param float|null  $exposure     The shutter speed, in seconds.
	 * @param float|null  $focal_length The focal length, in millimetres.
	 * @param int|null    $iso          The ISO speed.
	 * @param int|null    $taken        When the picture was taken, as a Unix timestamp. The file holds no time zone, so the time is read as UTC, like WordPress does.
	 */
	public function __construct(
		public ?string $make = null,
		public ?string $model = null,
		public ?string $lens = null,
		public ?float $aperture = null,
		public ?float $exposure = null,
		public ?float $focal_length = null,
		public ?int $iso = null,
		public ?int $taken = null
	) {}

	/**
	 * Names the camera the way a person would: the maker's name is not repeated when the model already holds it.
	 *
	 * @return string|null The camera, or null when the file names neither a maker nor a model.
	 */
	public function camera(): ?string {
		$make  = $this->make ?? '';
		$model = $this->model ?? '';

		if ( '' === $make || '' === $model ) {
			return '' !== $model ? $model : ( '' !== $make ? $make : null );
		}

		$brand = explode( ' ', $make )[0];

		return false !== stripos( $model, $brand ) ? $model : $brand . ' ' . $model;
	}
}
