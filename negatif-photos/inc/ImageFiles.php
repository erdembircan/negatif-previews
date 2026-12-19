<?php
/**
 * The port through which the plugin reads image files.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the bytes of an image file, so the code that parses them never touches the file system.
 */
interface ImageFiles {

	/**
	 * The largest file that is read, in bytes (32 MiB).
	 *
	 * @var int
	 */
	public const MAX_BYTES = 33554432;

	/**
	 * Reads a file.
	 *
	 * @param string $path The file's path.
	 * @return string|null The file's bytes, or null when it can't be read or is larger than MAX_BYTES.
	 */
	public function contents( string $path ): ?string;
}
