<?php
/**
 * Sanctoria > Pre-made Templates.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the templates screen.
 */
function sanctoria_companion_render_templates() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$sites      = sanctoria_companion_get_sites();
	$categories = sanctoria_companion_template_categories();
	$upsell     = ! defined( 'SANCTORIA_PRO_VERSION' ) && ! sanctoria_companion_is_white_label();
	// Only show filters that match at least one card (the upsell card counts as Pro).
	$used = $upsell ? array( 'all', 'pro' ) : array( 'all' );
	foreach ( $sites as $site ) {
		$used = array_merge( $used, (array) $site['categories'] );
	}
	$categories = array_intersect_key( $categories, array_flip( $used ) );
	$log        = Sanctoria_Companion_Importer::get_log();
	$imported   = ! empty( $log['site'] );
	$data       = array();
	foreach ( $sites as $id => $site ) {
		$req = array();
		foreach ( Sanctoria_Companion_Importer::requirements( $site ) as $slug => $plugin ) {
			$req[] = array(
				'slug'   => $slug,
				'name'   => $plugin['name'],
				'state'  => $plugin['state'],
				'action' => $plugin['action_url'],
			);
		}
		$data[ $id ] = array(
			'title'    => $site['title'],
			'shop'     => in_array( 'shop', $site['categories'], true ),
			'requires' => $req,
			'locked'   => $site['locked'],
		);
	}
	wp_add_inline_script( 'sanctoria-companion-templates', 'window.sanctoriaCompanionSites = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	?>
	<div class="wrap sc-wrap">
		<?php sanctoria_companion_screen_header( __( 'Pre-made Website Templates', 'sanctoria-companion' ) ); ?>

		<?php if ( ! sanctoria_companion_theme_active() ) : ?>
			<?php sanctoria_companion_theme_inactive_notice(); ?>
		<?php else : ?>

			<?php if ( $imported ) : ?>
				<div class="sc-imported notice notice-info inline">
					<p>
						<?php
						if ( empty( $log['complete'] ) ) {
							/* translators: %s: starter site name. */
							printf( esc_html__( 'The %s import did not finish. Remove what was imported, then try again.', 'sanctoria-companion' ), '<strong>' . esc_html( $log['title'] ) . '</strong>' );
						} else {
							/* translators: %s: starter site name. */
							printf( esc_html__( 'Imported starter site: %s. To import a different one, remove it first.', 'sanctoria-companion' ), '<strong>' . esc_html( $log['title'] ) . '</strong>' );
						}
						?>
						<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View site', 'sanctoria-companion' ); ?></a>
						<button type="button" class="button sc-remove" data-confirm="<?php esc_attr_e( 'Remove the imported pages, products, images, menu and widgets, and restore the settings the import changed? Content you created yourself is not touched.', 'sanctoria-companion' ); ?>"><?php esc_html_e( 'Remove imported demo', 'sanctoria-companion' ); ?></button>
					</p>
				</div>
			<?php endif; ?>

			<div class="sc-toolbar">
				<div class="sc-filters" role="group" aria-label="<?php esc_attr_e( 'Filter templates', 'sanctoria-companion' ); ?>">
					<?php foreach ( $categories as $slug => $label ) : ?>
						<button type="button" class="sc-filter<?php echo 'all' === $slug ? ' is-active' : ''; ?>" data-filter="<?php echo esc_attr( $slug ); ?>" aria-pressed="<?php echo 'all' === $slug ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
					<?php endforeach; ?>
				</div>
				<label class="sc-search">
					<span class="screen-reader-text"><?php esc_html_e( 'Search templates', 'sanctoria-companion' ); ?></span>
					<input type="search" placeholder="<?php esc_attr_e( 'Search templates', 'sanctoria-companion' ); ?>" class="sc-search__input">
				</label>
			</div>

			<div class="sc-templates" aria-live="polite">
				<?php foreach ( $sites as $id => $site ) : ?>
					<article class="sc-template" data-categories="<?php echo esc_attr( implode( ' ', $site['categories'] ) ); ?>" data-search="<?php echo esc_attr( strtolower( $site['title'] . ' ' . implode( ' ', $site['tags'] ) . ' ' . $site['description'] ) ); ?>">
						<div class="sc-template__thumb">
							<?php if ( $site['thumbnail'] ) : ?>
								<img src="<?php echo esc_url( $site['thumbnail'] ); ?>" alt="" loading="lazy" width="600" height="450">
							<?php endif; ?>
							<?php if ( $site['pro'] ) : ?>
								<span class="sc-badge sc-badge--pro"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span>
							<?php endif; ?>
						</div>
						<div class="sc-template__body">
							<h2 class="sc-template__title"><?php echo esc_html( $site['title'] ); ?></h2>
							<p class="sc-template__desc"><?php echo esc_html( $site['description'] ); ?></p>
							<ul class="sc-template__tags">
								<?php foreach ( $site['tags'] as $tag ) : ?>
									<li><?php echo esc_html( $tag ); ?></li>
								<?php endforeach; ?>
							</ul>
						</div>
						<div class="sc-template__actions">
							<?php if ( $site['preview_url'] ) : ?>
								<a class="button" href="<?php echo esc_url( $site['preview_url'] ); ?>" target="_blank" rel="noopener">
									<?php esc_html_e( 'Preview', 'sanctoria-companion' ); ?><span class="screen-reader-text"> <?php echo esc_html( $site['title'] ); ?> <?php esc_html_e( '(opens in a new tab)', 'sanctoria-companion' ); ?></span>
								</a>
							<?php else : ?>
								<button type="button" class="button" disabled title="<?php esc_attr_e( 'No live preview for this starter', 'sanctoria-companion' ); ?>"><?php esc_html_e( 'No preview', 'sanctoria-companion' ); ?></button>
							<?php endif; ?>
							<?php if ( $site['locked'] ) : ?>
								<span class="button sc-locked" aria-disabled="true"><span class="dashicons dashicons-lock" aria-hidden="true"></span> <?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span>
							<?php else : ?>
								<button type="button" class="button button-primary sc-import" data-site="<?php echo esc_attr( $id ); ?>" <?php disabled( $imported ); ?>>
									<?php esc_html_e( 'Import', 'sanctoria-companion' ); ?><span class="screen-reader-text"> <?php echo esc_html( $site['title'] ); ?></span>
								</button>
							<?php endif; ?>
						</div>
					</article>
				<?php endforeach; ?>
				<?php
				// One labeled upsell card, only without Pro and without white label.
				if ( $upsell ) :
					?>
					<article class="sc-template sc-template--upsell" data-categories="all pro" data-search="">
						<div class="sc-template__body">
							<span class="sc-badge sc-badge--pro sc-badge--inline"><?php esc_html_e( 'Pro', 'sanctoria-companion' ); ?></span>
							<h2 class="sc-template__title"><?php esc_html_e( '9 more starter sites with Sanctoria Pro', 'sanctoria-companion' ); ?></h2>
							<p class="sc-template__desc"><?php esc_html_e( 'Agency, law firm, medical practice, real estate, fitness studio, wedding, photography, fashion shop and Catholic goods shop, built with the Pro widgets and sections.', 'sanctoria-companion' ); ?></p>
						</div>
						<div class="sc-template__actions">
							<a class="button" href="https://sanctoria.com/" target="_blank" rel="noopener"><?php esc_html_e( 'Learn about Pro', 'sanctoria-companion' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'sanctoria-companion' ); ?></span></a>
						</div>
					</article>
				<?php endif; ?>
			</div>
			<p class="sc-empty" hidden><?php esc_html_e( 'No templates match yet. More are on the way.', 'sanctoria-companion' ); ?></p>

			<dialog class="sc-modal" aria-labelledby="sc-modal-title">
				<form method="dialog" class="sc-modal__inner">
					<header class="sc-modal__header">
						<h2 id="sc-modal-title"></h2>
						<button type="submit" class="sc-modal__close" value="cancel" aria-label="<?php esc_attr_e( 'Close', 'sanctoria-companion' ); ?>">&times;</button>
					</header>
					<div class="sc-modal__setup">
						<h3><?php esc_html_e( 'Required plugins', 'sanctoria-companion' ); ?></h3>
						<ul class="sc-requires"></ul>
						<h3><?php esc_html_e( 'What to import', 'sanctoria-companion' ); ?></h3>
						<fieldset class="sc-options">
							<legend class="screen-reader-text"><?php esc_html_e( 'Import options', 'sanctoria-companion' ); ?></legend>
							<label><input type="checkbox" name="content" checked> <?php esc_html_e( 'Pages, images and sample content', 'sanctoria-companion' ); ?> <span class="sc-shop-only"><?php esc_html_e( '(including sample products)', 'sanctoria-companion' ); ?></span></label>
							<label><input type="checkbox" name="customizer" checked> <?php esc_html_e( 'Customizer settings (colors, fonts, header and footer)', 'sanctoria-companion' ); ?></label>
							<label><input type="checkbox" name="elementor" checked> <?php esc_html_e( 'Elementor global colors and fonts (site kit)', 'sanctoria-companion' ); ?></label>
							<label><input type="checkbox" name="widgets" checked> <?php esc_html_e( 'Menu and footer widgets', 'sanctoria-companion' ); ?></label>
							<label><input type="checkbox" name="front_page" checked> <?php esc_html_e( 'Use the imported home page as the front page', 'sanctoria-companion' ); ?></label>
						</fieldset>
						<p class="sc-muted"><?php esc_html_e( 'Nothing you already have is deleted. Imported items are tagged so you can remove them later with one click.', 'sanctoria-companion' ); ?></p>
					</div>
					<div class="sc-modal__progress" hidden>
						<div class="sc-progress" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" aria-label="<?php esc_attr_e( 'Import progress', 'sanctoria-companion' ); ?>"><span></span></div>
						<ol class="sc-steps" aria-live="polite"></ol>
					</div>
					<p class="sc-modal__error notice notice-error inline" role="alert" hidden></p>
					<footer class="sc-modal__footer">
						<button type="submit" class="button" value="cancel"><?php esc_html_e( 'Cancel', 'sanctoria-companion' ); ?></button>
						<button type="button" class="button button-primary sc-start"><?php esc_html_e( 'Start import', 'sanctoria-companion' ); ?></button>
						<a class="button button-primary sc-view" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank" rel="noopener" hidden><?php esc_html_e( 'View site', 'sanctoria-companion' ); ?></a>
					</footer>
				</form>
			</dialog>
		<?php endif; ?>
	</div>
	<?php
}
