<?php
/**
 * Formats a photo's details as text.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Writes a photo's details the way the photo page prints them. It works on plain values and escapes nothing: whoever prints the text escapes it.
 */
final class SleeveFormat {

	/**
	 * Writes the sleeve: the series, then the place and the year.
	 *
	 * @param string|null $series The series' name.
	 * @param string|null $place  Where the photograph was taken.
	 * @param int|null    $year   The year it was taken.
	 * @return string For example "Twelve Ferries · Istanbul, 2024"; parts that are missing are left out.
	 */
	public function sleeve( ?string $series, ?string $place, ?int $year ): string {
		return $this->join(
			' · ',
			array(
				$series,
				$this->join( ', ', array( $place, null !== $year && $year > 0 ? (string) $year : null ) ),
			)
		);
	}

	/**
	 * Writes the camera line.
	 *
	 * @param string|null $camera The camera.
	 * @param string|null $lens   The lens.
	 * @return string For example "FUJIFILM X100VI · 23mm F2"; parts that are missing are left out.
	 */
	public function camera( ?string $camera, ?string $lens ): string {
		return $this->join( ' · ', array( $camera, $lens ) );
	}

	/**
	 * Writes the exposure line.
	 *
	 * @param float|null $aperture The f-number.
	 * @param float|null $seconds  The shutter speed in seconds.
	 * @param int|null   $iso      The ISO speed.
	 * @return string For example "f/5.6 · 1/250 · ISO 400"; values that are missing are left out.
	 */
	public function exposure( ?float $aperture, ?float $seconds, ?int $iso ): string {
		return $this->join(
			' · ',
			array(
				null !== $aperture && $aperture > 0 ? 'f/' . $this->trim_number( $aperture, 1 ) : null,
				null !== $seconds && $seconds > 0 ? $this->shutter( $seconds ) : null,
				null !== $iso && $iso > 0 ? 'ISO ' . $iso : null,
			)
		);
	}

	/**
	 * Writes a frame number with two digits at least.
	 *
	 * @param int $number The frame number.
	 * @return string For example "07", or "123".
	 */
	public function frame( int $number ): string {
		return sprintf( '%02d', $number );
	}

	/**
	 * Writes a frame number and the length of its series.
	 *
	 * @param int $number The frame number.
	 * @param int $total  How many frames the series has.
	 * @return string For example "07 / 12".
	 */
	public function counter( int $number, int $total ): string {
		return $this->frame( $number ) . ' / ' . $this->frame( $total );
	}

	/**
	 * Writes a shutter speed. Under a second it is a fraction when one over the speed is within one percent of a whole number of two or more, and also whenever it is shorter than a tenth of a second; else it is the seconds with at most one decimal.
	 *
	 * @param float $seconds The shutter speed, above zero.
	 * @return string For example "1/250", "1/33", "0.4s" or "2s".
	 */
	private function shutter( float $seconds ): string {
		$inverse     = 1 / $seconds;
		$denominator = (int) round( $inverse );

		if ( $denominator >= 2 && ( abs( $inverse - $denominator ) <= 0.01 * $denominator || $seconds < 0.1 ) ) {
			return '1/' . $denominator;
		}

		// Round half up on the speed times ten, the way the photo page's script does.
		return $this->trim_number( floor( $seconds * 10 + 0.5 ) / 10, 1 ) . 's';
	}

	/**
	 * Writes a number with at most the given decimals, dropping a trailing zero decimal.
	 *
	 * @param float $number   The number.
	 * @param int   $decimals The most decimals to write.
	 * @return string For example "5.6", or "8" for 8.0.
	 */
	private function trim_number( float $number, int $decimals ): string {
		$text = number_format( $number, $decimals, '.', '' );

		return str_contains( $text, '.' ) ? rtrim( rtrim( $text, '0' ), '.' ) : $text;
	}

	/**
	 * Joins the parts that are not empty.
	 *
	 * @param string                  $glue  What goes between the parts.
	 * @param array<int, string|null> $parts The parts.
	 * @return string The parts joined; empty when none is left.
	 */
	private function join( string $glue, array $parts ): string {
		return implode( $glue, array_filter( $parts, static fn( ?string $part ): bool => null !== $part && '' !== $part ) );
	}
}
