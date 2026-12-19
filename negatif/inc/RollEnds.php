<?php
/**
 * How a roll of film starts and ends.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The head and the tail of a roll as its contact sheet shows them: a fogged leader, a light leak, a burnt first frame or a clean start, and a blank frame, a fogged tail, a short cut or a flush cut. They are drawn from a generator seeded from the series, as its first sheet's generator is, so a roll always starts and ends the same way.
 */
final readonly class RollEnds {

	/**
	 * A head that starts with a fogged leader, then frame 0 half exposed.
	 *
	 * @var string
	 */
	public const LEADER = 'leader';

	/**
	 * A head whose frame 0 has a light leak.
	 *
	 * @var string
	 */
	public const LEAKED = 'leaked';

	/**
	 * A head with no cell of its own: the first photograph is burnt at its leading edge.
	 *
	 * @var string
	 */
	public const BURNT = 'burnt';

	/**
	 * A head whose frame 0 is dark and clean.
	 *
	 * @var string
	 */
	public const CLEAN = 'clean';

	/**
	 * A tail with one blank frame after the last photograph.
	 *
	 * @var string
	 */
	public const BLANK = 'blank';

	/**
	 * A tail with one fogged frame after the last photograph.
	 *
	 * @var string
	 */
	public const FOGGED = 'fogged';

	/**
	 * A tail cut short: a blank frame only part of a frame wide.
	 *
	 * @var string
	 */
	public const SHORT = 'short';

	/**
	 * A tail cut flush after the last photograph, which is burnt at its trailing edge.
	 *
	 * @var string
	 */
	public const FLUSH = 'flush';

	/**
	 * Creates the ends.
	 *
	 * @param string $head    How the roll starts: one of the head constants.
	 * @param string $tail    How the roll ends: one of the tail constants.
	 * @param float  $leak_at Where across frame 0 the light leak enters, from 0.18 to 0.82.
	 */
	public function __construct(
		public string $head,
		public string $tail,
		public float $leak_at
	) {}

	/**
	 * Draws the ends of a roll.
	 *
	 * @param Prng $random A generator seeded from the series, as its first sheet's generator is. It takes three numbers from it, in order: the head, the tail and where the leak enters.
	 * @return self The ends.
	 */
	public static function draw( Prng $random ): self {
		$head = $random->next();
		$tail = $random->next();
		$leak = $random->next();

		if ( $head < 0.35 ) {
			$start = self::LEADER;
		} elseif ( $head < 0.60 ) {
			$start = self::LEAKED;
		} elseif ( $head < 0.80 ) {
			$start = self::BURNT;
		} else {
			$start = self::CLEAN;
		}

		if ( $tail < 0.35 ) {
			$end = self::BLANK;
		} elseif ( $tail < 0.60 ) {
			$end = self::FOGGED;
		} elseif ( $tail < 0.80 ) {
			$end = self::SHORT;
		} else {
			$end = self::FLUSH;
		}

		return new self( $start, $end, 0.18 + $leak * 0.64 );
	}
}
