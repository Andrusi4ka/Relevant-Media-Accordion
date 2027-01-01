# Relevant Media Accordion

An accordion list on one side and an image on the other. Clicking a title opens its text and button and swaps the image beside the list.

![The accordion on a page: the open item with its text and button, its image beside the list](docs/screenshot-front.png)

![The settings: pages on the left, values per device, and a layout preview](docs/screenshot-settings.png)

## Use

1. **Admin menu "Media Accordion" → Add accordion.** Fill in the items, choose the settings and publish.
2. **Put it on a page**, in whichever editor the site has:
   - Shortcode `[rel_media_accordion id="12"]`: classic editor, widgets, Elementor's Shortcode widget, any theme.
   - Block editor: the block **Media Accordion**.
   - WPBakery: the element **Media Accordion**.

The same accordion can be on several pages; it is edited in one place. Without WPBakery and without the block editor the plugin still works through the shortcode.


Data: post type `rma_accordion`, meta `_rma_items` (array of items) and `_rma_settings`.

## Fields of an item

| Field | Param | Notes |
|---|---|---|
| Title | `title` | Always visible, it opens the item. |
| Icon | `icon_type`: `none`, `builtin`, `image`, or `fontawesome` (older content only) | `icon` is a key of the built-in set (includes/icons.php), `icon_image` an attachment ID (SVG works with Safe SVG). |
| Text | `text` | Basic HTML is allowed. |
| Button | `btn_text`, `btn_url`, `btn_new_tab` | No link: no button. |
| Image | `image` | An attachment ID. Shown while the item is open. |

## Settings

Each device field (Desktop, Tablet, Mobile) has its own key: `{key}_tablet`, `{key}_mobile`. Empty means the larger device's value. Tablet: 769 to 1024 px, mobile: 768 px and below.

| Page | Param | Values |
|---|---|---|
| Behaviour | `open_first`, `multiple`, `collapsible` | `yes` or empty |
| Behaviour | `closed_show` | `title` (default) or `text`: closed items also show the first lines of their text |
| Behaviour | `closed_lines` (+ tablet, mobile) | 1 to 6; default 2 |
| Layout | `layout` | `accordion` (default); `cover`: the image behind large titles, the shown item's text on the right; `split`: the image between two columns of items; `tabs`: the items in a row under a wide image. These three always show one item, and have no accordion settings (opening, closed items, image side, list width, item style, sticky) |
| Layout | `overlay_color` | `cover`: the shade over the image |
| Behaviour | `switch_on` | `cover`, `split`, `tabs`: an item shows on `hover` (default) or `click` |
| Layout | `image_position` (+ tablet) | `right` or `left` |
| Layout | `list_width` (+ tablet) | 20 to 80 (%) |
| Layout | `gap` (+ tablet) | a length in px, %, rem, em, vw or vh; empty: 56px |
| Layout | `mobile_image` | `inside` (in the open item) or `hide` |
| Style, Items | `item_style` | `lines`, `cards`, `bordered`, `minimal`, `none` |
| Style, Items | `show_sign` | `yes` shows plus and minus |
| Style, Items | `accent_color`, `border_color`, `item_border`, `item_bg`, `item_bg_open` | colors |
| Style, Items | `item_radius` (+ tablet, mobile) | px; `cards` and `bordered` |
| Style, Items | `item_gap` (+ tablet, mobile) | px, the space between items; `lines`, `minimal`, `none`: from one title to the next |
| Style, Icon | `icon_bg_shape` | `none` (the icon only), `circle` (with a background) or `circle-border` (with a border) |
| Style, Icon | `icon_square` | `yes`: a square instead of the circle |
| Style, Icon | `icon_image_fit` | an own image: `inside` the background or `fill` (the whole shape) |
| Style, Icon | `icon_size` (+ tablet, mobile) | px, the background included; empty: follows the title's size |
| Style, Icon | `icon_color`, `icon_color_open`, `icon_bg_color`, `icon_bg_color_open`, `icon_border_color`, `icon_border_color_open` | colors; empty: from `accent_color` |
| Style, Title | `title_tag` | `h2` to `h5`, or `div` |
| Style, Title | `title_size`, `title_line_height` (+ tablet, mobile) | px; a number or px |
| Style, Title | `title_weight` | 100 to 900 |
| Style, Title | `title_color`, `title_color_hover` | colors; hover empty: as `title_color` |
| Style, Title | `title_fade` | `yes` (default): the titles of closed items are lighter |
| Style, Text | `text_font` | empty (the theme's), `title` or `secondary` |
| Style, Text | `text_size_mode` | empty or `custom` (then `text_size` and `text_line_height`, + tablet, mobile) |
| Style, Text | `text_weight`, `text_color` | 100 to 900; a color |
| Style, Image | `image_frame` | `aspect` (`image_aspect`, e.g. `16/9`; empty 4/3) or `custom` (`image_height`) or `list` (layout Accordion: as tall as the list; phones take the aspect ratio) |
| Style, Image | `image_fit`, `image_object_position` (+ tablet, mobile) | `cover` or `contain`; `left top` … `right bottom` |
| Style, Image | `image_radius` (+ tablet, mobile), `sticky` | px; `yes` keeps the image in view |
| Style, Button | `button_style`, `button_shape`, `button_size` | `flat`, `bordered`, `link`; `rectangle`, `round`, `rounded`; `extra-small` … `extra-large` |
| Style, Button | `button_icon_type`, `button_icon`, `button_icon_image`, `button_icon_side` | `none`, `set`, `image`; `left` or `right` |
| Style, Button | `button_color`, `button_color_hover`, `button_text_color`, `button_text_color_hover` | colors |
| Custom | `el_class` | CSS classes |

Empty colors take the theme's (WoodMart's primary color and font colors when it is the theme).

