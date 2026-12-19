<?php
/**
 * Gathers a photo's details from WordPress.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads a photo's place, series and photograph metadata out of WordPress into a Photo.
 */
final class PhotoFacts {

	/**
	 * Creates the reader.
	 *
	 * @param SeriesPhotos $series Finds a photo's series.
	 * @param PostDates    $dates  Reads when a photo's picture was taken.
	 */
	public function __construct(
		private readonly SeriesPhotos $series,
		private readonly PostDates $dates
	) {}

	/**
	 * Gathers a photo's details.
	 *
	 * @param int $post_id The post's ID.
	 * @return Photo|null The photo's details, or null when the post isn't a photo or is password-protected and its password has not been entered.
	 */
	public function read( int $post_id ): ?Photo {
		if ( ContentTypes::POST_TYPE !== get_post_type( $post_id ) || post_password_required( $post_id ) ) {
			return null;
		}

		$series = $this->series->for_photo( $post_id );
		$image  = $this->image_meta( (int) get_post_thumbnail_id( $post_id ) );

		return new Photo(
			$post_id,
			$series,
			$this->place( $post_id ),
			$this->dates->taken( $post_id ),
			$this->image_text( $image, 'camera' ),
			$this->image_text( $image, 'lens' ),
			$this->image_number( $image, 'aperture' ),
			$this->image_number( $image, 'shutter_speed' ),
			null === $this->image_number( $image, 'iso' ) ? null : (int) $this->image_number( $image, 'iso' ),
			$this->frame_url( $post_id, $series?->order->previous( $post_id ) ),
			$this->frame_url( $post_id, $series?->order->next( $post_id ) )
		);
	}

	/**
	 * Reads the name of a photo's place: its first one.
	 *
	 * @param int $post_id The photo's ID.
	 * @return string The place's name, or an empty string when the photo has none.
	 */
	private function place( int $post_id ): string {
		$names = wp_get_object_terms( $post_id, ContentTypes::PLACE, array( 'fields' => 'names' ) );

		return is_array( $names ) && isset( $names[0] ) ? $names[0] : '';
	}

	/**
	 * Reads the camera data WordPress keeps for an image.
	 *
	 * @param int $attachment_id The image's ID; 0 for none.
	 * @return array<mixed> The image's metadata, which is empty when it has none.
	 */
	private function image_meta( int $attachment_id ): array {
		$meta = $attachment_id > 0 ? wp_get_attachment_metadata( $attachment_id ) : false;
		$exif = is_array( $meta ) ? ( $meta['image_meta'] ?? null ) : null;

		return is_array( $exif ) ? $exif : array();
	}

	/**
	 * Reads a text value of an image's camera data.
	 *
	 * @param array<mixed> $image The image's camera data.
	 * @param string       $key   The key.
	 * @return string The value, or an empty string.
	 */
	private function image_text( array $image, string $key ): string {
		$value = $image[ $key ] ?? '';

		return is_string( $value ) ? $value : '';
	}

	/**
	 * Reads a number of an image's camera data, where WordPress writes zero for a missing one.
	 *
	 * @param array<mixed> $image The image's camera data.
	 * @param string       $key   The key.
	 * @return float|null The number, or null when it is missing or not above zero.
	 */
	private function image_number( array $image, string $key ): ?float {
		$value = $image[ $key ] ?? null;

		return is_numeric( $value ) && (float) $value > 0 ? (float) $value : null;
	}

	/**
	 * Finds the address of another frame of the photo's series.
	 *
	 * @param int      $post_id The photo's ID.
	 * @param int|null $frame   The other frame's ID, if there is one.
	 * @return string|null The frame's address, or null when there is none.
	 */
	private function frame_url( int $post_id, ?int $frame ): ?string {
		if ( null === $frame || $frame === $post_id ) {
			return null;
		}

		$url = get_permalink( $frame );

		return is_string( $url ) ? $url : null;
	}
}
