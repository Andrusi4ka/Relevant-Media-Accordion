# Relevant Media Accordion

An accordion list on one side and an image on the other. Clicking a title opens its text and button and swaps the image beside the list.

## Use

1. **Admin menu "Media Accordion" → Add accordion.** Fill in the items, choose the settings and publish.
2. **Put it on a page**, in whichever editor the site has:
   - Shortcode `[rel_media_accordion id="12"]`: classic editor, widgets, Elementor's Shortcode widget, any theme.
   - Block editor: the block **Media Accordion**.
   - WPBakery: the element **Media Accordion (saved)**.

The same accordion can be on several pages; it is edited in one place. Without WPBakery and without the block editor the plugin still works through the shortcode.

WPBakery also has **Media Accordion (inline)**, where the items are filled in inside the element itself, for one page only.

Data: post type `rma_accordion`, meta `_rma_items` (array of items) and `_rma_settings`.

## Fields of an item

| Field | Param | Notes |
|---|---|---|
| Title | `title` | Always visible, it opens the item. |
| Icon | `icon_type`: `none`, `builtin`, `image`, or `fontawesome` (inline WPBakery element only) | `icon` is a key of the built-in set (includes/icons.php), `icon_image` an attachment ID (SVG works with Safe SVG). |
| Text | `text` | Basic HTML is allowed. |
| Button | `btn_text`, `btn_url`, `btn_new_tab` | No link: no button. In the inline WPBakery element it is one vc_link field. |
| Image | `image` | An attachment ID. |

## Settings

| Tab | Param | Values |
|---|---|---|
| General | `image_position` | `right` or `left` |
| General | `open_first` | `yes` opens the first item |
| General | `multiple` | `yes` lets several items be open |
| General | `collapsible` | `yes` lets the open item be closed |
| General | `title_tag` | `h2` to `h5`, or `div` |
| General | `button_style` | `theme` (WoodMart `btn` classes) or `link` (text with an arrow) |
| General | `el_id`, `el_class` | |
| Layout | `list_width` | 40 to 60 (%) |
| Layout | `gap` | a CSS length; default 56px |
| Layout | `image_ratio` | `4-3`, `3-2`, `16-9`, `1-1`, `3-4`, or `fill` (as tall as the list) |
| Layout | `image_size` | a WordPress image size |
| Layout | `image_radius` | a CSS length |
| Layout | `sticky` | `yes` keeps the image in view while a long list scrolls |
| Layout | `mobile_image` | `inside` (inside the open item) or `hide` |
| Colors | `title_color`, `text_color`, `accent_color`, `border_color` | Empty values use the WoodMart theme variables. |
| Design Options | `css` | |

## Behaviour

- At 768 px and below the side image is hidden, and each open item shows its own image above its text.
- The titles are real buttons with `aria-expanded`. Arrow keys, Home and End move between the titles.
- The script uses one delegated listener, so the element also works in the WPBakery front-end editor.
- The plugin does not depend on the theme, only on WPBakery for the element. The shortcode works without WPBakery.
