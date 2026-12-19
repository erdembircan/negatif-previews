<?php
/**
 * One photo of a series.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * A photo as its series sees it: what decides its place in the order.
 */
final readonly class SeriesMember {

	/**
	 * Creates the member.
	 *
	 * @param int $id    The photo's ID.
	 * @param int $taken When the picture was taken, as a Unix timestamp.
	 * @param int $date  The photo's GMT date, as a Unix timestamp.
	 */
	public function __construct(
		public int $id,
		public int $taken,
		public int $date
	) {}
}
