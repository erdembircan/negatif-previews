<?php
/**
 * Offers every series to the theme as a contact sheet.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Answers the theme's `negatif_photos_contact_sheets` filter with every series that has a photograph to show: its photos in frame order, its years, when its last frame was taken, and how many photos it gained in the last 30 days. The theme decides how that looks.
 */
final class ContactSheets {

	/**
	 * The filter the theme asks the question with.
	 *
	 * @var string
	 */
	public const FILTER = 'negatif_photos_contact_sheets';

	/**
	 * How many seconds back a photo counts as added: 30 days of 86,400 seconds.
	 *
	 * @var int
	 */
	private const RECENT = 30 * 86400;

	/**
	 * Creates the contact sheets.
	 *
	 * @param SeriesPhotos  $series Finds the published photos of a series, in frame order.
	 * @param PostDates     $dates  Reads when a photo was taken and published.
	 * @param Clock         $clock  Tells the time, which says how recent a photo is.
	 * @param SeriesNumbers $numbers Reads the number each series was given.
	 */
	public function __construct(
		private readonly SeriesPhotos $series,
		private readonly PostDates $dates,
		private readonly Clock $clock,
		private readonly SeriesNumbers $numbers
	) {}

	/**
	 * Hooks the answer into the theme's filter.
	 */
	public function register(): void {
		add_filter( self::FILTER, array( $this, 'sheets' ) );
	}

	/**
	 * Answers the filter: it replaces whatever came in, which is only the theme's empty list or another plugin's.
	 *
	 * @param mixed $sheets What the filter held before: an array, or anything another plugin left in its place, which is ignored.
	 * @return list<array{id: int, number: int, name: string, url: string, first_year: int, last_year: int, added: int, added_at: int, last_taken: int, frames: list<array{frame: int, title: string, url: string, image: int}>}> One entry for every series that has at least one photograph to show, by name.
	 */
	public function sheets( mixed $sheets ): array {
		unset( $sheets );

		$term_ids = get_terms(
			array(
				'taxonomy'   => ContentTypes::SERIES,
				'hide_empty' => true,
				'orderby'    => 'name',
				'order'      => 'ASC',
				'fields'     => 'ids',
			)
		);
		$answer   = array();

		if ( ! is_array( $term_ids ) ) {
			return $answer;
		}

		foreach ( $term_ids as $term_id ) {
			$sheet = $this->sheet( (int) $term_id );

			if ( null !== $sheet ) {
				$answer[] = $sheet;
			}
		}

		return $answer;
	}

	/**
	 * Builds one series' contact sheet.
	 *
	 * @param int $term_id The series' term ID.
	 * @return array{id: int, number: int, name: string, url: string, first_year: int, last_year: int, added: int, added_at: int, last_taken: int, frames: list<array{frame: int, title: string, url: string, image: int}>}|null The sheet, or null when the series has no photograph to show or no address.
	 */
	private function sheet( int $term_id ): ?array {
		$ids    = $this->series->order_of( $term_id )->ids();
		$name   = get_term_field( 'name', $term_id, ContentTypes::SERIES );
		$url    = get_term_link( $term_id, ContentTypes::SERIES );
		$frames = array();

		foreach ( $ids as $index => $id ) {
			$frames[] = $this->frame( $index + 1, $id );
		}

		if ( ! is_string( $name ) || ! is_string( $url ) || array() === $ids || 0 === count( array_filter( $frames, static fn( array $frame ): bool => $frame['image'] > 0 ) ) ) {
			return null;
		}

		$recent  = $this->recent( $ids );
		$all_new = count( $recent ) === count( $ids );
		$added   = $all_new ? 0 : count( $recent );

		return array(
			'id'         => $term_id,
			'number'     => $this->numbers->number_of( $term_id ),
			'name'       => $name,
			'url'        => $url,
			'first_year' => $this->year( $ids[0] ),
			'last_year'  => $this->year( $ids[ count( $ids ) - 1 ] ),
			'added'      => $added,
			'added_at'   => 0 === $added ? 0 : max( $recent ),
			'last_taken' => post_password_required( $ids[ count( $ids ) - 1 ] ) ? 0 : $this->moment( $ids[ count( $ids ) - 1 ] ),
			'frames'     => $frames,
		);
	}

	/**
	 * Describes one frame of a sheet. A password-protected photo keeps its place and gives nothing else.
	 *
	 * @param int $number The frame's number, from 1.
	 * @param int $id     The photo's ID.
	 * @return array{frame: int, title: string, url: string, image: int} The frame.
	 */
	private function frame( int $number, int $id ): array {
		if ( post_password_required( $id ) ) {
			return array(
				'frame' => $number,
				'title' => '',
				'url'   => '',
				'image' => 0,
			);
		}

		$title = get_post_field( 'post_title', $id );
		$url   = get_permalink( $id );

		return array(
			'frame' => $number,
			'title' => $title,
			'url'   => is_string( $url ) ? $url : '',
			'image' => max( 0, (int) get_post_thumbnail_id( $id ) ),
		);
	}

	/**
	 * Finds when the photos published in the last 30 days were published.
	 *
	 * @param array<int, int> $ids The series' photos.
	 * @return list<int> The GMT post dates of those photos, as Unix timestamps.
	 */
	private function recent( array $ids ): array {
		$since  = $this->clock->now() - self::RECENT;
		$recent = array();

		foreach ( $ids as $id ) {
			$published = $this->dates->timestamp( $id );

			if ( $published >= $since ) {
				$recent[] = $published;
			}
		}

		return $recent;
	}

	/**
	 * Finds when a photo was taken: when the picture was taken, else its GMT post date.
	 *
	 * @param int $id The photo's ID.
	 * @return int The time, as a Unix timestamp.
	 */
	private function moment( int $id ): int {
		$taken = $this->dates->taken( $id );

		return 0 === $taken ? $this->dates->timestamp( $id ) : $taken;
	}

	/**
	 * Finds the year a photo was taken in, in the site's time zone.
	 *
	 * @param int $id The photo's ID.
	 * @return int The year.
	 */
	private function year( int $id ): int {
		return (int) wp_date( 'Y', $this->moment( $id ) );
	}
}
