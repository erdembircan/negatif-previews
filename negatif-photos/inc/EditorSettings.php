<?php
/**
 * How the block editor behaves for photos.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Leaves a photo's editor with its one block, keeps that block from being unlocked, turns off the Code editor, which would let anyone type other blocks into the content, and turns off template mode, so the editor offers no template to edit, swap or preview.
 */
final class EditorSettings {

	/**
	 * Hooks the editor's settings into WordPress.
	 */
	public function register(): void {
		add_filter( 'allowed_block_types_all', array( $this, 'filter_allowed_blocks' ), 10, 2 );
		add_filter( 'block_editor_settings_all', array( $this, 'filter_settings' ), 10, 2 );
	}

	/**
	 * Limits the blocks a photo's editor offers to the Photo block.
	 *
	 * @param bool|string[]            $allowed The block types the editor allows.
	 * @param \WP_Block_Editor_Context $context The editor's context.
	 * @return bool|string[] The block types the editor allows.
	 */
	public function filter_allowed_blocks( $allowed, \WP_Block_Editor_Context $context ) {
		return $this->allowed_blocks( $allowed, $this->post_type_of( $context ) );
	}

	/**
	 * Keeps the Photo block from being locked or unlocked by hand in a photo's editor, and takes the Code editor and the Template row away.
	 *
	 * @param array<string, mixed>     $settings The editor's settings.
	 * @param \WP_Block_Editor_Context $context  The editor's context.
	 * @return array<string, mixed> The editor's settings.
	 */
	public function filter_settings( array $settings, \WP_Block_Editor_Context $context ): array {
		return $this->settings( $settings, $this->post_type_of( $context ) );
	}

	/**
	 * Decides which blocks the editor allows for a post type.
	 *
	 * @param bool|string[] $allowed   The block types the editor allows.
	 * @param string|null   $post_type The post type being edited, if any.
	 * @return bool|string[] The block types the editor allows.
	 */
	public function allowed_blocks( $allowed, ?string $post_type ) {
		return ContentTypes::POST_TYPE === $post_type ? array( 'negatif-photos/photo' ) : $allowed;
	}

	/**
	 * Decides the editor's settings for a post type.
	 *
	 * @param array<string, mixed> $settings  The editor's settings.
	 * @param string|null          $post_type The post type being edited, if any.
	 * @return array<string, mixed> The editor's settings.
	 */
	public function settings( array $settings, ?string $post_type ): array {
		if ( ContentTypes::POST_TYPE === $post_type ) {
			$settings['canLockBlocks']        = false;
			$settings['codeEditingEnabled']   = false;
			$settings['supportsTemplateMode'] = false;
		}

		return $settings;
	}

	/**
	 * Reads the post type of the post an editor opens.
	 *
	 * @param \WP_Block_Editor_Context $context The editor's context.
	 * @return string|null The post type, or null when the editor has no post.
	 */
	private function post_type_of( \WP_Block_Editor_Context $context ): ?string {
		return $context->post instanceof \WP_Post ? $context->post->post_type : null;
	}
}
