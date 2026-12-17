=== AxiomSoftware Easy Sidebars per Page ===
Contributors: josephmosley
Tags: sidebar, custom sidebar, woocommerce sidebar, page sidebar, widgets
Requires at least: 6.3
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Give every page, post and WooCommerce product its own sidebar, and its own look, built right in the editor. Works with any theme.

== Description ==

Easy Sidebars per Page adds a sidebar builder to the bottom of the editor. Open any page, post or product, scroll down, and fill its left and right sidebar with as many blocks as you like. No widget screens, no extra sidebars to register, no theme files to edit.

Each block can be:

* **Shortcode** – any WordPress shortcode, with or without text around it.
* **HTML / Code** – HTML, CSS or JavaScript, with syntax highlighting. Users without the `unfiltered_html` capability get safe, filtered HTML.
* **Menu** – any menu you made under Appearance → Menus.

Give a block a title, move it up or down, add as many as you need.

= Built for WooCommerce =

Most sidebar plugins only work on pages, or feel bolted on for products. This one works on WooCommerce out of the box:

* **Products** get the sidebar builder as soon as WooCommerce is active.
* **The Shop page** shows its own sidebar. (WooCommerce displays the Shop page as a product archive, so with most plugins a sidebar set on it never appears.)
* **Shop sidebars.** Many themes show a separate shop sidebar on WooCommerce pages. The plugin finds it, or you pick it in the settings, and your product's blocks show there.
* **A Sidebar column** in the Products, Pages and Posts lists shows at a glance which ones have their own sidebar.

= Design it with AxioStyle =

Settings → Easy Sidebars per Page → Design (AxioStyle) gives every sidebar block a look that matches your site, with a live preview:

* 8 color themes, or your theme's own look (the default: nothing changes until you pick one)
* Colors for the background, text, titles, links, accent and border, typed as hex or RGB or picked
* Title styles: plain, underlined, side bar or filled
* Room inside each box, corners, and the space between blocks
* A Selectors tab listing every class name and what it styles, click to copy

**Each page, post and product can have its own look.** The Design panel in its builder sets a color theme, four colors and a title style for that sidebar only, with a preview.

= Works with your theme, not instead of it =

The plugin never touches your theme files. It hooks into the same WordPress functions every classic theme already uses to show a sidebar. Your page's blocks appear in the theme's own sidebar, wrapped in the theme's own widget markup, so they pick up its styling automatically.

It finds the widget areas your theme registers and works out which one is the left and which is the right sidebar. If your theme only has one side, the other shows as **Inactive** in the editor. You can change the mapping any time under Settings → Easy Sidebars per Page.

= For each side, on each page =

* Replace the theme's widgets with your blocks
* Show your blocks above the theme's widgets
* Show your blocks below the theme's widgets
* Hide the sidebar on that page

Pages you don't touch keep the theme's normal sidebar.

= Block themes =

Block themes don't have classic widget areas. Add the **Page Sidebar** block to your page template in the Site Editor once, and every page shows its own sidebar there. You can also use the `[sppjm_sidebar side="right"]` shortcode, or `sppjm_the_sidebar( 'right' );` in a theme file.

= Posts and custom post types =

Pages (and products, with WooCommerce) are on by default. Turn the builder on for posts or any custom post type in the settings.

= Pro =

Everything above is free, with no limits. **Easy Sidebars per Page Pro** is an optional add-on:

* **More WooCommerce:** sidebars for product categories and tags (products in them can use the same sidebar), bulk assign a sidebar to many products at once, product page spots (under Add to cart, after the summary, in a product tab, before related products), spots before and after the shop grid, WooCommerce blocks (product lists, cart summary, filters, coupon banner) and WooCommerce show/hide rules (cart contents, cart total, bought before, on sale, in stock)
* **AxioStyle Pro:** Fine-tune (exact sizes, gradients, border styles, shadows, phone sizes), a CSS editor in labeled blocks, CSS per page, a look for each block, and looks for categories and library sidebars
* Every widget area your theme has, like the footer and header
* Show/hide rules per block: desktop or mobile, logged in or out, user roles, start and end dates
* PHP code blocks, for administrators
* A Sidebar Library: build a sidebar once, use it on many pages, edit it in one place
* Sidebars for category and tag archives, the blog page, search results and 404 pages
* Child pages that use their parent's sidebar
* Image, post list, synced pattern and widget blocks
* Copy a sidebar from another page, import and export, and a sticky sidebar

