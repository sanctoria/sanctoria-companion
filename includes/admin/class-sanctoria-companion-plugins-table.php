<?php
/**
 * List table for the Recommended Plugins screen.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

/**
 * Recommended plugins table with views (All, To Install, Update Available, Active) and bulk actions.
 */
class Sanctoria_Companion_Plugins_Table extends WP_List_Table {

	/**
	 * All rows before view filtering.
	 *
	 * @var array
	 */
	protected $all = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'sanctoria-plugin',
				'plural'   => 'sanctoria-plugins',
				'ajax'     => false,
			)
		);
	}

	/**
	 * Current view.
	 *
	 * @return string
	 */
	protected function current_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- View switch only.
		$view = isset( $_GET['view'] ) ? sanitize_key( wp_unslash( $_GET['view'] ) ) : 'all';
		return in_array( $view, array( 'all', 'install', 'update', 'active' ), true ) ? $view : 'all';
	}

	/**
	 * Whether a row belongs to a view.
	 *
	 * @param array  $item Row.
	 * @param string $view View.
	 * @return bool
	 */
	protected function in_view( $item, $view ) {
		switch ( $view ) {
			case 'install':
				return 'missing' === $item['state'];
			case 'update':
				return 'update' === $item['state'];
			case 'active':
				return 'active' === $item['state'] || ( 'update' === $item['state'] && is_plugin_active( $item['file'] ) );
		}
		return true;
	}

	/**
	 * Load rows.
	 */
	public function prepare_items() {
		$this->all             = sanctoria_companion_recommended_plugins();
		$view                  = $this->current_view();
		$this->items           = array_values(
			array_filter(
				$this->all,
				function ( $item ) use ( $view ) {
					return $this->in_view( $item, $view );
				}
			)
		);
		$this->_column_headers = array( $this->get_columns(), array(), array() );
	}

	/**
	 * Columns.
	 *
	 * @return array
	 */
	public function get_columns() {
		return array(
			'cb'      => '<input type="checkbox">',
			'name'    => __( 'Plugin', 'sanctoria-companion' ),
			'source'  => __( 'Source', 'sanctoria-companion' ),
			'version' => __( 'Version', 'sanctoria-companion' ),
			'status'  => __( 'Status', 'sanctoria-companion' ),
			'actions' => '<span class="screen-reader-text">' . esc_html__( 'Actions', 'sanctoria-companion' ) . '</span>',
		);
	}

	/**
	 * Views.
	 *
	 * @return array
	 */
	protected function get_views() {
		$labels  = array(
			/* translators: %s: count. */
			'all'     => _nx_noop( 'All <span class="count">(%s)</span>', 'All <span class="count">(%s)</span>', 'plugins', 'sanctoria-companion' ),
			/* translators: %s: count. */
			'install' => _nx_noop( 'To Install <span class="count">(%s)</span>', 'To Install <span class="count">(%s)</span>', 'plugins', 'sanctoria-companion' ),
			/* translators: %s: count. */
			'update'  => _nx_noop( 'Update Available <span class="count">(%s)</span>', 'Update Available <span class="count">(%s)</span>', 'plugins', 'sanctoria-companion' ),
			/* translators: %s: count. */
			'active'  => _nx_noop( 'Active <span class="count">(%s)</span>', 'Active <span class="count">(%s)</span>', 'plugins', 'sanctoria-companion' ),
		);
		$current = $this->current_view();
		$views   = array();
		foreach ( $labels as $view => $noop ) {
			$count = count(
				array_filter(
					$this->all,
					function ( $item ) use ( $view ) {
						return $this->in_view( $item, $view );
					}
				)
			);
			if ( 'all' !== $view && ! $count ) {
				continue;
			}
			$views[ $view ] = sprintf(
				'<a href="%1$s"%2$s>%3$s</a>',
				esc_url( sanctoria_companion_admin_url( 'plugins', 'all' === $view ? array() : array( 'view' => $view ) ) ),
				$current === $view ? ' class="current" aria-current="page"' : '',
				sprintf( translate_nooped_plural( $noop, $count, 'sanctoria-companion' ), number_format_i18n( $count ) )
			);
		}
		return $views;
	}

	/**
	 * Bulk actions the user may run.
	 *
	 * @return array
	 */
	protected function get_bulk_actions() {
		$actions = array();
		if ( current_user_can( 'install_plugins' ) ) {
			$actions['sc-install'] = __( 'Install', 'sanctoria-companion' );
		}
		if ( current_user_can( 'activate_plugins' ) ) {
			$actions['sc-activate'] = __( 'Activate', 'sanctoria-companion' );
		}
		if ( current_user_can( 'update_plugins' ) ) {
			$actions['sc-update'] = __( 'Update', 'sanctoria-companion' );
		}
		return $actions;
	}

	/**
	 * Checkbox (only rows with something to do).
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_cb( $item ) {
		if ( ! in_array( $item['state'], array( 'missing', 'inactive', 'update' ), true ) ) {
			return '';
		}
		return sprintf(
			'<label class="screen-reader-text" for="sc-plugin-%1$s">%2$s</label><input type="checkbox" id="sc-plugin-%1$s" name="sanctoria_plugins[]" value="%1$s">',
			esc_attr( $item['slug'] ),
			/* translators: %s: plugin name. */
			esc_html( sprintf( __( 'Select %s', 'sanctoria-companion' ), $item['name'] ) )
		);
	}

	/**
	 * Name and description.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_name( $item ) {
		$badge = '';
		if ( $item['brand'] && ! sanctoria_companion_is_white_label() ) {
			$badge = ' <span class="sc-badge sc-badge--brand">Sanctoria</span>';
		}
		if ( $item['pro'] && ! sanctoria_companion_is_white_label() ) {
			$badge .= ' <span class="sc-badge sc-badge--pro">' . esc_html__( 'Pro', 'sanctoria-companion' ) . '</span>';
		}
		if ( $item['required'] ) {
			$badge .= ' <span class="sc-badge sc-badge--soon">' . esc_html__( 'Required for templates', 'sanctoria-companion' ) . '</span>';
		}
		return '<strong>' . esc_html( $item['name'] ) . '</strong>' . $badge . '<p class="sc-plugin-desc">' . esc_html( $item['description'] ) . '</p>';
	}

	/**
	 * Source.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_source( $item ) {
		if ( $item['wporg'] ) {
			return esc_html__( 'WordPress.org', 'sanctoria-companion' );
		}
		if ( $item['pro'] ) {
			return esc_html__( 'Premium', 'sanctoria-companion' );
		}
		return sanctoria_companion_is_white_label() ? esc_html__( 'Theme author', 'sanctoria-companion' ) : 'Sanctoria';
	}

	/**
	 * Installed and latest version.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_version( $item ) {
		$out = '';
		if ( $item['file'] ) {
			$data = get_plugins();
			$out  = isset( $data[ $item['file'] ]['Version'] ) ? esc_html( $data[ $item['file'] ]['Version'] ) : '';
			if ( 'update' === $item['state'] ) {
				$updates = get_site_transient( 'update_plugins' );
				$new     = isset( $updates->response[ $item['file'] ]->new_version ) ? $updates->response[ $item['file'] ]->new_version : '';
				/* translators: %s: version. */
				$out .= '<span class="sc-update">' . esc_html( sprintf( __( '%s available', 'sanctoria-companion' ), $new ) ) . '</span>';
			}
		} elseif ( 'missing' === $item['state'] ) {
			$latest = sanctoria_companion_wporg_version( $item['slug'] );
			/* translators: %s: version. */
			$out = $latest ? esc_html( sprintf( __( 'Latest: %s', 'sanctoria-companion' ), $latest ) ) : '—';
		}
		return $out ? $out : '—';
	}

	/**
	 * Status.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_status( $item ) {
		$labels = array(
			'active'   => array( 'ok', __( 'Active', 'sanctoria-companion' ) ),
			'update'   => array( 'warn', __( 'Update available', 'sanctoria-companion' ) ),
			'inactive' => array( 'warn', __( 'Installed, not active', 'sanctoria-companion' ) ),
			'missing'  => array( 'muted', __( 'Not installed', 'sanctoria-companion' ) ),
			'soon'     => array( 'muted', __( 'Coming soon', 'sanctoria-companion' ) ),
			'pro'      => array( 'muted', __( 'Premium add-on', 'sanctoria-companion' ) ),
		);
		$label  = $labels[ $item['state'] ];
		return '<span class="sc-state--' . esc_attr( $label[0] ) . '">' . esc_html( $label[1] ) . '</span>';
	}

	/**
	 * Row action button.
	 *
	 * @param array $item Row.
	 * @return string
	 */
	protected function column_actions( $item ) {
		$name = '<span class="screen-reader-text"> ' . esc_html( $item['name'] ) . '</span>';
		switch ( $item['state'] ) {
			case 'missing':
				return current_user_can( 'install_plugins' ) ? '<a class="button button-primary" href="' . esc_url( sanctoria_companion_plugin_row_url( 'install', $item['slug'] ) ) . '">' . esc_html__( 'Install', 'sanctoria-companion' ) . $name . '</a>' : '';
			case 'inactive':
				return current_user_can( 'activate_plugins' ) ? '<a class="button button-primary" href="' . esc_url( sanctoria_companion_plugin_row_url( 'activate', $item['slug'] ) ) . '">' . esc_html__( 'Activate', 'sanctoria-companion' ) . $name . '</a>' : '';
			case 'update':
				return current_user_can( 'update_plugins' ) ? '<a class="button" href="' . esc_url( sanctoria_companion_plugin_row_url( 'update', $item['slug'] ) ) . '">' . esc_html__( 'Update', 'sanctoria-companion' ) . $name . '</a>' : '';
			case 'soon':
			case 'pro':
				if ( $item['url'] && ! sanctoria_companion_is_white_label() ) {
					return '<a class="button" href="' . esc_url( $item['url'] ) . '" target="_blank" rel="noopener">' . esc_html__( 'Learn more', 'sanctoria-companion' ) . $name . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'sanctoria-companion' ) . '</span></a>';
				}
				return '';
		}
		return '';
	}

	/**
	 * Empty message.
	 */
	public function no_items() {
		esc_html_e( 'Nothing here. All recommended plugins in this view are taken care of.', 'sanctoria-companion' );
	}
}
