<?php
/**
 * Finds the series of a photo and its photos.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads a photo's series from WordPress: its first series, and the photos in it.
 */
final class SeriesPhotos {

	/**
	 * Creates the reader.
	 *
	 * @param PostDates $dates Reads the dates of the photos.
	 */
	public function __construct(
		private readonly PostDates $dates
	) {}

	/**
	 * Finds a photo's series.
	 *
	 * @param int $post_id The photo's ID.
	 * @return Series|null The photo's first series with the order of its photos, or null when it has none. The photo being asked about is always in the order, whatever its status.
	 */
	public function for_photo( int $post_id ): ?Series {
		$term_ids = wp_get_object_terms( $post_id, ContentTypes::SERIES, array( 'fields' => 'ids' ) );

		if ( ! is_array( $term_ids ) || array() === $term_ids ) {
			return null;
		}

		$term_id = (int) reset( $term_ids );
		$name    = get_term_field( 'name', $term_id, ContentTypes::SERIES );
		$url     = get_term_link( $term_id, ContentTypes::SERIES );
		$all     = array_values( array_unique( array_merge( array( $post_id ), $this->published_in( $term_id ) ) ) );

		return new Series( $term_id, is_string( $name ) ? $name : '', is_string( $url ) ? $url : null, $this->order_from( $all ) );
	}

	/**
	 * Finds the published photos of a series and puts them in frame order.
	 *
	 * @param int $term_id The series' term ID.
	 * @return SeriesOrder The series' published photos in frame order. Photos that are not published are not in it.
	 */
	public function order_of( int $term_id ): SeriesOrder {
		return $this->order_from( $this->published_in( $term_id ) );
	}

	/**
	 * Puts photos in frame order, reading their meta and posts in two queries instead of two per photo.
	 *
	 * @param array<int, int> $ids The photos' IDs, without repeats.
	 * @return SeriesOrder The photos in frame order.
	 */
	private function order_from( array $ids ): SeriesOrder {
		$members = array();

		// One query for every photo's meta and one for their posts, instead of one of each per photo.
		update_meta_cache( 'post', $ids );
		_prime_post_caches( $ids, false, false );

		foreach ( $ids as $id ) {
			$members[] = new SeriesMember( $id, $this->dates->taken( $id ), $this->dates->timestamp( $id ) );
		}

		return new SeriesOrder( $members );
	}

	/**
	 * Finds the published photos of a series, without a taxonomy query.
	 *
	 * @param int $term_id The series' term ID.
	 * @return list<int> The IDs of the published photos in the series, in no particular order.
	 */
	private function published_in( int $term_id ): array {
		$object_ids = get_objects_in_term( $term_id, ContentTypes::SERIES );

		// A series with no objects must not reach get_posts(): an empty post__in matches every post.
		if ( ! is_array( $object_ids ) || array() === $object_ids ) {
			return array();
		}

		$ids = get_posts(
			array(
				'post_type'      => ContentTypes::POST_TYPE,
				'post_status'    => 'publish',
				'fields'         => 'ids',
				'posts_per_page' => -1,
				'no_found_rows'  => true,
				'post__in'       => array_map( 'intval', $object_ids ),
			)
		);

		return array_values( array_map( 'intval', $ids ) );
	}
}
