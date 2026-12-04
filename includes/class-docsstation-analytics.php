<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Analytics {
	const VIEWS_META       = '_docsstation_view_count';
	const LAST_VIEWED_META = '_docsstation_last_viewed';
	const SEARCH_OPTION    = 'docsstation_search_terms';
	const LINKS_OPTION     = 'docsstation_link_check';

	public static function register_hooks() {
		add_action( 'wp', array( __CLASS__, 'record_view' ) );
		add_action( 'template_redirect', array( __CLASS__, 'record_search' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_docsstation_run_link_check', array( __CLASS__, 'run_link_check' ) );
		add_action( 'admin_post_docsstation_delete_feedback', array( __CLASS__, 'delete_feedback' ) );
	}

	public static function record_search() {
		if ( is_admin() || ! is_search() || ! DocsStation_Frontend::is_docs_query() || '' === trim( (string) get_search_query() ) ) {
			return;
		}

		$term   = strtolower( sanitize_text_field( get_search_query() ) );
		$terms  = get_option( self::SEARCH_OPTION, array() );
		$terms  = is_array( $terms ) ? $terms : array();
		$terms[ $term ] = isset( $terms[ $term ] ) ? (int) $terms[ $term ] + 1 : 1;
		arsort( $terms, SORT_NUMERIC );
		update_option( self::SEARCH_OPTION, array_slice( $terms, 0, 100, true ), false );
	}

	public static function run_link_check() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'docsstation_run_link_check' ) ) {
			wp_die( esc_html__( 'You are not allowed to run a link check.', 'docsstation' ) );
		}

		$documents = get_posts(
			array(
				'post_type'      => 'docsstation_doc',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
			)
		);
		$broken = array();
		foreach ( $documents as $document ) {
			preg_match_all( '/<a[^>]+href=["\']([^"\']+)["\']/i', $document->post_content, $matches );
			foreach ( array_unique( $matches[1] ) as $url ) {
				$url = trim( html_entity_decode( $url ) );
				if ( 0 === strpos( $url, '#' ) || 0 === strpos( $url, 'mailto:' ) || 0 === strpos( $url, 'tel:' ) ) {
					continue;
				}
				$target = url_to_postid( $url );
				if ( $target && 'publish' === get_post_status( $target ) ) {
					continue;
				}
				if ( 0 === strpos( $url, home_url( '/' ) ) ) {
					$broken[] = array( 'document' => $document->ID, 'url' => $url );
				}
			}
		}
		update_option( self::LINKS_OPTION, array( 'checked' => current_time( 'mysql' ), 'broken' => $broken ), false );
		wp_safe_redirect( add_query_arg( array( 'page' => 'docsstation-analytics', 'link_check' => 'done' ), admin_url( 'edit.php?post_type=docsstation_doc' ) ) );
		exit;
	}

	public static function delete_feedback() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'docsstation_delete_feedback' ) ) {
			wp_die( esc_html__( 'You are not allowed to delete feedback.', 'docsstation' ) );
		}

		$user_id     = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		$document_id = isset( $_POST['document_id'] ) ? absint( $_POST['document_id'] ) : 0;
		if ( $user_id && $document_id ) {
			DocsStation_Feedback::delete_feedback_entry( $user_id, $document_id );
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=docsstation_doc&page=docsstation-analytics' ) );
		exit;
	}

	public static function record_view() {
		if ( ! is_singular( 'docsstation_doc' ) || ! is_main_query() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( ! $post_id ) {
			return;
		}
		$count   = (int) get_post_meta( $post_id, self::VIEWS_META, true );
		update_post_meta( $post_id, self::VIEWS_META, $count + 1 );
		update_post_meta( $post_id, self::LAST_VIEWED_META, current_time( 'mysql' ) );
	}

	public static function admin_menu() {
		add_submenu_page(
			'edit.php?post_type=docsstation_doc',
			__( 'DocsStation Analytics', 'docsstation' ),
			__( 'Analytics', 'docsstation' ),
			'manage_options',
			'docsstation-analytics',
			array( __CLASS__, 'analytics_page' )
		);
	}

	public static function analytics_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Necessary to fetch top viewed documents for analytics reporting.
		$documents = get_posts(
			array(
				'post_type'              => 'docsstation_doc',
				'post_status'            => 'publish',
				'posts_per_page'         => 20,
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => self::VIEWS_META,
				'orderby'                => 'meta_value_num',
				'order'                  => 'DESC',
			)
		);
		$total_views = 0;
		foreach ( $documents as $document ) {
			$total_views += (int) get_post_meta( $document->ID, self::VIEWS_META, true );
		}
		$search_terms    = get_option( self::SEARCH_OPTION, array() );
		$search_terms    = is_array( $search_terms ) ? $search_terms : array();
		$link_check      = get_option( self::LINKS_OPTION, array() );
		$post_counts     = wp_count_posts( 'docsstation_doc' );
		$published_count = isset( $post_counts->publish ) ? (int) $post_counts->publish : 0;
		$total_searches  = array_sum( array_map( 'intval', $search_terms ) );
		$feedback_total  = 0;
		foreach ( $documents as $document ) {
			$counts = get_post_meta( $document->ID, DocsStation_Feedback::COUNTS_META_KEY, true );
			if ( is_array( $counts ) ) {
				$feedback_total += array_sum( array_map( 'intval', $counts ) );
			}
		}
		$max_views    = $documents ? max( 1, (int) get_post_meta( $documents[0]->ID, self::VIEWS_META, true ) ) : 1;
		$max_searches = $search_terms ? max( 1, (int) max( $search_terms ) ) : 1;
		$feedback_rows = get_transient( 'docsstation_feedback_inbox_v2' );
		if ( false === $feedback_rows ) {
			$feedback_rows = array();
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fetching users who submitted document feedback.
			$feedback_user_ids = get_users(
				array(
					'meta_key' => DocsStation_Feedback::META_KEY,
					'fields'   => 'ID',
					'number'   => 100,
				)
			);
			foreach ( $feedback_user_ids as $user_id ) {
				$user_feedback = get_user_meta( $user_id, DocsStation_Feedback::META_KEY, true );
				if ( ! is_array( $user_feedback ) ) {
					continue;
				}
				foreach ( $user_feedback as $document_id => $entry ) {
					if ( ! empty( $entry['comment'] ) && get_post( $document_id ) ) {
						$feedback_rows[] = array(
							'user_id'  => (int) $user_id,
							'document' => (int) $document_id,
							'rating'   => isset( $entry['rating'] ) ? $entry['rating'] : '',
							'comment'  => $entry['comment'],
							'updated'  => isset( $entry['updated'] ) ? $entry['updated'] : '',
						);
					}
				}
			}
			set_transient( 'docsstation_feedback_inbox_v2', $feedback_rows, 5 * MINUTE_IN_SECONDS );
		}
		usort( $feedback_rows, function ( $left, $right ) {
			return strcmp( $right['updated'], $left['updated'] );
		} );
		?>


		<div class="wrap ds-an">
			<h1 class="ds-an-title">
				<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="18" y="2" width="4" height="20"/><rect x="10" y="8" width="4" height="14"/><rect x="2" y="13" width="4" height="9"/></svg>
				<?php esc_html_e( 'DocsStation Analytics', 'docsstation' ); ?>
			</h1>
			<p class="ds-an-sub"><?php esc_html_e( 'An overview of how readers use your documentation. No IP addresses are stored.', 'docsstation' ); ?></p>

			<!-- Stat cards -->
			<div class="ds-an-cards">
				<div class="ds-an-card">
					<div class="ds-an-card-icon ds-ic-blue"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></div>
					<div class="ds-an-card-body">
						<div class="ds-an-card-num"><?php echo esc_html( number_format_i18n( $total_views ) ); ?></div>
						<div class="ds-an-card-lbl"><?php esc_html_e( 'Total Views', 'docsstation' ); ?></div>
					</div>
				</div>
				<div class="ds-an-card">
					<div class="ds-an-card-icon ds-ic-green"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></div>
					<div class="ds-an-card-body">
						<div class="ds-an-card-num"><?php echo esc_html( number_format_i18n( $published_count ) ); ?></div>
						<div class="ds-an-card-lbl"><?php esc_html_e( 'Published Docs', 'docsstation' ); ?></div>
					</div>
				</div>
				<div class="ds-an-card">
					<div class="ds-an-card-icon ds-ic-purple"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg></div>
					<div class="ds-an-card-body">
						<div class="ds-an-card-num"><?php echo esc_html( number_format_i18n( $total_searches ) ); ?></div>
						<div class="ds-an-card-lbl"><?php esc_html_e( 'Searches', 'docsstation' ); ?></div>
					</div>
				</div>
				<div class="ds-an-card">
					<div class="ds-an-card-icon ds-ic-amber"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></div>
					<div class="ds-an-card-body">
						<div class="ds-an-card-num"><?php echo esc_html( number_format_i18n( $feedback_total ) ); ?></div>
						<div class="ds-an-card-lbl"><?php esc_html_e( 'Feedback Ratings', 'docsstation' ); ?></div>
					</div>
				</div>
			</div>

			<!-- Charts row -->
			<div class="ds-an-row2">
				<div class="ds-an-panel" style="margin-bottom:0">
					<div class="ds-an-panel-h">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>
						<?php esc_html_e( 'Most Viewed Documents', 'docsstation' ); ?>
						<span class="ds-an-cnt"><?php echo esc_html( min( 8, count( $documents ) ) ); ?></span>
					</div>
					<?php if ( $documents ) :
						foreach ( array_slice( $documents, 0, 8 ) as $document ) :
							$views = (int) get_post_meta( $document->ID, self::VIEWS_META, true );
							$pct   = min( 100, round( ( $views / $max_views ) * 100 ) );
					?>
					<div class="ds-an-bar-row">
						<span class="ds-an-bar-label" title="<?php echo esc_attr( get_the_title( $document ) ); ?>"><?php echo esc_html( get_the_title( $document ) ); ?></span>
						<div class="ds-an-bar-track"><div class="ds-an-bar-fill-blue" style="width:<?php echo esc_attr( $pct ); ?>%"></div></div>
						<span class="ds-an-bar-num"><?php echo esc_html( number_format_i18n( $views ) ); ?></span>
					</div>
					<?php endforeach; else : ?>
					<p class="ds-an-empty">📊 <?php esc_html_e( 'No views recorded yet.', 'docsstation' ); ?></p>
					<?php endif; ?>
				</div>
				<div class="ds-an-panel" style="margin-bottom:0">
					<div class="ds-an-panel-h">
						<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
						<?php esc_html_e( 'Top Search Terms', 'docsstation' ); ?>
						<span class="ds-an-cnt"><?php echo esc_html( count( $search_terms ) ); ?></span>
					</div>
					<?php if ( $search_terms ) :
						foreach ( array_slice( $search_terms, 0, 8, true ) as $term => $count ) :
							$pct = min( 100, round( ( $count / $max_searches ) * 100 ) );
					?>
					<div class="ds-an-bar-row">
						<span class="ds-an-bar-label"><?php echo esc_html( $term ); ?></span>
						<div class="ds-an-bar-track"><div class="ds-an-bar-fill-green" style="width:<?php echo esc_attr( $pct ); ?>%"></div></div>
						<span class="ds-an-bar-num"><?php echo esc_html( number_format_i18n( $count ) ); ?></span>
					</div>
					<?php endforeach; else : ?>
					<p class="ds-an-empty">🔍 <?php esc_html_e( 'Search terms will appear after readers search your docs.', 'docsstation' ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<!-- Feedback inbox -->
			<div class="ds-an-panel">
				<div class="ds-an-panel-h">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
					<?php esc_html_e( 'Feedback Inbox', 'docsstation' ); ?>
					<span class="ds-an-cnt"><?php echo esc_html( count( $feedback_rows ) ); ?></span>
				</div>
				<?php if ( $feedback_rows ) : ?>
				<table class="ds-an-tbl">
					<thead><tr>
						<th><?php esc_html_e( 'Document', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Rating', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Comment', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Date', 'docsstation' ); ?></th>
						<th></th>
					</tr></thead>
					<tbody>
					<?php foreach ( array_slice( $feedback_rows, 0, 50 ) as $entry ) :
						$rc = 'ds-rating-default';
						if ( 'helpful' === $entry['rating'] )     $rc = 'ds-rating-helpful';
						elseif ( 'not_helpful' === $entry['rating'] ) $rc = 'ds-rating-not_helpful';
						elseif ( 'outdated' === $entry['rating'] )   $rc = 'ds-rating-outdated';
					?>
					<tr>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $entry['document'] ) ); ?>"><?php echo esc_html( get_the_title( $entry['document'] ) ); ?></a></td>
						<td><?php if ( $entry['rating'] ) : ?><span class="ds-rating <?php echo esc_attr( $rc ); ?>"><?php echo esc_html( $entry['rating'] ); ?></span><?php else : ?>—<?php endif; ?></td>
						<td><?php echo esc_html( $entry['comment'] ); ?></td>
						<td class="ds-ts"><?php echo esc_html( $entry['updated'] ); ?></td>
						<td>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete this feedback?', 'docsstation' ) ); ?>');">
								<input type="hidden" name="action" value="docsstation_delete_feedback">
								<input type="hidden" name="user_id" value="<?php echo esc_attr( $entry['user_id'] ); ?>">
								<input type="hidden" name="document_id" value="<?php echo esc_attr( $entry['document'] ); ?>">
								<?php wp_nonce_field( 'docsstation_delete_feedback' ); ?>
								<button type="submit" class="button-link-delete"><?php esc_html_e( 'Delete', 'docsstation' ); ?></button>
							</form>
						</td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<?php else : ?>
				<p class="ds-an-empty">💬 <?php esc_html_e( 'No written feedback received yet.', 'docsstation' ); ?></p>
				<?php endif; ?>
			</div>

			<!-- Link Health -->
			<div class="ds-an-panel">
				<div class="ds-an-panel-h">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>
					<?php esc_html_e( 'Link Health', 'docsstation' ); ?>
				</div>
				<p style="color:#64748b;font-size:.86rem;margin:0 0 10px"><?php esc_html_e( 'Check internal documentation links for missing pages. External links are not contacted automatically.', 'docsstation' ); ?></p>
				<div class="ds-lh-row">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="docsstation_run_link_check">
						<?php wp_nonce_field( 'docsstation_run_link_check' ); ?>
						<?php submit_button( __( 'Run Link Check', 'docsstation' ), 'secondary', 'submit', false ); ?>
					</form>
					<?php if ( ! empty( $link_check['checked'] ) ) :
						$broken_count = isset( $link_check['broken'] ) && is_array( $link_check['broken'] ) ? count( $link_check['broken'] ) : 0;
						$lh_cls = $broken_count > 0 ? 'ds-lh-warn' : 'ds-lh-ok';
					?>
					<span class="ds-lh-badge <?php echo esc_attr( $lh_cls ); ?>">
						<?php echo $broken_count > 0 ? '⚠️' : '✅'; ?>
						<strong><?php echo esc_html( $broken_count ); ?></strong>&nbsp;<?php esc_html_e( 'broken links', 'docsstation' ); ?>&nbsp;·&nbsp;<span class="ds-ts"><?php echo esc_html( $link_check['checked'] ); ?></span>
					</span>
					<?php endif; ?>
				</div>
			</div>

			<!-- Document performance table -->
			<div class="ds-an-panel">
				<div class="ds-an-panel-h">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
					<?php esc_html_e( 'Document Performance', 'docsstation' ); ?>
					<span class="ds-an-cnt"><?php echo esc_html( count( $documents ) ); ?></span>
				</div>
				<table class="ds-an-tbl">
					<thead><tr>
						<th><?php esc_html_e( 'Document', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Views', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Helpful', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Needs Improvement', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Outdated Reports', 'docsstation' ); ?></th>
						<th><?php esc_html_e( 'Last Viewed', 'docsstation' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( $documents ) : foreach ( $documents as $document ) :
						$feedback  = get_post_meta( $document->ID, '_docsstation_feedback_counts', true );
						$views     = (int) get_post_meta( $document->ID, self::VIEWS_META, true );
						$helpful   = (int) ( is_array( $feedback ) && isset( $feedback['helpful'] ) ? $feedback['helpful'] : 0 );
						$not_help  = (int) ( is_array( $feedback ) && isset( $feedback['not_helpful'] ) ? $feedback['not_helpful'] : 0 );
						$outdated  = (int) ( is_array( $feedback ) && isset( $feedback['outdated'] ) ? $feedback['outdated'] : 0 );
						$last_view = get_post_meta( $document->ID, self::LAST_VIEWED_META, true );
					?>
					<tr>
						<td><a href="<?php echo esc_url( (string) get_edit_post_link( $document->ID ) ); ?>"><?php echo esc_html( get_the_title( $document->ID ) ); ?></a></td>
						<td class="ds-num-b"><?php echo esc_html( number_format_i18n( $views ) ); ?></td>
						<td class="ds-num-g"><?php echo esc_html( number_format_i18n( $helpful ) ); ?></td>
						<td class="<?php echo esc_attr( $not_help > 0 ? 'ds-num-o' : 'ds-num-m' ); ?>"><?php echo esc_html( number_format_i18n( $not_help ) ); ?></td>
						<td class="<?php echo esc_attr( $outdated > 0 ? 'ds-num-o' : 'ds-num-m' ); ?>"><?php echo esc_html( number_format_i18n( $outdated ) ); ?></td>
						<td class="ds-ts"><?php echo esc_html( $last_view ?: '—' ); ?></td>
					</tr>
					<?php endforeach; else : ?>
					<tr><td colspan="6" style="text-align:center;color:#94a3b8;padding:24px"><?php esc_html_e( 'No document views recorded yet.', 'docsstation' ); ?></td></tr>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}
}
