<?php
/**
 * The photo bindings source.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the source that lets blocks bind their text and links to a photo's details.
 */
final class PhotoBindings {

	/**
	 * The name of the source.
	 *
	 * @var string
	 */
	public const SOURCE = 'negatif-photos/photo';

	/**
	 * The photos built so far in this request, by post ID, so a page that binds several details of one photo builds it once.
	 *
	 * @var array<int, Photo|null>
	 */
	private array $photos = array();

	/**
	 * Creates the source.
	 *
	 * @param PhotoFacts    $facts  Gathers a photo's details.
	 * @param BindingValues $values Answers the source's keys.
	 */
	public function __construct(
		private readonly PhotoFacts $facts,
		private readonly BindingValues $values
	) {}

	/**
	 * Hooks the source into WordPress.
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'register_source' ) );
	}

	/**
	 * Registers the source with WordPress.
	 */
	public function register_source(): void {
		register_block_bindings_source(
			self::SOURCE,
			array(
				'label'              => __( 'Photo', 'negatif-photos' ),
				'uses_context'       => array( 'postId' ),
				'get_value_callback' => array( $this, 'value' ),
			)
		);
	}

	/**
	 * Answers a block's binding to the source, for the photo in the block's context.
	 *
	 * @param array<mixed> $args      The binding's arguments; the key says which detail is wanted.
	 * @param \WP_Block    $block     The bound block.
	 * @param string       $attribute The block's bound attribute.
	 * @return string|null The value, or null when there is none to show.
	 */
	public function value( array $args, \WP_Block $block, string $attribute ): ?string {
		unset( $attribute );

		$post_id = $block->context['postId'] ?? 0;
		$key     = $args['key'] ?? '';

		return is_int( $post_id ) && is_string( $key ) ? $this->value_for( $post_id, $key ) : null;
	}

	/**
	 * Answers a key for a post.
	 *
	 * @param int    $post_id The post's ID.
	 * @param string $key     The key.
	 * @return string|null The value, or null when the post isn't a photo or the key is unknown.
	 */
	public function value_for( int $post_id, string $key ): ?string {
		if ( ! array_key_exists( $post_id, $this->photos ) ) {
			$this->photos[ $post_id ] = $this->facts->read( $post_id );
		}

		$photo = $this->photos[ $post_id ];

		return null === $photo ? null : $this->values->value( $photo, $key );
	}
}