[Learn more about Pro](https://flyingmittshockey.com/product/axiomsoftware-easy-sidebars-per-page-pro/)

Easy Sidebars per Page is part of the AxiomSoftware line from AxioMetric.

= Trademarks =

WooCommerce is a trademark of Automattic Inc. This plugin is not made, endorsed or supported by WooCommerce or Automattic.

= Privacy =

This plugin doesn't track visitors, set cookies or contact any outside service.

== Installation ==

1. In your dashboard go to Plugins → Add New, search for "Easy Sidebars per Page", then Install and Activate. Or upload the plugin folder to `/wp-content/plugins/`.
2. Check Settings → Easy Sidebars per Page to see which widget areas are used as the left and right sidebar.
3. Edit any page and scroll to the **Easy Sidebars per Page** box at the bottom.
4. Click **Add block**, pick a type, fill it in, and update the page.

== Frequently Asked Questions ==

= My sidebar doesn't show up on a page =

Check that the page uses a template that has a sidebar. Many themes use a full-width layout for pages, or have a "no sidebar" option per page. The plugin fills the sidebar your theme shows; it can't add one to a layout that has none. In that case, set the side to Manual in the settings and place the Page Sidebar block or the shortcode where you want it.

= The plugin put my sidebar on the wrong side =

Themes don't tell WordPress which side a widget area is on, so the plugin guesses from the names. Pick the right widget area for each side under Settings → Easy Sidebars per Page.

= Do I lose my theme's widgets? =

No. They stay where they are. Pages without blocks show them as normal, and on each page you choose to replace them, show your blocks above or below them, or hide the sidebar.

= Can I run PHP in a sidebar? =

Not in the free plugin. You can show anything a shortcode can output, so a shortcode from another plugin or your theme works. PHP code blocks are part of Pro.

= Does it work with the block editor and the classic editor? =

Yes. The builder appears as a box at the bottom of both.

= Will it slow my site down? =

No. It reads one saved setting per page and only does work on pages that have sidebar blocks. It loads no scripts on the front end, and one small stylesheet only on pages where a design (AxioStyle) is used.

= Does it work on WooCommerce products and the Shop page? =

Yes, both. Products get the builder as soon as WooCommerce is active, and a sidebar set on your Shop page shows on the shop. If your theme has a separate shop sidebar, the plugin uses it on WooCommerce pages (you can change this in the WooCommerce section of Settings → Easy Sidebars per Page).

= Will the design change my theme's look? =

Not unless you ask it to. The default is "Your theme's look", which changes nothing. Pick a color theme on the Design tab, or in a page's Design panel, to give its blocks a box, colors and title style.

= What happens to my sidebars if I switch themes? =

They are saved with each page, not with the theme, so they come back as soon as the new theme has a matching sidebar.

= Can developers extend it? =

Yes. Filters include `sppjm_block_types`, `sppjm_render_block`, `sppjm_block_visible`, `sppjm_request_data`, `sppjm_current_post_id`, `sppjm_sidebar_mapping`, `sppjm_wrapper_args`, `sppjm_nav_menu_args`, `sppjm_sidebar_output`, `sppjm_post_types`, `sppjm_can_edit_block_type`, `sppjm_block_design` and `sppjm_design_compile`.

== Screenshots ==

1. The sidebar builder at the bottom of the editor, with the Design panel and its preview.
2. A WooCommerce product with its own sidebar and its own look.
3. Design (AxioStyle): color themes, colors, title styles and spacing, with a live preview.
4. The same blocks in four different looks.
5. Settings: which widget areas are the left and right sidebar, and the shop sidebar for WooCommerce pages.
6. The Sidebar column in the Products list.

== External services ==

= Our support desk (only when you click Send) =
The plugin's Support page has a short form. When you click Send, your name, email, subject and message, plus the site details shown on that page (site address, WordPress, PHP and theme versions, this plugin's version, and the list of active plugins only if you tick that box), go to our support desk at https://flyingmittshockey.com so we can reply. Nothing is sent until you click Send. Terms: https://flyingmittshockey.com/terms-and-conditions/ — Privacy: https://flyingmittshockey.com/privacy-policy/

== Changelog ==

= 1.1.0 =
* WooCommerce: the builder is on products by default, the Shop page's own sidebar shows on the shop, and shop sidebars are detected (or picked in the settings).
* New: Design (AxioStyle) tab with color themes, colors, title styles and spacing, a live preview, and a Selectors tab.
* New: each page, post and product can have its own look (Design panel in the builder).
* New: Sidebar column in the Pages, Posts and Products lists.
* Author is now AxioMetric.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
WooCommerce support and AxioStyle design: give products, the Shop page and every page its own sidebar and look.
