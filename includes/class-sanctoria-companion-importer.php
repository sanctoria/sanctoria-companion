<?php
/**
 * Starter site importer. Runs in steps so the admin screen can show progress,
 * never deletes or overwrites existing content, and tags everything it creates
 * so "Remove imported demo" can take it out again.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Importer.
 */
class Sanctoria_Companion_Importer {

	/**
	 * Option holding the import log.
	 */
	const LOG = 'sanctoria_companion_import';

	/**
	 * Meta key set on every imported post, attachment and term.
	 */
	const META = '_sanctoria_companion_demo';

	/**
	 * Import steps in order, with progress labels.
	 *
	 * @return array step => label.
	 */
	public static function steps() {
		return apply_filters(
			'sanctoria_companion_import_steps',
			array(
				'prepare'    => __( 'Checking requirements', 'sanctoria-companion' ),
				'media'      => __( 'Importing images', 'sanctoria-companion' ),
				'content'    => __( 'Importing pages and content', 'sanctoria-companion' ),
				'customizer' => __( 'Applying Customizer settings', 'sanctoria-companion' ),
				'elementor'  => __( 'Applying Elementor global colors and fonts', 'sanctoria-companion' ),
				'widgets'    => __( 'Adding widgets and menus', 'sanctoria-companion' ),
				'finish'     => __( 'Finishing up', 'sanctoria-companion' ),
			)
		);
	}

	/**
	 * Default import options.
	 *
	 * @return array
	 */
	public static function default_options() {
		return array(
			'content'    => true,
			'customizer' => true,
			'elementor'  => true,
			'widgets'    => true,
			'front_page' => true,
		);
	}

	/**
	 * Sanitise import options.
	 *
	 * @param array $options Raw options.
	 * @return array
	 */
	public static function sanitize_options( $options ) {
		$clean = array();
		foreach ( self::default_options() as $key => $default ) {
			$clean[ $key ] = isset( $options[ $key ] ) ? (bool) $options[ $key ] : false;
		}
		return $clean;
	}

	/**
	 * Current import log, or an empty array.
	 *
	 * @return array
	 */
	public static function get_log() {
		$log = get_option( self::LOG, array() );
		return is_array( $log ) ? $log : array();
	}

	/**
	 * Save the log.
	 *
	 * @param array $log Log.
	 */
	protected static function save_log( $log ) {
		update_option( self::LOG, $log, false );
	}

	/**
	 * Required plugins of a site with their state.
	 *
	 * @param array $site Site entry.
	 * @return array slug => array( name, file, state, action_url ).
	 */
	public static function requirements( $site ) {
		$known = sanctoria_companion_known_plugins();
		$out   = array();
		foreach ( $site['required_plugins'] as $slug ) {
			$info               = isset( $known[ $slug ] ) ? $known[ $slug ] : array(
				'name' => $slug,
				'file' => $slug . '/' . $slug . '.php',
			);
			$info['state']      = sanctoria_companion_plugin_state( $info['file'] );
			$info['action_url'] = sanctoria_companion_plugin_action_url( $slug, $info['file'] );
			$out[ $slug ]       = $info;
		}
		return $out;
	}

	/**
	 * Load a site's data from its source.
	 *
	 * @param array $site Site entry.
	 * @return array|WP_Error
	 */
	protected static function load( $site ) {
		$source = sanctoria_companion_site_source( $site );
		if ( ! $source || ! is_callable( $source['load_site'] ) ) {
			return new WP_Error( 'sanctoria_source', __( 'This starter site cannot be loaded.', 'sanctoria-companion' ) );
		}
		$data = call_user_func( $source['load_site'], $site );
		if ( empty( $data ) || ! is_array( $data ) ) {
			return new WP_Error( 'sanctoria_data', __( 'The starter site data is missing or invalid.', 'sanctoria-companion' ) );
		}
		return $data;
	}

	/**
	 * Local path of a file in a site.
	 *
	 * @param array  $site     Site.
	 * @param string $relative Relative path.
	 * @return string
	 */
	protected static function file( $site, $relative ) {
		$source = sanctoria_companion_site_source( $site );
		return ( $source && is_callable( $source['get_file'] ) ) ? (string) call_user_func( $source['get_file'], $site, $relative ) : '';
	}

	/**
	 * Run one step.
	 *
	 * @param string $site_id Site id.
	 * @param string $step    Step id.
	 * @param array  $options Import options.
	 * @return array|WP_Error Array with a message on success.
	 */
	public static function run_step( $site_id, $step, $options ) {
		$site = sanctoria_companion_get_site( $site_id );
		if ( ! $site ) {
			return new WP_Error( 'sanctoria_site', __( 'Unknown starter site.', 'sanctoria-companion' ) );
		}
		if ( ! array_key_exists( $step, self::steps() ) ) {
			return new WP_Error( 'sanctoria_step', __( 'Unknown import step.', 'sanctoria-companion' ) );
		}
		$options = self::sanitize_options( $options );

		if ( 'prepare' === $step ) {
			return self::prepare( $site, $options );
		}

		$log = self::get_log();
		if ( empty( $log['site'] ) || $log['site'] !== $site['id'] || ! empty( $log['complete'] ) ) {
			return new WP_Error( 'sanctoria_state', __( 'The import was not started. Please start again.', 'sanctoria-companion' ) );
		}
		$data = self::load( $site );
		if ( is_wp_error( $data ) ) {
			return $data;
		}

		$method = 'step_' . $step;
		if ( method_exists( __CLASS__, $method ) ) {
			$result = call_user_func( array( __CLASS__, $method ), $site, $data, $log, $options );
		} else {
			/**
			 * Run a custom import step added through sanctoria_companion_import_steps.
			 *
			 * @param array|WP_Error $result  Result with a message.
			 * @param array          $site    Site entry.
			 * @param array          $data    Site data.
			 * @param array          $log     Import log (passed by reference through the filter return).
			 * @param array          $options Import options.
			 */
			$result = apply_filters( 'sanctoria_companion_import_step_' . $step, array( 'message' => '' ), $site, $data, $log, $options );
		}
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( isset( $result['log'] ) ) {
			$log = $result['log'];
			unset( $result['log'] );
		}
		self::save_log( $log );
		return $result;
	}

