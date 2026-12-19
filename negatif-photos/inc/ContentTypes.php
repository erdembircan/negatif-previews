<?php
/**
 * The photo post type, the series and place taxonomies and the fields of a photo.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Registers what a photo is: its post type, its series and place taxonomies and the post meta that holds what the photograph shows.
 */
final class ContentTypes {

	/**
	 * The photo post type.
	 *
	 * @var string
	 */
	public const POST_TYPE = 'negatif_photo';

	/**
	 * The series taxonomy.
	 *
	 * @var string
	 */
	public const SERIES = 'negatif_series';

	/**
	 * The place taxonomy.
	 *
	 * @var string
	 */
	public const PLACE = 'negatif_place';

	/**
	 * The meta key of what the photograph shows.
	 *
	 * @var string
	 */
	public const DESCRIPTION = 'negatif_photos_description';

	/**
	 * The meta key of when the photograph was taken, a Unix timestamp that only the plugin writes.
	 *
	 * @var string
	 */
	public const TAKEN = 'negatif_photos_taken';

	/**
	 * The content every photo has: the Photo block.
	 *
	 * @var string
	 */
	public const CONTENT = '<!-- wp:negatif-photos/photo /-->';

	/**
	 * Hooks the registrations into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_types' ) );
		add_action( 'rest_api_init', array( $this, 'register_rest_fields' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'set_content' ), 10, 2 );
	}

	/**
	 * Makes the addresses of photos and series work as soon as the plugin is activated, instead of answering with a 404 until the site's rewrite rules are next rebuilt.
	 */
	public function activate(): void {
		$this->register_types();
		flush_rewrite_rules();
	}

	/**
	 * Takes the addresses of photos and series out of the site's rewrite rules when the plugin is deactivated.
	 */
	public function deactivate(): void {
		unregister_post_type( self::POST_TYPE );
		unregister_taxonomy( self::SERIES );
		unregister_taxonomy( self::PLACE );
		flush_rewrite_rules();
	}

