=== Ostheimer SEO ===
Contributors: helpstring
Tags: seo, schema, sitemap, open graph, breadcrumbs
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight technical SEO: titles, descriptions, schema, sitemaps, social previews and Yoast import. No account or cloud dependency.

== Description ==

Ostheimer SEO handles the technical foundations of search visibility using WordPress core features. Settings live on one page. There are no advertising banners, SEO scores, subscriptions or keyword-density targets.

**Included features**

* Title and description templates for posts, pages, public content types, taxonomy archives and special pages.
* Per-post SEO fields in the block editor and classic editor, with a server-rendered search preview.
* Canonical URLs and robots directives, including archive and content-type indexing controls.
* Open Graph and X cards, with per-post images and a fallback image.
* WordPress core XML sitemaps with noindex exclusions and modification dates.
* Permanent redirects from the old Yoast SEO sitemap URLs, such as sitemap_index.xml and post-sitemap.xml, to the WordPress sitemap index. The Yoast import switches them on.
* One connected JSON-LD graph: Organization, optional LocalBusiness (with contact, address, service area and opening hours) or Person, WebSite, WebPage, Article and BreadcrumbList.
* An accessible breadcrumbs block, the [native_seo_breadcrumbs] shortcode and a theme template function.
* Read-only import from Yoast SEO: post metadata, supported site templates, social profiles, identity and archive settings. Source data stays intact.
* Optional IndexNow notifications, disabled by default.
* Optional AI drafts for SEO titles and meta descriptions, created either by the AI provider set up in WordPress (WordPress 7.0 or later, Settings → Connectors) or through your own OpenRouter key and a model you choose. Review the suggestions in the post or page editor before saving. Automatic suggestions are a separate opt-in.
* One settings page with a status line (whether search engines may index the site and where the sitemap is), numbered sections and an at-a-glance summary of the saved settings: facts, no scores.
* Live template examples and editor previews, native image selection and explained advanced controls.
* Translation-ready PHP and JavaScript with WordPress.org language-pack support.

**AI visibility**

Connected structured data describes your content and its publisher to systems that support it. Ostheimer SEO does not promise rankings, inclusion in AI answers or citations. Optional AI writing uses the AI provider set up in WordPress or your own OpenRouter key. This release does not include crawler analytics, llms.txt or a Markdown endpoint.

**Privacy**

The plugin does not collect visitor analytics, store IP addresses, set tracking cookies, load CDN assets or require an external account. IndexNow and OpenRouter are optional external services, each disabled until explicitly enabled. With AI enabled, article titles and text (including drafts) are sent when generating SEO text: either to OpenRouter and the selected model provider, or through WordPress's own AI Client to the AI provider set up under Settings → Connectors. No visitor data is sent.

**Compatibility**

Ostheimer SEO pauses its frontend metadata output when Yoast SEO, Rank Math, All in One SEO or SEOPress is detected. This helps prevent duplicate tags while migrating. Import first, then deactivate the other SEO plugin and verify your pages. Other plugins or themes may also output metadata; check the rendered page when switching.

**For developers**

Plugin information: https://www.ostheimer.at/leistungen/wordpress-plugins

All runtime PHP and JavaScript source is included in the plugin download.

Readable JavaScript uses WordPress-provided packages directly. There is no JavaScript compilation step. Composer is needed for development tools only, not at runtime.

Filters include native_seo_title, native_seo_description, native_seo_canonical, native_seo_robots, native_seo_open_graph, native_seo_schema_graph, native_seo_breadcrumbs_markup and native_seo_sitemap_exclude.

== External services ==

IndexNow is disabled by default. Enabling it in Ostheimer SEO sends published or updated public URLs, the site hostname and a verification key to https://api.indexnow.org/indexnow. No post content or visitor data is sent. Search engines decide whether to crawl or index the URLs. A notification is not confirmation of indexing.

* Documentation: https://www.indexnow.org/documentation
* Terms: https://www.indexnow.org/terms
* Microsoft privacy statement: https://privacy.microsoft.com/privacystatement

OpenRouter AI writing is disabled by default. Enabling it in Ostheimer SEO → AI assistance allows article titles and up to 16,000 characters of plain article text, including drafts, to be sent to https://openrouter.ai/api/v1/chat/completions and the selected model provider. Password-protected posts are excluded. Requests happen when an editor clicks Generate, or when the explicitly enabled autofill mode finds missing SEO text in an open editor. Generated text is a draft until the post is saved. Existing custom SEO text is preserved unless the editor explicitly selects replacement. Provider usage costs are billed by OpenRouter. No key is included with this plugin and no credit is sold by Ostheimer SEO.

Administrators can explicitly click “Load current models from OpenRouter” to fetch the public catalogue from https://openrouter.ai/api/v1/models. This sends no API key or article content and does not enable AI writing. The searchable list shows text models advertising JSON response-format support and input/output prices in USD per million tokens. The catalogue is not loaded in the background or stored. Account/provider restrictions can still affect availability. Existing selections are preserved, and model IDs can also be entered manually.

