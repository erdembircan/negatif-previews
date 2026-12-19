<?php
/**
 * The order of the photos of a series.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Puts the photos of a series in frame order: the time they were taken, then their date, then their ID, all ascending.
 */
final class SeriesOrder {

	/**
	 * The photos' IDs in frame order.
	 *
	 * @var list<int>
	 */
	private array $ids;

	/**
	 * Creates the order.
	 *
	 * @param array<int, SeriesMember> $members The photos of the series, in any order.
	 */
	public function __construct( array $members ) {
		usort(
			$members,
			static fn( SeriesMember $a, SeriesMember $b ): int => array( $a->taken, $a->date, $a->id ) <=> array( $b->taken, $b->date, $b->id )
		);

		$this->ids = array_map( static fn( SeriesMember $member ): int => $member->id, $members );
	}

	/**
	 * Lists the photos in frame order.
	 *
	 * @return list<int> The photos' IDs.
	 */
	public function ids(): array {
		return $this->ids;
	}

	/**
	 * Tells how many photos the series has.
	 *
	 * @return int The number of photos.
	 */
	public function total(): int {
		return count( $this->ids );
	}

	/**
	 * Finds a photo's frame number.
	 *
	 * @param int $id The photo's ID.
	 * @return int|null The place in the order, from 1, or null when the photo isn't in the series.
	 */
	public function frame( int $id ): ?int {
		$index = array_search( $id, $this->ids, true );

		return false === $index ? null : $index + 1;
	}

	/**
	 * Finds the photo before another, wrapping around at the start.
	 *
	 * @param int $id The photo's ID.
	 * @return int|null The previous photo's ID, or null when the photo isn't in the series or the series has only one.
	 */
	public function previous( int $id ): ?int {
		return $this->neighbour( $id, -1 );
	}

	/**
	 * Finds the photo after another, wrapping around at the end.
	 *
	 * @param int $id The photo's ID.
	 * @return int|null The next photo's ID, or null when the photo isn't in the series or the series has only one.
	 */
	public function next( int $id ): ?int {
		return $this->neighbour( $id, 1 );
	}

	/**
	 * Finds the photo a number of places away, wrapping around.
	 *
	 * @param int $id    The photo's ID.
	 * @param int $steps How many places to move; negative moves back.
	 * @return int|null The photo's ID, or null when the photo isn't in the series or the series has only one.
	 */
	private function neighbour( int $id, int $steps ): ?int {
		$index = array_search( $id, $this->ids, true );
		$total = count( $this->ids );

		if ( false === $index || $total < 2 ) {
			return null;
		}

		return $this->ids[ ( $index + $steps + $total ) % $total ];
	}
}
