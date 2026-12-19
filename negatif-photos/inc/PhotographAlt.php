<?php
/**
 * The alternative text of a photo's photograph, when it has none of its own.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Gives a photo's photograph the photo's title as its alternative text when its alt text is empty, so the photograph is never printed with no description at all. A photograph with alt text of its own, and any image that isn't a photo's photograph, is left as it is.
 */
final class PhotographAlt {

	/**
	 * Hooks the fallback into the attributes WordPress prints an image with.
	 */
	public function register(): void {
		add_filter( 'wp_get_attachment_image_attributes', array( $this, 'filter' ), 10, 2 );
	}

	/**
	 * Fills in the alternative text of the photograph of the photo being shown, when it is empty. WordPress escapes the attributes when it prints the image, so the title is returned as it is, without its tags.
	 *
	 * @param array<string, mixed> $attributes The image's attributes.
	 * @param object               $attachment The image's attachment, a `WP_Post`.
	 * @return array<string, mixed> The image's attributes.
	 */
	public function filter( array $attributes, object $attachment ): array {
		$alt = $attributes['alt'] ?? '';

		if ( is_string( $alt ) && '' !== trim( $alt ) ) {
			return $attributes;
		}

		$photo = get_the_ID();
		$image = property_exists( $attachment, 'ID' ) && is_numeric( $attachment->ID ) ? (int) $attachment->ID : 0;

		if ( ! is_int( $photo ) || $photo < 1 || ContentTypes::POST_TYPE !== get_post_type( $photo ) || $image < 1 || (int) get_post_thumbnail_id( $photo ) !== $image ) {
			return $attributes;
		}

		$title = trim( wp_strip_all_tags( get_post_field( 'post_title', $photo, 'raw' ) ) );

		if ( '' !== $title ) {
			$attributes['alt'] = $title;
		}

		return $attributes;
	}
}
