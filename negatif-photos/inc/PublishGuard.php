<?php
/**
 * The check that keeps a photo with no photograph from being published.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * Refuses to publish a photo that has no photograph. A photo needs nothing else to be published: not a title, alt text or a series. Only the change to published is checked: a photo that is published already can be edited freely.
 */
final class PublishGuard {

	/**
	 * Whether the request being served is a Quick Edit or a bulk edit of the posts list, verified by its nonce.
	 *
	 * @var bool
	 */
	private bool $list_edit = false;

	/**
	 * Hooks the guard into saving a photo: over REST, which answers with an error, and in the posts list's Quick Edit and bulk edit, which have no way to show one.
	 */
	public function register(): void {
		add_filter( 'rest_pre_insert_' . ContentTypes::POST_TYPE, array( $this, 'check' ), 10, 2 );
		add_action( 'wp_ajax_inline-save', array( $this, 'on_quick_edit' ), 0 );
		add_action( 'load-edit.php', array( $this, 'on_edit_screen' ) );
		add_filter( 'wp_insert_post_data', array( $this, 'keep_draft' ), 10, 2 );
	}

	/**
	 * Notes that the request is Quick Edit saving a post, before WordPress handles it, if the request carries Quick Edit's nonce.
	 */
	public function on_quick_edit(): void {
		$this->list_edit = false !== check_ajax_referer( 'inlineeditnonce', '_inline_edit', false );
	}

	/**
	 * Notes that the request is a bulk edit of the posts list, if it carries the list's nonce.
	 */
	public function on_edit_screen(): void {
		if ( ! isset( $_REQUEST['bulk_edit'] ) ) {
			return;
		}

		check_admin_referer( 'bulk-posts' );

		$this->list_edit = true;
	}

	/**
	 * Keeps a photo with no photograph a draft when Quick Edit or bulk edit publishes it. These can't show an error, so a draft is the safe outcome. Saves from anywhere else, such as code that inserts a photo, are left as they are, and REST requests are left to `check`, which answers with an error.
	 *
	 * @param array<string, mixed> $data    The post's data about to be saved.
	 * @param array<string, mixed> $postarr What the caller passed in.
	 * @return array<string, mixed> The post's data.
	 */
	public function keep_draft( array $data, array $postarr ): array {
		if ( ! $this->list_edit || ContentTypes::POST_TYPE !== ( $data['post_type'] ?? '' ) ) {
			return $data;
		}

		$id = $postarr['ID'] ?? 0;

		if ( $this->refuses( $this->saved( $data, $postarr ), $this->stored( is_numeric( $id ) ? absint( $id ) : 0 ) ) ) {
			$data['post_status'] = 'draft';
		}

		return $data;
	}

	/**
	 * Refuses a request that would publish a photo with no photograph.
	 *
	 * @param \stdClass|\WP_Error $prepared The photo as it is about to be saved.
	 * @param \WP_REST_Request    $request  The request.
	 * @return \stdClass|\WP_Error The photo as it is about to be saved, or the error that stops it.
	 */
	public function check( $prepared, \WP_REST_Request $request ) {
		if ( $prepared instanceof \WP_Error ) {
			return $prepared;
		}

		$id      = $prepared->ID ?? 0;
		$post_id = is_numeric( $id ) ? absint( $id ) : 0;

		if ( ! $this->lacks_photograph_for( $post_id, $request->get_params() ) ) {
			return $prepared;
		}

		return new \WP_Error(
			'negatif_photos_incomplete',
			__( 'A photo needs a photograph before it can be published.', 'negatif-photos' ),
			array( 'status' => 400 )
		);
	}

	/**
	 * Tells whether a request to save a photo publishes it without a photograph.
	 *
	 * @param int                  $post_id The photo's ID; 0 for a new photo.
	 * @param array<string, mixed> $params  The request's parameters.
	 * @return bool Whether the request publishes a photo that has no photograph.
	 */
	public function lacks_photograph_for( int $post_id, array $params ): bool {
		return $this->refuses( $this->requested( $params ), $this->stored( $post_id ) );
	}

	/**
	 * Decides whether a save publishes a photo that has no photograph.
	 *
	 * @param array{status?: string, photo?: bool}    $requested What the request sets. A key the request doesn't mention is left out.
	 * @param array{status: string|null, photo: bool} $stored What the photo has already saved. The status is null for a photo that isn't saved yet.
	 * @return bool True when the save publishes the photo and it has no photograph; false when the save doesn't publish it, or it is published already.
	 */
	public function refuses( array $requested, array $stored ): bool {
		$published = array( 'publish', 'future' );
		$status    = $requested['status'] ?? $stored['status'];

		if ( ! in_array( $status, $published, true ) || in_array( $stored['status'], $published, true ) ) {
			return false;
		}

		return ! ( $requested['photo'] ?? $stored['photo'] );
	}

	/**
	 * Picks out what a save sets about the photo. A key the save doesn't mention is left out, so what the photo has already saved stands.
	 *
	 * @param array<string, mixed> $data    The post's data about to be saved.
	 * @param array<string, mixed> $postarr What the caller passed in, which may carry the photograph for `wp_insert_post` to save afterwards.
	 * @return array{status?: string, photo?: bool} What the save sets.
	 */
	private function saved( array $data, array $postarr ): array {
		$saved = array();

		if ( is_string( $data['post_status'] ?? null ) ) {
			$saved['status'] = $data['post_status'];
		}

		if ( is_numeric( $postarr['_thumbnail_id'] ?? null ) ) {
			$saved['photo'] = $this->is_photograph( (int) $postarr['_thumbnail_id'] );
		}

		return $saved;
	}

	/**
	 * Tells whether an ID is a photograph a photo can have: an attachment that exists. Zero, and WordPress's minus one for "remove", are not.
	 *
	 * @param int $id The ID.
	 * @return bool Whether it is an existing attachment.
	 */
	private function is_photograph( int $id ): bool {
		return $id > 0 && 'attachment' === get_post_type( $id );
	}

	/**
	 * Picks out what a request sets about the photo.
	 *
	 * @param array<string, mixed> $params The request's parameters.
	 * @return array{status?: string, photo?: bool} What the request sets.
	 */
	private function requested( array $params ): array {
		$requested = array();

		if ( is_string( $params['status'] ?? null ) ) {
			$requested['status'] = $params['status'];
		}

		if ( is_numeric( $params['featured_media'] ?? null ) ) {
			$requested['photo'] = $this->is_photograph( (int) $params['featured_media'] );
		}

		return $requested;
	}

	/**
	 * Reads what a photo has saved.
	 *
	 * @param int $post_id The photo's ID; 0 for a new photo.
	 * @return array{status: string|null, photo: bool} What the photo has saved.
	 */
	private function stored( int $post_id ): array {
		if ( $post_id < 1 ) {
			return array(
				'status' => null,
				'photo'  => false,
			);
		}

		$status = get_post_status( $post_id );

		return array(
			'status' => is_string( $status ) ? $status : null,
			'photo'  => (int) get_post_thumbnail_id( $post_id ) > 0,
		);
	}
}
