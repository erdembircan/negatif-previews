<?php
/**
 * The rule that a photo has no template of its own.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps every photo on the theme's template for photos. A photo's content is the one Photo block, and a theme that presents photos lays out the rest; given another template, a photo would lose its print and its details. So a photo offers no templates to choose from, and whatever per-post template a save still writes is cleared. The template itself stays editable in the Site Editor.
 */
final class PhotoTemplate {

	/**
	 * The post meta key WordPress keeps a post's own template in.
	 *
	 * @var string
	 */
	private const META = '_wp_page_template';

	/**
	 * Hooks the rule into WordPress.
	 */
	public function register(): void {
		add_filter( 'theme_' . ContentTypes::POST_TYPE . '_templates', array( $this, 'templates' ) );
		add_filter( 'sanitize_post_meta_' . self::META . '_for_' . ContentTypes::POST_TYPE, array( $this, 'sanitize' ) );
		add_action( 'save_post_' . ContentTypes::POST_TYPE, array( $this, 'clear' ) );
	}

	/**
	 * Offers no templates for a photo, so the editor, Quick Edit and bulk edit have none to choose from and the REST API refuses any template but an empty one.
	 *
	 * @param array<string, string> $templates The templates the theme offers for photos, by file name.
	 * @return array<string, string> None.
	 */
	public function templates( array $templates ): array {
		unset( $templates );

		return array();
	}

	/**
	 * Clears any template a save writes for a photo, whichever way it comes: the REST API, `wp_insert_post()` or code that writes the meta itself.
	 *
	 * @param mixed $value The template about to be saved.
	 * @return string An empty template.
	 */
	public function sanitize( mixed $value ): string {
		unset( $value );

		return '';
	}

	/**
	 * Takes away any template a photo still has from before, each time the photo is saved.
	 *
	 * @param int $post_id The photo's ID.
	 */
	public function clear( int $post_id ): void {
		delete_post_meta( $post_id, self::META );
	}
}
