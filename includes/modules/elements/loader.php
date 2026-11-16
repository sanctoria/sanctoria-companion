<?php
/**
 * Free Sanctoria Elements widgets: category, assets and registration.
 *
 * Pro (Sanctoria Companion Pro) adds more widgets to the same panel category.
 *
 * @package Sanctoria_Companion
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Panel category shared with Pro.
 */
const SANCTORIA_COMPANION_ELEMENTS_CATEGORY = 'sanctoria-elements';

/**
 * Free widgets: slug => class.
 *
 * @return array slug => array( class, file ).
 */
function sanctoria_companion_widgets() {
	$dir     = SANCTORIA_COMPANION_DIR . 'includes/modules/elements/widgets/';
	$widgets = array(
		'breadcrumbs'       => 'Sanctoria_Companion_Widget_Breadcrumbs',
		'tabs'              => 'Sanctoria_Companion_Widget_Tabs',
		'accordion'         => 'Sanctoria_Companion_Widget_Accordion',
		'progress-bar'      => 'Sanctoria_Companion_Widget_Progress_Bar',
		'timeline'          => 'Sanctoria_Companion_Widget_Timeline',
		'animated-headline' => 'Sanctoria_Companion_Widget_Animated_Headline',
		'before-after'      => 'Sanctoria_Companion_Widget_Before_After',
		'icon-list'         => 'Sanctoria_Companion_Widget_Icon_List',
		'info-box'          => 'Sanctoria_Companion_Widget_Info_Box',
		'call-to-action'    => 'Sanctoria_Companion_Widget_Call_To_Action',
		'counter'           => 'Sanctoria_Companion_Widget_Counter',
		'social-icons'      => 'Sanctoria_Companion_Widget_Social_Icons',
		'team-member'       => 'Sanctoria_Companion_Widget_Team_Member',
		'alert'             => 'Sanctoria_Companion_Widget_Alert',
		'map'               => 'Sanctoria_Companion_Widget_Map',
		'star-rating'       => 'Sanctoria_Companion_Widget_Star_Rating',
	);
	$out     = array();
	foreach ( $widgets as $slug => $class ) {
		$out[ $slug ] = array(
			'class' => $class,
			'file'  => $dir . 'class-sanctoria-companion-widget-' . $slug . '.php',
		);
	}
	/**
	 * Filter the free Sanctoria Elements widgets.
	 *
	 * @param array $out slug => array( class, file ).
	 */
	return apply_filters( 'sanctoria_companion_widgets', $out );
}

/**
 * Element names of the free widgets (sce-...). Pro's editor lock leaves these unlocked.
 *
 * @return string[]
 */
function sanctoria_companion_free_widget_names() {
	return array_map(
		function ( $slug ) {
			return 'sce-' . $slug;
		},
		array_keys( sanctoria_companion_widgets() )
	);
}

/**
 * Panel category title.
 *
 * @return string
 */
function sanctoria_companion_elements_category_title() {
	return sanctoria_companion_is_white_label() ? __( 'Theme Elements', 'sanctoria-companion' ) : __( 'Sanctoria Elements', 'sanctoria-companion' );
}

/**
 * Register the category (Pro replaces it with its own definition at priority 10).
 *
 * @param array $categories Categories.
 * @return array
 */
function sanctoria_companion_elements_category( $categories ) {
	$categories[ SANCTORIA_COMPANION_ELEMENTS_CATEGORY ] = array(
		'title' => sanctoria_companion_elements_category_title(),
		'icon'  => 'eicon-apps',
	);
	return $categories;
}
add_filter( 'sanctoria_companion_elementor_categories', 'sanctoria_companion_elements_category', 5 );

/**
 * Place the category after Elementor's Basic group when Pro is not doing it.
 *
 * @param \Elementor\Elements_Manager $manager Elements manager.
 */
