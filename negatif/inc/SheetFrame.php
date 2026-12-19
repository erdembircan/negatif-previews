<?php
/**
 * One frame of a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * A photograph's place on a series' contact sheet, as Negatif Photos describes it. A password-protected photo is a frame with no title, no address and no image.
 */
final readonly class SheetFrame {

	/**
	 * Creates the frame.
	 *
	 * @param int    $number The frame's number in its series, from 1.
	 * @param string $title  The photo's title, not escaped; empty for a protected photo.
	 * @param string $url    The photo's address; empty for a protected photo.
	 * @param int    $image  The photograph's attachment ID, or 0 when the photo has none or is protected.
	 */
	public function __construct(
		public int $number,
		public string $title,
		public string $url,
		public int $image
	) {}
}
