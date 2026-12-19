<?php
/**
 * Where everything lies on a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The layout of one contact sheet: its strips, and the sizes the marks are placed with. All lengths are in sheet units.
 */
final readonly class SheetGeometry {

	/**
	 * Creates the geometry.
	 *
	 * @param int                  $columns How many cells a full strip holds: 4 or 6.
	 * @param float                $mm      How many sheet units a millimetre of film is.
	 * @param float                $scale   The width of an image window relative to its drawing at 166 units wide, which sets the marks' weight.
	 * @param float                $pitch   The distance from one strip's top to the next.
	 * @param array<int, SheetRow> $rows    The strips, top to bottom.
	 */
	public function __construct(
		public int $columns,
		public float $mm,
		public float $scale,
		public float $pitch,
		public array $rows
	) {}

	/**
	 * Finds where a photograph is.
	 *
	 * @param int $index The photograph's place among the sheet's frames, from 0.
	 * @return array{0: SheetRow, 1: SheetRect}|null Its strip and image window; null when the sheet has no such photograph.
	 */
	public function photo( int $index ): ?array {
		if ( $index < 0 ) {
			return null;
		}

		foreach ( $this->rows as $row ) {
			foreach ( $row->cells as $at => $cell ) {
				if ( $cell->photo === $index && isset( $row->frames[ $at ] ) ) {
					return array( $row, $row->frames[ $at ] );
				}
			}
		}

		return null;
	}
}
