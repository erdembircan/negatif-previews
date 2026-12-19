<?php
/**
 * How wide the sheet's handwriting is.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * The advance width of each capital the sleeve is written in, so words can be measured before they are printed.
 */
final readonly class HandWidths {

	/**
	 * What a character that is not in the table counts as, in em: the widest entry, so text in the table's characters never overruns; any other character is an estimate.
	 *
	 * @var float
	 */
	public const FALLBACK = 0.75;

	/**
	 * The advance width of each character of Covered By Your Grace, in em, from the font's hmtx table at 1024 units to the em. The sleeve writes in capitals only.
	 *
	 * @var array<int|string,float>
	 */
	public const EM = array(
		'A' => 0.497,
		'B' => 0.503,
		'C' => 0.421,
		'D' => 0.511,
		'E' => 0.412,
		'F' => 0.417,
		'G' => 0.489,
		'H' => 0.358,
		'I' => 0.15,
		'J' => 0.315,
		'K' => 0.578,
		'L' => 0.437,
		'M' => 0.571,
		'N' => 0.435,
		'O' => 0.322,
		'P' => 0.514,
		'Q' => 0.507,
		'R' => 0.75,
		'S' => 0.536,
		'T' => 0.438,
		'U' => 0.412,
		'V' => 0.51,
		'W' => 0.505,
		'X' => 0.456,
		'Y' => 0.414,
		'Z' => 0.73,
		'0' => 0.328,
		'1' => 0.138,
		'2' => 0.466,
		'3' => 0.39,
		'4' => 0.4,
		'5' => 0.417,
		'6' => 0.318,
		'7' => 0.354,
		'8' => 0.322,
		'9' => 0.314,
		' ' => 0.4,
		'.' => 0.126,
		',' => 0.13,
		':' => 0.132,
		';' => 0.132,
		'-' => 0.399,
		'+' => 0.427,
		'/' => 0.26,
		'·' => 0.126,
		'&' => 0.34,
		'(' => 0.251,
		')' => 0.264,
		"'" => 0.126,
		'"' => 0.247,
		'!' => 0.118,
		'?' => 0.357,
		'Ç' => 0.421,
		'Ğ' => 0.489,
		'İ' => 0.15,
		'Ö' => 0.322,
		'Ş' => 0.536,
		'Ü' => 0.412,
		'Ä' => 0.497,
		'Ë' => 0.412,
		'Ï' => 0.15,
		'É' => 0.412,
		'È' => 0.412,
		'Ê' => 0.412,
		'Á' => 0.497,
		'À' => 0.497,
		'Â' => 0.497,
		'Í' => 0.15,
		'Ì' => 0.15,
		'Î' => 0.15,
		'Ó' => 0.322,
		'Ò' => 0.322,
		'Ô' => 0.322,
		'Ú' => 0.412,
		'Ù' => 0.412,
		'Û' => 0.412,
		'Ñ' => 0.435,
		'Å' => 0.497,
	);

	/**
	 * Measures how wide words are, character by character, as given: the sleeve is written in capitals, so pass it capitals. A lowercase letter, which the table lacks, counts as the widest, so it errs on the safe side.
	 *
	 * @param string $text    The words.
	 * @param float  $size    The size of the letters.
	 * @param float  $spacing The room added after each letter.
	 * @return float The width, in the units of $size.
	 */
	public static function width( string $text, float $size, float $spacing ): float {
		$chars = preg_split( '//u', $text, -1, PREG_SPLIT_NO_EMPTY );
		$chars = false === $chars ? str_split( $text ) : $chars;
		$em    = 0.0;

		foreach ( $chars as $char ) {
			$em += self::EM[ $char ] ?? self::FALLBACK;
		}

		return $em * $size + $spacing * count( $chars );
	}
}
