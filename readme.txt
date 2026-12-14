=== Sanctoria Companion – All-in-One Site Builder Toolkit ===
Contributors: sanctoria
Tags: starter sites, elementor, portfolio, demo import, theme dashboard
Requires at least: 6.6
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Companion for the Sanctoria theme: Speed check (Google PageSpeed Insights), Elementor starter sites, icons, header builder, post types and WP-CLI.

== Description ==

Sanctoria Companion adds the parts that a WordPress.org theme is not allowed to include:

* A top-level Sanctoria admin menu with a Dashboard (getting started, Customizer shortcuts, system summary and a Modules tab), Theme Options, Pre-made Templates, Recommended Plugins, Icons Manager, Post Type Builder, Speed check and System Status.
* Speed check (Sanctoria > Speed check) runs Google PageSpeed Insights on a URL on your site, for mobile and desktop. Results come from Google (Lighthouse lab data and, when available, Chrome UX Report field data). A free Google API key is required; the key is never shown in full after it is saved. Results are cached, and the tested URL is sent to Google when you run a test.
* Header & Footer Builder: build the header and footer from rows and elements (logo, menus, search, cart, buttons, social icons, text/HTML, dark mode switch, footer menu, copyright) with drag and drop or the keyboard. The header has its own Desktop and Phone layouts, both free; leave the Phone layout empty to use the desktop layout on phones. While it is off, the theme's Customizer header and footer are used.
* Mega menus: turn any top-level menu item into a 2 to 6 column panel with column headings and link descriptions, and add Icons Manager icons to menu items.
* Pre-made Templates: filter by Elementor, Shop or Single Page, search, preview and import. The import window checks required plugins, lets you choose what to import (content, Customizer settings, Elementor global colors and fonts, menu and widgets, front page) and shows progress.
* Six starter sites built with free Elementor widgets and flexbox containers: Business, Shop (with eight sample WooCommerce products), Portfolio, Church and Parish, Nonprofit, and Restaurant.
* Safe imports: nothing you already have is deleted or overwritten. Every imported page, product, image, category and menu is tagged, and "Remove imported demo" removes only those items and restores the settings the import changed (unless you changed them again since).
* Recommended Plugins: a list of plugins that suit the theme, with source, installed and latest version and status, filtered views (All, To Install, Update Available, Active) and bulk Install, Activate and Update.
* Icons Manager: a bundled set of 36 line icons plus your own uploaded SVG sets, added as tabs to Elementor's icon library. Uploaded SVGs are cleaned with an allow-list (no scripts, styles, event handlers or external links) and printed inline, so visitors download no icon fonts.
* Post Type Builder: create, edit and remove your own post types and taxonomies (block editor, Elementor and archive support). Removing one keeps all of its content in the database.
* Post Types module: Portfolio (with Portfolio Categories), Team and Testimonials, with archive pages that use your theme's header, footer and sidebar, Elementor editing support and the [sanctoria_portfolio], [sanctoria_team] and [sanctoria_testimonials] shortcodes.
* Command line module: `wp sanctoria starter list|import <slug>|remove`, `wp sanctoria settings export|import <file>` and `wp sanctoria status`.
* Elementor's font picker lists the theme's bundled fonts (Inter, DM Sans, Playfair Display, Lora) in their own group, so Elementor does not load them from Google Fonts.

Modules can be switched off on Sanctoria > Dashboard > Modules. White label mode (the `sanctoria_white_label_active` filter) replaces the Sanctoria name with generic labels and hides branding.

= For developers =

