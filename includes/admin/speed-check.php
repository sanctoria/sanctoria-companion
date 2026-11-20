<?php
/**
 * Sanctoria > Speed check (Google PageSpeed Insights).
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register the Speed check submenu.
 *
 * @param array $pages Pages.
 * @return array
 */
function sanctoria_companion_speed_check_page( $pages ) {
	$pages['sanctoria-speed'] = array(
		'title'      => __( 'Speed check', 'sanctoria-companion' ),
		'capability' => 'manage_options',
		'callback'   => 'sanctoria_companion_render_speed_check',
		'theme_only' => false,
		'position'   => 85,
	);
	return $pages;
}
add_filter( 'sanctoria_companion_admin_pages', 'sanctoria_companion_speed_check_page' );

/**
 * Enqueue Speed check script on that screen only.
 *
 * @param string $hook Page hook.
 */
function sanctoria_companion_speed_check_assets( $hook ) {
	if ( false === strpos( $hook, 'sanctoria-speed' ) ) {
		return;
	}
	wp_enqueue_script(
		'sanctoria-companion-speed',
		SANCTORIA_COMPANION_URL . 'assets/js/speed-check.js',
		array(),
		SANCTORIA_COMPANION_VERSION,
		true
	);
	wp_localize_script(
		'sanctoria-companion-speed',
		'sanctoriaCompanionSpeed',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'sanctoria_companion_speed_check' ),
			'homeUrl' => home_url( '/' ),
			'i18n'    => array(
				'running' => __( 'Running the test. This can take up to a minute…', 'sanctoria-companion' ),
				'error'   => __( 'The test could not be completed.', 'sanctoria-companion' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'sanctoria_companion_speed_check_assets' );

/**
 * Saved PageSpeed Insights API key, or empty.
 *
 * @return string
 */
function sanctoria_companion_pagespeed_key() {
	$key = get_option( 'sanctoria_companion_pagespeed_key', '' );
	return is_string( $key ) ? $key : '';
}

/**
 * Masked key for display (last four characters only).
 *
 * @param string $key Raw key.
 * @return string
 */
function sanctoria_companion_pagespeed_key_masked( $key ) {
	$len = strlen( $key );
	if ( $len < 8 ) {
		return str_repeat( '•', max( 4, $len ) );
	}
	return str_repeat( '•', $len - 4 ) . substr( $key, -4 );
}

/**
 * Whether a URL is on this site (same host) and safe to request.
 *
 * @param string $url URL.
 * @return string|WP_Error Sanitized URL or error.
 */
function sanctoria_companion_speed_check_sanitize_url( $url ) {
	$url = esc_url_raw( trim( $url ) );
	if ( ! $url || ! wp_http_validate_url( $url ) ) {
		return new WP_Error( 'invalid_url', __( 'Enter a valid URL on this site.', 'sanctoria-companion' ) );
	}
	$home_host = wp_parse_url( home_url(), PHP_URL_HOST );
	$url_host  = wp_parse_url( $url, PHP_URL_HOST );
	if ( ! $home_host || ! $url_host || strtolower( $home_host ) !== strtolower( $url_host ) ) {
		return new WP_Error( 'offsite_url', __( 'The URL must be on this site.', 'sanctoria-companion' ) );
	}
	return $url;
}

/**
 * Transient key for a cached PageSpeed result.
 *
 * @param string $url      URL.
 * @param string $strategy mobile or desktop.
 * @return string
 */
function sanctoria_companion_speed_check_transient_key( $url, $strategy ) {
	return 'sanctoria_companion_psi_' . md5( $url . '|' . $strategy );
}

/**
 * Parse a PageSpeed Insights v5 JSON payload into a display array.
 *
 * @param array  $payload  Decoded API response.
 * @param string $url      Tested URL.
 * @param string $strategy mobile or desktop.
 * @return array|WP_Error
 */
function sanctoria_companion_speed_check_parse( $payload, $url, $strategy ) {
	if ( ! is_array( $payload ) || empty( $payload['lighthouseResult'] ) || ! is_array( $payload['lighthouseResult'] ) ) {
		return new WP_Error( 'bad_payload', __( 'Google returned a response that could not be read.', 'sanctoria-companion' ) );
	}
	$lhr    = $payload['lighthouseResult'];
	$cats   = isset( $lhr['categories'] ) && is_array( $lhr['categories'] ) ? $lhr['categories'] : array();
	$audits = isset( $lhr['audits'] ) && is_array( $lhr['audits'] ) ? $lhr['audits'] : array();
	$map    = array(
		'performance'    => __( 'Performance', 'sanctoria-companion' ),
		'accessibility'  => __( 'Accessibility', 'sanctoria-companion' ),
		'best-practices' => __( 'Best Practices', 'sanctoria-companion' ),
		'seo'            => __( 'SEO', 'sanctoria-companion' ),
	);
	$scores = array();
	foreach ( $map as $id => $label ) {
		$raw           = isset( $cats[ $id ]['score'] ) ? $cats[ $id ]['score'] : null;
		$scores[ $id ] = array(
			'label' => $label,
			'score' => is_numeric( $raw ) ? (int) round( 100 * (float) $raw ) : null,
		);
	}

	$metric_map = array(
		'fcp' => array( 'first-contentful-paint', __( 'First Contentful Paint', 'sanctoria-companion' ) ),
		'lcp' => array( 'largest-contentful-paint', __( 'Largest Contentful Paint', 'sanctoria-companion' ) ),
		'tbt' => array( 'total-blocking-time', __( 'Total Blocking Time', 'sanctoria-companion' ) ),
		'cls' => array( 'cumulative-layout-shift', __( 'Cumulative Layout Shift', 'sanctoria-companion' ) ),
		'si'  => array( 'speed-index', __( 'Speed Index', 'sanctoria-companion' ) ),
	);
	$metrics    = array();
	foreach ( $metric_map as $id => $item ) {
		$audit          = isset( $audits[ $item[0] ] ) ? $audits[ $item[0] ] : array();
		$metrics[ $id ] = array(
			'label' => $item[1],
			'value' => isset( $audit['displayValue'] ) ? (string) $audit['displayValue'] : '—',
			'score' => isset( $audit['score'] ) && is_numeric( $audit['score'] ) ? (float) $audit['score'] : null,
		);
	}

	$opportunities = array();
	foreach ( $audits as $audit ) {
		if ( empty( $audit['details'] ) || ! is_array( $audit['details'] ) || 'opportunity' !== ( $audit['details']['type'] ?? '' ) ) {
			continue;
		}
		$ms = isset( $audit['details']['overallSavingsMs'] ) ? (float) $audit['details']['overallSavingsMs'] : 0;
		if ( $ms <= 0 ) {
			continue;
		}
		$opportunities[] = array(
			'title'      => isset( $audit['title'] ) ? (string) $audit['title'] : '',
			'savings'    => isset( $audit['displayValue'] ) ? (string) $audit['displayValue'] : sprintf(
				/* translators: %s: milliseconds. */
				__( '%s ms', 'sanctoria-companion' ),
				number_format_i18n( (int) round( $ms ) )
			),
			'savings_ms' => $ms,
		);
	}
	usort(
		$opportunities,
		function ( $a, $b ) {
			return $b['savings_ms'] <=> $a['savings_ms'];
		}
	);
	$opportunities = array_slice( $opportunities, 0, 8 );

	$field = sanctoria_companion_speed_check_parse_field( $payload );

	return array(
		'scores'        => $scores,
		'metrics'       => $metrics,
		'field'         => $field,
		'opportunities' => $opportunities,
		'report_url'    => add_query_arg(
			array(
				'url'         => $url,
				'form_factor' => $strategy,
			),
			'https://pagespeed.web.dev/analysis'
		),
		'fetched'       => time(),
		'strategy'      => $strategy,
		'url'           => $url,
	);
}

/**
 * Extract CrUX field data (URL experience, falling back to origin).
 *
 * @param array $payload API payload.
 * @return array
 */
function sanctoria_companion_speed_check_parse_field( $payload ) {
	$block  = array();
	$source = '';
	if ( ! empty( $payload['loadingExperience']['metrics'] ) && is_array( $payload['loadingExperience']['metrics'] ) ) {
		$block  = $payload['loadingExperience'];
		$source = 'url';
	} elseif ( ! empty( $payload['originLoadingExperience']['metrics'] ) && is_array( $payload['originLoadingExperience']['metrics'] ) ) {
		$block  = $payload['originLoadingExperience'];
		$source = 'origin';
	}
	if ( ! $block ) {
		return array();
	}

	$map     = array(
		'FIRST_CONTENTFUL_PAINT_MS'       => array( 'fcp', __( 'First Contentful Paint', 'sanctoria-companion' ), 'ms' ),
		'LARGEST_CONTENTFUL_PAINT_MS'     => array( 'lcp', __( 'Largest Contentful Paint', 'sanctoria-companion' ), 'ms' ),
		'INTERACTION_TO_NEXT_PAINT'       => array( 'inp', __( 'Interaction to Next Paint', 'sanctoria-companion' ), 'ms' ),
		'CUMULATIVE_LAYOUT_SHIFT_SCORE'   => array( 'cls', __( 'Cumulative Layout Shift', 'sanctoria-companion' ), 'cls' ),
		'EXPERIMENTAL_TIME_TO_FIRST_BYTE' => array( 'ttfb', __( 'Time to First Byte', 'sanctoria-companion' ), 'ms' ),
	);
	$metrics = array();
	$raw     = $block['metrics'];
	foreach ( $map as $key => $item ) {
		if ( empty( $raw[ $key ] ) || ! is_array( $raw[ $key ] ) ) {
			continue;
		}
		$pct = isset( $raw[ $key ]['percentile'] ) ? $raw[ $key ]['percentile'] : null;
		if ( 'cls' === $item[2] && is_numeric( $pct ) ) {
			// CrUX reports CLS * 100.
			$value = number_format_i18n( $pct / 100, 2 );
		} elseif ( is_numeric( $pct ) ) {
			$value = sprintf(
				/* translators: %s: milliseconds. */
				__( '%s ms', 'sanctoria-companion' ),
				number_format_i18n( (int) $pct )
			);
		} else {
			$value = '—';
		}
		$metrics[ $item[0] ] = array(
			'label'    => $item[1],
			'value'    => $value,
			'category' => isset( $raw[ $key ]['category'] ) ? (string) $raw[ $key ]['category'] : '',
		);
	}
	if ( ! $metrics ) {
		return array();
	}
	return array(
		'overall' => isset( $block['overall_category'] ) ? (string) $block['overall_category'] : '',
		'source'  => $source,
		'metrics' => $metrics,
	);
}

/**
 * Map a 0–1 or 0–100 score to a good / ok / poor band.
 *
 * @param mixed $score Score.
 * @param bool  $is_hundred Already 0–100.
 * @return string
 */
function sanctoria_companion_speed_check_band( $score, $is_hundred = true ) {
	if ( ! is_numeric( $score ) ) {
		return 'muted';
	}
	$value = $is_hundred ? (float) $score : 100 * (float) $score;
	if ( $value >= 90 ) {
		return 'good';
	}
	if ( $value >= 50 ) {
		return 'ok';
	}
	return 'poor';
}

/**
 * Band for a CrUX category string.
 *
 * @param string $category FAST, AVERAGE or SLOW.
 * @return string
 */
function sanctoria_companion_speed_check_crux_band( $category ) {
	$category = strtoupper( $category );
	if ( 'FAST' === $category ) {
		return 'good';
	}
	if ( 'AVERAGE' === $category ) {
		return 'ok';
	}
	if ( 'SLOW' === $category ) {
		return 'poor';
	}
	return 'muted';
}

/**
 * Human label for a CrUX category.
 *
 * @param string $category Category.
 * @return string
 */
function sanctoria_companion_speed_check_crux_label( $category ) {
	$category = strtoupper( $category );
	if ( 'FAST' === $category ) {
		return __( 'Good', 'sanctoria-companion' );
	}
	if ( 'AVERAGE' === $category ) {
		return __( 'Needs improvement', 'sanctoria-companion' );
	}
	if ( 'SLOW' === $category ) {
		return __( 'Poor', 'sanctoria-companion' );
	}
	return $category;
}

/**
 * Call the PageSpeed Insights API and return a parsed result.
 *
 * @param string $url      URL.
 * @param string $strategy mobile or desktop.
 * @param bool   $force    Bypass the transient cache.
 * @return array|WP_Error
 */
function sanctoria_companion_speed_check_run( $url, $strategy, $force = false ) {
	$strategy  = ( 'desktop' === $strategy ) ? 'desktop' : 'mobile';
	$cache_key = sanctoria_companion_speed_check_transient_key( $url, $strategy );

	if ( ! $force ) {
		$cached = get_transient( $cache_key );
		if ( is_array( $cached ) && ! empty( $cached['scores'] ) ) {
			return $cached;
		}
	}

	$key = sanctoria_companion_pagespeed_key();
	if ( ! $key ) {
		return new WP_Error( 'no_key', __( 'Add a Google PageSpeed Insights API key to run a test.', 'sanctoria-companion' ) );
	}

	$endpoint = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=' . rawurlencode( $url ) . '&key=' . rawurlencode( $key ) . '&strategy=' . rawurlencode( $strategy ) . '&category=PERFORMANCE&category=ACCESSIBILITY&category=BEST_PRACTICES&category=SEO';

	/**
	 * Short-circuit a PageSpeed request (tests can return a fixture payload).
	 *
	 * Return a decoded API array, a parsed result array (with a 'scores' key),
	 * a WP_Error, or null to perform the request.
	 *
	 * @param mixed  $pre      Null to continue.
	 * @param string $url      URL.
	 * @param string $strategy Strategy.
	 */
	$pre = apply_filters( 'sanctoria_companion_pagespeed_pre_request', null, $url, $strategy );
	if ( $pre instanceof WP_Error ) {
		return $pre;
	}
	if ( is_array( $pre ) && isset( $pre['scores'] ) ) {
		set_transient( $cache_key, $pre, 6 * HOUR_IN_SECONDS );
		return $pre;
	}
	if ( is_array( $pre ) ) {
		$parsed = sanctoria_companion_speed_check_parse( $pre, $url, $strategy );
		if ( ! is_wp_error( $parsed ) ) {
			set_transient( $cache_key, $parsed, 6 * HOUR_IN_SECONDS );
		}
		return $parsed;
	}

	$response = wp_remote_get(
		$endpoint,
		array(
			'timeout'     => 90,
			'redirection' => 3,
			'headers'     => array(
				'Accept' => 'application/json',
			),
		)
	);

	if ( is_wp_error( $response ) ) {
		$code = $response->get_error_code();
		if ( in_array( $code, array( 'http_request_failed', 'connect_timeout', 'operation_timedout' ), true ) || false !== strpos( strtolower( $response->get_error_message() ), 'timed out' ) ) {
			return new WP_Error( 'timeout', __( 'The test timed out. PageSpeed Insights can take 30 to 60 seconds; please try again.', 'sanctoria-companion' ) );
		}
		return new WP_Error( 'request_failed', __( 'The test could not reach Google PageSpeed Insights. Check that this site can make outbound HTTPS requests and try again.', 'sanctoria-companion' ) );
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	if ( 429 === $status ) {
		return new WP_Error( 'rate_limited', __( 'The Google PageSpeed Insights API is rate-limited right now. Wait a few minutes and try again.', 'sanctoria-companion' ) );
	}
	if ( 403 === $status || 401 === $status ) {
		return new WP_Error( 'forbidden', __( 'Google rejected the request. Check that the PageSpeed Insights API is enabled for this key and that the key is correct.', 'sanctoria-companion' ) );
	}
	if ( $status < 200 || $status >= 300 ) {
		return new WP_Error(
			'http_error',
			sprintf(
				/* translators: %d: HTTP status code. */
				__( 'Google returned HTTP %d. Try again in a moment.', 'sanctoria-companion' ),
				$status
			)
		);
	}

	$body    = wp_remote_retrieve_body( $response );
	$payload = json_decode( $body, true );
	$parsed  = sanctoria_companion_speed_check_parse( is_array( $payload ) ? $payload : array(), $url, $strategy );
	if ( ! is_wp_error( $parsed ) ) {
		set_transient( $cache_key, $parsed, 6 * HOUR_IN_SECONDS );
	}
	return $parsed;
}

/**
 * Save or remove the API key.
 */
function sanctoria_companion_speed_check_save_key() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'You are not allowed to change this setting.', 'sanctoria-companion' ) );
	}
	check_admin_referer( 'sanctoria_companion_speed_key' );

	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Key is sanitized below; "remove" is a checkbox.
	$remove = ! empty( $_POST['remove_key'] );
	$raw    = isset( $_POST['pagespeed_key'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['pagespeed_key'] ) ) ) : '';

	if ( $remove ) {
		delete_option( 'sanctoria_companion_pagespeed_key' );
		$notice = 'removed';
	} elseif ( '' !== $raw ) {
		$key = preg_replace( '/[^A-Za-z0-9_\-]/', '', $raw );
		if ( strlen( $key ) < 8 ) {
			wp_safe_redirect( add_query_arg( 'speed-key', 'invalid', sanctoria_companion_admin_url( 'speed' ) ) );
			exit;
		}
		update_option( 'sanctoria_companion_pagespeed_key', $key, false );
		$notice = 'saved';
	} else {
		$notice = 'unchanged';
	}

	wp_safe_redirect( add_query_arg( 'speed-key', $notice, sanctoria_companion_admin_url( 'speed' ) ) );
	exit;
}
add_action( 'admin_post_sanctoria_companion_speed_key', 'sanctoria_companion_speed_check_save_key' );

