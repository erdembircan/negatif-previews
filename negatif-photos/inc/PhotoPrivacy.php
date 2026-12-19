<?php
/**
 * Keeps a password-protected photo's photograph and details from being shown.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress's featured image block does not check a post's password, so a theme that shows a photo's photograph with it would show a protected photo to anyone. This hides the block's output until the visitor has entered the photo's password. It also keeps the photo's details out of the REST API, and its photograph out of its embed, for anyone who can't edit it.
 */
final class PhotoPrivacy {

	/**
	 * Hooks the checks into the featured image block, the REST API and embeds.
	 */
	public function register(): void {
		add_filter( 'render_block_core/post-featured-image', array( $this, 'filter' ), 10, 3 );
		add_filter( 'rest_prepare_' . ContentTypes::POST_TYPE, array( $this, 'filter_rest_response' ), 10, 2 );
		add_filter( 'embed_thumbnail_id', array( $this, 'filter_embed_thumbnail' ) );
		add_filter( 'oembed_response_data', array( $this, 'filter_oembed_data' ), 10, 2 );
	}

	/**
	 * Blanks a protected photo's details in a REST response, unless the user can edit the photo.
	 *
	 * @param \WP_REST_Response $response The response.
	 * @param \WP_Post          $post     The photo.
	 * @return \WP_REST_Response The response.
	 */
	public function filter_rest_response( \WP_REST_Response $response, \WP_Post $post ): \WP_REST_Response {
		$data = $response->get_data();

		if ( is_array( $data ) && $this->hides( $post->post_type, post_password_required( $post->ID ) ) && ! current_user_can( 'edit_post', $post->ID ) ) {
			$response->set_data( $this->redact( $data ) );
		}

		return $response;
	}

	/**
	 * Leaves a protected photo's photograph out of its embed.
	 *
	 * @param int|false $thumbnail_id The photograph's ID.
	 * @return int|false The photograph's ID, or 0 for a protected photo.
	 */
	public function filter_embed_thumbnail( $thumbnail_id ) {
		$post_id = get_the_ID();

		return is_int( $post_id ) && $this->hides( get_post_type( $post_id ), post_password_required( $post_id ) ) ? 0 : $thumbnail_id;
	}

	/**
	 * Leaves a protected photo's photograph out of its oEmbed response.
	 *
	 * @param array<string, mixed> $data The response's data.
	 * @param \WP_Post             $post The photo.
	 * @return array<string, mixed> The response's data.
	 */
	public function filter_oembed_data( array $data, \WP_Post $post ): array {
		if ( ! $this->hides( $post->post_type, post_password_required( $post->ID ) ) ) {
			return $data;
		}

		unset( $data['thumbnail_url'], $data['thumbnail_width'], $data['thumbnail_height'] );

		return $data;
	}

	/**
	 * Blanks the details of a photo in the data of a REST response.
	 *
	 * @param array<mixed> $data The response's data.
	 * @return array<mixed> The data, with the alt text empty, no place, and the time the picture was taken zero.
	 */
	public function redact( array $data ): array {
		if ( is_array( $data['meta'] ?? null ) && array_key_exists( ContentTypes::DESCRIPTION, $data['meta'] ) ) {
			$data['meta'][ ContentTypes::DESCRIPTION ] = '';
		}

		if ( array_key_exists( ContentTypes::PLACE, $data ) ) {
			$data[ ContentTypes::PLACE ] = array();
		}

		if ( array_key_exists( ContentTypes::TAKEN, $data ) ) {
			$data[ ContentTypes::TAKEN ] = 0;
		}

		return $data;
	}

	/**
	 * Filters the featured image block's output.
	 *
	 * @param string         $content  The block's output.
	 * @param array<mixed>   $block    The block as it was parsed.
	 * @param \WP_Block|null $instance The block, with its context.
	 * @return string The block's output, or nothing when it shows the photograph of a protected photo.
	 */
	public function filter( string $content, array $block, ?\WP_Block $instance = null ): string {
		unset( $block );

		$post_id = $this->post_id_for( $instance->context['postId'] ?? null );

		return null === $post_id ? $content : $this->content_for( $content, $post_id );
	}

	/**
	 * Finds the post a block belongs to: the one in its context, or else the one being shown, so a block with no usable context is never left unchecked.
	 *
	 * @param mixed $context_id The post ID in the block's context, if it has one.
	 * @return int|null The post's ID, or null when there is none.
	 */
	public function post_id_for( mixed $context_id ): ?int {
		if ( is_int( $context_id ) || ( is_string( $context_id ) && ctype_digit( $context_id ) ) ) {
			return (int) $context_id;
		}

		$current = get_the_ID();

		return is_int( $current ) ? $current : null;
	}

	/**
	 * Decides what the featured image block of a post shows.
	 *
	 * @param string $content The block's output.
	 * @param int    $post_id The post the block belongs to.
	 * @return string The output, or nothing when the post is a photo that still needs its password.
	 */
	public function content_for( string $content, int $post_id ): string {
		return $this->hides( get_post_type( $post_id ), post_password_required( $post_id ) ) ? '' : $content;
	}

	/**
	 * Tells whether a post's featured image must stay hidden.
	 *
	 * @param string|false $post_type The post's type, or false when the post does not exist.
	 * @param bool         $locked    Whether the post needs a password that the visitor has not entered.
	 * @return bool True for a photo that is locked.
	 */
	public function hides( string|false $post_type, bool $locked ): bool {
		return ContentTypes::POST_TYPE === $post_type && $locked;
	}
}
