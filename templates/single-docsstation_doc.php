<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
get_header();
$docsstation_settings      = wp_parse_args( get_option( 'docsstation_settings', array() ), array( 'show_toc' => 1, 'show_audio_player' => 1 ) );
$docsstation_isolated_term = DocsStation_Frontend::get_active_isolated_term();
if ( have_posts() ) {
	the_post();
}
$docsstation_post_id       = (int) get_the_ID();
$docsstation_author_id     = (int) get_post_field( 'post_author', $docsstation_post_id );
$docsstation_author_name   = get_the_author();
if ( ! $docsstation_author_name && $docsstation_author_id ) {
	$docsstation_author_name = get_the_author_meta( 'display_name', $docsstation_author_id );
}
$docsstation_doc_terms     = get_the_terms( $docsstation_post_id, 'docsstation_category' );
$docsstation_reading_mins  = (int) DocsStation_Frontend::reading_time( $docsstation_post_id );
?>
<main class="docsstation-shell<?php echo esc_attr( $docsstation_isolated_term ? ' docsstation-is-isolated-shell' : '' ); ?>" id="docsstation-content" data-document-id="<?php echo esc_attr( $docsstation_post_id ); ?>" data-document-title="<?php echo esc_attr( get_the_title() ); ?>" data-document-url="<?php echo esc_url( (string) get_permalink() ); ?>">
	<div class="docsstation-reading-progress" aria-hidden="true"><span></span></div>
	<?php DocsStation_Frontend::topbar( $docsstation_isolated_term ); ?>
	<div class="docsstation-container">
		<?php DocsStation_Frontend::breadcrumbs(); ?>
		<div class="docsstation-layout">
			<aside id="docsstation-left-sidebar" class="docsstation-sidebar docsstation-sidebar-left<?php echo esc_attr( $docsstation_isolated_term ? ' docsstation-is-isolated' : '' ); ?>" aria-label="<?php esc_attr_e( 'Documentation navigation', 'docsstation' ); ?>">
				<button class="docsstation-mobile-toggle" type="button" aria-expanded="false" aria-controls="docsstation-nav">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
					<span><?php esc_html_e( 'Browse documentation', 'docsstation' ); ?></span>
				</button>
				<div id="docsstation-nav" class="docsstation-nav">
					<?php if ( $docsstation_isolated_term ) : ?>
						<a href="<?php echo esc_url( get_post_type_archive_link( 'docsstation_doc' ) ); ?>" class="docsstation-back-to-docs">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
							<span><?php esc_html_e( 'All documentation', 'docsstation' ); ?></span>
						</a>
						<p class="docsstation-sidebar-label"><?php esc_html_e( 'DOCUMENTATION', 'docsstation' ); ?></p>
						<div class="docsstation-nav-group">
							<h2><?php echo esc_html( $docsstation_isolated_term->name ); ?></h2>
							<?php DocsStation_Frontend::category_navigation(); ?>
						</div>
					<?php else : ?>
						<p class="docsstation-sidebar-label"><?php esc_html_e( 'EXPLORE', 'docsstation' ); ?></p>
						<div class="docsstation-nav-group">
							<h2><?php esc_html_e( 'Categories', 'docsstation' ); ?></h2>
							<?php DocsStation_Frontend::category_navigation(); ?>
						</div>
					<?php endif; ?>
				</div>
			</aside>
			<article <?php post_class( 'docsstation-article' ); ?>>
				<div class="docsstation-article-actions">
					<div class="docsstation-reading-tools" aria-label="<?php esc_attr_e( 'Reading controls', 'docsstation' ); ?>">
						<?php if ( is_user_logged_in() ) : ?>
							<button class="docsstation-learning-button" type="button" data-learning-action="bookmark" aria-pressed="false">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/></svg>
								<span class="docsstation-bookmark-label"><?php esc_html_e( 'Bookmark', 'docsstation' ); ?></span>
							</button>
							<button class="docsstation-learning-button" type="button" data-learning-action="completed" aria-pressed="false">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
								<span class="docsstation-complete-text"><?php esc_html_e( 'Mark completed', 'docsstation' ); ?></span>
							</button>
						<?php endif; ?>
					</div>
					<div class="docsstation-layout-toggles">
						<button class="docsstation-sidebar-toggle" type="button" data-sidebar="left" aria-pressed="false" aria-expanded="true" aria-controls="docsstation-left-sidebar">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/></svg>
							<span><?php esc_html_e( 'Navigation', 'docsstation' ); ?></span>
						</button>
						<?php if ( $docsstation_settings['show_toc'] ) : ?>
							<button class="docsstation-sidebar-toggle" type="button" data-sidebar="right" aria-pressed="false" aria-expanded="true" aria-controls="docsstation-right-sidebar">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
								<span><?php esc_html_e( 'On this page', 'docsstation' ); ?></span>
							</button>
						<?php endif; ?>
					</div>
				</div>
				<div class="docsstation-article-body">
				<header class="docsstation-article-header">
					<?php if ( ! empty( $docsstation_doc_terms ) && ! is_wp_error( $docsstation_doc_terms ) ) : ?>
						<div class="docsstation-article-badges">
							<?php foreach ( $docsstation_doc_terms as $docsstation_doc_term ) : ?>
								<?php
								$docsstation_term_link = get_term_link( $docsstation_doc_term );
								if ( ! is_wp_error( $docsstation_term_link ) ) :
									?>
									<a class="docsstation-article-kicker" href="<?php echo esc_url( $docsstation_term_link ); ?>"><?php echo esc_html( $docsstation_doc_term->name ); ?></a>
								<?php endif; ?>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<h1><?php echo esc_html( get_the_title() ); ?></h1>
					<?php if ( has_excerpt() ) : ?>
						<p class="docsstation-description"><?php echo esc_html( get_the_excerpt() ); ?></p>
					<?php endif; ?>
					<div class="docsstation-meta">
						<?php if ( $docsstation_author_name ) : ?>
							<span class="docsstation-meta-item">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
								<span>
									<?php
									/* translators: %s: author display name */
									printf( esc_html__( 'By %s', 'docsstation' ), esc_html( $docsstation_author_name ) );
									?>
								</span>
							</span>
						<?php endif; ?>
						<span class="docsstation-meta-item">
							<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
							<span>
								<?php
								/* translators: %s: document modified date */
								printf( esc_html__( 'Updated %s', 'docsstation' ), esc_html( get_the_modified_date() ) );
								?>
							</span>
						</span>
						<span class="docsstation-meta-item docsstation-meta-pill">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
							<span>
								<?php
								/* translators: %d: reading time in minutes */
								printf( esc_html__( '%d min read', 'docsstation' ), (int) $docsstation_reading_mins );
								?>
							</span>
						</span>
					</div>
					<?php if ( ! empty( $docsstation_settings['show_audio_player'] ) ) : ?>
						<div class="docsstation-audio-bar" id="docsstation-audio-bar" role="region" aria-label="<?php esc_attr_e( 'Listen to document', 'docsstation' ); ?>">
							<button type="button" class="docsstation-audio-toggle" id="docsstation-audio-toggle" aria-label="<?php esc_attr_e( 'Listen to this document', 'docsstation' ); ?>">
								<span class="docsstation-audio-icon" aria-hidden="true">
									<svg class="docsstation-icon-play" width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
									<svg class="docsstation-icon-pause" width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
								</span>
								<span class="docsstation-audio-waves" aria-hidden="true"><span></span><span></span><span></span></span>
								<span class="docsstation-audio-label"><?php esc_html_e( 'Listen to document', 'docsstation' ); ?></span>
							</button>
							<div class="docsstation-audio-progress-wrap" id="docsstation-audio-progress-wrap" aria-hidden="true">
								<div class="docsstation-audio-progress-bar" id="docsstation-audio-progress-bar"></div>
							</div>
							<div class="docsstation-audio-controls">
								<span class="docsstation-audio-time" id="docsstation-audio-time">
									<?php
									/* translators: %d: reading time in minutes */
									printf( esc_html__( '%d min read', 'docsstation' ), (int) $docsstation_reading_mins );
									?>
								</span>
								<button type="button" class="docsstation-audio-speed" id="docsstation-audio-speed" title="<?php esc_attr_e( 'Playback speed', 'docsstation' ); ?>">1x</button>
							</div>
						</div>
					<?php endif; ?>
				</header>
				<div class="docsstation-entry-content"><?php the_content(); ?></div>
				<?php if ( is_user_logged_in() ) : ?>
					<section class="docsstation-feedback" aria-labelledby="docsstation-feedback-title" data-feedback-document="<?php echo esc_attr( $docsstation_post_id ); ?>">
						<div class="docsstation-feedback__body">
							<h2 id="docsstation-feedback-title"><?php esc_html_e( 'Was this document helpful?', 'docsstation' ); ?></h2>
							<p class="docsstation-feedback__message" role="status"><?php esc_html_e( 'Your feedback helps us improve the documentation.', 'docsstation' ); ?></p>
							<label class="screen-reader-text" for="docsstation-feedback-comment"><?php esc_html_e( 'Feedback comment', 'docsstation' ); ?></label>
							<textarea id="docsstation-feedback-comment" class="docsstation-feedback__comment" data-feedback-comment rows="2" placeholder="<?php esc_attr_e( 'Optional comment…', 'docsstation' ); ?>"></textarea>
						</div>
						<div class="docsstation-feedback__actions">
							<button type="button" class="docsstation-feedback__button" data-feedback-rating="helpful">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 10v12"/><path d="M15 5.88 14 10h5.83a2 2 0 0 1 1.92 2.56l-2.33 8A2 2 0 0 1 17.5 22H4a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2h2.76a2 2 0 0 0 1.79-1.11L12 2a3.13 3.13 0 0 1 3 3.88Z"/></svg>
								<span><?php esc_html_e( 'Yes, helpful', 'docsstation' ); ?></span>
							</button>
							<button type="button" class="docsstation-feedback__button" data-feedback-rating="not_helpful">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 14V2"/><path d="M9 18.12 10 14H4.17a2 2 0 0 1-1.92-2.56l2.33-8A2 2 0 0 1 6.5 2H20a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-2.76a2 2 0 0 0-1.79 1.11L12 22a3.13 3.13 0 0 1-3-3.88Z"/></svg>
								<span><?php esc_html_e( 'Needs improvement', 'docsstation' ); ?></span>
							</button>
							<button type="button" class="docsstation-feedback__button" data-feedback-rating="outdated">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 15s1-1 4-1 5 2 8 2 4-1 4-1V3s-1 1-4 1-5-2-8-2-4 1-4 1z"/><line x1="4" y1="22" x2="4" y2="15"/></svg>
								<span><?php esc_html_e( 'Report outdated', 'docsstation' ); ?></span>
							</button>
						</div>
					</section>
					<section class="docsstation-personal-tools" aria-label="<?php esc_attr_e( 'Personal learning tools', 'docsstation' ); ?>">
						<div class="docsstation-note-editor">
							<label for="docsstation-note">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
								<span><?php esc_html_e( 'Personal note', 'docsstation' ); ?></span>
							</label>
							<textarea id="docsstation-note" data-personal-action="note" rows="3" placeholder="<?php esc_attr_e( 'Write a private note about this document…', 'docsstation' ); ?>"></textarea>
							<span class="docsstation-note-status" role="status"></span>
						</div>
						<div class="docsstation-personal-actions">
							<button type="button" class="docsstation-personal-button" data-personal-action="important" aria-pressed="false">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
								<span class="docsstation-important-label"><?php esc_html_e( 'Important', 'docsstation' ); ?></span>
							</button>
							<button type="button" class="docsstation-personal-button docsstation-completion-btn" data-learning-action="completed" aria-pressed="false">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><path d="m9 11 3 3L22 4"/></svg>
								<span class="docsstation-complete-text"><?php esc_html_e( 'Mark as completed', 'docsstation' ); ?></span>
							</button>
						</div>
						<p class="docsstation-highlight-help">
							<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 11-6 6v3h9l3-3"/><path d="m22 12-4.6 4.6a2 2 0 0 1-2.8 0l-5.2-5.2a2 2 0 0 1 0-2.8L14 4"/></svg>
							<span><?php esc_html_e( 'Select text in the article to highlight it privately.', 'docsstation' ); ?></span>
						</p>
					</section>
				<?php endif; ?>
				<?php
				$docsstation_navigation = DocsStation_Frontend::navigation();
				if ( $docsstation_navigation['previous'] || $docsstation_navigation['next'] ) :
					?>
					<nav class="docsstation-prev-next" aria-label="<?php esc_attr_e( 'Document navigation', 'docsstation' ); ?>">
						<?php if ( $docsstation_navigation['previous'] ) : ?>
							<a class="docsstation-prev-next-card prev" href="<?php echo esc_url( get_permalink( $docsstation_navigation['previous'] ) ); ?>">
								<span class="docsstation-prev-next-dir">
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
									<?php esc_html_e( 'Previous', 'docsstation' ); ?>
								</span>
								<strong><?php echo esc_html( get_the_title( $docsstation_navigation['previous'] ) ); ?></strong>
							</a>
						<?php else : ?>
							<div aria-hidden="true"></div>
						<?php endif; ?>
						<?php if ( $docsstation_navigation['next'] ) : ?>
							<a class="docsstation-prev-next-card next" href="<?php echo esc_url( get_permalink( $docsstation_navigation['next'] ) ); ?>">
								<span class="docsstation-prev-next-dir">
									<?php esc_html_e( 'Next', 'docsstation' ); ?>
									<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
								</span>
								<strong><?php echo esc_html( get_the_title( $docsstation_navigation['next'] ) ); ?></strong>
							</a>
						<?php endif; ?>
					</nav>
				<?php endif; ?>
				</div>
			</article>
			<?php if ( ! empty( $docsstation_settings['show_toc'] ) ) : ?>
				<aside id="docsstation-right-sidebar" class="docsstation-sidebar docsstation-sidebar-right" aria-label="<?php esc_attr_e( 'Table of contents', 'docsstation' ); ?>">
					<div class="docsstation-toc-panel">
						<p class="docsstation-sidebar-label"><?php esc_html_e( 'CONTENTS', 'docsstation' ); ?></p>
						<h2><?php esc_html_e( 'On this page', 'docsstation' ); ?></h2>
						<nav class="docsstation-toc" aria-label="<?php esc_attr_e( 'On this page', 'docsstation' ); ?>"></nav>
					</div>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</main>
<?php get_footer(); ?>
