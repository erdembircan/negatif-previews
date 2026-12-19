<?php
/**
 * One place on a strip of film.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * A place on a strip: a photograph, or one of the cells a roll's ends add, such as the fogged leader or frame 0.
 */
final readonly class SheetCell {

	/**
	 * A cell that holds a photograph.
	 *
	 * @var string
	 */
	public const PHOTO = 'photo';

	/**
	 * The fogged leader, numbered 00.
	 *
	 * @var string
	 */
	public const LEADER = 'leader';

	/**
	 * Frame 0, the one before the first photograph.
	 *
	 * @var string
	 */
	public const ZERO = 'zero';

	/**
	 * An unexposed frame.
	 *
	 * @var string
	 */
	public const BLANK = 'blank';

	/**
	 * A fogged frame at the end of the roll.
	 *
	 * @var string
	 */
	public const FOG = 'fog';

	/**
	 * Creates the cell.
	 *
	 * @param string $kind  One of the kind constants.
	 * @param string $label The number on the film's edge: '00', '0', '1' and so on.
	 * @param float  $width The cell's width as a fraction of a full cell: 1.0, or less for a short cut.
	 * @param int    $photo The index of the photograph among the sheet's frames, from 0; -1 when the cell holds none.
	 * @param string $burn  Fog over a photograph's edge: '' for none, 'left' for its leading edge, 'right' for its trailing edge.
	 * @param string $zero  How frame 0 looks: 'half', 'leak' or 'dark'; '' for any other cell.
	 */
	public function __construct(
		public string $kind,
		public string $label,
		public float $width,
		public int $photo,
		public string $burn,
		public string $zero
	) {}
}
