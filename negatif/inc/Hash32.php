<?php
/**
 * 32-bit integer arithmetic and hashing.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The 32-bit arithmetic that Negatif's pseudo-random pieces share, done exactly as JavaScript and C do it: PHP's integers are 64 bits wide, so a product of two 32-bit numbers has to be cut down to its low 32 bits by hand.
 */
final class Hash32 {

	/**
	 * All 32 bits set, which keeps a number inside 32 bits.
	 *
	 * @var int
	 */
	public const MASK = 0xFFFFFFFF;

	/**
	 * Multiplies two 32-bit numbers the way JavaScript's Math.imul does, keeping the low 32 bits of the product. A plain multiplication of two 32-bit numbers can overflow PHP's integers into a float, so the first number is split into two 16-bit halves.
	 *
	 * @param int $a The first number, as an unsigned 32-bit number.
	 * @param int $b The second number, as an unsigned 32-bit number.
	 * @return int The product's low 32 bits, as an unsigned number.
	 */
	public static function imul( int $a, int $b ): int {
		$low  = ( $a & 0xFFFF ) * $b;
		$high = ( ( $a >> 16 ) & 0xFFFF ) * $b;

		return ( $low + ( ( $high & 0xFFFF ) << 16 ) ) & self::MASK;
	}

	/**
	 * Scrambles a 32-bit number into another one, so that numbers next to each other come out far apart. It is Chris Wellons' "lowbias32", a bijection of the 32-bit numbers with a low bias, found by searching for the best constants.
	 *
	 * @param int $value The number. Only its low 32 bits count.
	 * @return int The scrambled number, as an unsigned 32-bit number.
	 */
	public static function mix( int $value ): int {
		$x  = $value & self::MASK;
		$x ^= $x >> 16;
		$x  = self::imul( $x, 0x7FEB352D );
		$x ^= $x >> 15;
		$x  = self::imul( $x, 0x846CA68B );

		return $x ^ ( $x >> 16 );
	}
}
