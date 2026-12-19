<?php
/**
 * The clock of the server.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * The adapter of the Clock port: it reads the server's clock.
 */
final class SystemClock implements Clock {

	/**
	 * Tells the current time.
	 *
	 * @return int The current time as a Unix timestamp.
	 */
	public function now(): int {
		return time();
	}
}