	/**
	 * Validate and start an import.
	 *
	 * @param array $site    Site.
	 * @param array $options Options.
	 * @return array|WP_Error
	 */
	protected static function prepare( $site, $options ) {
		if ( ! sanctoria_companion_theme_active() ) {
			return new WP_Error( 'sanctoria_theme', __( 'Activate the Sanctoria theme before importing a starter site.', 'sanctoria-companion' ) );
		}
		if ( $site['locked'] ) {
			return new WP_Error( 'sanctoria_locked', __( 'This starter site needs an active Pro license.', 'sanctoria-companion' ) );
		}
		foreach ( self::requirements( $site ) as $plugin ) {
			if ( 'active' !== $plugin['state'] ) {
				/* translators: %s: plugin name. */
				return new WP_Error( 'sanctoria_plugin', sprintf( __( '%s must be installed and active.', 'sanctoria-companion' ), $plugin['name'] ) );
			}
		}
		$log = self::get_log();
		if ( ! empty( $log['site'] ) && ( ! empty( $log['complete'] ) || $log['site'] !== $site['id'] ) ) {
			return new WP_Error( 'sanctoria_existing', __( 'A starter site is already imported. Remove it first, then import another one.', 'sanctoria-companion' ) );
		}
		$data = self::load( $site );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( empty( $log['site'] ) ) {
			$log = array(
				'site'     => $site['id'],
				'title'    => $site['title'],
				'started'  => time(),
				'complete' => false,
				'options'  => $options,
				'images'   => array(),
				'pages'    => array(),
				'terms'    => array(),
				'menus'    => array(),
				'widgets'  => array(),
				'backup'   => array(),
				'notes'    => array(),
			);
			self::save_log( $log );
		}
		return array( 'message' => __( 'Requirements met.', 'sanctoria-companion' ) );
	}

	/**
	 * Tag a post as imported.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $site_id Site id.
	 */
	protected static function tag_post( $post_id, $site_id ) {
		update_post_meta( $post_id, self::META, $site_id );
	}

