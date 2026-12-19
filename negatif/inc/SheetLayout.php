<?php
/**
 * Lays film strips out on a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Works out where the strips, cells and sprocket holes of a contact sheet lie. The film is measured in millimetres, 35 mm film with 36 by 24 mm frames, and scaled to fit the sheet. Each strip is laid by hand, so it is a little crooked and off its place; the generator it is given decides how much, the same way every time.
 */
final class SheetLayout {

	/**
	 * The sheet's width, in sheet units.
	 *
	 * @var int
	 */
	public const WIDTH = 1230;

	/**
	 * The sheet's height, in sheet units.
	 *
	 * @var int
	 */
	public const HEIGHT = 1538;

	/**
	 * How many frames a sheet holds at most.
	 *
	 * @var int
	 */
	public const FRAMES_PER_SHEET = 36;

	/**
	 * How many photographs a lone sheet may hold and still have its film laid four cells to a strip: with the cells a roll's ends add, a leader adds two cells and a tail one, so that is at most 15 cells, which fill four strips.
	 *
	 * @var int
	 */
	public const FOUR_COLUMN_PHOTOS = 12;

	/**
	 * The left edge of the black print area.
	 *
	 * @var int
	 */
	public const FIELD_LEFT = 20;

	/**
	 * The top edge of the black print area.
	 *
	 * @var int
	 */
	public const FIELD_TOP = 18;

	/**
	 * The right edge of the black print area.
	 *
	 * @var int
	 */
	public const FIELD_RIGHT = 1203;

	/**
	 * The bottom edge of the black print area.
	 *
	 * @var int
	 */
	public const FIELD_BOTTOM = 1484;

	/**
	 * The top of the first strip, before it is moved by hand.
	 *
	 * @var int
	 */
	public const FIRST_ROW_TOP = 159;

	/**
	 * The left edge of every strip, before it is moved by hand.
	 *
	 * @var int
	 */
	public const STRIP_LEFT = 36;

	/**
	 * The top of the room the grease marks may use: just under the sleeve's header band.
	 *
	 * @var int
	 */
	public const MARKS_TOP = 146;

	/**
	 * Lays out one sheet. How many cells make a strip follows the number of photographs on it, not the cells a roll's ends add, so a roll's ends never change the size of its film.
	 *
	 * @param array<int, SheetCell> $cells       What the film holds on this sheet, left to right and top to bottom.
	 * @param int                   $sheet_count How many sheets the series has. A series on several sheets keeps one size of film on all of them.
	 * @param Prng                  $random      The sheet's generator. Each strip takes four numbers from it, in order: its turn, its top, its left position and where its sprocket holes start.
	 * @return SheetGeometry The layout.
	 */
	public static function for( array $cells, int $sheet_count, Prng $random ): SheetGeometry {
		$photos  = count(
			array_filter(
				$cells,
				static fn( SheetCell $cell ): bool => SheetCell::PHOTO === $cell->kind
			)
		);
		$columns = ( 1 === $sheet_count && $photos <= self::FOUR_COLUMN_PHOTOS ) ? 4 : 6;
		$mm      = 1162.5 / ( $columns * 38 );
		$pitch   = ( 124 / 3.4 ) * $mm;
		$drawn   = array();

		foreach ( array_chunk( array_values( $cells ), $columns ) as $row => $in_row ) {
			$tilt    = ( $random->next() - 0.5 ) * 0.00768;
			$y       = self::FIRST_ROW_TOP + $row * $pitch + ( $random->next() - 0.5 ) * 4.5;
			$x       = self::STRIP_LEFT + ( $random->next() - 0.5 ) * 6;
			$at      = 0.0;
			$boxes   = array();
			$windows = array();

			foreach ( $in_row as $cell ) {
				$boxes[]   = new SheetRect( $x + $at, $y, 38 * $mm * $cell->width, 35 * $mm );
				$windows[] = new SheetRect( $x + $at + 1 * $mm, $y + 5.5 * $mm, 36 * $mm, 24 * $mm );
				$at       += 38 * $mm * $cell->width;
			}

			$sprockets = array();
			$offset    = 0.88 + ( $random->next() - 0.5 ) * 1.18;

			for ( $h = $offset * $mm; $h + 2.79 * $mm <= $at; $h += 4.75 * $mm ) {
				$sprockets[] = new SheetRect( $x + $h, $y + 2.0 * $mm, 2.79 * $mm, 1.97 * $mm );
				$sprockets[] = new SheetRect( $x + $h, $y + 31.03 * $mm, 2.79 * $mm, 1.97 * $mm );
			}

			$drawn[] = new SheetRow( $tilt, $x, $y, new SheetRect( $x, $y, $at, 35 * $mm ), $in_row, $boxes, $windows, $sprockets );
		}

		return new SheetGeometry( $columns, $mm, 36 * $mm / 166, $pitch, $drawn );
	}
}
