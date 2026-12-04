<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Privacy {
	private static $user_meta = array(
		'_docsstation_bookmarks' => 'Bookmarks',
		'_docsstation_progress'  => 'Reading progress',
		'_docsstation_notes'     => 'Personal notes',
		'_docsstation_revision'  => 'Review items',
		'_docsstation_highlights'=> 'Highlights',
		'_docsstation_feedback'  => 'Document feedback',
	);

	public static function register_hooks() {
		add_filter( 'wp_privacy_personal_data_exporters', array( __CLASS__, 'register_exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( __CLASS__, 'register_eraser' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
	}

	public static function register_exporter( $exporters ) {
		$exporters['docsstation'] = array(
			'exporter_friendly_name' => __( 'DocsStation learning data', 'docsstation' ),
			'callback'               => array( __CLASS__, 'export_user_data' ),
		);
		return $exporters;
	}

	public static function register_eraser( $erasers ) {
		$erasers['docsstation'] = array(
			'eraser_friendly_name' => __( 'DocsStation learning data', 'docsstation' ),
			'callback'             => array( __CLASS__, 'erase_user_data' ),
		);
		return $erasers;
	}

	public static function export_user_data( $email_address, $page = 1 ) {
		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array( 'data' => array(), 'done' => true );
		}

		$data = array();
		foreach ( self::$user_meta as $meta_key => $label ) {
			$value = get_user_meta( $user->ID, $meta_key, true );
			if ( '' === $value || array() === $value || null === $value ) {
				continue;
			}
			$data[] = array(
				'group_id'    => 'docsstation',
				'group_label' => __( 'DocsStation', 'docsstation' ),
				'item_id'     => 'docsstation-' . sanitize_key( $meta_key ),
				'data'        => array(
					array(
						'name'  => $label,
						'value' => is_scalar( $value ) ? (string) $value : wp_json_encode( $value ),
					),
				),
			);
		}

		return array( 'data' => $data, 'done' => true );
	}

	public static function erase_user_data( $email_address, $page = 1 ) {
		$user = get_user_by( 'email', $email_address );
		if ( ! $user ) {
			return array( 'items_removed' => false, 'items_retained' => false, 'messages' => array(), 'done' => true );
		}

		$items_removed = false;
		if ( metadata_exists( 'user', $user->ID, DocsStation_Feedback::META_KEY ) ) {
			DocsStation_Feedback::delete_user_feedback( $user->ID );
			delete_user_meta( $user->ID, DocsStation_Feedback::META_KEY );
			$items_removed = true;
		}
		foreach ( self::$user_meta as $meta_key => $label ) {
			if ( DocsStation_Feedback::META_KEY === $meta_key ) {
				continue;
			}
			if ( metadata_exists( 'user', $user->ID, $meta_key ) ) {
				delete_user_meta( $user->ID, $meta_key );
				$items_removed = true;
			}
		}

		return array( 'items_removed' => $items_removed, 'items_retained' => false, 'messages' => array(), 'done' => true );
	}

	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		wp_add_privacy_policy_content(
			__( 'DocsStation', 'docsstation' ),
			'<p>' . esc_html__( 'DocsStation stores bookmarks, reading progress, highlights, feedback, review items, and personal notes for logged-in users in their WordPress account. Site administrators can export or erase this account data using the WordPress personal data tools. DocsStation search analytics store search phrases and counts as aggregate statistics without linking them to a user account. Document view counts are stored on each document.', 'docsstation' ) . '</p>'
		);
	}
}
