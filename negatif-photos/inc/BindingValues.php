<?php
/**
 * The values a photo offers to blocks.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a photo's details into what each key of the photo bindings source answers, escaped for where it is printed.
 */
final class BindingValues {

	/**
	 * Creates the formatter.
	 *
	 * @param SleeveFormat $format Writes the details as text.
	 */
	public function __construct(
		private readonly SleeveFormat $format
	) {}

	/**
	 * Answers a key of the photo bindings source.
	 *
	 * @param Photo  $photo The photo.
	 * @param string $key   The key.
	 * @return string|null The value: text escaped for HTML, which is empty when there is none, or an address escaped for storing, which is null when there is none. Null also for a key the source doesn't have.
	 */
	public function value( Photo $photo, string $key ): ?string {
		$frame = $photo->series?->order->frame( $photo->id );
		$total = $photo->series?->order->total();

		return match ( $key ) {
			'sleeve'       => esc_html( $this->format->sleeve( $photo->series?->name, $photo->place, $this->year( $photo->taken ) ) ),
			'camera'       => esc_html( $this->format->camera( $photo->camera, $photo->lens ) ),
			'exposure'     => esc_html( $this->format->exposure( $photo->aperture, $photo->exposure, $photo->iso ) ),
			'counter'      => null === $frame || null === $total ? '' : esc_html( $this->format->counter( $frame, $total ) ),
			'frame'        => null === $frame ? '' : esc_html( $this->format->frame( $frame ) ),
			'previous_url' => $this->url( $photo->previous_url ),
			'next_url'     => $this->url( $photo->next_url ),
			'series_url'   => $this->url( $photo->series?->url ),
			default        => null,
		};
	}

	/**
	 * Finds the year a picture was taken, in UTC.
	 *
	 * @param int $taken The time it was taken, as a Unix timestamp.
	 * @return int|null The year, or null when the time isn't known.
	 */
	private function year( int $taken ): ?int {
		return $taken > 0 ? (int) ( new \DateTimeImmutable( '@' . $taken ) )->format( 'Y' ) : null;
	}

	/**
	 * Escapes an address for storing.
	 *
	 * @param string|null $url The address.
	 * @return string|null The address, or null when there is none.
	 */
	private function url( ?string $url ): ?string {
		return null === $url ? null : esc_url_raw( $url );
	}
}
