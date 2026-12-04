<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class DocsStation_Learning {
	const BOOKMARKS_META = '_docsstation_bookmarks';
	const PROGRESS_META  = '_docsstation_progress';
	const NOTES_META     = '_docsstation_notes';
	const REVISION_META  = '_docsstation_revision';
	const STATUSES       = array( 'not_started', 'in_progress', 'completed' );

	public static function register_hooks() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_rest_routes' ) );
		add_shortcode( 'docsstation_dashboard', array( __CLASS__, 'dashboard_shortcode' ) );
	}

	public static function register_rest_routes() {
		register_rest_route(
			'docsstation/v1',
			'/documents/(?P<id>\d+)/learning',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_document_learning' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array( 'id' => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ) ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'update_document_learning' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array(
						'id'        => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ),
						'bookmark'  => array( 'sanitize_callback' => 'rest_sanitize_boolean' ),
						'status'    => array(
							'sanitize_callback' => array( __CLASS__, 'sanitize_status' ),
							'validate_callback' => array( __CLASS__, 'validate_status' ),
						),
					),
				),
			)
		);
		register_rest_route(
			'docsstation/v1',
			'/documents/(?P<id>\d+)/personal',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_personal_learning' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array( 'id' => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ) ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'update_personal_learning' ),
					'permission_callback' => array( __CLASS__, 'can_read' ),
					'args'                => array(
						'id'         => array( 'validate_callback' => array( __CLASS__, 'validate_document' ) ),
						'note'       => array( 'type' => 'string', 'maxLength' => 5000, 'sanitize_callback' => 'sanitize_textarea_field' ),
						'important'  => array( 'sanitize_callback' => 'rest_sanitize_boolean' ),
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

	public static function sanitize_status( $status ) {
		return in_array( $status, self::STATUSES, true ) ? $status : '';
	}

	public static function validate_status( $status ) {
		return in_array( $status, self::STATUSES, true );
	}

	private static function bookmarks( $user_id ) {
		$bookmarks = get_user_meta( $user_id, self::BOOKMARKS_META, true );
		return is_array( $bookmarks ) ? array_values( array_unique( array_map( 'absint', $bookmarks ) ) ) : array();
	}

	private static function progress( $user_id ) {
		$progress = get_user_meta( $user_id, self::PROGRESS_META, true );
		return is_array( $progress ) ? $progress : array();
	}

	private static function notes( $user_id ) {
		$notes = get_user_meta( $user_id, self::NOTES_META, true );
		return is_array( $notes ) ? $notes : array();
	}

	private static function revisions( $user_id ) {
		$revisions = get_user_meta( $user_id, self::REVISION_META, true );
		return is_array( $revisions ) ? $revisions : array();
	}

	public static function get_document_learning( WP_REST_Request $request ) {
		$id        = (int) $request['id'];
		$bookmarks = self::bookmarks( get_current_user_id() );
		$progress  = self::progress( get_current_user_id() );

		return rest_ensure_response(
			array(
				'bookmarked' => in_array( $id, $bookmarks, true ),
				'status'     => isset( $progress[ $id ] ) ? $progress[ $id ] : 'not_started',
			)
		);
	}

	public static function update_document_learning( WP_REST_Request $request ) {
		$user_id   = get_current_user_id();
		$id        = (int) $request['id'];
		$bookmarks = self::bookmarks( $user_id );
		$progress  = self::progress( $user_id );

		if ( $request->has_param( 'bookmark' ) ) {
			$should_bookmark = rest_sanitize_boolean( $request->get_param( 'bookmark' ) );
			if ( $should_bookmark && ! in_array( $id, $bookmarks, true ) ) {
				$bookmarks[] = $id;
			} elseif ( ! $should_bookmark ) {
				$bookmarks = array_values( array_diff( $bookmarks, array( $id ) ) );
			}
			update_user_meta( $user_id, self::BOOKMARKS_META, $bookmarks );
		}

		if ( $request->has_param( 'status' ) && self::sanitize_status( $request->get_param( 'status' ) ) ) {
			$progress[ $id ] = self::sanitize_status( $request->get_param( 'status' ) );
			update_user_meta( $user_id, self::PROGRESS_META, $progress );
		}

		return self::get_document_learning( $request );
	}

	public static function get_personal_learning( WP_REST_Request $request ) {
		$id        = (int) $request['id'];
		$notes     = self::notes( get_current_user_id() );
		$revisions = self::revisions( get_current_user_id() );
		$revision  = isset( $revisions[ $id ] ) && is_array( $revisions[ $id ] ) ? $revisions[ $id ] : array();

		return rest_ensure_response(
			array(
				'note'     => isset( $notes[ $id ] ) ? $notes[ $id ] : '',
				'revision' => array(
					'important' => ! empty( $revision['important'] ),
				),
			)
		);
	}

	public static function update_personal_learning( WP_REST_Request $request ) {
		$user_id   = get_current_user_id();
		$id        = (int) $request['id'];
		$notes     = self::notes( $user_id );
		$revisions = self::revisions( $user_id );

		if ( $request->has_param( 'note' ) ) {
			$note = sanitize_textarea_field( $request->get_param( 'note' ) );
			if ( '' === $note ) {
				unset( $notes[ $id ] );
			} else {
				$notes[ $id ] = $note;
			}
			update_user_meta( $user_id, self::NOTES_META, $notes );
		}

		if ( $request->has_param( 'important' ) ) {
			$revision = isset( $revisions[ $id ] ) && is_array( $revisions[ $id ] ) ? $revisions[ $id ] : array();
			$revision['important'] = rest_sanitize_boolean( $request->get_param( 'important' ) );
			$revisions[ $id ] = $revision;
			update_user_meta( $user_id, self::REVISION_META, $revisions );
		}

		return self::get_personal_learning( $request );
	}

	public static function dashboard_shortcode() {
		wp_enqueue_style( 'docsstation', DOCSSTATION_URL . 'assets/css/docsstation.css', array(), DOCSSTATION_VERSION );
		wp_enqueue_script( 'docsstation', DOCSSTATION_URL . 'assets/js/docsstation.js', array(), DOCSSTATION_VERSION, true );
		wp_localize_script(
			'docsstation',
			'DocsStationLearning',
			array(
				'restUrl'  => esc_url_raw( rest_url( 'docsstation/v1/' ) ),
				'nonce'    => wp_create_nonce( 'wp_rest' ),
				'loginUrl' => wp_login_url(),
			)
		);

		if ( ! is_user_logged_in() ) {
			return '<div class="docsstation-dashboard-login">' . esc_html__( 'Please log in to view your learning dashboard.', 'docsstation' ) . '</div>';
		}

		$user_id       = get_current_user_id();
		$current_user  = wp_get_current_user();
		$display_name  = $current_user->display_name ? $current_user->display_name : $current_user->user_login;
		$bookmarks     = self::bookmarks( $user_id );
		$notes         = self::notes( $user_id );
		$progress      = self::progress( $user_id );
		$revisions     = self::revisions( $user_id );
		$completed_ids = array_keys( array_filter( $progress, function ( $status ) { return 'completed' === $status; } ) );
		$important_ids = array_keys( array_filter( $revisions, function ( $revision ) { return ! empty( $revision['important'] ); } ) );
		$archive_url   = get_post_type_archive_link( 'docsstation_doc' );
		$archive_url   = $archive_url ? $archive_url : home_url( '/' );

		$all_doc_ids = array_unique(
			array_merge(
				$bookmarks,
				$completed_ids,
				array_keys( $notes ),
				$important_ids
			)
		);
		if ( ! empty( $all_doc_ids ) && function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $all_doc_ids, true, true );
		}

		ob_start();
		?>
		<section class="docsstation-dashboard" aria-labelledby="docsstation-dashboard-title">
			<div class="docsstation-dashboard-hero">
				<div class="docsstation-dashboard-hero-content">
					<span class="docsstation-dashboard-tag"><?php esc_html_e( 'YOUR LEARNING HUB', 'docsstation' ); ?></span>
					<h1 id="docsstation-dashboard-title">
						<?php
						/* translators: %s: user display name */
						printf( esc_html__( 'Welcome back, %s 👋', 'docsstation' ), esc_html( $display_name ) );
						?>
					</h1>
					<p><?php esc_html_e( 'Track your learning journey, saved articles, private notes, and completed documentation.', 'docsstation' ); ?></p>
				</div>
				<div class="docsstation-dashboard-actions">
					<a class="docsstation-dashboard-btn-primary" href="<?php echo esc_url( $archive_url ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
						<span><?php esc_html_e( 'Browse all documents', 'docsstation' ); ?></span>
					</a>
					<a class="docsstation-dashboard-btn-secondary" href="<?php echo esc_url( $archive_url . '#docsstation-search' ); ?>">
						<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
						<span><?php esc_html_e( 'Search documentation', 'docsstation' ); ?></span>
					</a>
				</div>
			</div>

			<div class="docsstation-dashboard-stats-grid">
				<div class="docsstation-stat-card docsstation-stat-bookmarks">
					<div class="docsstation-stat-icon-wrap" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg>
					</div>
					<div class="docsstation-stat-info">
						<span class="docsstation-stat-label"><?php esc_html_e( 'Bookmarks', 'docsstation' ); ?></span>
						<strong class="docsstation-stat-value"><?php echo esc_html( count( $bookmarks ) ); ?></strong>
						<span class="docsstation-stat-subtext"><?php esc_html_e( 'Saved documents', 'docsstation' ); ?></span>
					</div>
				</div>

				<div class="docsstation-stat-card docsstation-stat-completed">
					<div class="docsstation-stat-icon-wrap" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
					</div>
					<div class="docsstation-stat-info">
						<span class="docsstation-stat-label"><?php esc_html_e( 'Completed', 'docsstation' ); ?></span>
						<strong class="docsstation-stat-value"><?php echo esc_html( count( $completed_ids ) ); ?></strong>
						<span class="docsstation-stat-subtext"><?php esc_html_e( 'Finished reading', 'docsstation' ); ?></span>
					</div>
				</div>

				<div class="docsstation-stat-card docsstation-stat-notes">
					<div class="docsstation-stat-icon-wrap" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
					</div>
					<div class="docsstation-stat-info">
						<span class="docsstation-stat-label"><?php esc_html_e( 'Personal Notes', 'docsstation' ); ?></span>
						<strong class="docsstation-stat-value"><?php echo esc_html( count( $notes ) ); ?></strong>
						<span class="docsstation-stat-subtext"><?php esc_html_e( 'Private notes taken', 'docsstation' ); ?></span>
					</div>
				</div>

				<div class="docsstation-stat-card docsstation-stat-important">
					<div class="docsstation-stat-icon-wrap" aria-hidden="true">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
					</div>
					<div class="docsstation-stat-info">
						<span class="docsstation-stat-label"><?php esc_html_e( 'Important', 'docsstation' ); ?></span>
						<strong class="docsstation-stat-value"><?php echo esc_html( count( $important_ids ) ); ?></strong>
						<span class="docsstation-stat-subtext"><?php esc_html_e( 'Marked for review', 'docsstation' ); ?></span>
					</div>
				</div>
			</div>

			<div class="docsstation-dashboard-content-grid">
				<div class="docsstation-dashboard-col">
					<!-- Bookmarks Section -->
					<div class="docsstation-dashboard-panel">
						<div class="docsstation-panel-header">
							<div class="docsstation-panel-title-wrap">
								<span class="docsstation-panel-icon docsstation-panel-icon-blue" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg></span>
								<h2><?php esc_html_e( 'Bookmarked documents', 'docsstation' ); ?></h2>
							</div>
							<span class="docsstation-panel-count"><?php echo esc_html( count( $bookmarks ) ); ?></span>
						</div>
						<?php if ( ! empty( $bookmarks ) ) : ?>
							<div class="docsstation-card-list">
								<?php foreach ( $bookmarks as $document_id ) : ?>
									<?php if ( 'docsstation_doc' === get_post_type( $document_id ) ) : ?>
										<?php
										$cats     = get_the_terms( $document_id, 'docsstation_category' );
										$cat_name = ( $cats && ! is_wp_error( $cats ) ) ? $cats[0]->name : '';
										?>
										<div class="docsstation-item-card">
											<a class="docsstation-item-link" href="<?php echo esc_url( get_permalink( $document_id ) ); ?>">
												<div class="docsstation-item-text">
													<?php if ( $cat_name ) : ?>
														<span class="docsstation-item-cat"><?php echo esc_html( $cat_name ); ?></span>
													<?php endif; ?>
													<strong class="docsstation-item-title"><?php echo esc_html( get_the_title( $document_id ) ); ?></strong>
												</div>
												<span class="docsstation-item-arrow" aria-hidden="true">→</span>
											</a>
											<button type="button" class="docsstation-item-remove" data-remove-bookmark="<?php echo esc_attr( $document_id ); ?>" title="<?php esc_attr_e( 'Remove bookmark', 'docsstation' ); ?>">
												<?php esc_html_e( 'Remove', 'docsstation' ); ?>
											</button>
										</div>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<div class="docsstation-empty-state">
								<span class="docsstation-empty-icon" aria-hidden="true">🔖</span>
								<p><strong><?php esc_html_e( 'No bookmarks yet', 'docsstation' ); ?></strong></p>
								<p class="docsstation-empty-desc"><?php esc_html_e( 'Click Bookmark on any article to save it here for quick access.', 'docsstation' ); ?></p>
							</div>
						<?php endif; ?>
					</div>

					<!-- Completed Section -->
					<div class="docsstation-dashboard-panel">
						<div class="docsstation-panel-header">
							<div class="docsstation-panel-title-wrap">
								<span class="docsstation-panel-icon docsstation-panel-icon-green" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg></span>
								<h2><?php esc_html_e( 'Completed documents', 'docsstation' ); ?></h2>
							</div>
							<span class="docsstation-panel-count"><?php echo esc_html( count( $completed_ids ) ); ?></span>
						</div>
						<?php if ( ! empty( $completed_ids ) ) : ?>
							<div class="docsstation-card-list">
								<?php foreach ( $completed_ids as $document_id ) : ?>
									<?php if ( 'docsstation_doc' === get_post_type( $document_id ) ) : ?>
										<div class="docsstation-item-card">
											<a class="docsstation-item-link" href="<?php echo esc_url( get_permalink( $document_id ) ); ?>">
												<div class="docsstation-item-text">
													<span class="docsstation-item-badge docsstation-badge-complete">✓ <?php esc_html_e( 'Completed', 'docsstation' ); ?></span>
													<strong class="docsstation-item-title"><?php echo esc_html( get_the_title( $document_id ) ); ?></strong>
												</div>
												<span class="docsstation-item-arrow" aria-hidden="true">→</span>
											</a>
											<button type="button" class="docsstation-item-remove" data-remove-completed="<?php echo esc_attr( $document_id ); ?>" title="<?php esc_attr_e( 'Mark incomplete', 'docsstation' ); ?>">
												<?php esc_html_e( 'Reset', 'docsstation' ); ?>
											</button>
										</div>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<div class="docsstation-empty-state">
								<span class="docsstation-empty-icon" aria-hidden="true">🎯</span>
								<p><strong><?php esc_html_e( 'No completed articles yet', 'docsstation' ); ?></strong></p>
								<p class="docsstation-empty-desc"><?php esc_html_e( 'Mark documents as completed when you finish reading them to track your progress.', 'docsstation' ); ?></p>
							</div>
						<?php endif; ?>
					</div>
				</div>

				<div class="docsstation-dashboard-col">
					<!-- Personal Notes Section -->
					<div class="docsstation-dashboard-panel">
						<div class="docsstation-panel-header">
							<div class="docsstation-panel-title-wrap">
								<span class="docsstation-panel-icon docsstation-panel-icon-purple" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg></span>
								<h2><?php esc_html_e( 'Personal notes', 'docsstation' ); ?></h2>
							</div>
							<span class="docsstation-panel-count"><?php echo esc_html( count( $notes ) ); ?></span>
						</div>
						<?php if ( ! empty( $notes ) ) : ?>
							<div class="docsstation-card-list">
								<?php foreach ( $notes as $document_id => $note ) : ?>
									<?php if ( 'docsstation_doc' === get_post_type( $document_id ) ) : ?>
										<div class="docsstation-item-card docsstation-note-card">
											<div class="docsstation-note-header">
												<a class="docsstation-note-doc-title" href="<?php echo esc_url( get_permalink( $document_id ) ); ?>">
													<?php echo esc_html( get_the_title( $document_id ) ); ?>
												</a>
												<button type="button" class="docsstation-item-remove" data-remove-note="<?php echo esc_attr( $document_id ); ?>" title="<?php esc_attr_e( 'Delete note', 'docsstation' ); ?>">
													<?php esc_html_e( 'Delete', 'docsstation' ); ?>
												</button>
											</div>
											<div class="docsstation-note-body">
												<p><?php echo esc_html( $note ); ?></p>
											</div>
										</div>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<div class="docsstation-empty-state">
								<span class="docsstation-empty-icon" aria-hidden="true">📝</span>
								<p><strong><?php esc_html_e( 'No personal notes yet', 'docsstation' ); ?></strong></p>
								<p class="docsstation-empty-desc"><?php esc_html_e( 'Write private notes on any article to keep key insights organized here.', 'docsstation' ); ?></p>
							</div>
						<?php endif; ?>
					</div>

					<!-- Important Documents Section -->
					<div class="docsstation-dashboard-panel">
						<div class="docsstation-panel-header">
							<div class="docsstation-panel-title-wrap">
								<span class="docsstation-panel-icon docsstation-panel-icon-amber" aria-hidden="true"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>
								<h2><?php esc_html_e( 'Important documents', 'docsstation' ); ?></h2>
							</div>
							<span class="docsstation-panel-count"><?php echo esc_html( count( $important_ids ) ); ?></span>
						</div>
						<?php if ( ! empty( $important_ids ) ) : ?>
							<div class="docsstation-card-list">
								<?php foreach ( $important_ids as $document_id ) : ?>
									<?php if ( 'docsstation_doc' === get_post_type( $document_id ) ) : ?>
										<div class="docsstation-item-card">
											<a class="docsstation-item-link" href="<?php echo esc_url( get_permalink( $document_id ) ); ?>">
												<div class="docsstation-item-text">
													<span class="docsstation-item-badge docsstation-badge-important">★ <?php esc_html_e( 'Important', 'docsstation' ); ?></span>
													<strong class="docsstation-item-title"><?php echo esc_html( get_the_title( $document_id ) ); ?></strong>
												</div>
												<span class="docsstation-item-arrow" aria-hidden="true">→</span>
											</a>
											<button type="button" class="docsstation-item-remove" data-remove-important="<?php echo esc_attr( $document_id ); ?>" title="<?php esc_attr_e( 'Unmark important', 'docsstation' ); ?>">
												<?php esc_html_e( 'Unmark', 'docsstation' ); ?>
											</button>
										</div>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php else : ?>
							<div class="docsstation-empty-state">
								<span class="docsstation-empty-icon" aria-hidden="true">★</span>
								<p><strong><?php esc_html_e( 'No important articles flagged', 'docsstation' ); ?></strong></p>
								<p class="docsstation-empty-desc"><?php esc_html_e( 'Flag articles as Important while studying to review them before project releases.', 'docsstation' ); ?></p>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
