<?php
/**
 * A rectangle on a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * A rectangle in sheet units: the 1230 by 1538 coordinate system a contact sheet is drawn in.
 */
final readonly class SheetRect {

	/**
	 * Creates the rectangle.
	 *
	 * @param float $x The left edge.
	 * @param float $y The top edge.
	 * @param float $w The width.
	 * @param float $h The height.
	 */
	public function __construct(
		public float $x,
		public float $y,
		public float $w,
		public float $h
	) {}
}
