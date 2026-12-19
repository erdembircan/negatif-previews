<?php
/**
 * Where the front page gets its contact sheets.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Asks Negatif Photos, through the `negatif_photos_contact_sheets` filter, for every series as a contact sheet. Without the plugin nobody answers and there are none. The answer comes from another plugin, so every field is checked and what does not fit is dropped.
 */
final class SheetSource {

	/**
	 * The filter the question is asked with.
	 *
	 * @var string
	 */
	public const FILTER = 'negatif_photos_contact_sheets';

	/**
	 * The largest series ID the layout's random numbers can be seeded from.
	 */
	private const MAX_ID = 2147483647;

	/**
	 * The sheets, once asked for.
	 *
	 * @var list<ContactSheet>|null
	 */
	private ?array $sheets = null;

	/**
	 * Creates the source.
	 *
	 * @param SheetOrder $order Puts the sheets in the order the front page shows them.
	 */
	public function __construct(
		private readonly SheetOrder $order = new SheetOrder()
	) {}

	/**
	 * Lists the contact sheets. The question is asked once per source.
	 *
	 * @return list<ContactSheet> The sheets, in display order; none without Negatif Photos.
	 */
	public function sheets(): array {
		if ( null === $this->sheets ) {
			$this->sheets = $this->order->sorted( $this->read( apply_filters( 'negatif_photos_contact_sheets', array() ) ) );
		}

		return $this->sheets;
	}

	/**
	 * Reads the filter's answer, keeping the entries that fit.
	 *
	 * @param mixed $answer What the filter returned.
	 * @return list<ContactSheet> The sheets that could be read.
	 */
	private function read( mixed $answer ): array {
		$sheets = array();

		if ( ! is_array( $answer ) ) {
			return $sheets;
		}

		foreach ( $answer as $entry ) {
			$sheet = is_array( $entry ) ? $this->sheet( $entry ) : null;

			if ( null !== $sheet ) {
				$sheets[] = $sheet;
			}
		}

		return $sheets;
	}

	/**
	 * Reads one series.
	 *
	 * @param array<mixed> $entry The series as the answer gave it.
	 * @return ContactSheet|null The sheet, or null when a field is missing or the wrong type, or no frame is left.
	 */
	private function sheet( array $entry ): ?ContactSheet {
		$id     = $entry['id'] ?? null;
		$number = $entry['number'] ?? null;
		$name   = $entry['name'] ?? null;
		$url    = $entry['url'] ?? null;
		$first  = $entry['first_year'] ?? null;
		$last   = $entry['last_year'] ?? null;
		$added  = $entry['added'] ?? null;
		$at     = $entry['added_at'] ?? null;
		$listed = $entry['frames'] ?? null;

		if ( ! is_int( $id ) || $id < 1 || $id > self::MAX_ID || ! is_int( $number ) || $number < 0 || ! is_string( $name ) || '' === $name || ! is_string( $url ) || '' === $url || ! is_int( $first ) || ! is_int( $last ) || ! is_int( $added ) || $added < 0 || ! is_int( $at ) || $at < 0 || ! is_array( $listed ) || ! array_is_list( $listed ) ) {
			return null;
		}

		// Photos added at no known time are no update: there'd be no month to name.
		if ( $added > 0 && $at < 1 ) {
			$added = 0;
			$at    = 0;
		}

		$frames = array();

		foreach ( $listed as $frame ) {
			$read = is_array( $frame ) ? $this->frame( $frame ) : null;

			if ( null !== $read ) {
				$frames[] = $read;
			}
		}

		// The day of the last frame is only for the sleeve: an answer without it still makes a sheet.
		$taken = $entry['last_taken'] ?? 0;
		$taken = is_int( $taken ) && $taken >= 1 ? $taken : 0;

		return array() === $frames ? null : new ContactSheet( $id, $number, $name, $url, $first, $last, $added, $at, $frames, $taken );
	}

	/**
	 * Reads one frame.
	 *
	 * @param array<mixed> $entry The frame as the answer gave it.
	 * @return SheetFrame|null The frame, or null when a field is missing or the wrong type.
	 */
	private function frame( array $entry ): ?SheetFrame {
		$number = $entry['frame'] ?? null;
		$title  = $entry['title'] ?? null;
		$url    = $entry['url'] ?? null;
		$image  = $entry['image'] ?? null;

		if ( ! is_int( $number ) || $number < 1 || ! is_string( $title ) || ! is_string( $url ) || ! is_int( $image ) || $image < 0 ) {
			return null;
		}

		return new SheetFrame( $number, $title, $url, $image );
	}
}
