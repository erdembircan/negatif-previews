<?php
/**
 * The current time, as a port.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Tells the time, so the code that needs it can be tested at any moment.
 */
interface Clock {

	/**
	 * Tells the current time.
	 *
	 * @return int The current time as a Unix timestamp.
	 */
	public function now(): int;
}
