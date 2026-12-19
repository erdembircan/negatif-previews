<?php
/**
 * Keeps the list of places for the people who edit photos.
 *
 * @package NegatifPhotos
 */

namespace ErdemBircan\NegatifPhotos;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress lets anyone read a taxonomy that is shown in the REST API, but places are only an aid for editing photos: a draft's or a private photo's place must not reach visitors. This answers every request for places with an error unless the user can edit posts, refuses the places of a password-protected photo to anyone who can't edit it, and stops photos from being filtered by place.
 */
final class PlaceAccess {

	/**
	 * The route of the places endpoint and of each place under it. WordPress matches routes whatever their case, and so does this.
	 *
	 * @var string
	 */
	private const ROUTE = '#^/wp/v2/' . ContentTypes::PLACE . '(?:/|$)#i';

	/**
	 * Hooks the checks into the REST API: before any endpoint answers, into the query for photos, and into the photo collection's parameters.
	 */
	public function register(): void {
		add_filter( 'rest_request_before_callbacks', array( $this, 'filter' ), 10, 3 );
		add_filter( 'rest_' . ContentTypes::POST_TYPE . '_query', array( $this, 'without_place_filter' ) );
		add_filter( 'rest_' . ContentTypes::POST_TYPE . '_collection_params', array( $this, 'without_place_params' ) );
	}

	/**
	 * Refuses a request for places from a user who can't edit posts, and a request for the places of a password-protected photo from a user who can't edit it.
	 *
	 * @param mixed            $response What answers the request so far, usually null.
	 * @param array<mixed>     $handler  The route's handler.
	 * @param \WP_REST_Request $request  The request.
	 * @return mixed The response, or the error that refuses the request.
	 */
	public function filter( mixed $response, array $handler, \WP_REST_Request $request ): mixed {
		unset( $handler );

		if ( is_wp_error( $response ) || 1 !== preg_match( self::ROUTE, $request->get_route() ) ) {
			return $response;
		}

		$param      = $request->get_param( 'post' );
		$post_id    = is_scalar( $param ) ? absint( $param ) : 0;
		$hides_post = $post_id > 0 && post_password_required( $post_id ) && ! current_user_can( 'edit_post', $post_id );

		if ( ! $this->refuses( $request->get_route(), current_user_can( 'edit_posts' ), $hides_post ) ) {
			return $response;
		}

		return new \WP_Error(
			'negatif_photos_places_private',
			esc_html__( 'Sorry, you are not allowed to view places.', 'negatif-photos' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/**
	 * Takes the place out of a REST query for photos, so photos can't be filtered by place: the editor never asks for that, and a filter would show which places password-protected photos have.
	 *
	 * @param array<mixed> $args The query's arguments, as the REST API built them.
	 * @return array<mixed> The arguments, with no condition on the place.
	 */
	public function without_place_filter( array $args ): array {
		if ( ! is_array( $args['tax_query'] ?? null ) ) {
			return $args;
		}

		foreach ( $args['tax_query'] as $key => $clause ) {
			if ( is_array( $clause ) && ContentTypes::PLACE === ( $clause['taxonomy'] ?? null ) ) {
				unset( $args['tax_query'][ $key ] );
			}
		}

		return $args;
	}

	/**
	 * Takes the place filters out of the photo collection's parameters, so the REST API doesn't offer a filter it ignores.
	 *
	 * @param array<mixed> $params The collection's parameters.
	 * @return array<mixed> The parameters, without `negatif_place` and `negatif_place_exclude`.
	 */
	public function without_place_params( array $params ): array {
		unset( $params[ ContentTypes::PLACE ], $params[ ContentTypes::PLACE . '_exclude' ] );

		return $params;
	}

	/**
	 * Tells whether a request must be refused.
	 *
	 * @param string $route      The request's route, such as `/wp/v2/negatif_place/12`.
	 * @param bool   $can_edit   Whether the user can edit posts.
	 * @param bool   $hides_post Whether the request asks for the places of a password-protected photo that the user can't edit.
	 * @return bool True for a request for places from a user who can't edit posts, or for the places of a photo that is locked to them.
	 */
	public function refuses( string $route, bool $can_edit, bool $hides_post ): bool {
		return 1 === preg_match( self::ROUTE, $route ) && ( ! $can_edit || $hides_post );
	}
}
