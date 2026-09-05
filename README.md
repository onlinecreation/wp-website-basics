# All-in-one basics showcase website

> Why should you install several plugins when you can install just one that do all you need?

WordPress plugin bundling the eight features every showcase website ends up needing: captcha-free spam trap, email encryption, unsecure API and comments disabling, logo showcase, OPcache clearing, SMTP email sending and per-user media separation.

* **Slug:** `wp-website-basics`
* **Author:** OnlineCreation (Raphaël Renaudon) – [onlc.pro](https://onlc.pro)
* **License:** MIT
* **Languages:** English (main), French

Every feature has its own settings panel in *Settings → Website Basics*, and **every feature is disabled by default**.

## Features

| Feature | What it does |
| --- | --- |
| **Comments** | One click and nobody can comment anything: comments and pingbacks closed everywhere, existing comments hidden, comment REST routes closed, admin screens removed. |
| **Unsecure API** | Disables XML-RPC, restricts the REST API to logged in users (with an allowed namespaces list), blocks the users route and the `?author=1` enumeration, removes the API traces from the `<head>`, can disable application passwords. |
| **Email encryption** | Every email address is reversed and replaced by random katakana characters server-side, then restored by JavaScript as a `mailto:` link with a copy button. |
| **Logo showcase** | A *Logos* post type (title, image, url, order) with a *Group* taxonomy and the `[logoshowcase]` shortcode, rendered with [SwiperJS](https://swiperjs.com/), loaded only where the shortcode is used. |
| **Spam trap** | Honeypot + nonce + behaviour JSON + signature checksum added to Contact Form 7 and the login forms, verified on submission. |
| **OPcache** | A *Clear OPcache* button in the admin toolbar for administrators and editors, running `opcache_reset()`. |
| **SMTP** | Replaces `mail()` by your SMTP server (host, port, authentication, security, user, encrypted password), with a test email tool and an optional email archive post type. |
| **Media separation** | Every user only sees, edits and deletes the media he uploaded: list mode, grid mode, media modal and REST route filtered, counters fixed, capabilities mapped. |

## The `[logoshowcase]` shortcode

```
[logoshowcase group="partners" dots="false" arrows="true" autoplay="true" autoplay_interval="3000"
              center_mode="false" link_target="_blank" image_size="medium" hide_border="true"
              max_height="80" slides_column="5"]
```

| Parameter | Type | Description |
| --- | --- | --- |
| `dots` | boolean | Shows the dots symbolising the pages. |
| `arrows` | boolean | Shows the arrows on left and right. |
| `autoplay` | boolean | Autoplays a horizontal scroll, one logo at a time. |
| `autoplay_interval` | integer | Time in milliseconds between two scrolls. |
| `center_mode` | boolean | Forces the centering of the slides. |
| `link_target` | string | Target attribute of the links, `_blank` for a new window. |
| `image_size` | string | Any registered WordPress image size. |
| `hide_border` | boolean | `false` shows a border around each logo. |
| `max_height` | integer | Maximum height of each logo, in pixels. |
| `slides_column` | integer | Number of logos on desktop view, automatically lower on smaller screens. |
| `group` | string | Slug (or comma separated slugs) of the group to display. |
| `limit` / `orderby` / `order` / `class` | mixed | Query and styling helpers. |

Omitted parameters fall back to the values configured in the settings panel.

## How the email encryption works

1. Server-side, the address is reversed byte per byte.
2. Each byte is written with two katakana characters taken from a 64 characters alphabet, where the index modulo 16 gives the value: four different characters can encode the same value, so the output is different on every page load.
3. The result is printed inside a `<span class="wwb-email" data-wwb-email="…">` element.
4. `assets/js/email-encryption.js` decodes it in the browser and builds the `mailto:` link and its copy button.

## How the media separation works

Once enabled, a restricted user only reaches his own attachments through:

* `pre_get_posts` – the media library in list mode and the other admin attachment queries;
* `ajax_query_attachments_args` – the grid mode and the media modal of the classic editor;
* `rest_attachment_query` – `/wp-json/wp/v2/media`, used by the block editor;
* `wp_count_attachments` – the *All / Images / Audio…* counters of the media screen;
* `map_meta_cap` – `edit_post`, `delete_post` and the post meta capabilities of an attachment, so that guessing an identifier is not enough to touch somebody else's file.

Filtering the lists alone would only be cosmetic: the capability mapping is what actually protects the files, and it is why it should stay enabled.

Administrators are always exempt. A setting chooses the capability granting the full library (administrators only, editors and administrators, …) and an extra list of role slugs can be exempted. When *Include media attached to my content* is on, a media uploaded by somebody else but attached to a post the user owns stays visible, so that existing content keeps working. Attachment pages can optionally return a 404 to anybody but the owner and the exempt users.

Two filters are available for the edge cases: `wwb_media_user_is_exempt` and the generic `wwb_module_enabled`.

## How the spam trap works

Each protected form receives four fields:

* `wwb_hp`: honeypot, hidden and always empty for a human;
* `wwb_token`: a WordPress nonce;
* `wwb_behaviour`: a JSON summary of the user interactions (keystrokes, mouse moves, touches, clicks, scrolls, focus, paste), the filling time and the screen size;
* `wwb_signature`: an FNV-1a 32 bits checksum of the token and the behaviour, computed by JavaScript and recomputed on the server.

A submission is rejected when the honeypot is filled, a field is missing, the nonce is invalid, the checksum does not match, the form was filled too fast or the visitor did not interact enough with the page.

The signature is a plain checksum, not a cryptographic proof: since it is computed in the browser, a determined attacker can reproduce it. Its purpose is to stop the naive robots that post directly to the form endpoint without executing any JavaScript.

## Development

```
wp-website-basics.php          Plugin bootstrap
includes/class-wwb-plugin.php  Module loader
includes/class-wwb-settings.php Settings screen (one tab per module)
includes/class-wwb-module.php  Base module class (settings, defaults, sanitization)
includes/class-wwb-crypto.php  Encryption of the sensitive settings
includes/modules/              One file per feature
assets/                        Front end scripts and styles
languages/                     Translations (English source, French)
```

Requires WordPress 5.9+ and PHP 7.4+.

## License

MIT © OnlineCreation (Raphaël Renaudon)
