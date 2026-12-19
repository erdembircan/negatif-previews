<?php
/**
 * The Photo block.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the Photo block and prints it for themes that don't lay a photo out themselves.
 */
final class PhotoBlock {

	/**
	 * Creates the block.
	 *
	 * @param string        $directory The plugin's folder, with a trailing slash.
	 * @param PhotoFacts    $facts     Gathers a photo's details.
	 * @param BindingValues $values    Answers the details as escaped text.
	 */
	public function __construct(
		private readonly string $directory,
		private readonly PhotoFacts $facts,
		private readonly BindingValues $values
	) {}

	/**
	 * Hooks the block into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_block' ) );
	}

	/**
	 * Registers the block with WordPress.
	 */
	public function register_block(): void {
		register_block_type(
			$this->directory . 'blocks/photo',
			array( 'render_callback' => array( $this, 'render' ) )
		);
	}

	/**
	 * Prints the photo being shown.
	 *
	 * @param array<mixed> $attributes The block's attributes. Not used.
	 * @param string       $content    The block's content. Not used.
	 * @param \WP_Block    $block      The block.
	 * @return string The block's HTML.
	 */
	public function render( array $attributes, string $content, \WP_Block $block ): string {
		unset( $attributes, $content );

		$post_id = $block->context['postId'] ?? get_the_ID();

		return is_int( $post_id ) ? $this->render_photo( $post_id ) : '';
	}

	/**
	 * Prints a photo: its photograph and the lines under it.
	 *
	 * A theme that presents photos itself, which says so with `add_theme_support( 'negatif-photos' )`, gets nothing: it lays the photo out with the bindings source. WordPress prints its password form in place of the content of a protected photo, before any block renders, and a photo that is protected has no details to show here either.
	 *
	 * @param int $post_id The photo's ID.
	 * @return string The HTML, or an empty string when the post isn't a photo, is protected, has no photograph or the theme presents photos itself.
	 */
	public function render_photo( int $post_id ): string {
		if ( current_theme_supports( 'negatif-photos' ) ) {
			return '';
		}

		$photo = $this->facts->read( $post_id );
		$image = get_the_post_thumbnail( $post_id, 'large' );

		if ( null === $photo || '' === $image ) {
			return '';
		}

		return $this->markup( $photo, $image, get_block_wrapper_attributes() );
	}

	/**
	 * Lays out a photo's HTML. Each line is left out when it is empty.
	 *
	 * @param Photo  $photo      The photo.
	 * @param string $image      The photograph's HTML.
	 * @param string $attributes The figure's attributes, already escaped.
	 * @return string The HTML.
	 */
	public function markup( Photo $photo, string $image, string $attributes ): string {
		$sleeve  = (string) $this->values->value( $photo, 'sleeve' );
		$camera  = (string) $this->values->value( $photo, 'camera' );
		$lines   = array();
		$caption = '';

		if ( '' !== $sleeve ) {
			$lines[] = '<span class="negatif-photos-sleeve">' . $sleeve . '</span>';
		}

		if ( '' !== $camera ) {
			$lines[] = '<span class="negatif-photos-camera">' . $camera . '</span>';
		}

		if ( array() !== $lines ) {
			$caption = '<figcaption>' . implode( '<br>', $lines ) . '</figcaption>';
		}

		return '<figure ' . $attributes . '>' . $image . $caption . '</figure>';
	}
}
