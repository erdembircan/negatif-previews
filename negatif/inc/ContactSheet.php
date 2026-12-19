<?php
/**
 * A series as a contact sheet.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * A series as the front page shows it: its name, address and years, how much it gained lately, and its frames in order.
 */
final readonly class ContactSheet {

	/**
	 * Creates the sheet.
	 *
	 * @param int                    $id        The series' term ID.
	 * @param int                    $number    The series' number, from 1, which its marks are drawn from; 0 while it has none.
	 * @param string                 $name      The series' name, not escaped.
	 * @param string                 $url       The series' archive address.
	 * @param int                    $first_year The year of the first frame.
	 * @param int                    $last_year  The year of the last frame.
	 * @param int                    $added     How many photos the series gained in the last 30 days; 0 when none, or when all of them are new.
	 * @param int                    $added_at   When the newest of those was published, as a Unix timestamp; 0 when $added is 0.
	 * @param array<int, SheetFrame> $frames    Every photo of the series, in frame order.
	 * @param int                    $last_taken When the last frame was taken, as a Unix timestamp; 0 when it is not known.
	 */
	public function __construct(
		public int $id,
		public int $number,
		public string $name,
		public string $url,
		public int $first_year,
		public int $last_year,
		public int $added,
		public int $added_at,
		public array $frames,
		public int $last_taken = 0
	) {}
}
