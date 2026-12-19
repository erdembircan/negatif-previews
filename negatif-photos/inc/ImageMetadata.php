<?php
/**
 * Adds camera data to the metadata WordPress keeps for an image.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the camera data of JPEG, PNG, WebP and AVIF files, which WordPress reads only for some of them, into the image's metadata.
 */
final class ImageMetadata {

	/**
	 * Creates the reader of image metadata.
	 *
	 * @param ImageFiles $files  Where the image files are read from.
	 * @param ExifReader $reader Reads the camera data from a file's bytes.
	 */
	public function __construct(
		private readonly ImageFiles $files,
		private readonly ExifReader $reader
	) {}

	/**
	 * Hooks the reader into WordPress.
	 */
	public function register(): void {
		add_filter( 'wp_read_image_metadata', array( $this, 'filter' ), 10, 3 );
	}

	/**
	 * Adds what the file says about the camera to the image's metadata.
	 *
	 * WordPress and other plugins pass whatever they have, which for a file that isn't an image can be false or null, so nothing is assumed about the arguments.
	 *
	 * @param mixed $meta       The metadata WordPress read.
	 * @param mixed $file       The image's path.
	 * @param mixed $image_type The image's type, one of the IMAGETYPE_ constants.
	 * @return mixed The metadata, with the camera data merged in when the file is a JPEG, PNG, WebP or AVIF image.
	 */
	public function filter( $meta, $file = '', $image_type = 0 ) {
		if ( ! is_array( $meta ) || ! is_string( $file ) || ! in_array( $image_type, array( IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_AVIF ), true ) ) {
			return $meta;
		}

		$bytes = $this->files->contents( $file );
		$exif  = null === $bytes ? null : $this->reader->read( $bytes );

		if ( null === $exif ) {
			$meta['lens'] = $meta['lens'] ?? '';

			return $meta;
		}

		$camera = $exif->camera();

		if ( null !== $camera ) {
			$meta['camera'] = sanitize_text_field( $camera );
		}

		$meta['lens'] = sanitize_text_field( $exif->lens ?? '' );

		if ( null !== $exif->aperture && empty( $meta['aperture'] ) ) {
			$meta['aperture'] = (string) round( $exif->aperture, 2 );
		}

		if ( null !== $exif->exposure && empty( $meta['shutter_speed'] ) ) {
			$meta['shutter_speed'] = (string) $exif->exposure;
		}

		if ( null !== $exif->iso && empty( $meta['iso'] ) ) {
			$meta['iso'] = (string) $exif->iso;
		}

		if ( null !== $exif->focal_length && empty( $meta['focal_length'] ) ) {
			$meta['focal_length'] = (string) $exif->focal_length;
		}

		if ( null !== $exif->taken && empty( $meta['created_timestamp'] ) ) {
			$meta['created_timestamp'] = $exif->taken;
		}

		return $meta;
	}
}
