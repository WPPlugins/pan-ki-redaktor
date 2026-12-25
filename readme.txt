=== Pan-KI-Redaktor ===
Contributors: pan4de
Tags: content generation, ai, editor, writing assistant, blog writing
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.7
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI-powered text suggestions for WordPress posts and pages, using the built-in WordPress AI Client — no plugin-specific API key needed.

== Description ==

Pan-KI-Redaktor generates text suggestions for WordPress posts and pages using AI, right inside the familiar post/page editor. It uses the WordPress-native AI Client (built into WordPress core since version 7.0) instead of its own, separate API integration — meaning it works with whichever AI provider you have already connected under Settings → Connectors, with no plugin-specific API key to manage.

= How it works =
An icon in the top bar of the block editor opens the Pan-KI-Redaktor sidebar for every post and page (the same functions are also available as a box below the editor, in the "Metaboxes" area). Enter a few keywords describing what the text should cover, choose a tone and length, and click "Generate suggestion". The suggestion appears in an editable preview — nothing is written to your post until you click "Apply".

= Features =
* Text generation for posts and pages, directly in the editor (Block Editor and Classic Editor both supported)
* Required keywords field, so the AI always has real context to work from instead of inventing something generic
* Automatic title suggestion when the post/page doesn't have a title yet
* Confirmation prompt before overwriting an existing title
* Automatic cleanup if the AI wraps its answer in a Markdown code block
* A warning is shown when editing an Elementor-managed page, since Elementor renders its own separately stored content rather than the WordPress core content field
* Error log with export, for diagnosing AI Client connection issues
* No plugin-specific API key, no plugin-specific provider settings — connect an AI provider once, centrally, in WordPress itself

