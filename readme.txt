=== Relevant Media Accordion ===
Contributors: andrusi4ka
Tags: accordion, image, list, wpbakery, block
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.11.0
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Accordion list with title, icon, text and button on one side and an image that follows the open item on the other.

== Description ==

Relevant Media Accordion adds a "Media Accordion" menu where you build accordions: each item has a title, an icon, a text, a button and an image. The titles show; a click opens the item, and the image beside the list changes to the item's own. Insert one anywhere with `[rel_media_accordion id="123"]`, the "Media Accordion" block or the "Media Accordion" WPBakery element. It works with any theme.

* Settings in pages and tabs: Behaviour, Layout, Style (Items, Icon, Title, Text, Image, Button), Custom.
* Values per device (desktop, tablet, mobile) for the layout, the image, the title, the text and the items.
* Layouts: Accordion, Cover, Split, Tabs.
* An image for each item.
* Item styles: Lines, Cards, Bordered, Minimal, None.
* Button in one look for every item: style, shape, size, icon and colors.
* A color picker with an eyedropper and the theme's colors; a layout preview.

Reports to Relevant: once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also what the plugin says of itself: its description, author, requirements and latest changes. This is how Relevant knows where a fix is needed. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.

Updates come from the plugin's GitHub releases and show under Plugins like any other update.

Bundles [Pickr](https://github.com/simonwep/pickr) (MIT) and [Plugin Update Checker](https://github.com/YahnisElsts/plugin-update-checker) 5 (MIT).

== Installation ==

1. Download `relevant-media-accordion.zip` from the latest release on https://github.com/Andrusi4ka/Relevant-Media-Accordion/releases.
2. Plugins → Add New → Upload Plugin, choose the file, Install Now, Activate.
3. Media Accordion → Add accordion.

== Frequently Asked Questions ==

= What happens when I delete the plugin? =

Deleting it under Plugins removes its accordions with their items and settings. The images stay in the media library. Deactivating it removes nothing.

== Changelog ==

= 0.11.0 =
* "Space between items" works with the item styles Lines, Minimal and None too, per device. Empty: as before.

= 0.10.0 =
* Title: the switch "Fade closed titles". Off: the titles of closed items have their full color, in every layout.

= 0.9.0 =
* Icon settings (Style, Icon): the icon only, with a background or with a border, as a circle or a square; its size per device and its colors, closed and open; an own image can fill the shape.
* Title: a color on hover.
* Removed: a shortcode instead of the image beside an item. Such an item now shows its image, if it has one.
* Block: the alignments Wide and Full work. Several CSS classes in the block, the shortcode and the WPBakery element stay apart.
* The WPBakery element's styles load in the page's head: no flash of unstyled content.
* Clearer names in the settings; unused code removed.

= 0.8.0 =
* Image size "Height of the list": beside the list the image is always as tall as it, whatever item is open; phones keep the aspect ratio.

= 0.7.2 =
* A Relevant Slider with Height Auto on some devices only fills the frame on those too, without scrolling.

= 0.7.1 =
* A Relevant Slider with Height Auto beside an item fills the frame exactly: in a WPBakery column it grew as an item opened, and the frame scrolled.

= 0.7.0 =
* Three new layouts beside the accordion: Cover (the image behind large titles), Split (the image between two columns of items) and Tabs (the items in a row under a wide image). An item shows on hover or on click.
* A shortcode instead of the image beside an item: a slider, a form, a map.
* Closed items can show the first lines of their text, 1 to 6 per device.
* Settings: sliders for the list width (now any value from 20 to 80%) and the lines of text, pictures for the layout and the item style.
* In items with an icon the text starts exactly under the title.

= 0.6.1 =
* The plugin's icon, animated, and screenshots for Plugin Monitor.

= 0.6.0 =
* Updates from GitHub under Plugins, like any other plugin.
* Reports to Relevant's Plugin Monitor.
* Deleting the plugin removes its accordions and settings.

= 0.5.0 =
* Settings in pages and tabs; values per device; item styles; title and text typography.
* Button settings as Relevant Slider's; color picker with an eyedropper; layout preview.
* Plugin icons.

= 0.2.0 =
* First version: its own admin menu, shortcode, block and WPBakery element.
