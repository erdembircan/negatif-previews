<?php
/**
 * Keeps a photo's saved details in step with its photograph.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * When a photo is saved, writes the time its picture was taken and gives the photograph its alternative text.
 */
final class PhotoSync {

	/**
	 * The meta key of an image's alternative text.
	 *
	 * @var string
	 */
	private const ALT_TEXT = '_wp_attachment_image_alt';

	/**
	 * Creates the sync.
	 *
	 * @param PostDates $dates Reads a post's date, and the time for a draft that has none.
	 */
	public function __construct(
		private readonly PostDates $dates
	) {}

	/**
	 * Hooks the sync into WordPress: after a photo is saved, and after it is saved over REST, when its meta and photograph are saved too.
	 */
	public function register(): void {
		add_action( 'save_post_' . ContentTypes::POST_TYPE, array( $this, 'on_save' ) );
		add_action( 'rest_after_insert_' . ContentTypes::POST_TYPE, array( $this, 'on_rest_insert' ) );
	}

	/**
	 * Syncs a photo that was saved.
	 *
	 * @param int $post_id The photo's ID.
	 */
	public function on_save( int $post_id ): void {
		$this->sync( $post_id );
	}

	/**
	 * Syncs a photo that was saved over REST.
	 *
	 * @param \WP_Post $post The photo.
	 */
	public function on_rest_insert( \WP_Post $post ): void {
		$this->sync( $post->ID );
	}

	/**
	 * Writes when the picture was taken, and copies the alt text into the photograph's alternative text.
	 *
	 * @param int $post_id The photo's ID.
	 */
	public function sync( int $post_id ): void {
		if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		$attachment_id = (int) get_post_thumbnail_id( $post_id );

		update_post_meta( $post_id, ContentTypes::TAKEN, $this->taken( $post_id, $attachment_id ) );

		$description = get_post_meta( $post_id, ContentTypes::DESCRIPTION, true );

		if ( $attachment_id > 0 && is_string( $description ) && '' !== $description && current_user_can( 'edit_post', $attachment_id ) ) {
			update_post_meta( $attachment_id, self::ALT_TEXT, wp_slash( $description ) );
		}
	}

	/**
	 * Finds when a picture was taken: from the photograph's camera data, else the photo's date, else now.
	 *
	 * @param int $post_id       The photo's ID.
	 * @param int $attachment_id The photograph's ID; 0 for none.
	 * @return int The time as a Unix timestamp.
	 */
	private function taken( int $post_id, int $attachment_id ): int {
		$taken = $attachment_id > 0 ? $this->camera_timestamp( wp_get_attachment_metadata( $attachment_id ) ) : 0;

		return $taken > 0 ? $taken : $this->dates->timestamp( $post_id );
	}

	/**
	 * Reads the time a picture was taken out of an image's metadata.
	 *
	 * @param mixed $metadata The metadata WordPress keeps for the image.
	 * @return int The Unix timestamp, or 0 when the metadata holds none.
	 */
	private function camera_timestamp( mixed $metadata ): int {
		$exif  = is_array( $metadata ) ? ( $metadata['image_meta'] ?? null ) : null;
		$taken = is_array( $exif ) ? ( $exif['created_timestamp'] ?? null ) : null;

		return is_numeric( $taken ) ? (int) $taken : 0;
	}
}