Hooks for add-ons: `sanctoria_companion_loaded`, `sanctoria_companion_admin_pages`, `sanctoria_companion_admin_menu`, `sanctoria_companion_dashboard_tabs`, `sanctoria_companion_dashboard_cards`, `sanctoria_companion_modules`, `sanctoria_companion_module_definitions`, `sanctoria_companion_library_sources`, `sanctoria_companion_starter_sites`, `sanctoria_companion_site_unlocked` (Pro starter sites). `sanctoria_companion_template_categories`, `sanctoria_companion_import_steps`, `sanctoria_companion_import_step_{step}`, `sanctoria_companion_after_import`, `sanctoria_companion_after_remove`, `sanctoria_companion_status_rows`, `sanctoria_companion_customize_register`, `sanctoria_companion_elementor_categories`, `sanctoria_companion_register_elementor_widgets`, `sanctoria_companion_cli_register`, `sanctoria_companion_recommended_plugins`, `sanctoria_companion_icon_sets`, `sanctoria_companion_ptb_post_type_args`, `sanctoria_companion_ptb_taxonomy_args`, `sanctoria_companion_preview_url`.

== Installation ==

1. Upload the plugin zip in Plugins > Add New > Upload Plugin, then activate it.
2. With the Sanctoria theme active, go to Sanctoria > Pre-made Templates.

== Frequently Asked Questions ==

= Will importing a starter site delete my content? =

No. Imports only add content. The imported home page becomes the front page only if you leave that option checked, and the previous setting is restored when you remove the demo.

= Which plugins do the starter sites need? =

Elementor (free) for all six, and WooCommerce for the Shop site.

= What is Speed check? =

Speed check (Sanctoria > Speed check) runs Google PageSpeed Insights on a URL on your site. You need a free Google API key; the plugin's help on that screen explains how to create one. Results come from Google (Lighthouse lab data and, when available, Chrome UX Report field data). The tested URL is sent to Google when you run a test.

= Does Elementor load Google Fonts? =

Not by default. While Elementor's "Google Fonts" setting (Elementor > Settings > Advanced) has never been saved, Sanctoria Companion makes its default "Disable", so pages make no requests to fonts.googleapis.com. If you choose "Enable" there, your choice is kept. Developers can keep Elementor's own default with `add_filter( 'sanctoria_companion_disable_elementor_google_fonts', '__return_false' );`. Sanctoria > System Status shows the current state.

== External services ==

Sanctoria Companion connects to the services below. Nothing is sent to them until the action described happens, and the plugin sends no data to Sanctoria.

= Google PageSpeed Insights API (Speed check) =

Used by Sanctoria > Speed check to test a page of your own site.

* What is sent: the URL of the page being tested (the home page by default, or another URL on your site that an administrator enters), the test strategy (mobile or desktop), and the Google API key that the administrator saved on the Speed check screen. Your server's IP address is visible to Google as with any request.
* When: only when an administrator runs a speed check (mobile and desktop are requested together). Nothing is sent on a schedule or when the screen is just opened. Results are cached for six hours.
* Why: Google runs the test and returns the scores, lab metrics and field data that the screen shows.
* Service: Google PageSpeed Insights API (www.googleapis.com/pagespeedonline). Google APIs Terms of Service: https://developers.google.com/terms . Google Privacy Policy: https://policies.google.com/privacy

= OpenStreetMap (Map widget for Elementor) =

Used only on pages where you place the Sanctoria Map widget.

* What is sent: your visitor's browser loads the map frame from www.openstreetmap.org, so OpenStreetMap receives the visitor's IP address and browser details, and the map position (coordinates and zoom) that you set in the widget.
* When: by default only after the visitor clicks "Load map". If you set the widget to load the map "Right away", it loads when the page opens.
* Why: to display the map.
* Service: OpenStreetMap Foundation. Terms of Use: https://osmfoundation.org/wiki/Terms_of_Use . Privacy Policy: https://osmfoundation.org/wiki/Privacy_Policy

= WordPress.org plugin directory (Recommended Plugins) =

Used by Sanctoria > Recommended Plugins to show the latest version of a suggested plugin and to install or update it.

* What is sent: the plugin slug, through WordPress's own plugins_api() function (the same request the Plugins > Add New screen makes). WordPress adds its usual request details, such as the WordPress version and site URL.
* When: when an administrator opens Recommended Plugins (version lookups, cached for 12 hours) or installs or updates a plugin from it.
* Why: to list versions and download the plugin from WordPress.org.
* Service: WordPress.org. Privacy Policy: https://wordpress.org/about/privacy/

