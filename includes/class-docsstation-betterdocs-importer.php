<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_BetterDocs_Importer {
	const BATCH_SIZE = 20;
	const TRANSIENT_PREFIX = 'docsstation_betterdocs_import_';
	const SOURCE_META = '_docsstation_betterdocs_source_id';
	const SOURCE_KEY_META = '_docsstation_betterdocs_source_key';
	const XML_NS = 'http://wordpress.org/export/1.2/';

	public static function register_hooks() {
		add_action( 'admin_post_docsstation_betterdocs_preview', array( __CLASS__, 'preview' ) );
		add_action( 'wp_ajax_docsstation_betterdocs_batch', array( __CLASS__, 'process_batch_ajax' ) );
	}

	public static function render_import_ui() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$token = '';
		if ( isset( $_GET['docsstation_xml_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['docsstation_xml_nonce'] ) ), 'docsstation_xml_preview' ) ) {
			$token = isset( $_GET['docsstation_xml_token'] ) ? sanitize_key( wp_unslash( $_GET['docsstation_xml_token'] ) ) : '';
		}
		$state = $token ? get_transient( self::TRANSIENT_PREFIX . get_current_user_id() . '_' . $token ) : false;
		?>
		<h2><?php esc_html_e( 'Import WordPress XML', 'docsstation' ); ?></h2>
		<p><?php esc_html_e( 'Upload a WordPress XML export file to import documents and their content. Existing documents are never changed or deleted.', 'docsstation' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
			<input type="hidden" name="action" value="docsstation_betterdocs_preview" />
			<?php wp_nonce_field( 'docsstation_betterdocs_preview' ); ?>
			<input type="file" name="docsstation_betterdocs_xml" accept=".xml,text/xml,application/xml" required />
			<?php submit_button( __( 'Preview XML import', 'docsstation' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php if ( is_array( $state ) ) : ?>
			<div class="docsstation-xml-import-preview" data-token="<?php echo esc_attr( $token ); ?>" data-nonce="<?php echo esc_attr( wp_create_nonce( 'docsstation_betterdocs_batch' ) ); ?>" data-total="<?php echo esc_attr( (int) $state['total'] ); ?>">
				<h3><?php esc_html_e( 'Import preview', 'docsstation' ); ?></h3>
				<p>
					<?php
					/* translators: 1: total documents count, 2: published count, 3: draft count */
					$docsstation_preview_summary = sprintf( __( '%1$d documents found, including %2$d published and %3$d drafts.', 'docsstation' ), (int) $state['total'], (int) $state['published'], (int) $state['drafts'] );
					echo esc_html( $docsstation_preview_summary );
					?>
				</p>
				<p><strong class="docsstation-xml-import-status"><?php esc_html_e( 'Ready to import.', 'docsstation' ); ?></strong></p>
				<progress class="docsstation-xml-import-progress" value="0" max="<?php echo esc_attr( (int) $state['total'] ); ?>"></progress>
				<div><button type="button" class="button button-primary docsstation-xml-import-start"><?php esc_html_e( 'Start import', 'docsstation' ); ?></button></div>
				<ul class="docsstation-xml-import-errors"></ul>
			</div>


		<?php endif; ?>
		<?php
	}

	public static function preview() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'docsstation_betterdocs_preview' ) ) {
			wp_die( esc_html__( 'You are not allowed to import documents.', 'docsstation' ) );
		}
		$redirect = self::admin_url();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated via is_uploaded_file().
		$file     = isset( $_FILES['docsstation_betterdocs_xml'] ) ? $_FILES['docsstation_betterdocs_xml'] : array();

		if ( empty( $file['tmp_name'] ) || ! isset( $file['error'], $file['size'], $file['name'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::redirect_error( __( 'Please upload a valid XML file.', 'docsstation' ), $redirect );
		}
		if ( (int) $file['size'] > 50 * MB_IN_BYTES || 'xml' !== strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) ) ) {
			self::redirect_error( __( 'The XML file must be smaller than 50 MB and use the .xml extension.', 'docsstation' ), $redirect );
		}

		if ( ! function_exists( 'wp_tempnam' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		$path = wp_tempnam( 'docsstation-import.xml' );
		if ( ! $path || ! copy( $file['tmp_name'], $path ) ) {
			if ( $path ) {
				wp_delete_file( $path );
			}
			self::redirect_error( __( 'The uploaded XML file could not be stored securely.', 'docsstation' ), $redirect );
		}
		$summary = self::inspect( $path );
		if ( is_wp_error( $summary ) ) {
			wp_delete_file( $path );
			self::redirect_error( $summary->get_error_message(), $redirect );
		}

		$token = wp_generate_password( 20, false, false );
		set_transient(
			self::TRANSIENT_PREFIX . get_current_user_id() . '_' . $token,
			array_merge( $summary, array( 'path' => $path ) ),
			HOUR_IN_SECONDS
		);
		wp_safe_redirect(
			add_query_arg(
				array(
					'docsstation_xml_token' => $token,
					'docsstation_xml_nonce' => wp_create_nonce( 'docsstation_xml_preview' ),
				),
				$redirect
			)
		);
		exit;
	}

	public static function process_batch_ajax() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to import documents.', 'docsstation' ) ), 403 );
		}
		check_ajax_referer( 'docsstation_betterdocs_batch', 'nonce' );
		$token = isset( $_POST['token'] ) ? sanitize_key( wp_unslash( $_POST['token'] ) ) : '';
		$offset = isset( $_POST['offset'] ) ? max( 0, absint( $_POST['offset'] ) ) : 0;
		$key = self::TRANSIENT_PREFIX . get_current_user_id() . '_' . $token;
		$state = get_transient( $key );
		if ( ! is_array( $state ) || empty( $state['path'] ) || ! is_readable( $state['path'] ) ) {
			wp_send_json_error( array( 'message' => __( 'The XML import session has expired. Please preview the file again.', 'docsstation' ) ), 400 );
		}

		$result = self::import_batch( $state['path'], $offset );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ), 400 );
		}
		if ( $result['done'] ) {
			wp_delete_file( $state['path'] );
			delete_transient( $key );
		}
		wp_send_json_success( $result );
	}

	private static function inspect( $path ) {
		$result = array( 'total' => 0, 'published' => 0, 'drafts' => 0 );
		$reader = self::reader( $path );
		if ( is_wp_error( $reader ) ) {
			return $reader;
		}
		while ( $reader->read() ) {
			if ( XMLReader::ELEMENT === $reader->nodeType && 'item' === $reader->localName ) {
				$item = simplexml_load_string( $reader->readOuterXml(), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
				if ( false === $item || ! self::is_document( $item ) ) {
					continue;
				}
				$result['total']++;
				$status = self::value( $item, 'status' );
				if ( 'publish' === $status ) {
					$result['published']++;
				} else {
					$result['drafts']++;
				}
			}
		}
		$reader->close();
		return $result;
	}

	private static function import_batch( $path, $offset ) {
		$reader = self::reader( $path );
		if ( is_wp_error( $reader ) ) {
			return $reader;
		}
		$seen = 0;
		$processed = 0;
		$imported = 0;
		$skipped = 0;
		$errors = array();
		while ( $reader->read() ) {
			if ( XMLReader::ELEMENT !== $reader->nodeType || 'item' !== $reader->localName ) {
				continue;
			}
			$item = simplexml_load_string( $reader->readOuterXml(), 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA );
			if ( false === $item || ! self::is_document( $item ) ) {
				continue;
			}
			if ( $seen++ < $offset ) {
				continue;
			}
			if ( $processed >= self::BATCH_SIZE ) {
				break;
			}
			$outcome = self::import_item( $item );
			if ( is_wp_error( $outcome ) ) {
				$errors[] = $outcome->get_error_message();
			} elseif ( 'imported' === $outcome ) {
				$imported++;
			} else {
				$skipped++;
			}
			$processed++;
		}
		$reader->close();
		$next = $offset + $processed;
		return array(
			'imported'   => $imported,
			'skipped'    => $skipped,
			'errors'     => $errors,
			'next_offset' => $next,
			'done'       => 0 === $processed,
		);
	}

	private static function import_item( $item ) {
		$source_id = absint( self::value( $item, 'post_id' ) );
		$title     = sanitize_text_field( (string) $item->title );
		$slug      = sanitize_title( self::value( $item, 'post_name' ) );
		if ( ! $source_id || ! $title ) {
			return 'skipped';
		}
		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Necessary to verify if document was already imported by original source ID.
		$existing = get_posts(
			array(
				'post_type'              => 'docsstation_doc',
				'post_status'            => 'any',
				'posts_per_page'         => 1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
				'fields'                 => 'ids',
				'meta_key'               => self::SOURCE_META,
				'meta_value'             => $source_id,
			)
		);
		if ( $existing || ( $slug && get_page_by_path( $slug, OBJECT, 'docsstation_doc' ) ) ) {
			return 'skipped';
		}

		$author = get_user_by( 'login', sanitize_user( (string) $item->children( 'http://purl.org/dc/elements/1.1/' )->creator ) );
		$post = array(
			'post_type'      => 'docsstation_doc',
			'post_title'     => $title,
			'post_name'      => $slug,
			'post_content'   => self::sanitize_content( (string) $item->children( 'http://purl.org/rss/1.0/modules/content/' )->encoded ),
			'post_excerpt'   => sanitize_textarea_field( (string) $item->children( 'http://wordpress.org/export/1.2/excerpt/' )->encoded ),
			'post_status'    => self::post_status( self::value( $item, 'status' ) ),
			'post_date'      => self::post_date( self::value( $item, 'post_date' ) ),
			'post_date_gmt'  => self::post_date( self::value( $item, 'post_date_gmt' ) ),
			'menu_order'     => absint( self::value( $item, 'menu_order' ) ),
		);
		if ( $author ) {
			$post['post_author'] = $author->ID;
		}
		$post_id = wp_insert_post( $post, true );
		if ( is_wp_error( $post_id ) ) {
			/* translators: 1: document title, 2: error message */
			return new WP_Error( 'insert_failed', sprintf( __( 'Could not import “%1$s”: %2$s', 'docsstation' ), $title, $post_id->get_error_message() ) );
		}
		update_post_meta( $post_id, self::SOURCE_META, $source_id );
		update_post_meta( $post_id, self::SOURCE_KEY_META, 'betterdocs' );
		self::import_categories( $post_id, $item );
		self::import_metadata( $post_id, $item );
		return 'imported';
	}

	private static function import_categories( $post_id, $item ) {
		$term_ids = array();
		foreach ( $item->category as $category ) {
			if ( 'doc_category' !== (string) $category['domain'] || ! trim( (string) $category ) ) {
				continue;
			}
			$term = term_exists( sanitize_text_field( (string) $category ), 'docsstation_category' );
			if ( ! $term ) {
				$term = wp_insert_term( sanitize_text_field( (string) $category ), 'docsstation_category', array( 'slug' => sanitize_title( (string) $category['nicename'] ) ) );
			}
			if ( ! is_wp_error( $term ) && $term ) {
				$term_ids[] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			}
		}
		if ( $term_ids ) {
			wp_set_post_terms( $post_id, $term_ids, 'docsstation_category' );
		}
	}

	private static function import_metadata( $post_id, $item ) {
		foreach ( $item->children( self::XML_NS )->postmeta as $meta ) {
			$key = sanitize_key( (string) $meta->children( self::XML_NS )->meta_key );
			$value = sanitize_textarea_field( (string) $meta->children( self::XML_NS )->meta_value );
			if ( ! $key || strlen( $value ) > 100000 ) {
				continue;
			}
			update_post_meta( $post_id, '_docsstation_betterdocs_' . $key, $value );
		}
	}

	private static function sanitize_content( $content ) {
		$content = preg_replace_callback(
			'~<!--\s*wp:betterdocs/code-snippet\s+(.+?)\s*/-->~s',
			array( __CLASS__, 'convert_code_block' ),
			$content
		);
		$allowed = wp_kses_allowed_html( 'post' );
		foreach ( array( 'pre', 'code', 'span' ) as $tag ) {
			if ( ! isset( $allowed[ $tag ] ) ) {
				$allowed[ $tag ] = array();
			}
			$allowed[ $tag ]['class']         = true;
			$allowed[ $tag ]['id']            = true;
			$allowed[ $tag ]['data-language'] = true;
			$allowed[ $tag ]['data-lang']     = true;
			$allowed[ $tag ]['aria-label']    = true;
		}

		return wp_kses( $content, $allowed );
	}

	private static function convert_code_block( $match ) {
		$attributes = json_decode( trim( $match[1] ), true );
		if ( ! is_array( $attributes ) || ! isset( $attributes['codeContent'] ) ) {
			return $match[0];
		}

		$code     = (string) $attributes['codeContent'];
		$language = ! empty( $attributes['language'] ) ? sanitize_html_class( $attributes['language'] ) : 'text';
		$filename = ! empty( $attributes['fileName'] ) ? sanitize_text_field( $attributes['fileName'] ) : __( 'Code snippet', 'docsstation' );
		if ( 0 === strcasecmp( $filename, $language ) ) {
			$filename = '';
		}

		return sprintf(
			'<div class="docsstation-code-snippet" data-code="%1$s"><div class="docsstation-code-snippet__header"><span class="docsstation-code-snippet__traffic" aria-hidden="true"><i></i><i></i><i></i></span><span class="docsstation-code-snippet__filename">%2$s</span><span class="docsstation-code-snippet__language">%3$s</span><button type="button" class="docsstation-code-snippet__copy" data-copy-code>%4$s</button></div><pre><code class="language-%5$s">%6$s</code></pre></div>',
			esc_attr( $code ),
			esc_html( $filename ),
			esc_html( $language ),
			esc_html__( 'Copy', 'docsstation' ),
			esc_attr( $language ),
			esc_html( $code )
		);
	}

	private static function reader( $path ) {
		if ( ! class_exists( 'XMLReader' ) || ! function_exists( 'simplexml_load_string' ) ) {
			return new WP_Error( 'missing_xmlreader', __( 'The PHP XMLReader and SimpleXML extensions are required for BetterDocs imports.', 'docsstation' ) );
		}
		$reader = new XMLReader();
		if ( function_exists( 'libxml_use_internal_errors' ) ) {
			libxml_use_internal_errors( true );
		}
		if ( ! $reader->open( $path, null, LIBXML_NONET ) ) {
			return new WP_Error( 'invalid_xml', __( 'The uploaded file could not be opened as XML.', 'docsstation' ) );
		}
		return $reader;
	}

	private static function is_document( $item ) {
		return 'docs' === self::value( $item, 'post_type' );
	}

	private static function value( $item, $name ) {
		$children = $item->children( self::XML_NS );
		return isset( $children->{$name} ) ? trim( (string) $children->{$name} ) : '';
	}

	private static function post_status( $status ) {
		$allowed = array( 'publish', 'draft', 'pending', 'private', 'future' );
		return in_array( $status, $allowed, true ) ? $status : 'draft';
	}

	private static function post_date( $date ) {
		return preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $date ) ? $date : current_time( 'mysql' );
	}

	private static function check_permission( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import documents.', 'docsstation' ) );
		}
		check_admin_referer( $action );
	}

	private static function admin_url() {
		return admin_url( 'edit.php?post_type=docsstation_doc&page=docsstation-import-export' );
	}

	private static function redirect_error( $message, $redirect ) {
		wp_safe_redirect(
			add_query_arg(
				array(
					'docsstation_error'        => rawurlencode( $message ),
					'docsstation_notice_nonce' => wp_create_nonce( 'docsstation_import_notice' ),
				),
				$redirect
			)
		);
		exit;
	}
}
