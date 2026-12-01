=== All-in-one basics - captcha, email encryption, unsecure API and comments disabling, logo showcase, opcache clearing, smtp email sending, media separation ===
Contributors: onlinecreation
Author: OnlineCreation (Raphaël Renaudon)
Author URI: https://onlc.pro
Tags: comments, security, email, logo showcase, smtp, media library
Requires at least: 5.9
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 1.0.1
License: MIT
License URI: https://opensource.org/licenses/MIT

Why should you install several plugins when you can install just one that do all you need?

== Description ==

Most showcase websites need the same handful of things: no comments, no open API, protected email addresses, a logo carousel, a working contact form that robots cannot flood, a way to clear the PHP OPcache, a reliable SMTP configuration and, as soon as several people write on the site, a media library where everybody only sees his own files. Instead of installing (and updating, and trusting) eight plugins, **All-in-one basics** brings those eight features together, each of them with its own settings panel, and **each of them disabled by default**: you only turn on what you really need.

= Features =

**1. One-click comments disabling**
Comments and pingbacks are closed everywhere, existing discussions can be hidden, comment support is removed from every post type, the comment REST routes are closed and the comment screens disappear from the administration.

**2. Unsecure API disabling**
Disables XML-RPC, restricts the REST API to authenticated users (with a list of namespaces that stay public, for example Contact Form 7 or oEmbed), blocks the users route and the `?author=1` enumeration, removes the API discovery links from the `<head>` and can disable application passwords.

**3. Email encryption**
Before anything is sent to the browser, every email address of the page is reversed and replaced by random katakana characters. Two katakana characters encode one byte, and four different characters can encode the same value, so the same address never looks the same twice. Visitors get the address back through JavaScript, as a `mailto:` link with a one-click copy button, while harvesting robots only read Japanese noise. The whole page or only the content, excerpts and widgets can be protected.

**4. Logo showcase**
Adds a **Logos** post type (title, image, link, order) with a **Group** taxonomy, and the `[logoshowcase]` shortcode rendering them in a [Swiper](https://swiperjs.com/) slider that is loaded only on the pages using the shortcode.

Shortcode parameters (their default value is set in the settings panel):

* `dots` (boolean) – show the dots symbolising the pages
* `arrows` (boolean) – show the previous/next arrows
* `autoplay` (boolean) – scroll automatically, one logo at a time
* `autoplay_interval` (integer) – time in milliseconds between two scrolls
* `center_mode` (boolean) – force the centering of the slides
* `link_target` (string) – target attribute of the links, `_blank` for a new window
* `image_size` (string) – any registered WordPress image size
* `hide_border` (boolean) – `false` displays a border around each logo
* `max_height` (integer) – maximum height of each logo, in pixels
* `slides_column` (integer) – number of logos per view on desktop, automatically reduced on smaller screens
* `group` (string) – slug (or comma separated slugs) of the group to display
* `limit`, `orderby`, `order`, `class` – query and styling helpers

Example: `[logoshowcase group="partners" arrows="true" dots="false" autoplay="true" autoplay_interval="2500" slides_column="6" max_height="60" link_target="_blank"]`

**5. Bot filter for Contact Form 7 and the login forms**
Powered by onlcBotFilter: the browser counts how the form is used (numbers only, never what is typed) and signs that count with a single-use key checked by the server. Most visitors never see anything; only when the signals are weak does a short accessible challenge appear (a slider, or a key to hold for keyboard and screen reader users). No third party, no cookie. Protects Contact Form 7, the login, registration and lost password forms, with an optional honeypot. Requires PHP 8.2.

**6. Clear OPcache**
Adds a *Clear OPcache* button in the admin toolbar for administrators (and editors, optionally) which simply runs `opcache_reset()`, with an optional object cache flush.

**7. SMTP replacement**
Replaces the PHP `mail()` function by your own SMTP server: host, port, authentication mode, security, username and password (stored encrypted with your WordPress salts, or defined with the `WWB_SMTP_PASSWORD` constant). A test email tool is included, and every sent message can be archived as a private **Emails** post type, with a configurable retention.

**8. Media separation**
Gives every user a private media library: authors only browse, edit and delete the files they uploaded themselves. The list mode, the grid mode, the media modal of the editor and the `/wp/v2/media` REST route are filtered, the counters of the media screen are recalculated, and the capabilities are mapped so that a media belonging to somebody else cannot be edited or deleted even when its identifier is guessed. Administrators are always exempt, and you can exempt editors or any list of roles. Media attached to a post the user owns can stay visible so that existing content keeps working, and attachment pages can return a 404 to anybody but their owner.

= Privacy =

The plugin does not submit site content to third-party services. By default, visitors’ browsers fetch Swiper from a CDN, which discloses standard request metadata such as their IP address to that provider; configure local Swiper URLs to avoid this transfer.

== Installation ==

1. Upload the `wp-website-basics` folder to `/wp-content/plugins/`, or install the plugin through the *Plugins* screen.
2. Activate the plugin.
3. Go to *Settings → All-in-one basics* and enable the features you need, one tab per feature.

Download the plugin from the *Releases* page of its GitHub repository: take the `wp-website-basics.zip` asset, not the "Source code" archives, whose folder name would break the updates.

== Frequently Asked Questions ==

= Are the features enabled after activation? =

No. Every feature is disabled by default, you choose the ones you want in *Settings → All-in-one basics*.

= Do the protected email addresses work without JavaScript? =

No, and that is the point: without JavaScript the address stays a katakana string. You can display a custom placeholder instead of the katakana characters.

= How is the plugin updated? =

It is not hosted on wordpress.org: new versions are published as releases of its GitHub repository and appear in *Dashboard → Updates* like any other plugin, automatic updates included. In *Settings → All-in-one basics → Updates*, the beta channel also offers the pre-release versions; keep the stable channel on production websites.

= Does the media separation hide the files from the front-end? =

No. It separates the *library*: what a user can browse, edit and delete in the administration and through the REST API. Files stay readable through their direct URL, as with any WordPress installation. Only attachment pages can optionally be turned into a 404.

= Does the bot filter work with a full page cache? =

Yes: the single-use keys are requested by JavaScript when the page is displayed, never cached in the page.

= Which forms are protected by the bot filter? =

Contact Form 7 forms, and the login, registration and lost password forms of wp-login.php, each one optional.

== Screenshots ==

1. The settings screen, one tab per feature.
2. The logo showcase shortcode in action.
3. The "Clear OPcache" button in the admin toolbar.

== Changelog ==

= 1.0.1 =
* Add a private, read-only SMTP archive with configurable reader roles and administrator-only deletion.
* Show recipients in the archive list, and sender, headers, message body and raw source in the message view.
* Keep SMTP settings accessible when archiving is enabled.
* Rename the "Comments" settings tab to "No comments" ("Pas de commentaires" in French), which says what the feature does.

= 1.0.0 =
* First release: comments disabling, unsecure API disabling, email encryption, logo showcase, bot filter (onlcBotFilter 1.0.1, PHP 8.2+), OPcache clearing, SMTP sending and media separation.
* Settings screen with a navigation showing the state of every feature, settings grouped in sections and a main switch per feature.
* Updates from the GitHub releases of the plugin, with a stable and a beta channel.
