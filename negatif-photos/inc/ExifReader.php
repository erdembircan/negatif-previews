<?php
/**
 * Reads camera data out of image files.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the Exif block of a JPEG, PNG, WebP or AVIF file and reads the camera data in it.
 *
 * The bytes come from an upload, so nothing in them is trusted: every offset, length and count is checked against the buffer before it is used, and a file that doesn't add up gives back what was read before it went wrong, never a warning or an exception.
 */
final class ExifReader {

	/**
	 * The most entries read from one directory of tags.
	 *
	 * @var int
	 */
	private const MAX_ENTRIES = 256;

	/**
	 * The most blocks (JPEG segments, PNG or WebP chunks) walked in one file.
	 *
	 * @var int
	 */
	private const MAX_BLOCKS = 100000;

	/**
	 * The most places in an AVIF file tried as the start of its Exif data.
	 *
	 * @var int
	 */
	private const MAX_CANDIDATES = 16;

	/**
	 * The most TIFF headers of an AVIF file looked at, marked as the start of the Exif data or not.
	 *
	 * @var int
	 */
	private const MAX_HEADERS = 256;

	/**
	 * The most bytes read as one TIFF block of an AVIF file.
	 *
	 * @var int
	 */
	private const MAX_TIFF = 1048576;

	/**
	 * The most characters kept of a text value.
	 *
	 * @var int
	 */
	private const MAX_TEXT = 100;

	/**
	 * How many bytes one value of each TIFF type takes: byte, ASCII, short, long and rational.
	 *
	 * @var array<int, int>
	 */
	private const TYPE_SIZES = array(
		1 => 1,
		2 => 1,
		3 => 2,
		4 => 4,
		5 => 8,
	);

	/**
	 * Reads the camera data of an image file.
	 *
	 * @param string $bytes The file's bytes.
	 * @return Exif|null The camera data, or null when the file holds none that can be read.
	 */
	public function read( string $bytes ): ?Exif {
		if ( 'ftyp' === substr( $bytes, 4, 4 ) && $this->has_avif_brand( $bytes ) ) {
			return $this->read_avif( $bytes );
		}

		$tiff = $this->find_tiff( $bytes );

		return null === $tiff ? null : $this->read_tiff( $tiff );
	}

	/**
	 * Finds the TIFF block that holds the camera data, in whichever kind of file this is.
	 *
	 * @param string $bytes The file's bytes.
	 * @return string|null The TIFF block, or null when the file has none.
	 */
	private function find_tiff( string $bytes ): ?string {
		if ( str_starts_with( $bytes, "\xFF\xD8" ) ) {
			return $this->find_in_jpeg( $bytes );
		}

		if ( str_starts_with( $bytes, "\x89PNG\r\n\x1A\n" ) ) {
			return $this->find_in_png( $bytes );
		}

		if ( str_starts_with( $bytes, 'RIFF' ) && 'WEBP' === substr( $bytes, 8, 4 ) ) {
			return $this->find_in_webp( $bytes );
		}

		return null;
	}

	/**
	 * Finds the TIFF block in the APP1 segment of a JPEG file.
	 *
	 * @param string $bytes The file's bytes.
	 * @return string|null The TIFF block, or null.
	 */
	private function find_in_jpeg( string $bytes ): ?string {
		$length   = strlen( $bytes );
		$position = 2;

		for ( $walked = 0; $walked < self::MAX_BLOCKS && $position + 2 <= $length; ++$walked ) {
			if ( "\xFF" !== $bytes[ $position ] ) {
				return null;
			}

			$marker = ord( $bytes[ $position + 1 ] );

			if ( 0xFF === $marker ) {
				// Padding before a marker.
				++$position;
				continue;
			}

			if ( 0xD8 === $marker || 0x01 === $marker || ( $marker >= 0xD0 && $marker <= 0xD7 ) ) {
				// Markers that stand alone, with no length.
				$position += 2;
				continue;
			}

			if ( 0xDA === $marker || 0xD9 === $marker ) {
				// The picture itself, or its end: the camera data comes before.
				return null;
			}

			$size = $this->uint( $bytes, $position + 2, 2, false );

			if ( null === $size || $size < 2 ) {
				return null;
			}

			if ( 0xE1 === $marker ) {
				$data = substr( $bytes, $position + 4, $size - 2 );

				if ( str_starts_with( $data, "Exif\0\0" ) ) {
					return substr( $data, 6 );
				}
			}

			$position += 2 + $size;
		}

		return null;
	}

