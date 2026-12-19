<?php
/**
 * The sample photos' content, checked.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif\Demo;

defined( 'ABSPATH' ) || exit;

/**
 * The series and photographs content.json describes, once every field has been checked.
 *
 * The content is read from a file, so it is untrusted: anything that doesn't fit is rejected with an exception, never quietly fixed. The class calls no WordPress function.
 */
final class DemoContent {

	/**
	 * The number of seconds in a day.
	 *
	 * @var int
	 */
	private const DAY = 86400;

	/**
	 * The start of every source address: the photo's page in the WordPress Photo Directory.
	 *
	 * @var string
	 */
	private const SOURCE_PREFIX = 'https://wordpress.org/photos/photo/';

	/**
	 * Keeps the checked series.
	 *
	 * @param list<array{name: string, photos: list<array{file: string, title: string, description: string, place: string, published: int}>}> $series The series, in order, with each photo's publication date as a Unix timestamp.
	 */
	private function __construct( private array $series ) {
	}

	/**
	 * Checks decoded content.json data and resolves its publication dates.
	 *
	 * @param mixed $data The decoded content.
	 * @param int   $now  The current time as a Unix timestamp, which the days-ago counts are taken from.
	 * @return self The checked content.
	 * @throws \InvalidArgumentException When anything in the data does not fit.
	 */
	public static function from_array( mixed $data, int $now ): self {
		if ( ! is_array( $data ) || ! is_array( $data['series'] ?? null ) || ! array_is_list( $data['series'] ) ) {
			throw new \InvalidArgumentException( 'The sample content must be an object with a list of series.' );
		}

		if ( array() === $data['series'] ) {
			throw new \InvalidArgumentException( 'The sample content must hold at least one series.' );
		}

		$series = array();
		$files  = array();

		foreach ( $data['series'] as $series_index => $entry ) {
			$series[] = self::series_from( $entry, (int) $series_index, $now, $files );
		}

		return new self( $series );
	}

	/**
	 * Returns the series, in order.
	 *
	 * @return list<array{name: string, photos: list<array{file: string, title: string, description: string, place: string, published: int}>}> Each series' name and photos; each photo's `published` is a Unix timestamp.
	 */
	public function series(): array {
		return $this->series;
	}

	/**
	 * Checks one series.
	 *
	 * @param mixed               $entry        The series as decoded.
	 * @param int                 $series_index The series' place in the list, from 0.
	 * @param int                 $now          The current time as a Unix timestamp.
	 * @param array<string, true> $files        The file names met so far, which this adds to.
	 * @return array{name: string, photos: list<array{file: string, title: string, description: string, place: string, published: int}>} The checked series.
	 * @throws \InvalidArgumentException When anything in the series does not fit.
	 */
	private static function series_from( mixed $entry, int $series_index, int $now, array &$files ): array {
		if ( ! is_array( $entry ) || ! is_string( $entry['name'] ?? null ) || '' === $entry['name'] ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d needs a name.', (int) $series_index ) );
		}

		if ( ! is_array( $entry['photos'] ?? null ) || array() === $entry['photos'] || ! array_is_list( $entry['photos'] ) ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d needs at least one photo.', (int) $series_index ) );
		}

		$photos = array();

		foreach ( $entry['photos'] as $photo_index => $photo ) {
			$photos[] = self::photo_from( $photo, (int) $series_index, (int) $photo_index, $now, $files );
		}

		return array(
			'name'   => $entry['name'],
			'photos' => $photos,
		);
	}

	/**
	 * Checks one photo.
	 *
	 * @param mixed               $photo        The photo as decoded.
	 * @param int                 $series_index The photo's series' place in the list, from 0.
	 * @param int                 $photo_index  The photo's place in its series, from 0.
	 * @param int                 $now          The current time as a Unix timestamp.
	 * @param array<string, true> $files        The file names met so far, which this adds to.
	 * @return array{file: string, title: string, description: string, place: string, published: int} The checked photo, with its publication date as a Unix timestamp.
	 * @throws \InvalidArgumentException When anything in the photo does not fit.
	 */
	private static function photo_from( mixed $photo, int $series_index, int $photo_index, int $now, array &$files ): array {
		if ( ! is_array( $photo ) || ! is_string( $photo['file'] ?? null ) || 1 !== preg_match( '/^[a-z0-9-]+\.jpg$/', $photo['file'] ) ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d: the file must be a lowercase name ending in .jpg, such as still-water.jpg.', (int) $series_index, (int) $photo_index ) );
		}

		if ( isset( $files[ $photo['file'] ] ) ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d: its file is listed twice.', (int) $series_index, (int) $photo_index ) );
		}

		$files[ $photo['file'] ] = true;

		if ( ! is_string( $photo['title'] ?? null ) || '' === $photo['title'] ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d needs a title.', (int) $series_index, (int) $photo_index ) );
		}

		if ( ! is_string( $photo['description'] ?? null ) || '' === $photo['description'] ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d needs a description, its alt text.', (int) $series_index, (int) $photo_index ) );
		}

		if ( ! is_string( $photo['place'] ?? null ) ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d: the place must be text, empty when unknown.', (int) $series_index, (int) $photo_index ) );
		}

		if ( ! is_int( $photo['published'] ?? null ) || $photo['published'] < 0 ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d: published must be a whole number of days ago, 0 or more.', (int) $series_index, (int) $photo_index ) );
		}

		if ( ! is_string( $photo['source'] ?? null ) || ! str_starts_with( $photo['source'], self::SOURCE_PREFIX ) ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d: the source must be the photo\'s page in the WordPress Photo Directory.', (int) $series_index, (int) $photo_index ) );
		}

		if ( ! is_string( $photo['author'] ?? null ) || '' === $photo['author'] ) {
			throw new \InvalidArgumentException( sprintf( 'Series %1$d, photo %2$d needs its photographer.', (int) $series_index, (int) $photo_index ) );
		}

		return array(
			'file'        => $photo['file'],
			'title'       => $photo['title'],
			'description' => $photo['description'],
			'place'       => $photo['place'],
			'published'   => $now - $photo['published'] * self::DAY,
		);
	}
}