Administrators can explicitly click “Test API key” to check an entered or configured key at https://openrouter.ai/api/v1/key. The key is sent to OpenRouter for authentication, with no article content or text generation. Testing does not save a newly entered key, enable AI suggestions or verify model availability and generation credit.

The API key is encrypted with the site's WordPress authentication salt in a non-autoloaded option, never returned to the browser. Changing that salt requires reconnecting the key. Server administrators can instead define NATIVE_SEO_OPENROUTER_KEY in wp-config.php. A separate short-lived database lock limits generation to one request per editor per minute; it is reclaimed on demand and removed on uninstall. There are no scheduled AI jobs.

* OpenRouter documentation: https://openrouter.ai/docs/quickstart
* Terms: https://openrouter.ai/terms
* Privacy policy: https://openrouter.ai/privacy

AI writing through WordPress is offered on WordPress 7.0 or later when an AI provider is set up under Settings → Connectors. It is disabled by default and uses the same switch in Ostheimer SEO → AI assistance. With this choice, Ostheimer SEO itself sends nothing to an external endpoint: it hands the article title and up to 16,000 characters of plain article text, including drafts, to WordPress's AI Client (wp_ai_client_prompt()), and WordPress sends them to the provider configured there, under that provider's terms and privacy policy. Which provider and model WordPress uses, and what it costs, is set up and billed outside this plugin. Showing this choice on the settings page sends no request. Password-protected posts are excluded, generated text is a draft until the post is saved, and existing custom SEO text is preserved unless the editor explicitly selects replacement.

== Installation ==

1. Upload the ostheimer-seo folder to /wp-content/plugins/ and activate Ostheimer SEO.
2. Open Ostheimer SEO and configure your site identity and templates.
3. When migrating from Yoast SEO, run the import, then deactivate Yoast SEO.
4. Edit a post or page to set an individual SEO title, description, canonical URL or social image.
5. Check the rendered page and wp-sitemap.xml. Enable IndexNow only if you want URL notifications sent to that service.

== Frequently Asked Questions ==

= Does it guarantee search rankings or AI citations? =

No. It supplies technical metadata and indexing controls. Search engines and AI services determine how they use that information.

= Does the plugin contact an external service? =

Only after explicit opt-in. IndexNow receives public URLs, the site hostname and a verification key. AI writing sends article titles and text either through WordPress to the AI provider set up under Settings → Connectors, or to OpenRouter and its selected model provider, which requires your own OpenRouter account, key and credit. Ordinary SEO works without an account.

= Does importing change Yoast data? =

No. The importer reads Yoast data and writes Ostheimer SEO data. Existing Ostheimer SEO values are protected unless you choose Overwrite. Unsupported Yoast features are not imported.

= Where does the structured-data logo come from? =

From an imported Yoast identity logo, or the WordPress site logo, falling back to the site icon. Social preview images are configured separately.

= How are translations installed? =

WordPress.org distributes available translations as language packs through WordPress updates. Translation files are not bundled with this plugin. German translation sources are maintained for contribution to translate.wordpress.org; availability depends on language-pack publication.

= What is removed on uninstall? =

Ostheimer SEO settings and all of its prefixed post metadata, including data imported into Ostheimer SEO. Source data belonging to other plugins stays intact. Export or back up Ostheimer SEO data before uninstalling if you need it later.

= Can I use it alongside another SEO plugin? =

Use one plugin to own frontend SEO output. Ostheimer SEO detects several common suites and pauses its output during migration; the settings page explains this state.

== Screenshots ==

1. The settings page: status line, section navigation, numbered sections and an at-a-glance summary of the saved settings.
2. SEO fields and search preview in the block editor.
3. AI assistance: drafts created by the AI provider set up in WordPress or through your own OpenRouter key.

== Changelog ==

= 1.6.2 =

* Special characters such as & and < in an SEO title are now written correctly into the page's title element. Open Graph titles and structured data were already correct.

= 1.6.1 =

* Pages built with a shortcode page builder such as Avada are now read correctly: AI suggestions no longer ask for more content there, and the automatic description from the page text works on these pages. WordPress's own media shortcodes, such as image captions, are still left out.

= 1.6.0 =

* AI suggestions can now use the AI provider set up in WordPress (WordPress 7.0 or later, Settings → Connectors) through the WordPress AI Client, without an OpenRouter key. OpenRouter keeps working as before.
* Existing AI settings are kept: a site that already uses OpenRouter stays on OpenRouter, AI stays off until it is enabled, and a WordPress choice whose provider disappears pauses AI drafts instead of switching to OpenRouter.

= 1.5.0 =

* Redesign the settings page: a compact header, a status line that shows whether search engines may index the site and where the sitemap is, numbered sections and an "At a glance" summary of the saved settings.
* The section navigation, the summary column and the save button stay in view while scrolling on wide screens.
* No setting, stored value or frontend output changes.

= 1.4.1 =