/**
 * AJAX: run a mobile or desktop test.
 */
function sanctoria_companion_speed_check_ajax() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'You are not allowed to run a speed check.', 'sanctoria-companion' ) ), 403 );
	}
	if ( ! check_ajax_referer( 'sanctoria_companion_speed_check', 'nonce', false ) ) {
		wp_send_json_error( array( 'message' => __( 'Your session expired. Reload the page and try again.', 'sanctoria-companion' ) ), 403 );
	}

	$url = isset( $_POST['url'] ) ? sanctoria_companion_speed_check_sanitize_url( wp_unslash( $_POST['url'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by the helper.
	if ( is_wp_error( $url ) ) {
		wp_send_json_error( array( 'message' => $url->get_error_message() ) );
	}
	$strategy = ( isset( $_POST['strategy'] ) && 'desktop' === wp_unslash( $_POST['strategy'] ) ) ? 'desktop' : 'mobile'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Compared to a literal.
	$force    = ! empty( $_POST['force'] );

	$result = sanctoria_companion_speed_check_run( $url, $strategy, (bool) $force );
	if ( is_wp_error( $result ) ) {
		wp_send_json_error(
			array(
				'message' => $result->get_error_message(),
				'html'    => sanctoria_companion_speed_check_error_html( $strategy, $result->get_error_message() ),
			)
		);
	}

	wp_send_json_success(
		array(
			'html'     => sanctoria_companion_speed_check_column_html( $result ),
			'strategy' => $strategy,
		)
	);
}
add_action( 'wp_ajax_sanctoria_companion_speed_check', 'sanctoria_companion_speed_check_ajax' );

/**
 * Error markup for one strategy column.
 *
 * @param string $strategy Strategy.
 * @param string $message  Message.
 * @return string
 */
function sanctoria_companion_speed_check_error_html( $strategy, $message ) {
	ob_start();
	$title = ( 'desktop' === $strategy ) ? __( 'Desktop', 'sanctoria-companion' ) : __( 'Mobile', 'sanctoria-companion' );
	?>
	<section class="sc-speed-col sc-speed-col--error" data-strategy="<?php echo esc_attr( $strategy ); ?>">
		<h3><?php echo esc_html( $title ); ?></h3>
		<p class="sc-speed-error" role="alert"><?php echo esc_html( $message ); ?></p>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Markup for one strategy’s results.
 *
 * @param array $data Parsed result.
 * @return string
 */
function sanctoria_companion_speed_check_column_html( $data ) {
	$strategy = isset( $data['strategy'] ) ? $data['strategy'] : 'mobile';
	$title    = ( 'desktop' === $strategy ) ? __( 'Desktop', 'sanctoria-companion' ) : __( 'Mobile', 'sanctoria-companion' );
	ob_start();
	?>
	<section class="sc-speed-col" data-strategy="<?php echo esc_attr( $strategy ); ?>">
		<div class="sc-speed-col__head">
			<h3><?php echo esc_html( $title ); ?></h3>
			<?php if ( ! empty( $data['report_url'] ) ) : ?>
				<a class="sc-speed-report" href="<?php echo esc_url( $data['report_url'] ); ?>" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'View full report on pagespeed.web.dev', 'sanctoria-companion' ); ?>
				</a>
			<?php endif; ?>
		</div>
		<div class="sc-speed-scores" role="list">
			<?php foreach ( $data['scores'] as $row ) : ?>
				<div class="sc-speed-score sc-speed-score--<?php echo esc_attr( sanctoria_companion_speed_check_band( $row['score'] ) ); ?>" role="listitem">
					<span class="sc-speed-score__value"><?php echo null !== $row['score'] ? esc_html( (string) $row['score'] ) : '—'; ?></span>
					<span class="sc-speed-score__label"><?php echo esc_html( $row['label'] ); ?></span>
				</div>
			<?php endforeach; ?>
		</div>
		<h4><?php esc_html_e( 'Lab metrics (Lighthouse)', 'sanctoria-companion' ); ?></h4>
		<table class="sc-status widefat striped sc-speed-metrics">
			<tbody>
			<?php foreach ( $data['metrics'] as $metric ) : ?>
				<tr>
					<th scope="row"><?php echo esc_html( $metric['label'] ); ?></th>
					<td><span class="sc-speed-state sc-speed-state--<?php echo esc_attr( sanctoria_companion_speed_check_band( $metric['score'], false ) ); ?>"><?php echo esc_html( $metric['value'] ); ?></span></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php if ( ! empty( $data['field']['metrics'] ) ) : ?>
			<h4><?php esc_html_e( 'Field data (Chrome UX Report)', 'sanctoria-companion' ); ?></h4>
			<?php if ( 'origin' === $data['field']['source'] ) : ?>
				<p class="sc-muted"><?php esc_html_e( 'Not enough data for this exact URL, so these figures are for the whole origin.', 'sanctoria-companion' ); ?></p>
			<?php endif; ?>
			<table class="sc-status widefat striped sc-speed-metrics">
				<tbody>
				<?php foreach ( $data['field']['metrics'] as $metric ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $metric['label'] ); ?></th>
						<td>
							<span class="sc-speed-state sc-speed-state--<?php echo esc_attr( sanctoria_companion_speed_check_crux_band( $metric['category'] ) ); ?>">
								<?php echo esc_html( $metric['value'] ); ?>
								<?php if ( $metric['category'] ) : ?>
									<span class="sc-speed-crux">(<?php echo esc_html( sanctoria_companion_speed_check_crux_label( $metric['category'] ) ); ?>)</span>
								<?php endif; ?>
							</span>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php else : ?>
			<p class="sc-muted"><?php esc_html_e( 'No Chrome UX Report field data is available for this URL yet.', 'sanctoria-companion' ); ?></p>
		<?php endif; ?>
		<?php if ( ! empty( $data['opportunities'] ) ) : ?>
			<h4><?php esc_html_e( 'Top opportunities', 'sanctoria-companion' ); ?></h4>
			<table class="sc-status widefat striped">
				<thead>
					<tr>
						<th scope="col"><?php esc_html_e( 'Opportunity', 'sanctoria-companion' ); ?></th>
						<th scope="col"><?php esc_html_e( 'Estimated savings', 'sanctoria-companion' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php foreach ( $data['opportunities'] as $item ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $item['title'] ); ?></th>
						<td><?php echo esc_html( $item['savings'] ); ?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	</section>
	<?php
	return (string) ob_get_clean();
}

/**
 * Render the Speed check screen.
 */
function sanctoria_companion_render_speed_check() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$key = sanctoria_companion_pagespeed_key();
	$url = isset( $_GET['url'] ) ? sanctoria_companion_speed_check_sanitize_url( wp_unslash( $_GET['url'] ) ) : home_url( '/' ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only display; helper sanitizes.
	if ( is_wp_error( $url ) ) {
		$url = home_url( '/' );
	}

	$notice = isset( $_GET['speed-key'] ) ? sanitize_key( wp_unslash( $_GET['speed-key'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Display flag only.

	$cached_mobile  = get_transient( sanctoria_companion_speed_check_transient_key( $url, 'mobile' ) );
	$cached_desktop = get_transient( sanctoria_companion_speed_check_transient_key( $url, 'desktop' ) );
	$has_results    = is_array( $cached_mobile ) || is_array( $cached_desktop );
	?>
	<div class="wrap sc-wrap sc-speed">
		<?php sanctoria_companion_screen_header( __( 'Speed check', 'sanctoria-companion' ) ); ?>

		<?php if ( 'saved' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'API key saved.', 'sanctoria-companion' ); ?></p></div>
		<?php elseif ( 'removed' === $notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'API key removed.', 'sanctoria-companion' ); ?></p></div>
		<?php elseif ( 'invalid' === $notice ) : ?>
			<div class="notice notice-error is-dismissible"><p><?php esc_html_e( 'That key does not look valid. Paste the key from the Google Cloud console.', 'sanctoria-companion' ); ?></p></div>
		<?php endif; ?>

		<div class="sc-card sc-speed-attribution" role="note">
			<p>
				<strong><?php esc_html_e( 'These results come from Google PageSpeed Insights (Lighthouse, by Google).', 'sanctoria-companion' ); ?></strong>
				<?php esc_html_e( 'Lab metrics are collected in a simulated environment. Field data, when shown, comes from the Chrome User Experience Report (CrUX), including Interaction to Next Paint (INP).', 'sanctoria-companion' ); ?>
			</p>
			<p class="sc-speed-privacy">
				<?php esc_html_e( 'Privacy: when you run a test, the URL is sent to Google’s PageSpeed Insights API.', 'sanctoria-companion' ); ?>
			</p>
		</div>

		<div class="sc-grid-cards">
			<div class="sc-card">
				<h2><?php esc_html_e( 'Google API key', 'sanctoria-companion' ); ?></h2>
				<?php if ( $key ) : ?>
					<p>
						<?php esc_html_e( 'A key is saved:', 'sanctoria-companion' ); ?>
						<code><?php echo esc_html( sanctoria_companion_pagespeed_key_masked( $key ) ); ?></code>
					</p>
				<?php else : ?>
					<p><?php esc_html_e( 'A free Google API key is required to run a test.', 'sanctoria-companion' ); ?></p>
				<?php endif; ?>
				<ol>
					<li><?php esc_html_e( 'Open the Google Cloud console and create or select a project.', 'sanctoria-companion' ); ?></li>
					<li><?php esc_html_e( 'Enable the PageSpeed Insights API for that project.', 'sanctoria-companion' ); ?></li>
					<li><?php esc_html_e( 'Go to Credentials, create an API key, and optionally restrict it to the PageSpeed Insights API.', 'sanctoria-companion' ); ?></li>
					<li><?php esc_html_e( 'Paste the key below and save it. It will not be shown in full again.', 'sanctoria-companion' ); ?></li>
				</ol>
				<p>
					<a href="https://developers.google.com/speed/docs/insights/v5/get-started" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Google’s guide to getting a PageSpeed Insights API key', 'sanctoria-companion' ); ?>
					</a>
				</p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="sc-speed-key-form">
					<input type="hidden" name="action" value="sanctoria_companion_speed_key">
					<?php wp_nonce_field( 'sanctoria_companion_speed_key' ); ?>
					<p>
						<label for="sc-pagespeed-key">
							<?php echo $key ? esc_html__( 'Replace API key', 'sanctoria-companion' ) : esc_html__( 'API key', 'sanctoria-companion' ); ?>
						</label><br>
						<input type="password" class="regular-text" id="sc-pagespeed-key" name="pagespeed_key" autocomplete="off" spellcheck="false" value="" placeholder="<?php echo $key ? esc_attr__( 'Enter a new key to replace the saved one', 'sanctoria-companion' ) : ''; ?>">
					</p>
					<?php if ( $key ) : ?>
						<p>
							<label>
								<input type="checkbox" name="remove_key" value="1">
								<?php esc_html_e( 'Remove the saved key', 'sanctoria-companion' ); ?>
							</label>
						</p>
					<?php endif; ?>
					<?php submit_button( $key ? __( 'Update key', 'sanctoria-companion' ) : __( 'Save key', 'sanctoria-companion' ), 'secondary', 'submit', false ); ?>
				</form>
			</div>
			<div class="sc-card">
				<h2><?php esc_html_e( 'Run a test', 'sanctoria-companion' ); ?></h2>
				<p><?php esc_html_e( 'The home page is tested by default. You can enter any URL on this site. Mobile and desktop are checked together. Results are cached for six hours.', 'sanctoria-companion' ); ?></p>
				<form class="sc-speed-run" id="sc-speed-run" method="post" action="">
					<p>
						<label for="sc-speed-url"><?php esc_html_e( 'URL to test', 'sanctoria-companion' ); ?></label><br>
						<input type="url" class="large-text" id="sc-speed-url" name="url" value="<?php echo esc_attr( $url ); ?>" required>
					</p>
					<p>
						<button type="submit" class="button button-primary" id="sc-speed-submit" <?php disabled( ! $key ); ?>>
							<?php esc_html_e( 'Run speed check', 'sanctoria-companion' ); ?>
						</button>
						<?php if ( ! $key ) : ?>
							<span class="sc-muted"><?php esc_html_e( 'Save an API key first.', 'sanctoria-companion' ); ?></span>
						<?php endif; ?>
					</p>
				</form>
			</div>
		</div>

		<div class="sc-speed-results" id="sc-speed-results" aria-live="polite" aria-busy="false">
			<?php if ( $has_results ) : ?>
				<div class="sc-speed-grid">
					<?php
					echo is_array( $cached_mobile ) ? sanctoria_companion_speed_check_column_html( $cached_mobile ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaped helpers.
					echo is_array( $cached_desktop ) ? sanctoria_companion_speed_check_column_html( $cached_desktop ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaped helpers.
					?>
				</div>
			<?php elseif ( $key ) : ?>
				<p class="sc-muted" id="sc-speed-placeholder"><?php esc_html_e( 'Run a test to see Performance, Accessibility, Best Practices and SEO scores, lab metrics, field data and the top opportunities.', 'sanctoria-companion' ); ?></p>
			<?php else : ?>
				<p class="sc-muted" id="sc-speed-placeholder"><?php esc_html_e( 'Save an API key, then run a test to see results here.', 'sanctoria-companion' ); ?></p>
			<?php endif; ?>
		</div>
	</div>
	<?php
}

/**
 * Welcome-tab card linking to Speed check.
 */
function sanctoria_companion_speed_check_dashboard_card() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="sc-card">
		<h2><?php esc_html_e( 'Speed check', 'sanctoria-companion' ); ?></h2>
		<p><?php esc_html_e( 'Test this site with Google PageSpeed Insights: Performance, Accessibility, Best Practices and SEO scores, lab metrics (FCP, LCP, TBT, CLS, Speed Index) and field data including INP.', 'sanctoria-companion' ); ?></p>
		<p><a class="button" href="<?php echo esc_url( sanctoria_companion_admin_url( 'speed' ) ); ?>"><?php esc_html_e( 'Open Speed check', 'sanctoria-companion' ); ?></a></p>
	</div>
	<?php
}
add_action( 'sanctoria_companion_dashboard_cards', 'sanctoria_companion_speed_check_dashboard_card' );