The Preview buttons on Pre-made Templates, and links to sanctoria.com, only open a page in a new browser tab when you click them. The plugin makes no request to those pages.

== Changelog ==

= 1.0.2 =
* Fix: the one-time Portfolio category migration (from `portfolio_category` to `sanctoria_portfolio_cat`) now moves only terms that Sanctoria Portfolio projects use and that no other post type uses, plus the menu items that link to exactly those terms. It does nothing when another plugin or the theme registers `portfolio_category`, does nothing on a new install, runs only for an administrator in the dashboard (late on init, after every plugin has registered its taxonomies), and never on a visitor's request. The cached library image meta key is likewise moved only on this plugin's imported attachments.
* Fix: removing an imported starter site restores the previous header and footer layout (and the wishlist page setting) only if it is still exactly what the import saved. If you changed it after the import, your version is kept and the removal message says so.
* Changed: the starter-site importer adds images a few at a time per request instead of raising PHP's time limit.
* Fix: the admin header icon is printed through wp_kses(), and an admin style rule is scoped to the plugin's own screens.
* Tested with WordPress 7.2.

= 1.0.1 =
* Changed: the header builder's separate Phone layout is part of the free plugin (it was reserved for Pro). Nothing in this plugin is locked, disabled or limited by a license; Sanctoria Companion Pro is a separate add-on and the Pro notices here are plain information.
* Changed: the White Label screen shown when Pro is not installed is now an information notice and no longer says "Locked".
* Changed: the Portfolio category taxonomy is now `sanctoria_portfolio_cat` (was `portfolio_category`). The address stays /portfolio-category/. Existing categories are moved over automatically once, with a one-time rewrite flush. If a theme or code of yours uses the old name, update it; a theme file named taxonomy-portfolio_category.php is still honored.
* Changed: prefixed the remaining short names: the Shop filter URL parameters (`sanctoria_cat`, `sanctoria_stock`), admin screen parameters and the cached library image meta key (moved automatically).
* Changed: the Sanctoria admin menu sits below the core menu items (position 61) instead of position 3.
* Changed: the child theme generator needs both the install_themes and switch_themes capabilities, no longer activates the new theme, and shows a link to Appearance > Themes so you can activate it yourself.
* Security: the header & footer builder, its live preview and mega menu fields sanitize posted data before use, and only sanitized values reach the `sanctoria_companion_mega_save` and `sanctoria_companion_hf_sanitize` filters.
* Fix: admin styles for the menu screen and the Portfolio list use the WordPress style queue, and the Templates screen data uses wp_add_inline_script(), instead of printing style and script tags.
* Fix: removed unnecessary loading of WordPress admin files (misc.php, file.php, media.php); the files that are still needed load only when missing.
* Added: an External services section in this readme (Google PageSpeed Insights, OpenStreetMap and the WordPress.org plugin directory).

= 1.0.0 =
* First 1.0 release. Same features as 0.11.9.

= 0.11.9 =
* Fix: System Status and Recommended Plugins show healthy items in green again (the Speed check colors no longer override them).

= 0.11.8 =
* Added: Speed check under the Sanctoria menu. It runs Google PageSpeed Insights (Lighthouse, by Google) for a same-site URL on mobile and desktop, with scores, lab metrics, field data (including INP when CrUX has it) and the top opportunities. A free Google API key is required; the key is never shown in full after it is saved. Results are cached, and the tested URL is sent to Google when you run a test.
* Changed: header and footer builder logos use a display-sized image. Only the first visible (desktop) logo gets fetchpriority=high; mobile, off-canvas and footer copies are lazy-loaded.

= 0.11.7 =
* Fix: the admin menu icon is back to its normal size and follows the admin color scheme.