function sanctoria_companion_elements_reorder( $manager ) {
	if ( function_exists( 'sanctoria_pro_reorder_category' ) ) {
		return;
	}
	$slug = SANCTORIA_COMPANION_ELEMENTS_CATEGORY;
	// phpcs:disable PHPCompatibility.FunctionDeclarations.NewClosure.ThisFoundOutsideClass -- Closure is bound to the manager below.
	$reorder = function () use ( $slug ) {
		if ( ! is_array( $this->categories ) || ! isset( $this->categories[ $slug ] ) || ! isset( $this->categories['basic'] ) ) {
			return;
		}
		$ours = $this->categories[ $slug ];
		unset( $this->categories[ $slug ] );
		$new = array();
		foreach ( $this->categories as $key => $args ) {
			$new[ $key ] = $args;
			if ( 'basic' === $key ) {
				$new[ $slug ] = $ours;
			}
		}
		$this->categories = $new;
	};
	// phpcs:enable PHPCompatibility.FunctionDeclarations.NewClosure.ThisFoundOutsideClass
	try {
		$bound = Closure::bind( $reorder, $manager, get_class( $manager ) );
		if ( $bound && property_exists( $manager, 'categories' ) ) {
			$bound();
		}
	} catch ( Throwable $e ) {
		unset( $e ); // Keep Elementor's default order.
	}
}
add_action( 'elementor/elements/categories_registered', 'sanctoria_companion_elements_reorder', 20 );

/**
 * Register the widgets.
 *
 * @param \Elementor\Widgets_Manager $widgets_manager Widgets manager.
 */
function sanctoria_companion_register_widgets( $widgets_manager ) {
	require_once SANCTORIA_COMPANION_DIR . 'includes/modules/elements/class-sanctoria-companion-widget-base.php';
	foreach ( sanctoria_companion_widgets() as $widget ) {
		if ( ! is_readable( $widget['file'] ) ) {
			continue;
		}
		require_once $widget['file'];
		if ( class_exists( $widget['class'] ) ) {
			$widgets_manager->register( new $widget['class']() );
		}
	}
}
add_action( 'sanctoria_companion_register_elementor_widgets', 'sanctoria_companion_register_widgets', 5 );

/**
 * Register (never enqueue) front-end assets; widgets pull in what they use.
 */
function sanctoria_companion_register_widget_assets() {
	if ( wp_style_is( 'sce-free-base', 'registered' ) ) {
		return;
	}
	$ver = SANCTORIA_COMPANION_VERSION;
	$url = SANCTORIA_COMPANION_URL . 'assets/elements/';
	wp_register_style( 'sce-free-base', $url . 'css/base.css', array(), $ver );
	foreach ( array( 'breadcrumbs', 'tabs', 'accordion', 'progress', 'timeline', 'headline', 'before-after', 'icon-list', 'info-box', 'cta', 'counter', 'social', 'team-member', 'alert', 'map', 'rating' ) as $part ) {
		wp_register_style( 'sce-' . $part, $url . 'css/' . $part . '.css', array( 'sce-free-base' ), $ver );
	}
	$args = array(
		'in_footer' => true,
		'strategy'  => 'defer',
	);
	foreach ( array( 'tabs', 'reveal', 'headline', 'before-after', 'counter', 'alert', 'map' ) as $part ) {
		wp_register_script( 'sce-' . $part, $url . 'js/' . $part . '.js', array(), $ver, $args );
	}
}
add_action( 'elementor/frontend/after_register_styles', 'sanctoria_companion_register_widget_assets' );
add_action( 'wp_enqueue_scripts', 'sanctoria_companion_register_widget_assets', 5 );

/**
 * Editor panel icons and the small Sanctoria badge (not under white label).
 */
function sanctoria_companion_widget_editor_styles() {
	wp_enqueue_style( 'sce-free-editor', SANCTORIA_COMPANION_URL . 'assets/elements/css/editor.css', array(), SANCTORIA_COMPANION_VERSION );
	if ( ! sanctoria_companion_is_white_label() ) {
		wp_enqueue_style( 'sce-free-editor-badge', SANCTORIA_COMPANION_URL . 'assets/elements/css/editor-badge.css', array( 'sce-free-editor' ), SANCTORIA_COMPANION_VERSION );
	}
}
add_action( 'elementor/editor/after_enqueue_styles', 'sanctoria_companion_widget_editor_styles' );
