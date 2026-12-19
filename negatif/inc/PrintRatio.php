<?php
/**
 * Tells the photo page's stylesheet the shape of the photograph.
 *
 * @package Negatif
 */

namespace ErdemBircan\Negatif;

/**
 * Writes the photograph's shape, its width divided by its height, into the photo page's main element as the custom property --negatif-print-ratio. The stylesheet sizes the details under the photograph from it, so they meet the photograph's edges whatever its shape.
 */
final class PrintRatio {

	/**
	 * The class of the photo page's main element, which gets the property.
	 *
	 * @var string
	 */
	public const BLOCK_CLASS = 'negatif-photo';

	/**
	 * The custom property's name.
	 *
	 * @var string
	 */
	public const PROPERTY = '--negatif-print-ratio';

	/**
	 * Hooks the property into the group block that makes the photo page's main element.
	 */
	public function register(): void {
		add_filter( 'render_block_core/group', array( $this, 'filter' ), 10, 3 );
	}

	/**
	 * Filters a group block's output, adding the property to the photo page's main element.
	 *
	 * @param string         $content  The block's output.
	 * @param array<mixed>   $block    The block as it was parsed.
	 * @param \WP_Block|null $instance The block, with its context.
	 * @return string The output, with the property when the block is the photo page's main element and its photograph has a shape.
	 */
	public function filter( string $content, array $block, ?\WP_Block $instance = null ): string {
		$attributes = $block['attrs'] ?? null;
		$class_name = is_array( $attributes ) ? ( $attributes['className'] ?? '' ) : '';

		if ( ! is_string( $class_name ) || ! $this->is_print_block( $class_name ) ) {
			return $content;
		}

		$post_id = $instance->context['postId'] ?? get_the_ID();

		return is_int( $post_id ) ? $this->content_for( $content, $post_id ) : $content;
	}

	/**
	 * Adds the property to the output for a photo.
	 *
	 * @param string $content The block's output.
	 * @param int    $post_id The photo's ID.
	 * @return string The output, with the property when the photo's photograph has a shape.
	 */
	public function content_for( string $content, int $post_id ): string {
		if ( post_password_required( $post_id ) ) {
			return $content;
		}

		$attachment_id = (int) get_post_thumbnail_id( $post_id );
		$ratio         = $attachment_id > 0 ? $this->ratio( wp_get_attachment_image_src( $attachment_id, 'full' ) ) : null;

		return null === $ratio ? $content : $this->with_property( $content, $ratio );
	}

	/**
	 * Tells whether a block's classes make it the photo page's main element.
	 *
	 * @param string $class_name The block's additional CSS classes, as the editor stores them.
	 * @return bool True when one of the classes is exactly negatif-photo.
	 */
	public function is_print_block( string $class_name ): bool {
		$classes = preg_split( '/\s+/', trim( $class_name ) );

		return is_array( $classes ) && in_array( self::BLOCK_CLASS, $classes, true );
	}

	/**
	 * Works out a photograph's shape.
	 *
	 * @param mixed $image What wp_get_attachment_image_src() returned: the address, the width and the height, or false.
	 * @return string|null The width divided by the height, rounded to four decimals and written with a point whatever the site's language, or null when the image's size is not known.
	 */
	public function ratio( mixed $image ): ?string {
		if ( ! is_array( $image ) || ! isset( $image[1], $image[2] ) || ! is_numeric( $image[1] ) || ! is_numeric( $image[2] ) ) {
			return null;
		}

		$width  = (float) $image[1];
		$height = (float) $image[2];

		if ( $width <= 0 || $height <= 0 ) {
			return null;
		}

		return number_format( $width / $height, 4, '.', '' );
	}

	/**
	 * Adds the property to the first element of the output, without touching what is already in its style attribute.
	 *
	 * @param string $content The block's output.
	 * @param string $ratio   The ratio, as a plain number.
	 * @return string The output with the property on its main element.
	 */
	private function with_property( string $content, string $ratio ): string {
		$tags = new \WP_HTML_Tag_Processor( $content );

		if ( ! $tags->next_tag( array( 'class_name' => self::BLOCK_CLASS ) ) ) {
			return $content;
		}

		$style  = $tags->get_attribute( 'style' );
		$before = is_string( $style ) && '' !== trim( $style ) ? rtrim( trim( $style ), ';' ) . ';' : '';

		$tags->set_attribute( 'style', $before . self::PROPERTY . ':' . esc_attr( $ratio ) . ';' );

		return $tags->get_updated_html();
	}
}