= 0.11.6 =
* Changed: the Portfolio starter is now a design-studio portfolio: a full-width project hero, large editorial type, featured and filterable project grids with hover captions and a lightbox, twelve sample case studies (brief, approach, outcome and a gallery), a masonry photo gallery, a before-and-after, a studio page and a two-column Work mega menu. Project names are neutral sample titles with no clients.
* Changed: the Shop starter is now a modern store: a campaign hero, a trust row, collection tiles, eight sample products in three categories with quick view, wishlist, compare (Pro) and the side cart on every card, a sale countdown and sale grid, an FAQ and a three-column Shop mega menu. Prices and policies are clearly marked as samples.
* Changed: both starters use a solid header and the new sample photos; the matching live demos were rebuilt from them.

= 0.11.5 =
* Fixed: on phones, the Business starter's slide text ran under the transparent header. The Business starter now uses a solid header, and the hero slider sits in a card with even spacing around it.

= 0.11.4 =
* Fixed: mega menus created by a starter-site import showed as a narrow dropdown until the menu was saved once in Appearance > Menus. The importer now switches on the mega menu stylesheet itself.
* Changed: the Business starter's Services mega menu has three titled columns (Plan, Run, Grow) with two links each.

= 0.11.3 =
* Changed: the Business starter reads like a finished site instead of a list of instructions (neutral sample copy, still clearly labelled as sample, no invented figures, quotes or people), and its Services page adds an "included in every engagement" checklist and FAQ accordion. It matches the live Business demo.

= 0.11.2 =
* Added: live preview links for the Business, Shop and Portfolio starter sites (demo-business, demo-shop and demo-portfolio on sanctoria.com). Other starters show a disabled "No preview" button, since they have no live demo.
* Added: the Business, Shop and Portfolio starters now use many more Sanctoria widgets (and Pro widgets when Pro is installed). The importer skips widgets that are not registered, so a free import stays intact, and can apply a Header & Footer builder layout, mega menu panels, and a wishlist page option.
* Changed: shared library images may be PNG or WebP as well as JPEG, so logo placeholders import correctly.

= 0.11.1 =
* Fixed: Plugin Check findings that applied to the shipped zip: a direct-access guard in the WP-CLI bootstrap, a readme short description under 150 characters, and importer cleanup that no longer uses wp_get_sidebars_widgets() or suppress_filters.
* Changed: translations load from the plugin header (Text Domain and Domain Path) instead of load_plugin_textdomain().
* Changed: the admin menu icon is a file URL, matching the theme (no base64_encode()).

= 0.11.0 =
* Added: Child Theme screen. A plain-language explanation of when you need a child theme, a one-click generator (name and optional screenshot) that creates and activates the child and copies your Customizer settings, menus and widgets, and a download of the ready-made Sanctoria Child zip. Uses the WordPress filesystem API, with capability and nonce checks.
* Added: Schema markup module (on by default): Organization, WebSite, BreadcrumbList and Article JSON-LD. Automatically skipped when Yoast SEO, Rank Math, SEOPress, All in One SEO or The SEO Framework is active, so their markup is not doubled. A module toggle and developer filters are included. The Breadcrumbs and Accordion widgets follow the same SEO-plugin check.
* Added: a labelled Pro upsell for White Label when Sanctoria Companion Pro is not installed (same Pro badge and locked notice as other Pro features; hidden in white label mode).

= 0.10.1 =
* Fixed: the top-level Sanctoria admin menu opens the Dashboard, and Dashboard is the first item in the submenu. Add-on pages such as Site Templates (Sanctoria Companion Pro) no longer take that place.

