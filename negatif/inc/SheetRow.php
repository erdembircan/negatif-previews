<?php
/**
 * A strip of film laid on a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * One crooked strip of film: where it lies, how far it is turned, and the cells, image windows and sprocket holes on it. All positions are in sheet units and are not turned: the whole row turns about its origin.
 */
final readonly class SheetRow {

	/**
	 * Creates the row.
	 *
	 * @param float                 $tilt      How far the row is turned about its origin, in radians.
	 * @param float                 $origin_x  The turning point's left position.
	 * @param float                 $origin_y  The turning point's top position.
	 * @param SheetRect             $strip     The strip's box, the film's edges.
	 * @param array<int, SheetCell> $cells     The cells, left to right.
	 * @param array<int, SheetRect> $boxes     Each cell's box, the full height of the film, parallel to the cells.
	 * @param array<int, SheetRect> $frames    Each cell's image window, 36 by 24 millimetres, parallel to the cells; a cell that holds no photograph has one too.
	 * @param array<int, SheetRect> $sprockets The sprocket holes, the top one then the bottom one for each step along the film.
	 */
	public function __construct(
		public float $tilt,
		public float $origin_x,
		public float $origin_y,
		public SheetRect $strip,
		public array $cells,
		public array $boxes,
		public array $frames,
		public array $sprockets
	) {}
}