= Pro version =
This free plugin writes one post or page at a time. If you create texts regularly and in larger amounts, the separate, paid Pro version, Pan-KI-Redaktor Pro, saves a lot of time. It is available at [pan4.de](https://pan4.de/shop/pan-ki-redaktor-pro/). The main advantages: **bulk generation** (fill many posts at once or create up to 15 new drafts in one go), **its own AI connection inside the plugin** (also works without WordPress 7, plus OpenRouter and any OpenAI-compatible provider, with key and connection test), **image features** (featured image as context, automatic alt text) and **SEO helpers** (meta description written straight into the field of Seo-Pan, Yoast or Rank Math). It is a one-time purchase, no subscription. Everything it adds:

* **No subscription:** one-time purchase, license for up to 3 websites
* **Its own AI connection inside the plugin:** OpenRouter, Mistral AI, OpenAI, Google Gemini, Anthropic Claude or any OpenAI-compatible provider, each with your own key and your own model. Works without WordPress 7 and independently of the WordPress connectors.
* Optional central AI setup with the companion plugin Pan-KI-Schlüssel, included with every Pan4 AI plugin order (one AI connection for all Pan4 AI plugins)
* Bulk mode for existing posts/pages and a bulk generator for up to 15 new drafts at once
* Image-to-text context and automatic alt text for the featured image
* AI featured image generation (OpenAI, Google Gemini or Stability AI), off by default
* Meta description written directly into the field of **Seo-Pan**, Yoast or Rank Math
* Title variants, excerpt generation, focus keyword check, tone consistency check, internal link suggestions, tag/category suggestions, social media snippets and popup headline suggestions
* WP-CLI backfill with dry-run preview, settings import/export

AI costs at the AI provider are not included in the price of the Pro version.

== Installation ==

1. Upload and activate the plugin
2. This plugin requires WordPress 7.0 or later (for the built-in AI Client) and at least one AI provider connected under Settings → Connectors
3. Use the "Pan-KI-Redaktor" box in the post or page editor

== External services ==

This plugin uses the WordPress-native AI Client (`wp_ai_client_prompt()`, built into WordPress core since version 7.0) to generate text suggestions. This plugin does not connect to any third-party AI service directly, does not manage any API key itself, and does not send any data automatically or in the background — a request is only made when you actively click "Generate suggestion" in the editor.

The actual third-party AI provider used depends entirely on what you (or your site administrator) have configured under Settings → Connectors in WordPress itself — this plugin has no control over and no visibility into which provider that is. When you generate a suggestion, the post/page title, category, tags, and the keywords you typed are sent to that configured provider via the WordPress AI Client. Please refer to the documentation of the specific AI provider connector plugin(s) you have installed (for example an OpenAI, Google, or Anthropic connector) for that provider's own data handling, terms of service, and privacy policy.

== Frequently Asked Questions ==

= Do I need to enter an API key in this plugin? =

No. This plugin uses the WordPress-native AI Client instead of its own API integration. Connect an AI provider once under Settings → Connectors, and every AI Client-based plugin (including this one) can use it.

= "Generate suggestion" says the AI Client isn't available =

This plugin requires WordPress 7.0 or later. On older WordPress versions, the built-in AI Client does not exist.

= "Generate suggestion" gives an error about no provider being configured =

No AI provider is connected yet. Go to Settings → Connectors and connect at least one provider (for example by installing an official AI provider connector plugin for OpenAI, Google, or Anthropic).

= Applying a suggestion doesn't change anything on an Elementor page =

Expected behavior, not a bug: Elementor renders the frontend from its own, separately stored data, not from the WordPress core content field. The applied text is saved correctly, but Elementor may still display its previous content. A warning about this is shown automatically when editing an Elementor-managed page.

= What's the difference to Pan-KI-Redaktor Pro? =

This free plugin covers single-post/page text generation only, via the WordPress AI Client. The separate Pro version, Pan-KI-Redaktor Pro, adds a choice of AI providers, bulk mode, a bulk generator, image features, meta descriptions for Seo-Pan, Yoast and Rank Math, and several other features. See "Pro version" in the Description above.

= Who pays for the AI? =

You do, directly at the AI provider you connected under Settings → Connectors. This plugin has no costs of its own and stores no API key.

== Screenshots ==

1. The Pan-KI-Redaktor sidebar, opened with the icon in the top bar of the post editor
2. A generated suggestion shown for review before applying

== Changelog ==

= 1.0.7 =
* Description corrected: the free plugin text no longer lists AIOSEO as a supported SEO plugin (the Pro version supports Seo-Pan, Yoast and Rank Math). No functional changes.

= 1.0.6 =
* New: colored icon (orange badge) in the top bar of the block editor, in the admin menu and the optional admin bar entry; the help page has a header graphic. The icon opens the Pan-KI-Redaktor sidebar (the box below the editor stays available).
* If no AI provider is connected yet, the plugin now shows a clear German hint to connect one under Settings → Connectors instead of the English WordPress error message.
* Fixed: the "Error log" page had no tabs, so there was no way back to the help page.
* New optional setting "KI-Modell": the plugin now prefers fast, inexpensive models by default and shows a clear German hint on rate limits (HTTP 429) of free AI plans.
* Fixed: new posts no longer pass WordPress's placeholder title "Auto Draft" ("Automatischer Entwurf") to the AI; the current title from the editor is used instead.
* Fixed: the AI answer is cleaned up (no wrapper tags, no classes/IDs, no H1 in the text; an H1 becomes the title suggestion). Answers in Markdown (**bold**, ### headings, - lists) are converted to proper paragraphs, headings and lists.
* Fixed: an old suggestion is cleared as soon as a new one is requested. Requests wait up to 120 seconds instead of 30 (long texts timed out), with a clear German hint on timeouts.
* If a model is overloaded or rate limited, the plugin automatically retries once with a smaller model.
* New checkbox "Neuen Titel vorschlagen" in the sidebar (off by default): without it, a title is only suggested when the title is empty; an existing title is only replaced after you click "Titel übernehmen".
* Help page: new "Direkt loslegen" buttons to create a new post or page, and an optional shortcut entry in the black admin bar (off by default).

= 1.0.5 =
* Pro link now points directly to the product page of Pan-KI-Redaktor Pro. All remaining mentions of the old name "Beitragstext-Pan" were replaced in the plugin, its help page and the FAQ.
* Help page: the list of Pro features is up to date again, new sections "KI-Kosten und Datenschutz" and "Plugin löschen / deinstallieren", the tab "Hilfe" is now the last tab.
* Tested up to WordPress 7.2.

= 1.0.4 =
* Fixed a leftover mention of "Beitragstext-Pan" in the Description section — now correctly says "Pan-KI-Redaktor Pro". No functional change.

= 1.0.3 =
* Correction to 1.0.2: the shop URL change was reverted, the Pro link continues to point to the existing product page. No functional change.

= 1.0.2 =
* Updated the Pro version link to the new, now-live product page URL. No functional change.

= 1.0.1 =
* Help section: expanded the mention of the separate Pro version into a full text list of its additional features (plain text only, no interactive elements, no locked functionality of any kind in this plugin itself).

= 1.0.0 =
* Initial release: AI text suggestions for posts/pages via the WordPress-native AI Client, required keywords field, automatic title suggestion, Elementor compatibility warning, error log.

== Upgrade Notice ==

= 1.0.7 =
Text correction only (supported SEO plugins in the description). No functional changes.

= 1.0.6 =
New editor icon with sidebar, optional model setting, cleaner AI answers (Markdown is converted to blocks), optional admin bar shortcut, clearer hints for missing AI provider and overloaded models, fixed tabs on the error log page. Includes the corrections of 1.0.5.

= 1.0.5 =
Corrected product name and link to the Pro version, updated help page. No functional change.

= 1.0.1 =
Help section: expanded Pro version feature list (text only).

= 1.0.0 =
Initial release.