= 0.10.0 =
* Added: three new free starter sites: Church and Parish (Mass and service times in tabs, sacraments, staff, a news page with sample posts and a visitor guide), Nonprofit (programmes, donate and volunteer pages, news and a transparency section) and Restaurant (tabbed menu, opening hours, reservations and FAQ). Business, Portfolio and Shop were rebuilt with the new widgets and honest placeholder copy. All starter sites use placeholder text and sample contact details only: no invented figures, awards, reviews or named people.
* Added: the Templates screen has new categories (Business, Creative, Church and nonprofit, Food and events, Shop, Pro) and, without Sanctoria Pro, one labelled card for the 9 Pro starter sites (hidden in white label mode).
* Added: single project page template for the Portfolio post type, used when the theme has none and working without any theme builder: title, summary, category, client and project link, the featured image and project gallery as a grid (first image full width) or an accessible slider (Customize > Theme Options > Portfolio, or per project), opening in the lightbox, previous and next project links. RTL, dark mode, reduced motion, high contrast and phones are supported. [sanctoria_project_gallery] shortcode for custom layouts.
* Added: project gallery picker in the project Details box: choose several images at once from the Media Library, see thumbnails, drag to reorder (or use the move buttons and arrow keys) and remove images. No typing image IDs.
* Added: the starter importer supports blog posts with categories and featured images, a news page set as the posts page, project galleries, inline page content in one site.json per site, alt text and {{date:+N}} dates for countdowns.
* Changed: section library content is honest placeholder copy (no invented figures, ratings or named people) and all sections ship in one library/sections.json file instead of one file per section.
* Changed: the lightbox script and styles now live in the companion (used by the project page and by Sanctoria Pro). The title wraps on phones instead of being cut off, and the close, previous and next buttons have scoped resets so theme or plugin button styles cannot break them. The lightbox is always attached to the page body (never inside a widget), sits above sticky headers, mega menus, off-canvas menus and the admin bar (CSS variable --sce-z-lightbox), uses a nearly opaque backdrop, locks page scroll without a layout jump and makes the rest of the page inert while open; focus returns to the image that opened it.

= 0.9.0 =
* Added: section library. A "Sanctoria Library" button in every Elementor "add section" area opens 40 free ready-made sections (heroes, about, features, calls to action, testimonials, team, numbers, pricing, FAQ, contact, gallery, Mass times, events, giving, newsletter and page headers) with search and category filters. Sections insert where you clicked, stay fully editable and follow your theme colours and dark mode. Everything is bundled: nothing is downloaded from outside your site; images are added to your media library once. Turn it off in Sanctoria > Modules.
* Added: three free widgets: Alert (info, success, warning, important and note; soft, solid, outline or accent; optional close button that can stay closed), Map (OpenStreetMap, no Google; loads only after a click by default, with "Open larger map" and "Directions" links) and Star Rating (stars, hearts or circles, out of 5 or 10, with half and partial values).
* Added: Portfolio "Custom link URL" and "Project gallery" fields on projects, used by Portfolio grids (custom links also in the [sanctoria_portfolio] shortcode and archive cards).
* Added: "Featured" checkbox on projects (Details box), with a Featured column in the Portfolio list.
* Changed: new Timeline widgets start with neutral placeholders ("Year", "Milestone title", "Describe this milestone.") instead of sample history. Timelines already on your pages keep their content.
* Added: "Portfolio base" under Settings > Permalinks and the sanctoria_portfolio_slug filter to change the Portfolio address (default stays "portfolio"; rewrite rules refresh automatically), plus a notice when a published page uses the same address.
* Accessibility: alerts announce politely (or assertively for warnings) and move focus sensibly when closed; the map has a labelled frame and keyboard-friendly loader; ratings are read as "Rated 4.8 out of 5". RTL, dark mode, reduced motion and phones supported. No jQuery.
* Note: with Sanctoria Companion Pro, update Pro to 0.8.0 for the 60 Pro sections and the new widgets.

= 0.8.0 =
* Added: six more free Elementor widgets in Sanctoria Elements: Icon List (list or inline, optional dividers, per-item links and colours), Info Box (icon or image on top, start or end, optional whole-box link), Call to Action (stacked or inline, primary, soft, dark or image skin, two buttons), Counter (numbers that count up once when scrolled into view, prefix, suffix, decimals and thousands separators), Social Icons (13 networks plus email, phone and website; brand, theme, outline or plain; circle, rounded or square) and Team Member (photo, role, bio and social links in card, side or overlay layouts).
* Accessibility: the counter's final value is in the page and read once by screen readers; the whole-box info box uses one link, not nested links; social links have names and say when they open a new tab; overlay team cards reveal their details on keyboard focus and on touch screens. RTL, dark mode, reduced motion and phones supported. No jQuery; each widget loads its files only on pages that use it.
* Fixed: the outline and plain Social Icons skins could pick up the filled colours.
* Note: with Sanctoria Companion Pro, update Pro to 0.7.0.