	/**
	 * Import bundled images into the media library.
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array
	 */
	protected static function step_media( $site, $data, $log, $options ) {
		if ( empty( $options['content'] ) ) {
			return array(
				'message' => __( 'Skipped (content not selected).', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		// Images are imported a few per request, so no request runs long enough
		// to hit the host's time limit. The step reports "more" until all are in.
		$batch = (int) apply_filters( 'sanctoria_companion_import_media_batch', 4 );
		$batch = max( 1, $batch );
		$count = 0;
		$more  = false;
		foreach ( (array) ( isset( $data['images'] ) ? $data['images'] : array() ) as $name ) {
			$name = sanitize_file_name( $name );
			if ( isset( $log['images'][ $name ] ) && get_post( $log['images'][ $name ] ) ) {
				continue;
			}
			if ( $count >= $batch ) {
				$more = true;
				break;
			}
			$path = 0 === strpos( $name, 'lib-' ) ? self::library_image( substr( $name, 4 ) ) : self::file( $site, 'images/' . $name . '.jpg' );
			if ( ! $path ) {
				continue;
			}
			$ext   = strtolower( pathinfo( $path, PATHINFO_EXTENSION ) );
			$mimes = array(
				'jpg'  => 'image/jpeg',
				'jpeg' => 'image/jpeg',
				'png'  => 'image/png',
				'webp' => 'image/webp',
			);
			$mime  = isset( $mimes[ $ext ] ) ? $mimes[ $ext ] : 'image/jpeg';
			if ( ! in_array( $ext, array( 'jpg', 'jpeg', 'png', 'webp' ), true ) ) {
				$ext  = 'jpg';
				$mime = 'image/jpeg';
			}
			$upload = wp_upload_bits( 'sanctoria-' . $site['id'] . '-' . $name . '.' . $ext, null, (string) file_get_contents( $path ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
			if ( ! empty( $upload['error'] ) ) {
				return new WP_Error( 'sanctoria_upload', $upload['error'] );
			}
			$id = wp_insert_attachment(
				array(
					'post_title'     => ucwords( str_replace( '-', ' ', $site['id'] . ' ' . $name ) ),
					'post_name'      => sanitize_title( 'sanctoria-' . $site['id'] . '-' . $name ),
					'post_mime_type' => $mime,
					'post_status'    => 'inherit',
				),
				$upload['file']
			);
			if ( is_wp_error( $id ) || ! $id ) {
				continue;
			}
			if ( ! function_exists( 'wp_generate_attachment_metadata' ) ) {
				require_once ABSPATH . 'wp-admin/includes/image.php';
			}
			wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
			if ( ! empty( $data['image_alts'][ $name ] ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $data['image_alts'][ $name ] ) );
			}
			self::tag_post( $id, $site['id'] );
			$log['images'][ $name ] = $id;
			++$count;
			self::save_log( $log );
		}
		$total = isset( $log['images'] ) ? count( (array) $log['images'] ) : 0;
		return array(
			/* translators: %d: number of images. */
			'message' => sprintf( _n( '%d image imported.', '%d images imported.', $total, 'sanctoria-companion' ), $total ),
			'more'    => $more,
			'log'     => $log,
		);
	}

	/**
	 * Path of a shared library image (assets/library/img/<name>.jpg in this plugin).
	 *
	 * @param string $name Image name without extension.
	 * @return string Empty when missing.
	 */
	protected static function library_image( $name ) {
		$base = realpath( SANCTORIA_COMPANION_DIR . 'assets/library/img' );
		if ( ! $base ) {
			return '';
		}
		$name = sanitize_file_name( $name );
		foreach ( array( 'jpg', 'jpeg', 'png', 'webp' ) as $ext ) {
			$path = realpath( SANCTORIA_COMPANION_DIR . 'assets/library/img/' . $name . '.' . $ext );
			if ( $path && 0 === strpos( $path, $base . DIRECTORY_SEPARATOR ) && is_readable( $path ) ) {
				return $path;
			}
		}
		return '';
	}

	/**
	 * Create (or reuse) a term. Only terms the importer creates are tagged.
	 *
	 * @param string $taxonomy Taxonomy.
	 * @param string $slug     Slug.
	 * @param string $name     Name.
	 * @param array  $log      Log (by reference).
	 * @return int Term ID or 0.
	 */
	protected static function term( $taxonomy, $slug, $name, &$log ) {
		if ( isset( $log['terms'][ $taxonomy . ':' . $slug ] ) ) {
			return (int) $log['terms'][ $taxonomy . ':' . $slug ];
		}
		$existing = get_term_by( 'slug', $slug, $taxonomy );
		if ( $existing ) {
			$log['terms'][ $taxonomy . ':' . $slug ] = (int) $existing->term_id;
			return (int) $existing->term_id;
		}
		$term = wp_insert_term( $name, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $term ) ) {
			return 0;
		}
		update_term_meta( $term['term_id'], self::META, $log['site'] );
		$log['terms'][ $taxonomy . ':' . $slug ] = (int) $term['term_id'];
		return (int) $term['term_id'];
	}

	/**
	 * Import products, portfolio items, posts and pages.
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array|WP_Error
	 */
	protected static function step_content( $site, $data, $log, $options ) {
		if ( empty( $options['content'] ) ) {
			return array(
				'message' => __( 'Skipped (content not selected).', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		if ( ! empty( $log['pages'] ) ) {
			return array(
				'message' => __( 'Content already imported.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		$notes = array();

		// WooCommerce products.
		if ( ! empty( $data['products'] ) ) {
			if ( class_exists( 'WC_Product_Simple' ) ) {
				foreach ( (array) ( isset( $data['product_categories'] ) ? $data['product_categories'] : array() ) as $cat ) {
					self::term( 'product_cat', sanitize_title( $cat['slug'] ), sanitize_text_field( $cat['name'] ), $log );
				}
				foreach ( $data['products'] as $item ) {
					$product = new WC_Product_Simple();
					$product->set_name( sanitize_text_field( $item['name'] ) );
					$product->set_status( 'publish' );
					$product->set_regular_price( wc_format_decimal( $item['price'] ) );
					if ( ! empty( $item['sale'] ) ) {
						$product->set_sale_price( wc_format_decimal( $item['sale'] ) );
					}
					$product->set_short_description( wp_kses_post( $item['short'] ) );
					$product->set_description( wp_kses_post( $item['desc'] ) );
					if ( isset( $log['images'][ $item['image'] ] ) ) {
						$product->set_image_id( (int) $log['images'][ $item['image'] ] );
					}
					$cat_key = 'product_cat:' . $item['cat'];
					if ( isset( $log['terms'][ $cat_key ] ) ) {
						$product->set_category_ids( array( (int) $log['terms'][ $cat_key ] ) );
					}
					$id = $product->save();
					if ( $id ) {
						self::tag_post( $id, $site['id'] );
					}
				}
			} else {
				$notes[] = __( 'WooCommerce is not active, so products were skipped.', 'sanctoria-companion' );
			}
		}

		// Portfolio items, when the Post Types module is on.
		$use_cpt = ! empty( $data['portfolio_items'] ) && post_type_exists( 'sanctoria_portfolio' );
		if ( $use_cpt ) {
			foreach ( $data['portfolio_items'] as $i => $item ) {
				$id = wp_insert_post(
					array(
						'post_type'    => 'sanctoria_portfolio',
						'post_status'  => 'publish',
						'post_title'   => sanitize_text_field( $item['title'] ),
						'post_excerpt' => sanitize_text_field( $item['excerpt'] ),
						'post_content' => wp_kses_post( $item['content'] ),
						'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( $i * HOUR_IN_SECONDS ) ),
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
				self::tag_post( $id, $site['id'] );
				if ( isset( $log['images'][ $item['image'] ] ) ) {
					set_post_thumbnail( $id, (int) $log['images'][ $item['image'] ] );
				}
				$term = self::term( 'sanctoria_portfolio_cat', sanitize_title( $item['category'] ), sanitize_text_field( $item['category'] ), $log );
				if ( $term ) {
					wp_set_object_terms( $id, array( $term ), 'sanctoria_portfolio_cat' );
				}
				if ( ! empty( $item['client'] ) ) {
					update_post_meta( $id, 'sanctoria_client', sanitize_text_field( $item['client'] ) );
				}
				if ( ! empty( $item['gallery'] ) ) {
					$gallery = array();
					foreach ( (array) $item['gallery'] as $name ) {
						if ( isset( $log['images'][ $name ] ) ) {
							$gallery[] = (int) $log['images'][ $name ];
						}
					}
					if ( $gallery ) {
						update_post_meta( $id, 'sanctoria_gallery', implode( ',', $gallery ) );
					}
				}
				if ( ! empty( $item['featured'] ) ) {
					update_post_meta( $id, 'sanctoria_featured', '1' );
				}
			}
		}

		// Blog posts (news, events, articles): plain block content, with a category and featured image.
		if ( ! empty( $data['posts'] ) ) {
			foreach ( $data['posts'] as $i => $item ) {
				$id = wp_insert_post(
					array(
						'post_type'    => 'post',
						'post_status'  => 'publish',
						'post_title'   => sanitize_text_field( $item['title'] ),
						'post_excerpt' => sanitize_text_field( isset( $item['excerpt'] ) ? $item['excerpt'] : '' ),
						'post_content' => wp_kses_post( isset( $item['content'] ) ? $item['content'] : '' ),
						'post_date'    => gmdate( 'Y-m-d H:i:s', time() - ( ( $i + 1 ) * DAY_IN_SECONDS ) ),
					),
					true
				);
				if ( is_wp_error( $id ) ) {
					continue;
				}
				self::tag_post( $id, $site['id'] );
				if ( ! empty( $item['image'] ) && isset( $log['images'][ $item['image'] ] ) ) {
					set_post_thumbnail( $id, (int) $log['images'][ $item['image'] ] );
				}
				if ( ! empty( $item['category'] ) ) {
					$term = self::term( 'category', sanitize_title( $item['category'] ), sanitize_text_field( $item['category'] ), $log );
					if ( $term ) {
						wp_set_post_categories( $id, array( $term ) );
					}
				}
			}
		}

		// Pages: create them first, then fill Elementor data so links between pages resolve.
		foreach ( $data['pages'] as $page ) {
			$id = wp_insert_post(
				array(
					'post_type'   => 'page',
					'post_status' => 'publish',
					'post_title'  => sanitize_text_field( $page['title'] ),
					'post_name'   => sanitize_title( 'home' === $page['slug'] ? $site['id'] . '-home' : $page['slug'] ),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				return $id;
			}
			self::tag_post( $id, $site['id'] );
			$log['pages'][ $page['slug'] ] = $id;
		}
		self::save_log( $log );

		foreach ( $data['pages'] as $page ) {
			$json = self::page_content( $site, $page, $use_cpt );
			if ( ! is_array( $json ) ) {
				continue;
			}
			$json = self::replace_placeholders( $json, $log );
			$json = self::filter_available_widgets( $json );
			$json = self::prepare_elements( $json );
			$id   = $log['pages'][ $page['slug'] ];
			update_post_meta( $id, '_elementor_edit_mode', 'builder' );
			update_post_meta( $id, '_elementor_template_type', 'wp-page' );
			update_post_meta( $id, '_elementor_version', defined( 'ELEMENTOR_VERSION' ) ? ELEMENTOR_VERSION : '3.0.0' );
			update_post_meta( $id, '_wp_page_template', 'elementor_header_footer' );
			update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $json ) ) );
		}

		$log['notes'] = array_merge( $log['notes'], $notes );
		/* translators: %d: number of pages. */
		$message = sprintf( _n( '%d page imported.', '%d pages imported.', count( $log['pages'] ), 'sanctoria-companion' ), count( $log['pages'] ) );
		return array(
			'message' => trim( $message . ' ' . implode( ' ', $notes ) ),
			'log'     => $log,
		);
	}

	/**
	 * Elementor data of one page: inline in site.json ("content", or "content_cpt" when the
	 * Portfolio post type is on), or in a file of its own ("file" / "file_cpt").
	 *
	 * @param array $site    Site.
	 * @param array $page    Page entry.
	 * @param bool  $use_cpt Whether portfolio items are imported.
	 * @return array|null
	 */
	protected static function page_content( $site, $page, $use_cpt ) {
		if ( $use_cpt && ! empty( $page['content_cpt'] ) && is_array( $page['content_cpt'] ) ) {
			return $page['content_cpt'];
		}
		if ( ! empty( $page['content'] ) && is_array( $page['content'] ) ) {
			return $page['content'];
		}
		$file = ( $use_cpt && ! empty( $page['file_cpt'] ) ) ? $page['file_cpt'] : ( isset( $page['file'] ) ? $page['file'] : '' );
		$path = $file ? self::file( $site, $file ) : '';
		$json = $path ? json_decode( (string) file_get_contents( $path ), true ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local bundled file.
		return is_array( $json ) ? $json : null;
	}

	/**
	 * Whether an Elementor widget type is registered on this site.
	 *
	 * @param string $type Widget type (for example sce-slides).
	 * @return bool
	 */
	protected static function widget_is_registered( $type ) {
		if ( ! $type || ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
			return false;
		}
		$types = \Elementor\Plugin::$instance->widgets_manager->get_widget_types();
		return isset( $types[ $type ] );
	}

	/**
	 * Drop widgets that are not registered (typically Pro widgets on a free install)
	 * and sections marked _sanctoria_requires / _sanctoria_requires_missing.
	 * Empty containers left behind are removed.
	 *
	 * @param mixed $node Elementor node or list.
	 * @return mixed
	 */
	protected static function filter_available_widgets( $node ) {
		if ( ! is_array( $node ) ) {
			return $node;
		}
		if ( $node && ! isset( $node['elType'] ) && array_keys( $node ) === range( 0, count( $node ) - 1 ) ) {
			$out = array();
			foreach ( $node as $el ) {
				$kept = self::filter_available_widgets( $el );
				if ( null !== $kept ) {
					$out[] = $kept;
				}
			}
			return $out;
		}
		if ( ! isset( $node['elType'] ) ) {
			return $node;
		}
		$settings = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array();
		if ( ! empty( $settings['_sanctoria_requires'] ) && ! self::widget_is_registered( (string) $settings['_sanctoria_requires'] ) ) {
			return null;
		}
		if ( ! empty( $settings['_sanctoria_requires_missing'] ) && self::widget_is_registered( (string) $settings['_sanctoria_requires_missing'] ) ) {
			return null;
		}
		unset( $settings['_sanctoria_requires'], $settings['_sanctoria_requires_missing'] );
		$node['settings'] = $settings;
		if ( 'widget' === $node['elType'] && ! empty( $node['widgetType'] ) && ! self::widget_is_registered( (string) $node['widgetType'] ) ) {
			return null;
		}
		if ( ! empty( $node['elements'] ) && is_array( $node['elements'] ) ) {
			$node['elements'] = self::filter_available_widgets( $node['elements'] );
			if ( 'widget' !== $node['elType'] && empty( $node['elements'] ) ) {
				return null;
			}
		}
		return $node;
	}

	/**
	 * Keep imported widgets on the theme palette in the editor as on the front end (the same
	 * treatment the section library gives inserted sections).
	 *
	 * @param mixed $node Elementor node or list.
	 * @return mixed
	 */
	protected static function prepare_elements( $node ) {
		if ( ! is_array( $node ) || ! function_exists( 'sanctoria_companion_sections_unset_global_defaults' ) ) {
			return $node;
		}
		if ( isset( $node['elType'] ) && 'widget' === $node['elType'] && ! empty( $node['widgetType'] ) ) {
			$node['settings'] = sanctoria_companion_sections_unset_global_defaults( (string) $node['widgetType'], isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : array() );
		}
		foreach ( $node as $key => $value ) {
			if ( is_array( $value ) && 'settings' !== $key ) {
				$node[ $key ] = self::prepare_elements( $value );
			}
		}
		return $node;
	}

	/**
	 * Replace {{img:x}}, {{imgid:x}}, {{page:x}}, {{term:x}}, {{shop}} and {{portfolio}} tokens.
	 *
	 * @param mixed $value Value.
	 * @param array $log   Log.
	 * @return mixed
	 */
	public static function replace_placeholders( $value, $log ) {
		if ( is_array( $value ) ) {
			foreach ( $value as $k => $v ) {
				$value[ $k ] = self::replace_placeholders( $v, $log );
			}
			return $value;
		}
		if ( ! is_string( $value ) || false === strpos( $value, '{{' ) ) {
			return $value;
		}
		if ( preg_match( '/^\{\{imgid:([a-z0-9-]+)\}\}$/', $value, $m ) ) {
			return isset( $log['images'][ $m[1] ] ) ? (int) $log['images'][ $m[1] ] : '';
		}
		// {{date:+N}}: N days from the import, at 10:00 site time (countdowns, event dates).
		$value = preg_replace_callback(
			'/\{\{date:\+(\d{1,3})\}\}/',
			function ( $m ) {
				return wp_date( 'Y-m-d', time() + (int) $m[1] * DAY_IN_SECONDS ) . ' 10:00';
			},
			$value
		);
		return preg_replace_callback(
			'/\{\{(img|page|term|shop|portfolio|blog)(?::([a-z0-9-]+))?\}\}/',
			function ( $m ) use ( $log ) {
				$key = isset( $m[2] ) ? $m[2] : '';
				switch ( $m[1] ) {
					case 'img':
						return isset( $log['images'][ $key ] ) ? (string) wp_get_attachment_image_url( $log['images'][ $key ], 'full' ) : '';
					case 'page':
						return isset( $log['pages'][ $key ] ) ? (string) get_permalink( $log['pages'][ $key ] ) : home_url( '/' );
					case 'term':
						foreach ( array( 'product_cat', 'sanctoria_portfolio_cat', 'category' ) as $tax ) {
							if ( isset( $log['terms'][ $tax . ':' . $key ] ) ) {
								$link = get_term_link( (int) $log['terms'][ $tax . ':' . $key ], $tax );
								return is_wp_error( $link ) ? home_url( '/' ) : $link;
							}
						}
						return home_url( '/' );
					case 'shop':
						return function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/' );
					case 'portfolio':
						$link = post_type_exists( 'sanctoria_portfolio' ) ? get_post_type_archive_link( 'sanctoria_portfolio' ) : '';
						return $link ? $link : home_url( '/' );
					case 'blog':
						$posts_page = (int) get_option( 'page_for_posts' );
						return $posts_page ? (string) get_permalink( $posts_page ) : home_url( '/?post_type=post' );
				}
				return '';
			},
			$value
		);
	}

	/**
	 * Apply Customizer (theme mod) settings, keeping a backup.
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array
	 */
	protected static function step_customizer( $site, $data, $log, $options ) {
		if ( empty( $options['customizer'] ) || empty( $data['customizer'] ) ) {
			return array(
				'message' => __( 'Skipped.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		if ( isset( $log['backup']['theme_mods'] ) ) {
			return array(
				'message' => __( 'Settings already applied.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		$applied                     = self::apply_theme_mods( $data['customizer'] );
		$log['backup']['theme_mods'] = $applied['backup'];
		$log['applied_mods']         = $applied['values'];
		return array(
			/* translators: %d: number of settings. */
			'message' => sprintf( _n( '%d setting applied.', '%d settings applied.', count( $applied['values'] ), 'sanctoria-companion' ), count( $applied['values'] ) ),
			'log'     => $log,
		);
	}

	/**
	 * Set Sanctoria theme mods after validating them against the theme's option registry.
	 *
	 * @param array $mods Mods keyed by full theme mod name (sanctoria_*).
	 * @return array backup (previous values, null when unset) and values (what was set).
	 */
	public static function apply_theme_mods( $mods ) {
		$backup  = array();
		$values  = array();
		$current = get_theme_mods();
		$current = is_array( $current ) ? $current : array();
		$known   = function_exists( 'sanctoria_options' ) ? sanctoria_options() : array();
		foreach ( (array) $mods as $key => $value ) {
			$key = sanitize_key( $key );
			if ( 0 !== strpos( $key, 'sanctoria_' ) ) {
				continue;
			}
			$short = substr( $key, strlen( 'sanctoria_' ) );
			if ( ! isset( $known[ $short ] ) || ! function_exists( 'sanctoria_sanitize_option_value' ) ) {
				continue;
			}
			$clean          = sanctoria_sanitize_option_value( $short, $value );
			$backup[ $key ] = array_key_exists( $key, $current ) ? $current[ $key ] : null;
			set_theme_mod( $key, $clean );
			$values[ $key ] = $clean;
		}
		return array(
			'backup' => $backup,
			'values' => $values,
		);
	}

	/**
	 * Apply Elementor kit (global colors, fonts, container width).
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array
	 */
	protected static function step_elementor( $site, $data, $log, $options ) {
		if ( empty( $options['elementor'] ) || empty( $data['kit'] ) || ! did_action( 'elementor/loaded' ) ) {
			return array(
				'message' => __( 'Skipped.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		if ( isset( $log['backup']['kit'] ) ) {
			return array(
				'message' => __( 'Global settings already applied.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		$kit_id = (int) get_option( 'elementor_active_kit' );
		if ( ! $kit_id || ! get_post( $kit_id ) ) {
			if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->kits_manager ) && method_exists( \Elementor\Plugin::$instance->kits_manager, 'create_default' ) ) {
				$kit_id = (int) \Elementor\Plugin::$instance->kits_manager->create_default();
				update_option( 'elementor_active_kit', $kit_id );
			}
		}
		if ( ! $kit_id ) {
			return new WP_Error( 'sanctoria_kit', __( 'The Elementor kit could not be found.', 'sanctoria-companion' ) );
		}
		$existed  = metadata_exists( 'post', $kit_id, '_elementor_page_settings' );
		$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
		$settings = is_array( $settings ) ? $settings : array();
		$backup   = array();
		foreach ( $data['kit'] as $key => $value ) {
			$key              = sanitize_key( $key );
			$backup[ $key ]   = array_key_exists( $key, $settings ) ? $settings[ $key ] : null;
			$settings[ $key ] = $value;
		}
		update_post_meta( $kit_id, '_elementor_page_settings', wp_slash( $settings ) );
		$log['backup']['kit'] = array(
			'id'       => $kit_id,
			'settings' => $backup,
			'applied'  => $data['kit'],
			'existed'  => $existed,
		);
		self::clear_elementor_cache();
		return array(
			'message' => __( 'Global colors and fonts applied.', 'sanctoria-companion' ),
			'log'     => $log,
		);
	}

	/**
	 * Current sidebar map, without the option's array_version key.
	 *
	 * @return array
	 */
	protected static function sidebars_widgets() {
		$sidebars = get_option( 'sidebars_widgets', array() );
		if ( ! is_array( $sidebars ) ) {
			$sidebars = array();
		}
		unset( $sidebars['array_version'] );
		return $sidebars;
	}

	/**
	 * Add footer widgets (only into empty widget areas) and the demo menu.
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array
	 */
	protected static function step_widgets( $site, $data, $log, $options ) {
		if ( empty( $options['widgets'] ) ) {
			return array(
				'message' => __( 'Skipped.', 'sanctoria-companion' ),
				'log'     => $log,
			);
		}
		$messages = array();

		if ( ! empty( $data['widgets'] ) && empty( $log['widgets'] ) ) {
			$sidebars = self::sidebars_widgets();
			$blocks   = get_option( 'widget_block', array() );
			$blocks   = is_array( $blocks ) ? $blocks : array();
			$next     = max( array_merge( array( 1 ), array_filter( array_keys( $blocks ), 'is_int' ) ) ) + 1;
			$kept     = array();
			foreach ( $data['widgets'] as $sidebar => $items ) {
				$sidebar = sanitize_key( $sidebar );
				if ( ! is_registered_sidebar( $sidebar ) ) {
					continue;
				}
				if ( ! empty( $sidebars[ $sidebar ] ) ) {
					$kept[] = $sidebar;
					continue;
				}
				$sidebars[ $sidebar ] = array();
				foreach ( (array) $items as $html ) {
					$blocks[ $next ]        = array( 'content' => wp_kses_post( $html ) );
					$sidebars[ $sidebar ][] = 'block-' . $next;
					$log['widgets'][]       = $next;
					++$next;
				}
			}
			$blocks['_multiwidget'] = 1;
			update_option( 'widget_block', $blocks );
			wp_set_sidebars_widgets( $sidebars );
			$messages[] = $kept ? __( 'Widgets added to empty footer areas; areas that already had widgets were left as they were.', 'sanctoria-companion' ) : __( 'Footer widgets added.', 'sanctoria-companion' );
		}

		if ( ! empty( $data['menu'] ) && empty( $log['menus'] ) && ! empty( $log['pages'] ) ) {
			$name = sanitize_text_field( $data['menu']['name'] );
			$base = $name;
			$i    = 2;
			while ( wp_get_nav_menu_object( $name ) ) {
				$name = $base . ' ' . $i;
				++$i;
			}
			$menu_id = wp_create_nav_menu( $name );
			if ( ! is_wp_error( $menu_id ) ) {
				update_term_meta( $menu_id, self::META, $site['id'] );
				$log['menus'][] = (int) $menu_id;
				foreach ( (array) $data['menu']['items'] as $item ) {
					self::add_menu_item( $menu_id, $item, $log );
				}
				$locations                           = get_theme_mod( 'nav_menu_locations', array() );
				$locations                           = is_array( $locations ) ? $locations : array();
				$log['backup']['nav_menu_locations'] = $locations;
				$locations['primary']                = (int) $menu_id;
				$locations['footer']                 = (int) $menu_id;
				set_theme_mod( 'nav_menu_locations', $locations );
				$messages[] = __( 'Menu created and set as the primary menu.', 'sanctoria-companion' );
			}
		}

		if ( ! empty( $data['header_footer'] ) && function_exists( 'sanctoria_companion_hf_sanitize' ) && empty( $log['header_footer'] ) ) {
			if ( ! isset( $log['backup']['header_footer'] ) ) {
				$log['backup']['header_footer'] = get_option( SANCTORIA_COMPANION_HF_OPTION, null );
			}
			$hf = self::replace_placeholders( $data['header_footer'], $log );
			if ( function_exists( 'sanctoria_companion_hf_defaults' ) && is_array( $hf ) ) {
				$hf = array_replace_recursive( sanctoria_companion_hf_defaults(), $hf );
			}
			update_option( SANCTORIA_COMPANION_HF_OPTION, sanctoria_companion_hf_sanitize( is_array( $hf ) ? $hf : array() ), true );
			// Remember exactly what was saved, so removing the demo only restores the old layout while this one is unchanged.
			$log['applied']['header_footer'] = get_option( SANCTORIA_COMPANION_HF_OPTION, null );
			$log['header_footer']            = true;
			$messages[]                      = __( 'Header and footer builder layout applied.', 'sanctoria-companion' );
		}

		return array(
			'message' => $messages ? implode( ' ', $messages ) : __( 'Nothing to add.', 'sanctoria-companion' ),
			'log'     => $log,
		);
	}

	/**
	 * Add one menu item from a reference string or an array (title, mega settings, children).
	 *
	 * @param int          $menu_id Menu.
	 * @param string|array $ref     "page:slug", "term:slug", "shop", "portfolio", or an array.
	 * @param array        $log     Log.
	 * @param int          $parent_id Parent item id.
	 * @return int Item id, or 0.
	 */
	protected static function add_menu_item( $menu_id, $ref, $log, $parent_id = 0 ) {
		$meta     = array();
		$children = array();
		$title    = '';
		$url      = '';
		if ( is_array( $ref ) ) {
			$meta     = isset( $ref['mega'] ) && is_array( $ref['mega'] ) ? $ref['mega'] : array();
			$children = isset( $ref['children'] ) ? (array) $ref['children'] : array();
			$title    = isset( $ref['title'] ) ? sanitize_text_field( $ref['title'] ) : '';
			$url      = isset( $ref['url'] ) ? (string) $ref['url'] : '';
			$ref      = isset( $ref['item'] ) ? (string) $ref['item'] : '';
		}
		if ( ! is_string( $ref ) || '' === $ref ) {
			return 0;
		}
		$parts = explode( ':', $ref, 2 );
		$args  = array( 'menu-item-status' => 'publish' );
		if ( $parent_id ) {
			$args['menu-item-parent-id'] = (int) $parent_id;
		}
		if ( $title ) {
			$args['menu-item-title'] = $title;
		}
		if ( 'page' === $parts[0] && isset( $log['pages'][ $parts[1] ] ) ) {
			$args += array(
				'menu-item-object-id' => (int) $log['pages'][ $parts[1] ],
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
			);
		} elseif ( 'shop' === $parts[0] && function_exists( 'wc_get_page_id' ) && wc_get_page_id( 'shop' ) > 0 ) {
			$args += array(
				'menu-item-object-id' => wc_get_page_id( 'shop' ),
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
			);
		} elseif ( 'term' === $parts[0] ) {
			foreach ( array( 'product_cat', 'sanctoria_portfolio_cat', 'category' ) as $tax ) {
				if ( isset( $log['terms'][ $tax . ':' . $parts[1] ] ) ) {
					$args += array(
						'menu-item-object-id' => (int) $log['terms'][ $tax . ':' . $parts[1] ],
						'menu-item-object'    => $tax,
						'menu-item-type'      => 'taxonomy',
					);
					break;
				}
			}
		} elseif ( 'portfolio' === $parts[0] && post_type_exists( 'sanctoria_portfolio' ) ) {
			$args += array(
				'menu-item-title'  => $title ? $title : __( 'Portfolio', 'sanctoria-companion' ),
				'menu-item-url'    => get_post_type_archive_link( 'sanctoria_portfolio' ),
				'menu-item-object' => 'sanctoria_portfolio',
				'menu-item-type'   => 'post_type_archive',
			);
		} elseif ( 'custom' === $parts[0] ) {
			$resolved = $url ? self::replace_placeholders( $url, $log ) : '#';
			$args    += array(
				'menu-item-type'  => 'custom',
				'menu-item-url'   => esc_url_raw( is_string( $resolved ) ? $resolved : '#' ),
				'menu-item-title' => $title ? $title : $ref,
			);
		}
		$id = 0;
		if ( count( $args ) > 1 ) {
			$id = (int) wp_update_nav_menu_item( $menu_id, 0, $args );
		}
		if ( $id && $meta && defined( 'SANCTORIA_COMPANION_MEGA_META' ) && function_exists( 'sanctoria_companion_mega_settings' ) ) {
			$saved = sanctoria_companion_mega_settings( $id );
			if ( ! empty( $meta['enabled'] ) ) {
				$saved['enabled'] = true;
			}
			if ( ! empty( $meta['columns'] ) ) {
				$saved['columns'] = max( 2, min( 6, (int) $meta['columns'] ) );
			}
			if ( isset( $meta['icon'] ) ) {
				$saved['icon'] = sanitize_text_field( $meta['icon'] );
			}
			update_post_meta( $id, SANCTORIA_COMPANION_MEGA_META, $saved );
			// The front-end mega menu stylesheet only loads once this flag is set (as when saving in Appearance > Menus).
			update_option( 'sanctoria_companion_mega_used', 1, true );
		}
		foreach ( $children as $child ) {
			self::add_menu_item( $menu_id, $child, $log, $id );
		}
		return $id;
	}

	/**
	 * Set the front page and finish.
	 *
	 * @param array $site    Site.
	 * @param array $data    Data.
	 * @param array $log     Log.
	 * @param array $options Options.
	 * @return array
	 */
	protected static function step_finish( $site, $data, $log, $options ) {
		$front = '';
		$posts = '';
		foreach ( $data['pages'] as $page ) {
			if ( ! empty( $page['front'] ) ) {
				$front = $page['slug'];
			}
			if ( ! empty( $page['posts_page'] ) ) {
				$posts = $page['slug'];
			}
		}
		// The news page lists the blog posts, only while no posts page is set yet.
		if ( ! empty( $options['front_page'] ) && $posts && isset( $log['pages'][ $posts ] ) && ! get_post( (int) get_option( 'page_for_posts' ) ) ) {
			$log['backup']['posts_page'] = (int) get_option( 'page_for_posts' );
			update_option( 'page_for_posts', (int) $log['pages'][ $posts ] );
		}
		if ( ! empty( $options['front_page'] ) && $front && isset( $log['pages'][ $front ] ) ) {
			$log['backup']['front'] = array(
				'show_on_front' => get_option( 'show_on_front' ),
				'page_on_front' => (int) get_option( 'page_on_front' ),
			);
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $log['pages'][ $front ] );
		}
		if ( ! empty( $data['options'] ) && is_array( $data['options'] ) ) {
			$allowed = array( 'sanctoria_companion_wishlist_page' );
			if ( ! isset( $log['backup']['options'] ) ) {
				$log['backup']['options'] = array();
			}
			foreach ( $data['options'] as $key => $value ) {
				$key = sanitize_key( $key );
				if ( ! in_array( $key, $allowed, true ) ) {
					continue;
				}
				if ( is_string( $value ) && 0 === strpos( $value, 'page:' ) ) {
					$slug  = substr( $value, 5 );
					$value = isset( $log['pages'][ $slug ] ) ? (int) $log['pages'][ $slug ] : 0;
				}
				if ( ! array_key_exists( $key, $log['backup']['options'] ) ) {
					$log['backup']['options'][ $key ] = get_option( $key, null );
				}
				update_option( $key, $value );
				$log['applied']['options'][ $key ] = get_option( $key, null );
			}
		}

		self::clear_elementor_cache();
		$log['complete'] = true;
		$log['finished'] = time();

		/**
		 * Fires after a starter site import finishes.
		 *
		 * @param array $site Site entry.
		 * @param array $log  Import log.
		 */
		do_action( 'sanctoria_companion_after_import', $site, $log );

		return array(
			'message' => __( 'Import complete.', 'sanctoria-companion' ),
			'log'     => $log,
			'url'     => home_url( '/' ),
		);
	}

	/**
	 * Clear Elementor's generated CSS.
	 */
	public static function clear_elementor_cache() {
		if ( class_exists( '\Elementor\Plugin' ) && isset( \Elementor\Plugin::$instance->files_manager ) ) {
			\Elementor\Plugin::$instance->files_manager->clear_cache();
		}
	}

	/**
	 * Remove everything the importer created and restore settings that were not changed since.
	 *
	 * @return array|WP_Error Summary counts.
	 */
	public static function remove() {
		$log = self::get_log();

		$removed = array(
			'posts' => 0,
			'terms' => 0,
			'menus' => 0,
			'kept'  => array(),
		);

		// Posts, pages, products, portfolio items and attachments tagged by the importer.
		global $wpdb;
		// Direct lookup so cleanup is not affected by front-end query filters.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Admin-only cleanup of importer-tagged posts, not a front-end query.
		$ids = $wpdb->get_col( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = %s", self::META ) );
		$ids = array_map( 'absint', $ids );
		foreach ( $ids as $id ) {
			if ( '' === (string) get_post_meta( $id, self::META, true ) ) {
				continue;
			}
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( $id, true );
			} else {
				wp_delete_post( $id, true );
			}
			++$removed['posts'];
		}

		// Menu locations that pointed at a removed menu.
		if ( isset( $log['backup']['nav_menu_locations'] ) ) {
			$locations = get_theme_mod( 'nav_menu_locations', array() );
			$locations = is_array( $locations ) ? $locations : array();
			foreach ( $locations as $location => $menu_id ) {
				if ( in_array( (int) $menu_id, array_map( 'intval', (array) $log['menus'] ), true ) && isset( $log['backup']['nav_menu_locations'] ) ) {
					if ( isset( $log['backup']['nav_menu_locations'][ $location ] ) ) {
						$locations[ $location ] = $log['backup']['nav_menu_locations'][ $location ];
					} else {
						unset( $locations[ $location ] );
					}
				}
			}
			set_theme_mod( 'nav_menu_locations', $locations );
		}

		// Menus and terms created by the importer.
		$terms = get_terms(
			array(
				'taxonomy'   => array_values( array_filter( array( 'nav_menu', 'product_cat', 'sanctoria_portfolio_cat', 'category' ), 'taxonomy_exists' ) ),
				'hide_empty' => false,
				'meta_key'   => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Admin-only cleanup.
			)
		);
		if ( ! is_wp_error( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( 'nav_menu' === $term->taxonomy ) {
					wp_delete_nav_menu( $term->term_id );
					++$removed['menus'];
				} else {
					wp_delete_term( $term->term_id, $term->taxonomy );
					++$removed['terms'];
				}
			}
		}

		// Widgets added by the importer.
		if ( ! empty( $log['widgets'] ) ) {
			$blocks   = get_option( 'widget_block', array() );
			$sidebars = self::sidebars_widgets();
			foreach ( $log['widgets'] as $n ) {
				unset( $blocks[ $n ] );
				foreach ( $sidebars as $sidebar => $widgets ) {
					if ( is_array( $widgets ) ) {
						$sidebars[ $sidebar ] = array_values( array_diff( $widgets, array( 'block-' . $n ) ) );
					}
				}
			}
			update_option( 'widget_block', $blocks );
			wp_set_sidebars_widgets( $sidebars );
		}

		// Theme mods: restore only values that still match what the import set.
		if ( isset( $log['backup']['theme_mods'] ) && is_array( $log['backup']['theme_mods'] ) ) {
			foreach ( $log['backup']['theme_mods'] as $key => $old ) {
				$set = isset( $log['applied_mods'][ $key ] ) ? $log['applied_mods'][ $key ] : null;
				if ( get_theme_mod( $key ) !== $set ) {
					continue;
				}
				if ( null === $old ) {
					remove_theme_mod( $key );
				} else {
					set_theme_mod( $key, $old );
				}
			}
		}

		// Elementor kit: restore keys the import set.
		if ( ! empty( $log['backup']['kit']['id'] ) ) {
			$kit_id   = (int) $log['backup']['kit']['id'];
			$settings = get_post_meta( $kit_id, '_elementor_page_settings', true );
			if ( is_array( $settings ) ) {
				$applied = isset( $log['backup']['kit']['applied'] ) ? (array) $log['backup']['kit']['applied'] : array();
				foreach ( (array) $log['backup']['kit']['settings'] as $key => $old ) {
					if ( ! isset( $settings[ $key ], $applied[ $key ] ) || $settings[ $key ] != $applied[ $key ] ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- Compare nested arrays by value.
						continue;
					}
					if ( null === $old ) {
						unset( $settings[ $key ] );
					} else {
						$settings[ $key ] = $old;
					}
				}
				if ( ! $settings && isset( $log['backup']['kit']['existed'] ) && ! $log['backup']['kit']['existed'] ) {
					delete_post_meta( $kit_id, '_elementor_page_settings' );
				} else {
					update_post_meta( $kit_id, '_elementor_page_settings', wp_slash( $settings ) );
				}
			}
		}

		// Header and footer layout: put the previous layout back only while the
		// layout is still exactly the one the import saved. If it was edited
		// after the import (or the import log predates this check), it is kept.
		if ( defined( 'SANCTORIA_COMPANION_HF_OPTION' ) && isset( $log['backup'] ) && array_key_exists( 'header_footer', $log['backup'] ) ) {
			if ( isset( $log['applied'] ) && array_key_exists( 'header_footer', $log['applied'] ) && get_option( SANCTORIA_COMPANION_HF_OPTION, null ) === $log['applied']['header_footer'] ) {
				$old = $log['backup']['header_footer'];
				if ( null === $old || false === $old ) {
					delete_option( SANCTORIA_COMPANION_HF_OPTION );
				} else {
					update_option( SANCTORIA_COMPANION_HF_OPTION, $old, true );
				}
			} else {
				$removed['kept'][] = 'header_footer';
			}
		}
		// Other options the import set: same rule, restored only while unchanged.
		if ( ! empty( $log['backup']['options'] ) && is_array( $log['backup']['options'] ) ) {
			foreach ( $log['backup']['options'] as $key => $old ) {
				$key = sanitize_key( $key );
				if ( ! isset( $log['applied']['options'] ) || ! array_key_exists( $key, $log['applied']['options'] ) || get_option( $key, null ) !== $log['applied']['options'][ $key ] ) {
					$removed['kept'][] = $key;
					continue;
				}
				if ( null === $old || false === $old ) {
					delete_option( $key );
				} else {
					update_option( $key, $old );
				}
			}
		}

		// Front page, if it was a removed demo page.
		if ( isset( $log['backup']['posts_page'] ) && ! get_post( (int) get_option( 'page_for_posts' ) ) ) {
			update_option( 'page_for_posts', (int) $log['backup']['posts_page'] );
		}
		if ( isset( $log['backup']['front'] ) && ! get_post( (int) get_option( 'page_on_front' ) ) ) {
			update_option( 'show_on_front', $log['backup']['front']['show_on_front'] );
			update_option( 'page_on_front', (int) $log['backup']['front']['page_on_front'] );
		}

		delete_option( self::LOG );
		self::clear_elementor_cache();

		/**
		 * Fires after an imported starter site is removed.
		 *
		 * @param array $log     The import log that was removed.
		 * @param array $removed Counts.
		 */
		do_action( 'sanctoria_companion_after_remove', $log, $removed );

		return $removed;
	}
}
