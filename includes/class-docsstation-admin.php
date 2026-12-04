<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Admin {
	public static function register_hooks() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
		add_action( 'admin_post_docsstation_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_docsstation_export_xml', array( __CLASS__, 'export_xml' ) );
		add_action( 'admin_post_docsstation_import', array( __CLASS__, 'import' ) );
		add_action( 'admin_post_docsstation_save_order', array( __CLASS__, 'save_order' ) );
		add_action( 'admin_head-nav-menus.php', array( __CLASS__, 'register_category_menu_item_box' ) );
		add_action( 'docsstation_category_add_form_fields', array( __CLASS__, 'category_add_fields' ) );
		add_action( 'docsstation_category_edit_form_fields', array( __CLASS__, 'category_edit_fields' ) );
		add_action( 'created_docsstation_category', array( __CLASS__, 'save_category_fields' ) );
		add_action( 'edited_docsstation_category', array( __CLASS__, 'save_category_fields' ) );
		add_filter( 'manage_edit-docsstation_category_columns', array( __CLASS__, 'category_columns' ) );
		add_filter( 'manage_docsstation_category_custom_column', array( __CLASS__, 'category_column_content' ), 10, 3 );
		add_filter( 'manage_docsstation_doc_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_docsstation_doc_posts_custom_column', array( __CLASS__, 'column_content' ), 10, 2 );
	}

	public static function enqueue_admin_assets( $hook_suffix ) {
		$docsstation_pages = array(
			'docsstation_doc_page_docsstation-arrange',
			'docsstation_doc_page_docsstation-import-export',
			'docsstation_doc_page_docsstation-analytics',
		);
		if ( ! in_array( $hook_suffix, $docsstation_pages, true ) ) {
			return;
		}

		wp_enqueue_style( 'docsstation-admin-pages', DOCSSTATION_URL . 'assets/css/admin-pages.css', array(), DOCSSTATION_VERSION );

		if ( 'docsstation_doc_page_docsstation-arrange' === $hook_suffix ) {
			wp_enqueue_script( 'jquery-ui-sortable' );
			wp_enqueue_script( 'docsstation-admin-arrange', DOCSSTATION_URL . 'assets/js/admin-arrange.js', array( 'jquery', 'jquery-ui-sortable' ), DOCSSTATION_VERSION, true );
		}

		if ( 'docsstation_doc_page_docsstation-import-export' === $hook_suffix ) {
			wp_enqueue_script( 'docsstation-admin-import', DOCSSTATION_URL . 'assets/js/admin-import.js', array(), DOCSSTATION_VERSION, true );
		}
	}

	public static function category_add_fields() {
		wp_nonce_field( 'docsstation_category_meta', 'docsstation_category_meta_nonce' );
		?>
		<div class="form-field">
			<label for="docsstation_hide_from_global">
				<input type="checkbox" name="docsstation_hide_from_global" id="docsstation_hide_from_global" value="1" />
				<?php esc_html_e( 'Hide from Main Documentation List', 'docsstation' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'Hide this category and its documents from the main /docs archive page and the global sidebar navigation.', 'docsstation' ); ?></p>
		</div>
		<div class="form-field">
			<label for="docsstation_isolated_sidebar">
				<input type="checkbox" name="docsstation_isolated_sidebar" id="docsstation_isolated_sidebar" value="1" />
				<?php esc_html_e( 'Isolated Sidebar Navigation', 'docsstation' ); ?>
			</label>
			<p class="description"><?php esc_html_e( 'When reading documents in this category, only show this category and its articles in the sidebar (hiding other categories).', 'docsstation' ); ?></p>
		</div>
		<?php
	}

	public static function category_edit_fields( $term ) {
		wp_nonce_field( 'docsstation_category_meta', 'docsstation_category_meta_nonce' );
		$hide_from_global = get_term_meta( $term->term_id, '_docsstation_hide_from_global', true );
		$isolated_sidebar = get_term_meta( $term->term_id, '_docsstation_isolated_sidebar', true );
		?>
		<tr class="form-field">
			<th scope="row">
				<label for="docsstation_hide_from_global"><?php esc_html_e( 'Main Docs Visibility', 'docsstation' ); ?></label>
			</th>
			<td>
				<label for="docsstation_hide_from_global">
					<input type="checkbox" name="docsstation_hide_from_global" id="docsstation_hide_from_global" value="1" <?php checked( $hide_from_global, '1' ); ?> />
					<?php esc_html_e( 'Hide from global /docs archive and main sidebar', 'docsstation' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'Check this if you do not want this category mixed with general documentation.', 'docsstation' ); ?></p>
			</td>
		</tr>
		<tr class="form-field">
			<th scope="row">
				<label for="docsstation_isolated_sidebar"><?php esc_html_e( 'Sidebar Mode', 'docsstation' ); ?></label>
			</th>
			<td>
				<label for="docsstation_isolated_sidebar">
					<input type="checkbox" name="docsstation_isolated_sidebar" id="docsstation_isolated_sidebar" value="1" <?php checked( $isolated_sidebar, '1' ); ?> />
					<?php esc_html_e( 'Isolated sidebar (only show this category when reading its docs)', 'docsstation' ); ?>
				</label>
				<p class="description"><?php esc_html_e( 'When reading docs in this category, readers will only see this category and its articles in the sidebar.', 'docsstation' ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function save_category_fields( $term_id ) {
		if ( ! isset( $_POST['docsstation_category_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['docsstation_category_meta_nonce'] ) ), 'docsstation_category_meta' ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}

		$hide_from_global = isset( $_POST['docsstation_hide_from_global'] ) ? '1' : '0';
		$isolated_sidebar = isset( $_POST['docsstation_isolated_sidebar'] ) ? '1' : '0';

		update_term_meta( $term_id, '_docsstation_hide_from_global', $hide_from_global );
		update_term_meta( $term_id, '_docsstation_isolated_sidebar', $isolated_sidebar );
	}

	public static function category_columns( $columns ) {
		$columns['docsstation_visibility'] = __( 'Visibility & Sidebar', 'docsstation' );
		return $columns;
	}

	public static function category_column_content( $content, $column_name, $term_id ) {
		if ( 'docsstation_visibility' !== $column_name ) {
			return $content;
		}

		$badges = array();
		if ( '1' === get_term_meta( $term_id, '_docsstation_hide_from_global', true ) ) {
			$badges[] = '<span class="docsstation-badge docsstation-badge-hidden" style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;border-radius:4px;background:#fef3f2;color:#b42318;margin-right:4px;">' . esc_html__( 'Hidden from Main Docs', 'docsstation' ) . '</span>';
		}
		if ( '1' === get_term_meta( $term_id, '_docsstation_isolated_sidebar', true ) ) {
			$badges[] = '<span class="docsstation-badge docsstation-badge-isolated" style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;border-radius:4px;background:#eff8ff;color:#175cd3;">' . esc_html__( 'Isolated Sidebar', 'docsstation' ) . '</span>';
		}

		if ( empty( $badges ) ) {
			return '<span style="color:#667085;font-size:12px;">' . esc_html__( 'Global (Default)', 'docsstation' ) . '</span>';
		}

		return implode( ' ', $badges );
	}

	public static function register_category_menu_item_box() {
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$taxonomy = get_taxonomy( 'docsstation_category' );
		if ( $taxonomy && class_exists( 'Walker_Nav_Menu_Checklist' ) ) {
			add_meta_box(
				'add-docsstation-category-menu-item',
				__( 'DocsStation Categories', 'docsstation' ),
				array( __CLASS__, 'category_menu_item_box' ),
				'nav-menus',
				'side',
				'default',
				$taxonomy
			);
		}
	}

	public static function category_menu_item_box( $data_object, $box ) {
		global $_nav_menu_placeholder, $nav_menu_selected_id;

		$terms = get_terms(
			array(
				'taxonomy'     => 'docsstation_category',
				'hide_empty'   => false,
				'hierarchical' => true,
				'orderby'      => 'name',
				'order'        => 'ASC',
				'number'       => 500,
			)
		);

		if ( is_wp_error( $terms ) || ! $terms ) {
			echo '<p>' . esc_html__( 'No DocsStation categories found.', 'docsstation' ) . '</p>';
			return;
		}

		$walker = new Walker_Nav_Menu_Checklist(
			array(
				'parent' => 'parent',
				'id'     => 'term_id',
			)
		);
		?>
		<div id="taxonomy-docsstation_category" class="taxonomydiv">
			<p class="howto"><?php esc_html_e( 'Select categories to add their documentation links to the menu.', 'docsstation' ); ?></p>
			<div class="tabs-panel tabs-panel-active">
				<ul id="docsstation_categorychecklist" class="categorychecklist form-no-clear">
					<?php
					echo walk_nav_menu_tree(
						array_map( 'wp_setup_nav_menu_item', $terms ),
						0,
						(object) array( 'walker' => $walker )
					);
					?>
				</ul>
			</div>
			<p class="button-controls wp-clearfix" data-items-type="taxonomy-docsstation_category">
				<span class="list-controls hide-if-no-js">
					<input type="checkbox"<?php wp_nav_menu_disabled_check( $nav_menu_selected_id ); ?> id="docsstation_category-tab" class="select-all" />
					<label for="docsstation_category-tab"><?php esc_html_e( 'Select All', 'docsstation' ); ?></label>
				</span>
				<span class="add-to-menu">
					<input type="submit"<?php wp_nav_menu_disabled_check( $nav_menu_selected_id ); ?> class="button submit-add-to-menu" value="<?php esc_attr_e( 'Add to Menu', 'docsstation' ); ?>" name="add-taxonomy-menu-item" id="submit-taxonomy-docsstation_category" />
					<span class="spinner"></span>
				</span>
			</p>
		</div>
		<?php
	}

	public static function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=docsstation_doc',
			__( 'DocsStation Settings', 'docsstation' ),
			__( 'Settings', 'docsstation' ),
			'manage_options',
			'docsstation-settings',
			array( __CLASS__, 'settings_page' )
		);
		add_submenu_page(
			'edit.php?post_type=docsstation_doc',
			__( 'DocsStation Import and Export', 'docsstation' ),
			__( 'Import / Export', 'docsstation' ),
			'manage_options',
			'docsstation-import-export',
			array( __CLASS__, 'import_export_page' )
		);
		add_submenu_page(
			'edit.php?post_type=docsstation_doc',
			__( 'Arrange Documents', 'docsstation' ),
			__( 'Arrange Documents', 'docsstation' ),
			'edit_posts',
			'docsstation-arrange',
			array( __CLASS__, 'arrange_page' )
		);
	}

	public static function arrange_page() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$categories = get_terms( array( 'taxonomy' => 'docsstation_category', 'hide_empty' => false, 'orderby' => 'name', 'order' => 'ASC' ) );
		if ( is_wp_error( $categories ) || ! is_array( $categories ) ) {
			$categories = array();
		}
		$documents  = get_posts(
			array(
				'post_type'              => 'docsstation_doc',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page'         => -1,
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'orderby'                => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'order'                  => 'ASC',
			)
		);
		$grouped = array();
		foreach ( $documents as $document ) {
			$terms = get_the_terms( $document->ID, 'docsstation_category' );
			$key   = ! empty( $terms ) && ! is_wp_error( $terms ) ? $terms[0]->term_id : 0;
			$grouped[ $key ][] = $document;
		}
		?>


		<div class="wrap ds-arr">
			<h1 class="ds-arr-title">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
				<?php esc_html_e( 'Arrange Documents', 'docsstation' ); ?>
			</h1>
			<p class="ds-arr-sub"><?php esc_html_e( 'Drag documents into the order you want them to appear in the documentation sidebar. Changes apply after saving.', 'docsstation' ); ?></p>

			<div class="ds-arr-toolbar">
				<div class="ds-arr-info">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
					<?php esc_html_e( 'Drag the ≡ handle to reorder. Hover a row to see the drag handle.', 'docsstation' ); ?>
				</div>
			</div>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="ds-arrange-form">
				<input type="hidden" name="action" value="docsstation_save_order" />
				<?php wp_nonce_field( 'docsstation_save_order', 'docsstation_order_nonce' ); ?>
				<div class="ds-arr-grid">
					<?php foreach ( $categories as $category ) :
						$cat_docs = isset( $grouped[ $category->term_id ] ) ? $grouped[ $category->term_id ] : array();
						$is_hidden   = '1' === get_term_meta( $category->term_id, '_docsstation_hide_from_global', true );
						$is_isolated = '1' === get_term_meta( $category->term_id, '_docsstation_isolated_sidebar', true );
					?>
					<div class="ds-arr-col">
						<div class="ds-arr-col-header">
							<span class="dashicons dashicons-category" style="color:#94a3b8;font-size:16px;flex-shrink:0"></span>
							<span class="ds-arr-col-title" title="<?php echo esc_attr( $category->name ); ?>"><?php echo esc_html( $category->name ); ?></span>
							<?php if ( $is_hidden ) : ?><span class="ds-badge-hidden"><?php esc_html_e( 'Hidden', 'docsstation' ); ?></span><?php endif; ?>
							<?php if ( $is_isolated ) : ?><span class="ds-badge-isolated"><?php esc_html_e( 'Isolated', 'docsstation' ); ?></span><?php endif; ?>
							<span class="ds-arr-col-count"><?php echo esc_html( count( $cat_docs ) ); ?></span>
						</div>
						<ul class="ds-sortable" data-category="<?php echo esc_attr( $category->term_id ); ?>">
							<?php foreach ( $cat_docs as $document ) :
								$status = get_post_status( $document->ID );
							?>
							<li class="ds-sortable-item" data-id="<?php echo esc_attr( $document->ID ); ?>">
								<span class="ds-drag-handle dashicons dashicons-menu" aria-hidden="true"></span>
								<span class="ds-doc-title" title="<?php echo esc_attr( get_the_title( $document ) ); ?>"><?php echo esc_html( get_the_title( $document ) ); ?></span>
								<?php if ( 'draft' === $status ) : ?><span class="ds-doc-status ds-status-draft"><?php esc_html_e( 'Draft', 'docsstation' ); ?></span><?php endif; ?>
								<?php if ( 'private' === $status ) : ?><span class="ds-doc-status ds-status-private"><?php esc_html_e( 'Private', 'docsstation' ); ?></span><?php endif; ?>
								<input type="hidden" name="docsstation_order[]" value="<?php echo esc_attr( $document->ID ); ?>" />
							</li>
							<?php endforeach; ?>
							<?php if ( empty( $cat_docs ) ) : ?>
							<li class="ds-arr-col-empty"><?php esc_html_e( 'No documents in this category', 'docsstation' ); ?></li>
							<?php endif; ?>
						</ul>
					</div>
					<?php endforeach; ?>

					<?php if ( ! empty( $grouped[0] ) ) : ?>
					<div class="ds-arr-col">
						<div class="ds-arr-col-header">
							<span class="dashicons dashicons-category" style="color:#94a3b8;font-size:16px;flex-shrink:0"></span>
							<span class="ds-arr-col-title"><?php esc_html_e( 'Uncategorized', 'docsstation' ); ?></span>
							<span class="ds-arr-col-count"><?php echo esc_html( count( $grouped[0] ) ); ?></span>
						</div>
						<ul class="ds-sortable" data-category="0">
							<?php foreach ( $grouped[0] as $document ) : ?>
							<li class="ds-sortable-item" data-id="<?php echo esc_attr( $document->ID ); ?>">
								<span class="ds-drag-handle dashicons dashicons-menu" aria-hidden="true"></span>
								<span class="ds-doc-title"><?php echo esc_html( get_the_title( $document ) ); ?></span>
								<input type="hidden" name="docsstation_order[]" value="<?php echo esc_attr( $document->ID ); ?>" />
							</li>
							<?php endforeach; ?>
						</ul>
					</div>
					<?php endif; ?>
				</div>

				<div class="ds-arr-save-row">
					<?php submit_button( __( 'Save Document Order', 'docsstation' ), 'primary', 'submit', false ); ?>
					<span class="ds-arr-saved" id="ds-arr-saved">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
						<?php esc_html_e( 'Order saved!', 'docsstation' ); ?>
					</span>
				</div>
			</form>
		</div>

		<?php
	}

	public static function save_order() {
		if ( ! current_user_can( 'edit_posts' ) || ! check_admin_referer( 'docsstation_save_order', 'docsstation_order_nonce' ) ) {
			wp_die( esc_html__( 'You are not allowed to arrange documents.', 'docsstation' ) );
		}

		$order = isset( $_POST['docsstation_order'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['docsstation_order'] ) ) : array();
		foreach ( $order as $position => $document_id ) {
			if ( 'docsstation_doc' === get_post_type( $document_id ) && current_user_can( 'edit_post', $document_id ) ) {
				update_post_meta( $document_id, '_docsstation_order_initialized', '1' );
				wp_update_post( array( 'ID' => $document_id, 'menu_order' => $position ) );
			}
		}
		wp_safe_redirect( add_query_arg( 'post_type', 'docsstation_doc', admin_url( 'edit.php?page=docsstation-arrange&docsstation_order_saved=1' ) ) );
		exit;
	}

	public static function import_export_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'DocsStation Import / Export', 'docsstation' ); ?></h1>
			<p><?php esc_html_e( 'Export documents as WordPress-compatible XML or JSON, or import XML and JSON files. Existing content is never deleted.', 'docsstation' ); ?></p>
			<hr />
			<h2><?php esc_html_e( 'Export', 'docsstation' ); ?></h2>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=docsstation_export_xml' ), 'docsstation_export_xml' ) ); ?>"><?php esc_html_e( 'Download XML export', 'docsstation' ); ?></a>
			</p>
			<h2><?php esc_html_e( 'Import', 'docsstation' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
				<input type="hidden" name="action" value="docsstation_import" />
				<?php wp_nonce_field( 'docsstation_import' ); ?>
				<input type="file" name="docsstation_json" accept=".json,application/json" required />
				<?php submit_button( __( 'Import JSON', 'docsstation' ) ); ?>
			</form>
			<?php DocsStation_BetterDocs_Importer::render_import_ui(); ?>
			<?php
			$docsstation_imported_count = 0;
			$docsstation_import_error   = '';
			if ( isset( $_GET['docsstation_notice_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['docsstation_notice_nonce'] ) ), 'docsstation_import_notice' ) ) {
				$docsstation_imported_count = isset( $_GET['docsstation_imported'] ) ? absint( $_GET['docsstation_imported'] ) : 0;
				$docsstation_import_error   = isset( $_GET['docsstation_error'] ) ? sanitize_text_field( wp_unslash( $_GET['docsstation_error'] ) ) : '';
			}

			if ( $docsstation_imported_count > 0 ) :
				?>
				<div class="notice notice-success is-dismissible"><p>
					<?php
					/* translators: %d: number of imported documents */
					printf( esc_html__( '%d documents imported.', 'docsstation' ), (int) $docsstation_imported_count );
					?>
				</p></div>
			<?php endif; ?>
			<?php if ( ! empty( $docsstation_import_error ) ) : ?>
				<div class="notice notice-error is-dismissible"><p><?php echo esc_html( $docsstation_import_error ); ?></p></div>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export DocsStation content.', 'docsstation' ) );
		}
		check_admin_referer( 'docsstation_export' );
		$export = array(
			'format'     => 'docsstation',
			'version'    => DOCSSTATION_VERSION,
			'generated'  => current_time( 'mysql' ),
			'taxonomies' => array(
				'docsstation_category' => self::export_terms( 'docsstation_category' ),
			),
			'documents'  => array(),
		);
		$documents = get_posts( array( 'post_type' => 'docsstation_doc', 'post_status' => array( 'publish', 'draft', 'private', 'future' ), 'posts_per_page' => -1 ) );
		foreach ( $documents as $document ) {
			$export['documents'][] = array(
				'slug'       => $document->post_name,
				'title'      => $document->post_title,
				'content'    => $document->post_content,
				'excerpt'    => $document->post_excerpt,
				'status'     => $document->post_status,
				'menu_order' => $document->menu_order,
				'categories' => self::term_names( $document->ID, 'docsstation_category' ),
			);
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=docsstation-export-' . gmdate( 'Y-m-d' ) . '.json' );
		echo wp_json_encode( $export, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
		exit;
	}

	public static function export_xml() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export DocsStation content.', 'docsstation' ) );
		}
		check_admin_referer( 'docsstation_export_xml' );

		$documents = get_posts(
			array(
				'post_type'      => 'docsstation_doc',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
				'order'          => 'ASC',
			)
		);

		$xml  = '<?xml version="1.0" encoding="UTF-8" ?>' . "\n";
		$xml .= '<rss version="2.0"' . "\n";
		$xml .= ' xmlns:excerpt="http://wordpress.org/export/1.2/excerpt/"' . "\n";
		$xml .= ' xmlns:content="http://purl.org/rss/1.0/modules/content/"' . "\n";
		$xml .= ' xmlns:wfw="http://wellformedweb.org/CommentAPI/"' . "\n";
		$xml .= ' xmlns:dc="http://purl.org/dc/elements/1.1/"' . "\n";
		$xml .= ' xmlns:wp="http://wordpress.org/export/1.2/">' . "\n";
		$xml .= '<channel>' . "\n";
		$xml .= '<title>' . self::xml_text( get_bloginfo( 'name' ) . ' DocsStation Export' ) . '</title>' . "\n";
		$xml .= '<link>' . self::xml_text( home_url( '/' ) ) . '</link>' . "\n";
		$xml .= '<description>' . self::xml_text( __( 'DocsStation WordPress XML export', 'docsstation' ) ) . '</description>' . "\n";
		$xml .= '<pubDate>' . self::xml_text( gmdate( 'D, d M Y H:i:s +0000' ) ) . '</pubDate>' . "\n";
		$xml .= '<language>' . self::xml_text( get_locale() ) . '</language>' . "\n";
		$xml .= '<wp:wxr_version>1.2</wp:wxr_version>' . "\n";

		$terms = get_terms(
			array(
				'taxonomy'   => 'docsstation_category',
				'hide_empty' => false,
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$parent       = $term->parent ? get_term( $term->parent, 'docsstation_category' ) : null;
				$parent_slug  = $parent && ! is_wp_error( $parent ) ? $parent->slug : '';
				$xml .= '<wp:category>' . "\n";
				$xml .= '<wp:term_id>' . (int) $term->term_id . '</wp:term_id>' . "\n";
				$xml .= '<wp:category_nicename>' . self::xml_text( $term->slug ) . '</wp:category_nicename>' . "\n";
				$xml .= '<wp:cat_name>' . self::xml_text( $term->name ) . '</wp:cat_name>' . "\n";
				$xml .= '<wp:category_parent>' . self::xml_text( $parent_slug ) . '</wp:category_parent>' . "\n";
				$xml .= '</wp:category>' . "\n";
			}
		}

		foreach ( $documents as $document ) {
			$post_date_gmt = get_gmt_from_date( $document->post_date );
			$post_date_gmt = $post_date_gmt ? $post_date_gmt : '1970-01-01 00:00:00';
			$author        = get_userdata( $document->post_author );
			$xml .= '<item>' . "\n";
			$xml .= '<title>' . self::xml_text( $document->post_title ) . '</title>' . "\n";
			$xml .= '<pubDate>' . self::xml_text( mysql2date( 'D, d M Y H:i:s +0000', $document->post_date_gmt, false ) ) . '</pubDate>' . "\n";
			$xml .= '<dc:creator>' . self::xml_cdata( $author ? $author->user_login : '' ) . '</dc:creator>' . "\n";
			$xml .= '<guid isPermaLink="false">' . self::xml_text( get_permalink( $document->ID ) ) . '</guid>' . "\n";
			$xml .= '<description/>' . "\n";
			$xml .= '<content:encoded>' . self::xml_cdata( $document->post_content ) . '</content:encoded>' . "\n";
			$xml .= '<excerpt:encoded>' . self::xml_cdata( $document->post_excerpt ) . '</excerpt:encoded>' . "\n";
			$xml .= '<wp:post_id>' . (int) $document->ID . '</wp:post_id>' . "\n";
			$xml .= '<wp:post_date>' . self::xml_text( $document->post_date ) . '</wp:post_date>' . "\n";
			$xml .= '<wp:post_date_gmt>' . self::xml_text( $post_date_gmt ) . '</wp:post_date_gmt>' . "\n";
			$xml .= '<wp:post_name>' . self::xml_text( $document->post_name ) . '</wp:post_name>' . "\n";
			$xml .= '<wp:status>' . self::xml_text( $document->post_status ) . '</wp:status>' . "\n";
			$xml .= '<wp:post_parent>0</wp:post_parent>' . "\n";
			$xml .= '<wp:menu_order>' . (int) $document->menu_order . '</wp:menu_order>' . "\n";
			$xml .= '<wp:post_type>docs</wp:post_type>' . "\n";
			$xml .= '<wp:post_password/>' . "\n";

			$terms = get_the_terms( $document->ID, 'docsstation_category' );
			if ( $terms && ! is_wp_error( $terms ) ) {
				foreach ( $terms as $term ) {
					$xml .= '<category domain="doc_category" nicename="' . self::xml_attribute( $term->slug ) . '">' . self::xml_text( $term->name ) . '</category>' . "\n";
				}
			}
			$xml .= '</item>' . "\n";
		}

		$xml .= '</channel>' . "\n";
		$xml .= '</rss>' . "\n";

		nocache_headers();
		header( 'Content-Type: application/xml; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=docsstation-export-' . gmdate( 'Y-m-d' ) . '.xml' );
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $xml is a generated valid XML export document.
		echo $xml;
		exit;
	}

	private static function xml_text( $value ) {
		return htmlspecialchars( wp_check_invalid_utf8( (string) $value, true ), ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	private static function xml_attribute( $value ) {
		return self::xml_text( $value );
	}

	private static function xml_cdata( $value ) {
		$value = wp_check_invalid_utf8( (string) $value, true );
		return '<![CDATA[' . str_replace( ']]>', ']]]]><![CDATA[>', $value ) . ']]>';
	}

	private static function export_terms( $taxonomy ) {
		$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false ) );
		$output = array();
		if ( is_wp_error( $terms ) ) {
			return $output;
		}
		foreach ( $terms as $term ) {
			$output[] = array(
				'name'             => $term->name,
				'slug'             => $term->slug,
				'parent'           => $term->parent,
				'hide_from_global' => get_term_meta( $term->term_id, '_docsstation_hide_from_global', true ),
				'isolated_sidebar' => get_term_meta( $term->term_id, '_docsstation_isolated_sidebar', true ),
			);
		}
		return $output;
	}

	private static function term_names( $post_id, $taxonomy ) {
		$terms = get_the_terms( $post_id, $taxonomy );
		return empty( $terms ) || is_wp_error( $terms ) ? array() : wp_list_pluck( $terms, 'name' );
	}

	private static function redirect_import_notice( $redirect, $args ) {
		$args['docsstation_notice_nonce'] = wp_create_nonce( 'docsstation_import_notice' );
		wp_safe_redirect( add_query_arg( $args, $redirect ) );
		exit;
	}

	public static function import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import DocsStation content.', 'docsstation' ) );
		}
		check_admin_referer( 'docsstation_import' );
		$redirect = admin_url( 'edit.php?post_type=docsstation_doc&page=docsstation-import-export' );
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Validated via is_uploaded_file and json_decode.
		$file = isset( $_FILES['docsstation_json'] ) ? $_FILES['docsstation_json'] : array();
		if ( empty( $file['tmp_name'] ) || ! isset( $file['error'], $file['size'], $file['name'] ) || UPLOAD_ERR_OK !== (int) $file['error'] || ! is_uploaded_file( $file['tmp_name'] ) ) {
			self::redirect_import_notice( $redirect, array( 'docsstation_error' => rawurlencode( __( 'Please upload a valid JSON file.', 'docsstation' ) ) ) );
		}
		if ( (int) $file['size'] > 10 * MB_IN_BYTES || 'json' !== strtolower( pathinfo( sanitize_file_name( $file['name'] ), PATHINFO_EXTENSION ) ) ) {
			self::redirect_import_notice( $redirect, array( 'docsstation_error' => rawurlencode( __( 'The JSON file must be smaller than 10 MB and use the .json extension.', 'docsstation' ) ) ) );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$json_content = file_get_contents( $file['tmp_name'] );
		$data         = is_string( $json_content ) && '' !== $json_content ? json_decode( $json_content, true ) : null;
		$taxonomies = is_array( $data ) && isset( $data['taxonomies'] ) && is_array( $data['taxonomies'] ) ? $data['taxonomies'] : array();
		$categories = isset( $taxonomies['docsstation_category'] ) && is_array( $taxonomies['docsstation_category'] ) ? $taxonomies['docsstation_category'] : array();
		if ( ! is_array( $data ) || 'docsstation' !== ( isset( $data['format'] ) ? $data['format'] : '' ) || ! is_array( $data['documents'] ?? null ) || count( $data['documents'] ) > 500 || count( $categories ) > 1000 ) {
			self::redirect_import_notice( $redirect, array( 'docsstation_error' => rawurlencode( __( 'The JSON file is not a valid DocsStation export.', 'docsstation' ) ) ) );
		}
		$term_maps = array();
		foreach ( array( 'docsstation_category' ) as $taxonomy ) {
			$term_list     = $categories;
			$term_maps[ $taxonomy ] = self::import_terms( $taxonomy, $term_list );
		}
		$imported = 0;
		foreach ( $data['documents'] as $document ) {
			if ( ! is_array( $document ) || ! isset( $document['title'] ) || ! is_scalar( $document['title'] ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) $document['title'] );
			if ( '' === $title ) {
				continue;
			}
			$slug = isset( $document['slug'] ) && is_scalar( $document['slug'] ) ? sanitize_title( (string) $document['slug'] ) : '';
			$existing = $slug ? get_page_by_path( $slug, OBJECT, 'docsstation_doc' ) : null;
			if ( $existing ) {
				continue;
			}
			$post_id = wp_insert_post(
				array(
					'post_type'    => 'docsstation_doc',
					'post_title'   => $title,
					'post_name'    => $slug ? $slug : sanitize_title( $title ),
					'post_content' => wp_kses_post( isset( $document['content'] ) && is_scalar( $document['content'] ) ? (string) $document['content'] : '' ),
					'post_excerpt' => sanitize_textarea_field( isset( $document['excerpt'] ) && is_scalar( $document['excerpt'] ) ? (string) $document['excerpt'] : '' ),
					'post_status'  => isset( $document['status'] ) && is_string( $document['status'] ) && in_array( $document['status'], array( 'publish', 'draft', 'private', 'future' ), true ) ? $document['status'] : 'draft',
					'menu_order'   => absint( isset( $document['menu_order'] ) ? $document['menu_order'] : 0 ),
				),
				true
			);
			if ( is_wp_error( $post_id ) ) {
				continue;
			}
			foreach ( array( 'docsstation_category' ) as $taxonomy ) {
				$term_key = 'categories';
				$names    = isset( $document[ $term_key ] ) && is_array( $document[ $term_key ] ) ? $document[ $term_key ] : array();
				$term_ids = array();
				foreach ( (array) $names as $name ) {
					if ( ! is_scalar( $name ) ) {
						continue;
					}
					$name = sanitize_text_field( (string) $name );
					if ( isset( $term_maps[ $taxonomy ][ $name ] ) ) {
						$term_ids[] = $term_maps[ $taxonomy ][ $name ];
					}
				}
				wp_set_post_terms( $post_id, $term_ids, $taxonomy );
			}
			$imported++;
		}
		self::redirect_import_notice( $redirect, array( 'docsstation_imported' => $imported ) );
	}

	private static function import_terms( $taxonomy, $terms ) {
		$map = array();
		foreach ( (array) $terms as $term ) {
			if ( ! is_array( $term ) || ! isset( $term['name'] ) || ! is_scalar( $term['name'] ) ) {
				continue;
			}
			$name = sanitize_text_field( $term['name'] );
			$slug = sanitize_title( isset( $term['slug'] ) && is_scalar( $term['slug'] ) ? (string) $term['slug'] : $name );
			if ( '' === $name ) {
				continue;
			}
			$existing = get_term_by( 'slug', $slug, $taxonomy );
			if ( $existing ) {
				$map[ $name ] = $existing->term_id;
				continue;
			}
			$created = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
			if ( ! is_wp_error( $created ) ) {
				$map[ $name ] = $created['term_id'];
				if ( ! empty( $term['hide_from_global'] ) ) {
					update_term_meta( $created['term_id'], '_docsstation_hide_from_global', '1' );
				}
				if ( ! empty( $term['isolated_sidebar'] ) ) {
					update_term_meta( $created['term_id'], '_docsstation_isolated_sidebar', '1' );
				}
			}
		}
		return $map;
	}

	public static function register_settings() {
		register_setting(
			'docsstation_settings',
			'docsstation_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => self::defaults(),
			)
		);

		add_settings_section(
			'docsstation_layout',
			__( 'Documentation layout', 'docsstation' ),
			'__return_false',
			'docsstation-settings'
		);

		add_settings_field(
			'show_toc',
			__( 'Table of contents', 'docsstation' ),
			array( __CLASS__, 'checkbox_field' ),
			'docsstation-settings',
			'docsstation_layout',
			array(
				'label_for' => 'show_toc',
				'text'      => __( 'Show the automatic table of contents on documents.', 'docsstation' ),
			)
		);

		add_settings_field(
			'show_audio_player',
			__( 'Listen to document', 'docsstation' ),
			array( __CLASS__, 'checkbox_field' ),
			'docsstation-settings',
			'docsstation_layout',
			array(
				'label_for' => 'show_audio_player',
				'text'      => __( 'Enable browser-native text-to-speech audio player on documents.', 'docsstation' ),
			)
		);
	}

	public static function defaults() {
		return array(
			'show_toc'          => 1,
			'show_audio_player' => 1,
		);
	}

	public static function sanitize_settings( $settings ) {
		$settings = is_array( $settings ) ? $settings : array();

		return array(
			'show_toc'          => empty( $settings['show_toc'] ) ? 0 : 1,
			'show_audio_player' => empty( $settings['show_audio_player'] ) ? 0 : 1,
		);
	}

	public static function checkbox_field( $args ) {
		$options = wp_parse_args( get_option( 'docsstation_settings', self::defaults() ), self::defaults() );
		printf(
			'<label><input type="checkbox" id="%1$s" name="docsstation_settings[%1$s]" value="1" %2$s /> %3$s</label>',
			esc_attr( $args['label_for'] ),
			checked( 1, (int) $options[ $args['label_for'] ], false ),
			esc_html( $args['text'] )
		);
	}

	public static function settings_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'DocsStation Settings', 'docsstation' ); ?></h1>
			<p><?php esc_html_e( 'Phase 1 settings control the core documentation reading experience.', 'docsstation' ); ?></p>
			<form method="post" action="options.php">
				<?php
				settings_fields( 'docsstation_settings' );
				do_settings_sections( 'docsstation-settings' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}

	public static function columns( $columns ) {
		$columns['docsstation_category'] = __( 'Category', 'docsstation' );
		return $columns;
	}

	public static function column_content( $column, $post_id ) {
		if ( ! in_array( $column, array( 'docsstation_category' ), true ) ) {
			return;
		}

		$terms = get_the_terms( $post_id, $column );
		if ( empty( $terms ) || is_wp_error( $terms ) ) {
			echo '&mdash;';
			return;
		}

		echo esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
	}
}
