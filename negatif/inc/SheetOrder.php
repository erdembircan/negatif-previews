<?php
/**
 * The order of the front page's contact sheets.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Puts the series that gained photos lately first, then the rest by their latest year, newest first.
 */
final class SheetOrder {

	/**
	 * Sorts contact sheets for display.
	 *
	 * @param array<int, ContactSheet> $sheets The sheets, in any order.
	 * @return list<ContactSheet> The sheets: updated ones first, then by last year, newest first, then by name, then by ID.
	 */
	public function sorted( array $sheets ): array {
		usort(
			$sheets,
			static function ( ContactSheet $a, ContactSheet $b ): int {
				$updated = ( $a->added > 0 ? 0 : 1 ) <=> ( $b->added > 0 ? 0 : 1 );
				if ( 0 !== $updated ) {
					return $updated;
				}

				$year = $b->last_year <=> $a->last_year;
				if ( 0 !== $year ) {
					return $year;
				}

				// The mbstring extension may be missing, and WordPress doesn't stand in for its case functions, so the names are compared as bytes.
				$name = strcasecmp( $a->name, $b->name );
				if ( 0 !== $name ) {
					return $name;
				}

				return $a->id <=> $b->id;
			}
		);

		return $sheets;
	}
}
