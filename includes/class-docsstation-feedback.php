<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Feedback {
	const META_KEY = '_docsstation_feedback';
	const COUNTS_META_KEY = '_docsstation_feedback_counts';

	public static function register_hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			'docsstation/v1',
			'/documents/(?P<id>\d+)/feedback',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( __CLASS__, 'save_feedback' ),
				'permission_callback' => array( __CLASS__, 'can_read' ),
				'args'                => array(
					'id'      => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ),
					'rating'  => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_key',
						'validate_callback' => array( __CLASS__, 'validate_rating' ),
					),
					'comment' => array( 'type' => 'string', 'maxLength' => 2000, 'sanitize_callback' => 'sanitize_textarea_field' ),
				),
			)
		);
	}

	public static function can_read() {
		return is_user_logged_in();
	}

	public static function validate_document( $value ) {
		return 'docsstation_doc' === get_post_type( (int) $value ) && 'publish' === get_post_status( (int) $value );
	}

	public static function validate_rating( $rating ) {
		return in_array( $rating, array( 'helpful', 'not_helpful', 'outdated' ), true );
	}

	public static function delete_user_feedback( $user_id ) {
		$feedback = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $feedback ) ) {
			return;
		}

		foreach ( $feedback as $post_id => $entry ) {
			$rating = isset( $entry['rating'] ) ? $entry['rating'] : '';
			$counts = get_post_meta( $post_id, self::COUNTS_META_KEY, true );
			if ( $rating && is_array( $counts ) && isset( $counts[ $rating ] ) ) {
				$counts[ $rating ] = max( 0, (int) $counts[ $rating ] - 1 );
				update_post_meta( $post_id, self::COUNTS_META_KEY, $counts );
			}
		}
		delete_user_meta( $user_id, self::META_KEY );
		delete_transient( 'docsstation_feedback_inbox_v2' );
	}

	public static function delete_feedback_entry( $user_id, $post_id ) {
		$feedback = get_user_meta( $user_id, self::META_KEY, true );
		if ( ! is_array( $feedback ) || ! isset( $feedback[ $post_id ] ) ) {
			return;
		}

		$rating = isset( $feedback[ $post_id ]['rating'] ) ? $feedback[ $post_id ]['rating'] : '';
		$counts = get_post_meta( $post_id, self::COUNTS_META_KEY, true );
		if ( $rating && is_array( $counts ) && isset( $counts[ $rating ] ) ) {
			$counts[ $rating ] = max( 0, (int) $counts[ $rating ] - 1 );
			update_post_meta( $post_id, self::COUNTS_META_KEY, $counts );
		}
		unset( $feedback[ $post_id ] );
		if ( $feedback ) {
			update_user_meta( $user_id, self::META_KEY, $feedback );
		} else {
			delete_user_meta( $user_id, self::META_KEY );
		}
		delete_transient( 'docsstation_feedback_inbox_v2' );
	}

	public static function save_feedback( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$post_id = (int) $request['id'];
		$rating  = sanitize_key( $request->get_param( 'rating' ) );
		$feedback = get_user_meta( $user_id, self::META_KEY, true );
		$feedback = is_array( $feedback ) ? $feedback : array();
		$previous_rating = isset( $feedback[ $post_id ]['rating'] ) ? $feedback[ $post_id ]['rating'] : '';
		$counts = get_post_meta( $post_id, self::COUNTS_META_KEY, true );
		$counts = wp_parse_args(
			is_array( $counts ) ? $counts : array(),
			array( 'helpful' => 0, 'not_helpful' => 0, 'outdated' => 0 )
		);
		if ( $previous_rating && isset( $counts[ $previous_rating ] ) ) {
			$counts[ $previous_rating ] = max( 0, (int) $counts[ $previous_rating ] - 1 );
		}
		$counts[ $rating ] = (int) $counts[ $rating ] + 1;
		update_post_meta( $post_id, self::COUNTS_META_KEY, $counts );

		$feedback[ $post_id ] = array(
			'rating'  => $rating,
			'comment' => sanitize_textarea_field( (string) $request->get_param( 'comment' ) ),
			'updated' => current_time( 'mysql' ),
		);
		update_user_meta( $user_id, self::META_KEY, $feedback );
		delete_transient( 'docsstation_feedback_inbox_v2' );

		return rest_ensure_response( array( 'rating' => $rating ) );
	}
}