	/**
	 * Finds the TIFF block in the eXIf chunk of a PNG file.
	 *
	 * @param string $bytes The file's bytes.
	 * @return string|null The TIFF block, or null.
	 */
	private function find_in_png( string $bytes ): ?string {
		$length   = strlen( $bytes );
		$position = 8;

		for ( $walked = 0; $walked < self::MAX_BLOCKS && $position + 8 <= $length; ++$walked ) {
			$size = $this->uint( $bytes, $position, 4, false );

			if ( null === $size ) {
				return null;
			}

			if ( 'eXIf' === substr( $bytes, $position + 4, 4 ) ) {
				return substr( $bytes, $position + 8, $size );
			}

			// A chunk is its length, type, data and a four-byte checksum.
			$position += 12 + $size;
		}

		return null;
	}

	/**
	 * Finds the TIFF block in the EXIF chunk of a WebP file.
	 *
	 * @param string $bytes The file's bytes.
	 * @return string|null The TIFF block, or null.
	 */
	private function find_in_webp( string $bytes ): ?string {
		$length   = strlen( $bytes );
		$position = 12;

		for ( $walked = 0; $walked < self::MAX_BLOCKS && $position + 8 <= $length; ++$walked ) {
			$size = $this->uint( $bytes, $position + 4, 4, true );

			if ( null === $size ) {
				return null;
			}

			if ( 'EXIF' === substr( $bytes, $position, 4 ) ) {
				$data = substr( $bytes, $position + 8, $size );

				return str_starts_with( $data, "Exif\0\0" ) ? substr( $data, 6 ) : $data;
			}

			// A chunk is its type, length and data, padded to an even number of bytes.
			$position += 8 + $size + ( $size % 2 );
		}

		return null;
	}

