<?php
/**
 * Reads image files through WordPress's file system API.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * The adapter of the ImageFiles port: it reads the files WordPress holds, with WordPress's own file system API.
 */
final class WpFilesystemImageFiles implements ImageFiles {

	/**
	 * Reads a file.
	 *
	 * @param string $path The file's path.
	 * @return string|null The file's bytes, or null when it can't be read or is larger than MAX_BYTES.
	 */
	public function contents( string $path ): ?string {
		global $wp_filesystem;

		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}

		if ( ! WP_Filesystem() || ! $wp_filesystem instanceof \WP_Filesystem_Base ) {
			return null;
		}

		$size = $wp_filesystem->size( $path );

		if ( false === $size || $size < 1 || $size > self::MAX_BYTES ) {
			return null;
		}

		$bytes = $wp_filesystem->get_contents( $path );

		return is_string( $bytes ) ? $bytes : null;
	}
}