	/**
	 * Registers the post type, the series and place taxonomies and the post meta.
	 */
	public function register_types(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'labels'        => $this->photo_labels(),
				'public'        => true,
				'show_in_rest'  => true,
				'menu_icon'     => 'dashicons-camera-alt',
				'menu_position' => 5,
				'supports'      => array( 'title', 'editor', 'thumbnail', 'custom-fields', 'revisions' ),
				'has_archive'   => false,
				'rewrite'       => array(
					'slug'       => 'photo',
					'with_front' => false,
				),
				'template'      => array( array( 'negatif-photos/photo' ) ),
				'template_lock' => 'all',
				'taxonomies'    => array( self::SERIES, self::PLACE ),
			)
		);

		register_taxonomy(
			self::SERIES,
			self::POST_TYPE,
			array(
				'labels'             => $this->series_labels(),
				'public'             => true,
				'hierarchical'       => false,
				'show_in_rest'       => true,
				'show_admin_column'  => true,
				'show_in_quick_edit' => false,
				'meta_box_cb'        => false,
				'rewrite'            => array(
					'slug'       => 'series',
					'with_front' => false,
				),
			)
		);

		// Places help editors pick a place used before. They are not public: no archive, no address.
		register_taxonomy(
			self::PLACE,
			self::POST_TYPE,
			array(
				'labels'             => $this->place_labels(),
				'public'             => false,
				'publicly_queryable' => false,
				'hierarchical'       => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'show_in_nav_menus'  => false,
				'show_tagcloud'      => false,
				'show_in_rest'       => true,
				'rest_base'          => self::PLACE,
				'show_admin_column'  => true,
				'show_in_quick_edit' => false,
				'meta_box_cb'        => false,
				'query_var'          => false,
				'rewrite'            => false,
			)
		);

		register_post_meta(
			self::POST_TYPE,
			self::DESCRIPTION,
			array(
				'type'              => 'string',
				'default'           => '',
				'single'            => true,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => array( $this, 'can_edit_meta' ),
			)
		);

		// Not shown in REST as meta: the plugin alone writes it, and the read-only REST field below shows it.
		register_post_meta(
			self::POST_TYPE,
			self::TAKEN,
			array(
				'type'              => 'integer',
				'default'           => 0,
				'single'            => true,
				'show_in_rest'      => false,
				'sanitize_callback' => 'absint',
			)
		);
	}

	/**
	 * Adds the read-only field that shows when a photograph was taken to the REST API.
	 */
	public function register_rest_fields(): void {
		register_rest_field(
			self::POST_TYPE,
			self::TAKEN,
			array(
				'get_callback' => array( $this, 'rest_taken' ),
				'schema'       => array(
					'type'     => 'integer',
					'readonly' => true,
					'context'  => array( 'view', 'edit' ),
				),
			)
		);
	}

	/**
	 * Reads when a photograph was taken, for the REST field.
	 *
	 * @param array<string, mixed> $post The photo as the REST API prepared it.
	 * @return int The Unix timestamp, or 0 when it isn't known.
	 */
	public function rest_taken( array $post ): int {
		$id = $post['id'] ?? 0;

		if ( ! is_int( $id ) ) {
			return 0;
		}

		$taken = get_post_meta( $id, self::TAKEN, true );

		return is_numeric( $taken ) ? absint( $taken ) : 0;
	}

	/**
	 * Lets the author of a photo edit its meta.
	 *
	 * @param bool   $allowed  Whether WordPress allows it already.
	 * @param string $meta_key The meta key.
	 * @param int    $post_id  The photo's ID.
	 * @return bool Whether the current user can edit the photo.
	 */
	public function can_edit_meta( bool $allowed, string $meta_key, int $post_id ): bool {
		unset( $allowed, $meta_key );

		return current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Makes the content of every photo that is saved the Photo block and nothing else, whatever the save sends: the editor, a REST request, Quick Edit and code all end up with the same content. Revisions and autosaves are other post types and keep what they copy.
	 *
	 * @param array<string, mixed> $data    The post's data about to be saved.
	 * @param array<string, mixed> $postarr What the caller passed in.
	 * @return array<string, mixed> The post's data.
	 */
	public function set_content( array $data, array $postarr ): array {
		unset( $postarr );

		if ( self::POST_TYPE === ( $data['post_type'] ?? '' ) ) {
			$data['post_content'] = self::CONTENT;
		}

		return $data;
	}

	/**
	 * Names the parts of the photo post type's interface.
	 *
	 * @return array<string, string> The labels.
	 */
	private function photo_labels(): array {
		return array(
			'name'                   => _x( 'Photos', 'post type general name', 'negatif-photos' ),
			'singular_name'          => _x( 'Photo', 'post type singular name', 'negatif-photos' ),
			'menu_name'              => _x( 'Photos', 'admin menu', 'negatif-photos' ),
			'add_new'                => _x( 'Add photo', 'photo', 'negatif-photos' ),
			'add_new_item'           => _x( 'Add photo', 'photo', 'negatif-photos' ),
			'new_item'               => _x( 'New photo', 'photo', 'negatif-photos' ),
			'edit_item'              => _x( 'Edit photo', 'photo', 'negatif-photos' ),
			'view_item'              => _x( 'View photo', 'photo', 'negatif-photos' ),
			'view_items'             => _x( 'View photos', 'photo', 'negatif-photos' ),
			'all_items'              => _x( 'All photos', 'photo', 'negatif-photos' ),
			'search_items'           => _x( 'Search photos', 'photo', 'negatif-photos' ),
			'not_found'              => _x( 'No photos found.', 'photo', 'negatif-photos' ),
			'not_found_in_trash'     => _x( 'No photos found in Trash.', 'photo', 'negatif-photos' ),
			'archives'               => _x( 'Photo archives', 'photo', 'negatif-photos' ),
			'featured_image'         => _x( 'Photograph', 'photo', 'negatif-photos' ),
			'set_featured_image'     => _x( 'Set photograph', 'photo', 'negatif-photos' ),
			'remove_featured_image'  => _x( 'Remove photograph', 'photo', 'negatif-photos' ),
			'use_featured_image'     => _x( 'Use as photograph', 'photo', 'negatif-photos' ),
			'item_published'         => _x( 'Photo published.', 'photo', 'negatif-photos' ),
			'item_updated'           => _x( 'Photo updated.', 'photo', 'negatif-photos' ),
			'item_scheduled'         => _x( 'Photo scheduled.', 'photo', 'negatif-photos' ),
			'item_reverted_to_draft' => _x( 'Photo reverted to draft.', 'photo', 'negatif-photos' ),
			'item_link'              => _x( 'Photo link', 'photo', 'negatif-photos' ),
		);
	}

	/**
	 * Names the parts of the series taxonomy's interface.
	 *
	 * @return array<string, string> The labels.
	 */
	private function series_labels(): array {
		return array(
			'name'          => _x( 'Series', 'taxonomy general name', 'negatif-photos' ),
			'singular_name' => _x( 'Series', 'taxonomy singular name', 'negatif-photos' ),
			'menu_name'     => _x( 'Series', 'admin menu', 'negatif-photos' ),
			'search_items'  => _x( 'Search series', 'series', 'negatif-photos' ),
			'all_items'     => _x( 'All series', 'series', 'negatif-photos' ),
			'edit_item'     => _x( 'Edit series', 'series', 'negatif-photos' ),
			'view_item'     => _x( 'View series', 'series', 'negatif-photos' ),
			'update_item'   => _x( 'Update series', 'series', 'negatif-photos' ),
			'add_new_item'  => _x( 'Add series', 'series', 'negatif-photos' ),
			'new_item_name' => _x( 'New series name', 'series', 'negatif-photos' ),
			'not_found'     => _x( 'No series found.', 'series', 'negatif-photos' ),
			'no_terms'      => _x( 'No series', 'series', 'negatif-photos' ),
			'back_to_items' => _x( '← Go to series', 'series', 'negatif-photos' ),
			'item_link'     => _x( 'Series link', 'series', 'negatif-photos' ),
		);
	}

	/**
	 * Names the parts of the place taxonomy's interface.
	 *
	 * @return array<string, string> The labels.
	 */
	private function place_labels(): array {
		return array(
			'name'          => _x( 'Places', 'taxonomy general name', 'negatif-photos' ),
			'singular_name' => _x( 'Place', 'taxonomy singular name', 'negatif-photos' ),
			'menu_name'     => _x( 'Places', 'admin menu', 'negatif-photos' ),
			'search_items'  => _x( 'Search places', 'place', 'negatif-photos' ),
			'all_items'     => _x( 'All places', 'place', 'negatif-photos' ),
			'edit_item'     => _x( 'Edit place', 'place', 'negatif-photos' ),
			'update_item'   => _x( 'Update place', 'place', 'negatif-photos' ),
			'add_new_item'  => _x( 'Add place', 'place', 'negatif-photos' ),
			'new_item_name' => _x( 'New place name', 'place', 'negatif-photos' ),
			'not_found'     => _x( 'No places found.', 'place', 'negatif-photos' ),
			'no_terms'      => _x( 'No places', 'place', 'negatif-photos' ),
			'back_to_items' => _x( '← Go to places', 'place', 'negatif-photos' ),
		);
	}
}
