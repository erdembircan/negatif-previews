<?php
/**
 * How one grease-pencil mark looks.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * A mark's shape and the colour of the pencil that drew it.
 */
final readonly class MarkStyle {

	/**
	 * A ring round the frame.
	 *
	 * @var string
	 */
	public const CIRCLE = 'circle';

	/**
	 * A rectangle round the frame.
	 *
	 * @var string
	 */
	public const BOX = 'box';

	/**
	 * Four crop brackets, one in each corner.
	 *
	 * @var string
	 */
	public const BRACKETS = 'brackets';

	/**
	 * Two slashes that cross the frame out.
	 *
	 * @var string
	 */
	public const CROSS = 'cross';

	/**
	 * The shapes, in the order a signature counts them.
	 *
	 * @var list<string>
	 */
	public const SHAPES = array( self::CIRCLE, self::BOX, self::BRACKETS, self::CROSS );

	/**
	 * The white, red and yellow pencils, in the order a signature counts them.
	 *
	 * @var list<string>
	 */
	public const INKS = array( 'rgba(238,238,232,.95)', 'rgba(190,60,42,.95)', 'rgba(214,178,60,.95)' );

	/**
	 * Creates the style.
	 *
	 * @param string $shape One of the shape constants.
	 * @param string $ink   The pencil's colour, as a CSS colour.
	 */
	public function __construct(
		public string $shape,
		public string $ink
	) {}
}
