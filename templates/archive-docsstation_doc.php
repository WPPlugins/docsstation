<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
global $wp_query;
get_header();
$docsstation_isolated_term = DocsStation_Frontend::get_active_isolated_term();
?>
<main class="docsstation-shell docsstation-archive-shell<?php echo esc_attr( $docsstation_isolated_term ? ' docsstation-is-isolated-shell' : '' ); ?>" id="docsstation-content">
	<?php DocsStation_Frontend::topbar( $docsstation_isolated_term ); ?>
	<div class="docsstation-archive">
		<?php DocsStation_Frontend::breadcrumbs(); ?>
		<header class="docsstation-archive-header">
			<div class="docsstation-archive-header-top">
				<span class="docsstation-archive-eyebrow">
					<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 19.5v-15A2.5 2.5 0 0 1 6.5 2H20v20H6.5a2.5 2.5 0 0 1 0-5H20"/></svg>
					<span><?php esc_html_e( 'Documentation Library', 'docsstation' ); ?></span>
				</span>
			</div>
			<h1>
				<?php
				if ( is_search() && get_search_query() ) {
					/* translators: %s: search query term */
					printf( esc_html__( 'Search results for “%s”', 'docsstation' ), esc_html( get_search_query() ) );
				} elseif ( is_tax() ) {
					echo esc_html( single_term_title( '', false ) );
				} else {
					echo esc_html( post_type_archive_title( '', false ) );
				}
				?>
			</h1>
			<?php if ( is_tax() && term_description() ) : ?>
				<p class="docsstation-archive-desc"><?php echo esc_html( wp_strip_all_tags( (string) term_description() ) ); ?></p>
			<?php endif; ?>
			<form class="docsstation-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
				<input type="hidden" name="docsstation_search" value="1">
				<label class="screen-reader-text" for="docsstation-search"><?php esc_html_e( 'Search documentation', 'docsstation' ); ?></label>
				<div class="docsstation-search-field">
					<span class="docsstation-search-icon" aria-hidden="true">
						<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
					</span>
					<input id="docsstation-search" type="search" name="s" maxlength="100" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Search guides, APIs, and articles…', 'docsstation' ); ?>">
				</div>
				<?php
				$docsstation_hidden_cat_ids = DocsStation_Frontend::get_hidden_category_ids();
				$docsstation_dropdown_args  = array(
					'taxonomy'        => 'docsstation_category',
					'name'            => 'docsstation_category',
					'id'              => 'docsstation-category-filter',
					'class'           => 'docsstation-category-filter',
					'show_option_all' => __( 'All categories', 'docsstation' ),
					'hide_empty'      => false,
					'hierarchical'    => true,
					'depth'           => 0,
					'orderby'         => 'name',
					'selected'        => get_query_var( 'docsstation_category' ),
					'value_field'     => 'slug',
				);

				if ( ! empty( $docsstation_hidden_cat_ids ) ) {
					// If we are currently viewing a hidden category archive, don't exclude it from its own dropdown selection.
					$docsstation_current_term = is_tax( 'docsstation_category' ) ? get_queried_object() : null;
					if ( $docsstation_current_term && isset( $docsstation_current_term->term_id ) && in_array( (int) $docsstation_current_term->term_id, $docsstation_hidden_cat_ids, true ) ) {
						$docsstation_dropdown_args['exclude'] = array_diff( $docsstation_hidden_cat_ids, array( (int) $docsstation_current_term->term_id ) );
					} else {
						$docsstation_dropdown_args['exclude'] = $docsstation_hidden_cat_ids;
					}
				}

				wp_dropdown_categories( $docsstation_dropdown_args );
				?>
				<button type="submit">
					<span><?php esc_html_e( 'Search', 'docsstation' ); ?></span>
				</button>
			</form>
		</header>
		<?php if ( is_search() || is_tax() ) : ?>
			<div class="docsstation-results-summary">
				<strong><?php echo esc_html( number_format_i18n( (int) $wp_query->found_posts ) ); ?></strong>
				<span><?php esc_html_e( 'documents found', 'docsstation' ); ?></span>
			</div>
		<?php endif; ?>
		<section class="docsstation-recently-viewed" data-recently-viewed hidden aria-labelledby="docsstation-recent-title">
			<h2 id="docsstation-recent-title">
				<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
				<span><?php esc_html_e( 'Recently viewed', 'docsstation' ); ?></span>
			</h2>
			<div class="docsstation-recently-viewed__list"></div>
		</section>
		<div class="docsstation-card-grid">
			<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
				<?php
				$docsstation_card_id        = get_the_ID();
				$docsstation_doc_categories = get_the_terms( $docsstation_card_id, 'docsstation_category' );
				$docsstation_doc_category   = ! empty( $docsstation_doc_categories ) && ! is_wp_error( $docsstation_doc_categories ) ? $docsstation_doc_categories[0]->name : '';
				$docsstation_card_mins      = (int) DocsStation_Frontend::reading_time( $docsstation_card_id );
				$docsstation_card_excerpt   = has_excerpt() ? get_the_excerpt() : wp_strip_all_tags( strip_shortcodes( (string) get_the_content() ) );
				?>
				<article <?php post_class( 'docsstation-card' ); ?>>
					<a class="docsstation-card-title" href="<?php the_permalink(); ?>">
						<div class="docsstation-card-top">
							<?php if ( $docsstation_doc_category ) : ?>
								<span class="docsstation-card-category"><?php echo esc_html( $docsstation_doc_category ); ?></span>
							<?php endif; ?>
							<span class="docsstation-card-time">
								<?php
								/* translators: %d: reading time in minutes */
								printf( esc_html__( '%d min read', 'docsstation' ), (int) $docsstation_card_mins );
								?>
							</span>
						</div>
						<span class="docsstation-card-name"><?php echo esc_html( get_the_title() ); ?></span>
						<?php if ( $docsstation_card_excerpt ) : ?>
							<span class="docsstation-card-excerpt"><?php echo esc_html( wp_trim_words( $docsstation_card_excerpt, 18 ) ); ?></span>
						<?php endif; ?>
						<span class="docsstation-card-footer">
							<span><?php esc_html_e( 'Read document', 'docsstation' ); ?></span>
							<span class="docsstation-card-arrow" aria-hidden="true">
								<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
							</span>
						</span>
					</a>
				</article>
			<?php endwhile; else : ?>
				<div class="docsstation-empty">
					<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
					<p><?php esc_html_e( 'No documents found.', 'docsstation' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
		<?php the_posts_pagination(); ?>
	</div>
</main>
<?php get_footer(); ?>
