<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Highlights {
	const META_KEY = '_docsstation_highlights';

	public static function register_hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_routes' ) );
	}

	public static function register_routes() {
		register_rest_route(
			'docsstation/v1',
			'/documents/(?P<id>\d+)/highlights',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_highlights' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array( 'id' => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ) ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_highlight' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array(
						'id'   => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ),
						'text' => array( 'required' => true, 'type' => 'string', 'maxLength' => 500, 'sanitize_callback' => 'sanitize_text_field' ),
					),
				),
				array(
					'methods'             => WP_REST_Server::DELETABLE,
					'callback'            => array( __CLASS__, 'delete_highlight' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array(
						'id'           => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ),
						'highlight_id' => array(
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
							'validate_callback' => function ( $highlight_id ) {
								return is_string( $highlight_id ) && wp_is_uuid( $highlight_id );
							},
						),
					),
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

	private static function get_user_highlights( $user_id ) {
		$highlights = get_user_meta( $user_id, self::META_KEY, true );
		return is_array( $highlights ) ? $highlights : array();
	}

	public static function get_highlights( WP_REST_Request $request ) {
		$id         = (int) $request['id'];
		$highlights = self::get_user_highlights( get_current_user_id() );
		return rest_ensure_response( isset( $highlights[ $id ] ) ? $highlights[ $id ] : array() );
	}

	public static function create_highlight( WP_REST_Request $request ) {
		$user_id   = get_current_user_id();
		$id        = (int) $request['id'];
		$text      = sanitize_text_field( $request->get_param( 'text' ) );
		$highlights = self::get_user_highlights( $user_id );
		$highlight_id = wp_generate_uuid4();
		$highlights[ $id ][] = array(
			'id'      => $highlight_id,
			'text'    => $text,
			'created' => current_time( 'mysql' ),
		);
		update_user_meta( $user_id, self::META_KEY, $highlights );
		return self::get_highlights( $request );
	}

	public static function delete_highlight( WP_REST_Request $request ) {
		$user_id    = get_current_user_id();
		$id         = (int) $request['id'];
		$highlight_id = sanitize_text_field( $request->get_param( 'highlight_id' ) );
		$highlights = self::get_user_highlights( $user_id );
		if ( isset( $highlights[ $id ] ) ) {
			$highlights[ $id ] = array_values(
				array_filter(
					$highlights[ $id ],
					function ( $highlight ) use ( $highlight_id ) {
						return isset( $highlight['id'] ) && $highlight['id'] !== $highlight_id;
					}
				)
			);
			update_user_meta( $user_id, self::META_KEY, $highlights );
		}
		return self::get_highlights( $request );
	}
}
