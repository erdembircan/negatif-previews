<?php
/**
 * Gives every series marks of its own.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Turns a series' number into the identity mark of its contact sheet, so that no two series among the first 12 are marked alike, by construction and not by luck.
 *
 * A mark is one of 4 shapes (circle, box, brackets, cross) in one of 3 pencils (white, red, yellow), which is 12 different marks, each counted once. The numbers 1, 2, 3 … run through a permutation of those 12, so neighbouring series look nothing alike and no mark comes twice before all 12 have come once.
 *
 * The permutation is a balanced Feistel network over 4 bits (2-bit halves), which is a bijection whatever its round function does, cut down to 12 values by cycle walking: apply it again and again until the result lands inside the domain (Black and Rogaway, "Ciphers with Arbitrary Finite Domains", 2002). A bijection of a bigger domain, restricted by cycle walking, is a bijection of the smaller one.
 *
 * The 13th series and the ones after it start over: their number counts modulo 12. The guarantee covers the first 12 series, which are pairwise distinct.
 */
final class MarkSignatures {

	/**
	 * How many marks there are, and so how many series are guaranteed to look different: 4 shapes in 3 pencils.
	 *
	 * @var int
	 */
	public const COUNT = 12;

	/**
	 * What the Feistel network's rounds are mixed with. It is frozen: changing it changes every series' marks.
	 *
	 * @var int
	 */
	private const KEY = 0x6E656761;

	/**
	 * How many rounds the Feistel network has.
	 *
	 * @var int
	 */
	private const ROUNDS = 4;

	/**
	 * Works out the identity mark of a series.
	 *
	 * @param int $number The series' number, from 1. The first series is 1.
	 * @return MarkStyle|null The mark, or null when the number is 0, which a series has until it is numbered.
	 */
	public function of( int $number ): ?MarkStyle {
		if ( $number < 1 ) {
			return null;
		}

		$choice = $this->permute( ( $number - 1 ) % self::COUNT );

		return new MarkStyle( MarkStyle::SHAPES[ intdiv( $choice, 3 ) ] ?? MarkStyle::CIRCLE, MarkStyle::INKS[ $choice % 3 ] ?? MarkStyle::INKS[0] );
	}

	/**
	 * Shuffles the numbers 0 to 11 into an order that has no pattern, using each exactly once.
	 *
	 * @param int $position A number from 0 up to 11.
	 * @return int The number at that position of the shuffle, from 0 up to 11.
	 */
	private function permute( int $position ): int {
		$value = $position;

		do {
			$value = $this->feistel( $value );
		} while ( $value >= self::COUNT );

		return $value;
	}

	/**
	 * Runs the Feistel network over one 4-bit number. Each round swaps the halves, mixing one into the other.
	 *
	 * @param int $value A number from 0 up to 15.
	 * @return int A number from 0 up to 15, different for each input.
	 */
	private function feistel( int $value ): int {
		$left  = ( $value >> 2 ) & 0x3;
		$right = $value & 0x3;

		for ( $round = 0; $round < self::ROUNDS; $round++ ) {
			$next  = $left ^ ( Hash32::mix( $right ^ self::KEY ^ Hash32::imul( $round, 0x9E3779B9 ) ) & 0x3 );
			$left  = $right;
			$right = $next;
		}

		return ( $left << 2 ) | $right;
	}
}
