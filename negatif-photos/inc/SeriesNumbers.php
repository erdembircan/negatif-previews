<?php
/**
 * Gives every series its own number, once and for good.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Numbers the series in the order they were made: the first series is 1, the next 2, and so on. A number is never taken back or handed to another series, so deleting a series renumbers nobody. The theme reads the number to give each series' contact sheet marks of its own.
 *
 * A number is written when a series is created. Series that already exist when the plugin first meets them are numbered once, by an upgrade that runs in the admin and never on the front end, oldest first.
 */
final class SeriesNumbers {

	/**
	 * The term meta that holds a series' number.
	 *
	 * @var string
	 */
	public const META = 'negatif_photos_sheet_number';

	/**
	 * The option that holds the last number handed out.
	 *
	 * @var string
	 */
	public const COUNTER = 'negatif_photos_sheet_counter';

	/**
	 * The option that holds the version of the data the plugin has upgraded to.
	 *
	 * @var string
	 */
	public const VERSION = 'negatif_photos_db_version';

	/**
	 * The data version this code upgrades to: 1 is the one that numbers existing series.
	 *
	 * @var int
	 */
	public const DB_VERSION = 1;

	/**
	 * Hooks the numbering into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_meta' ) );
		add_action( 'created_negatif_series', array( $this, 'assign' ) );
		add_action( 'admin_init', array( $this, 'upgrade' ) );
	}

	/**
	 * Registers the number as term meta that nobody can edit: only this class writes it, and it is not offered over REST.
	 */
	public function register_meta(): void {
		register_term_meta(
			ContentTypes::SERIES,
			self::META,
			array(
				'type'              => 'integer',
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
				'auth_callback'     => '__return_false',
			)
		);
	}

	/**
	 * Reads a series' number.
	 *
	 * @param int $term_id The series' term ID.
	 * @return int The number, from 1, or 0 when the series has none yet.
	 */
	public function number_of( int $term_id ): int {
		$number = get_term_meta( $term_id, self::META, true );

		return is_numeric( $number ) ? max( 0, (int) $number ) : 0;
	}

	/**
	 * Gives a new series the next number. A series that has a number already keeps it.
	 *
	 * @param int $term_id The new series' term ID.
	 */
	public function assign( int $term_id ): void {
		if ( $this->number_of( $term_id ) > 0 ) {
			return;
		}

		$counter = get_option( self::COUNTER, 0 );
		$next    = ( is_numeric( $counter ) ? max( 0, (int) $counter ) : 0 ) + 1;

		update_option( self::COUNTER, $next, false );
		update_term_meta( $term_id, self::META, $next );
	}

	/**
	 * Numbers the series that have no number yet, oldest first, when the site's data is older than this code. It never renumbers a series that has one, and it runs once.
	 */
	public function upgrade(): void {
		$version = get_option( self::VERSION, 0 );

		if ( is_numeric( $version ) && (int) $version >= self::DB_VERSION ) {
			return;
		}

		$term_ids = get_terms(
			array(
				'taxonomy'   => ContentTypes::SERIES,
				'hide_empty' => false,
				'orderby'    => 'term_id',
				'order'      => 'ASC',
				'fields'     => 'ids',
			)
		);

		if ( ! is_array( $term_ids ) ) {
			return;
		}

		foreach ( $term_ids as $term_id ) {
			$this->assign( (int) $term_id );
		}

		update_option( self::VERSION, self::DB_VERSION );
	}
}
