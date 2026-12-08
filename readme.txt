=== ScriptsLab Layered Media Editor ===
Contributors: wpscripts
Donate link: https://www.buymeacoffee.com/wpscripts
Tags: image editor, photo editor, media editor, media, image
Requires at least: 7.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

ScriptsLab Layered Media Editor is a photo and image editor for the WordPress media library. Crop, resize, rotate, add text, shapes and filters, and restore the original anytime.

== Description ==

ScriptsLab adds a full image editor to the WordPress media library. It has a
familiar desktop-style interface and works directly on your media attachments.

= Features =

* Desktop-style editor with menus, tool palette, preview, colors and layers panels
* Layers: add, duplicate, hide, rename, reorder, merge and flatten
* Flip, rotate, resize, trim and translate images
* Crop images
* Add text and shapes
* Blur, grayscale, hue, brightness and contrast effects
* Light, dark and green themes
* Restore the original image at any time
* Edited images keep their original format (JPEG, PNG, GIF, WebP)

= Where to find it =

An "Edit with ScriptsLab" button appears next to "Edit Image":

* in the media modal (post editor, Media Library grid view)
* on the attachment edit screen (Media Library list view)

= Developer hooks =

* `scriptslab_capability` – capability needed to use the editor (default `manage_options`)
* `scriptslab_max_canvas` – maximum canvas size used when loading an image (default 1440×810)
* `scriptslab_editable_mime_types` – mime types the editor can open
* `scriptslab_review_url` – review page URL; the review notice is shown only when this is set
* `scriptslab_review_threshold`, `scriptslab_review_snooze_days` – review notice timing
* `scriptslab_loaded` – fires once the plugin services are set up
* JavaScript: `window.scriptslab.openEditor( attachmentId )`

== Installation ==

1. Upload the `scriptslab-layered-media-editor` folder to `/wp-content/plugins/`.
2. Activate the plugin from the Plugins screen.
3. Open any image in the media library and click "Edit with ScriptsLab".

== Frequently Asked Questions ==

= Is the original image kept? =

Yes. Every save writes a new file next to the original (`name-cvx<timestamp>.ext`)
and the "Restore original" button switches the attachment back.


== Changelog ==

= 1.0.0 =
* Initial release.