= 0.7.0 =
* Added: seven free Elementor widgets in the Sanctoria Elements panel group: Breadcrumbs (pages, posts, archives, search and WooCommerce, optional BreadcrumbList schema that steps aside for Yoast and Rank Math), Tabs (horizontal or vertical, underline, pill or boxed), Accordion (native details/summary, one open at a time, optional FAQ schema), Progress Bars (bars or rings that fill when scrolled into view), Timeline (alternating or single-side, reveal on scroll), Animated Headline (rotating words or a hand-drawn highlight) and Before / After image comparison.
* Accessibility: tabs follow the ARIA tabs pattern (arrow keys, Home and End, mirrored for RTL); the headline always gives screen readers the full sentence, stops after a set number of loops and pauses on hover; the before/after divider is a real range slider that works with the keyboard; progress bars are labelled progressbars. RTL, dark mode, reduced motion and phones supported. No jQuery; each widget loads its files only on pages that use it.
* Added: "Elementor widgets" card in Sanctoria > Modules to turn the free widgets off.
* Note: with Sanctoria Companion Pro, update Pro to 0.6.0 so the free widgets are never shown as locked.
* Developer: filters sanctoria_companion_widgets, sanctoria_companion_breadcrumbs and sanctoria_companion_widget_help_url; event sce:tab-change.

= 0.6.0 =
* Added: wishlist. A heart on product cards and an "Add to wishlist" button on product pages. Guests' lists are kept in the browser; signed-in customers' lists are saved to their account (and anything saved before signing in is added). Open tabs stay in sync.
* Added: Wishlist block and [sanctoria_wishlist] shortcode for a wishlist page (choose it in Customize > Theme Options > Shop: wishlist and checkout) with image, price, stock, add to cart and remove. The page is kept out of search results. Personal data export and erase include the wishlist.
* Added: distraction-free checkout (on by default): the checkout shows only your logo, "Secure checkout" and a link back to the cart, and a slim footer with your policy pages. Your header/footer layouts are used everywhere else.
* Accessibility: wishlist buttons are toggle buttons with names and announcements, focus stays in the list when removing; RTL, dark mode, reduced motion and phones supported.
* Developer: window.sanctoriaWishlistApi, events sanctoria:wishlist-change and sanctoria:wishlist-render, filters sanctoria_companion_wishlist_config, sanctoria_companion_wishlist_shared and sanctoria_companion_checkout_focus; the shop script also exposes render, addItem and cartAdded for add-ons.

= 0.5.0 =
* Added: product filters on the shop and product category, tag and attribute pages: Category (with subcategories and counts), Price (from/to) and In stock only. On by default; switch off in Customize > Theme Options > Shop: side cart, quick view and filters.
* Filters update the products in place without reloading (sorting and page links too), keep the address in sync so Back/Forward and shared links work, show a count badge per filter and a Clear all link. Without JavaScript the same form works with an Apply button.
* Accessibility: filters are native disclosure buttons with fieldsets and legends, one panel open at a time, Esc closes; the new result count is announced and focus moves to the products after a page link. RTL, dark mode, reduced motion and phones (stacked layout) supported.
* Fixed: an empty "from" or "to" price in a plain form submit no longer hides every product.
* Developer: filter sanctoria_companion_shop_filters (add filters with label, render, query, active, group and priority), event sanctoria:filters-updated, window.sanctoriaFiltersApi; the shop script also exposes announce and quickViewAdded for add-ons.

