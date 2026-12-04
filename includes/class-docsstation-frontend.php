<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Frontend {
	public static function register_hooks() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_filter( 'template_include', array( __CLASS__, 'template_include' ) );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'pre_get_posts', array( __CLASS__, 'search_query' ) );
		add_filter( 'posts_join', array( __CLASS__, 'search_join' ), 10, 2 );
		add_filter( 'posts_search', array( __CLASS__, 'search_terms' ), 10, 2 );
		add_filter( 'posts_groupby', array( __CLASS__, 'search_groupby' ), 10, 2 );
	}

	public static function register_rest_routes() {
		register_rest_route(
			'docsstation/v1',
			'/search',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( __CLASS__, 'search_suggestions' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'term' => array(
						'type'              => 'string',
						'maxLength'         => 100,
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $term ) {
							return is_string( $term ) && strlen( trim( $term ) ) >= 2 && strlen( $term ) <= 100;
						},
					),
				),
			)
		);
	}

	public static function search_suggestions( WP_REST_Request $request ) {
		$term       = sanitize_text_field( $request->get_param( 'term' ) );
		$hidden_ids = self::get_hidden_category_ids();

		$query_args = array(
			'post_type'              => 'docsstation_doc',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => 6,
			's'                      => $term,
			'no_found_rows'          => true,
			'ignore_sticky_posts'    => true,
			'update_post_meta_cache' => false,
		);

		if ( ! empty( $hidden_ids ) ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Excludes hidden categories from global search results.
			$query_args['tax_query'] = array(
				array(
					'taxonomy'         => 'docsstation_category',
					'field'            => 'term_id',
					'terms'            => $hidden_ids,
					'include_children' => true,
					'operator'         => 'NOT IN',
				),
			);
		}

		$query = new WP_Query( $query_args );
		$posts = $query->posts;

		$term_args = array(
			'taxonomy'   => 'docsstation_category',
			'search'     => $term,
			'hide_empty' => true,
			'number'     => 3,
		);
		if ( ! empty( $hidden_ids ) ) {
			$term_args['exclude'] = $hidden_ids;
		}
		$terms = get_terms( $term_args );

		if ( ! is_wp_error( $terms ) && $terms ) {
			$term_ids = wp_list_pluck( $terms, 'term_id' );
			if ( ! empty( $hidden_ids ) ) {
				$term_ids = array_diff( $term_ids, $hidden_ids );
			}
			if ( ! empty( $term_ids ) ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Queries documents belonging to matched categories.
				$category_posts = get_posts(
					array(
						'post_type'              => 'docsstation_doc',
						'post_status'            => 'publish',
						'has_password'           => false,
						'posts_per_page'         => 6,
						'no_found_rows'          => true,
						'update_post_meta_cache' => false,
						'tax_query'              => array(
							array(
								'taxonomy' => 'docsstation_category',
								'field'    => 'term_id',
								'terms'    => $term_ids,
							),
						),
					)
				);
				$posts = array_merge( $posts, $category_posts );
			}
		}

		$results = array();
		$seen    = array();
		foreach ( $posts as $post ) {
			if ( isset( $seen[ $post->ID ] ) || count( $results ) >= 6 ) {
				continue;
			}
			$seen[ $post->ID ] = true;
			$terms = get_the_terms( $post->ID, 'docsstation_category' );
			$results[] = array(
				'title'    => get_the_title( $post ),
				'url'      => esc_url_raw( get_permalink( $post ) ),
				'excerpt'  => wp_trim_words( wp_strip_all_tags( $post->post_excerpt ? $post->post_excerpt : $post->post_content ), 14 ),
				'category' => ! empty( $terms ) && ! is_wp_error( $terms ) ? $terms[0]->name : '',
			);
		}

		return rest_ensure_response( $results );
	}

	public static function get_hidden_category_ids() {
		static $cached_hidden = null;
		if ( null !== $cached_hidden ) {
			return $cached_hidden;
		}

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Necessary to retrieve category IDs flagged as hidden from global navigation.
		$terms = get_terms(
			array(
				'taxonomy'   => 'docsstation_category',
				'hide_empty' => false,
				'fields'     => 'ids',
				'meta_query' => array(
					array(
						'key'   => '_docsstation_hide_from_global',
						'value' => '1',
					),
				),
			)
		);

		if ( is_wp_error( $terms ) || empty( $terms ) ) {
			$cached_hidden = array();
			return $cached_hidden;
		}

		$all_hidden = (array) $terms;
		foreach ( $terms as $term_id ) {
			$children = get_term_children( (int) $term_id, 'docsstation_category' );
			if ( ! is_wp_error( $children ) && ! empty( $children ) ) {
				$all_hidden = array_merge( $all_hidden, $children );
			}
		}

		$cached_hidden = array_unique( array_map( 'absint', $all_hidden ) );
		return $cached_hidden;
	}

	public static function is_category_isolated( $term_id ) {
		$term = get_term( $term_id, 'docsstation_category' );
		$isolated_root = false;
		while ( $term && ! is_wp_error( $term ) ) {
			if ( '1' === get_term_meta( $term->term_id, '_docsstation_isolated_sidebar', true ) ) {
				$isolated_root = $term;
			}
			if ( ! $term->parent ) {
				break;
			}
			$term = get_term( $term->parent, 'docsstation_category' );
		}

		return $isolated_root;
	}

	public static function get_current_isolated_term( $post_id = 0 ) {
		$post_id = $post_id ? $post_id : get_the_ID();
		if ( ! $post_id ) {
			return false;
		}

		$terms = get_the_terms( $post_id, 'docsstation_category' );
		if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				$isolated = self::is_category_isolated( $term->term_id );
				if ( $isolated ) {
					return $isolated;
				}
			}
		}

		return false;
	}

	public static function get_active_isolated_term() {
		if ( is_singular( 'docsstation_doc' ) ) {
			return self::get_current_isolated_term();
		}

		if ( is_tax( 'docsstation_category' ) ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				return self::is_category_isolated( $term->term_id );
			}
		}

		return false;
	}

	public static function is_docs_query() {
		return is_singular( 'docsstation_doc' ) || is_post_type_archive( 'docsstation_doc' ) || is_tax( 'docsstation_category' ) || self::is_docs_search();
	}

	public static function body_class( $classes ) {
		if ( self::is_docs_query() ) {
			$classes[] = 'docsstation-page';
			if ( self::get_active_isolated_term() ) {
				$classes[] = 'docsstation-has-isolated-sidebar';
			}
		}

		return $classes;
	}

	public static function query_vars( $vars ) {
		$vars[] = 'docsstation_category';
		$vars[] = 'docsstation_search';
		return $vars;
	}

	public static function enqueue_assets() {
		if ( ! self::is_docs_query() ) {
			return;
		}

		wp_enqueue_style( 'docsstation', DOCSSTATION_URL . 'assets/css/docsstation.css', array(), DOCSSTATION_VERSION );
		wp_enqueue_style( 'docsstation-learning-blocks', DOCSSTATION_URL . 'assets/css/learning-blocks.css', array( 'docsstation' ), DOCSSTATION_VERSION );
		wp_enqueue_script( 'docsstation', DOCSSTATION_URL . 'assets/js/docsstation.js', array(), DOCSSTATION_VERSION, true );
		wp_localize_script(
			'docsstation',
			'DocsStationLearning',
			array(
				'restUrl' => esc_url_raw( rest_url( 'docsstation/v1/' ) ),
				'nonce'   => wp_create_nonce( 'wp_rest' ),
				'loginUrl' => wp_login_url(),
			)
		);
	}

	public static function template_include( $template ) {
		if ( is_singular( 'docsstation_doc' ) ) {
			return DOCSSTATION_DIR . 'templates/single-docsstation_doc.php';
		}

		if ( is_post_type_archive( 'docsstation_doc' ) || is_tax( 'docsstation_category' ) || self::is_docs_search() ) {
			return DOCSSTATION_DIR . 'templates/archive-docsstation_doc.php';
		}

		return $template;
	}

	public static function search_query( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}

		if ( $query->is_search() && '1' === (string) $query->get( 'docsstation_search' ) ) {
			$hidden_ids = self::get_hidden_category_ids();
			$search     = sanitize_text_field( (string) $query->get( 's' ) );
			if ( strlen( $search ) > 400 ) {
				$search = wp_check_invalid_utf8( substr( $search, 0, 400 ), true );
			}
			$query->set( 's', $search );
			$query->set( 'post_type', 'docsstation_doc' );
			$query->set( 'has_password', false );
			$tax_query = (array) $query->get( 'tax_query' );
			$value     = $query->get( 'docsstation_category' );
			if ( $value ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Filter search by requested category slug.
				$tax_query[] = array(
					'taxonomy' => 'docsstation_category',
					'field'    => 'slug',
					'terms'    => sanitize_title( $value ),
				);
			} elseif ( ! empty( $hidden_ids ) ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Exclude hidden categories from main search query.
				$tax_query[] = array(
					'taxonomy'         => 'docsstation_category',
					'field'            => 'term_id',
					'terms'            => $hidden_ids,
					'include_children' => true,
					'operator'         => 'NOT IN',
				);
			}
			if ( ! empty( $tax_query ) ) {
				$tax_query['relation'] = 'AND';
				$query->set( 'tax_query', $tax_query );
			}
		} elseif ( $query->is_post_type_archive( 'docsstation_doc' ) || $query->is_tax( 'docsstation_category' ) ) {
			$query->set( 'has_password', false );
			if ( ! $query->is_post_type_archive( 'docsstation_doc' ) ) {
				return;
			}
			$hidden_ids = self::get_hidden_category_ids();
			$value = $query->get( 'docsstation_category' );
			if ( ! $value && ! empty( $hidden_ids ) ) {
				$tax_query   = (array) $query->get( 'tax_query' );
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Exclude hidden categories from archive main query.
				$tax_query[] = array(
					'taxonomy'         => 'docsstation_category',
					'field'            => 'term_id',
					'terms'            => $hidden_ids,
					'include_children' => true,
					'operator'         => 'NOT IN',
				);
				$tax_query['relation'] = 'AND';
				$query->set( 'tax_query', $tax_query );
			}
		}
	}

	private static function is_docs_search( $query = null ) {
		if ( is_admin() || ( $query && ! $query->is_main_query() ) ) {
			return false;

		}

		$search_query = $query ? $query : ( isset( $GLOBALS['wp_query'] ) ? $GLOBALS['wp_query'] : null );
		return $search_query instanceof WP_Query && $search_query->is_search() && '1' === (string) $search_query->get( 'docsstation_search' );
	}

	public static function search_join( $join, $query ) {
		global $wpdb;

		if ( ! self::is_docs_search( $query ) || false !== strpos( $join, 'docsstation_search_terms' ) ) {
			return $join;
		}

		$join .= " LEFT JOIN {$wpdb->term_relationships} AS docsstation_search_relationships ON {$wpdb->posts}.ID = docsstation_search_relationships.object_id";
		$join .= " LEFT JOIN {$wpdb->term_taxonomy} AS docsstation_search_taxonomy ON docsstation_search_relationships.term_taxonomy_id = docsstation_search_taxonomy.term_taxonomy_id";
		$join .= " LEFT JOIN {$wpdb->terms} AS docsstation_search_terms ON docsstation_search_taxonomy.term_id = docsstation_search_terms.term_id";

		return $join;
	}

	public static function search_terms( $search, $query ) {
		global $wpdb;

		if ( ! self::is_docs_search( $query ) || '' === trim( (string) get_search_query() ) ) {
			return $search;
		}

		$term = '%' . $wpdb->esc_like( (string) get_search_query() ) . '%';
		$taxonomy_search = $wpdb->prepare(
			" OR (docsstation_search_taxonomy.taxonomy = 'docsstation_category' AND docsstation_search_terms.name LIKE %s)",
			$term
		);

		$search = ltrim( $search );
		if ( 0 === strpos( $search, 'AND ' ) ) {
			$search = substr( $search, 4 );
		}

		return ' AND (' . $search . $taxonomy_search . ')';
	}

	public static function search_groupby( $groupby, $query ) {
		global $wpdb;

		if ( ! self::is_docs_search( $query ) ) {
			return $groupby;
		}

		return $wpdb->posts . '.ID';
	}

	public static function topbar( $isolated_term = null ) {
		if ( null === $isolated_term ) {
			$isolated_term = self::get_active_isolated_term();
		}
		$archive_url   = get_post_type_archive_link( 'docsstation_doc' );
		$is_archive    = is_post_type_archive( 'docsstation_doc' ) && ! is_search();
		$is_single_doc = is_singular( 'docsstation_doc' );
		?>
		<header class="docsstation-topbar">
			<div class="docsstation-topbar-inner">
				<a class="docsstation-brand" href="<?php echo esc_url( $archive_url ); ?>">
					<span class="docsstation-brand-mark" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/><path d="M8 7h8"/><path d="M8 11h6"/></svg>
					</span>
					<span class="docsstation-brand-text"><?php esc_html_e( 'DocsStation', 'docsstation' ); ?></span>
				</a>
				<form class="docsstation-topbar-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
					<input type="hidden" name="docsstation_search" value="1">
					<label class="screen-reader-text" for="docsstation-topbar-search"><?php esc_html_e( 'Search documentation', 'docsstation' ); ?></label>
					<span class="docsstation-search-icon" aria-hidden="true">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
					</span>
					<input id="docsstation-topbar-search" type="search" name="s" maxlength="100" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search documentation…', 'docsstation' ); ?>">
					<?php if ( $isolated_term ) : ?>
						<input type="hidden" name="docsstation_category" value="<?php echo esc_attr( $isolated_term->slug ); ?>">
					<?php endif; ?>
					<kbd aria-hidden="true">Ctrl K</kbd>
				</form>
				<div class="docsstation-topbar-actions">
					<?php if ( $is_single_doc ) : ?>
						<div class="docsstation-font-controls" role="group" aria-label="<?php esc_attr_e( 'Text size', 'docsstation' ); ?>">
							<button class="docsstation-topbar-icon-btn" type="button" data-reading-action="decrease-font" title="<?php esc_attr_e( 'Decrease text size', 'docsstation' ); ?>" aria-label="<?php esc_attr_e( 'Decrease text size', 'docsstation' ); ?>">A-</button>
							<button class="docsstation-topbar-icon-btn" type="button" data-reading-action="increase-font" title="<?php esc_attr_e( 'Increase text size', 'docsstation' ); ?>" aria-label="<?php esc_attr_e( 'Increase text size', 'docsstation' ); ?>">A+</button>
						</div>
					<?php endif; ?>
					<a class="docsstation-topbar-link<?php echo esc_attr( $is_archive ? ' is-active' : '' ); ?>" href="<?php echo esc_url( $archive_url ); ?>">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
						<span><?php esc_html_e( 'All docs', 'docsstation' ); ?></span>
					</a>
				</div>
			</div>
		</header>
		<?php
	}

	public static function breadcrumbs() {
		$items = array(
			array(
				'label' => __( 'DocsStation', 'docsstation' ),
				'url'   => get_post_type_archive_link( 'docsstation_doc' ),
				'home'  => true,
			),
		);

		if ( is_singular( 'docsstation_doc' ) ) {
			$category = get_the_terms( get_the_ID(), 'docsstation_category' );
			if ( ! empty( $category ) && ! is_wp_error( $category ) ) {
				$primary_cat = $category[0];
				$ancestors   = array_reverse( get_ancestors( $primary_cat->term_id, 'docsstation_category' ) );
				foreach ( $ancestors as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, 'docsstation_category' );
					if ( $ancestor && ! is_wp_error( $ancestor ) ) {
						$ancestor_link = get_term_link( $ancestor );
						$items[]       = array( 'label' => $ancestor->name, 'url' => is_wp_error( $ancestor_link ) ? '' : $ancestor_link );
					}
				}
				$primary_link = get_term_link( $primary_cat );
				$items[]      = array( 'label' => $primary_cat->name, 'url' => is_wp_error( $primary_link ) ? '' : $primary_link );
			}
			$items[] = array( 'label' => get_the_title(), 'url' => '' );
		} elseif ( is_tax( 'docsstation_category' ) ) {
			$current_term = get_queried_object();
			if ( $current_term && ! is_wp_error( $current_term ) ) {
				$ancestors = array_reverse( get_ancestors( $current_term->term_id, 'docsstation_category' ) );
				foreach ( $ancestors as $ancestor_id ) {
					$ancestor = get_term( $ancestor_id, 'docsstation_category' );
					if ( $ancestor && ! is_wp_error( $ancestor ) ) {
						$ancestor_link = get_term_link( $ancestor );
						$items[]       = array( 'label' => $ancestor->name, 'url' => is_wp_error( $ancestor_link ) ? '' : $ancestor_link );
					}
				}
			}
			$items[] = array( 'label' => single_term_title( '', false ), 'url' => '' );
		} elseif ( is_search() && get_search_query() ) {
			$items[] = array(
				'label' => sprintf(
					/* translators: %s: search query */
					__( 'Search: %s', 'docsstation' ),
					get_search_query()
				),
				'url'   => '',
			);
		}

		echo '<nav class="docsstation-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumbs', 'docsstation' ) . '">';
		foreach ( $items as $index => $item ) {
			if ( $index > 0 ) {
				echo '<span class="docsstation-breadcrumb-sep" aria-hidden="true"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg></span>';
			}
			if ( ! empty( $item['url'] ) ) {
				echo '<a href="' . esc_url( $item['url'] ) . '">';
				if ( ! empty( $item['home'] ) ) {
					echo '<svg class="docsstation-breadcrumb-home" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>';
				}
				echo '<span>' . esc_html( $item['label'] ) . '</span></a>';
			} else {
				echo '<span class="docsstation-breadcrumb-current" aria-current="page">' . esc_html( $item['label'] ) . '</span>';
			}
		}
		echo '</nav>';
	}

	public static function reading_time( $post_id = 0 ) {
		$target_id = $post_id ? (int) $post_id : (int) get_the_ID();
		$content   = $target_id ? (string) get_post_field( 'post_content', $target_id ) : '';
		$words     = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
		return max( 1, (int) ceil( $words / 200 ) );
	}

	public static function category_navigation( $parent = 0 ) {
		$active_isolated = self::get_active_isolated_term();

		if ( 0 === $parent && $active_isolated ) {
			$categories = array( $active_isolated );
		} else {
			$args = array(
				'taxonomy'   => 'docsstation_category',
				'hide_empty' => true,
				'parent'     => $parent,
				'orderby'    => 'name',
				'order'      => 'ASC',
			);

			if ( 0 === $parent ) {
				$hidden_ids = self::get_hidden_category_ids();
				if ( ! empty( $hidden_ids ) ) {
					$args['exclude'] = $hidden_ids;
				}
			}

			$categories = get_terms( $args );
		}

		if ( is_wp_error( $categories ) || ! $categories ) {
			if ( 0 === $parent ) {
				echo '<p class="docsstation-nav-empty">' . esc_html__( 'No categories yet.', 'docsstation' ) . '</p>';
			}
			return;
		}

		echo '<ul class="docsstation-category-tree">';
		foreach ( $categories as $category ) {
			$is_active   = is_tax( 'docsstation_category', $category->slug );
			$is_expanded = $is_active || ( is_singular( 'docsstation_doc' ) && has_term( $category->term_id, 'docsstation_category', get_the_ID() ) ) || ( $active_isolated && (int) $active_isolated->term_id === (int) $category->term_id );
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Queries documents belonging to category.
			$documents   = get_posts(
				array(
					'post_type'              => 'docsstation_doc',
					'post_status'            => 'publish',
					'has_password'           => false,
					'posts_per_page'         => -1,
					'orderby'                => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
					'order'                  => 'ASC',
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'tax_query'              => array(
						array(
							'taxonomy'         => 'docsstation_category',
							'field'            => 'term_id',
							'terms'            => $category->term_id,
							'include_children' => false,
						),
					),
				)
			);
			?>
			<?php
			$category_link = get_term_link( $category );
			$category_href = is_wp_error( $category_link ) ? '' : $category_link;
			?>
			<li class="docsstation-category-item<?php echo esc_attr( $is_active ? ' is-active' : '' ); ?><?php echo esc_attr( $is_expanded ? ' is-expanded' : '' ); ?>">
				<a class="docsstation-category-link" href="<?php echo esc_url( $category_href ); ?>"<?php echo $documents ? ' data-category-toggle aria-expanded="' . esc_attr( $is_expanded ? 'true' : 'false' ) . '"' : ''; ?>>
					<span class="docsstation-category-marker" aria-hidden="true"></span>
					<strong><?php echo esc_html( $category->name ); ?></strong>
					<span class="docsstation-category-count"><?php echo esc_html( count( $documents ) ); ?></span>
					<?php if ( $documents ) : ?>
						<span class="docsstation-category-chevron" aria-hidden="true">
							<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
						</span>
					<?php endif; ?>
				</a>
				<?php if ( $documents ) : ?>
					<ul class="docsstation-document-tree"<?php echo $is_expanded ? '' : ' hidden'; ?>>
						<?php foreach ( $documents as $document ) : ?>
							<li class="<?php echo esc_attr( is_singular( 'docsstation_doc' ) && (int) get_queried_object_id() === (int) $document->ID ? 'is-current' : '' ); ?>">
								<a href="<?php echo esc_url( (string) get_permalink( $document ) ); ?>"><?php echo esc_html( get_the_title( $document ) ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php self::category_navigation( $category->term_id ); ?>
			</li>
			<?php
		}
		echo '</ul>';
	}

	public static function navigation( $current_id = 0 ) {
		$current_id = $current_id ? $current_id : get_the_ID();
		$args       = array(
			'post_type'              => 'docsstation_doc',
			'post_status'            => 'publish',
			'has_password'           => false,
			'posts_per_page'         => -1,
			'orderby'                => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
			'order'                  => 'ASC',
			'fields'                 => 'ids',
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		);

		$isolated_term = self::get_current_isolated_term( $current_id );
		if ( $isolated_term ) {
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required to scope previous/next navigation to isolated category.
			$args['tax_query'] = array(
				array(
					'taxonomy'         => 'docsstation_category',
					'field'            => 'term_id',
					'terms'            => $isolated_term->term_id,
					'include_children' => true,
				),
			);
		} else {
			$hidden_ids = self::get_hidden_category_ids();
			if ( ! empty( $hidden_ids ) ) {
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- Required to exclude hidden categories from global previous/next navigation.
				$args['tax_query'] = array(
					array(
						'taxonomy'         => 'docsstation_category',
						'field'            => 'term_id',
						'terms'            => $hidden_ids,
						'include_children' => true,
						'operator'         => 'NOT IN',
					),
				);
			}
		}

		$documents = get_posts( $args );
		$position  = array_search( $current_id, $documents, true );
		$links     = array( 'previous' => 0, 'next' => 0 );

		if ( false !== $position ) {
			$links['previous'] = $position > 0 ? $documents[ $position - 1 ] : 0;
			$links['next']     = isset( $documents[ $position + 1 ] ) ? $documents[ $position + 1 ] : 0;
		}

		return $links;
	}
}
