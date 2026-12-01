# All-in-one basics showcase website

> Why should you install several plugins when you can install just one that do all you need?

WordPress plugin bundling the eight features every showcase website ends up needing: captcha-free bot filter, email encryption, unsecure API and comments disabling, logo showcase, OPcache clearing, SMTP email sending and per-user media separation.

* **Slug:** `wp-website-basics`
* **Author:** OnlineCreation (Raphaël Renaudon) – [onlc.pro](https://onlc.pro)
* **License:** MIT
* **Languages:** English (main), French

Every feature has its own settings panel in *Settings → Website Basics*, and **every feature is disabled by default**, except the updates.

**Install:** download `wp-website-basics.zip` from the [latest release](https://github.com/onlinecreation/wp-website-basics/releases/latest) (not the "Source code" archives) and upload it in *Plugins → Add New → Upload Plugin*.

## Features

| Feature | What it does |
| --- | --- |
| **Comments** | One click and nobody can comment anything: comments and pingbacks closed everywhere, existing comments hidden, comment REST routes closed, admin screens removed. |
| **Unsecure API** | Disables XML-RPC, restricts the REST API to logged in users (with an allowed namespaces list), blocks the users route and the `?author=1` enumeration, removes the API traces from the `<head>`, can disable application passwords. |
| **Email encryption** | Every email address is reversed and replaced by random katakana characters server-side, then restored by JavaScript as a `mailto:` link with a copy button. |
| **Logo showcase** | A *Logos* post type (title, image, url, order) with a *Group* taxonomy and the `[logoshowcase]` shortcode, rendered with [SwiperJS](https://swiperjs.com/), loaded only where the shortcode is used. |
| **Bot filter** | [onlcBotFilter](https://github.com/onlinecreation/onlcBotFilter) on Contact Form 7 and the login, registration and lost password forms: a signed single-use proof of how the form was used, an accessible fallback challenge only when the signals are weak, and an optional honeypot. |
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

## How the bot filter works

The module bundles [onlcBotFilter](https://github.com/onlinecreation/onlcBotFilter) 1.0.1 in `lib/onlc-bot-filter/` (PHP verifier and prebuilt browser client). It requires **PHP 8.2**; on older servers the module stays inactive and its settings tab says so.

1. A protected form receives a hidden marker and, optionally, a honeypot field (`wwb_hp`). `assets/js/bot-filter.js` attaches the onlcBotFilter client to it.
2. The client asks `GET /wp-json/wwb-bot-filter/v1/key?action=…` for a **single-use key** (the route stays public when the *Unsecure API* module restricts the REST API). Keys are fetched by JavaScript, so a full page cache is not a problem.
3. It counts the interactions with the form (numbers only, never what is typed) and, before sending, puts a proof signed with the key (HMAC-SHA256) in the `onlc-bot-filter` field.
4. When the signals are weak (very quick submission, few interactions, automated browser), an accessible challenge opens first: a slider, or a key to hold for keyboard and screen reader users.
5. The server checks the proof: unknown, replayed, expired or forged proofs and failed challenges are rejected; suspicious but plausible ones ask for the challenge (Contact Form 7 opens it right away, the login forms on the next submission).

Actions: `cf7`, `login`, `register`, `lostpassword`. The login forms are only checked on `wp-login.php`, so WooCommerce or other forms using the same hooks are not affected.

Keys are stored in the persistent object cache when there is one, otherwise in APCu, otherwise as files in `wp-content/uploads/wwb-bot-filter/` (web access denied, purged daily). Filters:

* `wwb_bot_filter_key_store`: return your own `\OnlineCreation\BotFilter\KeyStore` (its `consume()` must be atomic);
* `wwb_bot_filter_policy`: change the verifier settings (`minSeconds`, `minInteractions`, `maxSeconds`… see `lib/onlc-bot-filter/php/Policy.php`);
* `wwb_bot_filter_result`: final `true|WP_Error` result, with the action and the raw verifier decision.

The settings of the former *Spam trap* module are imported automatically.

## Releases and update channels

The plugin is not on wordpress.org. Its header declares `Update URI: https://github.com/onlinecreation/wp-website-basics`, so WordPress never asks wordpress.org about it (no risk of being replaced by a homonym) and calls the `update_plugins_github.com` filter, answered by the *Updates* module from the GitHub releases API (cached 6 hours, 30 minutes after a failure). Updates then appear in *Dashboard → Updates* and work with WordPress automatic updates.

| Channel | Offered versions |
| --- | --- |
| `stable` (default) | The latest release (`/releases/latest`): never drafts nor pre-releases. |
| `beta` | The highest version among the last 20 releases, pre-releases included. |

The channel is chosen per website in *Settings → Website Basics → Updates*, or forced with the `wwb_update_channel` filter.

To publish a version:

1. Set the version in the plugin header **and** in `WWB_VERSION` (`wp-website-basics.php`), and `Stable tag` in `readme.txt` for a stable version.
2. Add a `= X.Y.Z =` entry to the changelog of `readme.txt`: it becomes the release notes.
3. Merge into `main`, then tag and push: `git tag v1.1.0 && git push origin v1.1.0`. A beta is tagged `v1.1.0-beta.1` and published as a pre-release.

The *Release* workflow checks that the tag matches the version, lints the PHP files, builds `wp-website-basics.zip` (with a `wp-website-basics/` folder, `.github` left out) and publishes the release. A release without this asset is ignored by the websites. Never move or reuse a published tag.

The repository must be **public**: websites download the releases anonymously.

## Development

```
wp-website-basics.php          Plugin bootstrap
includes/class-wwb-plugin.php  Module loader
includes/class-wwb-settings.php Settings screen (one tab per module)
includes/class-wwb-module.php  Base module class (settings, defaults, sanitization)
includes/class-wwb-crypto.php  Encryption of the sensitive settings
includes/class-wwb-bot-filter-cache-store.php  Object cache key store of the bot filter
includes/modules/              One file per feature
.github/workflows/release.yml  Release publication on version tags
assets/                        Front end and settings screen scripts and styles
lib/onlc-bot-filter/           Bundled onlcBotFilter library (do not edit)
languages/                     Translations (English source, French)
```

Requires WordPress 5.9+ and PHP 7.4+ (PHP 8.2+ for the bot filter).

## License

MIT © OnlineCreation (Raphaël Renaudon)