= 0.4.0 =
* Added: Shop module (WooCommerce, on by default, can be switched off on the Modules tab). Settings in Customize > Theme Options > Shop: side cart and quick view.
* Added: side cart. A drawer that opens from the header cart and after adding a product (card buttons, single product page, quick view and product blocks), with quantity buttons, remove, subtotal, View cart and Checkout. Uses the WooCommerce Store API, no page reloads and no jQuery. Not shown on the cart and checkout pages.
* Added: quick view on product cards: image, title, price, rating, short description and add to cart for simple products (other types link to the product).
* Accessibility: native modal dialogs (focus stays inside, Esc closes, focus returns to the button that opened them), labeled quantity controls and spoken updates. RTL, dark mode and reduced motion supported.
* Developer: events sanctoria:side-cart-render and sanctoria:quick-view-render, filter sanctoria_companion_shop_config, slots in the side cart for add-ons.

= 0.3.3 =
* Fixed: the Header & Footer builder's live preview no longer shows the WordPress toolbar inside the preview frame, which pushed the page down and left a gap above the sticky header in Phone mode.

= 0.3.2 =
* Fixed: crowded desktop headers no longer wrap icons or buttons onto a second line. Spacing tightens first; if the main menu still does not fit, it folds into the menu button, which opens the off-canvas menu with the same links.

= 0.3.1 =
* Added: live preview in the Header & Footer builder (updates as you edit, before saving).
* Added: the off-canvas menu repeats the header's search and buttons below the menu (filter: sanctoria_companion_hf_offcanvas_elements).
* Added: hooks and preview data used by Sanctoria Companion Pro 0.2.0 (phone layout, extra elements, site templates).

= 0.3.0 =
* Added: Header & Footer Builder (Sanctoria > Header & Footer): top, main and bottom rows; header zones (start, center, end) and footer columns (1 to 4); drag-and-drop or keyboard placement (arrow keys, "+" picker), with every move announced to screen readers. Elements: logo, primary and secondary menus, search (icon or field), WooCommerce cart with mini-cart, two buttons, social icons, two text/HTML blocks per area, dark mode switch, footer menu and copyright. Row settings: minimum height, width, colors, hide on phones. Off by default; the theme's Customizer header and footer stay the fallback.
* Added: mega menus for top-level menu items (2 to 6 columns, second-level items as column headings, descriptions under links) and Icons Manager icons on any menu item, keyboard and touch accessible, collapsing into the off-canvas menu on phones.
* Added: Secondary Menu location for the header builder.

= 0.2.1 =
* Changed: Elementor's Google Fonts loading is off by default (an explicit choice in Elementor settings is kept; opt out with the sanctoria_companion_disable_elementor_google_fonts filter). Shown in System Status.

= 0.2.0 =
* Added: Recommended Plugins screen with bulk install, activate and update.
* Added: Icons Manager with a bundled line icon set and safe SVG uploads for Elementor.
* Added: Post Type Builder for custom post types and taxonomies.
* Added: live demo links for the Preview buttons on Pre-made Templates.

= 0.1.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.2 =
Safer one-time Portfolio category migration and demo removal that keeps header and footer changes you made after an import. Safe to update.

= 1.0.1 =
The header builder's Phone layout is now free, Portfolio categories move to a prefixed taxonomy automatically, and the child theme generator no longer switches your theme. Safe to update.

= 1.0.0 =
First 1.0 release of Sanctoria Companion. Same features as 0.11.9; safe to update.

== Copyright ==

Sanctoria Companion, (C) 2026 Sanctoria. Distributed under the terms of the GNU GPL v2 or later.

Starter-site images were created for this plugin: the church, nonprofit and restaurant photos were generated with an AI image model for Sanctoria, the business, portfolio and shop images were made for it too. They show no real people, brands or logos, and are licensed under GPLv2 or later. Thumbnails are screenshots of the starter sites. Starter-site text is original placeholder copy; sample names, prices, addresses (Example Street), phone numbers (555-01xx) and example.com emails are not real. No third-party images are included. See starter-sites/IMAGES-LICENSE.txt.
