<?php
/**
 * A photo's place in time.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads when a post was published or last dated, in GMT.
 */
final class PostDates {

	/**
	 * Creates the reader of post dates.
	 *
	 * @param Clock $clock Tells the time for a post that has no date yet.
	 */
	public function __construct(
		private readonly Clock $clock
	) {}

	/**
	 * Reads when a photo's picture was taken, as the plugin saved it.
	 *
	 * @param int $post_id The photo's ID.
	 * @return int The time as a Unix timestamp, or 0 when none was saved.
	 */
	public function taken( int $post_id ): int {
		$taken = get_post_meta( $post_id, ContentTypes::TAKEN, true );

		return is_numeric( $taken ) ? absint( $taken ) : 0;
	}

	/**
	 * Reads a post's GMT date.
	 *
	 * @param int $post_id The post's ID.
	 * @return int The date as a Unix timestamp, or the current time for a draft that has no date yet.
	 */
	public function timestamp( int $post_id ): int {
		$date = get_post_field( 'post_date_gmt', $post_id );

		if ( '' === $date || str_starts_with( $date, '0000-00-00' ) ) {
			return $this->clock->now();
		}

		$timestamp = strtotime( $date . ' UTC' );

		return false === $timestamp ? $this->clock->now() : $timestamp;
	}
}
