=== Sanctoria Child ===
Contributors: sanctoria
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A starter child theme for Sanctoria.

== Description ==

= Do I need this? =

Only if you want to add your own code. Colors, fonts, layouts, headers and footers are all changed in Appearance > Customize, Sanctoria > Header & Footer, or Elementor, and those settings are kept when Sanctoria updates. You do not need a child theme for any of that.

Use the child theme when you want to add custom CSS or PHP that should survive updates. If you edited Sanctoria's own files instead, an update would replace them.

= How to install =

1. Make sure the Sanctoria theme is installed (it does not need to be active).
2. Go to Appearance > Themes > Add New Theme > Upload Theme, choose sanctoria-child-1.0.0.zip and click Install Now.
3. Click Activate.

Your site looks the same as before. Sanctoria Child uses all of Sanctoria's templates and styles.

The first time you activate it, Sanctoria Child copies your Sanctoria Customizer settings, logo and menu locations (WordPress keeps these per theme), so nothing needs to be set again. Settings from the Sanctoria plugins, widgets and Elementor are shared and need no copying.

= Where to put your changes =

* CSS: at the bottom of style.css in this theme (Appearance > Theme File Editor, or edit the file before uploading). Small CSS tweaks can also go in Appearance > Customize > Additional CSS.
* PHP: at the bottom of functions.php in this theme.
* Template changes: copy a file from the sanctoria folder (for example footer.php) into this folder and edit the copy. WordPress uses the copy instead of the original.

== Changelog ==

= 1.0.0 =
* First release.
