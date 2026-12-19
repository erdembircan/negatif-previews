<?php
/**
 * Loads the sample photos into a WordPress site.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif\Demo;

defined( 'ABSPATH' ) || exit;

/**
 * The WordPress side of the sample photos: it creates the series and places, uploads the photographs and makes a Negatif Photos photo of each.
 *
 * It uses only the names Negatif Photos documents: the post type negatif_photo, the taxonomies negatif_series and negatif_place, the meta negatif_photos_description and the featured image. The plugin writes the rest, such as when each picture was taken and each series' number, when the photo is saved and the series is created.
 */
final class DemoSite {

	/**
	 * Keeps the folder of the photographs.
	 *
	 * @param string $photos_dir The folder that holds the photographs' files.
	 */
	public function __construct( private string $photos_dir ) {
	}

	/**
	 * Loads the sample photos that sit beside a script into the site, as its administrator.
	 *
	 * @param string $dir The folder that holds content.json and the photos folder.
	 * @throws \RuntimeException When the site can't take the photos or a step fails.
	 */
	public static function run( string $dir ): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$administrators = get_users(
			array(
				'role'   => 'administrator',
				'number' => 1,
				'fields' => 'ID',
			)
		);

		if ( array() === $administrators ) {
			throw new \RuntimeException( 'The sample photos need an administrator to load them as, and the site has none.' );
		}

		$administrator = $administrators[0];

		wp_set_current_user( is_numeric( $administrator ) ? absint( $administrator ) : 0 );

		$data = wp_json_file_decode( $dir . '/content.json', array( 'associative' => true ) );

		( new self( $dir . '/photos' ) )->populate( DemoContent::from_array( $data, time() ) );
	}

	/**
	 * Creates the series, places, photographs and photos of the content, in order.
	 *
	 * @param DemoContent $content The checked content.
	 * @throws \RuntimeException When the site can't take the photos or a step fails.
	 */
	public function populate( DemoContent $content ): void {
		if ( ! post_type_exists( 'negatif_photo' ) ) {
			throw new \RuntimeException( 'The sample photos need Negatif Photos to be active.' );
		}

		if ( array() !== get_posts(
			array(
				'post_type'   => 'negatif_photo',
				'post_status' => 'any',
				'numberposts' => 1,
				'fields'      => 'ids',
			)
		) ) {
			throw new \RuntimeException( 'The site already has photos; the sample photos only fill an empty site.' );
		}

		// Series are numbered in the order they are created, so they are all created first, in the content's order.
		$series_ids = array();

		foreach ( $content->series() as $series ) {
			$series_ids[] = $this->add_series( $series['name'] );
		}

		$place_ids = array();

		foreach ( $content->series() as $index => $series ) {
			foreach ( $series['photos'] as $photo ) {
				$place_id = '' === $photo['place'] ? 0 : $this->place( $photo['place'], $place_ids );
				$this->add_photo( $photo, $series_ids[ $index ], $place_id );
			}
		}
	}

	/**
	 * Adds a series.
	 *
	 * @param string $name The series' name.
	 * @return int The series' term ID.
	 * @throws \RuntimeException When the series can't be added.
	 */
	private function add_series( string $name ): int {
		$term = wp_insert_term( wp_slash( sanitize_text_field( $name ) ), 'negatif_series' );

		if ( is_wp_error( $term ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t add the series %1$s: %2$s', esc_html( $name ), esc_html( $term->get_error_message() ) ) );
		}

		return $term['term_id'];
	}

	/**
	 * Finds a place, adding it when the site doesn't have it yet.
	 *
	 * @param string             $name      The place's name.
	 * @param array<string, int> $place_ids The places found so far, by name, which this adds to.
	 * @return int The place's term ID.
	 * @throws \RuntimeException When the place can't be added.
	 */
	private function place( string $name, array &$place_ids ): int {
		if ( isset( $place_ids[ $name ] ) ) {
			return $place_ids[ $name ];
		}

		$clean    = sanitize_text_field( $name );
		$existing = term_exists( $clean, 'negatif_place' );

		if ( is_array( $existing ) ) {
			$place_ids[ $name ] = (int) $existing['term_id'];

			return $place_ids[ $name ];
		}

		$term = wp_insert_term( wp_slash( $clean ), 'negatif_place' );

		if ( is_wp_error( $term ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t add the place %1$s: %2$s', esc_html( $name ), esc_html( $term->get_error_message() ) ) );
		}

		$place_ids[ $name ] = $term['term_id'];

		return $place_ids[ $name ];
	}

	/**
	 * Uploads a photograph and makes a photo of it.
	 *
	 * @param array{file: string, title: string, description: string, place: string, published: int} $photo     The photo's details.
	 * @param int                                                                                    $series_id The photo's series' term ID.
	 * @param int                                                                                    $place_id  The photo's place's term ID, or 0 for none.
	 * @throws \RuntimeException When the photograph can't be read or uploaded, or the photo can't be made.
	 */
	private function add_photo( array $photo, int $series_id, int $place_id ): void {
		$title         = sanitize_text_field( $photo['title'] );
		$attachment_id = $this->upload( $photo['file'], $title );
		$published_gmt = gmdate( 'Y-m-d H:i:s', $photo['published'] );

		// The photograph and the alt text are stored before the photo is saved, so the plugin, which reacts to the save, reads them.
		$post_id = wp_insert_post(
			array(
				'post_type'     => 'negatif_photo',
				'post_status'   => 'publish',
				'post_title'    => wp_slash( $title ),
				'post_date_gmt' => $published_gmt,
				'post_date'     => get_date_from_gmt( $published_gmt ),
				'_thumbnail_id' => $attachment_id,
				'meta_input'    => array(
					'negatif_photos_description' => wp_slash( sanitize_textarea_field( $photo['description'] ) ),
				),
			),
			true
		);

		if ( is_wp_error( $post_id ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t create the photo for %1$s: %2$s', esc_html( $photo['file'] ), esc_html( $post_id->get_error_message() ) ) );
		}

		$filed = wp_set_object_terms( $post_id, array( $series_id ), 'negatif_series' );

		if ( ! is_wp_error( $filed ) && $place_id > 0 ) {
			$filed = wp_set_object_terms( $post_id, array( $place_id ), 'negatif_place' );
		}

		if ( is_wp_error( $filed ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t file %1$s under its series or place: %2$s', esc_html( $photo['file'] ), esc_html( $filed->get_error_message() ) ) );
		}
	}

	/**
	 * Uploads one of the photographs to the media library.
	 *
	 * @param string $file  The photograph's file name in the photos folder.
	 * @param string $title The attachment's title.
	 * @return int The attachment's ID.
	 * @throws \RuntimeException When the photograph can't be read or uploaded.
	 */
	private function upload( string $file, string $title ): int {
		$path = $this->photos_dir . '/' . $file;

		if ( ! is_readable( $path ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t read %1$s from the sample photos.', esc_html( $file ) ) );
		}

		// WordPress moves the file it is given, so it is given a copy.
		$tmp = wp_tempnam( $file );

		if ( ! copy( $path, $tmp ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t read %1$s from the sample photos.', esc_html( $file ) ) );
		}

		$attachment_id = media_handle_sideload(
			array(
				'name'     => $file,
				'tmp_name' => $tmp,
			),
			0,
			wp_slash( $title )
		);

		if ( is_wp_error( $attachment_id ) ) {
			throw new \RuntimeException( sprintf( 'Couldn\'t upload %1$s: %2$s', esc_html( $file ), esc_html( $attachment_id->get_error_message() ) ) );
		}

		return $attachment_id;
	}
}