* Clearly show whether an API key is saved, even when AI suggestions are disabled, and confirm when the AI settings have been saved.
* Test a saved or newly entered OpenRouter API key without generating text or saving changes.

= 1.4.0 =

* Make the AI settings and editor explanations easier to understand, with clear steps for setting up and using AI suggestions.
* Choose an AI model from the current OpenRouter catalogue, complete with prices, loaded only when an administrator clicks to fetch it — no key or article content is sent.
* Raise the AI response limit so modern models have enough room to answer.
* Point the plugin information links to the new overview page on ostheimer.at.

= 1.3.0 =

* Add opening hours to the LocalBusiness identity: up to two time windows per weekday, emitted as openingHoursSpecification on the existing organization node.
* Redirect the sitemap URLs a site had under Yoast SEO (sitemap_index.xml and the per-type sitemaps) permanently to wp-sitemap.xml instead of answering 404. The Yoast import turns this on; sites migrated earlier enable it once under Indexing.
* Add a native_seo_legacy_sitemap_redirect filter to change or veto that redirect target.

= 1.2.1 =

* Fix static front pages so their individual social image takes precedence over the global fallback while their Open Graph type remains website.

= 1.2.0 =

* Add an optional LocalBusiness identity with telephone, email, postal address and service area.
* Import and edit Yoast taxonomy metadata, primary terms and post-type archive templates without modifying Yoast data.
* Improve settings navigation and indexing controls, including persistent post-format exclusions and a direct sitemap link.
* Avoid duplicate blog and category labels in post breadcrumbs.

= 1.1.2 =

* Renamed to Ostheimer SEO, with the slug and text domain ostheimer-seo, at the plugin directory's request. No functional change.

= 1.1.1 =

* Renamed to Plain SEO, with the slug and text domain plain-seo. Settings, per-post SEO data, the breadcrumbs block and the [native_seo_breadcrumbs] shortcode are unchanged and keep working.
* Sanitize filtered breadcrumb HTML before rendering blocks, shortcodes and template output.
* Use WordPress.org language packs without a custom translation loader or bundled locale files.
* Correct the contributor username to helpstring.

= 1.1.0 =

* Find Native SEO directly in the main admin menu.
* See resolved template examples and live previews in both editors.
* Select social images from the media library and use explained advanced settings.
* Optionally generate SEO text using your own OpenRouter key, with explicit consent and autofill.
* Include English and complete bundled German translations.

= 1.0.2 =

* Preserve Yoast's generated homepage and content descriptions when its stored templates are empty.

= 1.0.1 =

* Prevent duplicate canonical, social and structured-data output with the AdSimple Magazine theme.

= 1.0.0 =

* First complete technical SEO release: metadata, connected schema, core sitemap integration, editor controls, breadcrumbs, Yoast migration, optional IndexNow and German translations.

== Upgrade Notice ==

= 1.6.2 =

Fixes how special characters such as & are written into the page title.

= 1.6.1 =

Fixes AI suggestions and automatic descriptions on pages built with a shortcode page builder such as Avada.

= 1.6.0 =

AI suggestions can now use the AI provider set up in WordPress 7.0 or later. Existing AI settings, including OpenRouter, are kept.

= 1.5.0 =

The settings page has a new design. Your settings and the output on your site stay exactly as they are.

= 1.4.1 =

The AI settings now show the saved API-key status and offer an explicit key test. Existing keys and settings are preserved.

= 1.4.0 =

AI suggestions can use more OpenRouter credit per request: the maximum response length rose from 400 to 2,048 tokens to support modern models.

= 1.3.0 =

Sites migrated from Yoast SEO before this version: tick "Redirect the old Yoast SEO sitemap URLs to the WordPress sitemap" under Indexing once, so search consoles that still request sitemap_index.xml get a permanent redirect. Local businesses can now enter opening hours.

= 1.2.1 =

Static front pages now honor their own social image. After updating, remove any temporary theme workaround and verify the home-page preview.

= 1.2.0 =

Local sites can add LocalBusiness details. Sites migrated from Yoast can rerun the importer for taxonomy metadata, primary terms and archive templates; existing Ostheimer SEO values stay protected unless Overwrite is selected.

= 1.1.2 =

Renamed to Ostheimer SEO; settings and SEO data are kept. Moving from a copy in another folder: deactivate it and remove its folder on the server. Never use Delete in the plugins list, which runs its uninstall routine and removes the shared data.

= 1.1.1 =

Renamed from Native SEO; your settings and per-post SEO data are kept. Deactivate the old plugin, then activate the renamed plugin. Delete the old native-seo folder on the server, never with Delete in the plugins list: that runs its uninstall routine and removes the shared data.

= 1.0.2 =

Re-run the Yoast importer after updating if an earlier migration produced empty description templates.

= 1.0.1 =

Recommended for sites using the AdSimple Magazine theme.

= 1.0.0 =

Back up your site before migrating SEO data. Verify titles, indexing directives and sitemap output after switching plugins.
