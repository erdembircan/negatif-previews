<?php
/**
 * A series, as a photo sees it.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * What a photo needs to know of its series: the name, the archive's address and the order of its photos.
 */
final readonly class Series {

	/**
	 * Creates the series.
	 *
	 * @param int         $id    The series' term ID.
	 * @param string      $name  The series' name.
	 * @param string|null $url   The address of the series' archive, or null when it has none.
	 * @param SeriesOrder $order The order of the series' photos.
	 */
	public function __construct(
		public int $id,
		public string $name,
		public ?string $url,
		public SeriesOrder $order
	) {}
}
