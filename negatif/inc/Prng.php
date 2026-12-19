<?php
/**
 * A seeded source of random numbers.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The mulberry32 generator, so a contact sheet is drawn the same way every time it is drawn. It gives, value for value, what the front page prototype's JavaScript generator gives for the same seed, because it does the same 32-bit arithmetic.
 */
final class Prng {

	/**
	 * All 32 bits set, which keeps a number inside 32 bits.
	 *
	 * @var int
	 */
	private const MASK = Hash32::MASK;

	/**
	 * The generator's state, as an unsigned 32-bit number.
	 *
	 * @var int
	 */
	private int $state;

	/**
	 * Creates the generator.
	 *
	 * @param int $seed The seed. Only its low 32 bits count.
	 */
	public function __construct( int $seed ) {
		$this->state = $seed & self::MASK;
	}

	/**
	 * Gives the next number.
	 *
	 * @return float A number from 0 up to, and not including, 1.
	 */
	public function next(): float {
		$this->state = ( $this->state + 0x6D2B79F5 ) & self::MASK;

		$a = $this->state;
		$t = Hash32::imul( $a ^ ( $a >> 15 ), 1 | $a );
		$t = ( ( $t + Hash32::imul( $t ^ ( $t >> 7 ), 61 | $t ) ) & self::MASK ) ^ $t;

		return ( ( $t ^ ( $t >> 14 ) ) & self::MASK ) / 4294967296;
	}
}