## Behaviour

- Layout Accordion: at 768 px and below the side image is hidden, and each open item shows its own image above its text.
- The titles are real buttons with `aria-expanded`. Arrow keys, Home and End move between the titles.
- The script uses one delegated listener, so the element also works in the WPBakery front-end editor.
- The plugin depends on no theme and no page builder. The block and the WPBakery element are added only where those editors are active.

## Checks

`php tests/run.php` in a site where the plugin is active: sanitizing of settings and items, CSS values, output and escaping. Not in the release zip.

## Updates, reports and deleting

- **Updates** come from this repository's GitHub releases and show under Plugins like any other update. A release (tag `vX.Y.Z`) is built by `.github/workflows/release.yml`: it holds `relevant-media-accordion.zip` and `update.json`, the file the sites read. The tag, the plugin's `Version` and `Stable tag` in readme.txt must match. A copy with a `.git` folder is never offered updates.
- **Reports to Relevant** (`beacon/`, see its README): once a day, and when one of Relevant's plugins is installed, updated, switched on or off or deleted, the site tells Relevant AS its address, its WordPress and PHP versions, the plugin's version and the newer one WordPress offers, how many users of each role have access, and the role (never the name) of the user behind the change; also the plugin's description, author, requirements and latest changes. Relevant can ask the site to report or to update the plugin. Nothing runs on the site's own pages.
- **Deleting** the plugin under Plugins (`uninstall.php`) removes its accordions with their items and settings and the update check's stored state, and tells the centre. Images stay in the media library. Deactivating removes nothing.

## Changelog

### 0.11.0
- "Space between items" works with the item styles Lines, Minimal and None too, per device. Empty: as before.

### 0.10.0
- Title: the switch "Fade closed titles". Off: the titles of closed items have their full color, in every layout.

### 0.9.0
- Icon settings (Style, Icon): the icon only, with a background or with a border, as a circle or a square; its size per device and its colors, closed and open; an own image can fill the shape.
- Title: a color on hover.
- Removed: a shortcode instead of the image beside an item. Such an item now shows its image, if it has one.
- Block: the alignments Wide and Full work. Several CSS classes in the block, the shortcode and the WPBakery element stay apart.
- The WPBakery element's styles load in the page's head: no flash of unstyled content.
- Clearer names in the settings; unused code removed.

### 0.8.0
- Image size "Height of the list": beside the list the image is always as tall as it, whatever item is open; phones keep the aspect ratio.

### 0.7.2
- A Relevant Slider with Height Auto on some devices only fills the frame on those too, without scrolling.

### 0.7.1
- A Relevant Slider with Height Auto beside an item fills the frame exactly: in a WPBakery column it grew as an item opened, and the frame scrolled.

### 0.7.0
- Three new layouts beside the accordion: Cover (the image behind large titles), Split (the image between two columns of items) and Tabs (the items in a row under a wide image). An item shows on hover or on click.
- A shortcode instead of the image beside an item: a slider, a form, a map.
- Closed items can show the first lines of their text, 1 to 6 per device.
- Settings: sliders for the list width (now any value from 20 to 80%) and the lines of text, pictures for the layout and the item style.
- In items with an icon the text starts exactly under the title.

### 0.6.1
- The plugin's icon (animated: each item opens in turn and the picture changes) and screenshots for Plugin Monitor (`docs/`).

### 0.6.0
- Updates from GitHub under Plugins, like any other plugin.
- Reports to Relevant's Plugin Monitor.
- Deleting the plugin removes its accordions and settings.

### 0.5.0
- Settings in pages and tabs: Behaviour, Layout, Style (Items, Title, Text, Image, Button), Custom.
- Device values (desktop, tablet, mobile) for layout, image, title, text and items.
- Item styles: Lines, Cards, Bordered, Minimal, None; plus and minus can be hidden.
- Title and text typography; image size by aspect ratio or height, object-fit and position.
- Button settings as Relevant Slider's: style, shape, size, icon, colors.
- Color picker with an eyedropper and the theme's colors; a layout preview.
- Image files picked by the browser (`sizes`); the Quality setting is gone.
- Plugin icons.

### 0.2.0
- First version: its own admin menu, shortcode, block and WPBakery element.

## Author

Andrii Boiko