	/**
	 * Tells whether the file's type box names AVIF as its brand.
	 *
	 * @param string $bytes The file's bytes.
	 * @return bool Whether the major or a compatible brand is avif or avis.
	 */
	private function has_avif_brand( string $bytes ): bool {
		$size = $this->uint( $bytes, 0, 4, false );

		if ( null === $size || $size < 16 ) {
			return false;
		}

		// The box is its size, its type, the major brand, a version, and then the compatible brands.
		$brands = substr( $bytes, 8, 4 ) . substr( $bytes, 16, $size - 16 );

		$last = strlen( $brands ) - 4;

		for ( $offset = 0; $offset <= $last; $offset += 4 ) {
			if ( in_array( substr( $brands, $offset, 4 ), array( 'avif', 'avis' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Reads the camera data of an AVIF file. Its Exif item holds a four-byte offset and then the data: the data starts with an `Exif\0\0` marker, or with the TIFF header itself. Every place a TIFF header sits after one of those is tried, in file order, until one gives camera data. Only a limited number of headers are looked at, so a crafted file can't make the search slow.
	 *
	 * @param string $bytes The file's bytes.
	 * @return Exif|null The camera data, or null when no candidate gives any.
	 */
	private function read_avif( string $bytes ): ?Exif {
		$little = strpos( $bytes, "II*\0" );
		$big    = strpos( $bytes, "MM\0*" );
		$tried  = 0;

		// Each header found is looked at once, and each search resumes where the last stopped, so the file is read through once however many headers it holds.
		for ( $examined = 0; $examined < self::MAX_HEADERS && $tried < self::MAX_CANDIDATES; ++$examined ) {
			if ( false === $little && false === $big ) {
				return null;
			}

			if ( false === $big || ( false !== $little && $little < $big ) ) {
				$found  = $little;
				$little = strpos( $bytes, "II*\0", $found + 1 );
			} else {
				$found = $big;
				$big   = strpos( $bytes, "MM\0*", $found + 1 );
			}

			if ( ! $this->follows_exif_item_start( $bytes, $found ) ) {
				continue;
			}

			++$tried;
			$exif = $this->read_tiff( substr( $bytes, $found, self::MAX_TIFF ) );

			if ( null !== $exif ) {
				return $exif;
			}
		}

		return null;
	}

	/**
	 * Tells whether a TIFF header sits where an Exif item's data starts: right after the `Exif\0\0` marker, or right after an offset field of zero.
	 *
	 * @param string $bytes    The file's bytes.
	 * @param int    $position Where the TIFF header is.
	 * @return bool Whether the header is preceded by the marker or by a zero offset.
	 */
	private function follows_exif_item_start( string $bytes, int $position ): bool {
		return ( $position >= 6 && "Exif\0\0" === substr( $bytes, $position - 6, 6 ) )
			|| ( $position >= 4 && 0 === $this->uint( $bytes, $position - 4, 4, false ) );
	}

	/**
	 * Reads the camera data from a TIFF block.
	 *
	 * @param string $tiff The TIFF block.
	 * @return Exif|null The camera data, or null when the block holds none that can be read.
	 */
	private function read_tiff( string $tiff ): ?Exif {
		$order = substr( $tiff, 0, 2 );

		if ( 'II' !== $order && 'MM' !== $order ) {
			return null;
		}

		$little = 'II' === $order;
		$first  = $this->uint( $tiff, 4, 4, $little );

		if ( 42 !== $this->uint( $tiff, 2, 2, $little ) || null === $first ) {
			return null;
		}

		$seen    = array();
		$make    = null;
		$model   = null;
		$pointer = null;

		foreach ( $this->entries( $tiff, $first, $little, $seen ) as $entry ) {
			switch ( $entry['tag'] ) {
				case 0x010F:
					$make = $this->text( $tiff, $entry, $little );
					break;
				case 0x0110:
					$model = $this->text( $tiff, $entry, $little );
					break;
				case 0x8769:
					$pointer = 4 === $entry['type'] && 1 === $entry['count'] ? $this->uint( $tiff, $entry['field'], 4, $little ) : null;
					break;
			}
		}

		$lens     = null;
		$aperture = null;
		$exposure = null;
		$focal    = null;
		$iso      = null;
		$taken    = null;

		foreach ( null === $pointer ? array() : $this->entries( $tiff, $pointer, $little, $seen ) as $entry ) {
			switch ( $entry['tag'] ) {
				case 0x829A:
					$exposure = $this->positive( $this->rational( $tiff, $entry, $little ) );
					break;
				case 0x829D:
					$aperture = $this->positive( $this->rational( $tiff, $entry, $little ) );
					break;
				case 0x8827:
					$iso = $this->whole( $tiff, $entry, $little );
					break;
				case 0x9003:
					$taken = $this->timestamp( $this->text( $tiff, $entry, $little ) );
					break;
				case 0x920A:
					$focal = $this->positive( $this->rational( $tiff, $entry, $little ) );
					break;
				case 0xA434:
					$lens = $this->text( $tiff, $entry, $little );
					break;
			}
		}

		$values = array( $make, $model, $lens, $aperture, $exposure, $focal, $iso, $taken );

		if ( array() === array_filter( $values, static fn( $value ): bool => null !== $value ) ) {
			return null;
		}

		return new Exif( $make, $model, $lens, $aperture, $exposure, $focal, $iso, $taken );
	}

	/**
	 * Lists the entries of a directory of tags, unless it was read already.
	 *
	 * @param string           $tiff   The TIFF block.
	 * @param int              $offset Where the directory starts.
	 * @param bool             $little Whether numbers are little-endian.
	 * @param array<int, true> $seen The offsets of the directories read so far; this one is added.
	 * @return list<array{tag: int, type: int, count: int, field: int}> The entries that fit in the block.
	 */
	private function entries( string $tiff, int $offset, bool $little, array &$seen ): array {
		if ( isset( $seen[ $offset ] ) ) {
			return array();
		}

		$seen[ $offset ] = true;
		$total           = $this->uint( $tiff, $offset, 2, $little );
		$entries         = array();
		$limit           = min( $total ?? 0, self::MAX_ENTRIES );

		for ( $index = 0; $index < $limit; ++$index ) {
			$start = $offset + 2 + 12 * $index;
			$tag   = $this->uint( $tiff, $start, 2, $little );
			$type  = $this->uint( $tiff, $start + 2, 2, $little );
			$count = $this->uint( $tiff, $start + 4, 4, $little );

			if ( null === $tag || null === $type || null === $count || $start + 12 > strlen( $tiff ) ) {
				break;
			}

			$entries[] = array(
				'tag'   => $tag,
				'type'  => $type,
				'count' => $count,
				'field' => $start + 8,
			);
		}

		return $entries;
	}

	/**
	 * Reads the bytes of an entry's value, wherever the entry keeps them.
	 *
	 * @param string                                             $tiff   The TIFF block.
	 * @param array{tag: int, type: int, count: int, field: int} $entry  The entry.
	 * @param bool                                               $little Whether numbers are little-endian.
	 * @return string|null The value's bytes, or null when the type is unknown or the value doesn't fit in the block.
	 */
	private function value_bytes( string $tiff, array $entry, bool $little ): ?string {
		$unit = self::TYPE_SIZES[ $entry['type'] ] ?? null;

		if ( null === $unit || $entry['count'] < 1 ) {
			return null;
		}

		$size = $unit * $entry['count'];

		if ( $size > strlen( $tiff ) ) {
			return null;
		}

		// A value of four bytes or fewer sits in the entry itself; a longer one is somewhere else in the block.
		$start = $size <= 4 ? $entry['field'] : $this->uint( $tiff, $entry['field'], 4, $little );

		if ( null === $start || $start + $size > strlen( $tiff ) ) {
			return null;
		}

		return substr( $tiff, $start, $size );
	}

	/**
	 * Reads an entry's text.
	 *
	 * @param string                                             $tiff   The TIFF block.
	 * @param array{tag: int, type: int, count: int, field: int} $entry  The entry.
	 * @param bool                                               $little Whether numbers are little-endian.
	 * @return string|null The text, cut at its first NUL and cleaned, or null when it is empty or isn't text.
	 */
	private function text( string $tiff, array $entry, bool $little ): ?string {
		$bytes = 2 === $entry['type'] ? $this->value_bytes( $tiff, $entry, $little ) : null;

		if ( null === $bytes ) {
			return null;
		}

		$text = explode( "\0", $bytes )[0];
		$text = trim( (string) preg_replace( '/[\x00-\x1F\x7F]/', '', $text ) );
		$text = mb_substr( $text, 0, self::MAX_TEXT, 'UTF-8' );

		return '' === $text ? null : $text;
	}

	/**
	 * Reads an entry's first value as a fraction: a rational, or two shorts standing in for one.
	 *
	 * @param string                                             $tiff   The TIFF block.
	 * @param array{tag: int, type: int, count: int, field: int} $entry  The entry.
	 * @param bool                                               $little Whether numbers are little-endian.
	 * @return float|null The fraction's value, or null when it can't be read or its denominator is zero.
	 */
	private function rational( string $tiff, array $entry, bool $little ): ?float {
		$bytes = $this->value_bytes( $tiff, $entry, $little );

		if ( null === $bytes ) {
			return null;
		}

		if ( 5 === $entry['type'] ) {
			$numerator   = $this->uint( $bytes, 0, 4, $little );
			$denominator = $this->uint( $bytes, 4, 4, $little );
		} elseif ( 3 === $entry['type'] && 2 === $entry['count'] ) {
			$numerator   = $this->uint( $bytes, 0, 2, $little );
			$denominator = $this->uint( $bytes, 2, 2, $little );
		} else {
			return null;
		}

		return null === $numerator || null === $denominator || 0 === $denominator ? null : $numerator / $denominator;
	}

	/**
	 * Reads an entry's first value as a whole number.
	 *
	 * @param string                                             $tiff   The TIFF block.
	 * @param array{tag: int, type: int, count: int, field: int} $entry  The entry.
	 * @param bool                                               $little Whether numbers are little-endian.
	 * @return int|null The number when it is a short or a long above zero, else null.
	 */
	private function whole( string $tiff, array $entry, bool $little ): ?int {
		if ( 3 !== $entry['type'] && 4 !== $entry['type'] ) {
			return null;
		}

		$bytes = $this->value_bytes( $tiff, $entry, $little );
		$value = null === $bytes ? null : $this->uint( $bytes, 0, 3 === $entry['type'] ? 2 : 4, $little );

		return null === $value || $value < 1 ? null : $value;
	}

	/**
	 * Keeps a measurement only when it is above zero.
	 *
	 * @param float|null $value The measurement.
	 * @return float|null The measurement, or null when it is missing or not above zero.
	 */
	private function positive( ?float $value ): ?float {
		return null !== $value && $value > 0 ? $value : null;
	}

	/**
	 * Turns the file's date and time, which has no time zone, into a Unix timestamp read as UTC.
	 *
	 * @param string|null $text The date and time, as YYYY:MM:DD HH:MM:SS.
	 * @return int|null The timestamp, or null when the text isn't a real date and time.
	 */
	private function timestamp( ?string $text ): ?int {
		if ( null === $text || 1 !== preg_match( '/^(\d{4}):(\d{2}):(\d{2}) (\d{2}):(\d{2}):(\d{2})$/', $text, $parts ) ) {
			return null;
		}

		[ , $year, $month, $day, $hour, $minute, $second ] = array_map( 'intval', $parts );

		if ( ! checkdate( $month, $day, $year ) || $hour > 23 || $minute > 59 || $second > 59 ) {
			return null;
		}

		$date = new \DateTimeImmutable( sprintf( '%04d-%02d-%02d %02d:%02d:%02d', $year, $month, $day, $hour, $minute, $second ), new \DateTimeZone( 'UTC' ) );

		return $date->getTimestamp();
	}

	/**
	 * Reads an unsigned whole number from the bytes, if it fits in them.
	 *
	 * @param string $data   The bytes.
	 * @param int    $offset Where the number starts.
	 * @param int    $size   Its size in bytes: 2 or 4.
	 * @param bool   $little Whether it is little-endian.
	 * @return int|null The number, or null when it runs past the end of the bytes.
	 */
	private function uint( string $data, int $offset, int $size, bool $little ): ?int {
		if ( $offset < 0 || $offset + $size > strlen( $data ) ) {
			return null;
		}

		$format = 2 === $size ? ( $little ? 'v' : 'n' ) : ( $little ? 'V' : 'N' );
		$values = unpack( $format, substr( $data, $offset, $size ) );

		return is_array( $values ) && is_int( $values[1] ?? null ) ? $values[1] : null;
	}
}
